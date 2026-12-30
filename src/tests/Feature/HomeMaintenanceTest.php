<?php

namespace Tests\Feature;

use App\Models\CarOwnershipUser;
use App\Models\HomeMaintenanceProperty;
use App\Models\HomeMaintenanceTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_home_maintenance_pages_are_available_and_only_public_pages_are_sitemapped(): void
    {
        foreach ([
            'home-maintenance.landing',
            'home-maintenance.checklist',
            'home-maintenance.seasonal',
            'home-maintenance.cost-calculator',
        ] as $routeName) {
            $this->get(route($routeName))->assertOk();
        }

        $this->get(route('home-maintenance.landing'))
            ->assertSee('home-maintenance-og.jpg')
            ->assertSee('<meta property="og:image:width" content="1200">', false)
            ->assertSee('<meta property="og:image:height" content="630">', false)
            ->assertSee('A calmer way to care for your home');

        $sitemap = $this->get('/sitemap.xml')->assertOk();
        $sitemap->assertSee(route('home-maintenance.landing'), false)
            ->assertSee(route('home-maintenance.checklist'), false)
            ->assertSee(route('home-maintenance.seasonal'), false)
            ->assertSee(route('home-maintenance.cost-calculator'), false)
            ->assertDontSee(route('home-maintenance.dashboard'), false);
    }

    public function test_seasonal_planner_applies_selected_climate_tasks(): void
    {
        $this->get(route('home-maintenance.seasonal', ['season' => 'fall', 'climate' => 'cold']))
            ->assertOk()
            ->assertSee('Fall checklist')
            ->assertSee('Disconnect and protect outdoor hoses before freezing weather.');
    }

    public function test_cost_calculator_uses_only_user_entered_amounts(): void
    {
        $this->post(route('home-maintenance.cost-calculator.calculate'), [
            'property_type' => 'single_family',
            'property_age' => 20,
            'home_size' => 1000,
            'home_size_unit' => 'sq ft',
            'condition' => 'good',
            'heating_cooling' => 'Heat pump',
            'roof_condition' => 'fair',
            'reserve_months' => 3,
            'annual_costs' => [
                'hvac' => 1200,
                'plumbing' => 300,
            ],
        ])
            ->assertOk()
            ->assertSee('1,500.00')
            ->assertSee('125.00')
            ->assertSee('1.50')
            ->assertSee('375.00')
            ->assertSee('Heat pump');
    }

    public function test_cost_calculator_requires_at_least_one_positive_cost(): void
    {
        $this->from(route('home-maintenance.cost-calculator'))
            ->post(route('home-maintenance.cost-calculator.calculate'), [
                'property_type' => 'apartment',
                'property_age' => 10,
                'home_size' => 800,
                'home_size_unit' => 'm²',
                'condition' => 'fair',
                'roof_condition' => 'unknown',
                'reserve_months' => 0,
                'annual_costs' => ['hvac' => 0, 'plumbing' => 0],
            ])
            ->assertRedirect(route('home-maintenance.cost-calculator'))
            ->assertSessionHasErrors('annual_costs');
    }

    public function test_dashboard_redirects_guests_to_shared_car_ownership_login_and_is_noindex(): void
    {
        $this->get(route('home-maintenance.dashboard'))
            ->assertRedirect(route('car-ownership.login'));

        $owner = $this->createOwner(verified: true);
        $this->actingAs($owner, 'car_ownership')
            ->get(route('home-maintenance.dashboard'))
            ->assertOk()
            ->assertSee('noindex,nofollow', false)
            ->assertDontSee('adsbygoogle');
    }

    public function test_verified_owner_can_manage_properties_and_maintenance_tasks(): void
    {
        $owner = $this->createOwner(verified: true);

        $this->actingAs($owner, 'car_ownership')
            ->post(route('home-maintenance.properties.store'), [
                'name' => 'Main home',
                'property_type' => 'single_family',
                'year_built' => 2005,
                'square_feet' => 1800,
                'floors' => 2,
                'bedrooms' => 3,
                'bathrooms' => 2.5,
                'ownership_type' => 'owner',
                'garage_available' => '1',
            ])
            ->assertRedirect(route('home-maintenance.dashboard'));

        $property = HomeMaintenanceProperty::where('owner_id', $owner->id)->firstOrFail();
        $this->actingAs($owner, 'car_ownership')
            ->post(route('home-maintenance.tasks.store'), [
                'property_id' => $property->id,
                'title' => 'Inspect the water heater',
                'category' => 'plumbing',
                'due_date' => today()->subDay()->toDateString(),
                'estimated_cost' => 75,
                'priority' => 'normal',
            ])
            ->assertRedirect(route('home-maintenance.dashboard'));

        $task = HomeMaintenanceTask::where('owner_id', $owner->id)->firstOrFail();
        $this->assertSame('pending', $task->status);

        $this->actingAs($owner, 'car_ownership')
            ->get(route('home-maintenance.dashboard'))
            ->assertOk()
            ->assertSee('Main home')
            ->assertSee('Inspect the water heater')
            ->assertSee('Overdue tasks')
            ->assertSee('Overdue');

        $this->actingAs($owner, 'car_ownership')
            ->patch(route('home-maintenance.tasks.update', $task), [
                'property_id' => $property->id,
                'title' => 'Inspect the water heater',
                'category' => 'plumbing',
                'due_date' => today()->subDay()->toDateString(),
                'completed_date' => today()->toDateString(),
                'estimated_cost' => 75,
                'priority' => 'normal',
            ])
            ->assertRedirect(route('home-maintenance.dashboard'));

        $this->assertSame('completed', $task->fresh()->status);
        $this->assertNotNull($task->fresh()->completed_at);
    }

    public function test_property_and_task_records_are_private_to_their_owner(): void
    {
        $owner = $this->createOwner(verified: true);
        $otherOwner = $this->createOwner('other-home@example.test', verified: true);
        $property = $owner->homeMaintenanceProperties()->create([
            'name' => 'Private home',
            'property_type' => 'single_family',
            'ownership_type' => 'owner',
        ]);
        $task = $owner->homeMaintenanceTasks()->create([
            'property_id' => $property->id,
            'title' => 'Private task',
            'category' => 'general',
        ]);

        $this->actingAs($otherOwner, 'car_ownership')
            ->get(route('home-maintenance.properties.edit', $property))
            ->assertNotFound();

        $this->actingAs($otherOwner, 'car_ownership')
            ->get(route('home-maintenance.tasks.edit', $task))
            ->assertNotFound();

        $this->actingAs($otherOwner, 'car_ownership')
            ->post(route('home-maintenance.tasks.store'), [
                'property_id' => $property->id,
                'title' => 'Unauthorized task',
                'category' => 'general',
                'priority' => 'normal',
            ])
            ->assertNotFound();
    }

    public function test_unverified_car_ownership_account_must_verify_before_using_dashboard(): void
    {
        $owner = $this->createOwner();

        $this->actingAs($owner, 'car_ownership')
            ->get(route('home-maintenance.dashboard'))
            ->assertRedirect(route('verification.notice'));
    }

    private function createOwner(string $email = 'home-owner@example.test', bool $verified = false): CarOwnershipUser
    {
        $owner = CarOwnershipUser::create([
            'name' => 'Home Owner',
            'email' => $email,
            'password' => 'A-secure-password-2026',
        ]);

        if ($verified) {
            $owner->forceFill(['email_verified_at' => now()])->save();
        }

        return $owner;
    }
}
