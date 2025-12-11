<?php

/**
 * ClickHouse Database Abstraction Layer
 * 
 * Provides a simple interface for interacting with ClickHouse database
 * Uses HTTP interface for communication
 */

// Global ClickHouse connection variable
$ch = null;

/**
 * Initialize ClickHouse connection
 * 
 * @return resource|false Returns curl handle on success, false on failure
 */
function clickhouse_connect()
{
    global $ch, $gsValues;

    // Check if connection already exists
    if ($ch !== null) {
        return $ch;
    }

    // Get ClickHouse configuration (with defaults)
    $host = isset($gsValues['CLICKHOUSE_HOST']) ? $gsValues['CLICKHOUSE_HOST'] : '127.0.0.1';
    $port = isset($gsValues['CLICKHOUSE_PORT']) ? $gsValues['CLICKHOUSE_PORT'] : '8123';
    $username = isset($gsValues['CLICKHOUSE_USERNAME']) ? $gsValues['CLICKHOUSE_USERNAME'] : 'default';
    $password = isset($gsValues['CLICKHOUSE_PASSWORD']) ? $gsValues['CLICKHOUSE_PASSWORD'] : '';
    $database = isset($gsValues['CLICKHOUSE_DATABASE']) ? $gsValues['CLICKHOUSE_DATABASE'] : 'default';
    $timeout = isset($gsValues['CLICKHOUSE_TIMEOUT']) ? $gsValues['CLICKHOUSE_TIMEOUT'] : 30;

    // Build connection URL
    $url = 'http://' . $host . ':' . $port;

    // Store connection parameters globally for reuse
    $GLOBALS['clickhouse_config'] = [
        'url' => $url,
        'username' => $username,
        'password' => $password,
        'database' => $database,
        'timeout' => $timeout
    ];

    // Test connection
    $test_result = clickhouse_query('SELECT 1', false);
    if ($test_result === false) {
        return false;
    }

    $ch = true; // Mark as connected
    return $ch;
}

/**
 * Execute a SELECT query and return results
 * 
 * @param string $query SQL query to execute
 * @param bool $assoc Return associative array (default: true)
 * @return array|false Returns array of results on success, false on failure
 */
function clickhouse_query($query, $assoc = true)
{
    global $gsValues;

    // Ensure connection is initialized
    if (!isset($GLOBALS['clickhouse_config'])) {
        clickhouse_connect();
    }

    if (!isset($GLOBALS['clickhouse_config'])) {
        return false;
    }

    $config = $GLOBALS['clickhouse_config'];
    $url = $config['url'] . '/?database=' . urlencode($config['database']);

    // Prepare query
    $query = trim($query);
    if (empty($query)) {
        return false;
    }

    // Initialize cURL
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $query,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => $config['timeout'],
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_HTTPHEADER => [
            'Content-Type: text/plain',
        ]
    ]);

    // Add authentication if provided
    if (!empty($config['username']) || !empty($config['password'])) {
        curl_setopt($ch, CURLOPT_USERPWD, $config['username'] . ':' . $config['password']);
    }

    // Execute query
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    // Check for cURL errors
    if ($error) {
        if (isset($gsValues['CLICKHOUSE_DEBUG']) && $gsValues['CLICKHOUSE_DEBUG']) {
            error_log('ClickHouse cURL Error: ' . $error);
        }
        return false;
    }

    // Check HTTP status code
    if ($http_code !== 200) {
        if (isset($gsValues['CLICKHOUSE_DEBUG']) && $gsValues['CLICKHOUSE_DEBUG']) {
            error_log('ClickHouse HTTP Error ' . $http_code . ': ' . $response);
        }
        return false;
    }

    // Parse response
    if (empty($response)) {
        return [];
    }

    // ClickHouse returns TSV (Tab-Separated Values) format
    $lines = explode("\n", trim($response));
    if (empty($lines)) {
        return [];
    }

    // Get column headers from first line
    $headers = explode("\t", $lines[0]);
    $result = [];

    // Parse data rows
    for ($i = 1; $i < count($lines); $i++) {
        if (empty(trim($lines[$i]))) {
            continue;
        }

        $values = explode("\t", $lines[$i]);
        
        if ($assoc) {
            $row = [];
            foreach ($headers as $index => $header) {
                $row[$header] = isset($values[$index]) ? $values[$index] : null;
            }
            $result[] = $row;
        } else {
            $result[] = $values;
        }
    }

    return $result;
}

/**
 * Execute an INSERT query
 * 
 * @param string $table Table name
 * @param array $data Array of associative arrays with column => value pairs
 * @param array $columns Optional: specify column order
 * @return bool Returns true on success, false on failure
 */
