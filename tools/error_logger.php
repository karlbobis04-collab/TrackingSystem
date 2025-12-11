<?php

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
set_time_limit(3600);
ini_set('memory_limit', '4096M');

date_default_timezone_set('UTC');

const APP_ERROR_LOGGER_ENABLED = true;
const APP_ERROR_LOGGER_LOG_STORAGE_PATH = '/var/www/.log/errors';

if (APP_ERROR_LOGGER_ENABLED) {
    set_error_handler('app_error_logger_error_handler');
    set_exception_handler('app_error_logger_exception_handler');
    register_shutdown_function('app_error_logger_shutdown_handler');
}

function app_error_logger_error_handler($errno, $errstr, $errfile, $errline): void
{
    if (!APP_ERROR_LOGGER_ENABLED) {
        return;
    }

    $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);
    $stack_trace = app_error_logger_get_stack_trace($backtrace);

    app_error_logger_write_log_message(
        sprintf('Error: [%s] %s in %s on line %d', $errno, $errstr, $errfile, $errline),
        $stack_trace,
    );
}

function app_error_logger_exception_handler($exception): void
{
    if (!APP_ERROR_LOGGER_ENABLED) {
        return;
    }

    $backtrace = $exception->getTrace();
    $stack_trace = app_error_logger_get_stack_trace($backtrace);

    app_error_logger_write_log_message(
        sprintf('Exception: %s in %s on line %d', $exception->getMessage(), $exception->getFile(), $exception->getLine()),
        $stack_trace,
    );
}

function app_error_logger_shutdown_handler(): void
{
    if (!APP_ERROR_LOGGER_ENABLED) {
        return;
    }

    $error = error_get_last();
    if ($error !== null) {
        app_error_logger_write_log_message(
            sprintf('Shutdown Error: [%s] %s in %s on line %d', $error['type'], $error['message'], $error['file'], $error['line']),
        );
    }
}

function app_error_logger_write_log_message(string $message, string $stack_trace = ''): void
{
    if (!APP_ERROR_LOGGER_ENABLED) {
        return;
    }

    $log_file = APP_ERROR_LOGGER_LOG_STORAGE_PATH . '/app_error_log_' . date('Ymd') . '.log';
    $log_message = sprintf('[%s]: %s, Stack trace: %s', date('Y-m-d H:i:s'), $message, $stack_trace) . PHP_EOL;

    file_put_contents($log_file, $log_message, FILE_APPEND);
}

function app_error_logger_get_stack_trace($backtrace): string
{
    if (!APP_ERROR_LOGGER_ENABLED) {
        return '';
    }

    $stack_trace = '';

    foreach ($backtrace as $index => $trace) {
        $file = $trace['file'] ?? 'unknown file';
        $line = $trace['line'] ?? 'unknown line';
        $function = $trace['function'] ?? 'unknown function';
        $stack_trace .= sprintf('#%d %s in %s on line %d', $index, $function, $file, $line);
    }

    return $stack_trace;
}
