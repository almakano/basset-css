<?php

namespace Almakano\BassetCss;

use Backpack\Basset\Facades\Basset;

class UrlResolver {
    public static function appendVersion(string $url, string $asset): string {
        // Only version local CSS and JavaScript assets.
        if (preg_match('/^(https?:)?\/\//i', $asset) || preg_match('/^data:/i', $asset))
            return $url;

        try {
            $sourcePath = Basset::buildCacheEntry($asset)->getAssetPath();
            $sourcePath = preg_replace('/[?#].*$/', '', $sourcePath);

            if (!is_string($sourcePath) || !is_file($sourcePath))
                return $url;

            $extension = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION));
            if (!in_array($extension, ['css', 'js'], true))
                return $url;

            $version = substr(md5((string) filemtime($sourcePath)), 0, 5);
            $parts = parse_url($url);

            if ($parts === false)
                return $url;

            $query = [];
            if (!empty($parts['query']))
                parse_str($parts['query'], $query);

            $query['v'] = $version;

            // Preserve the original URL verbatim; only replace its query string.
            $result = preg_replace('/[?#].*$/', '', $url);
            $result .= '?' . http_build_query($query);
            if (isset($parts['fragment']))
                $result .= '#' . $parts['fragment'];

            return $result;
        } catch (\Throwable $e) {
            logger()->warning('[BassetCss] Unable to version asset URL: ' . $e->getMessage());
            return $url;
        }
    }

    public static function resolve(string $base, string $relative): string {
        if (preg_match('/^(https?:)?\/\//i', $relative)) {
            if (str_starts_with($relative, '//'))
                return 'https:' . $relative;
            return $relative;
        }

        if (preg_match('/^data:/i', $relative) || str_starts_with($relative, '#'))
            return $relative;

        if (filter_var($base, FILTER_VALIDATE_URL) || preg_match('/^https?:\/\//i', $base)) {
            $parts = parse_url($base);
            $scheme = $parts['scheme'] ?? 'http';
            $host = $parts['host'] ?? '';
            $port = isset($parts['port']) ? ':' . $parts['port'] : '';
            $path = $parts['path'] ?? '';

            if (str_starts_with($relative, '/'))
                return "{$scheme}://{$host}{$port}" . self::normalizePath($relative);

            $dir = dirname($path);
            if ($dir === '.' || $dir === '/') $dir = '';

            return "{$scheme}://{$host}{$port}" . self::normalizePath($dir . '/' . $relative);
        }

        if (str_starts_with($relative, '/'))
            return self::normalizePath($relative);

        return self::normalizePath(dirname($base) . '/' . $relative);
    }

    private static function normalizePath(string $path): string {
        $path = str_replace('\\', '/', $path);
        $parts = explode('/', $path);
        $absolutes = [];
        foreach ($parts as $part) {
            if ('.' === $part || '' === $part) continue;
            if ('..' === $part) array_pop($absolutes);
            else $absolutes[] = $part;
        }
        return (str_starts_with($path, '/') ? '/' : '') . implode('/', $absolutes);
    }
}
