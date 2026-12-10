<?php

declare(strict_types=1);

namespace App\Livewire;

use Livewire\Attributes\On;
use Livewire\Component;

class Navbar extends Component
{
    public ?array $user = null;
    public int $cartCount = 0;
    public bool $mobileOpen = false;

    public function mount(): void
    {
        $this->refreshState();
    }

    #[On('auth-changed')]
    #[On('cart-updated')]
    public function refreshState(): void
    {
        $this->user = session('eventhub_user');
        $cart = session('eventhub_cart', []);
        $this->cartCount = array_reduce(
            $cart,
            static fn(int $acc, array $item): int => $acc + (int) ($item['quantidade'] ?? 0),
            0
        );
    }

    public function toggleMobile(): void
    {
        $this->mobileOpen = !$this->mobileOpen;
    }

    public function render()
    {
        return view('livewire.navbar');
    }
}
