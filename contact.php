<?php

declare(strict_types=1);

/*
 * The demo request form: checks what was sent, emails it to the address in settings.php and returns to the
 * contact section with the result. A robot that fills the hidden field, or sends within three seconds of the
 * page opening, is told it succeeded and nothing is sent. One request a minute from the same visitor.
 */

session_start();
$site = require __DIR__.'/settings.php';

function back(string $result): void
{
    header('Location: index.php?form='.$result.'#contact', true, 303);
    exit;
}

function field(string $name, int $max, bool $lines = false): string
{
    $value = (string) ($_POST[$name] ?? '');
    $value = $lines ? str_replace("\r\n", "\n", $value) : preg_replace('/[\r\n\t]+/', ' ', $value);
    $value = trim((string) $value);

    return function_exists('mb_substr') ? mb_substr($value, 0, $max, 'UTF-8') : substr($value, 0, $max);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: index.php', true, 303);
    exit;
}
if (! hash_equals((string) ($_SESSION['form_token'] ?? ''), (string) ($_POST['token'] ?? ''))) {
    back('expired');
}
if (($_POST['website'] ?? '') !== '' || time() - (int) ($_POST['started'] ?? 0) < 3) {
    back('sent');
}
if (time() - (int) ($_SESSION['last_sent'] ?? 0) < 60) {
    back('wait');
}

$interests = ['Accounting', 'Accounting with Inventory', 'Accounting with Payroll', 'Accounting with Fixed Assets', 'Heavy edition (Budget and Procurement)', 'Not sure yet'];
$name = field('name', 100);
$organisation = field('organisation', 150);
$phone = field('phone', 30);
$email = field('email', 150);
$interest = in_array($_POST['interest'] ?? '', $interests, true) ? (string) $_POST['interest'] : 'Not sure yet';
$message = field('message', 2000, true);

if ($name === '' || $phone === '' || ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false)) {
    back('invalid');
}
if (trim((string) $site['form_to']) === '') {
    back('error');
}

$host = preg_replace('/[^a-z0-9.-]/i', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
$host = preg_replace('/^www\./i', '', $host);
$subject = 'Demo request from '.$name.($organisation !== '' ? ', '.$organisation : '');
$body = implode("\n", [
    'A demo of FinCore Accounting was requested on the website.',
    '',
    'Name: '.$name,
    'Organisation: '.($organisation !== '' ? $organisation : '-'),
    'Phone: '.$phone,
    'Email: '.($email !== '' ? $email : '-'),
    'Interested in: '.$interest,
    '',
    'Message:',
    $message !== '' ? $message : '-',
    '',
    'Sent '.gmdate('Y-m-d H:i').' UTC from '.($_SERVER['REMOTE_ADDR'] ?? 'unknown'),
]);
$headers = [
    'From: FinCore Website <no-reply@'.$host.'>',
    'Content-Type: text/plain; charset=UTF-8',
    'MIME-Version: 1.0',
];
if ($email !== '') {
    $headers[] = 'Reply-To: '.$email;
}
$encodedSubject = function_exists('mb_encode_mimeheader') ? mb_encode_mimeheader($subject, 'UTF-8') : $subject;

if (! mail((string) $site['form_to'], $encodedSubject, $body, implode("\r\n", $headers))) {
    back('error');
}

$_SESSION['last_sent'] = time();
back('sent');
