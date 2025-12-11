<?php

declare(strict_types=1);

function geolocation_get_address_by_coordinates(?float $latitude, ?float $longitude, ?array $options, ?bool $force = false): ?string
{
    if ($latitude === null || $longitude === null || $options === null) {
        return null;
    }

    $required_keys = ['service', 'auth_key', 'auth_email'];
    foreach ($required_keys as $key) {
        if (!array_key_exists($key, $options) || $options[$key] === null) {
            throw new InvalidArgumentException(sprintf('Missing or invalid required option: "%s".', $key));
        }
    }

    $cached_address = geolocation_get_address_with_cache_by_coordinates($latitude, $longitude);
    if ($cached_address !== null) {
        return $cached_address;
    }

    $url = null;
    if ($options['service'] === 'pickpoint') {
        $url = 'https://api.pickpoint.io/v1/reverse/?key='.$options['auth_key'].'&lat='.$latitude.'&lon='.$longitude;
    }
    if ($options['service'] === 'nominatim') {
        $url = 'https://nominatim.openstreetmap.org/reverse?email='.$options['auth_email'].'&format=json&lat='.$latitude.'&lon='.$longitude.'&zoom=18&addressdetails=1';
    }

    if ($url === null) {
        throw new RuntimeException(
            sprintf('The provided geolocation service "%s" is not supported.', $options['service'])
        );
    }

    $response = file_get_contents($url);
    if ($response === false || !geolocation_json_validate($response)) {
        return null;
    }

    $data = json_decode($response, true);

    $received_address = [];
    if (!empty($data['address']['house_number'])) {
        $received_address[] = $data['address']['house_number'];
    }
    if (!empty($data['address']['road'])) {
        $received_address[] = $data['address']['road'];
    }
    if (!empty($data['address']['city'])) {
        $received_address[] = $data['address']['city'];
    }
    if (!empty($data['address']['state_district'])) {
        $received_address[] = $data['address']['state_district'];
    }
    if (!empty($data['address']['postcode'])) {
        $received_address[] = $data['address']['postcode'];
    }
    if (!empty($data['address']['country_code'])) {
        $received_address[] = strtoupper($data['address']['country_code']);
    }

    $received_address ?
        $address = implode(', ', $received_address) :
        $address = null;

    if ($force === true && isset($data['display_name'])) {
        $address = $data['display_name'];
    }

    if ($address !== null) {
        geolocation_update_address_with_cache_by_coordinates($latitude, $longitude, $address);
    }

    return $address;
}

function geolocation_get_address_with_cache_by_coordinates(?float $latitude, ?float $longitude): ?string
{
    global $ms;

    if ($latitude === null || $longitude === null) {
        return null;
    }

    $latitude_a = $latitude - 0.000050;
    $latitude_b = $latitude + 0.000050;

    $longitude_a = $longitude - 0.000050;
    $longitude_b = $longitude + 0.000050;

    $query = 'SELECT address FROM gs_geocoder_cache WHERE (lat BETWEEN ? AND ?) AND (lng BETWEEN ? AND ?) LIMIT 1';

    $stmt = $ms->prepare($query);
    if ($stmt === false) {
        throw new RuntimeException(sprintf('Failed to prepare MySQL statement: %s.', $ms->error));
    }

    $stmt->bind_param('dddd', $latitude_a, $latitude_b, $longitude_a, $longitude_b);
    if ($stmt->execute() === false) {
        throw new RuntimeException(sprintf('Failed to execute MySQL statement: %s.', $ms->error));
    }

    $row = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    return $row['address'] ?? null;
}

function geolocation_update_address_with_cache_by_coordinates(?float $latitude, ?float $longitude, ?string $address): void
{
    global $ms;

    if ($latitude === null || $longitude === null || $address === null) {
        return;
    }

    $query = 'INSERT INTO gs_geocoder_cache (lat, lng, address) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE address = VALUES(address)';

    $stmt = $ms->prepare($query);
    if ($stmt === false) {
        throw new RuntimeException(sprintf('Failed to prepare MySQL statement: %s.', $ms->error));
    }

    $stmt->bind_param('dds', $latitude, $longitude, $address);
    if ($stmt->execute() === false) {
        throw new RuntimeException(sprintf('Failed to execute MySQL statement: %s.', $ms->error));
    }
    $stmt->close();
}

function geolocation_json_validate(string $json): bool
{
    json_decode($json);

    return json_last_error() === JSON_ERROR_NONE;
}
