<main class="main-content">
    <section class="available-tickets-section">
        <div class="section-header-row">
            <h1>Meus Ingressos Ativos</h1>
            @if($expiredCount > 0)
                <span class="search-counter">{{ $expiredCount }} ingresso(s) expirado(s) ocultado(s).</span>
            @endif
        </div>

        @if(!$user)
            <p class="empty-cart-msg">Faça <a href="{{ route('login') }}">login como Cliente</a> para visualizar seus ingressos.</p>
        @elseif($errorMessage)
            <div class="lw-inline-alert">{{ $errorMessage }}</div>
        @elseif(count($tickets) === 0)
            <p class="empty-cart-msg">Você não possui ingressos ativos no momento.</p>
        @else
            <div class="tickets-scroll-container">
                @foreach($tickets as $tkt)
                    <article class="ticket-card" wire:key="tkt-{{ $tkt['id'] }}">
                        <figure class="ticket-image-wrapper">
                            <img src="{{ asset($tkt['evento_imagem'] ?? 'imagens/capaIngresso.jpg') }}" alt="{{ $tkt['evento_titulo'] }}">
                        </figure>
                        <div class="ticket-details">
                            <div class="event-badges-row">
                                <span class="badge-pill">{{ $tkt['categoria'] }}</span>
                                <span class="badge-pill badge-secondary">Assento: {{ $tkt['assento'] }}</span>
                            </div>
                            <h3 class="ticket-title">{{ $tkt['evento_titulo'] }}</h3>
                            <p class="ticket-date"><time>{{ $tkt['evento_data_formatada'] }}</time></p>
                            <p class="ticket-region">{{ $tkt['evento_estabelecimento'] }} • {{ $tkt['evento_estado'] }}</p>

                            <div class="ticket-qr-preview">
                                <figure class="qr-mini-box">
                                    <img src="{{ $tkt['qr_svg_uri'] }}" alt="QR Code {{ $tkt['codigo_qr'] }}">
                                </figure>
                                <div class="qr-preview-info">
                                    <span class="highlight-label">
                                        QR Code ({{ $tkt['status'] === 'utilizado' ? 'Já utilizado' : 'Válido' }})
                                    </span>
                                    <code class="qr-code-pill">{{ $tkt['codigo_qr'] }}</code>
                                </div>
                            </div>

                            <div class="ticket-card-actions">
                                <a href="{{ route('tickets.show', ['id' => $tkt['id']]) }}" class="btn-primary btn-sm">Abrir Passe Digital</a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</main>
