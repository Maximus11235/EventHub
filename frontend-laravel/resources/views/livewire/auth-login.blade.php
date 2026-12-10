<main class="auth-main">
    <section class="auth-card">
        <h1>EventHub</h1>
        <p class="auth-subtitle">Acesse sua conta de Cliente, Anunciante ou Validador</p>

        @if($errorMessage)
            <div class="form-error-box">{{ $errorMessage }}</div>
        @endif

        <form class="stacked-form" wire:submit="submit">
            <div class="form-field">
                <label for="login-identifier">E-mail ou nome de usuário</label>
                <input type="text" id="login-identifier" wire:model="identifier" placeholder="ex: maximusrosadonascimento@gmail.com" required>
            </div>

            <div class="form-field">
                <label for="login-password">Senha</label>
                <input type="password" id="login-password" wire:model="senha" placeholder="Sua senha" required>
            </div>

            <button type="submit" class="btn-primary" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="submit">Entrar</span>
                <span wire:loading wire:target="submit">Autenticando...</span>
            </button>
        </form>

        <div class="demo-accounts-box">
            <p class="demo-title">Acesso rápido para testes por perfil:</p>
            <div class="demo-buttons-grid">
                <button type="button" class="btn-demo-role" wire:click="quickLogin('maximusrosadonascimento@gmail.com')">Entrar como Cliente</button>
                <button type="button" class="btn-demo-role" wire:click="quickLogin('anunciante@eventhub.com')">Entrar como Anunciante</button>
                <button type="button" class="btn-demo-role" wire:click="quickLogin('validador@eventhub.com')">Entrar como Validador</button>
            </div>
        </div>

        <p class="auth-footer-link">
            Ainda não possui conta? <a href="{{ route('register') }}">Criar nova conta</a>
        </p>
    </section>
</main>
