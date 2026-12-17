<?php

declare(strict_types=1);

require __DIR__.'/content.php';
require __DIR__.'/seo.php';

$site = require __DIR__.'/settings.php';
$app = rtrim((string) $site['app_url'], '/');
$c = fincore_content($app);

// English or Nepali: asked for with ?lang=, then remembered on the device for a year.
$lang = (string) ($_GET['lang'] ?? ($_COOKIE['fincore_lang'] ?? 'en'));
$lang = $lang === 'ne' ? 'ne' : 'en';
if (isset($_GET['lang'])) {
    setcookie('fincore_lang', $lang, ['expires' => time() + 31536000, 'path' => '/', 'secure' => ! empty($_SERVER['HTTPS']), 'httponly' => false, 'samesite' => 'Lax']);
}
if ($lang === 'ne' && is_array($c['ne'] ?? null)) {
    $c = fincore_prefer($c, $c['ne']);
}
$words = $lang === 'ne' ? (array) require __DIR__.'/lang.php' : [];
$t = static function (string $text, ...$values) use ($words): string {
    $said = $words[$text] ?? $text;

    return htmlspecialchars($values === [] ? $said : vsprintf($said, $values), ENT_QUOTES, 'UTF-8');
};
$raw = static function (string $text) use ($words): string {
    return $words[$text] ?? $text;
};

$e = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$icon = static function (string $name): string {
    return '<svg class="i" aria-hidden="true"><use href="#i-'.$name.'"/></svg>';
};
$asset = static function (string $path): string {
    $file = __DIR__.'/assets/'.$path;

    return 'assets/'.$path.(is_file($file) ? '?v='.filemtime($file) : '');
};
$list = static function ($value): array {
    return is_array($value) ? array_values($value) : [];
};
$shown = static function (array $section): bool {
    return ! array_key_exists('show', $section) || (bool) $section['show'];
};

$hero = $c['hero'] ?? [];
$engines = $c['engines'] ?? [];
$features = $c['features'] ?? [];
$why = $c['why'] ?? [];
$packages = $c['packages'] ?? [];
$contact = $c['contact'] ?? [];
$images = $c['images'] ?? [];
$signIn = (string) ($c['links']['sign_in'] ?? $app.'/login');
$chat = (string) ($c['links']['chat'] ?? $app.'/api/website/chat');

// Each place keeps its icon and colour, whatever its wording says.
$engineMarks = [['calculator', 'is-violet'], ['package', 'is-cyan'], ['factory', 'is-stone'], ['wallet', 'is-pink'], ['chart-pie', 'is-amber'], ['shopping-cart', 'is-teal']];
$featureMarks = [['chart-column', 'is-indigo', 'reports', false], ['wallet', 'is-pink', 'statement', true], ['send', 'is-teal', 'letter', false]];
$reasonIcons = ['calendar', 'sparkles', 'smartphone', 'shield-check', 'badge-check', 'database', 'file-spreadsheet', 'cloud'];
$pointIcons = ['calendar', 'receipt-text', 'languages', 'smartphone'];

$picture = static function (string $key, string $standard) use ($images, $asset): string {
    return ! empty($images[$key]) ? (string) $images[$key] : $asset('shots/'.$standard.'.webp');
};

// The screens at the top, in turn: a picture the platform owner chose, else the standard screen of its place.
$standardSlides = ['payroll', 'stock', 'budget', 'transactions', 'reports', 'assets'];
$slideList = $list($hero['slides'] ?? []);
if ($slideList === []) {
    $slideList = [['caption' => $hero['caption'] ?? 'Monthly Payroll', 'title' => 'Posted', 'note' => 'Payroll for Bhadra 2083']];
}
$slides = [];
foreach ($slideList as $i => $slide) {
    $key = 'slide'.($i + 1);
    $chosen = ! empty($images[$key]) ? (string) $images[$key] : ($i === 0 && ! empty($images['hero']) ? (string) $images['hero'] : '');
    $standard = $standardSlides[$i] ?? null;
    if (! is_array($slide) || trim((string) ($slide['caption'] ?? '')) === '' || ($chosen === '' && ($standard === null || ! is_file(__DIR__.'/assets/shots/'.$standard.'.webp')))) {
        continue;
    }
    $slides[] = [
        'caption' => (string) $slide['caption'],
        'title' => (string) ($slide['title'] ?? ''),
        'note' => (string) ($slide['note'] ?? ''),
        'src' => $chosen !== '' ? $chosen : $asset('shots/'.$standard.'.webp'),
    ];
}

// The chat's greeting: hello, a question, and the engines with what each does.
$chatSettings = $c['chat'] ?? [];
$chatGreeting = trim((string) ($chatSettings['greeting'] ?? '')) !== '' ? (string) $chatSettings['greeting'] : 'Namaste! Welcome to FinCore Accounting.';
$chatQuestion = trim((string) ($chatSettings['question'] ?? $raw('Can we help you with anything?')));
$chatReplies = array_values(array_filter(array_map('strval', $list($chatSettings['replies'] ?? ['I would like a demo', 'What does it cost?', 'I have another question'])), static function (string $reply): bool {
    return trim($reply) !== '';
}));
$chatEngines = [];
foreach ($list($engines['items'] ?? []) as $i => $engine) {
    if (is_array($engine) && trim((string) ($engine['name'] ?? '')) !== '') {
        $chatEngines[] = [$engineMarks[$i][0] ?? 'check', $engineMarks[$i][1] ?? '', (string) $engine['name'], (string) ($engine['text'] ?? '')];
    }
}

// The gallery: a picture the platform owner chose, else the standard screen of its place. A screen
// without a name, or without a picture, is left out.
$gallery = $c['gallery'] ?? [];
$standardGallery = ['gallery/tds', 'shots/assets', 'gallery/vat-register', 'gallery/confirmation', 'gallery/scanner', 'gallery/stock-entry', 'gallery/labels', 'gallery/stock-check',
    'gallery/etds', 'gallery/tds-receivable', 'gallery/balance-sheet', 'gallery/profit-loss', 'gallery/cash-flow', 'gallery/equity', 'gallery/trial-balance', 'shots/payroll'];
$galleryItems = [];
foreach ($list($gallery['items'] ?? []) as $i => $item) {
    $key = 'gallery'.($i + 1);
    $standard = $standardGallery[$i] ?? null;
    $src = ! empty($images[$key]) ? (string) $images[$key] : ($standard !== null && is_file(__DIR__.'/assets/'.$standard.'.webp') ? $asset($standard.'.webp') : '');
    if (! is_array($item) || trim((string) ($item['caption'] ?? '')) === '' || $src === '') {
        continue;
    }
    $galleryItems[] = ['caption' => (string) $item['caption'], 'text' => (string) ($item['text'] ?? ''), 'group' => trim((string) ($item['group'] ?? '')), 'src' => $src];
}
$galleryGroups = array_values(array_unique(array_filter(array_column($galleryItems, 'group'))));

