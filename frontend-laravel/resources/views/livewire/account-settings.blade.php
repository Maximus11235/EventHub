<main class="account-main">
    @if(!$user)
        <div class="role-guard-alert">
            Você não está autenticado. <a href="{{ route('login') }}">Ir para Login</a>.
        </div>
    @else
        <section class="account-card">
            <div class="account-card-header">
                <div>
                    <h2>{{ $user['nome_usuario'] }}</h2>
                    <span class="badge-pill">Perfil: {{ strtoupper($user['perfil']) }}</span>
                </div>
            </div>

            <form class="stacked-form" wire:submit="saveProfile">
                <div class="form-grid-2">
                    <div class="form-field">
                        <label>Nome de Usuário</label>
                        <input type="text" wire:model="nome_usuario" required>
                    </div>
                    <div class="form-field">
                        <label>Nome Completo</label>
                        <input type="text" wire:model="nome_completo" required>
                    </div>
                    <div class="form-field">
                        <label>E-mail</label>
                        <input type="email" wire:model="email" required>
                    </div>
                    <div class="form-field">
                        <label>CPF / CNPJ</label>
                        <input type="text" maxlength="18" wire:model="documento" required>
                    </div>
                    <div class="form-field">
                        <label>Telefone</label>
                        <input type="tel" wire:model="telefone">
                    </div>
                    <div class="form-field">
                        <label>Nova Senha (opcional)</label>
                        <input type="password" wire:model="senha" placeholder="Deixe em branco para manter">
                    </div>
                </div>

                <button type="submit" class="btn-primary" wire:loading.attr="disabled">Salvar Alterações</button>
            </form>
        </section>

        @if(($user['perfil'] ?? '') === 'cliente')
            <section class="account-card">
                <div class="account-card-header">
                    <h2>Cartão de Crédito Salvo</h2>
                    @if(!empty($user['cartao']))
                        <button type="button" class="btn-danger-outline" wire:click="removeCard">Remover cartão</button>
                    @endif
                </div>

                <p class="saved-card-status">
                    @if(!empty($user['cartao']))
                        Cartão ativo: •••• {{ $user['cartao']['ultimos4'] }} — Titular: {{ $user['cartao']['titular'] }} (Validade: {{ $user['cartao']['validade'] }})
                    @else
                        Nenhum cartão cadastrado no momento.
                    @endif
                </p>

                <form class="stacked-form" wire:submit="saveCard">
                    <div class="form-grid-2">
                        <div class="form-field">
                            <label>Número do Cartão</label>
                            <input type="text" maxlength="19" wire:model="cardNumber" placeholder="0000 0000 0000 0000" required>
                        </div>
                        <div class="form-field">
                            <label>Titular</label>
                            <input type="text" wire:model="cardHolder" placeholder="Nome como impresso" required>
                        </div>
                        <div class="form-field">
                            <label>Validade</label>
                            <input type="text" maxlength="5" wire:model="cardExpiry" placeholder="12/30" required>
                        </div>
                    </div>
                    <button type="submit" class="btn-secondary">Salvar Cartão</button>
                </form>
            </section>
        @endif

        <section class="account-card">
            <div class="lw-card-actions">
                @if(($user['perfil'] ?? '') === 'cliente')
                    <a href="{{ route('tickets.index') }}" class="btn-secondary">Meus Ingressos Válidos</a>
                @elseif(($user['perfil'] ?? '') === 'anunciante')
                    <a href="{{ route('advertiser.dashboard') }}" class="btn-primary">Painel do Anunciante</a>
                @elseif(($user['perfil'] ?? '') === 'validador')
                    <a href="{{ route('validator.scanner') }}" class="btn-primary">Abrir Portaria (Validador QR)</a>
                @endif
                <button type="button" class="btn-logout" wire:click="logout">Sair da conta</button>
            </div>
        </section>
    @endif
</main>
