<?php

namespace Tests\Unit;

use App\Support\CloudinaryImage;
use PHPUnit\Framework\TestCase;

class CloudinaryImageTest extends TestCase
{
    public function test_it_adds_a_compression_transform_before_the_version(): void
    {
        $url = 'https://res.cloudinary.com/demo/image/upload/v1795553614/invitations/4/groom/photo.png';

        $this->assertSame(
            'https://res.cloudinary.com/demo/image/upload/f_auto,q_auto:good,w_1600,c_limit/v1795553614/invitations/4/groom/photo.png',
            CloudinaryImage::forBody($url),
        );
    }

    public function test_it_replaces_an_existing_transform_instead_of_chaining_it(): void
    {
        $url = 'https://res.cloudinary.com/demo/image/upload/w_400,q_auto/v1795553614/invitations/4/groom/photo.png';

        $this->assertSame(
            'https://res.cloudinary.com/demo/image/upload/f_auto,q_auto:good,w_1600,c_limit/v1795553614/invitations/4/groom/photo.png',
            CloudinaryImage::forBody($url),
        );
    }

    public function test_it_builds_a_landscape_share_image(): void
    {
        $url = 'https://res.cloudinary.com/demo/image/upload/v1795553614/invitations/4/cover/photo.png';

        $this->assertSame(
            'https://res.cloudinary.com/demo/image/upload/c_fill,g_auto,w_1200,h_630,f_jpg,q_auto/v1795553614/invitations/4/cover/photo.png',
            CloudinaryImage::forShare($url),
        );
    }

    public function test_it_leaves_local_and_video_urls_untouched(): void
    {
        $local = 'https://undang-aja.test/storage/invitations/4/photo.png';
        $video = 'https://res.cloudinary.com/demo/video/upload/v1795553614/music/song.mp3';

        $this->assertSame($local, CloudinaryImage::forBody($local));
        $this->assertSame($video, CloudinaryImage::forBody($video));
        $this->assertNull(CloudinaryImage::forBody(null));
    }
}
