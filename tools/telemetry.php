<?php

declare(strict_types=1);

/**
 * @todo: move all constants to a configuration file
 */
const APP_LOG_DIR = __DIR__ . '/../.log/telemetry';
const APP_TELEMETRY_ENABLED = false;
const APP_TELEMETRY_ENVIRONMENT = 'dev';
const APP_TELEMETRY_API_KEY = 'APP_TELEMETRY_API_KEY';
const APP_TELEMETRY_API_HTTP_ID = 'APP_TELEMETRY_API_HTTP_ID';
const APP_TELEMETRY_API_ENDPOINT_TEST_URI = 'APP_TELEMETRY_API_ENDPOINT_TEST_URI';
const APP_TELEMETRY_API_ENDPOINT_PROD_URI = 'APP_TELEMETRY_API_ENDPOINT_PROD_URI';
const APP_TELEMETRY_CONTRACTOR_NAME = 'APP_TELEMETRY_CONTRACTOR_NAME';
const APP_TELEMETRY_TRACKING_SYSTEM = 'APP_TELEMETRY_TRACKING_SYSTEM';
const APP_TELEMETRY_ALLOWED_OBJECTS = [
    '864454079445460',
    '867747075036945',
    '864454079367185',
    '864454077927287',
    '864454079364174',
];

function telemetry_send(array $telemetry): void
{
    if (!APP_TELEMETRY_ENABLED) {
        telemetry_logger('Telemetry is disabled', ['telemetry' => $telemetry,]);
        return;
    }

    if (empty($telemetry['imei']) || !in_array($telemetry['imei'], APP_TELEMETRY_ALLOWED_OBJECTS, true)) {
        telemetry_logger('Telemetry IMEI is not allowed or not set', ['telemetry' => $telemetry,]);
        return;
    }

    if (empty(APP_TELEMETRY_API_KEY) || empty(APP_TELEMETRY_API_HTTP_ID)) {
        telemetry_logger('Telemetry API key or HTTP ID is not set', ['telemetry' => $telemetry,]);
        return;
    }

    $headers = [
        'Content-Type: application/json',
        'x-api-key: ' . APP_TELEMETRY_API_KEY,
        'x-api-http-id: ' . APP_TELEMETRY_API_HTTP_ID,
    ];

    $requestBody = json_encode([
        'timestamp' => $telemetry['timestamp'],
        'imei' => $telemetry['imei'],
        'long' => $telemetry['longitude'],
        'lat' => $telemetry['latitude'],
        'altitude' => $telemetry['altitude'],
        'angle' => $telemetry['angle'],
        'satellites' => $telemetry['satellites'],
        'speed' => $telemetry['speed'],
        'signalStrength' => $telemetry['signal_strength'],
        'ignition' => (bool) $telemetry['ignition'],
        'movement' => isset($telemetry['movement']) ? (bool) $telemetry['movement'] : null,
        'sleepMode' => $telemetry['sleep_mode'] ?? null,
        'externalVoltage' => $telemetry['external_voltage'] ?? null,
        'batteryVoltage' => $telemetry['battery_voltage'] ?? null,
        'batteryCurrent' => $telemetry['battery_current'] ?? null,
        'odometer' => $telemetry['odometer'],
        'weight' => $telemetry['weight'] ?? null,
        'contractorName' => $telemetry['contractor_name'] ?? APP_TELEMETRY_CONTRACTOR_NAME,
        'trackingSystem' => $telemetry['tracking_system'] ?? APP_TELEMETRY_TRACKING_SYSTEM,
    ]);

    if ($requestBody === false) {
        telemetry_logger('Failed to encode telemetry data', ['error' => json_last_error_msg()]);
        return;
    }

    $endpoint = APP_TELEMETRY_ENVIRONMENT === 'prod' ?
        APP_TELEMETRY_API_ENDPOINT_PROD_URI :
        APP_TELEMETRY_API_ENDPOINT_TEST_URI;

    telemetry_logger('Preparing to send telemetry request', [
        'endpoint' => $endpoint,
        'headers' => $headers,
        'request_body' => json_decode($requestBody, true),
        'environment' => APP_TELEMETRY_ENVIRONMENT
    ]);

    $ch = curl_init($endpoint);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $requestBody);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

    try {
        $startTime = microtime(true);
        $response = curl_exec($ch);
        $executionTime = microtime(true) - $startTime;

        if ($response === false) {
            $curlErrno = curl_errno($ch);
            $curlError = curl_error($ch);
            telemetry_logger('CURL error occurred', [
                'curl_errno' => $curlErrno,
                'curl_error' => $curlError,
                'endpoint' => $endpoint,
                'telemetry' => $telemetry,
                'execution_time' => $executionTime,
                'request_body' => json_decode($requestBody, true),
            ]);
            return;
        }

        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlInfo = curl_getinfo($ch);

        $logContext = [
            'status' => $httpCode,
            'response' => $response,
            'response_body' => json_decode($response, true),
            'curl_info' => $curlInfo,
            'request_body' => json_decode($requestBody, true),
            'execution_time' => $executionTime,
            'headers_sent' => $headers,
            'endpoint' => $endpoint,
            'telemetry' => $telemetry
        ];

        switch ($httpCode) {
            case 204:
                telemetry_logger('Telemetry sent successfully', $logContext);
                break;
            case 403:
                telemetry_logger('Forbidden access - invalid API key or insufficient permissions', $logContext);
                break;
            case 500:
                telemetry_logger('Internal server error occurred', $logContext);
                break;
            default:
                telemetry_logger('Unexpected HTTP response code', $logContext);
        }
    } catch (Exception $exception) {
        telemetry_logger('Exception occurred during telemetry send', [
            'code' => $exception->getCode(),
            'line' => $exception->getLine(),
            'file' => $exception->getFile(),
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
            'curl_error' => curl_error($ch),
            'curl_errno' => curl_errno($ch),
            'telemetry' => $telemetry,
            'request_body' => json_decode($requestBody, true),
            'endpoint' => $endpoint,
            'headers' => $headers,
            'execution_time' => microtime(true) - $startTime ?? 0
        ]);
    } finally {
        curl_close($ch);
    }
}

function telemetry_logger(string $message, array $context = []): void
{
    $date = date('Ymd');
    $timestamp = date('Y-m-d H:i:s');
    $logDir = APP_LOG_DIR;
    $logFile = "{$logDir}/telemetry_{$date}.log";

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
