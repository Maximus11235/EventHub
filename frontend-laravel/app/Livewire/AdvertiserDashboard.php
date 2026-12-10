<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Exceptions\EventHubApiException;
use App\Services\EventHubApiService;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('EventHub — Painel do Anunciante')]
class AdvertiserDashboard extends Component
{
    public array $events = [];
    public ?string $errorMessage = null;

    public function mount(EventHubApiService $api): void
    {
        $this->loadEvents($api);
    }

    #[On('event-saved')]
    #[On('event-deleted')]
    public function loadEvents(EventHubApiService $api): void
    {
        $user = session('eventhub_user');
        if (!$user || ($user['perfil'] ?? '') !== 'anunciante') {
            $this->events = [];
            return;
        }

        $this->errorMessage = null;
        try {
            $this->events = $api->listAdvertiserEvents((int) $user['id']);
        } catch (EventHubApiException $e) {
            $this->events = [];
            $this->errorMessage = $e->getMessage();
        }
    }

    public function openCreateModal(): void
    {
        $this->dispatch('open-event-form', eventId: null);
    }

    public function render()
    {
        return view('livewire.advertiser-dashboard', [
            'user' => session('eventhub_user'),
        ]);
    }
}
