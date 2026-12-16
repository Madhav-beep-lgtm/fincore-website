<?php

declare(strict_types=1);

require __DIR__.'/content.php';

$site = require __DIR__.'/settings.php';
$app = rtrim((string) $site['app_url'], '/');
$c = fincore_content($app);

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
$enquiry = (string) ($c['links']['enquiry'] ?? $app.'/website/enquiries');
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
$chatQuestion = trim((string) ($chatSettings['question'] ?? 'Can we help you with anything?'));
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

$title = $e($hero['title'] ?? '');
$highlight = trim((string) ($hero['highlight'] ?? ''));
if ($highlight !== '' && ($at = mb_strpos($title, $e($highlight))) !== false) {
    $title = mb_substr($title, 0, $at).'<em>'.$e($highlight).'</em>'.mb_substr($title, $at + mb_strlen($e($highlight)));
}

$packageItems = $list($packages['items'] ?? []);
$interests = array_merge(array_map(static function (array $package): string {
    return (string) $package['name'];
}, $packageItems), ['Not sure yet']);

$form = (string) ($_GET['form'] ?? '');
$formMessages = [
    'sent' => ['ok', 'Thank you. Your request has been sent, and we will be in touch shortly.'],
    'invalid' => ['error', 'Please give your name and phone number, and check the email address.'],
    'wait' => ['error', 'A few requests were just sent from here. Please wait a few minutes before sending another.'],
    'error' => ['error', 'The request could not be sent. Please call or email us instead.'],
];
$contacts = array_filter([
    ['phone', 'Phone', $contact['phone'] ?? '', 'tel:'.preg_replace('/[^0-9+]/', '', (string) ($contact['phone'] ?? ''))],
    ['mail', 'Email', $contact['email'] ?? '', 'mailto:'.($contact['email'] ?? '')],
    ['map-pin', 'Office', $contact['address'] ?? '', null],
], static function (array $line): bool {
    return trim((string) $line[2]) !== '';
});

