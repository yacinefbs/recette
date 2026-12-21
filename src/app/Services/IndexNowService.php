<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class IndexNowService
{
    private const MAX_URLS_PER_REQUEST = 10000;

    public function isEnabled(): bool
    {
        return (bool) config('services.indexnow.enabled');
    }

    public function submitUrls(array $urls): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        $keyFile = (string) config('services.indexnow.key_file');
        $keyPath = public_path($keyFile);
        if (basename($keyFile) !== $keyFile || ! is_readable($keyPath)) {
            Log::warning('IndexNow key file is missing or unreadable.', ['key_file' => $keyFile]);

            return false;
        }

        $keyContents = file_get_contents($keyPath);
        if ($keyContents === false) {
            Log::warning('IndexNow key file could not be read.', ['key_file' => $keyFile]);

            return false;
        }

        $key = trim($keyContents);
        if (! preg_match('/^[A-Za-z0-9]{8,128}$/', $key)) {
            Log::warning('IndexNow key file has an invalid key format.', ['key_file' => $keyFile]);

            return false;
        }

        $siteUrl = rtrim((string) config('app.url'), '/');
        $host = parse_url($siteUrl, PHP_URL_HOST);
        $scheme = parse_url($siteUrl, PHP_URL_SCHEME);
        if (! $host || $scheme !== 'https') {
            Log::warning('IndexNow requires APP_URL to use the canonical HTTPS host.');

            return false;
        }

        $validUrls = [];
        $invalidUrlCount = 0;
        foreach ($urls as $url) {
            if (! is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false
                || strtolower((string) parse_url($url, PHP_URL_HOST)) !== strtolower($host)
                || parse_url($url, PHP_URL_SCHEME) !== $scheme) {
                $invalidUrlCount++;

                continue;
            }

            $validUrls[] = $url;
        }

        $validUrls = array_values(array_unique($validUrls));
        if ($invalidUrlCount > 0) {
            Log::warning('IndexNow skipped URLs outside the canonical host.', ['count' => $invalidUrlCount]);
        }
        if ($validUrls === []) {
            return $urls === [];
        }

        $allSubmitted = true;
        foreach (array_chunk($validUrls, self::MAX_URLS_PER_REQUEST) as $urlBatch) {
            try {
                $response = Http::timeout(10)->post(config('services.indexnow.endpoint'), [
                    'host' => $host,
                    'key' => $key,
                    'keyLocation' => $siteUrl.'/'.$keyFile,
                    'urlList' => $urlBatch,
                ]);
            } catch (ConnectionException $exception) {
                Log::warning('IndexNow request could not reach the endpoint.', [
                    'message' => $exception->getMessage(),
                    'url_count' => count($urlBatch),
                ]);
                $allSubmitted = false;

                continue;
            }

            if (! $response->successful()) {
                Log::warning('IndexNow rejected a URL submission batch.', [
                    'status' => $response->status(),
                    'url_count' => count($urlBatch),
                ]);
                $allSubmitted = false;
            }
        }

        return $allSubmitted;
    }
}
