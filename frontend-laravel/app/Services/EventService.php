<?php

declare(strict_types=1);

namespace App\Services;

class EventService
{
    public function __construct(
        private readonly EventHubApiService $api
    ) {}

    public function saveEvent(int $anuncianteId, array $formData, ?int $editingEventId = null): array
    {
        $rawDate = (string) ($formData['data_evento'] ?? '');
        $formattedDate = str_contains($rawDate, 'T')
            ? str_replace('T', ' ', $rawDate) . ':00'
            : $rawDate;

        $hasNumberedSeats = (bool) ($formData['possui_assentos_numerados'] ?? false);
        $categoriasPayload = array_map(static fn(array $c): array => [
            'id' => $c['id'] ?? null,
            'nome' => trim((string) $c['nome']),
            'preco' => (float) $c['preco'],
            'quantidade_total' => (int) $c['quantidade_total'],
            'quantidade_disponivel' => (int) $c['quantidade_total'],
        ], $formData['categorias'] ?? []);

        $validadorInicial = trim((string) ($formData['validador_inicial'] ?? ''));

        $payload = [
            'titulo' => trim((string) ($formData['titulo'] ?? '')),
            'estabelecimento' => trim((string) ($formData['estabelecimento'] ?? '')),
            'estado' => trim((string) ($formData['estado'] ?? '')),
            'endereco' => trim((string) ($formData['endereco'] ?? '')),
            'latitude' => (float) ($formData['latitude'] ?? -16.6869),
            'longitude' => (float) ($formData['longitude'] ?? -49.2648),
            'data_evento' => $formattedDate,
            'imagem' => trim((string) ($formData['imagem'] ?? '')),
            'capacidade_maxima' => (int) ($formData['capacidade_maxima'] ?? 0),
            'possui_assentos_numerados' => $hasNumberedSeats,
            'fileiras' => $hasNumberedSeats ? max(1, (int) ($formData['fileiras'] ?? 5)) : 0,
            'colunas' => $hasNumberedSeats ? max(1, (int) ($formData['colunas'] ?? 8)) : 0,
            'descricao' => trim((string) ($formData['descricao'] ?? '')),
            'categorias' => $categoriasPayload,
            'validadores' => $validadorInicial !== '' ? [$validadorInicial] : [],
        ];

        return $editingEventId !== null
            ? $this->api->updateEvent($editingEventId, $anuncianteId, $payload)
            : $this->api->createEvent($anuncianteId, $payload);
    }
}