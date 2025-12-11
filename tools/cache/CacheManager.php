<?php

declare(strict_types=1);

class CacheManager
{
    private const GZ_DEFLATE_LEVEL = 6;
    private const TAG_SUFFIX = '.tags';
    private const CACHE_SUFFIX = '.cache';

    private static ?self $instance = null;
    private ?bool $cacheEnabled;
    private ?string $cacheDirectory;

    private function __construct(array $config)
    {
        $this->cacheEnabled = $config['cache_enabled'] ?? null;
        $this->cacheDirectory = $config['cache_directory'] ?? null;

        if (!$this->cacheEnabled && !is_dir($this->cacheDirectory)) {
            throw new RuntimeException('Cache directory does not exist');
        }
    }

    public static function getInstance(array $config): self
    {
        if (self::$instance === null) {
            self::$instance = new self($config);
        }
        return self::$instance;
    }

    /**
     * @throws JsonException
     */
    public function set(CacheKey $cacheKey, $value, int $ttl = 3600, array $tags = []): bool
    {
        if (!$this->cacheEnabled) {
            return false;
        }

        $currentTime = time();
        $cacheFile = $this->getCacheFile($cacheKey);
        $expiresAt = $currentTime + $ttl;

        if ($expiresAt <= $currentTime) {
            return false;
        }

        $data = [
            'value' => $value,
            'expires_at' => $expiresAt,
            'tags' => array_map(
                static fn(CacheTag $tag): string => $tag->getName(),
                $tags
            ),
        ];

        $content = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($content === false) {
            throw new RuntimeException('Failed to encode data to JSON');
        }

        $compressed = gzdeflate($content, self::GZ_DEFLATE_LEVEL);
        if ($compressed === false) {
            throw new RuntimeException('Failed to compress data');
        }

        $fileHandle = fopen($cacheFile, 'cb');
        if ($fileHandle === false) {
            throw new RuntimeException('Failed to open cache file');
        }

        try {
            if (!flock($fileHandle, LOCK_EX)) {
                throw new RuntimeException('Failed to acquire exclusive lock on cache file');
            }

            if (ftruncate($fileHandle, 0) === false || fwrite($fileHandle, $compressed) === false) {
                throw new RuntimeException('Failed to write cache file');
            }

            foreach ($tags as $tag) {
                $this->addToTagIndex($tag, $cacheKey);
            }

            fflush($fileHandle);
            flock($fileHandle, LOCK_UN);
        } finally {
            fclose($fileHandle);
        }

        return true;
    }

    public function get(CacheKey $cacheKey)
    {
        if (!$this->cacheEnabled) {
            return null;
        }

        $cacheFile = $this->getCacheFile($cacheKey);
        if (!file_exists($cacheFile)) {
            return null;
        }

        $fileHandle = fopen($cacheFile, 'rb');
        if ($fileHandle === false) {
            throw new RuntimeException('Failed to open cache file');
        }

        try {
            if (!flock($fileHandle, LOCK_SH)) {
                throw new RuntimeException('Failed to acquire shared lock on cache file');
            }

            $compressed = stream_get_contents($fileHandle);
            if ($compressed === false) {
                throw new RuntimeException('Failed to read cache file');
            }

            $content = gzinflate($compressed);
            if ($content === false || !$this->isStringValidJsonString($content)) {
                throw new RuntimeException('Invalid JSON data or failed to read cache file');
            }

            $data = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
            if (!isset($data['expires_at']) || $data['expires_at'] < time()) {
                unlink($cacheFile);
                return null;
            }

            flock($fileHandle, LOCK_UN);
        } finally {
            fclose($fileHandle);
        }

        return $data['value'];
    }

    public function invalidateTag(CacheTag $tag): bool
    {
        $tagFile = $this->getTagFile($tag);
        if (!file_exists($tagFile)) {
            return false;
        }

        $fileHandle = fopen($tagFile, 'rb');
        if ($fileHandle === false) {
            throw new RuntimeException('Failed to open tag file');
        }

        try {
            if (!flock($fileHandle, LOCK_SH)) {
                throw new RuntimeException('Failed to acquire shared lock on tag file');
            }

            $content = stream_get_contents($fileHandle);
            if ($content === false) {
                throw new RuntimeException('Failed to read tag file');
            }

            $cacheKeys = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($cacheKeys)) {
                throw new RuntimeException('Invalid tag file format');
            }

            foreach ($cacheKeys as $serializedKey) {
                $keyData = json_decode($serializedKey, true, 512, JSON_THROW_ON_ERROR);
                if (is_array($keyData)) {
                    $cacheKey = new CacheKey($keyData['pool'], $keyData['attributes']);
                    $this->invalidateCache($cacheKey);
                }
            }

            flock($fileHandle, LOCK_UN);
        } finally {
            fclose($fileHandle);
        }

