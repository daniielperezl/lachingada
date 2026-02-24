<?php
/**
 * La Chingada - Sitemap XML Auto-generado
 */
require_once __DIR__ . '/config.php';
require_once SITE_PATH . '/includes/db.php';
require_once SITE_PATH . '/includes/functions.php';

header('Content-Type: application/xml; charset=utf-8');

$siteUrl  = rtrim(SITE_URL, '/');
$today    = date('Y-m-d');

$urls = [
    ['loc' => $siteUrl . '/',          'priority' => '1.0', 'changefreq' => 'weekly'],
    ['loc' => $siteUrl . '/menu',      'priority' => '0.9', 'changefreq' => 'weekly'],
    ['loc' => $siteUrl . '/reservas',  'priority' => '0.8', 'changefreq' => 'monthly'],
    ['loc' => $siteUrl . '/contacto',  'priority' => '0.7', 'changefreq' => 'monthly'],
];

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as $url): ?>
    <url>
        <loc><?= htmlspecialchars($url['loc']) ?></loc>
        <lastmod><?= $today ?></lastmod>
        <changefreq><?= $url['changefreq'] ?></changefreq>
        <priority><?= $url['priority'] ?></priority>
    </url>
<?php endforeach; ?>
</urlset>
