<?php

namespace App\Services;

use App\Models\AdProviderSetting;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

class AdProviderSettings
{
    private const CACHE_KEY = 'ad_provider_settings.enabled';

    private const PROVIDERS = [
        'google_adsense' => 'Google AdSense',
        'adsterra' => 'Adsterra',
    ];

    public function all(): array
    {
        $enabled = $this->enabledProviders();
        $providers = [];

        foreach (self::PROVIDERS as $key => $label) {
            $providers[] = [
                'key' => $key,
                'label' => $label,
                'enabled' => $enabled[$key] ?? false,
            ];
        }

        return $providers;
    }

    public function enabled(string $provider): bool
    {
        return $this->enabledProviders()[$provider] ?? false;
    }

    public function enabledLabels(): array
    {
        $enabled = $this->enabledProviders();
        $labels = [];

        foreach (self::PROVIDERS as $key => $label) {
            if ($enabled[$key] ?? false) {
                $labels[] = $label;
            }
        }

        return $labels;
    }

    public function supports(string $provider): bool
    {
        return isset(self::PROVIDERS[$provider]);
    }

    public function label(string $provider): string
    {
        return self::PROVIDERS[$provider] ?? throw new InvalidArgumentException('Unknown advertising provider.');
    }

    public function setEnabled(string $provider, bool $enabled): void
    {
        if (! $this->supports($provider)) {
            throw new InvalidArgumentException('Unknown advertising provider.');
        }

        AdProviderSetting::updateOrCreate(
            ['provider' => $provider],
            ['enabled' => $enabled],
        );

        Cache::forget(self::CACHE_KEY);
    }

    private function enabledProviders(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addMinutes(5), static fn () => AdProviderSetting::query()
            ->pluck('enabled', 'provider')
            ->map(static fn ($enabled) => (bool) $enabled)
            ->all());
    }
}