function clickhouse_insert($table, $data, $columns = null)
{
    global $gsValues;

    if (empty($data) || !is_array($data)) {
        return false;
    }

    // Ensure connection is initialized
    if (!isset($GLOBALS['clickhouse_config'])) {
        clickhouse_connect();
    }

    if (!isset($GLOBALS['clickhouse_config'])) {
        return false;
    }

    $config = $GLOBALS['clickhouse_config'];

    // Get columns from first data row if not specified
    if ($columns === null && !empty($data[0])) {
        $columns = array_keys($data[0]);
    }

    if (empty($columns)) {
        return false;
    }

    // Build INSERT query
    $query = 'INSERT INTO ' . clickhouse_escape_identifier($table) . ' (' . 
             implode(', ', array_map('clickhouse_escape_identifier', $columns)) . ') VALUES ';

    // Build VALUES clause
    $values = [];
    foreach ($data as $row) {
        $row_values = [];
        foreach ($columns as $column) {
            $value = isset($row[$column]) ? $row[$column] : null;
            $row_values[] = clickhouse_escape_value($value);
        }
        $values[] = '(' . implode(', ', $row_values) . ')';
    }

    $query .= implode(', ', $values);

    // Execute query
    $url = $config['url'] . '/?database=' . urlencode($config['database']);

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $query,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => $config['timeout'],
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_HTTPHEADER => [
            'Content-Type: text/plain',
        ]
    ]);

    if (!empty($config['username']) || !empty($config['password'])) {
        curl_setopt($ch, CURLOPT_USERPWD, $config['username'] . ':' . $config['password']);
    }

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        if (isset($gsValues['CLICKHOUSE_DEBUG']) && $gsValues['CLICKHOUSE_DEBUG']) {
            error_log('ClickHouse INSERT cURL Error: ' . $error);
        }
        return false;
    }

    if ($http_code !== 200) {
        if (isset($gsValues['CLICKHOUSE_DEBUG']) && $gsValues['CLICKHOUSE_DEBUG']) {
            error_log('ClickHouse INSERT HTTP Error ' . $http_code . ': ' . $response);
        }
        return false;
    }

    return true;
}

/**
 * Execute a raw query (INSERT, DELETE, ALTER, etc.) without returning results
 * 
 * @param string $query SQL query to execute
 * @return bool Returns true on success, false on failure
 */
function clickhouse_execute($query)
{
    global $gsValues;

    if (empty($query)) {
        return false;
    }

    // Ensure connection is initialized
    if (!isset($GLOBALS['clickhouse_config'])) {
        clickhouse_connect();
    }

    if (!isset($GLOBALS['clickhouse_config'])) {
        return false;
    }

    $config = $GLOBALS['clickhouse_config'];
    $url = $config['url'] . '/?database=' . urlencode($config['database']);

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $query,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => $config['timeout'],
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_HTTPHEADER => [
            'Content-Type: text/plain',
        ]
    ]);

    if (!empty($config['username']) || !empty($config['password'])) {
        curl_setopt($ch, CURLOPT_USERPWD, $config['username'] . ':' . $config['password']);
    }

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        if (isset($gsValues['CLICKHOUSE_DEBUG']) && $gsValues['CLICKHOUSE_DEBUG']) {
            error_log('ClickHouse EXECUTE cURL Error: ' . $error);
        }
        return false;
    }

    if ($http_code !== 200) {
        if (isset($gsValues['CLICKHOUSE_DEBUG']) && $gsValues['CLICKHOUSE_DEBUG']) {
            error_log('ClickHouse EXECUTE HTTP Error ' . $http_code . ': ' . $response);
        }
        return false;
    }

    return true;
}

/**
 * Escape identifier (table name, column name)
 * 
 * @param string $identifier Identifier to escape
 * @return string Escaped identifier
 */
function clickhouse_escape_identifier($identifier)
{
    // ClickHouse uses backticks for identifiers
    return '`' . str_replace('`', '``', $identifier) . '`';
}

/**
 * Escape value for SQL query
 * 
 * @param mixed $value Value to escape
 * @return string Escaped value
 */
function clickhouse_escape_value($value)
{
    if ($value === null) {
        return 'NULL';
    }

    if (is_bool($value)) {
        return $value ? '1' : '0';
    }

    if (is_numeric($value)) {
        return $value;
    }

    // Escape string
    $value = str_replace("'", "''", $value);
    $value = str_replace("\\", "\\\\", $value);
    return "'" . $value . "'";
}

/**
 * Get single value from query (first row, first column)
 * 
 * @param string $query SQL query to execute
 * @return mixed Returns the value or false on failure
 */
function clickhouse_get_value($query)
{
    $result = clickhouse_query($query, false);
    if ($result === false || empty($result) || empty($result[0])) {
        return false;
    }
    return $result[0][0];
}

/**
 * Get single row from query
 * 
 * @param string $query SQL query to execute
 * @return array|false Returns associative array on success, false on failure
 */
function clickhouse_get_row($query)
{
    $result = clickhouse_query($query, true);
    if ($result === false || empty($result)) {
        return false;
    }
    return $result[0];
}

/**
 * Check if ClickHouse is available
 * 
 * @return bool Returns true if ClickHouse is accessible, false otherwise
 */
function clickhouse_is_available()
{
    $result = clickhouse_query('SELECT 1', false);
    return $result !== false;
}

/**
 * Get ClickHouse version
 * 
 * @return string|false Returns version string or false on failure
 */
function clickhouse_get_version()
{
    return clickhouse_get_value('SELECT version()');
}

/**
 * Close ClickHouse connection (cleanup)
 * 
 * @return void
 */
function clickhouse_close()
{
    global $ch;
    $ch = null;
    unset($GLOBALS['clickhouse_config']);
}

