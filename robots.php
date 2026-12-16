<?php

declare(strict_types=1);

// robots.txt: everything may be read but the kept copy of the wording; the sitemap says where the pages are.
require __DIR__.'/content.php';
require __DIR__.'/seo.php';

$site = require __DIR__.'/settings.php';
$base = fincore_base(fincore_content(rtrim((string) $site['app_url'], '/')));

header('Content-Type: text/plain; charset=utf-8');
echo "User-agent: *\nAllow: /\nDisallow: /cache/\n\nSitemap: {$base}/sitemap.xml\n";
