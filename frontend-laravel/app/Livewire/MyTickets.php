<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Exceptions\EventHubApiException;
use App\Services\EventHubApiService;
use App\Support\QrSvgHelper;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('EventHub — Meus Ingressos')]
class MyTickets extends Component
{
    public array $tickets = [];
    public int $expiredCount = 0;
    public ?string $errorMessage = null;

    public function mount(EventHubApiService $api): void
    {
        $user = session('eventhub_user');
        if (!$user) {
            return;
        }

        try {
            $res = $api->listClientTickets((int) $user['id']);
            $this->tickets = array_map(static function (array $t): array {
                $t['qr_svg_uri'] = QrSvgHelper::dataUri((string) $t['codigo_qr']);
                return $t;
            }, $res['ativos'] ?? []);
            $this->expiredCount = (int) ($res['expirados_count'] ?? 0);
        } catch (EventHubApiException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render()
    {
        return view('livewire.my-tickets', [
            'user' => session('eventhub_user'),
        ]);
    }
}
