<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Exceptions\EventHubApiException;
use App\Services\EventHubApiService;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('EventHub — Portaria QR')]
class ValidatorScanner extends Component
{
    public string $qrCodeInput = '';
    public ?array $inspectionResult = null;
    public array $authorizedTickets = [];

    public function mount(EventHubApiService $api): void
    {
        $this->loadTickets($api);
    }

    public function loadTickets(EventHubApiService $api): void
    {
        $user = session('eventhub_user');
        if (!$user || ($user['perfil'] ?? '') !== 'validador') {
            $this->authorizedTickets = [];
            return;
        }

        try {
            $this->authorizedTickets = $api->listPortariaTickets((int) $user['id']);
        } catch (EventHubApiException) {
            $this->authorizedTickets = [];
        }
    }

    public function inspect(?string $code, EventHubApiService $api): void
    {
        $user = session('eventhub_user');
        if (!$user || ($user['perfil'] ?? '') !== 'validador') {
            return;
        }

        $target = trim($code ?? $this->qrCodeInput);
        if ($target === '') {
            $this->dispatch('notify', message: 'Digite ou selecione um código QR.', type: 'warning');
            return;
        }

        $this->qrCodeInput = $target;

        try {
            $this->inspectionResult = $api->inspectQr((int) $user['id'], $target);
        } catch (EventHubApiException $e) {
            $this->dispatch('notify', message: $e->getMessage(), type: 'danger');
        }
    }

    public function confirmCheckIn(EventHubApiService $api): void
    {
        $user = session('eventhub_user');
        $code = (string) ($this->inspectionResult['ticket']['codigo_qr'] ?? $this->qrCodeInput);

        if (!$user || trim($code) === '') {
            return;
        }

        try {
            $this->inspectionResult = $api->confirmQrCheckIn((int) $user['id'], $code);
            $this->dispatch('notify', message: 'Check-in confirmado e registrado no MySQL!', type: 'success');
            $this->loadTickets($api);
        } catch (EventHubApiException $e) {
            $this->dispatch('notify', message: $e->getMessage(), type: 'danger');
        }
    }

    public function render()
    {
        return view('livewire.validator-scanner', [
            'user' => session('eventhub_user'),
        ]);
    }
}