// The three-day demo, the customers and their words, and the questions answered.
$demo = $c['demo'] ?? [];
$demoUrl = (string) ($c['links']['demo'] ?? $app.'/api/website/demo');
$grievanceUrl = (string) ($c['links']['grievance'] ?? $app.'/api/website/grievances');
$grievanceFollow = (string) ($c['links']['grievance_follow'] ?? $app.'/grievance/follow');
// After the free demo: more days for a payment, as the platform owner set them.
$extendPrice = (float) ($demo['extension_price'] ?? 1000);
$extendLabel = 'Rs '.number_format($extendPrice, $extendPrice == floor($extendPrice) ? 0 : 2);
$extendDays = max(1, (int) ($demo['extension_days'] ?? 7));
$payNote = trim((string) ($demo['payment_note'] ?? ''));
$customers = $c['customers'] ?? [];
$customerNames = [];
foreach ($list($customers['names'] ?? []) as $i => $name) {
    $logo = (string) ($images['customer'.($i + 1)] ?? '');
    if (trim((string) $name) !== '' || $logo !== '') {
        $customerNames[] = ['name' => (string) $name, 'logo' => $logo];
    }
}
$reviews = array_values(array_filter($list($customers['reviews'] ?? []), static function ($review): bool {
    return is_array($review) && trim((string) ($review['quote'] ?? '')) !== '' && trim((string) ($review['name'] ?? '')) !== '';
}));
$faq = $c['faq'] ?? [];
$questions = array_values(array_filter($list($faq['items'] ?? []), static function ($item): bool {
    return is_array($item) && trim((string) ($item['question'] ?? '')) !== '' && trim((string) ($item['answer'] ?? '')) !== '';
}));

// The phone as the barcode scanner.
$scanner = $c['scanner'] ?? [];
$scannerIcons = ['barcode', 'scan-barcode', 'package-search', 'monitor-smartphone'];
$scannerPoints = array_filter($list($scanner['items'] ?? []), static function ($item): bool {
    return is_array($item) && trim((string) ($item['title'] ?? '')) !== '';
});
$phonePicture = static function (string $key, string $standard) use ($images, $asset): string {
    return ! empty($images[$key]) ? (string) $images[$key] : $asset('gallery/'.$standard.'.webp');
};

// What search engines and shared links read.
$seo = $c['seo'] ?? [];
$base = fincore_base($c);
$pageTitle = trim((string) ($seo['title'] ?? '')) !== '' ? (string) $seo['title'] : 'FinCore Accounting | '.(($hero['eyebrow'] ?? '') !== '' ? $hero['eyebrow'] : $raw('Cloud accounting'));
$pageDescription = trim((string) ($seo['description'] ?? '')) !== '' ? (string) $seo['description'] : (string) ($hero['lead'] ?? '');
$shareImage = ! empty($images['share']) ? (string) $images['share'] : $base.'/assets/share-'.$lang.'.jpg';
$verification = trim((string) ($seo['google_verification'] ?? ''));
$analytics = preg_match('/\AG-[A-Z0-9]{4,16}\z/', strtoupper(trim((string) ($seo['analytics_id'] ?? '')))) ? strtoupper(trim((string) $seo['analytics_id'])) : '';
header('Content-Language: '.$lang);
// The page at / is read in the language the visitor chose before; a shared cache keeps the two apart.
header('Vary: Cookie');

$title = $e($hero['title'] ?? '');
$highlight = trim((string) ($hero['highlight'] ?? ''));
if ($highlight !== '' && ($at = mb_strpos($title, $e($highlight))) !== false) {
    $title = mb_substr($title, 0, $at).'<em>'.$e($highlight).'</em>'.mb_substr($title, $at + mb_strlen($e($highlight)));
}

$packageItems = $list($packages['items'] ?? []);
$contacts = array_filter([
    ['phone', $raw('Phone'), $contact['phone'] ?? '', 'tel:'.preg_replace('/[^0-9+]/', '', (string) ($contact['phone'] ?? ''))],
    ['mail', $raw('Email'), $contact['email'] ?? '', 'mailto:'.($contact['email'] ?? '')],
    ['map-pin', $raw('Office'), $contact['address'] ?? '', null],
], static function (array $line): bool {
    return trim((string) $line[2]) !== '';
});

$menu = array_filter([
    'engines' => $shown($engines) ? $raw('Engines') : null,
    'scanner' => $shown($scanner) && $scanner !== [] ? $raw('Barcode') : null,
    'features' => $shown($features) ? $raw('Features') : null,
    'gallery' => $shown($gallery) && $galleryItems !== [] ? $raw('Screens') : null,
    'why' => $shown($why) ? $raw('Why FinCore') : null,
    'packages' => $shown($packages) && $packageItems !== [] ? $raw('Packages') : null,
    'faq' => $shown($faq) && $questions !== [] ? $raw('Questions') : null,
    'contact' => $raw('Contact'),
]);
$demoShown = $shown($demo) && $demo !== [];
$customersShown = $shown($customers) && ($customerNames !== [] || $reviews !== []);
$facts = array_filter($list($c['facts'] ?? []), static function ($fact): bool {
    return is_array($fact) && trim((string) ($fact['number'] ?? '')) !== '';
});