        unlink($tagFile);

        return true;
    }

    /**
     * @throws JsonException
     */
    public function invalidateTags(array $tags): bool
    {
        $result = true;
        foreach ($tags as $tag) {
            $result = $this->invalidateTag($tag) && $result;
        }

        return $result;
    }

    public function invalidateCache(CacheKey $cacheKey): bool
    {
        $cacheFile = $this->getCacheFile($cacheKey);
        if (!file_exists($cacheFile)) {
            return false;
        }

        $fileHandle = fopen($cacheFile, 'cb');
        if ($fileHandle === false) {
            throw new RuntimeException('Failed to open cache file');
        }

        try {
            if (!flock($fileHandle, LOCK_EX)) {
                throw new RuntimeException('Failed to acquire exclusive lock on cache file');
            }

            if (!unlink($cacheFile)) {
                throw new RuntimeException('Failed to delete cache file');
            }

            flock($fileHandle, LOCK_UN);
        } finally {
            fclose($fileHandle);
        }

        return true;
    }

    public function cleanupCachePool(): bool
    {
        $directory = rtrim($this->cacheDirectory, '/\\') . '/pool';

        if (!is_dir($directory)) {
            throw new RuntimeException(
                sprintf(
                    'Cache directory "%s" does not exist or is not accessible',
                    $directory
                )
            );
        }

        try {
            return $this->cleanupCacheDirectory($directory);
        } catch (RuntimeException $exception) {
            throw new RuntimeException(
                sprintf('Failed to cleanup cache: %s', $exception->getMessage()),
                $exception->getCode(),
                $exception,
            );
        }
    }

    public function cleanupCacheTags(): bool
    {
        $directory = rtrim($this->cacheDirectory, '/\\') . '/tags';

        if (!is_dir($directory)) {
            throw new RuntimeException(
                sprintf(
                    'Cache directory "%s" does not exist or is not accessible',
                    $directory
                )
            );
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        $hasFiles = false;

        /** @var \SplFileInfo $item */
        foreach ($items as $item) {
            if ($item->isDir()) {
                continue;
            }

            if ($item->getExtension() !== 'tags') {
                continue;
            }

            $path = $item->getRealPath();
            $hasFiles = true;
            $fileHandle = @fopen($path, 'cb');
            if ($fileHandle === false) {
                throw new RuntimeException(
                    sprintf(
                        'Failed to open tag file "%s". Error: %s',
                        $path,
                        error_get_last()['message'] ?? 'Unknown error'
                    )
                );
            }

            try {
                if (!flock($fileHandle, LOCK_EX)) {
                    throw new RuntimeException(
                        sprintf(
                            'Failed to acquire exclusive lock on tag file: %s',
                            $path
                        )
                    );
                }

                if (!@unlink($path)) {
                    throw new RuntimeException(
                        sprintf(
                            'Failed to delete tag file "%s". Error: %s',
                            $path,
                            error_get_last()['message'] ?? 'Unknown error'
                        )
                    );
                }

                flock($fileHandle, LOCK_UN);
            } finally {
                fclose($fileHandle);
            }
        }

        return $hasFiles;
    }

    public function cleanupExpired(): int
    {
        if (!$this->cacheEnabled) {
            return 0;
        }

        $poolDir = rtrim((string)$this->cacheDirectory, '/\\') . '/pool';
        if (!is_dir($poolDir)) {
            return 0;
        }

        $removed = 0;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($poolDir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        /** @var \SplFileInfo $item */
        foreach ($iterator as $item) {
            if (!$item->isFile() || $item->getExtension() !== 'cache') {
                continue;
            }

            $path = $item->getRealPath();
            if ($path === false) {
                continue;
            }

            $fh = @fopen($path, 'rb');
            if ($fh === false) {
                $this->deleteWithLock($path) && $removed++;
                continue;
            }

            $expired = false;

            try {
                if (!flock($fh, LOCK_SH)) {
                    fclose($fh);
                    continue;
                }

                $compressed = @stream_get_contents($fh);
                if ($compressed === false) {
                    $expired = true;
                } else {
                    $content = @gzinflate($compressed);
                    if ($content === false) {
                        $expired = true;
                    } else {
                        $data = @json_decode($content, true);
                        if (!is_array($data) || !isset($data['expires_at'])) {
                            $expired = true;
                        } else {
                            $expired = (int)$data['expires_at'] < time();
                        }
                    }
                }

                flock($fh, LOCK_UN);
            } finally {
                fclose($fh);
            }

            if ($expired) {
                $this->deleteWithLock($path) && $removed++;
            }
        }

        return $removed;
    }

    /**
     * @throws JsonException
     */
    public function getCacheState(): array
    {
        if (!$this->cacheEnabled || !is_dir($this->cacheDirectory)) {
            return [];
        }

        $state = [];

        $poolsDir = rtrim($this->cacheDirectory, '/\\') . '/pool';
        if (is_dir($poolsDir)) {
            $poolIterator = new \DirectoryIterator($poolsDir);
            foreach ($poolIterator as $poolInfo) {
                if (!$poolInfo->isDir() || $poolInfo->isDot()) {
                    continue;
                }

                $poolName = $poolInfo->getFilename();
                $poolPath = $poolInfo->getPathname();
                $poolData = [
                    'name' => $poolName,
                    'directory' => $poolPath,
                    'number_of_items' => 0,
                    'size_of_every_item' => [],
                    'total_size' => 0,
                ];

                $fileIterator = new \DirectoryIterator($poolPath);
                foreach ($fileIterator as $fileInfo) {
                    if ($fileInfo->isFile() && $fileInfo->getExtension() === 'cache') {
                        $size = $fileInfo->getSize();
                        $poolData['number_of_items']++;
                        $poolData['size_of_every_item'][$fileInfo->getFilename()] = $size;
                        $poolData['total_size'] += $size;
                    }
                }

                if ($poolData['number_of_items'] > 0) {
                    $state[] = $poolData;
                }
            }
        }

        $tagsDir = rtrim($this->cacheDirectory, '/\\') . '/tags';
        if (is_dir($tagsDir)) {
            $tagIterator = new \DirectoryIterator($tagsDir);
            foreach ($tagIterator as $tagFileInfo) {
                if (!$tagFileInfo->isFile() || $tagFileInfo->getExtension() !== 'tags') {
                    continue;
                }

                $tagFileName = $tagFileInfo->getFilename();
                $tagFilePath = $tagFileInfo->getPathname();

                $tagData = [
                    'name' => 'tag:' . pathinfo($tagFileName, PATHINFO_FILENAME),
                    'directory' => $tagsDir,
                    'number_of_items' => 0,
                    'size_of_every_item' => [],
                    'total_size' => 0,
                ];

                $content = file_get_contents($tagFilePath);
                if ($content === false) {
                    continue;
                }

                $cacheKeys = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
                if (!is_array($cacheKeys)) {
                    continue;
                }

                $tagData['number_of_items'] = count($cacheKeys);

                foreach ($cacheKeys as $serializedKey) {
                    $keyData = json_decode($serializedKey, true, 512, JSON_THROW_ON_ERROR);
                    if (!is_array($keyData)) {
                        continue;
                    }

                    try {
                        $cacheKey = new CacheKey($keyData['pool'], $keyData['attributes']);
                        $cacheFile = $this->getCacheFile($cacheKey);
                        if (file_exists($cacheFile)) {
                            $size = filesize($cacheFile);
                            if ($size !== false) {
                                $tagData['size_of_every_item'][basename($cacheFile)] = $size;
                                $tagData['total_size'] += $size;
                            }
                        }
                    } catch (RuntimeException $exception) {
                        // Ignore if cache key is invalid
                    }
                }

                if ($tagData['number_of_items'] > 0) {
                    $state[] = $tagData;
                }
            }
        }

        return $state;
    }

    private function cleanupCacheDirectory(string $directory): bool
    {
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        $hasFiles = false;

        /** @var \SplFileInfo $item */
        foreach ($items as $item) {
            $path = $item->getRealPath();

            if ($item->isDir()) {
                if ($path === $this->cacheDirectory . '/pool') {
                    continue;
                }

                if (@rmdir($path) === false) {
                    throw new RuntimeException(
                        sprintf(
                            'Failed to remove directory "%s". Error: %s',
                            $path,
                            error_get_last()['message'] ?? 'Unknown error'
                        )
                    );
                }
                continue;
            }

            if ($item->getExtension() !== 'cache') {
                continue;
            }

            $hasFiles = true;
            $fileHandle = @fopen($path, 'cb');
            if ($fileHandle === false) {
                throw new RuntimeException(
                    sprintf(
                        'Failed to open cache file "%s". Error: %s',
                        $path,
                        error_get_last()['message'] ?? 'Unknown error'
                    )
                );
            }

            try {
                if (!flock($fileHandle, LOCK_EX)) {
                    throw new RuntimeException(
                        sprintf(
                            'Failed to acquire exclusive lock on cache file: %s',
                            $path
                        )
                    );
                }

                if (!@unlink($path)) {
                    throw new RuntimeException(
                        sprintf(
                            'Failed to delete cache file "%s". Error: %s',
                            $path,
                            error_get_last()['message'] ?? 'Unknown error'
                        )
                    );
                }

                flock($fileHandle, LOCK_UN);
            } finally {
                fclose($fileHandle);
            }
        }

        return $hasFiles;
    }

    /**
     * @throws JsonException
     */
    private function addToTagIndex(CacheTag $tag, CacheKey $cacheKey): void
    {
        $tagFile = $this->getTagFile($tag);

        $tagsDir = dirname($tagFile);
        if (!is_dir($tagsDir) && !mkdir($tagsDir, 0777, true) && !is_dir($tagsDir)) {
            throw new RuntimeException(
                sprintf(
                    'Failed to create tags directory "%s". Error: %s',
                    $tagsDir,
                    error_get_last()['message'] ?? 'Unknown error'
                )
            );
        }

        $cacheKeys = [];
        if (file_exists($tagFile)) {
            $content = @file_get_contents($tagFile);
            if ($content !== false && $content !== '') {
                $cacheKeys = json_decode($content, true, 512, JSON_THROW_ON_ERROR) ?? [];
            }
        }

        $keyData = [
            'pool' => $cacheKey->getPool(),
            'attributes' => $cacheKey->getAttributes(),
        ];
        $serializedKey = json_encode($keyData, JSON_THROW_ON_ERROR);
        if ($serializedKey === false) {
            throw new RuntimeException('Failed to serialize cache key');
        }

        if (!in_array($serializedKey, $cacheKeys, true)) {
            $cacheKeys[] = $serializedKey;
        }

        $jsonContent = json_encode($cacheKeys, JSON_THROW_ON_ERROR);
        $tempFile = $tagFile . '.tmp.' . uniqid('', true);

        $fileHandle = @fopen($tempFile, 'wb');
        if ($fileHandle === false) {
            throw new RuntimeException(
                sprintf(
                    'Failed to open temporary tag file "%s". Error: %s',
                    $tempFile,
                    error_get_last()['message'] ?? 'Unknown error'
                )
            );
        }

        try {
            if (!flock($fileHandle, LOCK_EX)) {
                throw new RuntimeException('Failed to acquire exclusive lock on temporary tag file');
            }

            if (fwrite($fileHandle, $jsonContent) === false) {
                throw new RuntimeException('Failed to write to temporary tag file');
            }

            fflush($fileHandle);
            flock($fileHandle, LOCK_UN);
        } finally {
            fclose($fileHandle);
        }

        if (!@rename($tempFile, $tagFile)) {
            @unlink($tempFile);
            throw new RuntimeException(
                sprintf(
                    'Failed to replace tag file "%s". Error: %s',
                    $tagFile,
                    error_get_last()['message'] ?? 'Unknown error'
                )
            );
        }
    }

    private function getTagFile(CacheTag $tag): string
    {
        return rtrim($this->cacheDirectory, '/\\') . '/tags/' . md5($tag->getName()) . self::TAG_SUFFIX;
    }

    private function getCacheFile(CacheKey $cacheKey): string
    {
        $pool = strip_tags(trim($cacheKey->getPool()));
        if (empty($pool)) {
            throw new RuntimeException(
                'Cache pool identifier cannot be empty. Please provide a valid pool name.'
            );
        }

        $attributes = $cacheKey->getAttributes();
        if (empty($attributes)) {
            throw new RuntimeException(
                'Cache key attributes cannot be empty. At least one attribute is required for cache key generation.'
            );
        }

        $directory = rtrim($this->cacheDirectory, '/\\') . '/pool/' . trim($pool, '/\\');
        if (!is_dir($directory) && !mkdir($directory, 0777, true) && !is_dir($directory)) {
            throw new RuntimeException(
                sprintf(
                    'Failed to create cache directory "%s". ' .
                    'Please check directory permissions and available disk space. Error: %s',
                    $directory,
                    error_get_last()['message'] ?? 'Unknown error'
                )
            );
        }

        if (($encoded = json_encode($attributes, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)) === false) {
            throw new RuntimeException(
                sprintf(
                    'Failed to encode cache key attributes. JSON error: %s',
                    json_last_error_msg()
                )
            );
        }

        return $directory . '/' . md5($encoded) . self::CACHE_SUFFIX;
    }

    private function isStringValidJsonString(string $json): bool
    {
        json_decode($json);

        return json_last_error() === JSON_ERROR_NONE;
    }

    private function deleteWithLock(string $path): bool
    {
        $fh = @fopen($path, 'cb');
        if ($fh === false) {
            return @unlink($path);
        }

        try {
            if (!flock($fh, LOCK_EX)) {
                return false;
            }
            $ok = @unlink($path);
            flock($fh, LOCK_UN);
            return $ok;
        } finally {
            fclose($fh);
        }
    }
}
