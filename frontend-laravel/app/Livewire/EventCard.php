<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Exceptions\EventHubApiException;
use App\Services\EventHubApiService;
use Livewire\Component;

class EventCard extends Component
{
    public array $event = [];
    public bool $manageMode = false;
    public string $validatorInput = '';

    public function mount(array $event, bool $manageMode = false): void
    {
        $this->event = $event;
        $this->manageMode = $manageMode;
    }

    public function openEdit(): void
    {
        $this->dispatch('open-event-form', eventId: (int) $this->event['id']);
    }

    public function deleteEvent(EventHubApiService $api): void
    {
        $user = session('eventhub_user');
        if (!$user || ($user['perfil'] ?? '') !== 'anunciante') {
            $this->dispatch('notify', message: 'Apenas anunciantes autenticados podem excluir eventos.', type: 'danger');
            return;
        }

        try {
            $api->deleteEvent((int) $this->event['id'], (int) $user['id']);
            $this->dispatch('notify', message: "Evento '{$this->event['titulo']}' excluído com sucesso!", type: 'info');
            $this->dispatch('event-deleted');
        } catch (EventHubApiException $e) {
            $this->dispatch('notify', message: $e->getMessage(), type: 'danger');
        }
    }

    public function linkValidator(EventHubApiService $api): void
    {
        $user = session('eventhub_user');
        if (!$user || trim($this->validatorInput) === '') {
            return;
        }

        try {
            $updated = $api->assignValidator((int) $this->event['id'], (int) $user['id'], trim($this->validatorInput));
            $this->event = $updated;
            $this->validatorInput = '';
            $this->dispatch('notify', message: 'Validador vinculado ao evento!', type: 'success');
        } catch (EventHubApiException $e) {
            $this->dispatch('notify', message: $e->getMessage(), type: 'danger');
        }
    }

    public function unlinkValidator(int $validadorId, EventHubApiService $api): void
    {
        $user = session('eventhub_user');
        if (!$user) {
            return;
        }

        try {
            $updated = $api->removeValidator((int) $this->event['id'], (int) $user['id'], $validadorId);
            $this->event = $updated;
            $this->dispatch('notify', message: 'Validador desvinculado do evento.', type: 'info');
        } catch (EventHubApiException $e) {
            $this->dispatch('notify', message: $e->getMessage(), type: 'danger');
        }
    }

    public function render()
    {
        return view('livewire.event-card');
    }
}
