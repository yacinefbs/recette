<?php

namespace App\Services\CarOwnership;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class NhtsaVinDecoder
{
    /**
     * @return array{make?:string,model?:string,year?:int,trim?:string,engine_type?:string,fuel_type?:string,transmission?:string}
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function decode(string $vin): array
    {
        $response = Http::acceptJson()
            ->timeout(10)
            ->get('https://vpic.nhtsa.dot.gov/api/vehicles/DecodeVinValuesExtended/'.rawurlencode($vin), [
                'format' => 'json',
            ])
            ->throw();

        $values = $response->json('Results.0');
        if (! is_array($values)) {
            throw new InvalidArgumentException('No vehicle specifications were returned. Enter the details manually.');
        }

        $decoded = array_filter([
            'make' => trim((string) ($values['Make'] ?? '')),
            'model' => trim((string) ($values['Model'] ?? '')),
            'year' => is_numeric($values['ModelYear'] ?? null) ? (int) $values['ModelYear'] : null,
            'trim' => trim((string) ($values['Trim'] ?? '')),
            'engine_type' => trim((string) ($values['EngineConfiguration'] ?? '')),
            'fuel_type' => $this->fuelType((string) ($values['FuelTypePrimary'] ?? '')),
            'transmission' => trim((string) ($values['TransmissionStyle'] ?? '')),
        ], fn ($value) => $value !== null && $value !== '');

        if (! count(array_intersect(['make', 'model', 'year'], array_keys($decoded)))) {
            throw new InvalidArgumentException('The VIN returned no usable vehicle specifications. Enter the details manually.');
        }

        return $decoded;
    }

    private function fuelType(string $value): ?string
    {
        $fuel = strtolower(trim($value));
        if ($fuel === '') {
            return null;
        }
        if (str_contains($fuel, 'plug') && str_contains($fuel, 'hybrid')) {
            return 'plug_in_hybrid';
        }
        if (str_contains($fuel, 'hybrid')) {
            return 'hybrid';
        }
        if (str_contains($fuel, 'electric')) {
            return 'electric';
        }
        if (str_contains($fuel, 'diesel')) {
            return 'diesel';
        }
        if (str_contains($fuel, 'gasoline') || str_contains($fuel, 'gas')) {
            return 'gasoline';
        }

        return 'other';
    }
}
