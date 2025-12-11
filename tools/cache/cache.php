<?php

declare(strict_types=1);

require_once __DIR__ . '/CacheKey.php';
require_once __DIR__ . '/CacheManager.php';
require_once __DIR__ . '/CacheTag.php';

function cache_get_instance(): CacheManager
{
    return CacheManager::getInstance(['cache_enabled' => true, 'cache_directory' => __DIR__ . '/../../.cache']);
}

function cache_build_cache_key(string $pool, array $attributes): CacheKey
{
    return new CacheKey($pool, $attributes);
}

function cache_build_cache_tag(string $tag): CacheTag
{
    return new CacheTag($tag);
}

function cache_build_cache_tags(array $tags = []): array
{
    $cacheTags = [];
    foreach ($tags as $tag) {
        $cacheTags[] = new CacheTag($tag);
    }

    return $cacheTags;
}

/**
 * @throws JsonException
 */
function cache_set_cache(CacheKey $cacheKey, $value, int $ttl = 3600, array $tags = []): bool
{
    return cache_get_instance()->set($cacheKey, $value, $ttl, $tags);
}

/**
 * @throws JsonException
 */
function cache_get_cache(CacheKey $cacheKey)
{
    static $localBuffer = [];
    static $localBufferSizeBytes = 0;

    $maxItems = 1000;
    $maxBytes = 4 * 1024 * 1024 * 1024;

    $pool = $cacheKey->getPool();
    $attributes = $cacheKey->getAttributes();
    $attributesJson = json_encode($attributes, JSON_THROW_ON_ERROR);
    if ($attributesJson === false) {
        return cache_get_instance()->get($cacheKey);
    }
    $bufferKey = $pool . ':' . md5($attributesJson);

    if (array_key_exists($bufferKey, $localBuffer)) {
        return $localBuffer[$bufferKey]['v'];
    }

    $value = cache_get_instance()->get($cacheKey);

    $stored = ['v' => $value];
    $storedJson = null;
    $storedSize = 0;
    try {
        $storedJson = json_encode($stored, JSON_THROW_ON_ERROR);
        $storedSize = ($storedJson !== false) ? strlen($storedJson) + strlen($bufferKey) : 0;
    } catch (Throwable $e) {
        $storedSize = strlen($bufferKey);
    }

    if ($storedSize > 0) {
        while (!empty($localBuffer) && ((count($localBuffer) + 1) > $maxItems || ($localBufferSizeBytes + $storedSize) > $maxBytes)) {
            reset($localBuffer);
            $oldestKey = key($localBuffer);
            $oldest = current($localBuffer);

            $oldSize = 0;
            try {
                $oldJson = json_encode($oldest, JSON_THROW_ON_ERROR);
                $oldSize = ($oldJson !== false) ? strlen($oldJson) + strlen((string)$oldestKey) : 0;
            } catch (Throwable $e) {
                $oldSize = strlen((string)$oldestKey);
            }

            unset($localBuffer[$oldestKey]);
            $localBufferSizeBytes = max(0, $localBufferSizeBytes - $oldSize);
        }
    }

    $localBuffer[$bufferKey] = $stored;
    $localBufferSizeBytes += $storedSize;

    return $value;
}

/**
 * @throws JsonException
 */
function cache_invalidate_tag(CacheTag $tag): bool
{
    return cache_get_instance()->invalidateTag($tag);
}

/**
 * @param CacheTag[] $tags
 * @throws JsonException
 */
function cache_invalidate_tags(array $tags): bool
{
    return cache_get_instance()->invalidateTags($tags);
}

function cache_invalidate_cache(CacheKey $cacheKey): bool
{
    return cache_get_instance()->invalidateCache($cacheKey);
}

function cache_cleanup_cache_pool(): bool
{
    return cache_get_instance()->cleanupCachePool();
}

function cache_cleanup_cache_tags(): bool
{
    return cache_get_instance()->cleanupCacheTags();
}

function cache_cleanup_expired(): int
{
    return cache_get_instance()->cleanupExpired();
}

/**
 * @throws JsonException
 */
function cache_get_state(): array
{
    return cache_get_instance()->getCacheState();
}
