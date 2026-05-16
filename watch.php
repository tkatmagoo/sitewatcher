<?php
require __DIR__ . '/vendor/autoload.php';

use SiteWatcher\Database;
use SiteWatcher\SiteList;
use SiteWatcher\Checker;
use SiteWatcher\GmailMailer;

$config = require __DIR__ . '/config.php';

$lockHandle = fopen($config['runtime']['lock_file'], 'c');
if (!$lockHandle || !flock($lockHandle, LOCK_EX | LOCK_NB)) {
    exit(0);
}

$pdo = Database::connect($config);
$checker = new Checker($config['runtime']);
$mailer = new GmailMailer($config['gmail']);
$sites = SiteList::load($config['sites_file']);

foreach ($sites as $site) {
    $result = $checker->checkWithRetries($site['url'], $site['expected_ref_key']);

    recordCheck($pdo, $site, $result);

    if ($result['ok']) {
        continue;
    }

    $alarm = getOrCreateAlarm($pdo, $site, $result);
    maybeSendAlert($pdo, $mailer, $config, $alarm, $site, $result);
}

flock($lockHandle, LOCK_UN);
fclose($lockHandle);

function recordCheck(PDO $pdo, array $site, array $result): void
{
    $stmt = $pdo->prepare(
        "INSERT INTO site_checks (url, label, expected_ref_key, status, http_code, error_message, attempts)
         VALUES (:url, :label, :expected_key, :status, :http_code, :error, :attempts)"
    );

    $stmt->execute([
        ':url' => $site['url'],
        ':label' => $site['label'],
        ':expected_key' => $site['expected_ref_key'],
        ':status' => $result['ok'] ? 'ok' : 'failed',
        ':http_code' => $result['http_code'],
        ':error' => $result['error_message'],
        ':attempts' => $result['attempts'],
    ]);
}

function getOrCreateAlarm(PDO $pdo, array $site, array $result): array
{
    $select = $pdo->prepare("SELECT * FROM site_alarms WHERE url = :url AND active = 1 LIMIT 1");
    $select->execute([':url' => $site['url']]);
    $alarm = $select->fetch();

    if ($alarm) {
        $update = $pdo->prepare(
            "UPDATE site_alarms
             SET last_failed_at = NOW(), last_error_message = :error, last_http_code = :http_code
             WHERE id = :id"
        );
        $update->execute([
            ':error' => $result['error_message'],
            ':http_code' => $result['http_code'],
            ':id' => $alarm['id'],
        ]);

        $select->execute([':url' => $site['url']]);
        return $select->fetch();
    }

    $insert = $pdo->prepare(
        "INSERT INTO site_alarms
         (url, label, expected_ref_key, first_failed_at, last_failed_at, last_error_message, last_http_code)
         VALUES (:url, :label, :expected_key, NOW(), NOW(), :error, :http_code)"
    );
    $insert->execute([
        ':url' => $site['url'],
        ':label' => $site['label'],
        ':expected_key' => $site['expected_ref_key'],
        ':error' => $result['error_message'],
        ':http_code' => $result['http_code'],
    ]);

    $select->execute([':url' => $site['url']]);
    return $select->fetch();
}

function maybeSendAlert(PDO $pdo, GmailMailer $mailer, array $config, array $alarm, array $site, array $result): void
{
    $now = new DateTimeImmutable('now');
    $firstFailed = new DateTimeImmutable($alarm['first_failed_at']);
    $minutesOpen = (int)floor(($now->getTimestamp() - $firstFailed->getTimestamp()) / 60);

    $stage = null;
    $column = null;

    if (empty($alarm['first_email_sent_at'])) {
        $stage = 'INITIAL';
        $column = 'first_email_sent_at';
    } elseif ($minutesOpen >= 30 && empty($alarm['second_email_sent_at'])) {
        $stage = '30 MINUTE REMINDER';
        $column = 'second_email_sent_at';
    } elseif ($minutesOpen >= 60 && empty($alarm['third_email_sent_at'])) {
        $stage = '60 MINUTE REMINDER';
        $column = 'third_email_sent_at';
    }

    if (!$stage || !$column) {
        return;
    }

    $subject = "[SiteWatcher {$stage}] {$site['label']}";
    $body = "SiteWatcher detected a possible website loading failure.\n\n";
    $body .= "Alarm stage: {$stage}\n";
    $body .= "Site: {$site['label']}\n";
    $body .= "URL: {$site['url']}\n";
    $body .= "Expected ref key: {$site['expected_ref_key']}\n";
    $body .= "HTTP code: " . ($result['http_code'] ?? 'none') . "\n";
    $body .= "Error: " . ($result['error_message'] ?? 'unknown') . "\n";
    $body .= "Attempts this run: {$result['attempts']}\n";
    $body .= "First failed at: {$alarm['first_failed_at']}\n\n";
    $body .= "No more alerts beyond the configured reminders will be sent unless this alarm is acknowledged/reset.\n";
    $body .= "To cancel this alarm after logging into the server, run:\n";
    $body .= "php " . __DIR__ . "/alarm.php acknowledge \"{$site['url']}\"\n\n";

    $mailer->send($subject, $body);

    $update = $pdo->prepare("UPDATE site_alarms SET {$column} = NOW() WHERE id = :id");
    $update->execute([':id' => $alarm['id']]);
}
