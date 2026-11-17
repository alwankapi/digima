<?php

namespace App;

class GoogleDriveFile
{
    public static function safeUrl(?string $url): ?string
    {
        $parts = parse_url($url ?? '');
        if (! filter_var($url, FILTER_VALIDATE_URL) || ! is_array($parts)
            || ($parts['scheme'] ?? '') !== 'https'
            || strtolower($parts['host'] ?? '') !== 'drive.google.com'
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return null;
        }

        return $url;
    }

    public static function folderUrl(?string $url): ?string
    {
        if (self::safeUrl($url) === null
            || ! preg_match('~\A/drive/(?:u/[0-9]+/)?folders/[A-Za-z0-9_-]+/?\z~', parse_url($url, PHP_URL_PATH) ?? '')) {
            return null;
        }

        return $url;
    }

    public static function id(?string $url): ?string
    {
        if (self::safeUrl($url) === null) {
            return null;
        }

        $parts = parse_url($url);
        if (preg_match('~\A/file/d/([A-Za-z0-9_-]+)(?:/(?:view|preview|edit))?/?\z~', $parts['path'] ?? '', $matches)) {
            return $matches[1];
        }

        if (($parts['path'] ?? '') === '/open') {
            parse_str($parts['query'] ?? '', $query);
            $id = $query['id'] ?? null;
            if (is_string($id) && preg_match('/\A[A-Za-z0-9_-]+\z/', $id)) {
                return $id;
            }
        }

        return null;
    }
}
