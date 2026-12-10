<main class="details-main">
    <div class="section-header-row">
        <a href="{{ route('home') }}" class="btn-secondary btn-sm">← Voltar ao Catálogo</a>
        @if($isOwner)
            <div class="lw-card-actions">
                <button type="button" class="btn-secondary btn-sm" wire:click="$dispatch('open-event-form', { eventId: {{ $event['id'] }} })">
                    Editar Evento
                </button>
                <button
                    type="button"
                    class="btn-danger-outline btn-sm"
                    wire:click="deleteOwnEvent"
                    wire:confirm="Deseja excluir este evento?"
                >
                    Excluir Evento
                </button>
            </div>
        @endif
    </div>

    @if($errorMessage)
        <div class="lw-inline-alert">{{ $errorMessage }}</div>
    @elseif($event)
        <article class="event-full-details">
            <figure class="event-poster-wrapper">
                <img src="{{ asset($event['imagem'] ?? 'imagens/capaIngresso.jpg') }}" alt="{{ $event['titulo'] }}">
            </figure>

            <div class="event-info-panel">
                <div class="event-badges-row">
                    <span class="badge-pill">Capacidade máxima: {{ $event['capacidade_maxima'] }}</span>
                    <span class="badge-pill badge-secondary">
                        {{ !empty($event['possui_assentos_numerados']) ? 'Assentos Numerados' : 'Setor / Entrada Livre' }}
                    </span>
                </div>

                <h1 class="event-title">{{ $event['titulo'] }}</h1>
                <p class="event-date"><time>{{ $event['data_formatada'] }}</time></p>
                <p class="event-establishment">{{ $event['estabelecimento'] }}</p>
                <p class="event-region">{{ $event['estado'] }}</p>
                <address class="event-venue">{{ $event['endereco'] }}</address>

                <div class="event-description-box">
                    <h2>Descrição do evento</h2>
                    <p>{{ $event['descricao'] ?: 'Sem descrição adicional.' }}</p>
                </div>

                <div class="minimap-box">
                    <h2>Localização no Mapa</h2>
                    <div class="minimap-wrapper">
                        <iframe src="{{ $minimapUrl }}" title="Mapa do local do evento" loading="lazy"></iframe>
                    </div>
                </div>
            </div>
        </article>

        <form class="purchase-box" wire:submit="addToCart">
            <h2>Selecionar Ingressos</h2>

            <div class="purchase-controls-grid">
                <div class="form-field">
                    <label for="ticket-category-select">Categoria / Classe</label>
                    <select id="ticket-category-select" wire:model.live="selectedCategoryId">
                        @foreach(($event['categorias'] ?? []) as $cat)
                            <option value="{{ $cat['id'] }}">
                                {{ $cat['nome'] }} — R$ {{ number_format((float) $cat['preco'], 2, ',', '.') }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-field">
                    <label for="ticket-quantity">Quantidade</label>
                    <input
                        type="number"
                        id="ticket-quantity"
                        min="1"
                        max="{{ $selectedCat ? max(1, min(10, (int) $selectedCat['quantidade_disponivel'])) : 10 }}"
                        wire:model.live="quantity"
                    >
                </div>

                <div class="price-preview-box">
                    <span>Valor unitário:</span>
                    <strong class="price-value">
                        R$ {{ number_format((float) ($selectedCat['preco'] ?? 0), 2, ',', '.') }}
                    </strong>
                    <small class="stock-hint">
                        {{ (int) ($selectedCat['quantidade_disponivel'] ?? 0) }} ingresso(s) disponível(is)
                    </small>
                </div>
            </div>

            @if(!empty($event['possui_assentos_numerados']))
                <div class="seat-selection-container">
                    <div class="seat-map-header">
                        <h3>Mapa de Assentos</h3>
                        <div class="seat-legend">
                            <span><i class="legend-dot available"></i> Livre</span>
                            <span><i class="legend-dot selected"></i> Selecionado</span>
                            <span><i class="legend-dot occupied"></i> Ocupado</span>
                        </div>
                    </div>
                    <div class="stage-bar">PALCO / TELA</div>
                    <div class="seat-map-grid">
                        @php
                            $fileiras = max(1, (int) $event['fileiras']);
                            $colunas = max(1, (int) $event['colunas']);
                            $ocupados = $event['assentos_ocupados'] ?? [];
                        @endphp
                        @for($r = 0; $r < $fileiras; $r++)
                            @php $letra = chr(65 + $r); @endphp
                            <div class="seat-row">
                                @for($c = 1; $c <= $colunas; $c++)
                                    @php
                                        $code = "{$letra}{$c}";
                                        $isOccupied = in_array($code, $ocupados, true);
                                        $isSelected = in_array($code, $selectedSeats, true);
                                    @endphp
                                    <button
                                        type="button"
                                        class="seat-btn {{ $isOccupied ? 'seat-occupied' : ($isSelected ? 'seat-selected' : '') }}"
                                        wire:click="toggleSeat('{{ $code }}')"
                                        @disabled($isOccupied)
                                    >
                                        {{ $code }}
                                    </button>
                                @endfor
                            </div>
                        @endfor
                    </div>
                    <p class="selected-seats-summary">
                        @if(count($selectedSeats) > 0)
                            Assentos selecionados ({{ count($selectedSeats) }}/{{ $quantity }}): {{ implode(', ', $selectedSeats) }}
                        @else
                            Selecione {{ $quantity }} assento(s) no mapa acima.
                        @endif
                    </p>
                </div>
            @endif

            <button type="submit" class="btn-add-cart" wire:loading.attr="disabled" wire:target="addToCart">
                Adicionar ao carrinho
            </button>
        </form>

        <livewire:event-form-modal />
    @endif
</main>
