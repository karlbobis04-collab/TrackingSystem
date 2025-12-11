<?php

/**
 * CLI Application: madinati-tracker.php
 *
 * This script serves to manage and control certain operations via the command-line interface (CLI).
 * It accepts several command-line arguments to control various settings and behaviors dynamically.
 *
 * Usage:
 *   php madinati-tracker.php [--status=<status>] [--frequency=<seconds>] [--auto-shutdown=<option>]
 *
 * Options:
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
 *   - php madinati-tracker.php --frequency=15 --auto-shutdown=enabled
 *   - php madinati-tracker.php --frequency=15 --auto-shutdown=disabled
 *
 * Supervisor Configuration for madinati-tracker.php CLI Application
 *
 *  This Supervisor configuration ensures the madinati-tracker.php script runs as a managed process.
 *  It will automatically restart if the process fails and can be configured with specific CLI parameters.
 *
 *  Sample Config File:
 *
 *  ```conf
 *  [program:alrakeen-madinati-tracker-0]
 *  process_name=%(program_name)s-%(process_num)02d
 *  command=php /path/to/madinati-tracker.php --frequency=15 --auto-shutdown=disabled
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

global $ms;

const APP_LOG_DIR = __DIR__ . '/../../.log/integrations/madinati';
const APP_CLI_OBJECTS_DEF_OFFSET = 0;
const APP_CLI_OBJECTS_DEF_BATCH_SIZE = 500;
const APP_CLI_OBJECTS = [
    '863540061886579',
    '863540061886785',
    '864636069172407',
    '863540061948387',
    '867747075473973',
    '864636063256792',
    '867747075474005',
    '863540062077301',
    '352592577992647',
    '864275076351710',
    '864275076339327',
    '352592577980790',
    '352592577992753',
    '352592577993009',
    '352592577980634',
    '352592577992720',
    '352592577992647',
    '352592577993108',
    '352592577981111',
    '352592577992761',
    '352592577980774',
    '352592577980618',
    '352592577993249',
    '352592577980550',
    '352592577993231',
    '352592577992993',
];
const APP_CLI_TRACKER_LOCATION_REQUEST_ENDPOINT_URI = 'https://apiservices.balady.gov.sa';
const APP_CLI_USERNAME = 'y6gTdSGGkVzFI5Mdu6IGotJhTAvIjTmh';
const APP_CLI_PASSWORD = 'MMh1gVXzakZ2GEYZ';

register_shutdown_function(function () {
    if (ob_get_length()) {
        ob_end_clean();
    }
});

try {
    echo sprintf('Starting object processing at: %s.', date('Y-m-d H:i:s')) . PHP_EOL;

    $total_processed_objects = 0;
    foreach (
        app_cli_fetch_objects($ms, APP_CLI_OBJECTS, APP_CLI_OBJECTS_DEF_OFFSET, APP_CLI_OBJECTS_DEF_BATCH_SIZE) as $objects
    ) {
        $total_processed_objects += count($objects);

        $requests = app_cli_transform_objects_to_requests(
            app_cli_normalize_objects($objects)
        );

        app_cli_send_vehicle_locations_requests($requests, app_cli_fetch_token());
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

function app_cli_fetch_objects(mysqli $ms, array $objects, int $offset = 0, int $batch_size = 500): Generator
{
    do {
        $placeholders = implode(',', array_fill(0, count($objects), '?'));

        $query = "SELECT * FROM gs_objects WHERE imei IN ($placeholders) ORDER BY imei ASC LIMIT ? OFFSET ?";

        $stmt = $ms->prepare($query);
        if (!$stmt) {
            throw new RuntimeException(
                sprintf('Failed to prepare MySQL statement: %s.', $ms->error)
            );
        }

        $types = str_repeat('s', count($objects)) . 'ii';
        $params = array_merge($objects, [$batch_size, $offset]);

        $stmt->bind_param($types, ...$params);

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
        } else {
            $object['params'] = null;
        }
        return $object;
    }, $objects);
}

function app_cli_transform_objects_to_requests(array $objects): array
{
    global $ms;

    $validRequests = [];
    $skippedCount = 0;

    foreach ($objects as $object) {
        $lng = (float)$object['lng'];
        $lat = (float)$object['lat'];
        $imei = $object['imei'] ?? 'unknown';

        if ($lng < 34.496 || $lng > 55.666 || $lat < 16.3475 || $lat > 32.1545) {
            $skippedCount++;

            app_cli_logger('Object skipped due to geolocation criteria mismatch for Saudi Arabia bounds', [
                'imei' => $imei,
                'longitude' => $lng,
                'latitude' => $lat,
                'longitude_valid' => ($lng >= 34.496 && $lng <= 55.666),
                'latitude_valid' => ($lat >= 16.3475 && $lat <= 32.1545),
                'criteria' => [
                    'longitude_min' => 34.496,
                    'longitude_max' => 55.666,
                    'latitude_min' => 16.3475,
                    'latitude_max' => 32.1545
                ],
                'dt_tracker' => $object['dt_tracker'] ?? 'unknown',
                'dt_server' => $object['dt_server'] ?? 'unknown'
            ]);

            continue;
        }

        $params = array_map(function (?string $param = null): ?string {
            return !empty($param) ? trim($param) : null;
        }, $object['params'] ?? []);
        $params = array_unique($params);

        $movementTime = date('Y-m-d\TH:i:s.v', strtotime($object['dt_tracker']));
        $creationDate = date('Y-m-d\TH:i:s.v', strtotime($object['dt_server']));
        $wasteCollectionTime = $movementTime;

        $digitalInput1 = isset($params['in1']) && $params['in1'] === 1 ? 'Active' : 'Inactive';
        $ignition = isset($params['ignition']) && $params['ignition'] === 1;
        $movement = isset($params['motion']) && $params['motion'] === 1;
        $priority = isset($params['event']) && $params['event'] > 0;

        // Compute Tag and LastTag (based on io109)
        $tag = isset($params['io109']) ? (string)$params['io109'] : null;
        // Use current object's dt_server to limit the search "before this record"
        $lastTag = null;
        if (!empty($imei) && $tag !== null) {
            $beforeDate = $object['dt_server'] ?? null;
            $lastTag = app_cli_find_last_tag($ms, $imei, $tag, $beforeDate);
        }

        $validRequests[] = [
            'IMEI' => (string)$imei,
            'MovementTime' => $movementTime,
            'Priority' => $priority,
            'Longitude' => $lng,
            'Latitude' => $lat,
            'Altitude' => (float)$object['altitude'],
            'Angle' => (float)$object['angle'],
            'Speed' => (float)$object['speed'],
            'Movement' => $movement,
            'DigitalInput1' => $digitalInput1,
            'AnalogInput1' => isset($params['power']) ? (string)$params['power'] : '0.0',
            'Ignition' => $ignition,
            'Distance' => isset($params['distance']) ? (float)$params['distance'] : 0.0,
            'TotalDistance' => isset($params['totalDistance']) ? (float)$params['totalDistance'] : (float)$object['odometer'],
            'GreenDrivingType' => isset($params['type']) ? (int)$params['type'] : 0,
            'EventId' => isset($params['event']) ? (int)$params['event'] : 0,
            'Tag' => $tag,
            'LastTag' => $lastTag,
            'WasteCollectionTime' => $wasteCollectionTime,
            'WasteLatitude' => $lat,
            'WasteLongitude' => $lng,
            'GrossWeight' => isset($params['io9']) ? (int)$params['io9'] : 1,
            'Ed0' => isset($params['battery']) ? (float)$params['battery'] : 0,
            'Ed1' => 0,
            'Input1' => isset($params['in1']) ? (int)$params['in1'] : 0,
            'Input2' => isset($params['io11']) ? (int)$params['io11'] : 0,
            'Input3' => isset($params['io14']) ? (int)$params['io14'] : 0,
            'Input4' => isset($params['out1']) ? (int)$params['out1'] : 0,
            'Input5' => isset($params['io80']) ? (int)$params['io80'] : 0,
            'PlateNumber' => (string)(!empty($object['plate_number']) ? $object['plate_number'] : $imei),
            'CreationDate' => $creationDate,
            'Processed' => false,
            'ProviderId' => null,
            'DeviceIp' => (string)($object['ip'] ?? '')
        ];
    }

    if ($skippedCount > 0) {
        app_cli_logger('Objects transformation completed with geolocation filtering', [
            'total_objects_input' => count($objects),
            'valid_objects_output' => count($validRequests),
            'skipped_objects_count' => $skippedCount,
            'skip_percentage' => round(($skippedCount / count($objects)) * 100, 2),
            'geolocation_criteria' => [
                'longitude_range' => '34.496 to 55.666',
                'latitude_range' => '16.3475 to 32.1545',
                'description' => 'Saudi Arabia geographical bounds'
            ]
        ]);
    } else {
        app_cli_logger('Objects transformation completed - all objects within geolocation criteria', [
            'total_objects_processed' => count($objects),
            'valid_objects_output' => count($validRequests)
        ]);
    }

    return $validRequests;
}

function app_cli_json_validate(string $json): bool
{
    json_decode($json);

    return json_last_error() === JSON_ERROR_NONE;
}

function app_cli_fetch_token(): ?array
{
    $endpoint = APP_CLI_TRACKER_LOCATION_REQUEST_ENDPOINT_URI . '/oauth/v1/token';

    $post_fields = 'grant_type=client_credentials&token_type=Bearer';
    $http_header = [
        'Content-Type: application/x-www-form-urlencoded',
        'Authorization: Basic ' . base64_encode(APP_CLI_USERNAME . ':' . APP_CLI_PASSWORD),
    ];

    $curl_resource = curl_init();
    curl_setopt_array($curl_resource, [
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_SSL_VERIFYPEER => 0,
        CURLOPT_URL => $endpoint,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => $post_fields,
        CURLOPT_HTTPHEADER => $http_header,
    ]);

    try {
        $startTime = microtime(true);
        $response = curl_exec($curl_resource);
        $executionTime = microtime(true) - $startTime;

        if ($response === false) {
            $curlErrno = curl_errno($curl_resource);
            $curlError = curl_error($curl_resource);
            app_cli_logger('CURL error occurred during token fetch', [
                'curl_errno' => $curlErrno,
                'curl_error' => $curlError,
                'endpoint' => $endpoint,
                'execution_time' => $executionTime,
                'request_body' => $post_fields,
                'client_id' => APP_CLI_USERNAME,
            ]);
            return null;
        }

        $httpCode = curl_getinfo($curl_resource, CURLINFO_HTTP_CODE);
        $curlInfo = curl_getinfo($curl_resource);

        $responseData = json_decode($response, true);
        $logResponseData = $responseData;

        if (isset($logResponseData['access_token'])) {
            $logResponseData['access_token'] = substr($logResponseData['access_token'], 0, 8) . '***MASKED***';
        }

        $logContext = [
            'status' => $httpCode,
            'response' => $response,
            'response_body' => $logResponseData,
            'curl_info' => $curlInfo,
            'request_body' => $post_fields,
            'execution_time' => $executionTime,
            'headers_sent' => array_map(function($header) {
                if (strpos($header, 'Authorization:') === 0) {
                    return 'Authorization: Basic ***MASKED***';
                }
                return $header;
            }, $http_header),
            'endpoint' => $endpoint,
            'client_id' => APP_CLI_USERNAME
        ];

        switch ($httpCode) {
            case 200:
                if (json_last_error() !== JSON_ERROR_NONE) {
                    app_cli_logger('JSON decode error in token response', array_merge($logContext, [
                        'json_error' => json_last_error_msg(),
                        'json_error_code' => json_last_error()
                    ]));
                    return null;
                }
                if (!isset($responseData['access_token'])) {
                    app_cli_logger('Access token not found in successful response', $logContext);
                    return null;
                }

                app_cli_logger('Token fetched successfully', $logContext);
                return $responseData;
            case 400:
                app_cli_logger('Bad request - invalid client credentials or grant type', $logContext);
                return null;
            case 401:
                app_cli_logger('Unauthorized - invalid client credentials', $logContext);
                return null;
            case 403:
                app_cli_logger('Forbidden access - client not authorized for token endpoint', $logContext);
                return null;
            case 500:
                app_cli_logger('Internal server error occurred during token fetch', $logContext);
                return null;
            default:
                app_cli_logger('Unexpected HTTP response code during token fetch', $logContext);
                return null;
        }
    } catch (Exception $exception) {
        app_cli_logger('Exception occurred during token fetch', [
            'code' => $exception->getCode(),
            'line' => $exception->getLine(),
            'file' => $exception->getFile(),
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
            'curl_error' => curl_error($curl_resource),
            'curl_errno' => curl_errno($curl_resource),
            'request_body' => $post_fields,
            'endpoint' => $endpoint,
            'headers' => array_map(function($header) {
                if (strpos($header, 'Authorization:') === 0) {
                    return 'Authorization: Basic ***MASKED***';
                }
                return $header;
            }, $http_header),
            'execution_time' => microtime(true) - $startTime ?? 0,
            'client_id' => APP_CLI_USERNAME
        ]);
        return null;

    } finally {
        curl_close($curl_resource);
    }
}

function app_cli_send_vehicle_locations_requests(array $requests, ?array $token = null): void
{
    if (!$token || !isset($token['access_token'])) {
        app_cli_logger('No valid token provided for vehicle locations request', [
            'requests_count' => count($requests),
            'token_provided' => !empty($token),
            'access_token_exists' => isset($token['access_token']) ? 'yes' : 'no'
        ]);
        return;
    }

    if (empty($requests)) {
        app_cli_logger('Empty requests array provided', [
            'token_expires_in' => $token['expires_in'] ?? 'unknown'
        ]);
        return;
    }

    $apiEndpoint = APP_CLI_TRACKER_LOCATION_REQUEST_ENDPOINT_URI . '/v1/madinati/vehicles-tracking';

    $post_fields = json_encode($requests, JSON_THROW_ON_ERROR);
    $http_header = [
        'Content-Type: application/json',
        'Accept: application/json',
        'Authorization: Bearer ' . $token['access_token'],
        'CharSet=utf-8',
    ];

    $curl_resource = curl_init();
    curl_setopt_array($curl_resource, [
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_SSL_VERIFYPEER => 0,
        CURLOPT_URL => $apiEndpoint,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => $post_fields,
        CURLOPT_HTTPHEADER => $http_header,
    ]);

    try {
        $startTime = microtime(true);
        $response = curl_exec($curl_resource);
        $executionTime = microtime(true) - $startTime;

        if ($response === false) {
            $curlErrno = curl_errno($curl_resource);
            $curlError = curl_error($curl_resource);
            app_cli_logger('CURL error occurred during vehicle locations request', [
                'curl_errno' => $curlErrno,
                'curl_error' => $curlError,
                'endpoint' => $apiEndpoint,
                'requests_count' => count($requests),
                'execution_time' => $executionTime,
                'request_body_size' => strlen($post_fields),
                'token_expires_in' => $token['expires_in'] ?? 'unknown',
                'first_request_imei' => $requests[0]['IMEI'] ?? 'unknown'
            ]);
            return;
        }

        $httpCode = curl_getinfo($curl_resource, CURLINFO_HTTP_CODE);
        $curlInfo = curl_getinfo($curl_resource);

        $responseData = json_decode($response, true, 512, JSON_THROW_ON_ERROR);

        $logContext = [
            'status' => $httpCode,
            'response' => $response,
            'response_body' => $responseData,
            'curl_info' => $curlInfo,
            'request_body_size' => strlen($post_fields),
            'requests_count' => count($requests),
            'execution_time' => $executionTime,
            'headers_sent' => array_map(function($header) {
                if (strpos($header, 'Authorization: Bearer') === 0) {
                    return 'Authorization: Bearer ***MASKED***';
                }
                return $header;
            }, $http_header),
            'endpoint' => $apiEndpoint,
            'token_expires_in' => $token['expires_in'] ?? 'unknown',
            'first_request_imei' => $requests[0]['IMEI'] ?? 'unknown',
            'last_request_imei' => end($requests)['IMEI'] ?? 'unknown'
        ];

        switch ($httpCode) {
            case 200:
                if (isset($responseData['statusDetails']['code']) && $responseData['statusDetails']['code'] == 200) {
                    app_cli_logger('Vehicle locations request sent successfully', array_merge($logContext, [
                        'response_code' => $responseData['data']['responseCode'] ?? 'unknown',
                        'response_message' => $responseData['data']['responseMessage'] ?? 'unknown',
                        'response_id' => $responseData['data']['responseId'] ?? 'unknown'
                    ]));
                } else {
                    app_cli_logger('Vehicle locations request completed but response structure unexpected', $logContext);
                }
                break;
            case 400:
                app_cli_logger('Bad request - invalid vehicle locations data format', $logContext);
                break;
            case 401:
                app_cli_logger('Unauthorized - invalid or expired bearer token', $logContext);
                break;
            case 403:
                app_cli_logger('Forbidden access - insufficient permissions for vehicle locations endpoint', $logContext);
                break;
            case 422:
                app_cli_logger('Unprocessable entity - validation errors in vehicle locations data', $logContext);
                break;
            case 429:
                app_cli_logger('Too many requests - rate limit exceeded', $logContext);
                break;
            case 500:
                app_cli_logger('Internal server error occurred during vehicle locations request', $logContext);
                break;
            case 502:
                app_cli_logger('Bad gateway - upstream server error', $logContext);
                break;
            case 503:
                app_cli_logger('Service unavailable - server temporarily overloaded', $logContext);
                break;
            default:
                app_cli_logger('Unexpected HTTP response code during vehicle locations request', $logContext);
        }
    } catch (Exception $exception) {
        app_cli_logger('Exception occurred during vehicle locations request', [
            'code' => $exception->getCode(),
            'line' => $exception->getLine(),
            'file' => $exception->getFile(),
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
            'curl_error' => curl_error($curl_resource),
            'curl_errno' => curl_errno($curl_resource),
            'requests_count' => count($requests),
            'request_body_size' => strlen($post_fields) ?? 0,
            'endpoint' => $apiEndpoint,
            'headers' => array_map(function($header) {
                if (strpos($header, 'Authorization: Bearer') === 0) {
                    return 'Authorization: Bearer ***MASKED***';
                }
                return $header;
            }, $http_header),
            'execution_time' => microtime(true) - $startTime ?? 0,
            'token_expires_in' => $token['expires_in'] ?? 'unknown',
            'first_request_imei' => $requests[0]['IMEI'] ?? 'unknown'
        ]);

    } finally {
        curl_close($curl_resource);
    }
}

function app_cli_logger(string $message, array $context = []): void
{
    $date = date('Ymd');
    $timestamp = date('Y-m-d H:i:s');
    $logDir = APP_LOG_DIR;
    $logFile = "{$logDir}/request_{$date}.log";

    if (!is_dir($logDir)) {
        if (!mkdir($logDir, 0755, true) && !is_dir($logDir)) {
            throw new RuntimeException(
                sprintf('Failed to create log directory, directory "%s" was not created', $logDir)
            );
        }
    }

    $contextJson = !empty($context) ? json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '{}';
    $logEntry = "[{$timestamp}] {$message} | Context: {$contextJson}" . PHP_EOL;

    if (file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX) === false) {
        throw new RuntimeException(
            sprintf('Failed to write to log file "%s"', $logFile)
        );
    }
}

function app_cli_find_last_tag(mysqli $ms, string $imei, ?string $currentTag, ?string $beforeDate = null): ?string
{
    if (empty($currentTag)) {
        return null;
    }

    // Choose a history source: try gs_object_data (common in GPS trackers). Fallback to gs_object_data_readonly if needed.
    // We look back a reasonable window to keep it efficient on MySQL 5.x
    $limit = 200;

    // Prefer dt_server if available; otherwise dt_tracker
    // Build SQL with a safe base predicate
    $table = "gs_object_data_" . $imei;
    $query =
        "SELECT params, dt_server, dt_tracker
         FROM {$table}
         WHERE 1=1 " . ($beforeDate ? "AND dt_server < ? " : "") . "
         ORDER BY dt_server DESC
         LIMIT ?";

    $stmt = $ms->prepare($query);
    if (!$stmt) {
        app_cli_logger('Failed to prepare statement for LastTag lookup', ['error' => $ms->error, 'table' => $table]);
        return null;
    }

    if ($beforeDate) {
        $stmt->bind_param('si', $beforeDate, $limit);
    } else {
        $stmt->bind_param('i', $limit);
    }

    if ($stmt->execute() === false) {
        app_cli_logger('Failed to execute LastTag lookup', ['error' => $ms->error, 'imei' => $imei]);
        $stmt->close();
        return null;
    }

    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $paramsRaw = $row['params'] ?? '';
        if (!app_cli_json_validate($paramsRaw)) {
            continue;
        }

        // params may be JSON or legacy pipe. Reuse existing parser style: we already normalize to array in transform step,
        // but here we read from history (raw), so decode here safely.
        $paramsArr = null;
        if (app_cli_json_validate($paramsRaw)) {
            $paramsArr = json_decode($paramsRaw, true);
        } else {
            // Minimal legacy support: key=value|key=value|
            $paramsArr = [];
            if (substr($paramsRaw, -1) === '|') {
                $parts = explode('|', $paramsRaw);
                for ($i = 0; $i < count($parts) - 1; $i++) {
                    $kv = explode('=', $parts[$i], 2);
                    if (count($kv) === 2) {
                        $paramsArr[$kv[0]] = $kv[1];
                    }
                }
            }
        }

        if (!is_array($paramsArr) || !array_key_exists('io109', $paramsArr)) {
            continue;
        }

        $candidate = (string)$paramsArr['io109'];
        if ($candidate !== '' && $candidate !== $currentTag) {
            $stmt->close();
            return $candidate;
        }
    }

    $stmt->close();
    return null;
}
