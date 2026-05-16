<?php
namespace SiteWatcher;

final class SiteList
{
    public static function load(string $file): array
    {
        if (!is_readable($file)) {
            throw new \RuntimeException("Sites file is not readable: {$file}");
        }

        $sites = [];
        $handle = fopen($file, 'rb');
        while (($row = fgetcsv($handle)) !== false) {
            if (!$row || count($row) < 2) {
                continue;
            }

            $url = trim($row[0]);
            $key = trim($row[1]);
            $label = isset($row[2]) ? trim($row[2]) : null;

            if ($url === '' || str_starts_with($url, '#')) {
                continue;
            }

            if (!filter_var($url, FILTER_VALIDATE_URL)) {
                throw new \RuntimeException("Invalid URL in sites file: {$url}");
            }

            if (!preg_match('/^[a-fA-F0-9-]{36}$/', $key)) {
                throw new \RuntimeException("Invalid 36-character reference key for {$url}: {$key}");
            }

            $sites[] = [
                'url' => $url,
                'expected_ref_key' => $key,
                'label' => $label ?: $url,
            ];
        }
        fclose($handle);

        return $sites;
    }
}
