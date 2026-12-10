<header class="main-header">
    <div class="header-left">
        <a href="{{ route('home') }}" class="brand-logo">EventHub</a>
    </div>

    <div class="header-center">
        <span class="badge-pill badge-secondary">Laravel + Livewire</span>
    </div>

    <div class="header-right">
        <div class="mobile-header-actions">
            @if(!$user || ($user['perfil'] ?? '') === 'cliente')
                <a href="{{ route('cart') }}" class="cart-link">Carrinho <span class="cart-badge">{{ $cartCount }}</span></a>
            @endif
            <button type="button" class="btn-nav-toggle" wire:click="toggleMobile" aria-expanded="{{ $mobileOpen ? 'true' : 'false' }}">
                {{ $mobileOpen ? 'Fechar ✕' : 'Menu ☰' }}
            </button>
        </div>

        <nav id="header-user-nav" class="user-menu-nav {{ $mobileOpen ? 'is-open' : '' }}">
            @if(!$user)
                <a href="{{ route('cart') }}" class="cart-link">Carrinho <span class="cart-badge">{{ $cartCount }}</span></a>
                <a href="{{ route('login') }}" class="nav-pill-link nav-pill-accent">Entrar / Cadastrar</a>
            @elseif(($user['perfil'] ?? '') === 'anunciante')
                <a href="{{ route('advertiser.dashboard') }}" class="nav-pill-link nav-pill-accent">Painel Anunciante</a>
                <a href="{{ route('account') }}" class="settings-link"><span class="nav-user-label">{{ $user['nome_usuario'] }}</span></a>
            @elseif(($user['perfil'] ?? '') === 'validador')
                <a href="{{ route('validator.scanner') }}" class="nav-pill-link nav-pill-accent">Portaria QR</a>
                <a href="{{ route('account') }}" class="settings-link"><span class="nav-user-label">{{ $user['nome_usuario'] }}</span></a>
            @else
                <a href="{{ route('tickets.index') }}" class="nav-pill-link">Meus Ingressos</a>
                <a href="{{ route('cart') }}" class="cart-link">Carrinho <span class="cart-badge">{{ $cartCount }}</span></a>
                <a href="{{ route('account') }}" class="settings-link"><span class="nav-user-label">{{ $user['nome_usuario'] }}</span></a>
            @endif
        </nav>
    </div>
</header>
