<?php

namespace App\Console\Commands;

use App\Services\IndexNowService;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class SubmitIndexNowSitemap extends Command
{
    protected $signature = 'indexnow:submit-sitemap {--dry-run : List sitemap URLs without submitting them}';

    protected $description = 'Submit the public sitemap URLs to IndexNow';

    public function handle(IndexNowService $indexNow): int
    {
        if (! $indexNow->isEnabled() && ! $this->option('dry-run')) {
            $this->error('IndexNow submissions are disabled outside the production environment.');

            return self::FAILURE;
        }

        $sitemapUrl = rtrim((string) config('app.url'), '/').'/sitemap.xml';
        try {
            $response = Http::timeout(15)->get($sitemapUrl);
        } catch (ConnectionException $exception) {
            $this->error('Could not fetch the sitemap: '.$exception->getMessage());

            return self::FAILURE;
        }

        if (! $response->successful()) {
            $this->error('Sitemap request failed with HTTP '.$response->status().'.');

            return self::FAILURE;
        }

        $xml = simplexml_load_string($response->body(), \SimpleXMLElement::class, LIBXML_NONET);
        if (! $xml || $xml->getName() !== 'urlset') {
            $this->error('The sitemap response is not a valid URL set.');

            return self::FAILURE;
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
            $this->error('The sitemap contains no URLs to submit.');

            return self::FAILURE;
        }

        if ($this->option('dry-run')) {
            $this->info(count($urls).' sitemap URL(s) are ready for IndexNow.');

            return self::SUCCESS;
        }

        if (! $indexNow->submitUrls($urls)) {
            $this->error('IndexNow did not accept every sitemap URL batch. See the application log for details.');

            return self::FAILURE;
        }

        $this->info(count($urls).' sitemap URL(s) submitted to IndexNow.');

        return self::SUCCESS;
    }
}
