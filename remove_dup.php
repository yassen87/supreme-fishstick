<?php
$content = file_get_contents('styles.css');

$oldStart = strpos($content, 'WELCOME OFFER BANNER');
$containerPos = strpos($content, '/* Container */');

echo "WELCOME OFFER BANNER at: $oldStart\n";
echo "Container at: $containerPos\n";

if ($oldStart !== false && $containerPos !== false && $oldStart > $containerPos) {
    // Remove from old welcome banner to end of file
    $content = substr($content, 0, $oldStart);
    file_put_contents('styles.css', $content);
    echo "Removed duplicate section from position $oldStart to end\n";
} else {
    echo "Positions don't match expected pattern\n";
}