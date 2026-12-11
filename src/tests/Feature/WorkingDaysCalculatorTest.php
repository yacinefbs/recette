<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WorkingDaysCalculatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'array']);
    }

    public function test_calculator_page_has_seo_controls_and_is_in_discovery_surfaces(): void
    {
        $url = route('tools.working-days-calculator');
        $this->get($url)
            ->assertOk()
            ->assertSee('Carbon Footprint Calculator')
            ->assertSee('Working Days Calculator – Free Business Days Calculator', false)
            ->assertSee('<link rel="canonical" href="'.$url.'">', false)
            ->assertSee('<meta property="og:image" content="'.asset('assets/images/social/working-days-calculator-og.jpg').'">', false)
            ->assertSee('<meta property="og:image:width" content="1200">', false)
            ->assertSee('<meta property="og:image:height" content="630">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
            ->assertSee('working-days-calculator.js', false)
            ->assertSee('Working days between dates')
            ->assertSee('Custom holidays')
            ->assertSee('name="weekends[]" value="6" checked', false)
            ->assertSee('name="weekends[]" value="7" checked', false)
            ->assertSee(route('holidays.show', ['country' => 'usa', 'year' => now()->year]));

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('<loc>'.$url.'</loc>', false)
            ->assertSee('<loc>'.route('holidays.show', ['country' => 'usa', 'year' => now()->year]).'</loc>', false);
        $this->get('/llms.txt')->assertOk()->assertSee($url);
        $this->get(route('tools.converter'))->assertOk()->assertSee($url);
        $this->get($url.'?country=CA')->assertOk()->assertSee('value="CA" selected', false);
    }

    public function test_country_year_holiday_pages_render_only_with_provider_data(): void
    {
        Http::fake([
            'date.nager.at/api/v3/PublicHolidays/2027/US' => Http::response([
                ['date' => '2027-01-01', 'name' => "New Year's Day", 'localName' => "New Year's Day", 'global' => true, 'counties' => null, 'types' => ['Public']],
            ]),
        ]);

        $this->get(route('holidays.show', ['country' => 'usa', 'year' => 2027]))
            ->assertOk()
            ->assertSee('<title>Public Holidays in United States 2027 – Dates &amp; Calendar | ', false)
            ->assertSee('<link rel="canonical" href="'.route('holidays.show', ['country' => 'usa', 'year' => 2027]).'">', false)
            ->assertSee("New Year's Day")
            ->assertSee('Friday')
            ->assertSee(route('tools.working-days-calculator', ['country' => 'US']));
    }

    public function test_countries_endpoint_returns_provider_data_and_caches_it(): void
    {
        Http::fake([
            'date.nager.at/api/v3/AvailableCountries' => Http::response([
                ['countryCode' => 'US', 'name' => 'United States'],
            ]),
        ]);

        $this->getJson(route('working-days.countries'))
            ->assertOk()
            ->assertJsonPath('data.0.countryCode', 'US');
        $this->getJson(route('working-days.countries'))->assertOk();

        Http::assertSentCount(1);
    }

    public function test_calculation_excludes_weekends_and_public_holidays_without_double_counting(): void
    {
        Http::fake([
            'date.nager.at/api/v3/PublicHolidays/2027/US' => Http::response([
                ['date' => '2027-01-01', 'name' => "New Year's Day", 'localName' => "New Year's Day", 'global' => true, 'counties' => null, 'types' => ['Public']],
                ['date' => '2027-01-02', 'name' => 'Weekend observance', 'localName' => 'Weekend observance', 'global' => true, 'counties' => null, 'types' => ['Public']],
            ]),
        ]);

        $this->postJson(route('working-days.calculate'), [
            'start_date' => '2027-01-01',
            'end_date' => '2027-01-07',
            'country' => 'US',
            'weekends' => [6, 7],
            'include_start_date' => true,
            'include_end_date' => true,
            'exclude_public_holidays' => true,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.calendar_days', 7)
            ->assertJsonPath('data.weekend_days', 2)
            ->assertJsonPath('data.public_holidays', 1)
            ->assertJsonPath('data.working_days', 4)
            ->assertJsonCount(2, 'data.calendar_holidays')
            ->assertJsonPath('data.holiday_data_available', true);
    }

    public function test_holiday_provider_failure_is_reported_instead_of_claiming_exact_data(): void
    {
        Http::fake(['date.nager.at/*' => Http::response([], 503)]);

        $this->postJson(route('working-days.calculate'), [
            'start_date' => '2027-01-04',
            'end_date' => '2027-01-08',
            'country' => 'US',
            'weekends' => [6, 7],
        ])->assertOk()
            ->assertJsonPath('data.working_days', 5)
            ->assertJsonPath('data.holiday_data_available', false)
            ->assertJsonPath('data.public_holidays', 0)
            ->assertJsonPath('data.warnings.0', 'Public holiday data is unavailable for this country and year. Public holidays were not verified, so the result may not be exact.');
    }

    public function test_add_operation_excludes_start_date_by_default_and_respects_custom_holidays(): void
    {
        Http::fake([
            'date.nager.at/api/v3/PublicHolidays/2026/US' => Http::response([]),
        ]);

        $this->postJson(route('working-days.add'), [
            'start_date' => '2026-12-14',
            'days' => 5,
            'country' => 'US',
            'weekends' => [6, 7],
            'custom_holidays' => '2026-12-16',
        ])->assertOk()
            ->assertJsonPath('data.target_date', '2026-12-22')
            ->assertJsonPath('data.include_start_date', false)
            ->assertJsonPath('data.working_days', 5)
            ->assertJsonPath('data.weekend_days', 2)
            ->assertJsonPath('data.public_holidays', 1);
    }

    public function test_invalid_dates_custom_holidays_and_excessive_ranges_are_rejected(): void
    {
        $this->postJson(route('working-days.calculate'), [
            'start_date' => '2027-02-30',
            'end_date' => '2027-03-01',
            'country' => 'US',
            'weekends' => [6, 7],
            'custom_holidays' => 'not-a-date',
        ])->assertUnprocessable();

        $this->postJson(route('working-days.calculate'), [
            'start_date' => '2000-01-01',
            'end_date' => '2011-01-01',
            'country' => 'US',
            'weekends' => [6, 7],
        ])->assertUnprocessable();
    }

    public function test_region_holidays_are_filtered_to_global_and_selected_region(): void
    {
        Cache::flush();
        Http::fake([
            'date.nager.at/api/v3/PublicHolidays/2027/US' => Http::response([
                ['date' => '2027-01-01', 'name' => 'National', 'localName' => 'National', 'global' => true, 'counties' => null, 'types' => ['Public']],
                ['date' => '2027-02-01', 'name' => 'California Day', 'localName' => 'California Day', 'global' => false, 'counties' => ['US-CA'], 'types' => ['Public']],
                ['date' => '2027-03-01', 'name' => 'New York Day', 'localName' => 'New York Day', 'global' => false, 'counties' => ['US-NY'], 'types' => ['Public']],
            ]),
        ]);

        $this->getJson('/api/holidays/US/2027?region=US-CA')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.1.name', 'California Day')
            ->assertJsonPath('regions.0', 'US-CA');
    }
}
