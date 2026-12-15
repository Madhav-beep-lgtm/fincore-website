<?php

declare(strict_types=1);

session_start();
if (empty($_SESSION['form_token'])) {
    $_SESSION['form_token'] = bin2hex(random_bytes(16));
}

$site = require __DIR__.'/settings.php';
$app = rtrim((string) $site['app_url'], '/');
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
$form = (string) ($_GET['form'] ?? '');
$formMessages = [
    'sent' => ['ok', 'Thank you. Your request has been sent, and we will be in touch shortly.'],
    'invalid' => ['error', 'Please give your name and phone number, and check the email address.'],
    'wait' => ['error', 'A request was just sent from here. Please wait a minute before sending another.'],
    'expired' => ['error', 'The page had been open too long. Please send the form again.'],
    'error' => ['error', 'The request could not be sent. Please call or email us instead.'],
];
$contacts = array_filter([
    ['phone', 'Phone', $site['phone'], 'tel:'.preg_replace('/[^0-9+]/', '', (string) $site['phone'])],
    ['mail', 'Email', $site['email'], 'mailto:'.$site['email']],
    ['map-pin', 'Office', $site['address'], null],
], static function (array $contact): bool {
    return trim((string) $contact[2]) !== '';
});

$engines = [
    ['calculator', 'Accounting', 'is-violet', 'Double-entry books with vouchers that are checked and approved before they count.', ['Journal, payment and receipt vouchers', 'VAT registers and tax invoices', 'TDS by heading, party and due date', 'Financial statements and ageing']],
    ['package', 'Inventory', 'is-cyan', 'Stock kept in step with the books: every purchase and sale moves the quantity and the accounts.', ['Purchase and sales vouchers with returns', 'Locations, transfers and assemblies', 'Barcode scanning, even with a phone', 'Stock summary and profit per item']],
    ['factory', 'Fixed Assets', 'is-stone', 'A register taken from the vouchers that buy the assets, depreciated month by month.', ['Straight line or written down value', 'Monthly depreciation by voucher', 'Pool-wise depreciation for income tax', 'Disposal with gain or loss']],
    ['wallet', 'Payroll', 'is-pink', 'Monthly payroll with salary tax worked out under the rules of the income year.', ['Social Security Tax and Remuneration Tax', 'SSF, provident fund and CIT', 'Payslips, certificates and letters', 'Advances and employee statements']],
    ['chart-pie', 'Budget', 'is-amber', 'Budgets prepared, reviewed and approved, then followed against what was spent.', ['Budget heads and versions', 'Budget against actual, as it happens', 'Sources and applications of funds', 'Approval at every stage']],
    ['shopping-cart', 'Procurement', 'is-teal', 'Buying under the Public Procurement Act, from requisition to purchase order.', ['Requisition slips and cost estimates', 'Suppliers kept year by year', 'Purchase orders with approval', 'Checks against the approved budget']],
];

$reasons = [
    ['calendar', 'Made for Nepal', 'B.S. or A.D. dates with one click, a fiscal year from Shrawan to Ashadh, and VAT and TDS as Nepal files them.'],
    ['sparkles', 'Easy to handle', 'Clear screens, one search box for everything, and a manual in English and Nepali inside the software.'],
    ['smartphone', 'Works on your phone', 'The same account on a computer, tablet or phone, and it installs on the home screen as an app.'],
    ['shield-check', 'Control built in', 'Every voucher goes from maker to checker to approver. Nothing is deleted, and the audit trail shows who did what.'],
    ['badge-check', 'Ready for audit', 'Auditors get read-only sign-ins. Statements, ledgers and confirmation letters come from the books, on your letterhead.'],
    ['database', 'Your data stays yours', 'Each company has its own database, and can download a full backup of its data at any time.'],
    ['file-spreadsheet', 'Excel and print everywhere', 'Every report and list prints on your letterhead and goes to Excel with its figures as numbers.'],
    ['cloud', 'Nothing to install', 'It runs in the browser. Improvements reach you as they are released, with no upgrade to buy.'],
];

