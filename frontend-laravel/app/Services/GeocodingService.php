<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

class GeocodingService
{
    /**
     * @return array{latitude: float, longitude: float, resolved: bool}
     */
    public function resolveCoordinates(string $estabelecimento, string $endereco, string $estado): array
    {
        $cidade = trim(explode(',', $estado)[0]);
        $cep = null;
        if (preg_match('/\b(\d{5})-?(\d{3})\b/', $endereco, $m)) {
            $cep = $m[1] . '-' . $m[2];
        }

        $ruaLimpa = preg_replace('/\b\d{5}-?\d{3}\b/', '', $endereco) ?? $endereco;
        $ruaLimpa = explode(' - ', $ruaLimpa)[0];
        $ruaLimpa = trim($ruaLimpa, " \t\n\r\0\x0B,");

        $queries = array_values(array_unique(array_filter([
            $estabelecimento !== '' && $cidade !== '' ? "{$estabelecimento}, {$cidade}, Brasil" : '',
            $ruaLimpa !== '' && $cidade !== '' ? "{$ruaLimpa}, {$cidade}, Brasil" : '',
            $estabelecimento !== '' ? "{$estabelecimento}, Brasil" : '',
            $ruaLimpa !== '' && $estado !== '' ? "{$ruaLimpa}, {$estado}, Brasil" : '',
        ])));

        foreach ($queries as $query) {
            $coords = $this->queryNominatimFreeText($query) ?? $this->queryPhoton($query);
            if ($coords !== null) {
                return [
                    'latitude' => $coords['latitude'],
                    'longitude' => $coords['longitude'],
                    'resolved' => true,
                ];
            }
        }

        if ($cep !== null) {
            $coords = $this->queryNominatimPostalCode($cep);
            if ($coords !== null) {
                return [
                    'latitude' => $coords['latitude'],
                    'longitude' => $coords['longitude'],
                    'resolved' => true,
                ];
            }
        }

        if ($estado !== '') {
            $coords = $this->queryNominatimFreeText("{$estado}, Brasil") ?? $this->queryPhoton("{$estado}, Brasil");
            if ($coords !== null) {
                return [
                    'latitude' => $coords['latitude'],
                    'longitude' => $coords['longitude'],
                    'resolved' => true,
                ];
            }
        }

        return [
            'latitude' => -16.6869,
            'longitude' => -49.2648,
            'resolved' => false,
        ];
    }

    private function queryNominatimFreeText(string $query): ?array
    {
        try {
            $url = 'https://' . 'nominatim.openstreetmap.org/search';
            $response = Http::timeout(5)
                ->withHeaders([
                    'User-Agent' => 'EventHubAcademicApp/1.0 (suporte@eventhub.local)',
                    'Accept-Language' => 'pt-BR,pt;q=0.9',
                ])
                ->get($url, [
                    'q' => $query,
                    'format' => 'json',
                    'limit' => 1,
                    'countrycodes' => 'br',
                ]);

            if ($response->successful()) {
                $results = $response->json();
                if (is_array($results) && isset($results[0]['lat'], $results[0]['lon'])) {
                    $lat = (float) $results[0]['lat'];
                    $lon = (float) $results[0]['lon'];
                    if ($this->isInsideBrazil($lat, $lon)) {
                        return ['latitude' => $lat, 'longitude' => $lon];
                    }
                }
            }
        } catch (Throwable) {
        }

        return null;
    }

    private function queryNominatimPostalCode(string $cep): ?array
    {
        try {
            $url = 'https://' . 'nominatim.openstreetmap.org/search';
            $response = Http::timeout(5)
                ->withHeaders([
                    'User-Agent' => 'EventHubAcademicApp/1.0 (suporte@eventhub.local)',
                    'Accept-Language' => 'pt-BR,pt;q=0.9',
                ])
                ->get($url, [
                    'postalcode' => $cep,
                    'country' => 'Brazil',
                    'format' => 'json',
                    'limit' => 1,
                ]);

            if ($response->successful()) {
                $results = $response->json();
                if (is_array($results) && isset($results[0]['lat'], $results[0]['lon'])) {
                    $lat = (float) $results[0]['lat'];
                    $lon = (float) $results[0]['lon'];
                    if ($this->isInsideBrazil($lat, $lon)) {
                        return ['latitude' => $lat, 'longitude' => $lon];
                    }
                }
            }
        } catch (Throwable) {
        }

        return null;
    }

    private function queryPhoton(string $query): ?array
    {
        try {
            $url = 'https://' . 'photon.komoot.io/api/';
            $response = Http::timeout(5)
                ->withHeaders(['User-Agent' => 'EventHubAcademicApp/1.0'])
                ->get($url, [
                    'q' => $query,
                    'limit' => 1,
                ]);

            if ($response->successful()) {
                $coords = $response->json('features.0.geometry.coordinates');
                if (is_array($coords) && count($coords) >= 2) {
                    $lon = (float) $coords[0];
                    $lat = (float) $coords[1];
                    if ($this->isInsideBrazil($lat, $lon)) {
                        return ['latitude' => $lat, 'longitude' => $lon];
                    }
                }
            }
        } catch (Throwable) {
        }

        return null;
    }

    private function isInsideBrazil(float $lat, float $lon): bool
    {
        return $lat >= -34.0 && $lat <= 5.5 && $lon >= -74.0 && $lon <= -34.0;
    }
}
