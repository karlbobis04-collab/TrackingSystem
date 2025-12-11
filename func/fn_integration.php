<?php

session_start();

include('../init.php');
include('fn_common.php');
include('../tools/sms.php');

require_once __DIR__ . '/../tools/integration/integration.php';
require_once __DIR__ . '/../tools/integration/integration_log.php';
require_once __DIR__ . '/../tools/integration/integration_object.php';
require_once __DIR__ . '/../tools/integration/integration_type.php';

// checkUserSession();

// loadLanguage($_SESSION['language'], $_SESSION['units']);

// if ($_SESSION['privileges'] === 'subuser') {
    // $user_id = $_SESSION['manager_id'];
// } else {
    // $user_id = $_SESSION['user_id'];
// }

$get_command = isset($_GET['cmd']) ? trim($_GET['cmd']) : null;
$post_command = isset($_POST['cmd']) ? trim($_POST['cmd']) : null;

function fn_integration_error_response_bad_request(string $message, string $error = 'Bad Request'): void
{
    header('HTTP/1.1 400 Bad Request');
    header('Content-Type: application/json');
    echo json_encode(['error' => $error, 'message' => $message], JSON_THROW_ON_ERROR);
    exit(0);
}

function fn_integration_error_response_not_found(string $message, string $error = 'Not Found'): void
{
    header('HTTP/1.1 404 Not Found');
    header('Content-Type: application/json');
    echo json_encode(['error' => $error, 'message' => $message], JSON_THROW_ON_ERROR);
    exit(0);
}

function fn_integration_success_response(string $content): void
{
    header('HTTP/1.1 200 OK');
    header('Content-Type: application/json');
    echo $content;
    exit(0);
}

if ($get_command === 'load-integration-log') {
    $id = isset($_GET['id']) ? trim($_GET['id']) : null;
    if (empty($id) || !integration_validate_uuid($id)) {
        fn_integration_error_response_bad_request('Malformed request: missing or invalid parameters provided');
    }

    $entity = integration_log_find_by_id($id);
    if (empty($entity)) {
        fn_integration_error_response_not_found('Entity not found');
    }

    $content = json_encode(integration_log_normalize($entity));
    fn_integration_success_response($content);
}

if ($get_command === 'load-integration-logs') {
    $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 25;
    $order_by = [];

    $entities = integration_log_find_all([], $page, $limit, $order_by);
    if (empty($entities) || empty($entities['items'])) {
        fn_integration_error_response_not_found('Entities not found');
    }

    $entities['items'] = array_map(function ($entity) {
        return integration_log_normalize($entity);
    }, $entities['items']);

    fn_integration_success_response(json_encode($entities));
}

if ($get_command === 'load-integration-object') {
    $id = isset($_GET['id']) ? trim($_GET['id']) : null;
    if (empty($id) || !integration_validate_uuid($id)) {
        fn_integration_error_response_bad_request('Malformed request: missing or invalid parameters provided');
    }

    $entity = integration_object_find_by_id($id);
    if (empty($entity)) {
        fn_integration_error_response_not_found('Entity not found');
    }

    $content = json_encode(integration_object_normalize($entity));
    fn_integration_success_response($content);
}

if ($get_command === 'load-integration-objects') {
    $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 25;
    $order_by = [];

    $entities = integration_object_find_all([], $page, $limit, $order_by);
    if (empty($entities) || empty($entities['items'])) {
        fn_integration_error_response_not_found('Entities not found');
    }

    $entities['items'] = array_map(function ($entity) {
        return integration_object_normalize($entity);
    }, $entities['items']);

    fn_integration_success_response(json_encode($entities));
}

if ($get_command === 'load-integration-type') {
    $id = isset($_GET['id']) ? trim($_GET['id']) : null;
    if (empty($id) || !integration_validate_uuid($id)) {
        fn_integration_error_response_bad_request('Malformed request: missing or invalid parameters provided');
    }

    $entity = integration_type_find_by_id($id);
    if (empty($entity)) {
        fn_integration_error_response_not_found('Entity not found');
    }

    $content = json_encode(integration_type_normalize($entity));
    fn_integration_success_response($content);
}

if ($get_command === 'load-integration-types') {
    $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 25;
    $order_by = [];

    $entities = integration_type_find_all([], $page, $limit, $order_by);
    if (empty($entities) || empty($entities['data']['items'])) {
        fn_integration_error_response_not_found('Entities not found');
    }

    $entities['data']['items'] = array_map(function ($entity) {
        return integration_type_normalize($entity);
    }, $entities['data']['items'] ?? []);

    fn_integration_success_response(json_encode($entities));
}

fn_integration_error_response_bad_request('Malformed request: missing or invalid parameters provided');
exit(0);
