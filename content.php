<?php

declare(strict_types=1);

/*
 * The homepage's wording comes from the app, where the platform owner keeps it on Platform → Website.
 * A copy is kept in cache/ for five minutes, so the app is asked at most once in that time. If the app
 * cannot be reached, the last copy is used; if there never was one, the copy that came with the site.
 */

const CONTENT_FRESH_FOR = 300;
const CONTENT_RETRY_AFTER = 60;

function fincore_content(string $app): array
{
    $dir = __DIR__.'/cache';
    $file = $dir.'/content.json';
    $kept = is_file($file) ? fincore_read_json((string) file_get_contents($file)) : null;

    if ($kept !== null && filemtime($file) > time() - CONTENT_FRESH_FOR) {
        return $kept;
    }

    $body = fincore_fetch($app.'/website/content');
    $fresh = $body !== null ? fincore_read_json($body) : null;
    if ($fresh !== null) {
        if (is_dir($dir) || @mkdir($dir, 0755, true)) {
            $temporary = $file.'.'.bin2hex(random_bytes(4));
            if (@file_put_contents($temporary, $body) !== false) {
                @rename($temporary, $file);
            }
        }

        return $fresh;
    }

    if ($kept !== null) {
        // Try the app again in a minute rather than on every visit.
        @touch($file, time() - CONTENT_FRESH_FOR + CONTENT_RETRY_AFTER);

        return $kept;
    }

    return fincore_read_json((string) file_get_contents(__DIR__.'/assets/content.json')) ?? [];
}

function fincore_fetch(string $url): ?string
{
    if (function_exists('curl_init')) {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 4,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
            CURLOPT_USERAGENT => 'FinCore Homepage',
        ]);
        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        return is_string($body) && $status === 200 ? $body : null;
    }

    if (! filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        return null;
    }
    $context = stream_context_create(['http' => ['timeout' => 4, 'header' => "Accept: application/json\r\nUser-Agent: FinCore Homepage\r\n", 'ignore_errors' => true]]);
    $body = @file_get_contents($url, false, $context);
    $status = isset($http_response_header[0]) && preg_match('/\s(\d{3})\s?/', $http_response_header[0], $match) ? (int) $match[1] : 0;

    return is_string($body) && $status === 200 ? $body : null;
}

function fincore_read_json(string $body): ?array
{
    $data = json_decode($body, true);

    return is_array($data) && isset($data['hero']['title']) ? $data : null;
}
