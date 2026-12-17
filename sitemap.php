<?php

declare(strict_types=1);

// sitemap.xml: every page of the site in English and in Nepali, each naming the other.
require __DIR__.'/content.php';
require __DIR__.'/seo.php';

$site = require __DIR__.'/settings.php';
$base = fincore_base(fincore_content(rtrim((string) $site['app_url'], '/')));
$changed = is_file(__DIR__.'/cache/content.json') ? (int) filemtime(__DIR__.'/cache/content.json') : (int) filemtime(__FILE__);
$e = static function (string $value): string {
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
};

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>'."\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";
foreach (fincore_pages() as $path) {
    foreach (['en', 'ne'] as $lang) {
        echo "  <url>\n    <loc>".$e(fincore_page($base, $lang, $path))."</loc>\n    <lastmod>".gmdate('Y-m-d', $changed)."</lastmod>\n";
        foreach (['en', 'ne'] as $other) {
            echo '    <xhtml:link rel="alternate" hreflang="'.$other.'" href="'.$e(fincore_page($base, $other, $path)).'"/>'."\n";
        }
        echo '    <xhtml:link rel="alternate" hreflang="x-default" href="'.$e(fincore_page($base, 'en', $path)).'"/>'."\n  </url>\n";
    }
}
echo "</urlset>\n";
