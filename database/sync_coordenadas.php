<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use EventHub\Database;

$pdo = Database::getConnection();
$events = $pdo->query('SELECT id, titulo, estabelecimento, endereco, estado, latitude, longitude FROM events')->fetchAll();

$stmtUpdate = $pdo->prepare('UPDATE events SET latitude = :lat, longitude = :lon WHERE id = :id');

foreach ($events as $ev) {
    $cleanStreet = preg_replace('/\b(s\/n|qd\.?\s*\w+|lt\.?\s*\w+|quadra\s*\w+|lote\s*\w+)\b/iu', '', (string) $ev['endereco']) ?? (string) $ev['endereco'];
    $cleanStreet = trim(explode(' - ', $cleanStreet)[0], " \t\n\r\0\x0B,");

    $queries = array_values(array_unique(array_filter([
        trim("{$ev['estabelecimento']}, {$ev['estado']}, Brasil", " ,"),
        trim("{$cleanStreet}, {$ev['estado']}, Brasil", " ,"),
        trim("{$ev['endereco']}, {$ev['estado']}, Brasil", " ,"),
        trim("{$ev['estado']}, Brasil", " ,"),
    ])));

    $resolved = null;
    foreach ($queries as $q) {
        $url = 'https://photon.komoot.io/api/?q=' . rawurlencode($q) . '&limit=1';
        $ctx = stream_context_create(['http' => ['timeout' => 4, 'header' => "User-Agent: EventHub/1.0\r\n"]]);
        $json = @file_get_contents($url, false, $ctx);
        if ($json !== false) {
            $data = json_decode($json, true);
            $coords = $data['features'][0]['geometry']['coordinates'] ?? null;
            if (is_array($coords) && count($coords) >= 2) {
                $lon = (float) $coords[0];
                $lat = (float) $coords[1];
                if ($lat >= -34.0 && $lat <= 5.5 && $lon >= -74.0 && $lon <= -34.0) {
                    $resolved = ['lat' => $lat, 'lon' => $lon];
                    break;
                }
            }
        }
    }

    if ($resolved !== null) {
        $stmtUpdate->execute([
            ':lat' => $resolved['lat'],
            ':lon' => $resolved['lon'],
            ':id'  => $ev['id'],
        ]);
        echo "[#{$ev['id']}] {$ev['titulo']} -> ({$resolved['lat']}, {$resolved['lon']})\n";
    } else {
        echo "[#{$ev['id']}] {$ev['titulo']} -> mantido ({$ev['latitude']}, {$ev['longitude']})\n";
    }
}
