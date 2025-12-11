<?php

function user_data_get_user_models(int $user_id): ?array
{
    global $ms;

    $sql = sprintf('SELECT o.imei AS id, o.model AS name FROM gs_objects o INNER JOIN gs_user_objects uo ON uo.imei = o.imei AND uo.user_id=%d ORDER BY o.model ASC;', $user_id);
    return mysqli_fetch_all(mysqli_query($ms, $sql), MYSQLI_ASSOC);
}

function user_data_get_user_regions(int $user_id): ?array
{
    global $ms;

    $sql = sprintf('SELECT group_id AS id, group_name AS name FROM gs_user_object_groups WHERE user_id=%d ORDER BY group_name ASC;', $user_id);
    return mysqli_fetch_all(mysqli_query($ms, $sql), MYSQLI_ASSOC);
}

function user_data_get_user_projects(int $user_id): ?array
{
    global $ms;

    $sql = sprintf('SELECT driver_id AS id, driver_name AS name FROM gs_user_object_drivers WHERE user_id=%d ORDER BY driver_name ASC;', $user_id);
    return mysqli_fetch_all(mysqli_query($ms, $sql), MYSQLI_ASSOC);
}

function user_data_get_user_departments(int $user_id): ?array
{
    global $ms;

    $sql = sprintf('SELECT trailer_id AS id, trailer_name AS name FROM gs_user_object_trailers WHERE user_id=%d ORDER BY trailer_name ASC;', $user_id);
    return mysqli_fetch_all(mysqli_query($ms, $sql), MYSQLI_ASSOC);
}

function user_data_get_user_criteria(int $user_id): ?array
{
    return [['id' => 'OR', 'name' => 'OR'], ['id' => 'AND', 'name' => 'AND']];
}
