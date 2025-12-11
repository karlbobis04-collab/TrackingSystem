<?php

require_once __DIR__ . '/integration.php';

function integration_log_find_by_id(string $id): ?array
{
    global $ms;

    $stmt = $ms->prepare("SELECT * FROM integration_logs WHERE id = ?");
    $stmt->bind_param("s", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    return $result->fetch_assoc();
}

function integration_log_find_by_user_id(int $user_id, int $page = 1, int $limit = 20): array
{
    global $ms;

    $offset = ($page - 1) * $limit;

    $stmt = $ms->prepare(
        "SELECT il.* FROM integration_logs il JOIN integration_types it ON il.integration_type_id = it.id WHERE it.user_id = ? ORDER BY il.created_at DESC LIMIT ? OFFSET ?"
    );
    $stmt->bind_param("iii", $user_id, $limit, $offset);
    $stmt->execute();
    $result = $stmt->get_result();

    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }

    $count_stmt = $ms->prepare(
        "SELECT COUNT(*) as total FROM integration_logs il JOIN integration_types it ON il.integration_type_id = it.id WHERE it.user_id = ?"
    );
    $count_stmt->bind_param("i", $user_id);
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    $total = $count_result->fetch_assoc()['total'];

    return [
        'items' => $items,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'pages' => ceil($total / $limit),
        ],
    ];
}

function integration_log_find_by_status(string $status, int $page = 1, int $limit = 20): array
{
    global $ms;

    $offset = ($page - 1) * $limit;

    $stmt = $ms->prepare("SELECT * FROM integration_logs WHERE status = ? ORDER BY created_at DESC LIMIT ? OFFSET ?");
    $stmt->bind_param("sii", $status, $limit, $offset);
    $stmt->execute();
    $result = $stmt->get_result();

    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }

    $count_stmt = $ms->prepare("SELECT COUNT(*) as total FROM integration_logs WHERE status = ?");
    $count_stmt->bind_param("s", $status);
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    $total = $count_result->fetch_assoc()['total'];

    return [
        'items' => $items,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'pages' => ceil($total / $limit),
        ],
    ];
}

function integration_log_find_by_vendor(string $vendor, int $page = 1, int $limit = 20): array
{
    global $ms;

    $offset = ($page - 1) * $limit;

    $stmt = $ms->prepare(
        "SELECT il.* FROM integration_logs il JOIN integration_types it ON il.integration_type_id = it.id WHERE it.vendor = ? ORDER BY il.created_at DESC LIMIT ? OFFSET ?"
    );
    $stmt->bind_param("sii", $vendor, $limit, $offset);
    $stmt->execute();
    $result = $stmt->get_result();

    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }

    $count_stmt = $ms->prepare(
        "SELECT COUNT(*) as total FROM integration_logs il JOIN integration_types it ON il.integration_type_id = it.id WHERE it.vendor = ?"
    );
    $count_stmt->bind_param("s", $vendor);
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    $total = $count_result->fetch_assoc()['total'];

    return [
        'items' => $items,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'pages' => ceil($total / $limit),
        ],
    ];
}

function integration_log_find_all(array $params = [], int $page = 1, int $limit = 25, array $order_by = []): array
{
    global $ms;

    $allowed_params = [
        'id',
        'integration_type_id',
        'integration_object_id',
        'created_at',
        'status',
        'execution_time',
        'processed_records',
        'http_status_code',
    ];

    $allowed_order_fields = [
        'id',
        'integration_type_id',
        'integration_object_id',
        'created_at',
        'status',
        'execution_time',
        'processed_records',
        'http_status_code',
    ];

    $where_conditions = [];
    $bind_params = [];
    $bind_types = '';

    foreach ($params as $key => $value) {
        if (in_array($key, $allowed_params, true) && !empty($value)) {
            $where_conditions[] = "$key = ?";
            $bind_params[] = $value;
            $bind_types .= is_int($value) ? 'i' : 's';
        }
    }

    $order_clauses = [];
    if (!empty($order_by)) {
        foreach ($order_by as $field => $direction) {
            if (in_array($field, $allowed_order_fields, true)) {
                $direction = strtoupper($direction);
                if (in_array($direction, ['ASC', 'DESC'])) {
                    $order_clauses[] = "$field $direction";
                }
            }
        }
    }

    if (empty($order_clauses)) {
        $order_clauses[] = 'created_at DESC';
    }

    $order_sql = 'ORDER BY ' . implode(', ', $order_clauses);

    $offset = ($page - 1) * $limit;

    $where_sql = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

    $main_query = "SELECT * FROM integration_logs $where_sql $order_sql LIMIT ? OFFSET ?";
    $stmt = $ms->prepare($main_query);

    $bind_params[] = $limit;
    $bind_params[] = $offset;
    $bind_types .= 'ii';

    if (!empty($bind_params)) {
        $stmt->bind_param($bind_types, ...$bind_params);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }

    $count_query = "SELECT COUNT(*) as total FROM integration_logs $where_sql";

    if (!empty($where_conditions)) {
        $count_stmt = $ms->prepare($count_query);
        $count_bind_types = substr($bind_types, 0, -2);
        $count_bind_params = array_slice($bind_params, 0, -2);

        if (!empty($count_bind_params)) {
            $count_stmt->bind_param($count_bind_types, ...$count_bind_params);
        }

        $count_stmt->execute();
        $count_result = $count_stmt->get_result();
    } else {
        $count_result = $ms->query($count_query);
    }

    $total = $count_result->fetch_assoc()['total'];

    return [
        'data' => [
            'items' => $items,
        ],
        'meta' => [
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => (int)$total,
                'pages' => ceil($total / $limit),
            ],
            'filters' => $params,
            'ordering' => $order_by ?: ['created_at' => 'DESC'],
        ],
    ];
}

