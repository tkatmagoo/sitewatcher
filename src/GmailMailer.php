<?php
namespace SiteWatcher;

use Google\Client;
use Google\Service\Gmail;
use Google\Service\Gmail\Message;

final class GmailMailer
{
    private Gmail $gmail;

    public function __construct(private array $gmailConfig)
    {
        $client = new Client();
        $client->setApplicationName('SiteWatcher');
        $client->setScopes([Gmail::GMAIL_SEND]);
        $client->setAuthConfig($gmailConfig['credentials_path']);
        $client->setAccessType('offline');
        $client->setPrompt('select_account consent');

        if (!is_readable($gmailConfig['token_path'])) {
            throw new \RuntimeException('Gmail token file not found. Run: php auth.php');
        }

        $token = json_decode(file_get_contents($gmailConfig['token_path']), true);
        $client->setAccessToken($token);

        if ($client->isAccessTokenExpired()) {
            if (!$client->getRefreshToken()) {
                throw new \RuntimeException('Gmail token expired and no refresh token is available. Run: php auth.php again.');
            }
            $client->fetchAccessTokenWithRefreshToken($client->getRefreshToken());
            file_put_contents($gmailConfig['token_path'], json_encode($client->getAccessToken(), JSON_PRETTY_PRINT));
        }

        $this->gmail = new Gmail($client);
    }

    public function send(string $subject, string $body): void
    {
        $raw = $this->buildRawMessage(
            $this->gmailConfig['from_email'],
            $this->gmailConfig['from_name'],
            $this->gmailConfig['to_email'],
            $subject,
            $body
        );

        $message = new Message();
        $message->setRaw($raw);
        $this->gmail->users_messages->send('me', $message);
    }

    private function buildRawMessage(string $fromEmail, string $fromName, string $to, string $subject, string $body): string
    {
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $from = sprintf('%s <%s>', $fromName, $fromEmail);

        $message = "From: {$from}\r\n";
        $message .= "To: {$to}\r\n";
        $message .= "Subject: {$encodedSubject}\r\n";
        $message .= "MIME-Version: 1.0\r\n";
        $message .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $message .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
        $message .= $body;

        return rtrim(strtr(base64_encode($message), '+/', '-_'), '=');
    }
}
