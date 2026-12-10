<main class="auth-main">
    <section class="auth-card">
        <h1>Criar Conta EventHub</h1>
        <p class="auth-subtitle">Escolha seu perfil e cadastre-se na plataforma</p>

        @if($errorMessage)
            <div class="form-error-box">{{ $errorMessage }}</div>
        @endif

        <form class="stacked-form" wire:submit="submit">
            <div class="form-field">
                <label>Perfil da Conta</label>
                <select wire:model="perfil">
                    <option value="cliente">Cliente (Comprar ingressos)</option>
                    <option value="anunciante">Anunciante (Publicar e gerenciar eventos)</option>
                    <option value="validador">Validador (Operar portaria QR Code)</option>
                </select>
            </div>

            <div class="form-field">
                <label>Nome de Usuário</label>
                <input type="text" wire:model="nome_usuario" placeholder="ex: maximus_dev" required>
            </div>

            <div class="form-field">
                <label>Nome Completo</label>
                <input type="text" wire:model="nome_completo" placeholder="Seu nome completo" required>
            </div>

            <div class="form-field">
                <label>E-mail</label>
                <input type="email" wire:model="email" placeholder="seuemail@exemplo.com" required>
            </div>

            <div class="form-field">
                <label>CPF ou CNPJ</label>
                <input type="text" maxlength="18" wire:model="documento" placeholder="000.000.000-00" required>
            </div>

            <div class="form-field">
                <label>Telefone</label>
                <input type="tel" wire:model="telefone" placeholder="(62) 99999-9999">
            </div>

            <div class="form-field">
                <label>Senha</label>
                <input type="password" wire:model="senha" placeholder="Mínimo 4 caracteres" required>
            </div>

            <div class="form-field">
                <label>Confirmar Senha</label>
                <input type="password" wire:model="confirmar_senha" placeholder="Repita a senha" required>
            </div>

            <button type="submit" class="btn-primary" wire:loading.attr="disabled">Cadastrar</button>
        </form>

        <p class="auth-footer-link">
            Já possui conta? <a href="{{ route('login') }}">Fazer login</a>
        </p>
    </section>
</main>
