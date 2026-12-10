<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Exceptions\EventHubApiException;
use App\Services\EventHubApiService;
use App\Support\QrSvgHelper;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('EventHub — Detalhes do Evento')]
class EventDetails extends Component
{
    public int $eventId;
    public ?array $event = null;
    public ?string $errorMessage = null;

    public int $selectedCategoryId = 0;
    public int $quantity = 1;
    public array $selectedSeats = [];

    public function mount(int $id, EventHubApiService $api): void
    {
        $this->eventId = $id;
        $this->loadEvent($api);
    }

    #[On('event-saved')]
    public function loadEvent(EventHubApiService $api): void
    {
        $this->errorMessage = null;
        try {
            $this->event = $api->getEvent($this->eventId);
            if ($this->selectedCategoryId === 0 && !empty($this->event['categorias'])) {
                $this->selectedCategoryId = (int) $this->event['categorias'][0]['id'];
            }
        } catch (EventHubApiException $e) {
            $this->event = null;
            $this->errorMessage = $e->getMessage();
        }
    }

    public function updatedQuantity(): void
    {
        $this->quantity = max(1, min(10, $this->quantity));
        if (count($this->selectedSeats) > $this->quantity) {
            $this->selectedSeats = array_slice($this->selectedSeats, 0, $this->quantity);
        }
    }

    public function toggleSeat(string $seatCode): void
    {
        if (!$this->event || empty($this->event['possui_assentos_numerados'])) {
            return;
        }

        $ocupados = $this->event['assentos_ocupados'] ?? [];
        if (in_array($seatCode, $ocupados, true)) {
            return;
        }

        if (in_array($seatCode, $this->selectedSeats, true)) {
            $this->selectedSeats = array_values(array_filter(
                $this->selectedSeats,
                static fn(string $s): bool => $s !== $seatCode
            ));
            return;
        }

        if (count($this->selectedSeats) >= $this->quantity) {
            $this->dispatch('notify', message: "Você já selecionou {$this->quantity} assento(s). Aumente a quantidade ou desmarque um assento.", type: 'warning');
            return;
        }

        $this->selectedSeats[] = $seatCode;
    }

    public function addToCart(): void
    {
        if (!$this->event) {
            return;
        }

        $user = session('eventhub_user');
        if ($user && ($user['perfil'] ?? '') !== 'cliente') {
            $this->dispatch('notify', message: 'Apenas contas com perfil Cliente podem adicionar ingressos ao carrinho.', type: 'warning');
            return;
        }

        $categorias = $this->event['categorias'] ?? [];
        $selectedCat = null;
        foreach ($categorias as $cat) {
            if ((int) $cat['id'] === $this->selectedCategoryId) {
                $selectedCat = $cat;
                break;
            }
        }

        if (!$selectedCat || (int) $selectedCat['quantidade_disponivel'] <= 0) {
            $this->dispatch('notify', message: 'Esta categoria está esgotada.', type: 'danger');
            return;
        }

        if ($this->quantity > (int) $selectedCat['quantidade_disponivel']) {
            $this->dispatch('notify', message: "Apenas {$selectedCat['quantidade_disponivel']} ingresso(s) disponível(is).", type: 'warning');
            return;
        }

        if (!empty($this->event['possui_assentos_numerados']) && count($this->selectedSeats) !== $this->quantity) {
            $this->dispatch('notify', message: "Selecione exatamente {$this->quantity} assento(s) no mapa antes de continuar.", type: 'warning');
            return;
        }

        $cart = session('eventhub_cart', []);
        foreach ($cart as $item) {
            if ((int) $item['event_id'] === (int) $this->event['id'] && !empty($item['assentos'])) {
                $overlap = array_intersect($item['assentos'], $this->selectedSeats);
                if (!empty($overlap)) {
                    $this->dispatch('notify', message: 'Um ou mais assentos selecionados já estão no seu carrinho.', type: 'warning');
                    return;
                }
            }
        }

        $cart[] = [
            'item_uid' => "{$this->event['id']}-{$selectedCat['id']}-" . uniqid(),
            'event_id' => (int) $this->event['id'],
            'categoria_id' => (int) $selectedCat['id'],
            'categoria_nome' => $selectedCat['nome'],
            'titulo' => $this->event['titulo'],
            'data' => $this->event['data_formatada'],
            'imagem' => $this->event['imagem'] ?? 'imagens/capaIngresso.jpg',
            'preco' => (float) $selectedCat['preco'],
            'quantidade' => $this->quantity,
            'assentos' => $this->selectedSeats,
        ];

        session(['eventhub_cart' => $cart]);
        $this->selectedSeats = [];
        $this->dispatch('cart-updated');
        $this->dispatch('notify', message: "{$this->quantity}x {$selectedCat['nome']} adicionado(s) ao carrinho!", type: 'success');
    }

    public function deleteOwnEvent(EventHubApiService $api)
    {
        $user = session('eventhub_user');
        if (!$user || !$this->event) {
            return null;
        }

        try {
            $api->deleteEvent((int) $this->event['id'], (int) $user['id']);
            $this->dispatch('notify', message: 'Evento excluído do banco de dados.', type: 'info');
            return $this->redirectRoute('advertiser.dashboard');
        } catch (EventHubApiException $e) {
            $this->dispatch('notify', message: $e->getMessage(), type: 'danger');
            return null;
        }
    }

    public function render()
    {
        $user = session('eventhub_user');
        $isOwner = $user && $this->event && ($user['perfil'] ?? '') === 'anunciante'
            && (int) $user['id'] === (int) $this->event['anunciante_id'];

        $selectedCat = null;
        if ($this->event) {
            foreach ($this->event['categorias'] ?? [] as $cat) {
                if ((int) $cat['id'] === $this->selectedCategoryId) {
                    $selectedCat = $cat;
                    break;
                }
            }
        }

        return view('livewire.event-details', [
            'isOwner' => $isOwner,
            'selectedCat' => $selectedCat,
            'minimapUrl' => $this->event
                ? QrSvgHelper::minimapUrl((float) $this->event['latitude'], (float) $this->event['longitude'])
                : '',
        ]);
    }
}
