<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The social share image is a binary asset that crawlers and messengers read
 * directly, so its dimensions and format are part of the contract: WhatsApp and
 * Facebook expect 1200x630 and silently crop anything else.
 */
class OgImageTest extends TestCase
{
    private static function path(): string
    {
        return dirname(__DIR__, 2).'/public/assets/site/img/og-default.png';
    }

    public function test_the_default_share_image_exists_and_matches_the_expected_size(): void
    {
        $path = self::path();

        $this->assertFileExists($path);

        $size = getimagesize($path);

        $this->assertNotFalse($size, 'The share image must be a readable image.');
        $this->assertSame('image/png', $size['mime']);
        $this->assertSame(1200, $size[0]);
        $this->assertSame(630, $size[1]);
    }

    public function test_the_share_image_stays_small_enough_for_chat_previews(): void
    {
        // Messengers download the whole file before showing the preview.
        $this->assertLessThan(
            300 * 1024,
            filesize(self::path()),
            'Keep the share image well under the 300 KB preview budget.',
        );
    }
}
