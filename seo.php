<?php

declare(strict_types=1);

/*
 * What search engines and shared links read: the homepage's own address, the pair of English and Nepali
 * pages, and the facts about FinCore in the form search engines understand.
 */

/**
 * The homepage's address without a trailing slash: as set on Platform → Website, else as it is opened.
 */
function fincore_base(array $c): string
{
    $set = rtrim((string) ($c['homepage'] ?? ''), '/');
    if ($set !== '') {
        return $set;
    }
    $secure = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
    $folder = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');

    return ($secure ? 'https' : 'http').'://'.$host.$folder;
}

/**
 * The address of a page in a language: the English as it is, the Nepali with ?lang=ne. $path is the
 * page's own part of the address, empty for the homepage.
 */
function fincore_page(string $base, string $lang, string $path = ''): string
{
    return $base.'/'.$path.($lang === 'ne' ? '?lang=ne' : '');
}

/**
 * The site's pages, by the part of the address after the homepage's.
 *
 * @return list<string>
 */
function fincore_pages(): array
{
    return ['', 'engines', 'barcode', 'features', 'screens', 'packages', 'contact', 'try-free', 'grievance'];
}

/**
 * The facts search engines read: the company, the site, the software and the questions answered.
 *
 * @param list<array{question: string, answer: string}> $questions
 * @return list<array<string, mixed>>
 */
function fincore_structured(string $base, string $lang, array $c, string $title, string $description, string $image, array $questions): array
{
    $contact = $c['contact'] ?? [];
    $organisation = array_filter([
        '@type' => 'Organization',
        '@id' => $base.'/#organisation',
        'name' => 'FinCore Accounting',
        'url' => $base.'/',
        'logo' => $base.'/assets/apple-touch-icon.png',
        'email' => trim((string) ($contact['email'] ?? '')) ?: null,
        'telephone' => trim((string) ($contact['phone'] ?? '')) ?: null,
        'address' => trim((string) ($contact['address'] ?? '')) !== '' ? ['@type' => 'PostalAddress', 'streetAddress' => (string) $contact['address'], 'addressCountry' => 'NP'] : null,
        'areaServed' => ['@type' => 'Country', 'name' => 'Nepal'],
    ]);
    $engines = [];
    foreach ((array) ($c['engines']['items'] ?? []) as $engine) {
        if (is_array($engine) && trim((string) ($engine['name'] ?? '')) !== '') {
            $engines[] = (string) $engine['name'];
        }
    }

    $facts = [
        $organisation,
        ['@type' => 'WebSite', '@id' => $base.'/#website', 'name' => 'FinCore Accounting', 'url' => $base.'/', 'inLanguage' => ['en', 'ne'], 'publisher' => ['@id' => $base.'/#organisation']],
        array_filter([
            '@type' => 'SoftwareApplication',
            'name' => 'FinCore Accounting',
            'url' => fincore_page($base, $lang),
            'description' => $description,
            'image' => $image,
            'applicationCategory' => 'BusinessApplication',
            'applicationSubCategory' => 'Accounting software',
            'operatingSystem' => 'Web browser, Android, iOS, Windows, macOS',
            'inLanguage' => ['en', 'ne'],
            'featureList' => $engines !== [] ? $engines : null,
            'publisher' => ['@id' => $base.'/#organisation'],
        ]),
    ];
    if ($questions !== []) {
        $facts[] = [
            '@type' => 'FAQPage',
            'inLanguage' => $lang,
            'mainEntity' => array_map(static function (array $item): array {
                return ['@type' => 'Question', 'name' => (string) $item['question'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => (string) $item['answer']]];
            }, $questions),
        ];
    }

    return $facts;
}