function integration_log_find_by_params(array $params, int $page = 1, int $limit = 25): array
{
    global $ms;

    $allowed_params = [
        'id',
        'integration_type_id',
        'integration_object_id',
        'created_at',
        'status',
        'execution_time',
        'processed_records',
        'http_status_code',
    ];

    $where_conditions = [];
    $bind_params = [];
    $bind_types = '';

    foreach ($params as $key => $value) {
        if (in_array($key, $allowed_params, true)) {
            $where_conditions[] = "$key = ?";
            $bind_params[] = $value;
            $bind_types .= is_int($value) ? 'i' : 's';
        }
    }

    if (empty($where_conditions)) {
        return integration_log_find_by_user_id(0, $page, $limit);
    }

    $offset = ($page - 1) * $limit;
    $where_sql = implode(' AND ', $where_conditions);

    $stmt = $ms->prepare("SELECT * FROM integration_logs WHERE $where_sql ORDER BY created_at DESC LIMIT ? OFFSET ?");
    $bind_params[] = $limit;
    $bind_params[] = $offset;
    $bind_types .= 'ii';
    $stmt->bind_param($bind_types, ...$bind_params);
    $stmt->execute();
    $result = $stmt->get_result();

    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }

    $count_stmt = $ms->prepare("SELECT COUNT(*) as total FROM integration_logs WHERE $where_sql");
    $count_bind_types = substr($bind_types, 0, -2);
    $count_bind_params = array_slice($bind_params, 0, -2);
    $count_stmt->bind_param($count_bind_types, ...$count_bind_params);
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    $total = $count_result->fetch_assoc()['total'];

    return [
        'items' => $items,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'pages' => ceil($total / $limit),
        ],
    ];
}

function integration_log_create(array $data): ?string
{
    global $ms;

    $id = $data['id'] ?? bin2hex(random_bytes(16));
    $integration_type_id = $data['integration_type_id'];
    $integration_object_id = $data['integration_object_id'] ?? null;
    $created_at = $data['created_at'] ?? date('Y-m-d H:i:s');
    $status = $data['status'];
    $execution_time = $data['execution_time'] ?? null;
    $request = $data['request'] ?? null;
    $response = $data['response'] ?? null;
    $error_messages = $data['error_messages'] ?? null;
    $processed_records = $data['processed_records'] ?? 0;
    $http_status_code = $data['http_status_code'] ?? null;

    $stmt = $ms->prepare(
        "INSERT INTO integration_logs (id, integration_type_id, integration_object_id, created_at, status, execution_time, request, response, error_messages, processed_records, http_status_code) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param(
        "sssssisssii",
        $id,
        $integration_type_id,
        $integration_object_id,
        $created_at,
        $status,
        $execution_time,
        $request,
        $response,
        $error_messages,
        $processed_records,
        $http_status_code
    );

    if ($stmt->execute()) {
        return $id;
    }

    return null;
}

function integration_log_update(string $id, array $data): bool
{
    global $ms;

    $allowed_fields = [
        'integration_type_id',
        'integration_object_id',
        'status',
        'execution_time',
        'request',
        'response',
        'error_messages',
        'processed_records',
        'http_status_code',
    ];

    $update_fields = [];
    $bind_params = [];
    $bind_types = '';

    foreach ($data as $key => $value) {
        if (in_array($key, $allowed_fields, true)) {
            $update_fields[] = "$key = ?";
            $bind_params[] = $value;
            $bind_types .= is_int($value) ? 'i' : 's';
        }
    }

    if (empty($update_fields)) {
        return false;
    }

    $bind_params[] = $id;
    $bind_types .= 's';

    $update_sql = implode(', ', $update_fields);
    $stmt = $ms->prepare("UPDATE integration_logs SET $update_sql WHERE id = ?");
    $stmt->bind_param($bind_types, ...$bind_params);

    return $stmt->execute();
}

