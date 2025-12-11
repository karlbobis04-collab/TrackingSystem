<?php

/**
 * CLI Application: afaqy-tracker.php
 *
 * This script serves to manage and control certain operations via the command-line interface (CLI).
 * It accepts several command-line arguments to control various settings and behaviors dynamically.
 *
 * Usage:
 *   php afaqy-tracker.php [--status=<status>] [--frequency=<seconds>] [--auto-shutdown=<option>]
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
 *   - php afaqy-tracker.php --frequency=15 --auto-shutdown=enabled
 *   - php afaqy-tracker.php --frequency=15 --auto-shutdown=disabled
 *
 * Supervisor Configuration for afaqy-tracker.php CLI Application
 *
 *  This Supervisor configuration ensures the afaqy-tracker.php script runs as a managed process.
 *  It will automatically restart if the process fails and can be configured with specific CLI parameters.
 *
 *  Sample Config File:
 *
 *  ```conf
 *  [program:alrakeen-afaqy-tracker-0]
 *  process_name=%(program_name)s-%(process_num)02d
 *  command=php /path/to/afaqy-tracker.php --frequency=15 --auto-shutdown=disabled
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

const APP_LOG_DIR = __DIR__ . '/../../.log/integrations/afaqy';
const APP_CLI_OBJECTS_DEF_OFFSET = 0;
const APP_CLI_OBJECTS_DEF_BATCH_SIZE = 500;
const APP_CLI_OBJECTS = [
    '357073290324215',
    '359632103883770',
    '864547032081387',
    '359632103883697',
    '359632105651001',
    '359632105631250',
    '359632107764133',
    '359632105643404',
    '359632107900299',
    '359632102136386',
    '359632104215865',
    '359632104518714',
    '359632107764000',
    '359632107804897',
    '359632107454354',
    '359632105643321',
    '359632105374034',
    '359632104734337',
    '867747070541287',
    '359632106808238',
    '867747072693268',
    '867747072693269',
    '357073296503010',
    '866907058152025',
    '867747075543742',
    '867747075406718',
    '867747075047678',
    '867747075534402',
    '867747075418226',
    '867747075377216',
    '867747075401842',
    '867747075386266',
    '867747075406692',
    '867747075385870',
    '359632105403502',
    '868373076464900',
    '868373076512070',
    '868373076585001',
    '863738070780458',
    '868373076513540',
    '866344053867912',
    '359632102254122',
    '359632105373994',
    '359632104514531',
    '359632104188724',
    '357544375096274',
    '359632107813971',
    '359632103864614',
];
const APP_CLI_TRACKER_LOCATION_REQUEST_TEMPLATE = [
    'vehicleLocations' => null,
    'activity' => 'DEFAULT',
];
const APP_CLI_TRACKER_LOCATION_REQUEST_ENDPOINT_URI = 'http://212.70.49.110:12054';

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

        foreach ($requests as $request) {
            app_cli_send_vehicle_locations_request($request);
        }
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

        $query = "SELECT imei, lat, lng, speed, altitude, dt_tracker, params FROM gs_objects WHERE imei IN ($placeholders) ORDER BY imei ASC LIMIT ? OFFSET ?";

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
    return array_map(function (array $object): array {
        $params = array_map(function (?string $param = null): ?string {
            return !empty($param) ? trim($param) : null;
        }, $object['params'] ?? []);
        $params = array_unique($params);

        return [
            'deviceid' => (string)$object['imei'],
            'timestamp' => (string)strtotime($object['dt_tracker']),
            'lat' => (string)$object['lat'],
            'lon' => (string)$object['lng'],
            'location' => sprintf('%s,%s', $object['lat'], $object['lng']),
            'speed' => (string)$object['speed'],
            'bearing' => '0',
            'altitude' => (string)$object['altitude'],
            'accuracy' => isset($params['gpslev']) ? (string)$params['gpslev'] : '0',
            'batt' => isset($params['power']) ? (string)$params['power'] : '0',
            'hdop' => '0',
            'sat' => isset($params['sat']) ? (string)$params['sat'] : '0',
            'params' => $params,
        ];
    }, $objects);
}

function app_cli_json_validate(string $json): bool
{
    json_decode($json);

    return json_last_error() === JSON_ERROR_NONE;
}

function app_cli_send_vehicle_locations_request(array $request): void
{
    $post_fields = json_encode($request);
    $http_header = [
        'Content-Type: application/json',
        'Accept: application/json',
        'CharSet=utf-8',
    ];

    $curl_resource = curl_init();
    curl_setopt_array($curl_resource, [
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_SSL_VERIFYPEER => 0,
        CURLOPT_URL => APP_CLI_TRACKER_LOCATION_REQUEST_ENDPOINT_URI,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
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
            app_cli_logger('CURL error occurred', [
                'curl_errno' => $curlErrno,
                'curl_error' => $curlError,
                'endpoint' => APP_CLI_TRACKER_LOCATION_REQUEST_ENDPOINT_URI,
                'request' => $request,
                'execution_time' => $executionTime,
                'request_body' => json_decode($post_fields, true),
            ]);
            return;
        }

        $httpCode = curl_getinfo($curl_resource, CURLINFO_HTTP_CODE);
        $curlInfo = curl_getinfo($curl_resource);

        $logContext = [
            'status' => $httpCode,
            'response' => $response,
            'response_body' => json_decode($response, true),
            'curl_info' => $curlInfo,
            'request_body' => json_decode($post_fields, true),
            'execution_time' => $executionTime,
            'headers_sent' => $http_header,
            'endpoint' => APP_CLI_TRACKER_LOCATION_REQUEST_ENDPOINT_URI,
            'request' => $request
        ];

        switch ($httpCode) {
            case 200:
                app_cli_logger('Request sent successfully', $logContext);
                break;
            case 400:
                app_cli_logger('Forbidden access - invalid API key or insufficient permissions', $logContext);
                break;
            case 500:
                app_cli_logger('Internal server error occurred', $logContext);
                break;
            default:
                app_cli_logger('Unexpected HTTP response code', $logContext);
        }
    } catch (Exception $exception) {
        app_cli_logger('Exception occurred during request send', [
            'code' => $exception->getCode(),
            'line' => $exception->getLine(),
            'file' => $exception->getFile(),
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
            'curl_error' => curl_error($curl_resource),
            'curl_errno' => curl_errno($curl_resource),
            'request' => $request,
            'request_body' => json_decode($post_fields, true),
            'endpoint' => APP_CLI_TRACKER_LOCATION_REQUEST_ENDPOINT_URI,
            'headers' => $http_header,
            'execution_time' => microtime(true) - $startTime ?? 0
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
