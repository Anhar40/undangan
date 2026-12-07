<?php

namespace App\Support;

/**
 * Cache-busted URLs for the site's own CSS and JS.
 *
 * The container serves `/assets/*` with a seven day `Cache-Control`. That is
 * what makes repeat visits fast, but an unversioned URL means a browser keeps
 * an old stylesheet for up to a week after a deploy: the new markup arrives
 * (HTML is never cached) and renders with stale CSS. Appending a content hash
 * gives every changed file a new URL, so a deploy is picked up immediately
 * while unchanged assets stay cached.
 */
class Asset
{
    /** @var array<string, string> */
    private static array $hashes = [];

    /**
     * Absolute URL with a content hash, for example
     * `/assets/site/css/site.css?v=3f9a1c2d`.
     */
    public static function url(string $path): string
    {
        $version = self::version($path);

        return $version === null
            ? asset($path)
            : asset($path).'?v='.$version;
    }

    /**
     * The content hash used as the version, or null when the file is missing
     * (an admin upload or a host that serves assets from elsewhere).
     */
    public static function version(string $path): ?string
    {
        if (array_key_exists($path, self::$hashes)) {
            return self::$hashes[$path] !== '' ? self::$hashes[$path] : null;
        }

        $file = public_path($path);
        $hash = is_file($file) ? (sha1_file($file) ?: '') : '';

        self::$hashes[$path] = $hash !== '' ? substr($hash, 0, 8) : '';

        return $hash !== '' ? self::$hashes[$path] : null;
    }

    /** Test seam: forget hashes so a changed file is re-read. */
    public static function flush(): void
    {
        self::$hashes = [];
    }
}
