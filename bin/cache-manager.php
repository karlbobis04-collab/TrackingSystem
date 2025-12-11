<?php

/**
 * CLI Application: cache-manager.php
 *
 * Purpose:
 *   Cleanup filesystem cache using CacheManager:
 *   - expired: delete only expired/invalid cache items
 *   - tags: delete tag index files only
 *   - all: clear the entire cache pool and tags
 *
 * Usage:
 *   php cache-cleanup.php --mode=<expired|all|tags> [--frequency=<seconds>] [--auto-shutdown=<enabled|disabled>]
 */

declare(strict_types=1);

if (php_sapi_name() !== 'cli') {
    header('HTTP/1.1 403 Forbidden');
    header('Content-type: text/plain');
    echo 'This script can only be executed via CLI.';
    exit(0);
}

date_default_timezone_set('UTC');

error_reporting(E_ALL | E_DEPRECATED & E_NOTICE);
ini_set('display_errors', '1');

require_once __DIR__ . '/../tools/cache/cache.php';

const MODE_CLEANUP_ALL = 'cleanup-all';
const MODE_CLEANUP_POOL = 'cleanup-pool';
const MODE_CLEANUP_TAGS = 'cleanup-tags';
const MODE_CLEANUP_EXPIRED = 'cleanup-expired';
const MODE_DEFAULT = MODE_CLEANUP_EXPIRED;
const MIN_FREQUENCY = 15;

$options = getopt('', ['mode::', 'frequency::', 'auto-shutdown::']);

$mode = isset($options['mode']) ? trim((string)$options['mode']) : MODE_DEFAULT;
if (!in_array($mode, [MODE_CLEANUP_ALL, MODE_CLEANUP_EXPIRED, MODE_CLEANUP_TAGS], true)) {
    fwrite(STDERR, 'Invalid --mode. Allowed values: cleanup-all, cleanup-pool, cleanup-tags, cleanup-expired.' . PHP_EOL);
    exit(1);
}

$autoShutdown = isset($options['auto-shutdown']) ? trim((string)$options['auto-shutdown']) : 'enabled';
if (!in_array($autoShutdown, ['enabled', 'disabled'], true)) {
    fwrite(STDERR, 'Invalid --auto-shutdown. Allowed: enabled, disabled.' . PHP_EOL);
    exit(1);
}

$frequency = isset($options['frequency']) ? (int)$options['frequency'] : 0;
if ($autoShutdown === 'disabled' && $frequency < MIN_FREQUENCY) {
    fwrite(STDERR, 'Invalid --frequency. Must be >= ' . MIN_FREQUENCY . ' when auto-shutdown=disabled.' . PHP_EOL);
    exit(1);
}

function app_cli_cleanup_once(string $mode): int
{
    echo sprintf('[%s] cache-cleanup start mode=%s', date('Y-m-d H:i:s'), $mode) . PHP_EOL;

    try {
        switch ($mode) {
            case MODE_CLEANUP_ALL:
                $poolCleared = cache_cleanup_cache_pool();
                echo sprintf('[%s] pool cleared: %s', date('Y-m-d H:i:s'), $poolCleared ? 'yes' : 'no') . PHP_EOL;

                $tagsCleared = cache_cleanup_cache_tags();
                echo sprintf('[%s] tags cleared: %s', date('Y-m-d H:i:s'), $tagsCleared ? 'yes' : 'no') . PHP_EOL;
                echo sprintf('[%s] cache-cleanup done', date('Y-m-d H:i:s')) . PHP_EOL;
                return 0;

            case MODE_CLEANUP_POOL:
                $poolCleared = cache_cleanup_cache_pool();
                echo sprintf('[%s] pool cleared: %s', date('Y-m-d H:i:s'), $poolCleared ? 'yes' : 'no') . PHP_EOL;
                echo sprintf('[%s] cache-cleanup done', date('Y-m-d H:i:s')) . PHP_EOL;
                return 0;

            case MODE_CLEANUP_TAGS:
                $tagsCleared = cache_cleanup_cache_tags();
                echo sprintf('[%s] tags cleared: %s', date('Y-m-d H:i:s'), $tagsCleared ? 'yes' : 'no') . PHP_EOL;
                echo sprintf('[%s] cache-cleanup done', date('Y-m-d H:i:s')) . PHP_EOL;
                return 0;

            case MODE_CLEANUP_EXPIRED:
                $removed = cache_cleanup_expired();
                echo sprintf('[%s] expired removed=%d', date('Y-m-d H:i:s'), $removed) . PHP_EOL;
                echo sprintf('[%s] cache-cleanup done', date('Y-m-d H:i:s')) . PHP_EOL;
                return 0;

            default:
                throw new RuntimeException('Invalid mode: ' . $mode);
        }
    } catch (Throwable $e) {
        fwrite(STDERR, sprintf('[%s] cache-cleanup error: %s', date('Y-m-d H:i:s'), $e->getMessage()) . PHP_EOL);
        return 1;
    }
}

if ($autoShutdown === 'enabled') {
    $code = app_cli_cleanup_once($mode);

    exit($code);
}

while (true) {
    app_cli_cleanup_once($mode);
    sleep($frequency);
}
