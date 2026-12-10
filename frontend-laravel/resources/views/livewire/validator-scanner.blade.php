<main class="validator-main">
    @if(!$user || ($user['perfil'] ?? '') !== 'validador')
        <div class="role-guard-alert">
            Acesso restrito a contas com perfil <strong>Validador</strong>.
            <a href="{{ route('login') }}">Entrar como Validador</a>.
        </div>
    @else
        <section class="account-card">
            <h1>Leitor de Portaria — Validação de QR Code</h1>
            <p class="auth-subtitle">Consulte o código único do ingresso e confirme a entrada do participante.</p>

            <form class="validator-search-form" wire:submit="inspect(null)">
                <input type="text" wire:model="qrCodeInput" placeholder="Ex: QR-EVT101-A1-987654" required>
                <button type="submit" class="btn-primary" wire:loading.attr="disabled">Consultar QR Code</button>
            </form>

            @if($inspectionResult)
                @php
                    $resStatus = $inspectionResult['resultado'] ?? 'INVALIDO';
                    $cssMod = $resStatus === 'VALIDO' ? 'result-valid' : ($resStatus === 'JA_UTILIZADO' ? 'result-used' : 'result-invalid');
                    $t = $inspectionResult['ticket'] ?? null;
                @endphp
                <div class="validation-result-card {{ $cssMod }}">
                    <h3>Status: {{ str_replace('_', ' ', $resStatus) }}</h3>
                    <p>{{ $inspectionResult['mensagem'] ?? '' }}</p>

                    @if($t)
                        <p><strong>Evento:</strong> {{ $t['evento_titulo'] }} ({{ $t['evento_data_formatada'] }})</p>
                        <p><strong>Titular:</strong> {{ $t['comprador_nome'] }} — Doc: {{ $t['comprador_documento'] }}</p>
                        <p><strong>Categoria / Assento:</strong> {{ $t['categoria'] }} • <strong>{{ $t['assento'] }}</strong></p>
                        @if(!empty($t['validado_em']))
                            <p><strong>Entrada registrada em:</strong> {{ $t['validado_em'] }}</p>
                        @endif
                    @endif

                    @if($resStatus === 'VALIDO' && $t)
                        <button type="button" class="btn-primary" wire:click="confirmCheckIn" wire:loading.attr="disabled">
                            Confirmar Entrada (Dar Baixa no QR Code)
                        </button>
                    @endif
                </div>
            @endif
        </section>

        <section class="account-card">
            <h2>Ingressos Emitidos nos Eventos Autorizados</h2>
            @if(count($authorizedTickets) === 0)
                <p class="empty-cart-msg">Nenhum ingresso emitido para os eventos vinculados ao seu usuário.</p>
            @else
                <div class="demo-tickets-table">
                    @foreach($authorizedTickets as $t)
                        <div class="demo-ticket-row" wire:key="portaria-tkt-{{ $t['codigo_qr'] }}">
                            <div>
                                <strong>{{ $t['evento_titulo'] }}</strong>
                                <p class="ticket-date">
                                    {{ $t['categoria'] }} • Assento: {{ $t['assento'] }} • Status: <strong>{{ strtoupper($t['status']) }}</strong>
                                </p>
                                <code class="qr-code-pill">{{ $t['codigo_qr'] }}</code>
                            </div>
                            <button type="button" class="btn-secondary btn-sm" wire:click="inspect('{{ $t['codigo_qr'] }}')">
                                Verificar Código
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endif
</main>
