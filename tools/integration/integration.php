<?php

function integration_generate_random_uuid(): string
{
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function integration_validate_uuid(?string $uuid): bool
{
    if (empty($uuid)) {
        return false;
    }

    if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $uuid)) {
        return false;
    }

    $parts = explode('-', $uuid);
    if (count($parts) !== 5) {
        return false;
    }

    $version = hexdec(substr($parts[2], 0, 1));
    if ($version !== 4) {
        return false;
    }

    $variant = hexdec(substr($parts[3], 0, 1));
    if (($variant & 0xC) !== 0x8) {
        return false;
    }

    return true;
}
