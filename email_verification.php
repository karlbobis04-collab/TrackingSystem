<?php

session_start();

require_once __DIR__ . '/init.php';
require_once __DIR__ . '/func/fn_common.php';


$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

$code = !empty($_GET['code']) ? trim($_GET['code']) : null;
$language = !empty($_GET['language']) && in_array($_GET['language'], ['english', 'arabic'], true) ? $_GET['language'] : 'english';

$successCode = generate_unique_user_email_verification_code(512, 32);
$successLocationUrl = sprintf(
    '%s://%s/email_verification_success.php?language=%s&code=%s',
    $scheme,
    $host,
    rawurlencode($language),
    rawurlencode($successCode),
);

$failureCode = generate_unique_user_email_verification_code(512, 32);
$failureLocationUrl = sprintf(
    '%s://%s/email_verification_failed.php?language=%s&code=%s',
    $scheme,
    $host,
    rawurlencode($language),
    rawurlencode($failureCode),
);

if (empty($code)) {
    header('Location: ' . $failureLocationUrl);
    exit(0);
}

global $ms;

function db_link_error_context(mysqli $link): string {
    $errno = @mysqli_errno($link);
    $error = @mysqli_error($link);
    return sprintf('[mysql errno=%s msg=%s]', ($errno !== 0 ? (string)$errno : 'n/a'), ($error !== '' ? $error : 'n/a'));
}

function db_stmt_error_context(mysqli_stmt $stmt): string {
    $errno = @mysqli_stmt_errno($stmt);
    $error = @mysqli_stmt_error($stmt);
    return sprintf('[stmt errno=%s msg=%s]', ($errno !== 0 ? (string)$errno : 'n/a'), ($error !== '' ? $error : 'n/a'));
}

$sql = "SELECT id, user_id, user_email, verification_code, expired_at
        FROM user_email_verification_codes
        WHERE verification_code = ?
        LIMIT 1";
$stmt = mysqli_prepare($ms, $sql);

if ($stmt === false) {
    header('Location: ' . $failureLocationUrl);
    exit(0);
}

mysqli_stmt_bind_param($stmt, 's', $code);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

if (!$row) {
    header('Location: ' . $failureLocationUrl);
    exit(0);
}

$nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));
$expUtc = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $row['expired_at'], new DateTimeZone('UTC'));

if (!$expUtc || $expUtc <= $nowUtc) {
    $del = mysqli_prepare($ms, "DELETE FROM user_email_verification_codes WHERE id = ?");
    if ($del) {
        mysqli_stmt_bind_param($del, 'i', $row['id']);
        mysqli_stmt_execute($del);
        mysqli_stmt_close($del);
    }

    header('Location: ' . $failureLocationUrl);
    exit(0);
}

mysqli_begin_transaction($ms);

try {
    $upd = mysqli_prepare($ms, "UPDATE gs_users SET email_confirmed = 1 WHERE id = ? LIMIT 1");
    if ($upd === false) {
        throw new RuntimeException('Failed to prepare email confirmation update. ' . db_link_error_context($ms));
    }

    $uid = (int)$row['user_id'];
    mysqli_stmt_bind_param($upd, 'i', $uid);

    if (!mysqli_stmt_execute($upd)) {
        $ctx = db_stmt_error_context($upd);
        mysqli_stmt_close($upd);
        throw new RuntimeException('Failed to execute email confirmation update. ' . $ctx);
    }
    mysqli_stmt_close($upd);

    $del = mysqli_prepare($ms, "DELETE FROM user_email_verification_codes WHERE id = ? LIMIT 1");
    if ($del === false) {
        throw new RuntimeException('Failed to prepare verification code invalidation. ' . db_link_error_context($ms));
    }

    $cid = (int)$row['id'];
    mysqli_stmt_bind_param($del, 'i', $cid);

    if (!mysqli_stmt_execute($del)) {
        $ctx = db_stmt_error_context($del);
        mysqli_stmt_close($del);
        throw new RuntimeException('Failed to execute verification code invalidation. ' . $ctx);
    }
    mysqli_stmt_close($del);

    mysqli_commit($ms);

    header('Location: ' . $successLocationUrl);
    exit(0);
} catch (Throwable $e) {
    mysqli_rollback($ms);

    header('Location: ' . $failureLocationUrl);
    exit(0);
}
