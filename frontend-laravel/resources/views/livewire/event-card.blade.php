@php
    $categorias = $event['categorias'] ?? [];
    $menorPreco = count($categorias) > 0
        ? min(array_map(static fn(array $c): float => (float) $c['preco'], $categorias))
        : 0.0;
    $totalVagas = array_reduce(
        $categorias,
        static fn(int $acc, array $c): int => $acc + (int) ($c['quantidade_disponivel'] ?? 0),
        0
    );
@endphp

<article class="{{ $manageMode ? 'account-card' : 'ticket-card' }}">
    @if(!$manageMode)
        <a href="{{ route('events.show', ['id' => $event['id']]) }}" class="ticket-card-link">
            <figure class="ticket-image-wrapper">
                <img src="{{ asset($event['imagem'] ?? 'imagens/capaIngresso.jpg') }}" alt="{{ $event['titulo'] }}">
            </figure>
            <div class="ticket-details">
                <h3 class="ticket-title">{{ $event['titulo'] }}</h3>
                <p class="ticket-date"><time>{{ $event['data_formatada'] }}</time></p>
                <p class="ticket-region">{{ $event['estabelecimento'] }} • {{ $event['estado'] }}</p>
                <address class="ticket-venue">{{ $event['endereco'] }}</address>
                <div class="ticket-card-footer">
                    <span class="ticket-price-tag">A partir de R$ {{ number_format($menorPreco, 2, ',', '.') }}</span>
                    <span class="badge-pill">{{ $totalVagas }} vagas</span>
                </div>
            </div>
        </a>
    @else
        <div class="account-card-header">
            <div>
                <h3>{{ $event['titulo'] }}</h3>
                <p class="ticket-date">{{ $event['data_formatada'] }} • {{ $event['estabelecimento'] }} ({{ $event['estado'] }})</p>
            </div>
            <div class="lw-card-actions">
                <a href="{{ route('events.show', ['id' => $event['id']]) }}" class="btn-secondary btn-sm">Visualizar</a>
                <button type="button" class="btn-secondary btn-sm" wire:click="openEdit" wire:loading.attr="disabled">Editar</button>
                <button
                    type="button"
                    class="btn-danger-outline btn-sm"
                    wire:click="deleteEvent"
                    wire:confirm="Tem certeza que deseja excluir o evento '{{ $event['titulo'] }}'?"
                    wire:loading.attr="disabled"
                    wire:target="deleteEvent"
                >
                    <span wire:loading.remove wire:target="deleteEvent">Excluir</span>
                    <span wire:loading wire:target="deleteEvent">Excluindo...</span>
                </button>
            </div>
        </div>

        <div class="event-badges-row">
            <span class="badge-pill badge-secondary">Capacidade: {{ $event['capacidade_maxima'] }}</span>
            <span class="badge-pill badge-secondary">
                {{ !empty($event['possui_assentos_numerados']) ? "Assentos {$event['fileiras']}x{$event['colunas']} (" . count($event['assentos_ocupados'] ?? []) . ' vendidos)' : 'Entrada Livre' }}
            </span>
            @foreach($categorias as $cat)
                <span class="badge-pill">
                    {{ $cat['nome'] }}: {{ $cat['quantidade_disponivel'] }}/{{ $cat['quantidade_total'] }} (R$ {{ number_format((float) $cat['preco'], 2, ',', '.') }})
                </span>
            @endforeach
        </div>

        <div class="seat-config-box">
            <strong>Validadores Autorizados na Portaria:</strong>
            <div class="event-badges-row">
                @forelse(($event['validadores'] ?? []) as $val)
                    <span class="badge-pill badge-secondary">
                        {{ $val['nome_completo'] }} ({{ $val['email'] }})
                        <button type="button" class="btn-danger-outline btn-sm" wire:click="unlinkValidator({{ $val['id'] }})">×</button>
                    </span>
                @empty
                    <span class="ticket-date">Nenhum validador vinculado ainda.</span>
                @endforelse
            </div>

            <form class="validator-search-form" wire:submit="linkValidator">
                <input type="text" wire:model="validatorInput" placeholder="E-mail, CPF ou usuário do validador (ex: validador@eventhub.com)" required>
                <button type="submit" class="btn-secondary btn-sm" wire:loading.attr="disabled" wire:target="linkValidator">
                    Vincular Validador
                </button>
            </form>
        </div>
    @endif
</article>
