<?php

namespace Almakano\BassetCss;

use Backpack\Basset\Facades\Basset;

class UrlResolver {
    public static function resolve(string $base, string $relative): string {
        // If relative is already absolute or a data URI, return it
        if (preg_match('/^(https?:)?\/\//i', $relative)) {
            if (str_starts_with($relative, '//'))
                return 'https:' . $relative;
            return $relative;
        }

        if (preg_match('/^data:/i', $relative) || str_starts_with($relative, '#'))
            return $relative;

        // If base is a URL
        if (filter_var($base, FILTER_VALIDATE_URL) || preg_match('/^https?:\/\//i', $base)) {
            $parts = parse_url($base);
            $scheme = $parts['scheme'] ?? 'http';
            $host = $parts['host'] ?? '';
            $port = isset($parts['port']) ? ':' . $parts['port'] : '';
            $path = $parts['path'] ?? '';

            // If relative path starts with '/', it is relative to host root
            if (str_starts_with($relative, '/'))
                return "{$scheme}://{$host}{$port}" . self::normalizePath($relative);

            // Otherwise, relative to the directory containing the base URL path
            $dir = dirname($path);
            if ($dir === '.' || $dir === '/') $dir = '';

            $joinedPath = $dir . '/' . $relative;
            return "{$scheme}://{$host}{$port}" . self::normalizePath($joinedPath);
        }

        // If base is a local file path
        if (str_starts_with($relative, '/'))
            return self::normalizePath($relative);

        // Otherwise relative to base directory
        $dir = dirname($base);
        $joinedPath = $dir . '/' . $relative;
        return self::normalizePath($joinedPath);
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
        $prefix = str_starts_with($path, '/') ? '/' : '';
        return $prefix . implode('/', $absolutes);
    }
}
