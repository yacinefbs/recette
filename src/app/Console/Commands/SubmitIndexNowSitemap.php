<?php

namespace App\Console\Commands;

use App\Services\IndexNowService;
use App\Services\IndexNowSitemapService;
use Illuminate\Console\Command;
use RuntimeException;

class SubmitIndexNowSitemap extends Command
{
    protected $signature = 'indexnow:submit-sitemap {--dry-run : List sitemap URLs without submitting them}';

    protected $description = 'Submit public sitemap URLs individually to IndexNow';

    public function handle(IndexNowService $indexNow, IndexNowSitemapService $sitemap): int
    {
        if (! $indexNow->isEnabled() && ! $this->option('dry-run')) {
            $this->error('IndexNow submissions are disabled outside the production environment.');

            return self::FAILURE;
        }

        try {
            if ($this->option('dry-run')) {
                $urls = $sitemap->urls();
                $this->info(count($urls).' sitemap URL(s) are ready for individual IndexNow submissions.');

                return self::SUCCESS;
            }

            $count = $sitemap->submit();
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info($count.' sitemap URL(s) submitted individually to IndexNow.');

        return self::SUCCESS;
    }
}
