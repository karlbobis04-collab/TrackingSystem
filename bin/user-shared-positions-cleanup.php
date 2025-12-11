<?php

/**
 * CLI Application: user-shared-positions-cleanup.php
 *
 * This script is designed to clean up shared positions associated with user accounts
 * that are no longer valid or needed. It ensures data consistency and optimizes resource usage.
 * Notifications are sent based on predefined rules and schedules.
 * The operations are initiated and controlled via the command-line interface (CLI), with several customizable
 * options provided as arguments.
 *
 * Usage:
 *   php user-shared-positions-cleanup.php [--frequency=<seconds>] [--auto-shutdown=<option>]
 *
 * Options:
 *   --frequency=<seconds>    Set the frequency (in seconds) for repeating an action.
 *                            Must be 15 seconds or greater.
 *                            Default: null.
 *                            Example: --frequency=3600
 *
 *   --auto-shutdown=<option> Enable or disable auto-shutdown functionality.
 *                            Allowed values: enabled, disabled.
 *                            Default: null.
 *                            Example: --auto-shutdown=enabled
 *                            Example: --auto-shutdown=disabled
 *
 * Examples:
 *   - php user-shared-positions-cleanup.php --frequency=3600 --auto-shutdown=enabled
 *   - php user-shared-positions-cleanup.php --frequency=3600 --auto-shutdown=disabled
 *
 * Supervisor Configuration for user-shared-positions-cleanup.php CLI Application
 *
 *  This Supervisor configuration ensures the user-shared-positions-cleanup.php script operates as a managed process.
 *  It provides the necessary setup for automatic restarts and specific CLI parameterization.
 *
 *  Sample Config File:
 *
 *  ```conf
 *  [program:alrakeen-user-resources-cleanup]
 *  process_name=%(program_name)s
 *  command=php /path/to/user-shared-positions-cleanup.php --frequency=3600 --auto-shutdown=disabled
 *  autostart=true
 *  autorestart=true
 *  stopasgroup=true
 *  killasgroup=true
 *  user=www-data
 *  startretries=5
 *  numprocs=1
 *  startsecs=0
 *  stderr_logfile=/var/log/supervisor/%(program_name)s.stderr.log
 *  stderr_logfile_maxbytes=8MB
 *  stdout_logfile=/var/log/supervisor/%(program_name)s.stdout.log
 *  stdout_logfile_maxbytes=8MB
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
ini_set('display_errors', '1');

ob_start();
require_once __DIR__ . '/../server/s_service.php';
ob_end_clean();

global $ms;

register_shutdown_function(function () {
    if (ob_get_length()) {
        ob_end_clean();
    }
});

try {
    echo sprintf('Starting process for %s at: %s.', basename(__FILE__), date('Y-m-d H:i:s')) . PHP_EOL;
    serviceCheckSharePositionDateLimit();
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
