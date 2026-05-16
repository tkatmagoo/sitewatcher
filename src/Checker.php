<?php
namespace SiteWatcher;

final class Checker
{
    public function __construct(private array $runtimeConfig)
    {
    }

    public function checkWithRetries(string $url, string $expectedKey): array
    {
        $attempts = (int)$this->runtimeConfig['total_attempts'];
        $sleep = (int)$this->runtimeConfig['retry_sleep_seconds'];
        $last = null;

        for ($i = 1; $i <= $attempts; $i++) {
            $last = $this->singleCheck($url, $expectedKey);
            $last['attempts'] = $i;

            if ($last['ok']) {
                return $last;
            }

            if ($i < $attempts) {
                sleep($sleep);
            }
        }

        return $last;
    }

    private function singleCheck(string $url, string $expectedKey): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_CONNECTTIMEOUT => (int)$this->runtimeConfig['connect_timeout_seconds'],
            CURLOPT_TIMEOUT => (int)$this->runtimeConfig['request_timeout_seconds'],
            CURLOPT_USERAGENT => 'SiteWatcher/1.0',
            CURLOPT_HEADER => false,
        ]);

        $html = curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($html === false || $html === '') {
            return [
                'ok' => false,
                'http_code' => $httpCode ?: null,
                'error_message' => $error ?: 'Empty response body',
            ];
        }

        $found = $this->containsExpectedHiddenRef($html, $expectedKey);

        return [
            'ok' => $found,
            'http_code' => $httpCode ?: null,
            'error_message' => $found ? null : 'Expected hidden input ref key was not found.',
        ];
    }

    private function containsExpectedHiddenRef(string $html, string $expectedKey): bool
    {
        libxml_use_internal_errors(true);

        $dom = new \DOMDocument();
        $loaded = $dom->loadHTML($html, LIBXML_NOWARNING | LIBXML_NOERROR);
        if (!$loaded) {
            return false;
        }

        $xpath = new \DOMXPath($dom);
        $query = sprintf(
            '//input[translate(@type,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="hidden" and @ref="%s"]',
            htmlspecialchars($expectedKey, ENT_QUOTES)
        );

        if ($xpath->query($query)->length > 0) {
            return true;
        }

        // Fallback: some HTML may use data-ref instead of ref if you later choose valid HTML5.
        $queryDataRef = sprintf(
            '//input[translate(@type,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="hidden" and @data-ref="%s"]',
            htmlspecialchars($expectedKey, ENT_QUOTES)
        );

        return $xpath->query($queryDataRef)->length > 0;
    }
}
