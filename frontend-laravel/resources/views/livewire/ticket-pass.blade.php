<main class="details-main">
    <a href="{{ route('tickets.index') }}" class="btn-secondary btn-sm">← Voltar para Meus Ingressos</a>

    @if($errorMessage)
        <div class="lw-inline-alert">{{ $errorMessage }}</div>
    @elseif(!$ticket)
        <p class="empty-cart-msg">Ingresso não encontrado ou evento já encerrado.</p>
    @else
        <article class="event-full-details">
            <figure class="event-poster-wrapper">
                <img src="{{ asset($ticket['evento_imagem'] ?? 'imagens/capaIngresso.jpg') }}" alt="{{ $ticket['evento_titulo'] }}">
            </figure>

            <div class="event-info-panel">
                <div class="ticket-highlights">
                    <div class="highlight-box">
                        <span class="highlight-label">Categoria</span>
                        <strong class="highlight-value">{{ $ticket['categoria'] }}</strong>
                    </div>
                    <div class="highlight-box">
                        <span class="highlight-label">Assento</span>
                        <strong class="highlight-value">{{ $ticket['assento'] }}</strong>
                    </div>
                    <div class="highlight-box">
                        <span class="highlight-label">Status</span>
                        <strong class="{{ $ticket['status'] === 'utilizado' ? 'status-expired' : 'status-valid' }}">
                            {{ $ticket['status'] === 'utilizado' ? 'Utilizado' : 'Válido' }}
                        </strong>
                    </div>
                </div>

                <h1 class="event-title">{{ $ticket['evento_titulo'] }}</h1>
                <p class="event-date"><time>{{ $ticket['evento_data_formatada'] }}</time></p>
                <p class="event-establishment">{{ $ticket['evento_estabelecimento'] }}</p>
                <p class="event-region">{{ $ticket['evento_estado'] }}</p>
                <address class="event-venue">{{ $ticket['evento_endereco'] }}</address>
                <p class="ticket-id">Titular: <strong>{{ $ticket['comprador_nome'] }} ({{ $ticket['comprador_documento'] }})</strong></p>
                <p class="ticket-id">Código Único QR: <strong>{{ $ticket['codigo_qr'] }}</strong></p>

                <div class="minimap-box">
                    <h2>Localização no Mapa</h2>
                    <div class="minimap-wrapper">
                        <iframe src="{{ $ticket['minimap_url'] }}" title="Mapa do evento" loading="lazy"></iframe>
                    </div>
                </div>
            </div>
        </article>

        <section class="qr-validation-section">
            <h2>Apresente este QR Code na Portaria</h2>
            <figure class="qr-code-wrapper">
                <img src="{{ $ticket['qr_svg_uri'] }}" alt="QR Code único de acesso" class="qr-code-image">
            </figure>
            <code class="qr-code-pill">{{ $ticket['codigo_qr'] }}</code>
        </section>
    @endif
</main>
