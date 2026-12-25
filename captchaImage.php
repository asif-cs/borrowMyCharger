<?php
session_start();
header("Content-type: image/png");

$code = rand(1000,9999);
$_SESSION["captcha"] = $code;

$image = imagecreate(100, 30);
$bg_color = imagecolorallocate($image, 255, 255, 255);
$text_color = imagecolorallocate($image, 0, 0, 0);

// Add random noise to the background
for ($i = 0; $i < 150; $i++) {
    $x = rand(0, imagesx($image));
    $y = rand(0, imagesy($image));
    imagesetpixel($image, $x, $y, $text_color);
}

// Add random lines to the background
for ($i = 0; $i < 2; $i++) {
    $x1 = rand(0, imagesx($image));
    $y1 = rand(0, imagesy($image));
    $x2 = rand(0, imagesx($image));
    $y2 = rand(0, imagesy($image));
    imageline($image, $x1, $y1, $x2, $y2, $text_color);
}

imagestring($image, 5, 20, 10, $code, $text_color);

imagepng($image);
imagedestroy($image);