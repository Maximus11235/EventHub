<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Exceptions\EventHubApiException;
use App\Services\EventHubApiService;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('EventHub — Minha Conta')]
class AccountSettings extends Component
{
    public string $nome_usuario = '';
    public string $nome_completo = '';
    public string $email = '';
    public string $documento = '';
    public string $telefone = '';
    public string $senha = '';

    public string $cardNumber = '';
    public string $cardHolder = '';
    public string $cardExpiry = '';

    public function mount(): void
    {
        $user = session('eventhub_user');
        if (!$user) {
            return;
        }

        $this->nome_usuario = (string) ($user['nome_usuario'] ?? '');
        $this->nome_completo = (string) ($user['nome_completo'] ?? '');
        $this->email = (string) ($user['email'] ?? '');
        $this->documento = (string) ($user['documento'] ?? $user['cpf'] ?? '');
        $this->telefone = (string) ($user['telefone'] ?? '');
    }

    public function saveProfile(EventHubApiService $api): void
    {
        $user = session('eventhub_user');
        if (!$user) {
            return;
        }

        try {
            $res = $api->updateProfile((int) $user['id'], [
                'nome_usuario' => trim($this->nome_usuario),
                'nome_completo' => trim($this->nome_completo),
                'email' => trim($this->email),
                'documento' => trim($this->documento),
                'telefone' => trim($this->telefone),
                'senha' => $this->senha,
            ]);
            if (!empty($res['user'])) {
                session(['eventhub_user' => $res['user']]);
            }
            $this->senha = '';
            $this->dispatch('auth-changed');
            $this->dispatch('notify', message: 'Perfil atualizado no MySQL com sucesso!', type: 'success');
        } catch (EventHubApiException $e) {
            $this->dispatch('notify', message: $e->getMessage(), type: 'danger');
        }
    }

    public function saveCard(EventHubApiService $api): void
    {
        $user = session('eventhub_user');
        if (!$user) {
            return;
        }

        $cleanNum = preg_replace('/\s+/', '', $this->cardNumber);
        if (strlen((string) $cleanNum) < 13 || trim($this->cardHolder) === '' || trim($this->cardExpiry) === '') {
            $this->dispatch('notify', message: 'Informe número, titular e validade do cartão.', type: 'warning');
            return;
        }

        try {
            $res = $api->updateCard((int) $user['id'], [
                'ultimos4' => substr((string) $cleanNum, -4),
                'titular' => strtoupper(trim($this->cardHolder)),
                'validade' => trim($this->cardExpiry),
            ]);
            if (!empty($res['user'])) {
                session(['eventhub_user' => $res['user']]);
            }
            $this->cardNumber = '';
            $this->cardHolder = '';
            $this->cardExpiry = '';
            $this->dispatch('notify', message: 'Cartão salvo na conta!', type: 'success');
        } catch (EventHubApiException $e) {
            $this->dispatch('notify', message: $e->getMessage(), type: 'danger');
        }
    }

    public function removeCard(EventHubApiService $api): void
    {
        $user = session('eventhub_user');
        if (!$user) {
            return;
        }

        try {
            $res = $api->updateCard((int) $user['id'], null);
            if (!empty($res['user'])) {
                session(['eventhub_user' => $res['user']]);
            }
            $this->dispatch('notify', message: 'Cartão removido da conta.', type: 'info');
        } catch (EventHubApiException $e) {
            $this->dispatch('notify', message: $e->getMessage(), type: 'danger');
        }
    }

    public function logout()
    {
        session()->forget(['eventhub_user', 'eventhub_cart']);
        $this->dispatch('auth-changed');
        $this->dispatch('cart-updated');
        return $this->redirectRoute('login');
    }

    public function render()
    {
        return view('livewire.account-settings', [
            'user' => session('eventhub_user'),
        ]);
    }
}
