<?php
require __DIR__ . '/vendor/autoload.php';

use SiteWatcher\Database;

$config = require __DIR__ . '/config.php';
$pdo = Database::connect($config);

$command = $argv[1] ?? null;
$param = $argv[2] ?? null;

switch ($command) {
    case 'list':
        listAlarms($pdo);
        break;

    case 'acknowledge':
    case 'ack':
        if (!$param) {
            fwrite(STDERR, "Usage: php alarm.php acknowledge \"https://example.com\"\n");
            exit(1);
        }
        acknowledgeAlarm($pdo, $param);
        break;

    case 'ack-all':
        acknowledgeAll($pdo);
        break;

    default:
        echo "Usage:\n";
        echo "  php alarm.php list\n";
        echo "  php alarm.php acknowledge \"https://example.com\"\n";
        echo "  php alarm.php ack-all\n";
        exit(1);
}

function listAlarms(PDO $pdo): void
{
    $stmt = $pdo->query("SELECT id, label, url, first_failed_at, last_failed_at, first_email_sent_at, second_email_sent_at, third_email_sent_at FROM site_alarms WHERE active = 1 ORDER BY first_failed_at");
    $rows = $stmt->fetchAll();

    if (!$rows) {
        echo "No active alarms.\n";
        return;
    }

    foreach ($rows as $row) {
        echo "[{$row['id']}] {$row['label']}\n";
        echo "    URL: {$row['url']}\n";
        echo "    First failed: {$row['first_failed_at']}\n";
        echo "    Last failed:  {$row['last_failed_at']}\n";
        echo "    Emails: initial={$row['first_email_sent_at']} 30min={$row['second_email_sent_at']} 60min={$row['third_email_sent_at']}\n\n";
    }
}

function acknowledgeAlarm(PDO $pdo, string $url): void
{
    $stmt = $pdo->prepare(
        "UPDATE site_alarms
         SET active = 0, acknowledged_at = NOW(), acknowledged_by = :user
         WHERE active = 1 AND url = :url"
    );
    $stmt->execute([
        ':url' => $url,
        ':user' => get_current_user(),
    ]);

    echo $stmt->rowCount() > 0 ? "Alarm acknowledged for {$url}\n" : "No active alarm found for {$url}\n";
}

function acknowledgeAll(PDO $pdo): void
{
    $stmt = $pdo->prepare(
        "UPDATE site_alarms
         SET active = 0, acknowledged_at = NOW(), acknowledged_by = :user
         WHERE active = 1"
    );
    $stmt->execute([':user' => get_current_user()]);
    echo "Acknowledged {$stmt->rowCount()} active alarm(s).\n";
}
