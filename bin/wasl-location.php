<?php

/**
 * CLI Application: wasl-location.php
 *
 * This script serves to manage and control certain operations via the command-line interface (CLI).
 * It accepts several command-line arguments to control various settings and behaviors dynamically.
 *
 * Usage:
 *   php wasl-location.php [--status=<status>] [--frequency=<seconds>] [--auto-shutdown=<option>]
 *
 * Options:
 *   --status=<status>        Define the status of the operation.
 *                            Allowed values: active, inactive.
 *                            Default: null.
 *                            Example: --status=active
 *                            Example: --status=inactive
 *
 *   --frequency=<seconds>    Set the frequency (in seconds) for repeating an action.
 *                            Must be 15 seconds or greater.
 *                            Default: null.
 *                            Example: --frequency=120
 *
 *   --auto-shutdown=<option> Enable or disable auto-shutdown functionality.
 *                            Allowed values: enabled, disabled.
 *                            Default: null.
 *                            Example: --auto-shutdown=enabled
 *                            Example: --auto-shutdown=disabled
 *
 * Examples:
 *   - php wasl-location.php --status=active --frequency=15 --auto-shutdown=enabled
 *   - php wasl-location.php --status=active --frequency=15 --auto-shutdown=disabled
 *   - php wasl-location.php --status=inactive --frequency=15 --auto-shutdown=enabled
 *   - php wasl-location.php --status=inactive --frequency=15 --auto-shutdown=disabled
 *
 * Supervisor Configuration for wasl-location.php CLI Application
 *
 *  This Supervisor configuration ensures the wasl-location.php script runs as a managed process.
 *  It will automatically restart if the process fails and can be configured with specific CLI parameters.
 *
 *  Sample Config File:
 *
 *  ```conf
 *  [program:alrakeen-wasl-location-0]
 *  process_name=%(program_name)s-%(process_num)02d
 *  command=php /path/to/wasl-location.php --frequency=15 --status=inactive --auto-shutdown=disabled
 *  autostart=true
 *  autorestart=true
 *  stopasgroup=true
 *  killasgroup=true
 *  user=www-data
 *  startretries=5
 *  numprocs=1
 *  startsecs=0
 *  stderr_logfile=/var/log/supervisor/%(program_name)s.stderr.log
 *  stderr_logfile_maxbytes=32MB
 *  stdout_logfile=/var/log/supervisor/%(program_name)s.stdout.log
 *  stdout_logfile_maxbytes=32MB
 *  ```
 */

declare(strict_types=1);

if (php_sapi_name() !== 'cli') {
    header('HTTP/1.1 403 Forbidden');
    header('Content-type: text/plain');
    echo 'This script can only be executed via CLI.';
    exit(0);
}

$options = getopt('', ['status::']);
if (!isset($options['status']) || !in_array($options['status'], ['active', 'inactive'], true)) {
    echo 'Invalid value for --status option. Allowed values: active, inactive.' . PHP_EOL;
    exit(1);
}
$status = $options['status'];

$options = getopt('', ['frequency::']);
if (!isset($options['frequency']) || (int)$options['frequency'] < 15) {
    echo 'Invalid value for --frequency option. Allowed values: time interval of 15 seconds or greater.' . PHP_EOL;
    exit(1);
}
$frequency = (int)$options['frequency'];

$options = getopt('', ['auto-shutdown::']);
if (!isset($options['auto-shutdown']) || !in_array($options['auto-shutdown'], ['enabled', 'disabled'], true)) {
    echo 'Invalid value for --auto-shutdown option. Allowed values: enabled, disabled.' . PHP_EOL;
    exit(1);
}
$auto_shutdown = $options['auto-shutdown'];

date_default_timezone_set('UTC');

error_reporting(E_ALL | E_DEPRECATED & E_NOTICE);
ini_set('display_errors', '0');

require_once __DIR__ . '/../init.php';
require_once __DIR__ . '/../func/fn_common.php';
require_once __DIR__ . '/../tools/geolocation.php';

global $ms;

const APP_CLI_LOCATION_DEF_OFFSET = 0;
const APP_CLI_LOCATION_DEF_BATCH_SIZE = 500;
const APP_CLI_TRACKING_LOCATION_REQUEST_TEMPLATE = [
    'vehicleLocations' => null,
    'activity' => 'DEFAULT',
];
const APP_CLI_TRACKING_LOCATION_REQUEST_ENDPOINT_URI = 'https://wasl.tga.gov.sa/api/tracking/v1/locations';
const APP_CLI_TRACKING_LOCATION_REQUEST_ENDPOINT_API_KEY = '69182462-3265-40aa-94e8-ff239b79163b';
const APP_CLI_LOGGING_ENABLED = true;