function integration_log_update_bulk(array $ids, array $data): bool
{
    global $ms;

    if (empty($ids)) {
        return false;
    }

    $allowed_fields = [
        'integration_type_id',
        'integration_object_id',
        'status',
        'execution_time',
        'request',
        'response',
        'error_messages',
        'processed_records',
        'http_status_code',
    ];

    $update_fields = [];
    $bind_params = [];
    $bind_types = '';

    foreach ($data as $key => $value) {
        if (in_array($key, $allowed_fields, true)) {
            $update_fields[] = "$key = ?";
            $bind_params[] = $value;
            $bind_types .= is_int($value) ? 'i' : 's';
        }
    }

    if (empty($update_fields)) {
        return false;
    }

    $placeholders = str_repeat('?,', count($ids) - 1) . '?';
    foreach ($ids as $id) {
        $bind_params[] = $id;
        $bind_types .= 's';
    }

    $update_sql = implode(', ', $update_fields);
    $stmt = $ms->prepare("UPDATE integration_logs SET $update_sql WHERE id IN ($placeholders)");
    $stmt->bind_param($bind_types, ...$bind_params);

    return $stmt->execute();
}

function integration_log_delete(string $id): bool
{
    global $ms;

    $stmt = $ms->prepare("DELETE FROM integration_logs WHERE id = ?");
    $stmt->bind_param("s", $id);

    return $stmt->execute();
}

function integration_log_delete_bulk(array $ids): bool
{
    global $ms;

    if (empty($ids)) {
        return false;
    }

    $placeholders = str_repeat('?,', count($ids) - 1) . '?';
    $bind_types = str_repeat('s', count($ids));

    $stmt = $ms->prepare("DELETE FROM integration_logs WHERE id IN ($placeholders)");
    $stmt->bind_param($bind_types, ...$ids);

    return $stmt->execute();
}

function integration_log_count_by_user_id(int $user_id): int
{
    global $ms;

    $stmt = $ms->prepare(
        "SELECT COUNT(*) as total FROM integration_logs il JOIN integration_types it ON il.integration_type_id = it.id WHERE it.user_id = ?"
    );
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    return $result->fetch_assoc()['total'];
}

function integration_log_count_by_status(string $status): int
{
    global $ms;

    $stmt = $ms->prepare("SELECT COUNT(*) as total FROM integration_logs WHERE status = ?");
    $stmt->bind_param("s", $status);
    $stmt->execute();
    $result = $stmt->get_result();

    return $result->fetch_assoc()['total'];
}

function integration_log_count_by_vendor(string $vendor): int
{
    global $ms;

    $stmt = $ms->prepare(
        "SELECT COUNT(*) as total FROM integration_logs il JOIN integration_types it ON il.integration_type_id = it.id WHERE it.vendor = ?"
    );
    $stmt->bind_param("s", $vendor);
    $stmt->execute();
    $result = $stmt->get_result();

    return $result->fetch_assoc()['total'];
}

function integration_log_count_by_params(array $params): int
{
    global $ms;

    $allowed_params = [
        'id',
        'integration_type_id',
        'integration_object_id',
        'created_at',
        'status',
        'execution_time',
        'processed_records',
        'http_status_code',
    ];

    $where_conditions = [];
    $bind_params = [];
    $bind_types = '';

    foreach ($params as $key => $value) {
        if (in_array($key, $allowed_params, true)) {
            $where_conditions[] = "$key = ?";
            $bind_params[] = $value;
            $bind_types .= is_int($value) ? 'i' : 's';
        }
    }

    if (empty($where_conditions)) {
        return 0;
    }

    $where_sql = implode(' AND ', $where_conditions);
    $stmt = $ms->prepare("SELECT COUNT(*) as total FROM integration_logs WHERE $where_sql");
    $stmt->bind_param($bind_types, ...$bind_params);
    $stmt->execute();
    $result = $stmt->get_result();

    return $result->fetch_assoc()['total'];
}

function integration_log_normalize(array $entity): ?array
{
    $normalized = [
        'id' => trim($entity['id']),
        'integration_type_id' => trim($entity['integration_type_id']),
        'integration_object_id' => isset($entity['integration_object_id']) ? trim($entity['integration_object_id']) : null,
        'created_at' => isset($entity['created_at']) ? trim($entity['created_at']) : null,
        'status' => in_array($entity['status'], ['success', 'fail']) ? $entity['status'] : null,
        'execution_time' => isset($entity['execution_time']) ? (int)$entity['execution_time'] : null,
        'request' => null,
        'response' => null,
        'error_messages' => isset($entity['error_messages']) ? trim($entity['error_messages']) : null,
        'processed_records' => isset($entity['processed_records']) ? (int)$entity['processed_records'] : 0,
        'http_status_code' => isset($entity['http_status_code']) ? (int)$entity['http_status_code'] : null
    ];

    if (isset($entity['request']) && !empty($entity['request'])) {
        if (is_string($entity['request']) && integration_log_validate_json($entity['request'])) {
            $normalized['request'] = json_decode($entity['request'], true);
        } else {
            $normalized['request'] = $entity['request'];
        }
    }

    if (isset($entity['response']) && !empty($entity['response'])) {
        if (is_string($entity['response']) && integration_log_validate_json($entity['response'])) {
            $normalized['response'] = json_decode($entity['response'], true);
        } else {
            $normalized['response'] = $entity['response'];
        }
    }

    return $normalized;
}

function integration_log_validate_json(?string $json = null): bool {
    if (empty($json)) {
        return false;
    }

    json_decode($json, false);
    return json_last_error() === JSON_ERROR_NONE;
}