$packages = [
    ['Basic', 'Complete accounting for a business of any size.', ['Chart of accounts and vouchers', 'VAT, tax invoices and TDS', 'Financial statements and reports', 'Users, roles and audit trail'], false],
    ['Basic with modules', 'Add only what the business needs, when it needs it.', ['Inventory, with barcode scanning', 'Fixed Assets', 'Payroll', 'Customer messages and report emails'], true],
    ['Heavy edition', 'For organisations that buy under the Public Procurement Act and work to a budget.', ['Everything in the standard books', 'Budget preparation and control', 'Procurement from requisition to order', 'Approval at every stage'], false],
];

$interests = ['Accounting', 'Accounting with Inventory', 'Accounting with Payroll', 'Accounting with Fixed Assets', 'Heavy edition (Budget and Procurement)', 'Not sure yet'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>FinCore Accounting | Cloud accounting made for Nepal</title>
  <meta name="description" content="FinCore Accounting is cloud accounting for businesses in Nepal: B.S. and A.D. dates, VAT and TDS, payroll with salary tax, inventory, fixed assets, budget and procurement, with checking and approval built in.">
  <meta property="og:title" content="FinCore Accounting">
  <meta property="og:description" content="Cloud accounting made for the way Nepal does business.">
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
      <a href="#engines">Engines</a>
      <a href="#features">Features</a>
      <a href="#why">Why FinCore</a>
      <a href="#packages">Packages</a>
      <a href="#contact">Contact</a>
    </nav>
    <div class="top-actions">
      <a class="btn btn-line" href="<?= $e($app.'/login') ?>"><?= $icon('log-in') ?>Sign in</a>
      <a class="btn btn-dark" href="#contact">Request a demo</a>
      <button class="menu-toggle" type="button" aria-controls="menu" aria-expanded="false" aria-label="Open the menu" data-menu-toggle><?= $icon('menu') ?></button>
    </div>
  </div>
</header>

<main id="main">
  <section class="hero" id="top">
    <div class="wrap hero-grid">
      <div class="hero-copy reveal">
        <p class="eyebrow"><span></span>Cloud accounting for Nepal</p>
        <h1>Accounting made for the way <em>Nepal</em> does business.</h1>
        <p class="lead">Keep your books in B.S. or A.D., follow every rupee of VAT and TDS, and run payroll with salary tax worked out for you. Every voucher is checked and approved before it reaches the books.</p>
        <div class="hero-actions">
          <a class="btn btn-accent btn-lg" href="#contact">Request a demo<?= $icon('arrow-right') ?></a>
          <a class="btn btn-line btn-lg" href="<?= $e($app.'/login') ?>"><?= $icon('log-in') ?>Sign in</a>
        </div>
        <ul class="hero-points">
          <li><?= $icon('calendar') ?>B.S. and A.D.</li>
          <li><?= $icon('receipt-text') ?>VAT and TDS ready</li>
          <li><?= $icon('languages') ?>English and नेपाली</li>
          <li><?= $icon('smartphone') ?>Works on phone</li>
        </ul>
      </div>
      <figure class="hero-shot reveal">
        <div class="frame">
          <div class="frame-bar" aria-hidden="true"><i></i><i></i><i></i><span>fincore · Monthly Payroll</span></div>
          <img src="<?= $e($asset('shots/payroll.webp')) ?>" width="2160" height="1350" alt="The Monthly Payroll sheet of FinCore, with earnings, assessable income and deductions under their own coloured headings" fetchpriority="high">
        </div>
        <figcaption class="float-card float-one"><?= $icon('circle-check') ?><span><strong>Posted</strong>Payroll for Bhadra 2083</span></figcaption>
        <figcaption class="float-card float-two"><?= $icon('shield-check') ?><span><strong>Maker → Checker → Approver</strong>on every voucher</span></figcaption>
      </figure>
    </div>
  </section>

  <section class="facts" aria-label="At a glance">
    <div class="wrap facts-row">
      <div><strong>6</strong><span>engines in one system</span></div>
      <div><strong>3</strong><span>steps to approve a voucher</span></div>
      <div><strong>2</strong><span>calendars, B.S. and A.D.</span></div>
      <div><strong>1</strong><span>database for each company</span></div>
    </div>
  </section>

  <section class="section" id="engines">
    <div class="wrap">
      <div class="section-head reveal">
        <p class="eyebrow"><span></span>Engines</p>
        <h2>One system for the whole office.</h2>
        <p>Accounting is in every package. The other engines are switched on when the business needs them, without changing software.</p>
      </div>
      <div class="engine-grid">
        <?php foreach ($engines as [$engineIcon, $name, $tone, $summary, $points]): ?>
          <article class="engine <?= $e($tone) ?> reveal">
            <span class="tile"><?= $icon($engineIcon) ?></span>
            <h3><?= $e($name) ?></h3>
            <p><?= $e($summary) ?></p>
            <ul>
              <?php foreach ($points as $point): ?><li><?= $icon('check') ?><?= $e($point) ?></li><?php endforeach; ?>
            </ul>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="section section-tint" id="features">
    <div class="wrap">
      <div class="section-head reveal">
        <p class="eyebrow"><span></span>Features</p>
        <h2>The work of a month, done properly.</h2>
      </div>

      <div class="feature reveal">
        <div class="feature-copy">
          <span class="tile is-indigo"><?= $icon('chart-column') ?></span>
          <h3>Every report your auditor asks for</h3>
          <p>Trial balance, balance sheet, profit and loss, cash flows, ledgers, ageing and VAT registers come straight from the books, for any period, in B.S. or A.D.</p>
          <ul class="ticks">
            <li><?= $icon('check') ?>Printed on your letterhead, with your logo</li>
            <li><?= $icon('check') ?>Exported to Excel with figures as numbers</li>
            <li><?= $icon('check') ?>Balance confirmation letters for every party</li>
          </ul>
        </div>
        <div class="frame"><div class="frame-bar" aria-hidden="true"><i></i><i></i><i></i><span>fincore · Reports</span></div><img src="<?= $e($asset('shots/reports.webp')) ?>" width="2160" height="1350" alt="The Reports page of FinCore, with financial statements, ledgers, sales, purchase, inventory and payroll reports" loading="lazy"></div>
      </div>

      <div class="feature is-flipped reveal">
        <div class="feature-copy">
          <span class="tile is-pink"><?= $icon('wallet') ?></span>
          <h3>Each employee's account, like a ledger</h3>
          <p>Salary earned, salary paid, advances given and recovered, all in one statement with a running balance, so you always know what is owed to whom.</p>
          <ul class="ticks">
            <li><?= $icon('check') ?>Advances recovered in equal monthly instalments</li>
            <li><?= $icon('check') ?>Payables of every employee as on any date</li>
            <li><?= $icon('check') ?>Salary tax worked out under the year's rules</li>
          </ul>
        </div>
        <div class="frame is-cropped"><div class="frame-bar" aria-hidden="true"><i></i><i></i><i></i><span>fincore · Employee Statement</span></div><img src="<?= $e($asset('shots/statement.webp')) ?>" width="2160" height="1350" alt="An employee ledger statement in FinCore with salary, payments and a running balance" loading="lazy"></div>
      </div>

      <div class="feature reveal">
        <div class="feature-copy">
          <span class="tile is-teal"><?= $icon('send') ?></span>
          <h3>Letters to the bank, ready to sign</h3>
          <p>The salary transfer letter to your bank and the contribution letters to SSF, provident fund and CIT are written for you, with the table, the total and the amount in words.</p>
          <ul class="ticks">
            <li><?= $icon('check') ?>Tick only the employees on the letter</li>
            <li><?= $icon('check') ?>Bank name and branch filled in from the ledger</li>
            <li><?= $icon('check') ?>On your letterhead, with your signatory</li>
          </ul>
        </div>
        <div class="frame"><div class="frame-bar" aria-hidden="true"><i></i><i></i><i></i><span>fincore · Payment Letters</span></div><img src="<?= $e($asset('shots/letter.webp')) ?>" width="2160" height="1350" alt="A bank transfer letter made by FinCore, with the employees ticked and the letter below" loading="lazy"></div>
      </div>
    </div>
  </section>

  <section class="section" id="why">
    <div class="wrap">
      <div class="section-head reveal">
        <p class="eyebrow"><span></span>Why FinCore</p>
        <h2>Built for Nepal, and for the people who check the books.</h2>
      </div>
      <div class="reason-grid">
        <?php foreach ($reasons as [$reasonIcon, $title, $text]): ?>
          <article class="reason reveal">
            <span class="tile is-soft"><?= $icon($reasonIcon) ?></span>
            <h3><?= $e($title) ?></h3>
            <p><?= $e($text) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="section section-tint" id="packages">
    <div class="wrap">
      <div class="section-head reveal">
        <p class="eyebrow"><span></span>Packages</p>
        <h2>Pay only for what you use.</h2>
        <p>Every package includes the user manual, backups you can download, and updates as they are released.</p>
      </div>
      <div class="package-grid">
        <?php foreach ($packages as [$name, $summary, $points, $featured]): ?>
          <article class="package<?= $featured ? ' is-featured' : '' ?> reveal">
            <?php if ($featured): ?><span class="badge">Grows with you</span><?php endif; ?>
            <h3><?= $e($name) ?></h3>
            <p><?= $e($summary) ?></p>
            <div class="price"><span>Price</span><strong>Contact us</strong></div>
            <ul>
              <?php foreach ($points as $point): ?><li><?= $icon('check') ?><?= $e($point) ?></li><?php endforeach; ?>
            </ul>
            <a class="btn <?= $featured ? 'btn-accent' : 'btn-dark' ?> btn-block" href="#contact" data-interest="<?= $e($name === 'Heavy edition' ? 'Heavy edition (Budget and Procurement)' : ($name === 'Basic' ? 'Accounting' : 'Not sure yet')) ?>">Ask for a price</a>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="section" id="contact">
    <div class="wrap contact-grid">
      <div class="contact-copy reveal">
        <p class="eyebrow"><span></span>Contact</p>
        <h2>See FinCore with your own books.</h2>
        <p>Tell us a little about your business and we will arrange a demo, answer your questions and give you a price for the package that suits you.</p>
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
          <span><strong>Already a customer?</strong><a href="<?= $e($app.'/login') ?>">Sign in to FinCore<?= $icon('arrow-right') ?></a></span>
        </div>
      </div>

      <form class="demo-form reveal" method="POST" action="contact.php" novalidate data-demo-form>
        <h3>Request a demo</h3>
        <?php if (isset($formMessages[$form])): ?>
          <p class="notice is-<?= $e($formMessages[$form][0]) ?>" role="<?= $formMessages[$form][0] === 'ok' ? 'status' : 'alert' ?>"><?= $icon($formMessages[$form][0] === 'ok' ? 'circle-check' : 'x') ?><?= $e($formMessages[$form][1]) ?></p>
        <?php endif; ?>
        <input type="hidden" name="token" value="<?= $e($_SESSION['form_token']) ?>">
        <input type="hidden" name="started" value="<?= time() ?>">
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
            <?php foreach ($interests as $interest): ?><option><?= $e($interest) ?></option><?php endforeach; ?>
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
      <a href="#engines">Engines</a>
      <a href="#features">Features</a>
      <a href="#packages">Packages</a>
      <a href="#contact">Contact</a>
      <a href="<?= $e($app.'/login') ?>">Sign in</a>
    </nav>
    <p>© <?= date('Y') ?> FinCore Accounting</p>
  </div>
</footer>
</body>
</html>