register_shutdown_function(static function () {
    if (ob_get_length()) {
        ob_end_clean();
    }
});

try {
    echo sprintf('Starting object processing at: %s.', date('Y-m-d H:i:s')) . PHP_EOL;

    switch ($status) {
        case 'active':
            $active = 'true';
            break;
        case 'inactive':
            $active = 'false';
            break;
        default:
            throw new RuntimeException('Invalid value for --status option.');
    }

    $total_processed_objects = 0;
    foreach (
        app_cli_fetch_objects($ms, $active, APP_CLI_LOCATION_DEF_OFFSET, APP_CLI_LOCATION_DEF_BATCH_SIZE) as $objects
    ) {
        $total_processed_objects += count($objects);

        $trackers = app_cli_transform_objects_to_trackers(
            app_cli_normalize_objects($objects)
        );

        if (empty($trackers)) {
            continue;
        }

        $response = app_cli_send_vehicle_locations_request(
            app_cli_transform_trackers_to_vehicle_locations($trackers)
        );

        app_cli_write_processed_trackers($trackers, $response);
    }
    echo sprintf('Successfully processed %d objects.', $total_processed_objects);
    echo sprintf('Process completed successfully on: %s.', date('Y-m-d H:i:s')) . PHP_EOL;

    if ($ms instanceof mysqli && $ms->ping()) {
        $ms->close();
    }

    if ($auto_shutdown === 'disabled') {
        echo sprintf(
                'Auto-shutdown is disabled. Waiting for %d seconds before the next iteration.',
                $frequency
            ) . PHP_EOL;
        sleep($frequency);
    }

    echo sprintf('Process finished successfully on: %s.', date('Y-m-d H:i:s')) . PHP_EOL;
    exit(0);
} catch (Exception $exception) {
    echo sprintf('An error occurred: %s.', $exception->getMessage()) . PHP_EOL;
    echo sprintf('Process completed with errors on: %s.', date('Y-m-d H:i:s')) . PHP_EOL;
    exit(1);
}

function app_cli_fetch_objects(mysqli $ms, string $active, int $offset = 0, int $batch_size = 500): Generator
{
    do {
        $query = "SELECT imei, active, dt_server, lat, lng, speed, params, referenceKey FROM gs_objects WHERE referenceKey IS NOT NULL AND dt_server != '0000-00-00 00:00:00' AND active = ? ORDER BY imei ASC LIMIT ? OFFSET ?";

        $stmt = $ms->prepare($query);
        if (!$stmt) {
            throw new RuntimeException(
                sprintf('Failed to prepare MySQL statement: %s.', $ms->error)
            );
        }

        $stmt->bind_param('sii', $active, $batch_size, $offset);
        if ($stmt->execute() === false) {
            throw new RuntimeException(sprintf('Failed to execute MySQL statement: %s.', $ms->error));
        }

        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $offset += $batch_size;

        if (!empty($rows)) {
            yield $rows;
        }

        $stmt->close();
    } while (!empty($rows));
}

function app_cli_normalize_objects(array $objects): array
{
    return array_map(function (array $object): array {
        if (!empty($object['params']) && app_cli_json_validate($object['params'])) {
            $object['params'] = json_decode($object['params'], true);
        }
        return $object;
    }, $objects);
}

function app_cli_transform_objects_to_trackers(array $objects): ?array
{
    global $gsValues;

    $options = [
        'service' => $gsValues['GEOCODER_SERVICE'],
        'auth_key' => $gsValues['GEOCODER_PICKPOINT_KEY'],
        'auth_email' => $gsValues['EMAIL'],
    ];

    return array_filter(array_map(static function (array $object) use ($options): ?array {
        $latitude = !empty($object['lat']) ? (float)$object['lat'] : null;
        $longitude = !empty($object['lng']) ? (float)$object['lng'] : null;

        if (empty($latitude) || empty($longitude)) {
            return null;
        }

        $weight = getSensorValue(
            $object['params'],
            getSensorFromName($object['imei'], 'weight')[0] ?? null,
        );

        if (empty($weight['value'])) {
            return null;
        }

        $address = geolocation_get_address_by_coordinates(
            $latitude,
            $longitude,
            $options,
        );

        $vehicle_status = app_cli_get_object_status($object);

        return [
            'imei' => $object['imei'],
            'referenceKey' => $object['referenceKey'],
            'driverReferenceKey' => null,
            'weight' => (float)$weight['value'],
            'latitude' => $latitude,
            'longitude' => $longitude,
            'velocity' => (float)$object['speed'],
            'locationTime' => date('Y-m-d\TH:i:s\Z', strtotime($object['dt_server'])),
            'address' => $address,
            'vehicleStatus' => $vehicle_status,
            'roleCode' => 'T1',
        ];
    }, $objects));
}

