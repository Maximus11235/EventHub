<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Exceptions\EventHubApiException;
use App\Services\EventHubApiService;
use Livewire\Attributes\On;
use Livewire\Component;

class EventFormModal extends Component
{
    public bool $isOpen = false;
    public ?int $editingEventId = null;

    public string $titulo = '';
    public string $estabelecimento = '';
    public string $estado = '';
    public string $endereco = '';
    public float $latitude = -16.6869;
    public float $longitude = -49.2648;
    public string $data_evento = '';
    public int $capacidade_maxima = 100;
    public string $descricao = '';
    public string $validador_inicial = '';
    public bool $possui_assentos_numerados = false;
    public int $fileiras = 5;
    public int $colunas = 8;
    public string $imagem = '';
    public array $categorias = [];
    public ?string $apiError = null;

    #[On('open-event-form')]
    public function open(?int $eventId, EventHubApiService $api): void
    {
        $this->resetValidation();
        $this->apiError = null;
        $this->editingEventId = $eventId;

        if ($eventId !== null && $eventId > 0) {
            try {
                $ev = $api->getEvent($eventId);
                $this->titulo = (string) ($ev['titulo'] ?? '');
                $this->estabelecimento = (string) ($ev['estabelecimento'] ?? '');
                $this->estado = (string) ($ev['estado'] ?? '');
                $this->endereco = (string) ($ev['endereco'] ?? '');
                $this->latitude = (float) ($ev['latitude'] ?? -16.6869);
                $this->longitude = (float) ($ev['longitude'] ?? -49.2648);
                $rawDate = (string) ($ev['data_evento'] ?? '');
                $this->imagem = (string) ($event['imagem'] ?? '');
                $this->data_evento = strlen($rawDate) >= 16 ? substr($rawDate, 0, 16) : $rawDate;
                $this->capacidade_maxima = (int) ($ev['capacidade_maxima'] ?? 100);
                $this->descricao = (string) ($ev['descricao'] ?? '');
                $this->validador_inicial = '';
                $this->possui_assentos_numerados = (bool) ($ev['possui_assentos_numerados'] ?? false);
                $this->fileiras = max(1, (int) ($ev['fileiras'] ?? 5));
                $this->colunas = max(1, (int) ($ev['colunas'] ?? 8));

                $this->categorias = array_map(static fn(array $c): array => [
                    'id' => (int) $c['id'],
                    'nome' => (string) $c['nome'],
                    'preco' => (float) $c['preco'],
                    'quantidade_total' => (int) $c['quantidade_total'],
                ], $ev['categorias'] ?? []);
            } catch (EventHubApiException $e) {
                $this->dispatch('notify', message: $e->getMessage(), type: 'danger');
                return;
            }
        } else {
            $this->titulo = '';
            $this->estabelecimento = '';
            $this->estado = 'Goiânia, GO';
            $this->endereco = '';
            $this->latitude = -16.6869;
            $this->longitude = -49.2648;
            $this->data_evento = now()->addDays(15)->format('Y-m-d\TH:i');
            $this->capacidade_maxima = 100;
            $this->descricao = '';
            $this->validador_inicial = '';
            $this->possui_assentos_numerados = false;
            $this->fileiras = 5;
            $this->colunas = 8;
            $this->categorias = [
                ['id' => null, 'nome' => 'Pista Padrão', 'preco' => 100.00, 'quantidade_total' => 50],
            ];
        }

        $this->isOpen = true;
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->editingEventId = null;
        $this->apiError = null;
        $this->imagem = '';
    }

    public function addCategory(): void
    {
        $this->categorias[] = [
            'id' => null,
            'nome' => '',
            'preco' => 50.00,
            'quantidade_total' => 20,
        ];
    }

    public function removeCategory(int $index): void
    {
        if (count($this->categorias) <= 1) {
            $this->apiError = 'O evento precisa ter pelo menos uma categoria de ingresso.';
            return;
        }
        unset($this->categorias[$index]);
        $this->categorias = array_values($this->categorias);
    }

    public function save(EventHubApiService $api): void
    {
        $this->apiError = null;
        $user = session('eventhub_user');


        if (!$user || ($user['perfil'] ?? '') !== 'anunciante') {
            $this->apiError = 'Apenas anunciantes autenticados podem salvar eventos.';
            return;
        }

        $this->validate([
            'titulo' => 'required|string|min:3|max:180',
            'estabelecimento' => 'required|string|min:2|max:150',
            'estado' => 'required|string|min:2|max:80',
            'endereco' => 'required|string|min:3|max:255',
            'data_evento' => 'required|string',
            'capacidade_maxima' => 'required|integer|min:1',
            'categorias' => 'required|array|min:1',
            'categorias.*.nome' => 'required|string|min:2',
            'categorias.*.preco' => 'required|numeric|min:0',
            'categorias.*.quantidade_total' => 'required|integer|min:1',
        ]);

        $formattedDate = str_contains($this->data_evento, 'T')
            ? str_replace('T', ' ', $this->data_evento) . ':00'
            : $this->data_evento;

        $categoriasPayload = array_map(static fn(array $c): array => [
            'id' => $c['id'] ?? null,
            'nome' => trim((string) $c['nome']),
            'preco' => (float) $c['preco'],
            'quantidade_total' => (int) $c['quantidade_total'],
            'quantidade_disponivel' => (int) $c['quantidade_total'],
        ], $this->categorias);

        $payload = [
            'titulo' => trim($this->titulo),
            'estabelecimento' => trim($this->estabelecimento),
            'estado' => trim($this->estado),
            'endereco' => trim($this->endereco),
            'latitude' => (float) $this->latitude,
            'longitude' => (float) $this->longitude,
            'data_evento' => $formattedDate,
            'imagem' => trim($this->imagem),
            'capacidade_maxima' => (int) $this->capacidade_maxima,
            'possui_assentos_numerados' => $this->possui_assentos_numerados,
            'fileiras' => $this->possui_assentos_numerados ? max(1, (int) $this->fileiras) : 0,
            'colunas' => $this->possui_assentos_numerados ? max(1, (int) $this->colunas) : 0,
            'descricao' => trim($this->descricao),
            'categorias' => $categoriasPayload,
            'validadores' => trim($this->validador_inicial) !== '' ? [trim($this->validador_inicial)] : [],
        ];

        try {
            if ($this->editingEventId !== null) {
                $updated = $api->updateEvent($this->editingEventId, (int) $user['id'], $payload);
                $this->dispatch('notify', message: 'Evento atualizado no MySQL com sucesso!', type: 'success');
                $this->dispatch('event-saved', eventId: $updated['id'] ?? $this->editingEventId);
            } else {
                $created = $api->createEvent((int) $user['id'], $payload);
                $this->dispatch('notify', message: 'Novo evento publicado no MySQL!', type: 'success');
                $this->dispatch('event-saved', eventId: $created['id'] ?? null);
            }

            $this->close();
        } catch (EventHubApiException $e) {
            $this->apiError = $e->getMessage();
        }
    }

    public function render()
    {
        return view('livewire.event-form-modal');
    }
}
