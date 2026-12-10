<main class="cart-main">
    <section class="cart-container">
        <div class="section-header-row">
            <h1>Carrinho de Ingressos</h1>
            <a href="{{ route('home') }}" class="btn-secondary btn-sm">← Continuar Comprando</a>
        </div>

        @if(count($items) === 0)
            <p class="empty-cart-msg">Seu carrinho está vazio. Explore os eventos na página inicial.</p>
        @else
            <div class="cart-items-list">
                @foreach($items as $idx => $item)
                    @php
                        $sub = (float) $item['preco'] * (int) $item['quantidade'];
                        $assentos = !empty($item['assentos']) ? 'Assentos: ' . implode(', ', $item['assentos']) : 'Setor / Entrada Livre';
                    @endphp
                    <div class="cart-item" wire:key="cart-item-{{ $idx }}">
                        <div class="cart-item-image-wrapper">
                            <img src="{{ asset($item['imagem'] ?? 'imagens/capaIngresso.jpg') }}" alt="{{ $item['titulo'] }}">
                        </div>
                        <div class="cart-item-info">
                            <h3>{{ $item['titulo'] }}</h3>
                            <p class="cart-item-meta">{{ $item['categoria_nome'] }} • {{ $assentos }}</p>
                            <p class="ticket-date">{{ $item['data'] }}</p>
                            <p class="ticket-price-tag">R$ {{ number_format($sub, 2, ',', '.') }}</p>
                        </div>
                        <div class="cart-item-quantity-wrapper">
                            <span>Qtd: <strong>{{ $item['quantidade'] }}</strong></span>
                            <button type="button" class="btn-remove-item" wire:click="removeItem({{ $idx }})">Remover</button>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="cart-summary-footer">
                <div class="total-price-box">
                    <p>Valor total: <span class="total-amount">R$ {{ number_format($total, 2, ',', '.') }}</span></p>
                </div>
                <a href="{{ route('checkout') }}" class="btn-finalize">Ir para pagamento</a>
            </div>
        @endif
    </section>
</main>
