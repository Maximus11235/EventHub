<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Exceptions\EventHubApiException;
use App\Services\EventHubApiService;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('EventHub — Entrar')]
class AuthLogin extends Component
{
    public string $identifier = '';
    public string $senha = '';
    public ?string $errorMessage = null;

    public function submit(EventHubApiService $api)
    {
        $this->errorMessage = null;
        try {
            $res = $api->login(trim($this->identifier), $this->senha);
            return $this->completeLogin($res['user'] ?? []);
        } catch (EventHubApiException $e) {
            $this->errorMessage = $e->getMessage();
            return null;
        }
    }

    public function quickLogin(string $email, EventHubApiService $api)
    {
        $this->errorMessage = null;
        try {
            $res = $api->login($email, '1234');
            return $this->completeLogin($res['user'] ?? []);
        } catch (EventHubApiException $e) {
            $this->errorMessage = $e->getMessage();
            return null;
        }
    }

    private function completeLogin(array $user)
    {
        session(['eventhub_user' => $user]);
        $this->dispatch('auth-changed');
        $this->dispatch('notify', message: "Bem-vindo, {$user['nome_completo']}!", type: 'success');

        $perfil = $user['perfil'] ?? 'cliente';
        if ($perfil === 'anunciante') {
            return $this->redirectRoute('advertiser.dashboard');
        }
        if ($perfil === 'validador') {
            return $this->redirectRoute('validator.scanner');
        }
        return $this->redirectRoute('home');
    }

    public function render()
    {
        return view('livewire.auth-login');
    }
}
