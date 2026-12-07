<?php

namespace App\Support;

use App\Models\Setting;

/**
 * One origin for every URL a crawler may follow.
 *
 * The application is reachable through a custom domain, its www variant and a
 * preview deployment. Canonical links, og:url and the sitemap must all name the
 * same host, otherwise search engines index the same page several times and
 * split its ranking between the copies.
 */
class Seo
{
    /** The canonical origin without a trailing slash. */
    public static function origin(): string
    {
        $configured = trim((string) config('app.canonical_url', ''));
        $fallback = trim((string) config('app.url', ''));

        return rtrim($configured !== '' ? $configured : $fallback, '/');
    }

    /**
     * The brand name used in titles and structured data.
     *
     * APP_NAME wins over the database setting: a title such as "Undangan
     * The brand shown in the navbar, footer, page titles and structured data.
     *
     * The settings table is the authority because a Super Admin edits it, but a
     * stale generic default must never win over the deployed brand: when the
     * stored value is one of the old placeholders the configured APP_NAME is
     * used instead. That keeps one visible name everywhere.
     */
    public static function siteName(): string
    {
        $configured = trim((string) config('app.name', ''));
        $stored = trim((string) Setting::get('app_name', ''));

        if ($stored !== '' && ! self::isPlaceholderBrand($stored)) {
            return $stored;
        }

        if ($configured !== '' && $configured !== 'Laravel') {
            return $configured;
        }

        return $stored !== '' ? $stored : 'INVITE';
    }

    /** Generic defaults that shipped with the skeleton, never a real brand. */
    public static function isPlaceholderBrand(string $name): bool
    {
        return in_array(mb_strtolower(trim($name)), [
            'undangan digital',
            'invite',
            'laravel',
        ], true);
    }

    /**
     * Rewrite an absolute URL that points at this application so it uses the
     * canonical origin. External URLs (Cloudinary images, social profiles) are
     * returned untouched.
     */
    public static function canonicalUrl(?string $url = null): string
    {
        $url = $url === null ? url()->current() : $url;

        if ($url === '' || $url === '#') {
            return $url;
        }

        $origin = self::origin();

        if ($origin === '') {
            return $url;
        }

        if (str_starts_with($url, '//')) {
            $url = 'https:'.$url;
        }

        if (! preg_match('~^https?://~i', $url)) {
            return $origin.'/'.ltrim($url, '/');
        }

        $parts = parse_url($url);

        if (! is_array($parts) || ! isset($parts['host'])) {
            return $url;
        }

        if (! self::isApplicationHost($parts['host'])) {
            return $url;
        }

        $path = $parts['path'] ?? '/';
        $query = isset($parts['query']) ? '?'.$parts['query'] : '';

        return $origin.$path.$query;
    }

    /** Whether a host serves this application (its own domain or the current one). */
    private static function isApplicationHost(string $host): bool
    {
        $host = strtolower($host);
        $candidates = [strtolower((string) parse_url((string) config('app.url', ''), PHP_URL_HOST))];

        foreach ((array) config('app.alternate_hosts', []) as $alternate) {
            $candidates[] = strtolower(trim((string) $alternate));
        }

        if (app()->bound('request')) {
            $candidates[] = strtolower((string) request()->getHost());
        }

        foreach ($candidates as $candidate) {
            if ($candidate !== '' && $candidate === $host) {
                return true;
            }
        }

        return false;
    }
}
