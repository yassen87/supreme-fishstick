<?php
header('Content-Type: application/xml; charset=UTF-8');

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'transyshub.com';
$base_url = rtrim($protocol . $host, '/');

$pages = [
    ['path' => '/',             'file' => 'index.php',    'priority' => '1.0', 'changefreq' => 'weekly'],
    ['path' => '/services.php', 'file' => 'services.php', 'priority' => '0.9', 'changefreq' => 'weekly'],
    ['path' => '/clients.php',  'file' => 'clients.php',  'priority' => '0.85', 'changefreq' => 'monthly'],
    ['path' => '/request.php',  'file' => 'request.php',  'priority' => '0.9', 'changefreq' => 'monthly'],
];

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($pages as $p):
    $fpath = __DIR__ . '/' . $p['file'];
    $lastmod = file_exists($fpath) ? date('Y-m-d', filemtime($fpath)) : date('Y-m-d');
?>
    <url>
        <loc><?php echo htmlspecialchars($base_url . $p['path'], ENT_XML1, 'UTF-8'); ?></loc>
        <lastmod><?php echo $lastmod; ?></lastmod>
        <changefreq><?php echo $p['changefreq']; ?></changefreq>
        <priority><?php echo $p['priority']; ?></priority>
    </url>
<?php endforeach; ?>
</urlset>
