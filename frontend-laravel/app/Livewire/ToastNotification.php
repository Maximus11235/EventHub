<?php

declare(strict_types=1);

namespace App\Livewire;

use Livewire\Attributes\On;
use Livewire\Component;

class ToastNotification extends Component
{
    public bool $visible = false;
    public string $message = '';
    public string $type = 'info';

    #[On('notify')]
    public function show(string $message, string $type = 'info'): void
    {
        $this->message = $message;
        $this->type = $type;
        $this->visible = true;
    }

    public function dismiss(): void
    {
        $this->visible = false;
    }

    public function render()
    {
        return view('livewire.toast-notification');
    }
}
