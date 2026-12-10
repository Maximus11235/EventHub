<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Exceptions\EventHubApiException;
use App\Services\EventHubApiService;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('EventHub — Eventos Disponíveis')]
class EventCatalog extends Component
{
    #[Url(as: 'q', except: '')]
    public string $search = '';

    public array $events = [];
    public ?string $errorMessage = null;

    public function mount(EventHubApiService $api): void
    {
        $this->loadEvents($api);
    }

    public function updatedSearch(EventHubApiService $api): void
    {
        $this->loadEvents($api);
    }

    #[On('event-saved')]
    #[On('event-deleted')]
    public function loadEvents(EventHubApiService $api): void
    {
        $this->errorMessage = null;
        try {
            $this->events = $api->listActiveEvents($this->search);
        } catch (EventHubApiException $e) {
            $this->events = [];
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render()
    {
        return view('livewire.event-catalog', [
            'user' => session('eventhub_user'),
        ]);
    }
}
