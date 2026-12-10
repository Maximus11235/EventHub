<main class="main-content">
    <section class="hero-banner" id="role-banner">
        @if(!$user)
            <div>
                <strong>Bem-vindo ao EventHub</strong>
                <p class="auth-subtitle">Explore eventos ativos na API MySQL ou entre com sua conta de Cliente, Anunciante ou Validador.</p>
            </div>
            <a href="{{ route('login') }}" class="nav-pill-link nav-pill-accent">Fazer Login / Trocar Perfil</a>
        @elseif(($user['perfil'] ?? '') === 'anunciante')
            <div>
                <strong>Modo Anunciante — {{ $user['nome_completo'] }}</strong>
                <p class="auth-subtitle">Gerencie eventos, lotes por categoria e validadores autorizados na portaria.</p>
            </div>
            <a href="{{ route('advertiser.dashboard') }}" class="nav-pill-link nav-pill-accent">Painel do Anunciante (CRUD Completo)</a>
        @elseif(($user['perfil'] ?? '') === 'validador')
            <div>
                <strong>Modo Validador — {{ $user['nome_completo'] }}</strong>
                <p class="auth-subtitle">Valide os QR Codes únicos dos eventos em que você está autorizado.</p>
            </div>
            <a href="{{ route('validator.scanner') }}" class="nav-pill-link nav-pill-accent">Abrir Leitor de Portaria</a>
        @else
            <div>
                <strong>Olá, {{ $user['nome_completo'] }}</strong>
                <p class="auth-subtitle">Selecione seu evento, escolha categoria e assento e gere seu QR Code único.</p>
            </div>
            <a href="{{ route('tickets.index') }}" class="nav-pill-link">Ver Meus Ingressos Ativos</a>
        @endif
    </section>

    <section class="search-section">
        <div class="search-form">
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Pesquisar evento por nome, cidade/UF ou local..."
                aria-label="Pesquisar eventos"
            >
            @if($search !== '')
                <button type="button" class="btn-secondary" wire:click="$set('search', '')">Limpar</button>
            @endif
        </div>
    </section>

    <section class="available-tickets-section">
        <div class="section-header-row">
            <h2>Eventos em Destaque</h2>
            <span class="search-counter">
                {{ count($events) }} evento(s) encontrado(s)
            </span>
        </div>

        <div wire:loading.delay class="lw-loading-bar">
            Consultando eventos na API EventHub...
        </div>

        @if($errorMessage)
            <div class="lw-inline-alert">{{ $errorMessage }}</div>
        @elseif(count($events) === 0)
            <p class="empty-cart-msg">Nenhum evento ativo encontrado para os critérios informados.</p>
        @else
            <div class="tickets-scroll-container">
                @foreach($events as $ev)
                    <livewire:event-card :event="$ev" :manage-mode="false" :key="'catalog-'.$ev['id']" />
                @endforeach
            </div>
        @endif
    </section>
</main>
