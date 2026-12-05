<?php

namespace App\Support;

/**
 * Cloudinary delivery URLs can be resized and re-encoded on the fly. The
 * upload bucket stores large PNG originals (up to ~600 KB each), which is the
 * largest part of the public invitation page's Largest Contentful Paint. The
 * helpers below keep the same image, only compressed and capped in width.
 */
class CloudinaryImage
{
    /** Photos in the invitation body never need more than this many pixels. */
    private const BODY_TRANSFORM = 'f_auto,q_auto:good,w_1600,c_limit';

    /** Open Graph crawlers expect a fixed landscape JPEG. */
    private const SHARE_TRANSFORM = 'c_fill,g_auto,w_1200,h_630,f_jpg,q_auto';

    public static function forBody(?string $url): ?string
    {
        return self::deliver($url, self::BODY_TRANSFORM);
    }

    public static function forShare(?string $url): ?string
    {
        return self::deliver($url, self::SHARE_TRANSFORM);
    }

    /**
     * Insert (or replace) a transformation segment on a Cloudinary image URL.
     * Non-Cloudinary URLs, videos, and raw files are returned unchanged.
     */
    public static function deliver(?string $url, string $transform): ?string
    {
        if ($url === null || $url === '') {
            return $url;
        }

        if (! preg_match('~^(https?://res\.cloudinary\.com/[^/]+/image/upload/)(.*)$~i', $url, $matches)) {
            return $url;
        }

        $prefix = $matches[1];
        $segments = explode('/', $matches[2]);

        // Already-transformed URLs get their old segment replaced so the
        // requested size/format is not overridden later in the chain.
        if ($segments !== [] && self::isTransform($segments[0])) {
            array_shift($segments);
        }

        if ($segments === []) {
            return $url;
        }

        return $prefix.$transform.'/'.implode('/', $segments);
    }

    private static function isTransform(string $segment): bool
    {
        // A transform looks like "f_auto,q_auto:good,w_1600,c_limit" and never
        // contains a file extension. Version prefixes ("v1234") and folder
        // names ("photo-cover") do not match.
        return preg_match('~^[a-z]{1,3}_[^,/]+(?:,[a-z]{1,3}_[^,/]+)*$~i', $segment) === 1;
    }
}