function app_cli_transform_trackers_to_vehicle_locations(array $trackers): array
{
    return array_map(static function (array $tracker): array {
        return app_cli_transform_tracker_to_vehicle_location($tracker);
    }, $trackers);
}

function app_cli_transform_tracker_to_vehicle_location(array $tracker): array
{
    return [
        'referenceKey' => $tracker['referenceKey'],
        'driverReferenceKey' => $tracker['driverReferenceKey'],
        'weight' => $tracker['weight'],
        'latitude' => $tracker['latitude'],
        'longitude' => $tracker['longitude'],
        'velocity' => $tracker['velocity'],
        'locationTime' => $tracker['locationTime'],
        'vehicleStatus' => $tracker['vehicleStatus'],
        'address' => $tracker['address'],
        'roleCode' => $tracker['roleCode'],
    ];
}

function app_cli_get_object_status(array $object): string
{
    $ignition = getSensorValue(
        $object['params'],
        getSensorFromType($object['imei'], 'acc')[0] ?? null,
    );

    $weight = getSensorValue(
        $object['params'],
        getSensorFromName($object['imei'], 'weight')[0] ?? null,
    );

    $status = 'PARKED_ENGINE_OFF';

    if ($object['speed'] > 5 && isset($ignition['value']) && strtolower((string)$ignition['value']) === 'true') {
        $status = 'MOVING';
    }

    if ($object['speed'] < 5 && isset($ignition['value']) && strtolower((string)$ignition['value']) === 'true') {
        $status = 'PARKED_ENGINE_ON';
    }

    if ($object['speed'] < 5 && isset($ignition['value']) && strtolower((string)$ignition['value']) === 'false') {
        $status = 'PARKED_ENGINE_OFF';
    }

    if (isset($object['params']['io21']) && (int)$object['params']['io21'] === 0) {
        $status = 'DEVICE_NO_SIGNAL';
    }

    if (isset($object['params']['io66']) && (int)$object['params']['io66'] === 0) {
        $status = 'DEVICE_NOT_WORKING';
    }

    if (isset($weight['value']) && (int)$weight['value'] === 0) {
        $status = 'TAMPER_WEIGHT';
    }

    if (isset($object['params']['io247']) && (int)$object['params']['io247'] === 6) {
        $status = 'ACCIDENT';
    }

    return $status;
}

function app_cli_json_validate(string $json): bool
{
    json_decode($json);

    return json_last_error() === JSON_ERROR_NONE;
}

/**
 * @throws JsonException
 */
