<div>
    @if($isOpen)
        <div class="lw-modal-backdrop" role="dialog" aria-modal="true">
            <div class="lw-modal-dialog">
                <div class="account-card-header">
                    <h2>{{ $editingEventId ? "Editar Evento #{$editingEventId}" : 'Publicar Novo Evento' }}</h2>
                    <button type="button" class="btn-secondary btn-sm" wire:click="close">Fechar ✕</button>
                </div>

                @if($apiError)
                    <div class="lw-inline-alert">{{ $apiError }}</div>
                @endif

                <form class="stacked-form" wire:submit="save">
                    <div class="form-grid-2">
                        <div class="form-field">
                            <label>Título do Evento</label>
                            <input type="text" wire:model="titulo" required>
                        </div>
                        <div class="form-field">
                            <label>Estabelecimento / Local</label>
                            <input type="text" wire:model="estabelecimento" required>
                        </div>
                        <div class="form-field">
                            <label>Cidade / UF</label>
                            <input type="text" wire:model="estado" placeholder="Ex: Goiânia, GO" required>
                        </div>
                        <div class="form-field">
                            <label>Endereço Completo</label>
                            <input type="text" wire:model="endereco" required>
                        </div>
                        <div class="form-field">
                            <label>Latitude (Minimapa)</label>
                            <input type="number" step="any" wire:model="latitude" required>
                        </div>
                        <div class="form-field">
                            <label>Longitude (Minimapa)</label>
                            <input type="number" step="any" wire:model="longitude" required>
                        </div>
                        <div class="form-field">
                            <label>Data e Hora do Evento</label>
                            <input type="datetime-local" wire:model="data_evento" required>
                        </div>
                        <div class="form-field">
                            <label>Capacidade Máxima Total</label>
                            <input type="number" min="1" wire:model="capacidade_maxima" required>
                        </div>
                        <div class="form-field">
                            <label>Caminho ou URL da Imagem</label>
                            <input type="text" wire:model="imagem" placeholder="Ex: imagens/capaIngresso.jpg ou https://...">
                        </div>
                                                
                    </div>

                    <div class="form-field">
                        <label>Descrição do Evento</label>
                        <textarea rows="3" wire:model="descricao"></textarea>
                    </div>

                    @if(!$editingEventId)
                        <div class="form-field">
                            <label>Vincular Validador Inicial (Opcional — E-mail, CPF ou Usuário)</label>
                            <input type="text" wire:model="validador_inicial" placeholder="Ex: validador@eventhub.com">
                        </div>
                    @endif

                    <div class="seat-config-box">
                        <label class="checkbox-inline">
                            <input type="checkbox" wire:model.live="possui_assentos_numerados">
                            Este evento possui assentos numerados (grade por fileira e coluna)
                        </label>
                        @if($possui_assentos_numerados)
                            <div class="form-grid-2">
                                <div class="form-field">
                                    <label>Quantidade de Fileiras (A, B, C...)</label>
                                    <input type="number" min="1" max="26" wire:model="fileiras">
                                </div>
                                <div class="form-field">
                                    <label>Assentos por Fileira</label>
                                    <input type="number" min="1" max="30" wire:model="colunas">
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="categories-builder-box">
                        <div class="account-card-header">
                            <h3>Categorias e Lotes de Ingresso</h3>
                            <button type="button" class="btn-secondary btn-sm" wire:click="addCategory">+ Adicionar Categoria</button>
                        </div>

                        <div class="categories-rows">
                            @foreach($categorias as $idx => $cat)
                                <div class="category-row-item" wire:key="cat-row-{{ $idx }}">
                                    <input type="text" wire:model="categorias.{{ $idx }}.nome" placeholder="Nome (ex: Pista, VIP)" required>
                                    <input type="number" step="0.01" min="0" wire:model="categorias.{{ $idx }}.preco" placeholder="Preço (R$)" required>
                                    <input type="number" min="1" wire:model="categorias.{{ $idx }}.quantidade_total" placeholder="Qtd. Lote" required>
                                    <button type="button" class="btn-danger-outline" wire:click="removeCategory({{ $idx }})">Remover</button>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="lw-card-actions">
                        <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="save">
                            <span wire:loading.remove wire:target="save">
                                {{ $editingEventId ? 'Salvar Alterações' : 'Publicar Evento' }}
                            </span>
                            <span wire:loading wire:target="save">Salvando na API...</span>
                        </button>
                        <button type="button" class="btn-secondary" wire:click="close">Cancelar</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
