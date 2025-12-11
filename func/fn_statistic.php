<?php

set_time_limit(36000);
ini_set('memory_limit', '65536M');

session_start();

include('../init.php');
include('fn_common.php');
include('../tools/sms.php');

require_once __DIR__ . '/../func/fn_route.php';
require_once __DIR__ . '/../tools/cache/cache.php';
require_once __DIR__ . '/../tools/statistic/statistic.php';
require_once __DIR__ . '/../tools/statistic/statistic_data.php';
require_once __DIR__ . '/../tools/user/user_data.php';

// checkUserSession();

// loadLanguage($_SESSION['language'], $_SESSION['units']);

// if ($_SESSION['privileges'] === 'subuser') {
// $user_id = $_SESSION['manager_id'];
// } else {
// $user_id = $_SESSION['user_id'];
// }

$get_command = isset($_GET['cmd']) ? trim($_GET['cmd']) : null;
$post_command = isset($_POST['cmd']) ? trim($_POST['cmd']) : null;

function fn_statistic_error_response_bad_request(string $message, string $error = 'Bad Request'): void
{
    header('HTTP/1.1 400 Bad Request');
    header('Content-Type: application/json');
    echo json_encode(['error' => $error, 'message' => $message], JSON_THROW_ON_ERROR);
    exit(0);
}

function fn_statistic_error_response_not_found(string $message, string $error = 'Not Found'): void
{
    header('HTTP/1.1 404 Not Found');
    header('Content-Type: application/json');
    echo json_encode(['error' => $error, 'message' => $message], JSON_THROW_ON_ERROR);
    exit(0);
}

function fn_statistic_error_response_no_content(): void
{
    header('HTTP/1.1 204 No Content');
    header('Content-Length: 0');
    exit(0);
}

function fn_statistic_success_response(string $content): void
{
    header('HTTP/1.1 200 OK');
    header('Content-Type: application/json');
    echo $content;
    exit(0);
}

/**
 * @throws JsonException
 */
