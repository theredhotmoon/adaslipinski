<?php

namespace App\Support;

/**
 * Diary videos are YouTube links only (no video hosting of our own). This extracts
 * the 11-character video id from the URL shapes people paste, so the site can embed
 * it via youtube-nocookie.com. Anything else (other hosts, lookalike domains) → null.
 */
class YouTube
{
    private const HOSTS = [
        'youtube.com', 'www.youtube.com', 'm.youtube.com', 'music.youtube.com',
        'youtube-nocookie.com', 'www.youtube-nocookie.com', 'youtu.be',
    ];

    public static function idFrom(?string $url): ?string
    {
        if (blank($url)) {
            return null;
        }

        $parts = parse_url(trim($url));
        $host = strtolower($parts['host'] ?? '');
        if (! in_array($host, self::HOSTS, true)) {
            return null;
        }

        $path = $parts['path'] ?? '';
        parse_str($parts['query'] ?? '', $query);

        $candidate = match (true) {
            $host === 'youtu.be' => ltrim($path, '/'),
            isset($query['v']) && is_string($query['v']) => $query['v'],
            (bool) preg_match('#^/(?:embed|shorts|live)/([^/?]+)#', $path, $m) => $m[1],
            default => '',
        };

        return preg_match('/^[A-Za-z0-9_-]{11}$/', $candidate) ? $candidate : null;
    }
}
