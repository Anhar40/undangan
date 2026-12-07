<?php

/**
 * Generates the default Open Graph / social share image.
 *
 * Run: php tools/generate-og-image.php
 * Output: public/assets/site/img/og-default.png (1200x630)
 *
 * The design follows the site's own palette (warm paper, gold hairlines, deep
 * ink) so a shared link looks like the product instead of a blank card.
 * Requires the GD extension with FreeType.
 */

declare(strict_types=1);

const WIDTH = 1200;
const HEIGHT = 630;

const INK = [0x1B, 0x16, 0x12];
const INK_SOFT = [0x2E, 0x25, 0x1D];
const PAPER = [0xFD, 0xFB, 0xF8];
const CARD = [0xFF, 0xFC, 0xF7];
const GOLD = [0xB5, 0x93, 0x5A];
const GOLD_LIGHT = [0xE3, 0xC6, 0x91];
const LINE = [0xD9, 0xCB, 0xB9];
const MUTED = [0xC9, 0xBB, 0xA8];

$root = dirname(__DIR__);
$out = $root.'/public/assets/site/img/og-default.png';
$fonts = [
    'serif' => 'C:/Windows/Fonts/georgia.ttf',
    'serif_bold' => 'C:/Windows/Fonts/georgiab.ttf',
    'serif_italic' => 'C:/Windows/Fonts/georgiai.ttf',
    'sans' => 'C:/Windows/Fonts/segoeui.ttf',
    'sans_semibold' => 'C:/Windows/Fonts/seguisb.ttf',
    'sans_bold' => 'C:/Windows/Fonts/segoeuib.ttf',
];

foreach ($fonts as $name => $path) {
    if (! is_file($path)) {
        fwrite(STDERR, "Missing font: {$name} ({$path})\n");
        exit(1);
    }
}

$image = imagecreatetruecolor(WIDTH, HEIGHT);
imageantialias($image, true);

/** Blend two RGB arrays. */
$mix = static function (array $a, array $b, float $t): array {
    return [
        (int) round($a[0] + ($b[0] - $a[0]) * $t),
        (int) round($a[1] + ($b[1] - $a[1]) * $t),
        (int) round($a[2] + ($b[2] - $a[2]) * $t),
    ];
};

$color = static function (array $rgb) use ($image): int {
    return imagecolorallocate($image, $rgb[0], $rgb[1], $rgb[2]);
};

// ---------------------------------------------------------------- background
// Vertical gradient with a warm glow behind the invitation card on the right.
for ($y = 0; $y < HEIGHT; $y++) {
    for ($x = 0; $x < WIDTH; $x++) {
        $t = $y / HEIGHT;
        $base = $mix(INK, INK_SOFT, $t * 0.9);

        // Radial warm light, centred on the card.
        $dx = ($x - 940) / 620;
        $dy = ($y - 315) / 470;
        $glow = max(0.0, 1.0 - sqrt($dx * $dx + $dy * $dy));
        $glow = $glow ** 2.1;

        $rgb = $mix($base, [0x5A, 0x45, 0x2C], $glow * 0.55);
        imagesetpixel($image, $x, $y, $color($rgb));
    }
}

// ------------------------------------------------------------- helper shapes
/** Filled rounded rectangle. */
$roundRect = static function ($im, int $x1, int $y1, int $x2, int $y2, int $r, int $fill): void {
    $r = max(0, min($r, (int) floor(min($x2 - $x1, $y2 - $y1) / 2)));
    imagefilledrectangle($im, $x1 + $r, $y1, $x2 - $r, $y2, $fill);
    imagefilledrectangle($im, $x1, $y1 + $r, $x2, $y2 - $r, $fill);

    foreach ([[$x1 + $r, $y1 + $r, 180, 270], [$x2 - $r, $y1 + $r, 270, 360], [$x1 + $r, $y2 - $r, 90, 180], [$x2 - $r, $y2 - $r, 0, 90]] as [$cx, $cy, $from, $to]) {
        imagefilledarc($im, $cx, $cy, $r * 2, $r * 2, $from, $to, $fill, IMG_ARC_PIE);
    }
};

/** Rounded rectangle outline. */
$roundStroke = static function ($im, int $x1, int $y1, int $x2, int $y2, int $r, int $line): void {
    // A plain rectangle reads as a hairline at this size; arcs at these radii
    // render with visible artefacts in GD, so the corners stay square.
    imagerectangle($im, $x1, $y1, $x2, $y2, $line);
};

/** Width of a string in a font. */
$measure = static function (int $size, string $font, string $text): int {
    $box = imagettfbbox($size, 0, $font, $text);

    return abs($box[2] - $box[0]);
};

