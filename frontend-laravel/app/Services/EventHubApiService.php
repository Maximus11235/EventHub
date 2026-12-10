<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\EventHubApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class EventHubApiService
{
    private function client(): PendingRequest
    {
        return Http::baseUrl((string) config('services.eventhub.api_url'))
            ->acceptJson()
            ->asJson()
            ->timeout(10);
    }

    private function unwrap(Response $response): array
    {
        $payload = $response->json();
        if (!is_array($payload)) {
            $payload = [];
        }

        if ($response->failed()) {
            $message = (string) ($payload['message'] ?? "Erro HTTP {$response->status()} ao consultar a API EventHub.");
            $code = (string) ($payload['error'] ?? 'API_ERROR');
            throw new EventHubApiException($message, $response->status(), $code);
        }

        return $payload;
    }

    private function execute(callable $callback): array
    {
        try {
            /** @var Response $response */
            $response = $callback($this->client());
            return $this->unwrap($response);
        } catch (ConnectionException) {
            throw new EventHubApiException(
                'Não foi possível conectar à API EventHub (porta 8000). Verifique se o servidor PHP da API está rodando.',
                503,
                'CONNECTION_ERROR'
            );
        }
    }

    public function login(string $identifier, string $senha): array
    {
        return $this->execute(fn(PendingRequest $http) => $http->post('/auth.php', [
            'action' => 'login',
            'identifier' => $identifier,
            'senha' => $senha,
        ]));
    }

    public function register(array $data): array
    {
        return $this->execute(fn(PendingRequest $http) => $http->post('/auth.php', array_merge(
            ['action' => 'register'],
            $data
        )));
    }

    public function updateProfile(int $userId, array $data): array
    {
        return $this->execute(fn(PendingRequest $http) => $http->put('/users.php', array_merge(
            ['scope' => 'profile', 'id' => $userId],
            $data
        )));
    }

    public function updateCard(int $userId, ?array $cartao): array
    {
        return $this->execute(fn(PendingRequest $http) => $http->put('/users.php', [
            'scope' => 'card',
            'id' => $userId,
            'cartao' => $cartao,
        ]));
    }

    public function listActiveEvents(?string $query = null): array
    {
        $params = ($query !== null && trim($query) !== '') ? ['q' => trim($query)] : [];
        $res = $this->execute(fn(PendingRequest $http) => $http->get('/events.php', $params));
        return $res['data'] ?? [];
    }

    public function getEvent(int $eventId): array
    {
        $res = $this->execute(fn(PendingRequest $http) => $http->get('/events.php', ['id' => $eventId]));
        return $res['data'] ?? [];
    }

    public function listAdvertiserEvents(int $anuncianteId): array
    {
        $res = $this->execute(fn(PendingRequest $http) => $http->get('/events.php', ['anunciante_id' => $anuncianteId]));
        return $res['data'] ?? [];
    }

    public function createEvent(int $anuncianteId, array $payload): array
    {
        $res = $this->execute(fn(PendingRequest $http) => $http->post('/events.php', array_merge(
            ['action' => 'create', 'anunciante_id' => $anuncianteId],
            $payload
        )));
        return $res['data'] ?? [];
    }

    public function updateEvent(int $eventId, int $anuncianteId, array $payload): array
    {
        $res = $this->execute(fn(PendingRequest $http) => $http->put("/events.php?id={$eventId}", array_merge(
            ['id' => $eventId, 'anunciante_id' => $anuncianteId],
            $payload
        )));
        return $res['data'] ?? [];
    }

    public function deleteEvent(int $eventId, int $anuncianteId): bool
    {
        $res = $this->execute(fn(PendingRequest $http) => $http->delete('/events.php', [
            'id' => $eventId,
            'anunciante_id' => $anuncianteId,
        ]));
        return (bool) ($res['deleted'] ?? false);
    }

    public function assignValidator(int $eventId, int $anuncianteId, string $validador): array
    {
        $res = $this->execute(fn(PendingRequest $http) => $http->post('/events.php', [
            'action' => 'assign_validator',
            'event_id' => $eventId,
            'anunciante_id' => $anuncianteId,
            'validador' => $validador,
        ]));
        return $res['data'] ?? [];
    }

    public function removeValidator(int $eventId, int $anuncianteId, int $validadorId): array
    {
        $res = $this->execute(fn(PendingRequest $http) => $http->delete('/events.php', [
            'id' => $eventId,
            'anunciante_id' => $anuncianteId,
            'validador_id' => $validadorId,
        ]));
        return $res['data'] ?? [];
    }

    public function checkout(int $clienteId, string $metodoPagamento, array $items): array
    {
        $res = $this->execute(fn(PendingRequest $http) => $http->post('/orders.php', [
            'cliente_id' => $clienteId,
            'metodo_pagamento' => $metodoPagamento,
            'items' => $items,
        ]));
        return $res['data'] ?? [];
    }

    public function listClientTickets(int $clienteId): array
    {
        return $this->execute(fn(PendingRequest $http) => $http->get('/tickets.php', [
            'cliente_id' => $clienteId,
        ]));
    }

    public function inspectQr(int $validadorId, string $qrCode): array
    {
        return $this->execute(fn(PendingRequest $http) => $http->get('/validate.php', [
            'validador_id' => $validadorId,
            'qr' => $qrCode,
        ]));
    }

    public function confirmQrCheckIn(int $validadorId, string $codigoQr): array
    {
        return $this->execute(fn(PendingRequest $http) => $http->post('/validate.php', [
            'validador_id' => $validadorId,
            'codigo_qr' => $codigoQr,
        ]));
    }

    public function listPortariaTickets(int $validadorId): array
    {
        $res = $this->execute(fn(PendingRequest $http) => $http->get('/validate.php', [
            'validador_id' => $validadorId,
            'list' => 1,
        ]));
        return $res['data'] ?? [];
    }
}