function app_cli_send_vehicle_locations_request(array $vehicle_locations): array
{
    $vehicle_locations = array_values($vehicle_locations);

    $post_fields = array_merge(APP_CLI_TRACKING_LOCATION_REQUEST_TEMPLATE, ['vehicleLocations' => $vehicle_locations]);
    $http_header = [
        'Content-Type: application/json',
        'x-api-key: ' . APP_CLI_TRACKING_LOCATION_REQUEST_ENDPOINT_API_KEY,
    ];

    $logFile = '/var/www/.log/integrations/wasl/wasl_'. date('Ymd_Hi') .'.log';
    $now = date('Y-m-d H:i:s');
    $requestJson = json_encode($post_fields, JSON_THROW_ON_ERROR);

    $curl_resource = curl_init();
    curl_setopt_array($curl_resource, [
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_SSL_VERIFYPEER => 0,
        CURLOPT_URL => APP_CLI_TRACKING_LOCATION_REQUEST_ENDPOINT_URI,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => $requestJson,
        CURLOPT_HTTPHEADER => $http_header,
    ]);

    $errors = [];
    $responseCode = 0;
    $responseJson = null;

    try {
        $response = curl_exec($curl_resource);

        if ($response === false) {
            $responseCode = (int)curl_getinfo($curl_resource, CURLINFO_HTTP_CODE);
            $errors[] = sprintf('curl_error: %s', curl_error($curl_resource));
            $errors[] = sprintf('curl_errno: %d', curl_errno($curl_resource));
        } else {
            $responseCode = (int)curl_getinfo($curl_resource, CURLINFO_HTTP_CODE);
            $responseJson = $response;

            if (is_string($response) && $response !== '' && json_decode($response, true, 512, JSON_THROW_ON_ERROR) !== null) {
                $decoded = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
                foreach (['errors', 'error', 'message', 'messages', 'details'] as $key) {
                    if (isset($decoded[$key]) && $decoded[$key] !== null && $decoded[$key] !== '') {
                        $errors[] = sprintf('%s: %s', $key, is_array($decoded[$key]) ? json_encode($decoded[$key]) : (string)$decoded[$key]);
                    }
                }

                foreach (['code', 'statusCode', 'errorCode'] as $codeKey) {
                    if (isset($decoded[$codeKey]) && $decoded[$codeKey] !== '') {
                        $errors[] = sprintf('response_%s: %s', $codeKey, (string)$decoded[$codeKey]);
                    }
                }
            }
        }
    } catch (Exception $exception) {
        $errors[] = sprintf('exception: %s', $exception->getMessage());
        $responseJson = null;
    } finally {
        curl_close($curl_resource);
    }

    if (APP_CLI_LOGGING_ENABLED === true) {
        $logDir = dirname($logFile);
        if (!is_dir($logDir) && !mkdir($logDir, 0775, true) && !is_dir($logDir)) {
            throw new \RuntimeException(sprintf('Directory "%s" was not created', $logDir));
        }
        $line = sprintf(
            "Time: %s \nRequest: %s \nResponse body: %s \nResponse code: %d \nErrors: %s\n---\n",
            $now,
            $requestJson ?? 'null',
            $responseJson !== null ? $responseJson : 'null',
            $responseCode,
            !empty($errors) ? implode('; ', $errors) : 'null'
        );
        file_put_contents($logFile, $line, FILE_APPEND);
    }

    if (!empty($responseJson) && json_decode($responseJson, true, 512, JSON_THROW_ON_ERROR) !== null) {
        return [
            'request' => [
                'body' => $requestJson,
            ],
            'response' => [
                'code' => $responseCode,
                'body' => json_decode($responseJson, true, 512, JSON_THROW_ON_ERROR),
            ],
        ];
    }

    if (!empty($responseJson) && is_string($responseJson)) {
        return [
            'request' => [
                'body' => $requestJson,
            ],
            'response' => [
                'code' => $responseCode,
                'body' => [$responseJson],
            ],
        ];
    }

    return [
        'request' => [
            'body' => $requestJson,
        ],
        'response' => [
            'code' => $responseCode,
            'body' => [],
        ],
    ];
}

function app_cli_write_processed_trackers(array $trackers, array $response): void
{
    global $ms;

    if (empty($trackers)) {
        return;
    }

    $date = date('Y-m-d H:i:s');
    $values = [];
    $placeholders = [];

    foreach ($trackers as $tracker) {
        $vehicle_locations = app_cli_transform_tracker_to_vehicle_location($tracker);
        $request = array_merge(APP_CLI_TRACKING_LOCATION_REQUEST_TEMPLATE, ['vehicleLocations' => $vehicle_locations]);

        $placeholders[] = '(' . rtrim(str_repeat('?,', 6), ',') . ')';
        $values = array_merge($values, [
            $tracker['imei'],
            $date,
            $tracker['vehicleStatus'],
            json_encode($request),
            json_encode($response['response']['body']),
            $response['response']['code'],
        ]);
    }

    $query = sprintf(
        'INSERT INTO wasl_logs (imei, date, state, request_body, response_body, response_code) VALUES %s',
        implode(', ', $placeholders)
    );

    $stmt = $ms->prepare($query);
    if (!$stmt) {
        throw new RuntimeException(
            sprintf('Failed to prepare MySQL statement: %s.', $ms->error)
        );
    }

    $stmt->bind_param(str_repeat('s', count($values)), ...$values);
    if ($stmt->execute() === false) {
        throw new RuntimeException(sprintf('Failed to execute MySQL statement: %s.', $ms->error));
    }

    $stmt->close();
}
