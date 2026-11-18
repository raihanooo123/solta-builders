<?php

/**
 * Writes a PNG to a temp file: a filled rectangle on a background.
 *
 * @param  array{0: int, 1: int, 2: int, 3?: int}|null  $background  RGB(A) with GD alpha (0 opaque – 127 transparent); null = transparent
 * @param  array{x: int, y: int, width: int, height: int}  $box
 */
function makeTestPng(int $width, int $height, ?array $background, array $box): string
{
    $image = imagecreatetruecolor($width, $height);
    imagesavealpha($image, true);
    imagealphablending($image, false);

    $fill = $background === null
        ? imagecolorallocatealpha($image, 0, 0, 0, 127)
        : imagecolorallocatealpha($image, $background[0], $background[1], $background[2], $background[3] ?? 0);
    imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, (int) $fill);

    $ink = (int) imagecolorallocatealpha($image, 0, 74, 54, 0);
    imagefilledrectangle($image, $box['x'], $box['y'], $box['x'] + $box['width'] - 1, $box['y'] + $box['height'] - 1, $ink);

    $path = tempnam(sys_get_temp_dir(), 'png').'.png';
    imagepng($image, $path);

    return $path;
}
