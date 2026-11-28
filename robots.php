<?php
header('Content-Type: text/plain; charset=UTF-8');

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'transyshub.com';
$base_url = rtrim($protocol . $host, '/');

echo "User-agent: *\n";
echo "Allow: /\n";
echo "Allow: /index.php\n";
echo "Allow: /services.php\n";
echo "Allow: /clients.php\n";
echo "Allow: /request.php\n";
echo "Allow: /assets/\n";
echo "Disallow: /admin.php\n";
echo "Disallow: /admin_\n";
echo "Disallow: /programmer_\n";
echo "Disallow: /dashboard.php\n";
echo "Disallow: /login.php\n";
echo "Disallow: /register.php\n";
echo "Disallow: /logout.php\n";
echo "Disallow: /offers.php\n";
echo "Disallow: /submit_request.php\n";
echo "Disallow: /auth/\n";
echo "Disallow: /uploads/\n\n";
echo "Sitemap: {$base_url}/sitemap.xml\n";