// The site's pages: each part of FinCore at its own address, the homepage an overview of them all. Each
// page names its title, the sections it shows and the one whose heading is the page's own.
$pages = array_filter([
    'engines' => $shown($engines) || $shown($why) ? [$raw('Engines'), ['engines', 'why'], $shown($engines) ? 'engines' : 'why', (string) ($engines['lead'] ?? '')] : null,
    'barcode' => isset($menu['scanner']) ? [$raw('Barcode'), ['scanner'], 'scanner', (string) ($scanner['lead'] ?? '')] : null,
    'features' => $shown($features) ? [$raw('Features'), ['features'], 'features', ''] : null,
    'screens' => isset($menu['gallery']) ? [$raw('Screens'), ['gallery'], 'gallery', (string) ($gallery['lead'] ?? '')] : null,
    'packages' => isset($menu['packages']) || isset($menu['faq']) ? [$raw('Packages'), ['packages', 'faq'], isset($menu['packages']) ? 'packages' : 'faq', (string) ($packages['lead'] ?? '')] : null,
    'contact' => [$raw('Contact'), ['contact'], 'contact', (string) ($contact['lead'] ?? '')],
    'try-free' => $demoShown ? [$raw('Try it free'), ['demo'], 'demo', (string) ($demo['lead'] ?? '')] : null,
    'grievance' => [$raw('Grievance'), ['grievance'], 'grievance', $raw('For companies using FinCore: tell our team about a problem or a complaint, with your company code. You are given a token number to follow it, and we answer you by email.')],
]);
$path = trim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH), '/');
$folder = trim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
if ($folder !== '' && strpos($path.'/', $folder.'/') === 0) {
    $path = trim(substr($path, strlen($folder)), '/');
}
$page = in_array($path, ['', 'index.php'], true) ? 'home' : $path;
$found = $page === 'home' || isset($pages[$page]);
if (! $found) {
    http_response_code(404);
}
$sectionsOn = $page === 'home' ? ['hero', 'facts', 'explore', 'customers', 'demo'] : ($found ? $pages[$page][1] : ['missing']);
$pagePath = $page === 'home' ? '' : $page;
$on = static function (string $section) use ($sectionsOn): bool {
    return in_array($section, $sectionsOn, true);
};
$mainSection = $page === 'home' ? 'hero' : ($found ? $pages[$page][2] : 'missing');
// The heading of the page's own section is its h1; the rest are h2.
$h = static function (string $section) use ($mainSection): string {
    return $section === $mainSection ? 'h1' : 'h2';
};
// A page's address, in the language being read so search engines find the Nepali pages too.
$link = static function (string $to) use ($base, $lang): string {
    return $base.'/'.($to === 'home' ? '' : $to).($lang === 'ne' ? '?lang=ne' : '');
};
if ($page !== 'home') {
    $pageTitle = ($found ? $pages[$page][0] : $raw('Page not found')).' | FinCore Accounting';
    if ($found && trim($pages[$page][3]) !== '') {
        $pageDescription = $pages[$page][3];
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $e($pageTitle) ?></title>
  <meta name="description" content="<?= $e($pageDescription) ?>">
  <meta name="robots" content="index, follow, max-image-preview:large">
  <link rel="canonical" href="<?= $e(fincore_page($base, $lang, $pagePath)) ?>">
  <link rel="alternate" hreflang="en" href="<?= $e(fincore_page($base, 'en', $pagePath)) ?>">
  <link rel="alternate" hreflang="ne" href="<?= $e(fincore_page($base, 'ne', $pagePath)) ?>">
  <link rel="alternate" hreflang="x-default" href="<?= $e(fincore_page($base, 'en', $pagePath)) ?>">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="FinCore Accounting">
  <meta property="og:title" content="<?= $e($pageTitle) ?>">
  <meta property="og:description" content="<?= $e($pageDescription) ?>">
  <meta property="og:url" content="<?= $e(fincore_page($base, $lang, $pagePath)) ?>">
  <meta property="og:image" content="<?= $e($shareImage) ?>">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta property="og:image:alt" content="<?= $e($hero['title'] ?? 'FinCore Accounting') ?>">
  <meta property="og:locale" content="<?= $lang === 'ne' ? 'ne_NP' : 'en_US' ?>">
  <meta property="og:locale:alternate" content="<?= $lang === 'ne' ? 'en_US' : 'ne_NP' ?>">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= $e($pageTitle) ?>">
  <meta name="twitter:description" content="<?= $e($pageDescription) ?>">
  <meta name="twitter:image" content="<?= $e($shareImage) ?>">
  <?php if ($verification !== ''): ?><meta name="google-site-verification" content="<?= $e($verification) ?>"><?php endif; ?>
  <script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org', '@graph' => fincore_structured($base, $lang, $c, $pageTitle, $pageDescription, $shareImage, $on('faq') ? $questions : [])], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
  <?php if ($analytics !== ''): ?>
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?= $e($analytics) ?>"></script>
    <script>window.dataLayer = window.dataLayer || []; function gtag(){dataLayer.push(arguments);} gtag("js", new Date()); gtag("config", <?= json_encode($analytics) ?>);</script>
  <?php endif; ?>
  <meta name="theme-color" content="#f97316">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= $e($asset('favicon-32.png')) ?>">
  <link rel="apple-touch-icon" href="<?= $e($asset('apple-touch-icon.png')) ?>">
  <link rel="preload" href="<?= $e($asset('inter-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= $e($asset('site.css')) ?>">
  <script>document.documentElement.classList.add("js");<?php if ($lang === 'ne'): ?>window.FINCORE_TEXT = <?= json_encode(array_intersect_key($words, array_flip(['We could not reach FinCore just now. Please check your connection and try again, or call us.', 'We could not reach FinCore just now. Please check your connection and try again, or ask us in the chat.', 'The message could not be sent. Please try again, or call us.', 'The request could not be sent just now. Please try again in a minute, or ask us in the chat.', '%1$d of %2$d', 'Picture, opens %d more times', 'Picture deleted', 'automatic answer'])), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;<?php endif; ?></script>
  <script src="<?= $e($asset('site.js')) ?>" defer></script>
  <script src="<?= $e($asset('chat.js')) ?>" defer></script>
  <script src="<?= $e($asset('demo.js')) ?>" defer></script>
  <script src="<?= $e($asset('grievance.js')) ?>" defer></script>
</head>
<body>
<?php readfile(__DIR__.'/assets/icons.svg'); ?>
<a class="skip" href="#main"><?= $t('Skip to content') ?></a>

<header class="top" data-top>
  <div class="wrap top-row">
    <a class="brand" href="<?= $e($link('home')) ?>" aria-label="FinCore Accounting home">
      <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
      <span class="brand-name">FinCore<small>ACCOUNTING</small></span>
    </a>
    <nav class="menu" id="menu" aria-label="<?= $t('Main') ?>">
      <?php foreach ($pages as $slug => [$label]): ?><?php if (! in_array($slug, ['try-free', 'grievance'], true)): ?><a href="<?= $e($link($slug)) ?>"<?= $slug === $page ? ' class="is-current" aria-current="page"' : '' ?>><?= $e($label) ?></a><?php endif; ?><?php endforeach; ?>
      <span class="menu-extra">
        <a class="btn btn-line" href="<?= $e($signIn) ?>"><?= $icon('log-in') ?><?= $t('Sign in') ?></a>
        <?php if ($demoShown): ?><a class="btn btn-accent" href="<?= $e($link('try-free')) ?>"><?= $t('Try it free for 3 days') ?></a><?php endif; ?>
      </span>
    </nav>
    <div class="top-actions">
      <a class="lang-switch" href="?lang=<?= $lang === 'ne' ? 'en' : 'ne' ?>" hreflang="<?= $lang === 'ne' ? 'en' : 'ne' ?>" lang="<?= $lang === 'ne' ? 'en' : 'ne' ?>"><?= $icon('languages') ?><?= $lang === 'ne' ? 'English' : 'नेपाली' ?></a>
      <a class="btn btn-line" href="<?= $e($signIn) ?>"><?= $icon('log-in') ?><?= $t('Sign in') ?></a>
      <a class="btn btn-dark" href="<?= $e($link($demoShown ? 'try-free' : 'contact')) ?>"><?= $demoShown ? $t('Try it free') : $t('Request a demo') ?></a>
      <button class="menu-toggle" type="button" aria-controls="menu" aria-expanded="false" aria-label="<?= $t('Open the menu') ?>" data-menu-toggle><?= $icon('menu') ?></button>
    </div>
  </div>
</header>

<main id="main">
  <?php if ($on('hero')): ?>
  <section class="hero" id="top">
    <div class="wrap hero-grid">
      <div class="hero-copy reveal">
        <?php if (($hero['eyebrow'] ?? '') !== ''): ?><p class="eyebrow"><span></span><?= $e($hero['eyebrow']) ?></p><?php endif; ?>
        <h1><?= $title ?></h1>
        <p class="lead"><?= $e($hero['lead'] ?? '') ?></p>
        <div class="hero-actions">
          <?php if ($demoShown): ?>
            <a class="btn btn-accent btn-lg" href="<?= $e($link('try-free')) ?>"><?= $t('Try it free for 3 days') ?><?= $icon('arrow-right') ?></a>
          <?php else: ?>
            <a class="btn btn-accent btn-lg" href="<?= $e($link('contact')) ?>"><?= $t('Request a demo') ?><?= $icon('arrow-right') ?></a>
          <?php endif; ?>
          <a class="btn btn-line btn-lg" href="<?= $e($signIn) ?>"><?= $icon('log-in') ?><?= $t('Sign in') ?></a>
        </div>
        <?php if ($list($hero['points'] ?? []) !== []): ?>
          <ul class="hero-points">
            <?php foreach ($list($hero['points']) as $i => $point): ?><li><?= $icon($pointIcons[$i] ?? 'check') ?><?= $e($point) ?></li><?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
      <div class="hero-visual reveal" data-slides>
        <figure class="hero-shot">
          <div class="frame">
            <div class="frame-bar" aria-hidden="true"><i></i><i></i><i></i><span>fincore · <span data-slide-caption><?= $e($slides[0]['caption'] ?? '') ?></span></span></div>
            <div class="slides">
              <?php foreach ($slides as $i => $slide): ?>
                <img class="slide<?= $i === 0 ? ' is-active' : '' ?>" src="<?= $e($slide['src']) ?>" width="2160" height="1350" alt="<?= $t('The %s screen of FinCore', $slide['caption']) ?>" data-caption="<?= $e($slide['caption']) ?>" data-title="<?= $e($slide['title']) ?>" data-note="<?= $e($slide['note']) ?>"<?= $i === 0 ? ' fetchpriority="high"' : ' loading="lazy"' ?>>
              <?php endforeach; ?>
            </div>
          </div>
          <figcaption class="float-card float-one"<?= ($slides[0]['title'] ?? '') === '' && ($slides[0]['note'] ?? '') === '' ? ' hidden' : '' ?>><?= $icon('circle-check') ?><span><strong data-slide-title><?= $e($slides[0]['title'] ?? '') ?></strong><span data-slide-note><?= $e($slides[0]['note'] ?? '') ?></span></span></figcaption>
          <figcaption class="float-card float-two"><?= $icon('shield-check') ?><span><strong><?= $t('Maker → Checker → Approver') ?></strong><?= $t('on every voucher') ?></span></figcaption>
        </figure>
        <?php if (count($slides) > 1): ?>
          <div class="slide-tabs" role="tablist" aria-label="<?= $t('Screens of FinCore') ?>">
            <?php foreach ($slides as $i => $slide): ?>
              <button type="button" role="tab" data-slide-tab aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" tabindex="<?= $i === 0 ? '0' : '-1' ?>"><?= $e($slide['caption']) ?></button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($on('facts') && $facts !== []): ?>
    <section class="facts" aria-label="<?= $t('At a glance') ?>">
      <div class="wrap facts-row">
        <?php foreach ($facts as $fact): ?><div><strong><?= $e($fact['number']) ?></strong><span><?= $e($fact['text'] ?? '') ?></span></div><?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($on('explore')): ?>
    <section class="section explore" id="explore">
      <div class="wrap">
        <div class="section-head reveal">
          <p class="eyebrow"><span></span><?= $t('Explore FinCore') ?></p>
          <h2><?= $t('Everything FinCore does, a page for each.') ?></h2>
        </div>
        <div class="explore-grid">
          <?php foreach (['engines' => ['calculator', 'is-violet', $engines['title'] ?? ''], 'barcode' => ['scan-barcode', 'is-cyan', $scanner['title'] ?? ''], 'features' => ['chart-column', 'is-indigo', $features['title'] ?? ''], 'screens' => ['images', 'is-teal', $gallery['title'] ?? ''], 'packages' => ['package', 'is-amber', $packages['title'] ?? ''], 'contact' => ['message-circle-more', 'is-pink', $contact['title'] ?? '']] as $slug => [$exploreIcon, $tone, $words]): ?>
            <?php if (isset($pages[$slug])): ?>
              <a class="explore-card <?= $e($tone) ?> reveal" href="<?= $e($link($slug)) ?>">
                <span class="tile"><?= $icon($exploreIcon) ?></span>
                <strong><?= $e($pages[$slug][0]) ?></strong>
                <span><?= $e($words) ?></span>
                <span class="explore-go"><?= $t('See more') ?><?= $icon('arrow-right') ?></span>
              </a>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($on('customers') && $customersShown): ?>
    <section class="section section-tint customers" id="customers">
      <div class="wrap">
        <div class="section-head reveal">
          <p class="eyebrow"><span></span><?= $t('Customers') ?></p>
          <<?= $h('customers') ?>><?= $e($customers['title'] ?? '') ?></<?= $h('customers') ?>>
          <?php if (($customers['lead'] ?? '') !== ''): ?><p><?= $e($customers['lead']) ?></p><?php endif; ?>
        </div>
        <?php if ($customerNames !== []): ?>
          <ul class="logo-row reveal" aria-label="<?= $t('Customers') ?>">
            <?php foreach ($customerNames as $customer): ?>
              <li><?php if ($customer['logo'] !== ''): ?><img src="<?= $e($customer['logo']) ?>" alt="<?= $e($customer['name']) ?>" loading="lazy"><?php else: ?><span><?= $e($customer['name']) ?></span><?php endif; ?></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <?php if ($reviews !== []): ?>
          <div class="review-grid">
            <?php foreach ($reviews as $review): ?>
              <figure class="review reveal">
                <span class="review-mark" aria-hidden="true">&ldquo;</span>
                <blockquote><?= $e($review['quote']) ?></blockquote>
                <figcaption>
                  <span class="review-initial" aria-hidden="true"><?= $e(mb_strtoupper(mb_substr((string) $review['name'], 0, 1))) ?></span>
                  <span><strong><?= $e($review['name']) ?></strong><?= $e(implode(', ', array_filter([(string) ($review['role'] ?? ''), (string) ($review['organisation'] ?? '')]))) ?></span>
                </figcaption>
              </figure>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($on('engines') && $shown($engines)): ?>
    <section class="section" id="engines">
      <div class="wrap">
        <div class="section-head reveal">
          <p class="eyebrow"><span></span><?= $t('Engines') ?></p>
          <<?= $h('engines') ?>><?= $e($engines['title'] ?? '') ?></<?= $h('engines') ?>>
          <?php if (($engines['lead'] ?? '') !== ''): ?><p><?= $e($engines['lead']) ?></p><?php endif; ?>
        </div>
        <div class="engine-grid">
          <?php foreach ($list($engines['items'] ?? []) as $i => $engine): ?>
            <?php [$engineIcon, $tone] = $engineMarks[$i] ?? ['check', '']; ?>
            <article class="engine <?= $e($tone) ?> reveal">
              <span class="tile"><?= $icon($engineIcon) ?></span>
              <h3><?= $e($engine['name'] ?? '') ?></h3>
              <p><?= $e($engine['text'] ?? '') ?></p>
              <ul>
                <?php foreach ($list($engine['points'] ?? []) as $point): ?><li><?= $icon('check') ?><?= $e($point) ?></li><?php endforeach; ?>
              </ul>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($on('scanner') && isset($menu['scanner'])): ?>
    <section class="section scanner" id="scanner">
      <div class="wrap scanner-grid">
        <div class="scanner-copy reveal">
          <?php if (($scanner['eyebrow'] ?? '') !== ''): ?><p class="eyebrow"><span></span><?= $e($scanner['eyebrow']) ?></p><?php endif; ?>
          <<?= $h('scanner') ?>><?= $e($scanner['title'] ?? '') ?></<?= $h('scanner') ?>>
          <?php if (($scanner['lead'] ?? '') !== ''): ?><p class="scanner-lead"><?= $e($scanner['lead']) ?></p><?php endif; ?>
          <ol class="scanner-points">
            <?php foreach ($scannerPoints as $i => $point): ?>
              <li><span class="tile is-cyan"><?= $icon($scannerIcons[$i] ?? 'check') ?></span><span><strong><?= $e($point['title']) ?></strong><?= $e($point['text'] ?? '') ?></span></li>
            <?php endforeach; ?>
          </ol>
        </div>
        <div class="phones reveal" aria-hidden="true">
          <div class="phone phone-back"><div class="phone-screen"><span class="phone-status">9:41</span><img src="<?= $e($phonePicture('phone2', 'phone-stock')) ?>" width="780" height="1688" alt="" loading="lazy"></div></div>
          <div class="phone phone-front"><div class="phone-screen"><span class="phone-status">9:41</span><img src="<?= $e($phonePicture('phone1', 'phone-scanner')) ?>" width="780" height="1688" alt="" loading="lazy"></div></div>
          <span class="phone-tag tag-one"><?= $icon('scan-barcode') ?><?= $t('Scanned with the camera') ?></span>
          <span class="phone-tag tag-two"><?= $icon('package-search') ?><?= $t('Stock shown at once') ?></span>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($on('features') && $shown($features)): ?>
    <section class="section section-tint" id="features">
      <div class="wrap">
        <div class="section-head reveal">
          <p class="eyebrow"><span></span><?= $t('Features') ?></p>
          <<?= $h('features') ?>><?= $e($features['title'] ?? '') ?></<?= $h('features') ?>>
        </div>
        <?php foreach ($list($features['items'] ?? []) as $i => $feature): ?>
          <?php [$featureIcon, $tone, $shot, $cropped] = $featureMarks[$i] ?? ['check', '', 'reports', false]; $key = 'feature'.($i + 1); ?>
          <div class="feature<?= $i % 2 === 1 ? ' is-flipped' : '' ?> reveal">
            <div class="feature-copy">
              <span class="tile <?= $e($tone) ?>"><?= $icon($featureIcon) ?></span>
              <h3><?= $e($feature['title'] ?? '') ?></h3>
              <p><?= $e($feature['text'] ?? '') ?></p>
              <ul class="ticks">
                <?php foreach ($list($feature['points'] ?? []) as $point): ?><li><?= $icon('check') ?><?= $e($point) ?></li><?php endforeach; ?>
              </ul>
            </div>
            <div class="frame<?= $cropped && empty($images[$key]) ? ' is-cropped' : '' ?>"><div class="frame-bar" aria-hidden="true"><i></i><i></i><i></i><span>fincore<?= ($feature['caption'] ?? '') !== '' ? ' · '.$e($feature['caption']) : '' ?></span></div><img src="<?= $e($picture($key, $shot)) ?>" width="2160" height="1350" alt="<?= ($feature['caption'] ?? '') !== '' ? $t('The %s screen of FinCore', $feature['caption']) : $t('A screen of FinCore') ?>" loading="lazy"></div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($on('gallery') && isset($menu['gallery'])): ?>
    <section class="section" id="gallery">
      <div class="wrap">
        <div class="section-head reveal">
          <p class="eyebrow"><span></span><?= $t('Screens') ?></p>
          <<?= $h('gallery') ?>><?= $e($gallery['title'] ?? '') ?></<?= $h('gallery') ?>>
          <?php if (($gallery['lead'] ?? '') !== ''): ?><p><?= $e($gallery['lead']) ?></p><?php endif; ?>
        </div>
        <?php if (count($galleryGroups) > 1): ?>
          <div class="gallery-tabs reveal" role="group" aria-label="<?= $t('Show screens of') ?>">
            <button type="button" data-gallery-filter="" aria-pressed="true"><?= $t('All') ?><small><?= count($galleryItems) ?></small></button>
            <?php foreach ($galleryGroups as $group): ?>
              <button type="button" data-gallery-filter="<?= $e($group) ?>" aria-pressed="false"><?= $e($group) ?><small><?= count(array_filter($galleryItems, static function (array $item) use ($group): bool { return $item['group'] === $group; })) ?></small></button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <div class="gallery-grid" data-gallery>
          <?php foreach ($galleryItems as $i => $item): ?>
            <figure class="shot reveal" data-group="<?= $e($item['group']) ?>">
              <button type="button" data-gallery-open="<?= $i ?>" aria-label="<?= $t('See %s larger', $item['caption']) ?>">
                <span class="shot-frame"><img src="<?= $e($item['src']) ?>" width="2160" height="1350" alt="<?= $t('The %s screen of FinCore', $item['caption']) ?>" loading="lazy"><span class="shot-zoom"><?= $icon('expand') ?></span></span>
              </button>
              <figcaption><?php if ($item['group'] !== ''): ?><small><?= $e($item['group']) ?></small><?php endif; ?><strong><?= $e($item['caption']) ?></strong><?php if ($item['text'] !== ''): ?><span><?= $e($item['text']) ?></span><?php endif; ?></figcaption>
            </figure>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
    <dialog class="viewer" data-viewer aria-label="<?= $t('Screens of FinCore') ?>">
      <div class="viewer-bar">
        <span class="viewer-count" data-viewer-count></span>
        <button type="button" data-viewer-close aria-label="<?= $t('Close') ?>"><?= $icon('x') ?></button>
      </div>
      <figure class="viewer-stage">
        <img data-viewer-image alt="">
        <figcaption><strong data-viewer-caption></strong><span data-viewer-text></span></figcaption>
      </figure>
      <button class="viewer-step is-prev" type="button" data-viewer-step="-1" aria-label="<?= $t('Previous screen') ?>"><?= $icon('chevron-left') ?></button>
      <button class="viewer-step is-next" type="button" data-viewer-step="1" aria-label="<?= $t('Next screen') ?>"><?= $icon('chevron-right') ?></button>
    </dialog>
  <?php endif; ?>

  <?php if ($on('demo') && $demoShown): ?>
    <section class="section demo" id="demo">
      <div class="wrap demo-grid">
        <div class="demo-copy reveal">
          <p class="eyebrow"><span></span><?= $t('Free for three days') ?></p>
          <<?= $h('demo') ?>><?= $e($demo['title'] ?? '') ?></<?= $h('demo') ?>>
          <?php if (($demo['lead'] ?? '') !== ''): ?><p class="demo-lead"><?= $e($demo['lead']) ?></p><?php endif; ?>
          <?php if ($list($demo['points'] ?? []) !== []): ?>
            <ul class="ticks">
              <?php foreach ($list($demo['points']) as $point): ?><li><?= $icon('check') ?><?= $e($point) ?></li><?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
        <div class="demo-card reveal" data-demo data-demo-url="<?= $e($demoUrl) ?>" data-demo-extend-url="<?= $e(rtrim($demoUrl, '/').'/extend') ?>">
          <form data-demo-start novalidate>
            <h3><?= $t('Ask for your demo') ?></h3>
            <p class="form-lead"><?= $t('We open it for you and email the sign-in. Your email is your username.') ?></p>
            <label class="trap" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
            <div class="form-row">
              <label><span><?= $t('Name') ?> <b>*</b></span><input name="name" required maxlength="100" autocomplete="name"></label>
              <label><span><?= $t('Organisation') ?></span><input name="organisation" maxlength="150" autocomplete="organization"></label>
            </div>
            <div class="form-row">
              <label><span><?= $t('Phone') ?> <b>*</b></span><input name="phone" type="tel" required maxlength="30" autocomplete="tel"></label>
              <label><span><?= $t('Email') ?> <b>*</b></span><input name="email" type="email" required maxlength="150" autocomplete="email"></label>
            </div>
            <p class="notice is-error" data-demo-error role="alert" hidden></p>
            <button class="btn btn-accent btn-lg btn-block" type="submit"><?= $icon('sparkles') ?><?= $t('Ask for my demo') ?></button>
            <p class="demo-small"><?= $t('The demo is open for three days from when we open it. Then it is erased with everything entered in it.') ?></p>
          </form>
          <div class="demo-wait" data-demo-wait hidden>
            <span class="demo-spinner" aria-hidden="true"></span>
            <h3><?= $t('Sending your request') ?></h3>
          </div>
          <form class="demo-extend" data-demo-extend novalidate hidden>
            <span class="tile is-amber"><?= $icon('calendar') ?></span>
            <h3><?= $t('%d more days for %s', $extendDays, $extendLabel) ?></h3>
            <p class="demo-done" data-demo-extend-why></p>
            <div class="demo-pay-note"><?= $payNote !== '' ? nl2br($e($payNote)) : $t('Ask us in the chat how to pay: we send you the details.') ?></div>
            <div class="form-row">
              <label><span><?= $t('Paid by') ?> <b>*</b></span>
                <select name="method" required>
                  <option value="esewa">eSewa</option><option value="khalti">Khalti</option><option value="bank"><?= $t('Bank transfer') ?></option><option value="other"><?= $t('Other') ?></option>
                </select>
              </label>
              <label><span><?= $t('Payment reference') ?> <b>*</b></span><input name="reference" required minlength="4" maxlength="120" autocomplete="off" placeholder="<?= $t('Transaction ID') ?>"></label>
            </div>
            <p class="notice is-error" data-demo-extend-error role="alert" hidden></p>
            <button class="btn btn-accent btn-lg btn-block" type="submit"><?= $icon('send') ?><?= $t('Send the payment reference') ?></button>
            <p class="demo-small"><?= $t('We check the payment and email you. Your demo stays open, with everything you entered in it.') ?></p>
          </form>
          <div class="demo-ready" data-demo-paid hidden>
            <span class="tile is-green"><?= $icon('circle-check') ?></span>
            <h3><?= $t('Payment sent') ?></h3>
            <p class="demo-done"><?= $t('We will check it and email you once your demo is open for more days.') ?></p>
            <button class="btn btn-line btn-block" type="button" data-chat-open><?= $icon('message-circle-more') ?><?= $t('Open the chat') ?></button>
          </div>
          <div class="demo-ready" data-demo-ready hidden>
            <span class="tile is-green"><?= $icon('circle-check') ?></span>
            <h3><?= $t('Your request is with us') ?></h3>
            <?php if ($lang === 'ne'): ?>
              <p class="demo-done">धन्यवाद, <strong data-demo-name></strong>। हामी छिट्टै तपाईंको डेमो खोल्नेछौँ र साइन इन <strong data-demo-email></strong> मा पठाउनेछौँ।</p>
            <?php else: ?>
              <p class="demo-done">Thank you, <strong data-demo-name></strong>. We will open your demo shortly and email the sign-in to <strong data-demo-email></strong>.</p>
            <?php endif; ?>
            <dl class="demo-sign-in">
              <div><dt><?= $t('Username') ?></dt><dd><?= $t('Your email') ?></dd></div>
              <div><dt><?= $t('Password') ?></dt><dd><?= $t('In the email') ?></dd></div>
            </dl>
            <p class="demo-small"><?= $t('The email has a button that signs you straight in. Meanwhile, ask us anything in the chat.') ?></p>
            <button class="btn btn-line btn-block" type="button" data-chat-open><?= $icon('message-circle-more') ?><?= $t('Open the chat') ?></button>
          </div>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($on('why') && $shown($why)): ?>
    <section class="section" id="why">
      <div class="wrap">
        <div class="section-head reveal">
          <p class="eyebrow"><span></span><?= $t('Why FinCore') ?></p>
          <<?= $h('why') ?>><?= $e($why['title'] ?? '') ?></<?= $h('why') ?>>
        </div>
        <div class="reason-grid">
          <?php foreach ($list($why['items'] ?? []) as $i => $reason): ?>
            <article class="reason reveal">
              <span class="tile is-soft"><?= $icon($reasonIcons[$i] ?? 'check') ?></span>
              <h3><?= $e($reason['title'] ?? '') ?></h3>
              <p><?= $e($reason['text'] ?? '') ?></p>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  <?php endif; ?>


  <?php if ($on('packages') && isset($menu['packages'])): ?>
    <section class="section section-tint" id="packages">
      <div class="wrap">
        <div class="section-head reveal">
          <p class="eyebrow"><span></span><?= $t('Packages') ?></p>
          <<?= $h('packages') ?>><?= $e($packages['title'] ?? '') ?></<?= $h('packages') ?>>
          <?php if (($packages['lead'] ?? '') !== ''): ?><p><?= $e($packages['lead']) ?></p><?php endif; ?>
        </div>
        <div class="package-grid">
          <?php foreach ($packageItems as $package): ?>
            <article class="package reveal">
              <h3><?= $e($package['name'] ?? '') ?></h3>
              <p><?= $e($package['description'] ?? '') ?></p>
              <div class="price"><span><?= $t('Price') ?></span><strong><?= $t('Contact us') ?></strong></div>
              <ul>
                <?php foreach ($list($package['modules'] ?? []) as $module): ?><li><?= $icon('check') ?><?= $t((string) $module) ?></li><?php endforeach; ?>
                <?php if (! empty($package['users'])): ?><li><?= $icon('check') ?><?= $t('Up to %d users', (int) $package['users']) ?></li><?php endif; ?>
              </ul>
              <a class="btn btn-dark btn-block" href="#chat" data-chat-open><?= $t('Ask for a price') ?></a>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($on('faq') && isset($menu['faq'])): ?>
    <section class="section" id="faq">
      <div class="wrap faq-grid">
        <div class="section-head reveal">
          <p class="eyebrow"><span></span><?= $t('Questions') ?></p>
          <<?= $h('faq') ?>><?= $e($faq['title'] ?? '') ?></<?= $h('faq') ?>>
          <p><?= $t('Something else on your mind?') ?> <a href="#chat" data-chat-open><?= $t('Ask us in the chat') ?></a>.</p>
        </div>
        <div class="faq-list">
          <?php foreach ($questions as $i => $item): ?>
            <details class="faq reveal"<?= $i === 0 ? ' open' : '' ?>>
              <summary><?= $e($item['question']) ?><span class="faq-sign" aria-hidden="true"></span></summary>
              <p><?= $e($item['answer']) ?></p>
            </details>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($on('contact')): ?>
  <section class="section" id="contact">
    <div class="wrap contact-grid">
      <div class="contact-copy reveal">
        <p class="eyebrow"><span></span><?= $t('Contact') ?></p>
        <<?= $h('contact') ?>><?= $e($contact['title'] ?? '') ?></<?= $h('contact') ?>>
        <?php if (($contact['lead'] ?? '') !== ''): ?><p><?= $e($contact['lead']) ?></p><?php endif; ?>
        <?php if ($contacts !== []): ?>
          <ul class="contact-list">
            <?php foreach ($contacts as [$contactIcon, $label, $value, $href]): ?>
              <li>
                <span class="tile is-soft"><?= $icon($contactIcon) ?></span>
                <span><small><?= $e($label) ?></small><?php if ($href !== null): ?><a href="<?= $e($href) ?>"><?= $e($value) ?></a><?php else: ?><?= $e($value) ?><?php endif; ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <div class="already">
          <span class="tile is-dark"><?= $icon('log-in') ?></span>
          <span><strong><?= $t('Already a customer?') ?></strong><a href="<?= $e($signIn) ?>"><?= $t('Sign in to FinCore') ?><?= $icon('arrow-right') ?></a></span>
        </div>
      </div>

      <div class="reach reveal">
        <?php if ($demoShown): ?>
          <a class="reach-way" href="<?= $e($link('try-free')) ?>">
            <span class="tile is-green"><?= $icon('sparkles') ?></span>
            <span><strong><?= $t('Try it free for 3 days') ?></strong><?= $t('Ask for your own demo company. We open it and email you the sign-in.') ?></span>
            <?= $icon('arrow-right') ?>
          </a>
        <?php endif; ?>
        <a class="reach-way" href="<?= $e($link('grievance')) ?>">
          <span class="tile is-amber"><?= $icon('life-buoy') ?></span>
          <span><strong><?= $t('Raise a grievance') ?></strong><?= $t('A problem or a complaint: you are given a number and answered by email.') ?></span>
          <?= $icon('arrow-right') ?>
        </a>
        <a class="reach-way" href="#chat" data-chat-open>
          <span class="tile"><?= $icon('message-circle-more') ?></span>
          <span><strong><?= $t('Chat with us') ?></strong><?= $t('Ask anything, or ask for a price. We answer in the chat, and by email.') ?></span>
          <?= $icon('arrow-right') ?>
        </a>
      </div>
    </div>
  </section>
  <?php endif; ?>
  <?php if ($on('grievance')): ?>
    <section class="section grievance" id="grievance">
      <div class="wrap demo-grid">
        <div class="demo-copy reveal">
          <p class="eyebrow"><span></span><?= $t('Grievance') ?></p>
          <<?= $h('grievance') ?>><?= $t('Tell us what went wrong.') ?></<?= $h('grievance') ?>>
          <p class="demo-lead"><?= $t('For companies using FinCore: tell our team about a problem or a complaint, with your company code. You are given a token number to follow it, and we answer you by email.') ?></p>
          <ul class="ticks">
            <li><?= $icon('check') ?><?= $t('A member of our team takes it up') ?></li>
            <li><?= $icon('check') ?><?= $t('Follow it with your company code and its token number') ?></li>
            <li><?= $icon('check') ?><?= $t('A picture you send opens three times, then it is deleted') ?></li>
          </ul>
          <p class="demo-small"><?= $t('Already using FinCore? Raise it inside FinCore, under Grievances in the menu.') ?></p>
          <form class="grievance-follow" method="get" action="<?= $e($grievanceFollow) ?>" id="follow">
            <h3><?= $icon('search') ?><?= $t('Follow your grievance') ?></h3>
            <p><?= $t('Write your company code and the token number you were given. Its details and our answers open.') ?></p>
            <div class="form-row">
              <label><span><?= $t('Company code') ?> <b>*</b></span><input name="company" required maxlength="64" autocapitalize="none" spellcheck="false"></label>
              <label><span><?= $t('Token number') ?> <b>*</b></span><input name="code" required maxlength="16" placeholder="K7M2P-9QXA4" autocapitalize="characters" spellcheck="false"></label>
            </div>
            <button class="btn btn-dark btn-block" type="submit"><?= $t('Open my grievance') ?><?= $icon('arrow-right') ?></button>
          </form>
        </div>
        <div class="demo-card reveal" data-grievance data-grievance-url="<?= $e($grievanceUrl) ?>">
          <form data-grievance-form novalidate>
            <h3><?= $t('Raise a grievance') ?></h3>
            <label class="trap" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
            <div class="form-row">
              <label><span><?= $t('Company code') ?> <b>*</b></span><input name="company" required maxlength="64" autocapitalize="none" spellcheck="false" placeholder="<?= $t('The code you sign in with') ?>"></label>
              <label><span><?= $t('Name') ?> <b>*</b></span><input name="name" required maxlength="100" autocomplete="name"></label>
            </div>
            <div class="form-row">
              <label><span><?= $t('Phone') ?> <b>*</b></span><input name="phone" type="tel" required maxlength="30" autocomplete="tel"></label>
              <label><span><?= $t('Email') ?> <b>*</b></span><input name="email" type="email" required maxlength="150" autocomplete="email"></label>
            </div>
            <div class="form-row">
              <label><span><?= $t('Subject') ?> <b>*</b></span><input name="subject" required maxlength="160"></label>
              <label><span><?= $t('About') ?></span>
                <select name="category">
                  <?php foreach (['accounts' => 'Accounts and vouchers', 'tax' => 'VAT and TDS', 'inventory' => 'Inventory and barcodes', 'payroll' => 'Payroll', 'signin' => 'Sign-in and users', 'billing' => 'Subscription and billing', 'demo' => 'Demo', 'other' => 'Something else'] as $value => $label): ?>
                    <option value="<?= $e($value) ?>"<?= $value === 'other' ? ' selected' : '' ?>><?= $t($label) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
            </div>
            <label><span><?= $t('Tell us what happened') ?> <b>*</b></span><textarea name="message" rows="5" required maxlength="4000"></textarea></label>
            <label><span><?= $t('Picture (optional)') ?></span><input name="image" type="file" accept="image/jpeg,image/png,image/webp"></label>
            <p class="notice is-error" data-grievance-error role="alert" hidden></p>
            <button class="btn btn-accent btn-lg btn-block" type="submit"><?= $icon('send') ?><?= $t('Send the grievance') ?></button>
          </form>
          <div class="demo-ready" data-grievance-done hidden>
            <span class="tile is-green"><?= $icon('circle-check') ?></span>
            <h3><?= $t('Your grievance is with us') ?></h3>
            <p class="demo-done"><?= $t('Its number is') ?> <strong data-grievance-number></strong>.</p>
            <p class="grievance-token"><span><?= $t('Token number') ?></span><strong data-grievance-track></strong></p>
            <p class="demo-done"><?= $t('Keep the token number: with your company code it opens your grievance under Follow your grievance. We have emailed it to you too.') ?></p>
            <a class="btn btn-accent btn-block" href="#" data-grievance-link><?= $t('Follow your grievance') ?><?= $icon('arrow-right') ?></a>
          </div>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($on('missing')): ?>
    <section class="section missing">
      <div class="wrap">
        <div class="section-head">
          <p class="eyebrow"><span></span>404</p>
          <h1><?= $t('Page not found') ?></h1>
          <p><?= $t('This page is not here. It may have moved.') ?></p>
        </div>
        <a class="btn btn-accent btn-lg" href="<?= $e($link('home')) ?>"><?= $t('Go to the homepage') ?><?= $icon('arrow-right') ?></a>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($found && ! in_array($page, ['home', 'try-free', 'grievance'], true) && $demoShown): ?>
    <section class="cta-band">
      <div class="wrap cta-row reveal">
        <div>
          <h2><?= $e($demo['title'] ?? '') ?></h2>
          <p><?= $t('Ask for your own demo company. We open it and email you the sign-in.') ?></p>
        </div>
        <div class="cta-actions">
          <a class="btn btn-accent btn-lg" href="<?= $e($link('try-free')) ?>"><?= $t('Try it free for 3 days') ?><?= $icon('arrow-right') ?></a>
          <a class="btn btn-line btn-lg" href="#chat" data-chat-open><?= $icon('message-circle-more') ?><?= $t('Chat with us') ?></a>
        </div>
      </div>
    </section>
  <?php endif; ?>
</main>

<footer class="foot">
  <div class="wrap foot-row">
    <a class="brand" href="<?= $e($link('home')) ?>" aria-label="FinCore Accounting home">
      <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
      <span class="brand-name">FinCore<small>ACCOUNTING</small></span>
    </a>
    <nav aria-label="<?= $t('Footer') ?>">
      <?php foreach ($pages as $slug => [$label]): ?><a href="<?= $e($link($slug)) ?>"><?= $e($label) ?></a><?php endforeach; ?>
      <a href="<?= $e($signIn) ?>"><?= $t('Sign in') ?></a>
    </nav>
    <p>© <?= date('Y') ?> FinCore Accounting</p>
  </div>
</footer>

<div class="chat" data-chat data-chat-url="<?= $e($chat) ?>">
  <section class="chat-panel" id="chat" data-chat-panel role="dialog" aria-label="<?= $t('Chat with FinCore') ?>" hidden>
    <header class="chat-head">
      <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
      <span><strong><?= $t('FinCore team') ?></strong><small><?= $t('We reply here, and by email') ?></small></span>
      <button type="button" data-chat-close aria-label="<?= $t('Close the chat') ?>"><?= $icon('chevron-down') ?></button>
    </header>
    <div class="chat-scroll" data-chat-scroll>
      <div class="chat-welcome">
        <div class="chat-msg is-team"><p><?= $e($chatGreeting) ?></p></div>
        <?php if ($chatQuestion !== ''): ?><div class="chat-msg is-team"><p><?= $e($chatQuestion) ?></p></div><?php endif; ?>
        <?php if ($chatEngines !== []): ?>
          <ul class="chat-engines" aria-label="<?= $t('The engines of FinCore') ?>">
            <li class="chat-engines-head"><?= $t('What FinCore does, engine by engine') ?></li>
            <?php foreach ($chatEngines as [$engineIcon, $tone, $name, $text]): ?>
              <li class="<?= $e($tone) ?>"><span class="tile"><?= $icon($engineIcon) ?></span><span><strong><?= $e($name) ?></strong><?= $e($text) ?></span></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <small class="chat-by"><?= $t('FinCore team') ?></small>
        <?php if ($chatReplies !== []): ?>
          <div class="chat-quick" aria-label="<?= $t('Quick replies') ?>">
            <?php foreach ($chatReplies as $reply): ?><button type="button" data-chat-quick<?php if (stripos($reply, 'demo') !== false || strpos($reply, 'डेमो') !== false): ?> data-chat-demo="<?= $e($link('try-free')) ?>#demo"<?php endif; ?>><?= $e($reply) ?></button><?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
      <div class="chat-thread" data-chat-thread aria-live="polite" hidden></div>
      <form class="chat-start" data-chat-start novalidate>
        <h3><?= $t('Tell us how to reach you') ?></h3>
        <p><?= $t('Write your question and we will answer it here. Leave your phone or email so we can reach you too.') ?></p>
        <label class="trap" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
        <label><span><?= $t('Name') ?> <b>*</b></span><input name="name" required maxlength="100" autocomplete="name"></label>
        <label><span><?= $t('Phone') ?> <b>*</b></span><input name="phone" type="tel" required maxlength="30" autocomplete="tel"></label>
        <label><span><?= $t('Email') ?></span><input name="email" type="email" maxlength="150" autocomplete="email"></label>
        <label><span><?= $t('Message') ?> <b>*</b></span><textarea name="message" rows="3" required maxlength="2000"></textarea></label>
        <button class="btn btn-accent btn-block" type="submit"><?= $icon('send-horizontal') ?><?= $t('Start the chat') ?></button>
      </form>
    </div>
    <form class="chat-reply" data-chat-reply hidden>
      <label class="chat-attach" title="<?= $t('Send a picture: it opens three times, then it is deleted') ?>"><?= $icon('image-plus') ?><input type="file" name="image" accept="image/jpeg,image/png,image/webp" hidden data-chat-image></label>
      <textarea name="body" rows="1" maxlength="2000" placeholder="<?= $t('Write a message') ?>" aria-label="<?= $t('Message') ?>"></textarea>
      <button type="submit" aria-label="<?= $t('Send') ?>"><?= $icon('arrow-up') ?></button>
    </form>
    <p class="chat-error" data-chat-error role="alert" hidden></p>
  </section>
  <div class="chat-teaser" data-chat-teaser hidden>
    <button class="chat-teaser-open" type="button" data-chat-teaser-open>
      <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
      <span><strong><?= $e($chatGreeting) ?></strong><?= $e($chatQuestion !== '' ? $chatQuestion : $raw('Can we help you with anything?')) ?></span>
    </button>
    <button class="chat-teaser-close" type="button" data-chat-teaser-close aria-label="<?= $t('Close the greeting') ?>"><?= $icon('x') ?></button>
  </div>
  <button class="chat-launcher" type="button" data-chat-launcher aria-controls="chat" aria-expanded="false"><?= $icon('message-circle-more') ?><span><?= $t('Chat with us') ?></span><b data-chat-badge hidden></b></button>
</div>
</body>
</html>
