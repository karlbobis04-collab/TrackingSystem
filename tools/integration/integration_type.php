<?php

require_once __DIR__ . '/integration.php';

function integration_type_find_by_id(string $id): ?array
{
    global $ms;

    $stmt = $ms->prepare("SELECT * FROM integration_types WHERE id = ?");
    $stmt->bind_param("s", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function integration_type_find_by_user_id(int $user_id, int $page = 1, int $limit = 20): array
{
    global $ms;

    $offset = ($page - 1) * $limit;

    $stmt = $ms->prepare("SELECT * FROM integration_types WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?");
    $stmt->bind_param("iii", $user_id, $limit, $offset);
    $stmt->execute();
    $result = $stmt->get_result();

    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }

    $count_stmt = $ms->prepare("SELECT COUNT(*) as total FROM integration_types WHERE user_id = ?");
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

function integration_type_find_by_status(string $status, int $page = 1, int $limit = 20): array
{
    global $ms;

    $offset = ($page - 1) * $limit;

    $stmt = $ms->prepare("SELECT * FROM integration_types WHERE status = ? ORDER BY created_at DESC LIMIT ? OFFSET ?");
    $stmt->bind_param("sii", $status, $limit, $offset);
    $stmt->execute();
    $result = $stmt->get_result();

    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }

    $count_stmt = $ms->prepare("SELECT COUNT(*) as total FROM integration_types WHERE status = ?");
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

function integration_type_find_by_vendor(string $vendor, int $page = 1, int $limit = 20): array
{
    global $ms;

    $offset = ($page - 1) * $limit;

    $stmt = $ms->prepare("SELECT * FROM integration_types WHERE vendor = ? ORDER BY created_at DESC LIMIT ? OFFSET ?");
    $stmt->bind_param("sii", $vendor, $limit, $offset);
    $stmt->execute();
    $result = $stmt->get_result();

    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }

    $count_stmt = $ms->prepare("SELECT COUNT(*) as total FROM integration_types WHERE vendor = ?");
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

function integration_type_find_all(array $params = [], int $page = 1, int $limit = 25, array $order_by = []): array
{
    global $ms;

    $allowed_params = [
        'id',
        'user_id',
        'created_at',
        'updated_at',
        'status',
        'vendor',
        'name',
        'frequency',
        'last_executed_at',
        'next_execution_at',
        'execution_count',
        'error_count',
    ];

    $allowed_order_fields = [
        'id',
        'user_id',
        'created_at',
        'updated_at',
        'status',
        'vendor',
        'name',
        'frequency',
        'last_executed_at',
        'next_execution_at',
        'execution_count',
        'error_count',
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

    $main_query = "SELECT * FROM integration_types $where_sql $order_sql LIMIT ? OFFSET ?";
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

    $count_query = "SELECT COUNT(*) as total FROM integration_types $where_sql";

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

function integration_type_find_by_params(array $params, int $page = 1, int $limit = 20): array
{
    global $ms;

    $allowed_params = [
        'id',
        'user_id',
        'created_at',
        'updated_at',
        'status',
        'vendor',
        'name',
        'frequency',
        'last_executed_at',
        'next_execution_at',
        'execution_count',
        'error_count',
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
        return integration_type_find_by_user_id(0, $page, $limit);
    }

    $offset = ($page - 1) * $limit;
    $where_sql = implode(' AND ', $where_conditions);

    $stmt = $ms->prepare("SELECT * FROM integration_types WHERE $where_sql ORDER BY created_at DESC LIMIT ? OFFSET ?");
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

    $count_stmt = $ms->prepare("SELECT COUNT(*) as total FROM integration_types WHERE $where_sql");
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

function integration_type_create(array $data): ?string
{
    global $ms;

    $id = $data['id'] ?? bin2hex(random_bytes(16));
    $user_id = $data['user_id'];
    $created_at = $data['created_at'] ?? date('Y-m-d H:i:s');
    $updated_at = $data['updated_at'] ?? date('Y-m-d H:i:s');
    $status = $data['status'] ?? 'inactive';
    $vendor = $data['vendor'];
    $name = $data['name'];
    $description = $data['description'] ?? null;
    $credentials = $data['credentials'] ?? null;
    $frequency = $data['frequency'] ?? 3600;
    $last_executed_at = $data['last_executed_at'] ?? null;
    $next_execution_at = $data['next_execution_at'] ?? null;
    $execution_count = $data['execution_count'] ?? 0;
    $error_count = $data['error_count'] ?? 0;

    $stmt = $ms->prepare(
        "INSERT INTO integration_types (id, user_id, created_at, updated_at, status, vendor, name, description, credentials, frequency, last_executed_at, next_execution_at, execution_count, error_count) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param(
        "sisssssssissii",
        $id,
        $user_id,
        $created_at,
        $updated_at,
        $status,
        $vendor,
        $name,
        $description,
        $credentials,
        $frequency,
        $last_executed_at,
        $next_execution_at,
        $execution_count,
        $error_count
    );

    if ($stmt->execute()) {
        return $id;
    }

    return null;
}

function integration_type_update(string $id, array $data): bool
{
    global $ms;

    $allowed_fields = [
        'user_id',
        'updated_at',
        'status',
        'vendor',
        'name',
        'description',
        'credentials',
        'frequency',
        'last_executed_at',
        'next_execution_at',
        'execution_count',
        'error_count',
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

    if (!isset($data['updated_at'])) {
        $update_fields[] = "updated_at = ?";
        $bind_params[] = date('Y-m-d H:i:s');
        $bind_types .= 's';
    }

    $bind_params[] = $id;
    $bind_types .= 's';

    $update_sql = implode(', ', $update_fields);
    $stmt = $ms->prepare("UPDATE integration_types SET $update_sql WHERE id = ?");
    $stmt->bind_param($bind_types, ...$bind_params);

    return $stmt->execute();
}

function integration_type_update_bulk(array $ids, array $data): bool
{
    global $ms;

    if (empty($ids)) {
        return false;
    }

    $allowed_fields = [
        'user_id',
        'updated_at',
        'status',
        'vendor',
        'name',
        'description',
        'credentials',
        'frequency',
        'last_executed_at',
        'next_execution_at',
        'execution_count',
        'error_count',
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

    if (!isset($data['updated_at'])) {
        $update_fields[] = "updated_at = ?";
        $bind_params[] = date('Y-m-d H:i:s');
        $bind_types .= 's';
    }

    $placeholders = str_repeat('?,', count($ids) - 1) . '?';
    foreach ($ids as $id) {
        $bind_params[] = $id;
        $bind_types .= 's';
    }

    $update_sql = implode(', ', $update_fields);
    $stmt = $ms->prepare("UPDATE integration_types SET $update_sql WHERE id IN ($placeholders)");
    $stmt->bind_param($bind_types, ...$bind_params);

    return $stmt->execute();
}

function integration_type_delete(string $id): bool
{
    global $ms;

    $stmt = $ms->prepare("DELETE FROM integration_types WHERE id = ?");
    $stmt->bind_param("s", $id);

    return $stmt->execute();
}

function integration_type_delete_bulk(array $ids): bool
{
    global $ms;

    if (empty($ids)) {
        return false;
    }

    $placeholders = str_repeat('?,', count($ids) - 1) . '?';
    $bind_types = str_repeat('s', count($ids));

    $stmt = $ms->prepare("DELETE FROM integration_types WHERE id IN ($placeholders)");
    $stmt->bind_param($bind_types, ...$ids);

    return $stmt->execute();
}

function integration_type_count_by_user_id(int $user_id): int
{
    global $ms;

    $stmt = $ms->prepare("SELECT COUNT(*) as total FROM integration_types WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    return $result->fetch_assoc()['total'];
}

function integration_type_count_by_status(string $status): int
{
    global $ms;

    $stmt = $ms->prepare("SELECT COUNT(*) as total FROM integration_types WHERE status = ?");
    $stmt->bind_param("s", $status);
    $stmt->execute();
    $result = $stmt->get_result();

    return $result->fetch_assoc()['total'];
}

function integration_type_count_by_vendor(string $vendor): int
{
    global $ms;

    $stmt = $ms->prepare("SELECT COUNT(*) as total FROM integration_types WHERE vendor = ?");
    $stmt->bind_param("s", $vendor);
    $stmt->execute();
    $result = $stmt->get_result();

    return $result->fetch_assoc()['total'];
}

function integration_type_count_by_params(array $params): int
{
    global $ms;

    $allowed_params = [
        'id',
        'user_id',
        'created_at',
        'updated_at',
        'status',
        'vendor',
        'name',
        'frequency',
        'last_executed_at',
        'next_execution_at',
        'execution_count',
        'error_count',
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
    $stmt = $ms->prepare("SELECT COUNT(*) as total FROM integration_types WHERE $where_sql");
    $stmt->bind_param($bind_types, ...$bind_params);
    $stmt->execute();
    $result = $stmt->get_result();

    return $result->fetch_assoc()['total'];
}

function integration_type_normalize(array $entity): ?array
{
    $normalized = [
        'id' => trim($entity['id']),
        'user_id' => isset($entity['user_id']) ? (int)$entity['user_id'] : null,
        'created_at' => isset($entity['created_at']) ? trim($entity['created_at']) : null,
        'updated_at' => isset($entity['updated_at']) ? trim($entity['updated_at']) : null,
        'status' => in_array($entity['status'], ['active', 'inactive', 'pending']) ? $entity['status'] : null,
        'vendor' => isset($entity['vendor']) ? trim($entity['vendor']) : null,
        'name' => isset($entity['name']) ? trim($entity['name']) : null,
        'description' => isset($entity['description']) ? trim($entity['description']) : null,
        'credentials' => null,
        'frequency' => isset($entity['frequency']) ? (int)$entity['frequency'] : null,
        'last_executed_at' => isset($entity['last_executed_at']) && !empty($entity['last_executed_at']) ? trim($entity['last_executed_at']) : null,
        'next_execution_at' => isset($entity['next_execution_at']) && !empty($entity['next_execution_at']) ? trim($entity['next_execution_at']) : null,
        'execution_count' => isset($entity['execution_count']) ? (int)$entity['execution_count'] : 0,
        'error_count' => isset($entity['error_count']) ? (int)$entity['error_count'] : 0
    ];

    if (isset($entity['credentials']) && !empty($entity['credentials'])) {
        if (is_string($entity['credentials']) && integration_type_validate_json($entity['credentials'])) {
            $normalized['credentials'] = json_decode($entity['credentials'], true);
        } else {
            $normalized['credentials'] = $entity['credentials'];
        }
    }

    return $normalized;
}

function integration_type_validate_json(?string $json = null): bool {
    if (empty($json)) {
        return false;
    }

    json_decode($json, false);
    return json_last_error() === JSON_ERROR_NONE;
}
