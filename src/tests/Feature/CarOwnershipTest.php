<?php

namespace Tests\Feature;

use App\Models\CarOwnershipUser;
use App\Models\CarOwnershipVehicle;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CarOwnershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_registration_uses_a_separate_account_guard(): void
    {
        Notification::fake();

        $this->get(route('car-ownership.register'))
            ->assertOk()
            ->assertSee('Create your account');

        $this->post(route('car-ownership.register.submit'), [
            'name' => 'Taylor Driver',
            'email' => 'taylor@example.test',
            'password' => 'A-secure-password-2026',
            'password_confirmation' => 'A-secure-password-2026',
        ])->assertRedirect(route('verification.notice'));

        $owner = CarOwnershipUser::where('email', 'taylor@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($owner, 'car_ownership');
        $this->assertGuest('web');
        $this->assertNotSame($owner->getAuthIdentifier(), auth()->id());
        Notification::assertSentTo($owner, VerifyEmail::class);
    }

    public function test_car_ownership_login_does_not_grant_social_admin_access(): void
    {
        $owner = CarOwnershipUser::create([
            'name' => 'Taylor Driver',
            'email' => 'taylor@example.test',
            'password' => 'A-secure-password-2026',
        ]);

        $this->actingAs($owner, 'car_ownership')
            ->get('/social-admin')
            ->assertRedirect(route('social.login'));

        $this->assertGuest('web');
        $this->assertAuthenticatedAs($owner, 'car_ownership');
    }

    public function test_verified_owner_can_find_and_use_sign_out_from_dashboard(): void
    {
        $owner = CarOwnershipUser::create([
            'name' => 'Taylor Driver',
            'email' => 'taylor@example.test',
            'password' => 'A-secure-password-2026',
        ]);
        $owner->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($owner, 'car_ownership')
            ->get(route('car-ownership.dashboard'))
            ->assertOk()
            ->assertSee('Sign out');

        $this->post(route('car-ownership.logout'))
            ->assertRedirect(route('car-ownership.landing'));

        $this->assertGuest('car_ownership');
    }

    public function test_dashboard_summarizes_ownership_costs_and_recent_vehicle_activity(): void
    {
        $owner = CarOwnershipUser::create([
            'name' => 'Dashboard Owner',
            'email' => 'dashboard-owner@example.test',
            'password' => 'A-secure-password-2026',
        ]);
        $owner->forceFill(['email_verified_at' => now()])->save();
        $vehicle = CarOwnershipVehicle::create([
            'owner_id' => $owner->id,
            'make' => 'Toyota',
            'model' => 'Prius',
            'year' => 2020,
            'fuel_type' => 'hybrid',
            'current_mileage' => 20000,
            'purchase_mileage' => 10000,
            'purchase_price' => 10000,
        ]);
        $vehicle->expenses()->create([
            'category' => 'maintenance',
            'amount' => 500,
            'occurred_on' => today()->toDateString(),
            'source' => 'manual',
        ]);
        $vehicle->maintenanceRecords()->create([
            'task_name' => 'Oil change',
            'service_date' => today()->toDateString(),
            'cost' => 125,
        ]);

        $this->actingAs($owner, 'car_ownership')
            ->get(route('car-ownership.dashboard'))
            ->assertOk()
            ->assertSee('$10,500.00')
            ->assertSee('$1.05')
            ->assertSee('Recent transactions')
            ->assertSee('Maintenance history')
            ->assertSee('Oil change')
            ->assertSee('Overview');
    }

    public function test_vehicle_records_are_private_to_their_owner(): void
    {
        $owner = CarOwnershipUser::create([
            'name' => 'Vehicle Owner',
            'email' => 'owner@example.test',
            'password' => 'A-secure-password-2026',
        ]);
        $owner->forceFill(['email_verified_at' => now()])->save();
        $otherOwner = CarOwnershipUser::create([
            'name' => 'Other Owner',
            'email' => 'other@example.test',
            'password' => 'A-secure-password-2026',
        ]);
        $otherOwner->forceFill(['email_verified_at' => now()])->save();
        $vehicle = CarOwnershipVehicle::create([
            'owner_id' => $owner->id,
            'make' => 'Toyota',
            'model' => 'Camry',
            'year' => 2022,
            'fuel_type' => 'gasoline',
            'current_mileage' => 24000,
        ]);

        $this->actingAs($otherOwner, 'car_ownership')
            ->get(route('car-ownership.vehicles.show', $vehicle))
            ->assertNotFound();
    }

    public function test_public_tco_calculator_uses_costs_without_adding_loan_principal_twice(): void
    {
        $this->get(route('car-ownership.landing'))
            ->assertOk()
            ->assertSee('<meta property="og:image" content="'.asset('assets/images/social/car-ownership-assistant-og.jpg').'">', false);

        $this->get(route('car-ownership.cost-calculator'))
            ->assertOk()
            ->assertSee('Car Ownership Cost Calculator');

        $this->post(route('car-ownership.cost-calculator.calculate'), [
            'purchase_price' => 25000,
            'financing_interest' => 1000,
            'fuel_cost' => 2000,
            'maintenance_cost' => 500,
            'insurance_cost' => 1200,
            'repairs_cost' => 100,
            'registration_cost' => 200,
            'other_cost' => 0,
            'resale_value' => 15000,
            'miles_driven' => 10000,
            'months_owned' => 12,
        ])
            ->assertOk()
            ->assertSee('$15,000.00')
            ->assertSee('$1.50');
    }

    public function test_fuel_transactions_are_saved_as_linked_expenses_and_update_vehicle_mileage(): void
    {
        $owner = CarOwnershipUser::create([
            'name' => 'Fuel Owner',
            'email' => 'fuel-owner@example.test',
            'password' => 'A-secure-password-2026',
        ]);
        $owner->forceFill(['email_verified_at' => now()])->save();
        $vehicle = CarOwnershipVehicle::create([
            'owner_id' => $owner->id,
            'make' => 'Honda',
            'model' => 'Civic',
            'year' => 2020,
            'fuel_type' => 'gasoline',
            'current_mileage' => 12000,
        ]);

        $this->actingAs($owner, 'car_ownership')
            ->post(route('car-ownership.vehicles.fuel.store', $vehicle), [
                'fuel_type' => 'gasoline',
                'filled_on' => today()->toDateString(),
                'mileage' => 12100,
                'quantity' => 8,
                'quantity_unit' => 'gallons',
                'price_per_unit' => 3.5,
                'full_tank' => '1',
                'station' => 'Example Station',
            ])
            ->assertRedirect(route('car-ownership.vehicles.fuel.index', $vehicle));

        $this->assertDatabaseHas('car_ownership_fuel_records', [
            'vehicle_id' => $vehicle->id,
            'quantity_unit' => 'gallons',
            'total_cost' => 28,
        ]);
        $this->assertDatabaseHas('car_ownership_expenses', [
            'vehicle_id' => $vehicle->id,
            'category' => 'fuel',
            'amount' => 28,
            'source' => 'fuel_tracker',
        ]);
        $this->assertSame(12100, $vehicle->fresh()->current_mileage);
    }

    public function test_account_export_is_downloadable_and_account_deletion_cascades_records(): void
    {
        $owner = CarOwnershipUser::create([
            'name' => 'Account Owner',
            'email' => 'account-owner@example.test',
            'password' => 'A-secure-password-2026',
        ]);
        $owner->forceFill(['email_verified_at' => now()])->save();
        $vehicle = CarOwnershipVehicle::create([
            'owner_id' => $owner->id,
            'make' => 'Ford',
            'model' => 'Focus',
            'year' => 2019,
            'fuel_type' => 'gasoline',
            'current_mileage' => 50000,
        ]);
        $vehicle->expenses()->create([
            'category' => 'maintenance',
            'amount' => 100,
            'occurred_on' => today()->toDateString(),
            'source' => 'manual',
        ]);

        $this->actingAs($owner, 'car_ownership')
            ->get(route('car-ownership.account.export'))
            ->assertDownload('car-ownership-data.json');

        $this->actingAs($owner, 'car_ownership')
            ->delete(route('car-ownership.account.destroy'), ['password' => 'A-secure-password-2026'])
            ->assertRedirect(route('car-ownership.landing'));

        $this->assertDatabaseMissing('car_ownership_users', ['id' => $owner->id]);
        $this->assertDatabaseMissing('car_ownership_vehicles', ['id' => $vehicle->id]);
        $this->assertDatabaseMissing('car_ownership_expenses', ['vehicle_id' => $vehicle->id]);
    }

    public function test_vehicle_dashboard_shows_cost_rates_only_when_required_data_exists(): void
    {
        $owner = CarOwnershipUser::create([
            'name' => 'Cost Owner',
            'email' => 'cost-owner@example.test',
            'password' => 'A-secure-password-2026',
        ]);
        $owner->forceFill(['email_verified_at' => now()])->save();
        $vehicle = CarOwnershipVehicle::create([
            'owner_id' => $owner->id,
            'make' => 'Toyota',
            'model' => 'Prius',
            'year' => 2020,
            'fuel_type' => 'hybrid',
            'current_mileage' => 20000,
            'purchase_date' => today()->subMonths(12),
            'purchase_price' => 10000,
            'purchase_mileage' => 10000,
        ]);
        $vehicle->expenses()->create([
            'category' => 'maintenance',
            'amount' => 1000,
            'occurred_on' => today()->toDateString(),
            'source' => 'manual',
        ]);

        $this->actingAs($owner, 'car_ownership')
            ->get(route('car-ownership.vehicles.show', $vehicle))
            ->assertOk()
            ->assertSee('$11,000.00')
            ->assertSee('$916.67 / $11,000.00')
            ->assertSee('$1.10')
            ->assertSee('Expenses this month:')
            ->assertSee('Expenses this year:')
            ->assertSee('$1,000.00');
    }
}
