<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Exceptions\EventHubApiException;
use App\Services\EventHubApiService;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('EventHub — Finalizar Compra')]
class CheckoutPage extends Component
{
    public array $items = [];
    public string $metodoPagamento = 'PIX';
    public bool $useSavedCard = true;
    public string $cardNumber = '';
    public string $cardHolder = '';
    public string $cardExpiry = '';
    public string $cardCvv = '';
    public bool $saveCardForFuture = true;
    public ?array $confirmedOrder = null;

    public function mount(): void
    {
        $this->items = session('eventhub_cart', []);
        $user = session('eventhub_user');
        $this->useSavedCard = !empty($user['cartao']);
    }

    public function finalizeOrder(EventHubApiService $api)
    {
        $user = session('eventhub_user');
        if (!$user) {
            $this->dispatch('notify', message: 'Faça login como Cliente antes de finalizar a compra.', type: 'warning');
            return $this->redirectRoute('login');
        }

        if (($user['perfil'] ?? '') !== 'cliente') {
            $this->dispatch('notify', message: 'Apenas contas com perfil Cliente podem comprar ingressos.', type: 'danger');
            return null;
        }

        if (count($this->items) === 0) {
            $this->dispatch('notify', message: 'Seu carrinho está vazio.', type: 'warning');
            return null;
        }

        if ($this->metodoPagamento === 'CARTAO') {
            $hasSaved = !empty($user['cartao']) && $this->useSavedCard;
            if (!$hasSaved) {
                $cleanNum = preg_replace('/\s+/', '', $this->cardNumber);
                if (strlen((string) $cleanNum) < 13 || trim($this->cardHolder) === '' || trim($this->cardExpiry) === '' || strlen(trim($this->cardCvv)) < 3) {
                    $this->dispatch('notify', message: 'Preencha todos os dados do cartão de crédito.', type: 'warning');
                    return null;
                }
                if ($this->saveCardForFuture) {
                    try {
                        $resCard = $api->updateCard((int) $user['id'], [
                            'ultimos4' => substr((string) $cleanNum, -4),
                            'titular' => strtoupper(trim($this->cardHolder)),
                            'validade' => trim($this->cardExpiry),
                        ]);
                        if (!empty($resCard['user'])) {
                            session(['eventhub_user' => $resCard['user']]);
                        }
                    } catch (EventHubApiException) {
                    }
                }
            }
        }

        $payloadItems = array_map(static fn(array $item): array => [
            'event_id' => (int) $item['event_id'],
            'categoria_id' => (int) $item['categoria_id'],
            'quantidade' => (int) $item['quantidade'],
            'assentos' => $item['assentos'] ?? [],
        ], $this->items);

        try {
            $totalPago = array_reduce(
                $this->items,
                static fn(float $acc, array $i): float => $acc + ((float) $i['preco'] * (int) $i['quantidade']),
                0.0
            );

            $pedido = $api->checkout((int) $user['id'], $this->metodoPagamento, $payloadItems);
            session(['eventhub_cart' => []]);
            $this->items = [];
            $this->dispatch('cart-updated');

            $qtdEmitidos = count($pedido['bilhetes_emitidos'] ?? []);
            $codigo = (string) ($pedido['codigo_pedido'] ?? '');
            $valorTotal = (float) ($pedido['valor_total'] ?? $totalPago);

            $this->confirmedOrder = [
                'codigo_pedido' => $codigo,
                'metodo_pagamento' => $this->metodoPagamento === 'PIX' ? 'PIX Instantâneo' : 'Cartão de Crédito',
                'quantidade_ingressos' => $qtdEmitidos,
                'valor_total' => $valorTotal,
            ];

            $this->dispatch('notify', message: "Pagamento efetuado com sucesso! Pedido {$codigo}.", type: 'success');
            return null;
        } catch (EventHubApiException $e) {
            $this->dispatch('notify', message: $e->getMessage(), type: 'danger');
            return null;
        }
    }

    public function render()
    {
        $total = array_reduce(
            $this->items,
            static fn(float $acc, array $i): float => $acc + ((float) $i['preco'] * (int) $i['quantidade']),
            0.0
        );

        return view('livewire.checkout-page', [
            'user' => session('eventhub_user'),
            'total' => $total,
        ]);
    }
}
