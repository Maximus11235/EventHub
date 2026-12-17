<main class="checkout-main">
    <div class="checkout-layout">
        <section class="payment-section">
            <h1>Pagamento e Emissão de Ingressos</h1>

            <div class="payment-tabs">
                <button type="button" class="payment-tab {{ $metodoPagamento === 'PIX' ? 'active' : '' }}" wire:click="$set('metodoPagamento', 'PIX')">
                    PIX Instantâneo
                </button>
                <button type="button" class="payment-tab {{ $metodoPagamento === 'CARTAO' ? 'active' : '' }}" wire:click="$set('metodoPagamento', 'CARTAO')">
                    Cartão de Crédito
                </button>
            </div>

            @if($metodoPagamento === 'PIX')
                <article class="payment-panel">
                    <h2>Pagamento via PIX</h2>
                    <p class="pix-instructions">A confirmação é processada em transação ACID diretamente na API EventHub, gerando seu QR Code exclusivo imediatamente.</p>
                </article>
            @else
                <article class="payment-panel">
                    <h2>Pagamento com Cartão de Crédito</h2>

                    @if(!empty($user['cartao']))
                        <div class="saved-card-notice">
                            <label class="checkbox-inline">
                                <input type="checkbox" wire:model.live="useSavedCard">
                                Usar cartão salvo: •••• {{ $user['cartao']['ultimos4'] }} ({{ $user['cartao']['titular'] }} — Val. {{ $user['cartao']['validade'] }})
                            </label>
                        </div>
                    @endif

                    @if(empty($user['cartao']) || !$useSavedCard)
                        <div class="card-fields-grid">
                            <div class="form-field">
                                <label>Número do Cartão</label>
                                <input type="text" maxlength="19" wire:model="cardNumber" placeholder="0000 0000 0000 0000">
                            </div>
                            <div class="form-field">
                                <label>Titular</label>
                                <input type="text" wire:model="cardHolder" placeholder="Nome como impresso">
                            </div>
                            <div class="form-field">
                                <label>Validade</label>
                                <input type="text" maxlength="5" wire:model="cardExpiry" placeholder="12/30">
                            </div>
                            <div class="form-field">
                                <label>CVV</label>
                                <input type="text" maxlength="4" wire:model="cardCvv" placeholder="123">
                            </div>
                            <label class="checkbox-inline">
                                <input type="checkbox" wire:model="saveCardForFuture">
                                Salvar cartão na minha conta
                            </label>
                        </div>
                    @endif
                </article>
            @endif

            <form class="checkout-form" wire:submit="finalizeOrder">
                <button type="submit" class="btn-finalize-pix" wire:loading.attr="disabled" wire:target="finalizeOrder">
                    <span wire:loading.remove wire:target="finalizeOrder">Confirmar Pagamento e Emitir Ingressos</span>
                    <span wire:loading wire:target="finalizeOrder">Processando transação na API...</span>
                </button>
            </form>
        </section>

        <aside class="order-summary-section">
            <h2>Resumo do Pedido</h2>
            <div class="checkout-items-list">
                @foreach($items as $item)
                    @php $sub = (float) $item['preco'] * (int) $item['quantidade']; @endphp
                    <div class="checkout-item">
                        <img src="{{ asset($item['imagem'] ?? 'imagens/capaIngresso.jpg') }}" alt="" class="checkout-item-image">
                        <div>
                            <strong>{{ $item['titulo'] }}</strong>
                            <p class="ticket-date">
                                {{ $item['quantidade'] }}x {{ $item['categoria_nome'] }}
                                {{ !empty($item['assentos']) ? '(' . implode(', ', $item['assentos']) . ')' : '' }}
                            </p>
                            <span class="ticket-price-tag">R$ {{ number_format($sub, 2, ',', '.') }}</span>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="summary-totals">
                <div class="summary-row total">
                    <span>Total</span>
                    <span class="total-amount">R$ {{ number_format($total, 2, ',', '.') }}</span>
                </div>
            </div>
        </aside>
    </div>
    @if($confirmedOrder)
        <div class="payment-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="payment-success-title">
            <div class="payment-modal-card">
                <div class="payment-modal-icon" aria-hidden="true">✓</div>
                <h2 id="payment-success-title">Pagamento efetuado com sucesso!</h2>
                <p class="payment-modal-subtitle">
                    Sua compra foi confirmada e seus ingressos já estão disponíveis com QR Code.
                </p>

                <div class="payment-modal-details">
                    @if($confirmedOrder['codigo_pedido'] !== '')
                        <div class="payment-modal-row">
                            <span>Pedido</span>
                            <strong>{{ $confirmedOrder['codigo_pedido'] }}</strong>
                        </div>
                    @endif
                    <div class="payment-modal-row">
                        <span>Forma de pagamento</span>
                        <strong>{{ $confirmedOrder['metodo_pagamento'] }}</strong>
                    </div>
                    <div class="payment-modal-row">
                        <span>Ingressos emitidos</span>
                        <strong>{{ $confirmedOrder['quantidade_ingressos'] }}</strong>
                    </div>
                    <div class="payment-modal-row payment-modal-total">
                        <span>Total pago</span>
                        <strong class="total-amount">R$ {{ number_format($confirmedOrder['valor_total'], 2, ',', '.') }}</strong>
                    </div>
                </div>

                <div class="payment-modal-actions">
                    <a href="{{ route('tickets.index') }}" class="btn-primary">Ver meus ingressos</a>
                    <a href="{{ route('home') }}" class="btn-secondary">Voltar aos eventos</a>
                </div>
            </div>
        </div>
    @endif
</main>
