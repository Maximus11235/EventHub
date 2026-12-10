<main class="advertiser-main">
    @if(!$user || ($user['perfil'] ?? '') !== 'anunciante')
        <div class="role-guard-alert">
            Acesso restrito a contas com perfil <strong>Anunciante</strong>.
            <a href="{{ route('login') }}">Entrar como Anunciante</a>.
        </div>
    @else
        <div class="stacked-form">
            <div class="account-card-header">
                <div>
                    <h1>Meus Eventos Publicados</h1>
                    <p class="auth-subtitle">Gerencie a jornada completa: crie, visualize, edite lotes/dados, vincule validadores ou exclua eventos.</p>
                </div>
                <button type="button" class="btn-primary" wire:click="openCreateModal">
                    + Publicar Novo Evento
                </button>
            </div>

            <div wire:loading.delay class="lw-loading-bar">
                Sincronizando eventos do anunciante com a API...
            </div>

            @if($errorMessage)
                <div class="lw-inline-alert">{{ $errorMessage }}</div>
            @elseif(count($events) === 0)
                <p class="empty-cart-msg">Você ainda não publicou nenhum evento. Clique em "+ Publicar Novo Evento".</p>
            @else
                <div class="stacked-form">
                    @foreach($events as $ev)
                        <livewire:event-card :event="$ev" :manage-mode="true" :key="'adv-'.$ev['id']" />
                    @endforeach
                </div>
            @endif
        </div>

        <livewire:event-form-modal />
    @endif
</main>