function fn_statistic_filters_normalize_request_filters(int $user_id, $raw): array
{
    global $ms;

    $get_request_filter = static function ($arr, $key) {
        return is_array($arr) && !empty($arr[$key]) ? $arr[$key] : null;
    };

    if (is_string($raw)) {
        $normalized = json_decode(stripslashes($raw), true, 512, JSON_THROW_ON_ERROR);
    } else {
        $normalized = $raw;
    }

    $identifier = md5(json_encode([
        'user_id' => $user_id,
        'normalized' => $normalized,
    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    $cache_key = cache_build_cache_key(
        'statistic_filters',
        [
            'identifier' => $identifier,
        ],
    );

    $cache_data = cache_get_cache($cache_key);
    if (!$cache_data) {
        $models = $get_request_filter($normalized, 'models');
        $regions = $get_request_filter($normalized, 'regions');
        $projects = $get_request_filter($normalized, 'projects');
        $departments = $get_request_filter($normalized, 'departments');
        $criteria = $get_request_filter($normalized, 'criteria');

        $filters = [
            'models' => $models,
            'regions' => $regions,
            'projects' => $projects,
            'departments' => $departments,
            'criteria' => !empty($criteria) ? $criteria : 'OR',
        ];

        if (!empty($filters['models'])) {
            $query = "SELECT imei, model FROM gs_objects WHERE imei='" . $filters['models'] . "' LIMIT 1";
            $object = mysqli_fetch_array(mysqli_query($ms, $query), MYSQLI_ASSOC);
            if (!empty($object['model'])) {
                $filters['models'] = $object['model'];
            }
        }

        $cache_data = $filters;

        cache_set_cache(
            $cache_key,
            $cache_data,
            60 * 5,
            cache_build_cache_tags(['statistic_filters']),
        );
    }

    return $cache_data;
}

if ($get_command === 'load-overspeed-statistic-log') {
    $imei = isset($_GET['imei']) ? trim($_GET['imei']) : null;
    if (!statistic_validate_imei($imei)) {
        fn_statistic_error_response_bad_request('Malformed request: missing or invalid parameters provided');
    }

    $date_range_from = isset($_GET['date_range_from']) ? trim($_GET['date_range_from']) : null;
    $date_range_to = isset($_GET['date_range_to']) ? trim($_GET['date_range_to']) : null;

    if (!statistic_validate_date_range($date_range_from, $date_range_to)) {
        fn_statistic_error_response_bad_request('Malformed request: missing or invalid parameters provided');
    }

    $speed_limit = isset($_GET['speed_limit']) ? trim($_GET['speed_limit']) : null;
    if (empty($imei) || !statistic_validate_speed_limit($speed_limit)) {
        fn_statistic_error_response_bad_request('Malformed request: missing or invalid parameters provided');
    }

    $data = statistic_data_find_overspeed_by_imei($imei, $date_range_from, $date_range_to, $speed_limit);
    if (empty($data)) {
        fn_statistic_error_response_not_found('Data not found');
    }

    $content = json_encode(statistic_data_normalize($data));
    fn_statistic_success_response($content);
}

if ($get_command === 'load-overspeed-statistic-logs') {
    $user_id = isset($_GET['user_id']) ? trim($_GET['user_id']) : null;
    if (!statistic_validate_user_id($user_id)) {
        fn_statistic_error_response_bad_request('Malformed request: missing or invalid parameters provided');
    }

    $date_range_from = isset($_GET['date_range_from']) ? trim($_GET['date_range_from']) : null;
    $date_range_to = isset($_GET['date_range_to']) ? trim($_GET['date_range_to']) : null;

    if (!statistic_validate_date_range($date_range_from, $date_range_to)) {
        fn_statistic_error_response_bad_request('Malformed request: missing or invalid parameters provided');
    }

    $speed_limit = isset($_GET['speed_limit']) ? (float)trim($_GET['speed_limit']) : null;
    if (empty($speed_limit) || !statistic_validate_speed_limit($speed_limit)) {
        fn_statistic_error_response_bad_request('Malformed request: missing or invalid parameters provided');
    }

    $data = statistic_find_find_overspeed_by_user_id($user_id, $date_range_from, $date_range_to, $speed_limit);
    if (empty($data)) {
        fn_statistic_error_response_not_found('Data not found');
    }

    $content = json_encode(statistic_data_normalize($data));
    fn_statistic_success_response($content);
}

// @deprecated should be removed in the future
if ($get_command === 'load-kilometers-statistic-logs') {
    $user_id = isset($_GET['user_id']) ? trim($_GET['user_id']) : null;
    if (!statistic_validate_user_id($user_id)) {
        fn_statistic_error_response_bad_request('Malformed request: missing or invalid parameters provided');
    }

    $date_range_from = isset($_GET['date_range_from']) ? trim($_GET['date_range_from']) : null;
    $date_range_to = isset($_GET['date_range_to']) ? trim($_GET['date_range_to']) : null;

    if (!statistic_validate_date_range($date_range_from, $date_range_to)) {
        fn_statistic_error_response_bad_request('Malformed request: missing or invalid parameters provided');
    }

    $kilometers = isset($_GET['kilometers']) ? (int)trim($_GET['kilometers']) : null;
    if (empty($kilometers)) {
        fn_statistic_error_response_bad_request('Malformed request: missing or invalid parameters provided');
    }

    $data = statistic_data_find_kilometers_by_user_id($user_id, $date_range_from, $date_range_to, $kilometers);
    if (empty($data)) {
        fn_statistic_error_response_not_found('Data not found');
    }

    $content = json_encode(statistic_data_normalize($data));
    fn_statistic_success_response($content);
}

if ($get_command === 'load-kilometers-statistic-logs-2') {
    $user_id = isset($_GET['user_id']) ? trim($_GET['user_id']) : null;
    if (!statistic_validate_user_id($user_id)) {
        fn_statistic_error_response_bad_request('Malformed request: missing or invalid parameters provided');
    }

    $date_range_from = isset($_GET['date_range_from']) ? trim($_GET['date_range_from']) : null;
    $date_range_to = isset($_GET['date_range_to']) ? trim($_GET['date_range_to']) : null;

    if (!statistic_validate_date_range($date_range_from, $date_range_to)) {
        fn_statistic_error_response_bad_request('Malformed request: missing or invalid parameters provided');
    }

    $kilometers = isset($_GET['kilometers']) ? (int)trim($_GET['kilometers']) : null;
    if (empty($kilometers)) {
        fn_statistic_error_response_bad_request('Malformed request: missing or invalid parameters provided');
    }

    $date_from = DateTime::createFromFormat('Y-m-d H:i:s', $date_range_from/*, new DateTimeZone('UTC')*/);
    $date_to = DateTime::createFromFormat('Y-m-d H:i:s', $date_range_to/*, new DateTimeZone('UTC')*/);

    $filters = fn_statistic_filters_normalize_request_filters($user_id, $_GET['filters'] ?? []);

    $identifier = md5(json_encode([
        'user_id' => $user_id,
        'date_from' => $date_from->format('Y-m-d H'),
        'date_to' => $date_to->format('Y-m-d H'),
        'kilometers' => $kilometers,
        'filters' => $filters,
    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    $cache_key = cache_build_cache_key(
        'statistic_by_kilometers',
        [
            'identifier' => $identifier,
        ],
    );
    $cache_data = cache_get_cache($cache_key);
    if (!$cache_data) {
        $cache_data = statistic_data_find_kilometers_by_user_id_2($user_id, $date_from, $date_to, $kilometers, $filters);

        cache_set_cache(
            $cache_key,
            $cache_data,
            60 * 5,
            cache_build_cache_tags(['statistic_by_kilometers']),
        );
    }

    if (empty($cache_data)) {
        fn_statistic_error_response_not_found('Data not found');
    }

    $content = json_encode(statistic_data_normalize($cache_data));
    fn_statistic_success_response($content);
}

// @deprecated should be removed in the future
if ($get_command === 'load-activity-statistic-logs') {
    $user_id = isset($_GET['user_id']) ? trim($_GET['user_id']) : null;
    if (!statistic_validate_user_id($user_id)) {
        fn_statistic_error_response_bad_request('Malformed request: missing or invalid parameters provided');
    }

    $activity = isset($_GET['activity']) ? (int)trim($_GET['activity']) : null;
    if (empty($activity)) {
        fn_statistic_error_response_bad_request('Malformed request: missing or invalid parameters provided');
    }

    $data = statistic_data_find_activity_by_user_id($user_id, $activity);
    if (empty($data)) {
        fn_statistic_error_response_no_content();
    }

    $content = json_encode(statistic_data_normalize($data));
    fn_statistic_success_response($content);
}

if ($get_command === 'load-activity-statistic-logs-2') {
    $user_id = isset($_GET['user_id']) ? trim($_GET['user_id']) : null;
    if (!statistic_validate_user_id($user_id)) {
        fn_statistic_error_response_bad_request('Malformed request: missing or invalid parameters provided');
    }

    $date_range_from = isset($_GET['date_range_from']) ? trim($_GET['date_range_from']) : null;
    $date_range_to = isset($_GET['date_range_to']) ? trim($_GET['date_range_to']) : null;

    if (!statistic_validate_date_range($date_range_from, $date_range_to)) {
        fn_statistic_error_response_bad_request('Malformed request: missing or invalid parameters provided');
    }

    $date_from = DateTime::createFromFormat('Y-m-d H:i:s', $date_range_from/*, new DateTimeZone('UTC')*/);
    $date_to = DateTime::createFromFormat('Y-m-d H:i:s', $date_range_to/*, new DateTimeZone('UTC')*/);

    $filters = fn_statistic_filters_normalize_request_filters($user_id, $_GET['filters'] ?? []);

    $identifier = md5(json_encode([
        'user_id' => $user_id,
        'date_from' => $date_from->format('Y-m-d H'),
        'date_to' => $date_to->format('Y-m-d H'),
        'filters' => $filters,
    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    $cache_key = cache_build_cache_key(
        'statistic_by_activities',
        [
            'identifier' => $identifier,
        ],
    );
    $cache_data = cache_get_cache($cache_key);
    if (!$cache_data) {
        $cache_data = statistic_data_find_activity_by_user_id_2($user_id, $date_from, $date_to, $filters);

        cache_set_cache(
            $cache_key,
            $cache_data,
            60 * 5,
            cache_build_cache_tags(['statistic_by_activities']),
        );
    }

    if (empty($cache_data)) {
        fn_statistic_error_response_no_content();
    }

    $content = json_encode(statistic_data_normalize($cache_data));
    fn_statistic_success_response($content);
}

fn_statistic_error_response_bad_request('Malformed request: missing or invalid parameters provided');
exit(0);