/** Largest font size at which every line fits the given width. */
$fitSize = static function (int $start, string $font, array $lines, int $maxWidth) use ($measure): int {
    $size = $start;

    while ($size > 12) {
        $widest = 0;
        foreach ($lines as $line) {
            $widest = max($widest, $measure($size, $font, $line));
        }

        if ($widest <= $maxWidth) {
            return $size;
        }

        $size--;
    }

    return $size;
};

/** Draw text with letter tracking (GD has no native letter-spacing). */
$tracked = static function ($im, int $size, string $font, string $text, int $x, int $y, int $fill, float $tracking = 0.0): int {
    $cursor = $x;
    $length = mb_strlen($text);

    for ($i = 0; $i < $length; $i++) {
        $char = mb_substr($text, $i, 1);
        imagettftext($im, $size, 0, (int) round($cursor), $y, $fill, $font, $char);
        $box = imagettfbbox($size, 0, $font, $char);
        $cursor += abs($box[2] - $box[0]) + $tracking;
    }

    return (int) round($cursor - $x - $tracking);
};

// ------------------------------------------------------------------ framing
// Thin gold hairline inset, like the printed stationery the templates mimic.
$frame = $color(GOLD);
imagesetthickness($image, 1);
imagerectangle($image, 34, 34, WIDTH - 34, HEIGHT - 34, $color([0x6B, 0x54, 0x35]));
imagerectangle($image, 40, 40, WIDTH - 40, HEIGHT - 40, $frame);

// ---------------------------------------------------------- invitation card
$cardX1 = 712;
$cardY1 = 96;
$cardX2 = 1128;
$cardY2 = 534;

// Soft stacked sheets for depth, offset down-right so they read as shadow.
$roundRect($image, $cardX1 + 12, $cardY1 + 20, $cardX2 + 20, $cardY2 + 20, 12, $color([0x38, 0x2C, 0x21]));
$roundRect($image, $cardX1 + 5, $cardY1 + 9, $cardX2 + 9, $cardY2 + 9, 12, $color([0x48, 0x38, 0x29]));
$roundRect($image, $cardX1, $cardY1, $cardX2, $cardY2, 10, $color(CARD));
$roundStroke($image, $cardX1 + 18, $cardY1 + 18, $cardX2 - 18, $cardY2 - 18, 6, $color(LINE));

$cardCenter = (int) (($cardX1 + $cardX2) / 2);
$goldLight = $color(GOLD_LIGHT);
$goldColor = $color(GOLD);
$inkColor = $color([0x2A, 0x25, 0x20]);
$mutedColor = $color([0x8A, 0x7C, 0x6C]);

$label = 'SAVE THE DATE';
$labelWidth = $measure(12, $fonts['sans_semibold'], $label) + (mb_strlen($label) - 1) * 3.2;
$tracked($image, 12, $fonts['sans_semibold'], $label, (int) ($cardCenter - $labelWidth / 2), $cardY1 + 74, $goldColor, 3.2);

// Divider with a diamond in the middle.
imageline($image, $cardCenter - 88, $cardY1 + 104, $cardCenter - 14, $cardY1 + 104, $color(LINE));
imageline($image, $cardCenter + 14, $cardY1 + 104, $cardCenter + 88, $cardY1 + 104, $color(LINE));
imagefilledpolygon($image, [$cardCenter, $cardY1 + 98, $cardCenter + 6, $cardY1 + 104, $cardCenter, $cardY1 + 110, $cardCenter - 6, $cardY1 + 104], $goldColor);

$nameSize = 34;
$first = 'Putra';
$amp = '&';
$second = 'Putri';
$firstW = $measure($nameSize, $fonts['serif'], $first);
$ampW = $measure($nameSize, $fonts['serif_italic'], $amp);
$secondW = $measure($nameSize, $fonts['serif'], $second);
$gap = 16;
$totalW = $firstW + $ampW + $secondW + $gap * 2;
$nameX = (int) ($cardCenter - $totalW / 2);
$nameY = $cardY1 + 172;

imagettftext($image, $nameSize, 0, $nameX, $nameY, $inkColor, $fonts['serif'], $first);
imagettftext($image, $nameSize, 0, $nameX + $firstW + $gap, $nameY - 4, $goldColor, $fonts['serif_italic'], $amp);
imagettftext($image, $nameSize, 0, $nameX + $firstW + $ampW + $gap * 2, $nameY, $inkColor, $fonts['serif'], $second);

