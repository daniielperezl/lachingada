<?php
require_once __DIR__ . '/config.php';
require_once SITE_PATH . '/includes/db.php';
require_once SITE_PATH . '/includes/functions.php';

header('Content-Type: text/plain; charset=utf-8');

$siteUrl = rtrim(SITE_URL, '/');
$robots  = getSetting('robots_txt', '');

if (!empty($robots)) {
    echo $robots;
} else {
    echo "User-agent: *\n";
    echo "Allow: /\n";
    echo "Disallow: /admin/\n";
    echo "Disallow: /install.php\n";
    echo "Disallow: /config.php\n";
    echo "\n";
    echo "Sitemap: {$siteUrl}/sitemap.xml\n";
}
