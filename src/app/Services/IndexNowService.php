<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class IndexNowService
{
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
        foreach ($validUrls as $url) {
            if ($this->wasSubmitted($url)) {
                continue;
            }

            try {
                $response = Http::timeout(10)->get(config('services.indexnow.endpoint'), [
                    'url' => $url,
                    'key' => $key,
                    'keyLocation' => $siteUrl.'/'.$keyFile,
                ]);
            } catch (ConnectionException $exception) {
                Log::warning('IndexNow request could not reach the endpoint.', [
                    'message' => $exception->getMessage(),
                ]);
                $allSubmitted = false;

                continue;
            }

            if (! $response->successful()) {
                Log::warning('IndexNow rejected a URL submission.', [
                    'status' => $response->status(),
                    'url' => $url,
                ]);
                $allSubmitted = false;

                continue;
            }

            $this->markSubmitted($url);
        }

        return $allSubmitted;
    }

    public function submitUrl(string $url): bool
    {
        return $this->submitUrls([$url]);
    }

    public function wasSubmitted(string $url): bool
    {
        if (! Schema::hasTable('indexnow_submissions')) {
            return false;
        }

        return DB::table('indexnow_submissions')->where('url_hash', hash('sha256', $url))->exists();
    }

    public function submittedUrlHashes(array $urls): array
    {
        if (! Schema::hasTable('indexnow_submissions') || $urls === []) {
            return [];
        }

        $hashes = array_map(fn (string $url) => hash('sha256', $url), $urls);

        return DB::table('indexnow_submissions')
            ->whereIn('url_hash', $hashes)
            ->pluck('url_hash')
            ->all();
    }

    public function markSubmitted(string $url): void
    {
        if (! Schema::hasTable('indexnow_submissions')) {
            return;
        }

        DB::table('indexnow_submissions')->updateOrInsert(
            ['url_hash' => hash('sha256', $url)],
            [
                'url' => $url,
                'submitted_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        );
    }
}
