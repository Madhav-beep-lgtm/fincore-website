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

// Each place keeps its icon and colour, whatever its wording says.
$engineMarks = [['calculator', 'is-violet'], ['package', 'is-cyan'], ['factory', 'is-stone'], ['wallet', 'is-pink'], ['chart-pie', 'is-amber'], ['shopping-cart', 'is-teal']];
$featureMarks = [['chart-column', 'is-indigo', 'reports', false], ['wallet', 'is-pink', 'statement', true], ['send', 'is-teal', 'letter', false]];
$reasonIcons = ['calendar', 'sparkles', 'smartphone', 'shield-check', 'badge-check', 'database', 'file-spreadsheet', 'cloud'];
$pointIcons = ['calendar', 'receipt-text', 'languages', 'smartphone'];

$picture = static function (string $key, string $standard) use ($images, $asset): string {
    return ! empty($images[$key]) ? (string) $images[$key] : $asset('shots/'.$standard.'.webp');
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
    'features' => $shown($features) ? 'Features' : null,
    'why' => $shown($why) ? 'Why FinCore' : null,
    'packages' => $shown($packages) && $packageItems !== [] ? 'Packages' : null,
    'contact' => 'Contact',
]);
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
      <?php foreach ($menu as $anchor => $label): ?><a href="#<?= $e($anchor) ?>"><?= $e($label) ?></a><?php endforeach; ?>
    </nav>
    <div class="top-actions">
      <a class="btn btn-line" href="<?= $e($signIn) ?>"><?= $icon('log-in') ?>Sign in</a>
      <a class="btn btn-dark" href="#contact">Request a demo</a>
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
          <a class="btn btn-accent btn-lg" href="#contact">Request a demo<?= $icon('arrow-right') ?></a>
          <a class="btn btn-line btn-lg" href="<?= $e($signIn) ?>"><?= $icon('log-in') ?>Sign in</a>
        </div>
        <?php if ($list($hero['points'] ?? []) !== []): ?>
          <ul class="hero-points">
            <?php foreach ($list($hero['points']) as $i => $point): ?><li><?= $icon($pointIcons[$i] ?? 'check') ?><?= $e($point) ?></li><?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
      <figure class="hero-shot reveal">
        <div class="frame">
          <div class="frame-bar" aria-hidden="true"><i></i><i></i><i></i><span>fincore<?= ($hero['caption'] ?? '') !== '' ? ' · '.$e($hero['caption']) : '' ?></span></div>
          <img src="<?= $e($picture('hero', 'payroll')) ?>" width="2160" height="1350" alt="<?= $e(($hero['caption'] ?? '') !== '' ? 'The '.$hero['caption'].' screen of FinCore' : 'A screen of FinCore') ?>" fetchpriority="high">
        </div>
        <?php if (empty($images['hero'])): ?>
          <figcaption class="float-card float-one"><?= $icon('circle-check') ?><span><strong>Posted</strong>Payroll for Bhadra 2083</span></figcaption>
        <?php endif; ?>
        <figcaption class="float-card float-two"><?= $icon('shield-check') ?><span><strong>Maker → Checker → Approver</strong>on every voucher</span></figcaption>
      </figure>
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
        <label><span>Message</span><textarea name="message" rows="4" maxlength="2000"></textarea></label>
        <button class="btn btn-accent btn-lg btn-block" type="submit"><?= $icon('send') ?>Send request</button>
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
</body>
</html>
