<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class IndexNowSitemapService
{
    public const MAX_URLS_PER_RUN = 100;

    public function __construct(private readonly IndexNowService $indexNow) {}

    public function urls(): array
    {
        $sitemapUrl = rtrim((string) config('app.url'), '/').'/sitemap.xml';
        try {
            $response = Http::timeout(15)->get($sitemapUrl);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Could not fetch the sitemap: '.$exception->getMessage(), previous: $exception);
        }

        if (! $response->successful()) {
            throw new RuntimeException('Sitemap request failed with HTTP '.$response->status().'.');
        }

        $xml = simplexml_load_string($response->body(), \SimpleXMLElement::class, LIBXML_NONET);
        if (! $xml || $xml->getName() !== 'urlset') {
            throw new RuntimeException('The sitemap response is not a valid URL set.');
        }

        $xml->registerXPathNamespace('sm', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $locations = $xml->xpath('//sm:url/sm:loc');
        $urls = [];
        foreach ($locations ?: [] as $location) {
            $url = trim((string) $location);
            if ($url !== '') {
                $urls[] = $url;
            }
        }

        if ($urls === []) {
            throw new RuntimeException('The sitemap contains no URLs to submit.');
        }

        return $urls;
    }

    public function submit(): int
    {
        if (! $this->indexNow->isEnabled()) {
            throw new RuntimeException('IndexNow submissions are disabled outside the production environment.');
        }

        $urls = $this->urls();
        $pendingUrls = [];
        foreach ($urls as $url) {
            if ($this->indexNow->wasSubmitted($url)) {
                continue;
            }

            $pendingUrls[] = $url;
            if (count($pendingUrls) >= self::MAX_URLS_PER_RUN) {
                break;
            }
        }

        $submitted = 0;
        foreach ($pendingUrls as $url) {
            if (! $this->indexNow->submitUrl($url)) {
                throw new RuntimeException('IndexNow rejected or could not reach one sitemap URL. Already submitted URLs were skipped; retry later.');
            }

            $submitted++;
        }

        return $submitted;
    }
}
