<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Exceptions\EventHubApiException;
use App\Services\EventHubApiService;
use App\Support\QrSvgHelper;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('EventHub — Passe Digital QR')]
class TicketPass extends Component
{
    public ?array $ticket = null;
    public ?string $errorMessage = null;

    public function mount(int $id, EventHubApiService $api): void
    {
        $user = session('eventhub_user');
        if (!$user) {
            return;
        }

        try {
            $res = $api->listClientTickets((int) $user['id']);
            foreach ($res['ativos'] ?? [] as $t) {
                if ((int) $t['id'] === $id) {
                    $t['qr_svg_uri'] = QrSvgHelper::dataUri((string) $t['codigo_qr']);
                    $t['minimap_url'] = QrSvgHelper::minimapUrl(
                        (float) ($t['evento_latitude'] ?? -16.6869),
                        (float) ($t['evento_longitude'] ?? -49.2648)
                    );
                    $this->ticket = $t;
                    break;
                }
            }
        } catch (EventHubApiException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render()
    {
        return view('livewire.ticket-pass');
    }
}
