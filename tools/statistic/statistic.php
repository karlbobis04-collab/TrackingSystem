<?php

function statistic_validate_uuid(?string $uuid): bool
{
    if (empty($uuid)) {
        return false;
    }

    return true;
}

function statistic_validate_imei(?string $imei): bool
{
    if (empty($imei)) {
        return false;
    }

    $imei = trim($imei);

    if (!ctype_digit($imei)) {
        return false;
    }

    $length = strlen($imei);
    if ($length < 10 || $length > 32) {
        return false;
    }

    return true;
}

function statistic_validate_date_range(?string $date_range_from, ?string $date_range_to): bool
{
    if (empty($date_range_from) || empty($date_range_to)) {
        return false;
    }

    if (!statistic_validate_datetime($date_range_from) || !statistic_validate_datetime($date_range_to)) {
        return false;
    }

    $timestamp_from = strtotime($date_range_from);
    $timestamp_to = strtotime($date_range_to);

    if ($timestamp_from === false || $timestamp_to === false) {
        return false;
    }

    if ($timestamp_from >= $timestamp_to) {
        return false;
    }

    $max_range_seconds = 12 * 31 * 24 * 3600;
    if (($timestamp_to - $timestamp_from) > $max_range_seconds) {
        return false;
    }

    return true;
}

function statistic_validate_datetime(?string $datetime): bool
{
    if (empty($datetime)) {
        return false;
    }

    $datetime = trim($datetime);

    $pattern = '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/';
    if (!preg_match($pattern, $datetime)) {
        return false;
    }

    if (!isDateValid($datetime)) {
        return false;
    }

    $date_parts = explode(' ', $datetime);
    if (count($date_parts) !== 2) {
        return false;
    }

    list($date_part, $time_part) = $date_parts;

    $date_components = explode('-', $date_part);
    if (count($date_components) !== 3) {
        return false;
    }

    list($year, $month, $day) = $date_components;

    if (!ctype_digit($year) || !ctype_digit($month) || !ctype_digit($day)) {
        return false;
    }

    $year = (int)$year;
    $month = (int)$month;
    $day = (int)$day;

    if ($year < 2000 || $year > 2100) {
        return false;
    }

    if ($month < 1 || $month > 12) {
        return false;
    }

    if (!checkdate($month, $day, $year)) {
        return false;
    }

    $time_components = explode(':', $time_part);
    if (count($time_components) !== 3) {
        return false;
    }

    list($hour, $minute, $second) = $time_components;

    if (!ctype_digit($hour) || !ctype_digit($minute) || !ctype_digit($second)) {
        return false;
    }

    $hour = (int)$hour;
    $minute = (int)$minute;
    $second = (int)$second;

    if ($hour < 0 || $hour > 23) {
        return false;
    }

    if ($minute < 0 || $minute > 59) {
        return false;
    }

    if ($second < 0 || $second > 59) {
        return false;
    }

    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return false;
    }

    $reconstructed = date('Y-m-d H:i:s', $timestamp);
    if ($reconstructed !== $datetime) {
        return false;
    }

    return true;
}

function statistic_validate_speed_limit(?float $speed_limit): bool
{
    if ($speed_limit === null) {
        return false;
    }

    if ($speed_limit <= 0 || $speed_limit >= 500) {
        return false;
    }

    return true;
}

function statistic_validate_user_id(?int $user_id): bool
{
    global $ms;

    if ($user_id === null) {
        return false;
    }

    if (!is_numeric($user_id)) {
        return false;
    }

    $user_id_int = (int)$user_id;
    if ($user_id_int <= 0) {
        return false;
    }

    $query = "SELECT id FROM gs_users WHERE id = ? LIMIT 1";

    if ($stmt = mysqli_prepare($ms, $query)) {
        mysqli_stmt_bind_param($stmt, "i", $user_id_int);
        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
            $user_exists = mysqli_num_rows($result) > 0;

            mysqli_stmt_close($stmt);

            return $user_exists;
        }

        mysqli_stmt_close($stmt);
    }

    return false;
}

function statistic_convert_date_range_to_timestamps(string $date_range_from, string $date_range_to): ?array
{
    if (!statistic_validate_date_range($date_range_from, $date_range_to)) {
        return null;
    }

    return [
        'from' => strtotime($date_range_from),
        'to' => strtotime($date_range_to)
    ];
}
