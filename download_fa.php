<?php
$cssDir = 'assets/fontawesome/css/';
$fontDir = 'assets/fontawesome/webfonts/';

if (!file_exists($cssDir)) mkdir($cssDir, 0777, true);
if (!file_exists($fontDir)) mkdir($fontDir, 0777, true);

$url = 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css';
$css = file_get_contents($url);

if ($css) {
    $css = preg_replace('/url\(["\']?https:\/\/cdnjs\.cloudflare\.com\/ajax\/libs\/font-awesome\/6\.4\.0\/webfonts\/([^"\'\)]+)["\']?\)/', 'url("../webfonts/$1")', $css);
    file_put_contents($cssDir . 'all.min.css', $css);
    echo "CSS saved successfully\n";
} else {
    echo "Failed to download CSS\n";
}

$fonts = [
    'fa-brands-400.woff2',
    'fa-regular-400.woff2',
    'fa-solid-900.woff2',
    'fa-v4compatibility.woff2',
];

foreach ($fonts as $font) {
    $fontUrl = "https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/webfonts/$font";
    $fontContent = file_get_contents($fontUrl);
    if ($fontContent) {
        file_put_contents($fontDir . $font, $fontContent);
        echo "Downloaded: $font\n";
    } else {
        echo "Failed to download: $font\n";
    }
}

echo "Done!";