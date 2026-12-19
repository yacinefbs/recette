<?php

namespace App\Http\Controllers;

use App\Models\CarOwnershipUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CarOwnershipAccountController extends Controller
{
    public function index(Request $request)
    {
        $owner = $this->owner($request);

        return view('car-ownership.account', [
            'pageTitle' => 'Account & Privacy',
            'seo' => [
                'title' => 'Account & Privacy | Car Ownership Assistant | '.config('app.name'),
                'description' => 'Manage your private vehicle account and personal data.',
                'canonical' => route('car-ownership.account.index'),
                'robots' => 'noindex,nofollow',
            ],
            'owner' => $owner,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $owner = $this->owner($request);
        $vehicles = $owner->vehicles()
            ->with(['expenses', 'maintenanceSchedules', 'maintenanceRecords', 'fuelRecords'])
            ->get();
        $export = [
            'schema_version' => 1,
            'exported_at' => now()->toIso8601String(),
            'account' => ['name' => $owner->name, 'email' => $owner->email],
            'vehicles' => $vehicles->map(fn ($vehicle) => $vehicle->toArray())->values()->all(),
        ];
        $json = json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return response()->streamDownload(function () use ($json) {
            echo $json;
        }, 'car-ownership-data.json', [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function destroy(Request $request)
    {
        $owner = $this->owner($request);
        $data = $request->validate(['password' => ['required', 'string']]);

        if (! Hash::check($data['password'], $owner->password)) {
            throw ValidationException::withMessages(['password' => 'The password is incorrect.']);
        }

        DB::transaction(fn () => $owner->delete());
        Auth::guard('car_ownership')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('car-ownership.landing')->with('status', 'Your account and saved vehicle records have been deleted.');
    }

    private function owner(Request $request): CarOwnershipUser
    {
        $owner = $request->user('car_ownership');
        abort_unless($owner instanceof CarOwnershipUser, 401);

        return $owner;
    }
}
