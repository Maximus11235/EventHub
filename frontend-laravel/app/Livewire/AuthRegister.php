<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Exceptions\EventHubApiException;
use App\Services\EventHubApiService;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('EventHub — Criar Conta')]
class AuthRegister extends Component
{
    public string $perfil = 'cliente';
    public string $nome_usuario = '';
    public string $nome_completo = '';
    public string $email = '';
    public string $documento = '';
    public string $telefone = '';
    public string $senha = '';
    public string $confirmar_senha = '';
    public ?string $errorMessage = null;

    public function submit(EventHubApiService $api)
    {
        $this->errorMessage = null;

        if ($this->senha !== $this->confirmar_senha) {
            $this->errorMessage = 'As senhas digitadas não coincidem.';
            return null;
        }

        try {
            $res = $api->register([
                'perfil' => $this->perfil,
                'nome_usuario' => trim($this->nome_usuario),
                'nome_completo' => trim($this->nome_completo),
                'email' => trim($this->email),
                'documento' => trim($this->documento),
                'telefone' => trim($this->telefone),
                'senha' => $this->senha,
            ]);

            $user = $res['user'] ?? [];
            session(['eventhub_user' => $user]);
            $this->dispatch('auth-changed');
            $this->dispatch('notify', message: 'Conta criada e salva no MySQL!', type: 'success');

            $perfil = $user['perfil'] ?? 'cliente';
            if ($perfil === 'anunciante') {
                return $this->redirectRoute('advertiser.dashboard');
            }
            if ($perfil === 'validador') {
                return $this->redirectRoute('validator.scanner');
            }
            return $this->redirectRoute('home');
        } catch (EventHubApiException $e) {
            $this->errorMessage = $e->getMessage();
            return null;
        }
    }

    public function render()
    {
        return view('livewire.auth-register');
    }
}