$dateLabel = '11 . 11 . 2028';
$dateWidth = $measure(12, $fonts['sans'], $dateLabel) + (mb_strlen($dateLabel) - 1) * 2.4;
$tracked($image, 12, $fonts['sans'], $dateLabel, (int) ($cardCenter - $dateWidth / 2), $cardY1 + 220, $mutedColor, 2.4);

imageline($image, $cardCenter - 60, $cardY1 + 252, $cardCenter + 60, $cardY1 + 252, $color(LINE));

$place = 'Bandung';
$placeWidth = $measure(13, $fonts['serif_italic'], $place);
imagettftext($image, 13, 0, (int) ($cardCenter - $placeWidth / 2), $cardY1 + 284, $mutedColor, $fonts['serif_italic'], $place);

// Small ornament under the text block.
foreach ([[-1, 0], [1, 0]] as [$dir, $offset]) {
    imagefilledellipse($image, $cardCenter + $dir * 26, $cardY1 + 330 + $offset, 5, 5, $color(GOLD));
}
imagefilledellipse($image, $cardCenter, $cardY1 + 330, 7, 7, $goldColor);

// ------------------------------------------------------------- brand + copy
$leftX = 92;

// Brand mark: gold rounded square with the heart from brand-mark.svg.
$markSize = 58;
$roundRect($image, $leftX, 92, $leftX + $markSize, 92 + $markSize, 16, $goldColor);
$heart = [
    [0.50, 0.74], [0.24, 0.55], [0.20, 0.44], [0.24, 0.33], [0.33, 0.28],
    [0.42, 0.29], [0.50, 0.36], [0.58, 0.29], [0.67, 0.28], [0.76, 0.33],
    [0.80, 0.44], [0.76, 0.55],
];
$points = [];
foreach ($heart as [$px, $py]) {
    $points[] = (int) ($leftX + $px * $markSize);
    $points[] = (int) (92 + $py * $markSize);
}
imagefilledpolygon($image, $points, $color(PAPER));

$brandX = $leftX + $markSize + 18;
imagettftext($image, 27, 0, $brandX, 132, $color(PAPER), $fonts['serif_bold'], 'Undang aja');
$tracked($image, 10, $fonts['sans_semibold'], 'UNDANGAN DIGITAL', $brandX + 1, 152, $goldLight, 2.6);

// Headline: auto-fitted so it can never slide under the card.
$headlineLines = ['Undangan Digital', 'Pernikahan'];
$headlineMaxWidth = $cardX1 - $leftX - 34;
$headlineSize = $fitSize(52, $fonts['serif_bold'], $headlineLines, $headlineMaxWidth);

imagettftext($image, $headlineSize, 0, $leftX - 2, 268, $color(PAPER), $fonts['serif_bold'], $headlineLines[0]);
imagettftext($image, $headlineSize, 0, $leftX - 2, 268 + (int) round($headlineSize * 1.16), $goldLight, $fonts['serif_bold'], $headlineLines[1]);

// Divider.
imageline($image, $leftX, 372, $leftX + 64, 372, $goldColor);
imagefilledellipse($image, $leftX + 76, 372, 7, 7, $goldColor);

// Supporting copy, two lines so it never overflows the column.
$copy = $color([0xD5, 0xC8, 0xB6]);
imagettftext($image, 17, 0, $leftX - 1, 416, $copy, $fonts['sans'], 'Personalisasi isi, lihat pratinjau, lalu bagikan');
imagettftext($image, 17, 0, $leftX - 1, 444, $copy, $fonts['sans'], 'kepada semua tamu lewat satu tautan.');

// Feature pills.
$pills = ['10 tema pilihan', 'Pratinjau gratis', 'Tanpa aplikasi'];
$pillX = $leftX;
$pillY = 492;
$pillH = 40;
$pillFont = $fonts['sans_semibold'];

foreach ($pills as $pill) {
    $textW = $measure(13, $pillFont, $pill);
    $pillW = $textW + 40;

    $roundRect($image, $pillX, $pillY, $pillX + $pillW, $pillY + $pillH, 20, $color([0x30, 0x27, 0x1E]));
    $roundStroke($image, $pillX, $pillY, $pillX + $pillW, $pillY + $pillH, 20, $color([0x6E, 0x59, 0x3B]));
    imagettftext($image, 13, 0, $pillX + 20, $pillY + 26, $color([0xE8, 0xDC, 0xCA]), $pillFont, $pill);

    $pillX += $pillW + 12;
}

// Bottom hairline accent.
imageline($image, $leftX, 566, $leftX + 210, 566, $color([0x5C, 0x49, 0x31]));

imagepng($image, $out, 9);
imagedestroy($image);

printf("Wrote %s (%d x %d, %.1f KB)\n", $out, WIDTH, HEIGHT, filesize($out) / 1024);
