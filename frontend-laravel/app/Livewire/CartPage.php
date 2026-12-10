<?php

declare(strict_types=1);

namespace App\Livewire;

use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('EventHub — Carrinho')]
class CartPage extends Component
{
    public array $items = [];

    public function mount(): void
    {
        $this->items = session('eventhub_cart', []);
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
        session(['eventhub_cart' => $this->items]);
        $this->dispatch('cart-updated');
        $this->dispatch('notify', message: 'Item removido do carrinho.', type: 'info');
    }

    public function render()
    {
        $total = array_reduce(
            $this->items,
            static fn(float $acc, array $i): float => $acc + ((float) $i['preco'] * (int) $i['quantidade']),
            0.0
        );

        return view('livewire.cart-page', [
            'total' => $total,
        ]);
    }
}