$menu = array_filter([
    'engines' => $shown($engines) ? 'Engines' : null,
    'scanner' => $shown($scanner) && $scanner !== [] ? 'Barcode' : null,
    'features' => $shown($features) ? 'Features' : null,
    'gallery' => $shown($gallery) && $galleryItems !== [] ? 'Screens' : null,
    'why' => $shown($why) ? 'Why FinCore' : null,
    'packages' => $shown($packages) && $packageItems !== [] ? 'Packages' : null,
    'faq' => $shown($faq) && $questions !== [] ? 'Questions' : null,
    'contact' => 'Contact',
]);
$demoShown = $shown($demo) && $demo !== [];
$customersShown = $shown($customers) && ($customerNames !== [] || $reviews !== []);
$facts = array_filter($list($c['facts'] ?? []), static function ($fact): bool {
    return is_array($fact) && trim((string) ($fact['number'] ?? '')) !== '';
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>FinCore Accounting | <?= $e(($hero['eyebrow'] ?? '') !== '' ? $hero['eyebrow'] : 'Cloud accounting') ?></title>
  <meta name="description" content="<?= $e($hero['lead'] ?? '') ?>">
  <meta property="og:title" content="FinCore Accounting">
  <meta property="og:description" content="<?= $e($hero['title'] ?? '') ?>">
  <meta property="og:type" content="website">
  <meta name="theme-color" content="#f97316">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= $e($asset('favicon-32.png')) ?>">
  <link rel="apple-touch-icon" href="<?= $e($asset('apple-touch-icon.png')) ?>">
  <link rel="preload" href="<?= $e($asset('inter-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= $e($asset('site.css')) ?>">
  <script>document.documentElement.classList.add("js");</script>
  <script src="<?= $e($asset('site.js')) ?>" defer></script>
  <script src="<?= $e($asset('chat.js')) ?>" defer></script>
  <script src="<?= $e($asset('demo.js')) ?>" defer></script>
</head>
<body>
<?php readfile(__DIR__.'/assets/icons.svg'); ?>
<a class="skip" href="#main">Skip to content</a>

<header class="top" data-top>
  <div class="wrap top-row">
    <a class="brand" href="#top" aria-label="FinCore Accounting home">
      <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
      <span class="brand-name">FinCore<small>ACCOUNTING</small></span>
    </a>
    <nav class="menu" id="menu" aria-label="Main">
      <?php foreach ($menu as $anchor => $label): ?><?php if (! in_array($anchor, ['why', 'faq'], true)): ?><a href="#<?= $e($anchor) ?>"><?= $e($label) ?></a><?php endif; ?><?php endforeach; ?>
    </nav>
    <div class="top-actions">
      <a class="btn btn-line" href="<?= $e($signIn) ?>"><?= $icon('log-in') ?>Sign in</a>
      <a class="btn btn-dark" href="<?= $demoShown ? '#demo' : '#contact' ?>"><?= $demoShown ? 'Try it free' : 'Request a demo' ?></a>
      <button class="menu-toggle" type="button" aria-controls="menu" aria-expanded="false" aria-label="Open the menu" data-menu-toggle><?= $icon('menu') ?></button>
    </div>
  </div>
</header>

<main id="main">
  <section class="hero" id="top">
    <div class="wrap hero-grid">
      <div class="hero-copy reveal">
        <?php if (($hero['eyebrow'] ?? '') !== ''): ?><p class="eyebrow"><span></span><?= $e($hero['eyebrow']) ?></p><?php endif; ?>
        <h1><?= $title ?></h1>
        <p class="lead"><?= $e($hero['lead'] ?? '') ?></p>
        <div class="hero-actions">
          <?php if ($demoShown): ?>
            <a class="btn btn-accent btn-lg" href="#demo">Try it free for 3 days<?= $icon('arrow-right') ?></a>
          <?php else: ?>
            <a class="btn btn-accent btn-lg" href="#contact">Request a demo<?= $icon('arrow-right') ?></a>
          <?php endif; ?>
          <a class="btn btn-line btn-lg" href="<?= $e($signIn) ?>"><?= $icon('log-in') ?>Sign in</a>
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
                <img class="slide<?= $i === 0 ? ' is-active' : '' ?>" src="<?= $e($slide['src']) ?>" width="2160" height="1350" alt="<?= $e('The '.$slide['caption'].' screen of FinCore') ?>" data-caption="<?= $e($slide['caption']) ?>" data-title="<?= $e($slide['title']) ?>" data-note="<?= $e($slide['note']) ?>"<?= $i === 0 ? ' fetchpriority="high"' : ' loading="lazy"' ?>>
              <?php endforeach; ?>
            </div>
          </div>
          <figcaption class="float-card float-one"<?= ($slides[0]['title'] ?? '') === '' && ($slides[0]['note'] ?? '') === '' ? ' hidden' : '' ?>><?= $icon('circle-check') ?><span><strong data-slide-title><?= $e($slides[0]['title'] ?? '') ?></strong><span data-slide-note><?= $e($slides[0]['note'] ?? '') ?></span></span></figcaption>
          <figcaption class="float-card float-two"><?= $icon('shield-check') ?><span><strong>Maker → Checker → Approver</strong>on every voucher</span></figcaption>
        </figure>
        <?php if (count($slides) > 1): ?>
          <div class="slide-tabs" role="tablist" aria-label="Screens of FinCore">
            <?php foreach ($slides as $i => $slide): ?>
              <button type="button" role="tab" data-slide-tab aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" tabindex="<?= $i === 0 ? '0' : '-1' ?>"><?= $e($slide['caption']) ?></button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <?php if ($facts !== []): ?>
    <section class="facts" aria-label="At a glance">
      <div class="wrap facts-row">
        <?php foreach ($facts as $fact): ?><div><strong><?= $e($fact['number']) ?></strong><span><?= $e($fact['text'] ?? '') ?></span></div><?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($shown($engines)): ?>
    <section class="section" id="engines">
      <div class="wrap">
        <div class="section-head reveal">
          <p class="eyebrow"><span></span>Engines</p>
          <h2><?= $e($engines['title'] ?? '') ?></h2>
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

  <?php if (isset($menu['scanner'])): ?>
    <section class="section scanner" id="scanner">
      <div class="wrap scanner-grid">
        <div class="scanner-copy reveal">
          <?php if (($scanner['eyebrow'] ?? '') !== ''): ?><p class="eyebrow"><span></span><?= $e($scanner['eyebrow']) ?></p><?php endif; ?>
          <h2><?= $e($scanner['title'] ?? '') ?></h2>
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
          <span class="phone-tag tag-one"><?= $icon('scan-barcode') ?>Scanned with the camera</span>
          <span class="phone-tag tag-two"><?= $icon('package-search') ?>Stock shown at once</span>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($shown($features)): ?>
    <section class="section section-tint" id="features">
      <div class="wrap">
        <div class="section-head reveal">
          <p class="eyebrow"><span></span>Features</p>
          <h2><?= $e($features['title'] ?? '') ?></h2>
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
            <div class="frame<?= $cropped && empty($images[$key]) ? ' is-cropped' : '' ?>"><div class="frame-bar" aria-hidden="true"><i></i><i></i><i></i><span>fincore<?= ($feature['caption'] ?? '') !== '' ? ' · '.$e($feature['caption']) : '' ?></span></div><img src="<?= $e($picture($key, $shot)) ?>" width="2160" height="1350" alt="<?= $e(($feature['caption'] ?? '') !== '' ? 'The '.$feature['caption'].' screen of FinCore' : 'A screen of FinCore') ?>" loading="lazy"></div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <?php if (isset($menu['gallery'])): ?>
    <section class="section" id="gallery">
      <div class="wrap">
        <div class="section-head reveal">
          <p class="eyebrow"><span></span>Screens</p>
          <h2><?= $e($gallery['title'] ?? '') ?></h2>
          <?php if (($gallery['lead'] ?? '') !== ''): ?><p><?= $e($gallery['lead']) ?></p><?php endif; ?>
        </div>
        <?php if (count($galleryGroups) > 1): ?>
          <div class="gallery-tabs reveal" role="group" aria-label="Show screens of">
            <button type="button" data-gallery-filter="" aria-pressed="true">All<small><?= count($galleryItems) ?></small></button>
            <?php foreach ($galleryGroups as $group): ?>
              <button type="button" data-gallery-filter="<?= $e($group) ?>" aria-pressed="false"><?= $e($group) ?><small><?= count(array_filter($galleryItems, static function (array $item) use ($group): bool { return $item['group'] === $group; })) ?></small></button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <div class="gallery-grid" data-gallery>
          <?php foreach ($galleryItems as $i => $item): ?>
            <figure class="shot reveal" data-group="<?= $e($item['group']) ?>">
              <button type="button" data-gallery-open="<?= $i ?>" aria-label="<?= $e('See '.$item['caption'].' larger') ?>">
                <span class="shot-frame"><img src="<?= $e($item['src']) ?>" width="2160" height="1350" alt="<?= $e('The '.$item['caption'].' screen of FinCore') ?>" loading="lazy"><span class="shot-zoom"><?= $icon('expand') ?></span></span>
              </button>
              <figcaption><?php if ($item['group'] !== ''): ?><small><?= $e($item['group']) ?></small><?php endif; ?><strong><?= $e($item['caption']) ?></strong><?php if ($item['text'] !== ''): ?><span><?= $e($item['text']) ?></span><?php endif; ?></figcaption>
            </figure>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
    <dialog class="viewer" data-viewer aria-label="Screens of FinCore">
      <div class="viewer-bar">
        <span class="viewer-count" data-viewer-count></span>
        <button type="button" data-viewer-close aria-label="Close"><?= $icon('x') ?></button>
      </div>
      <figure class="viewer-stage">
        <img data-viewer-image alt="">
        <figcaption><strong data-viewer-caption></strong><span data-viewer-text></span></figcaption>
      </figure>
      <button class="viewer-step is-prev" type="button" data-viewer-step="-1" aria-label="Previous screen"><?= $icon('chevron-left') ?></button>
      <button class="viewer-step is-next" type="button" data-viewer-step="1" aria-label="Next screen"><?= $icon('chevron-right') ?></button>
    </dialog>
  <?php endif; ?>

  <?php if ($demoShown): ?>
    <section class="section demo" id="demo">
      <div class="wrap demo-grid">
        <div class="demo-copy reveal">
          <p class="eyebrow"><span></span>Free for three days</p>
          <h2><?= $e($demo['title'] ?? '') ?></h2>
          <?php if (($demo['lead'] ?? '') !== ''): ?><p class="demo-lead"><?= $e($demo['lead']) ?></p><?php endif; ?>
          <?php if ($list($demo['points'] ?? []) !== []): ?>
            <ul class="ticks">
              <?php foreach ($list($demo['points']) as $point): ?><li><?= $icon('check') ?><?= $e($point) ?></li><?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
        <div class="demo-card reveal" data-demo data-demo-url="<?= $e($demoUrl) ?>">
          <form data-demo-start novalidate>
            <h3>Ask for your demo</h3>
            <p class="form-lead">We open it for you and email the sign-in. Your email is your username.</p>
            <label class="trap" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
            <div class="form-row">
              <label><span>Name <b>*</b></span><input name="name" required maxlength="100" autocomplete="name"></label>
              <label><span>Organisation</span><input name="organisation" maxlength="150" autocomplete="organization"></label>
            </div>
            <div class="form-row">
              <label><span>Phone <b>*</b></span><input name="phone" type="tel" required maxlength="30" autocomplete="tel"></label>
              <label><span>Email <b>*</b></span><input name="email" type="email" required maxlength="150" autocomplete="email"></label>
            </div>
            <p class="notice is-error" data-demo-error role="alert" hidden></p>
            <button class="btn btn-accent btn-lg btn-block" type="submit"><?= $icon('sparkles') ?>Ask for my demo</button>
            <p class="demo-small">The demo is open for three days from when we open it. Then it is erased with everything entered in it.</p>
          </form>
          <div class="demo-wait" data-demo-wait hidden>
            <span class="demo-spinner" aria-hidden="true"></span>
            <h3>Sending your request</h3>
          </div>
          <div class="demo-ready" data-demo-ready hidden>
            <span class="tile is-green"><?= $icon('circle-check') ?></span>
            <h3>Your request is with us</h3>
            <p class="demo-done">Thank you, <strong data-demo-name></strong>. We will open your demo shortly and email the sign-in to <strong data-demo-email></strong>.</p>
            <dl class="demo-sign-in">
              <div><dt>Username</dt><dd>Your email</dd></div>
              <div><dt>Password</dt><dd>In the email</dd></div>
            </dl>
            <p class="demo-small">The email has a button that signs you straight in. Meanwhile, ask us anything in the chat.</p>
            <button class="btn btn-line btn-block" type="button" data-chat-open><?= $icon('message-circle-more') ?>Open the chat</button>
          </div>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($shown($why)): ?>
    <section class="section" id="why">
      <div class="wrap">
        <div class="section-head reveal">
          <p class="eyebrow"><span></span>Why FinCore</p>
          <h2><?= $e($why['title'] ?? '') ?></h2>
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

  <?php if ($customersShown): ?>
    <section class="section section-tint customers" id="customers">
      <div class="wrap">
        <div class="section-head reveal">
          <p class="eyebrow"><span></span>Customers</p>
          <h2><?= $e($customers['title'] ?? '') ?></h2>
          <?php if (($customers['lead'] ?? '') !== ''): ?><p><?= $e($customers['lead']) ?></p><?php endif; ?>
        </div>
        <?php if ($customerNames !== []): ?>
          <ul class="logo-row reveal" aria-label="Customers">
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

  <?php if (isset($menu['packages'])): ?>
    <section class="section section-tint" id="packages">
      <div class="wrap">
        <div class="section-head reveal">
          <p class="eyebrow"><span></span>Packages</p>
          <h2><?= $e($packages['title'] ?? '') ?></h2>
          <?php if (($packages['lead'] ?? '') !== ''): ?><p><?= $e($packages['lead']) ?></p><?php endif; ?>
        </div>
        <div class="package-grid">
          <?php foreach ($packageItems as $package): ?>
            <article class="package reveal">
              <h3><?= $e($package['name'] ?? '') ?></h3>
              <p><?= $e($package['description'] ?? '') ?></p>
              <div class="price"><span>Price</span><strong>Contact us</strong></div>
              <ul>
                <?php foreach ($list($package['modules'] ?? []) as $module): ?><li><?= $icon('check') ?><?= $e($module) ?></li><?php endforeach; ?>
                <?php if (! empty($package['users'])): ?><li><?= $icon('check') ?>Up to <?= (int) $package['users'] ?> users</li><?php endif; ?>
              </ul>
              <a class="btn btn-dark btn-block" href="#contact" data-interest="<?= $e($package['name'] ?? '') ?>">Ask for a price</a>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <?php if (isset($menu['faq'])): ?>
    <section class="section" id="faq">
      <div class="wrap faq-grid">
        <div class="section-head reveal">
          <p class="eyebrow"><span></span>Questions</p>
          <h2><?= $e($faq['title'] ?? '') ?></h2>
          <p>Something else on your mind? <a href="#chat" data-chat-open>Ask us in the chat</a>.</p>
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

  <section class="section" id="contact">
    <div class="wrap contact-grid">
      <div class="contact-copy reveal">
        <p class="eyebrow"><span></span>Contact</p>
        <h2><?= $e($contact['title'] ?? '') ?></h2>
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
          <span><strong>Already a customer?</strong><a href="<?= $e($signIn) ?>">Sign in to FinCore<?= $icon('arrow-right') ?></a></span>
        </div>
      </div>

      <form class="demo-form reveal" method="POST" action="<?= $e($enquiry) ?>" novalidate data-demo-form>
        <h3>Request a demo</h3>
        <p class="form-lead">Your message opens a chat with our team, and we answer it right here.</p>
        <?php if (isset($formMessages[$form])): ?>
          <p class="notice is-<?= $e($formMessages[$form][0]) ?>" role="<?= $formMessages[$form][0] === 'ok' ? 'status' : 'alert' ?>"><?= $icon($formMessages[$form][0] === 'ok' ? 'circle-check' : 'x') ?><?= $e($formMessages[$form][1]) ?></p>
        <?php endif; ?>
        <label class="trap" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
        <div class="form-row">
          <label><span>Name <b>*</b></span><input name="name" required maxlength="100" autocomplete="name"></label>
          <label><span>Organisation</span><input name="organisation" maxlength="150" autocomplete="organization"></label>
        </div>
        <div class="form-row">
          <label><span>Phone <b>*</b></span><input name="phone" type="tel" required maxlength="30" autocomplete="tel"></label>
          <label><span>Email</span><input name="email" type="email" maxlength="150" autocomplete="email"></label>
        </div>
        <label><span>Interested in</span>
          <select name="interest" data-interest-select>
            <?php foreach ($interests as $interest): ?><option<?= $interest === 'Not sure yet' ? ' selected' : '' ?>><?= $e($interest) ?></option><?php endforeach; ?>
          </select>
        </label>
        <label><span>Message</span><textarea name="message" rows="4" maxlength="2000" placeholder="What would you like to see in the demo?"></textarea></label>
        <button class="btn btn-accent btn-lg btn-block" type="submit"><?= $icon('message-circle-more') ?>Start the conversation</button>
      </form>
    </div>
  </section>
</main>

<footer class="foot">
  <div class="wrap foot-row">
    <a class="brand" href="#top" aria-label="FinCore Accounting home">
      <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
      <span class="brand-name">FinCore<small>ACCOUNTING</small></span>
    </a>
    <nav aria-label="Footer">
      <?php foreach ($menu as $anchor => $label): ?><?php if ($anchor !== 'why'): ?><a href="#<?= $e($anchor) ?>"><?= $e($label) ?></a><?php endif; ?><?php endforeach; ?>
      <a href="<?= $e($signIn) ?>">Sign in</a>
    </nav>
    <p>© <?= date('Y') ?> FinCore Accounting</p>
  </div>
</footer>

<div class="chat" data-chat data-chat-url="<?= $e($chat) ?>">
  <section class="chat-panel" id="chat" data-chat-panel role="dialog" aria-label="Chat with FinCore" hidden>
    <header class="chat-head">
      <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
      <span><strong>FinCore team</strong><small>We reply here, and by email</small></span>
      <button type="button" data-chat-close aria-label="Close the chat"><?= $icon('chevron-down') ?></button>
    </header>
    <div class="chat-scroll" data-chat-scroll>
      <div class="chat-welcome">
        <div class="chat-msg is-team"><p><?= $e($chatGreeting) ?></p></div>
        <?php if ($chatQuestion !== ''): ?><div class="chat-msg is-team"><p><?= $e($chatQuestion) ?></p></div><?php endif; ?>
        <?php if ($chatEngines !== []): ?>
          <ul class="chat-engines" aria-label="The engines of FinCore">
            <li class="chat-engines-head">What FinCore does, engine by engine</li>
            <?php foreach ($chatEngines as [$engineIcon, $tone, $name, $text]): ?>
              <li class="<?= $e($tone) ?>"><span class="tile"><?= $icon($engineIcon) ?></span><span><strong><?= $e($name) ?></strong><?= $e($text) ?></span></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <small class="chat-by">FinCore team</small>
        <?php if ($chatReplies !== []): ?>
          <div class="chat-quick" aria-label="Quick replies">
            <?php foreach ($chatReplies as $reply): ?><button type="button" data-chat-quick><?= $e($reply) ?></button><?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
      <div class="chat-thread" data-chat-thread aria-live="polite" hidden></div>
      <form class="chat-start" data-chat-start novalidate>
        <h3>Tell us how to reach you</h3>
        <p>Write your question and we will answer it here. Leave your phone or email so we can reach you too.</p>
        <label class="trap" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
        <label><span>Name <b>*</b></span><input name="name" required maxlength="100" autocomplete="name"></label>
        <label><span>Phone <b>*</b></span><input name="phone" type="tel" required maxlength="30" autocomplete="tel"></label>
        <label><span>Email</span><input name="email" type="email" maxlength="150" autocomplete="email"></label>
        <label><span>Message <b>*</b></span><textarea name="message" rows="3" required maxlength="2000"></textarea></label>
        <button class="btn btn-accent btn-block" type="submit"><?= $icon('send-horizontal') ?>Start the chat</button>
      </form>
    </div>
    <form class="chat-reply" data-chat-reply hidden>
      <textarea name="body" rows="1" maxlength="2000" placeholder="Write a message" aria-label="Message"></textarea>
      <button type="submit" aria-label="Send"><?= $icon('arrow-up') ?></button>
    </form>
    <p class="chat-error" data-chat-error role="alert" hidden></p>
  </section>
  <div class="chat-teaser" data-chat-teaser hidden>
    <button class="chat-teaser-open" type="button" data-chat-teaser-open>
      <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
      <span><strong><?= $e($chatGreeting) ?></strong><?= $e($chatQuestion !== '' ? $chatQuestion : 'Can we help you with anything?') ?></span>
    </button>
    <button class="chat-teaser-close" type="button" data-chat-teaser-close aria-label="Close the greeting"><?= $icon('x') ?></button>
  </div>
  <button class="chat-launcher" type="button" data-chat-launcher aria-controls="chat" aria-expanded="false"><?= $icon('message-circle-more') ?><span>Chat with us</span><b data-chat-badge hidden></b></button>
</div>
</body>
</html>
