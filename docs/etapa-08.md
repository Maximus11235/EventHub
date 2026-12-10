# EventHub — Documentação Técnica da Etapa 08 (Front-End com Laravel 13 + Livewire 4.4)

## 1. Arquitetura Desacoplada (Front-End Reativo + API Própria)
Na Etapa 08, a camada de apresentação do **EventHub** foi reestruturada utilizando **Laravel 13.45** e **Livewire 4.4** (`frontend-laravel/`, porta `8001`), mantendo intacto o backend REST em **PHP 8 + PDO + MySQL 8.0** construído na Etapa 07 (raiz do projeto, porta `8000`).

```text
+---------------------------------------+         HTTP JSON (REST)          +---------------------------------------+
|   Front-End: Laravel 13 + Livewire 4  | --------------------------------> |    API Própria: PHP 8 + PDO (Etapa 7) |
|         http://localhost:8001         |  GET / POST / PUT / DELETE        |         http://localhost:8000         |
|                                       | <-------------------------------- |                                       |
| - Componentes Reativos (app/Livewire) |       Respostas JSON + HTTP       | - Endpoints (api/*.php)               |
| - Views Blade (resources/views)       |                                   | - Repositories (src/Repositories)     |
| - Client HTTP (EventHubApiService)    |                                   | - MySQL 8.0 Docker (porta 3307)       |
+---------------------------------------+                                   +---------------------------------------+
```

* **Zero acesso direto ao banco pelo front-end:** O Laravel não utiliza Eloquent nem conexão MySQL direta. Toda leitura e escrita passa pela classe `App\Services\EventHubApiService`, que consome os endpoints `api/auth.php`, `api/users.php`, `api/events.php`, `api/orders.php`, `api/tickets.php` e `api/validate.php` via `Illuminate\Support\Facades\Http`.
* **Expansão do CRUD na API (`PUT /api/events.php`):** Para atender à jornada completa exigida na entrega, foi adicionado o método `EventRepository::update()` e o tratamento do verbo HTTP `PUT` em `api/events.php`, permitindo editar eventos existentes com preservação de integridade de lotes e ingressos já vendidos.

---

## 2. Como o Laravel Livewire Organiza Componentes e Estado

### 2.1. Organização de Componentes (Classe PHP + View Blade)
No Livewire, cada unidade de interface é dividida em dois arquivos pareados:
1. **Classe do Componente (`app/Livewire/*.php`):** Estende `Livewire\Component`, define propriedades de estado, regras de validação (`$this->validate()`) e métodos de ação (*actions*) invocados pela interface.
2. **Template Reativo (`resources/views/livewire/*.blade.php`):** View Blade declarativa que vincula elementos HTML às propriedades e ações da classe por meio de diretivas `wire:*` (`wire:model`, `wire:click`, `wire:submit`, `wire:loading`, `wire:confirm`).

A aplicação foi modularizada em **13 componentes Livewire** especializados:
* **Infraestrutura e Layout:** `Navbar` (cabeçalho reativo por perfil e contador do carrinho) e `ToastNotification` (notificações globais de feedback).
* **Jornada Principal de Eventos (CRUD):** `EventCatalog` (listagem e busca), `EventCard` (card reutilizável em modo catálogo ou gestão), `EventDetails` (visualização completa, minimapa e grade interativa de assentos), `EventFormModal` (modal reutilizável para criação e edição de eventos/lotes) e `AdvertiserDashboard` (painel do anunciante).
* **Fluxo de Compra, Bilhetes e Portaria:** `CartPage`, `CheckoutPage`, `MyTickets`, `TicketPass` (QR Code SVG + minimapa), `ValidatorScanner` (leitura e baixa de QR Code), `AuthLogin`, `AuthRegister` e `AccountSettings`.

### 2.2. Gerenciamento de Estado e Ciclo de Vida
Diferente de frameworks *client-side* puros (como React ou Vue) onde o estado permanece exclusivamente na memória do navegador, o Livewire adota um modelo **server-driven reativo** apoiado pelo Alpine.js no navegador:
1. **Montagem Inicial (`mount()`):** Ao acessar uma rota (ex.: `GET /` ou `GET /eventos/{id}`), o Livewire executa `mount()`, consulta a API via `EventHubApiService`, popula as propriedades públicas do componente e renderiza o HTML inicial no servidor.
2. **Snapshot Serializado:** Junto ao HTML, o Livewire embute um *snapshot* JSON assinado contendo o estado atual das propriedades públicas da classe.
3. **Interação e Reidratação (AJAX Roundtrip):** Quando o usuário digita na busca (`wire:model.live.debounce.300ms="search"`), marca um assento (`wire:click="toggleSeat('A1')"`) ou submete um formulário (`wire:submit="save"`), o cliente JS envia o *snapshot* e a ação via `POST /livewire/update`. O servidor reidrata a instância PHP, executa o método correspondente, re-renderiza a view Blade e devolve apenas o *diff* HTML para atualização cirúrgica do DOM sem recarregar a página.
4. **Escopos de Estado Utilizados:**
   * **Estado Local de Componente:** Propriedades públicas (ex.: `$search`, `$selectedSeats`, `$categorias`, `$isOpen`).
   * **Estado Sincronizado com URL:** Atributo `#[Url(as: 'q', except: '')]` em `EventCatalog::$search`, mantendo o filtro pesquisável compartilhável na barra de endereços.
   * **Estado Compartilhado de Sessão:** Credenciais autenticadas (`session('eventhub_user')`) e itens do carrinho (`session('eventhub_cart')`), mantidos entre rotas no servidor Laravel.

### 2.3. Comunicação entre Componentes (Event-Driven)
Componentes desacoplados comunicam-se sem acoplamento direto por meio de eventos despachados pelo barramento do Livewire:
* `$this->dispatch('open-event-form', eventId: $id)` emitido por `EventCard` ou `EventDetails` e capturado por `#[On('open-event-form')]` em `EventFormModal::open()` para carregar os dados do evento via `GET /api/events.php?id={id}` e abrir o modal de edição.
* `$this->dispatch('event-saved')` e `$this->dispatch('event-deleted')` emitidos após operações de escrita (`POST`, `PUT`, `DELETE`) e escutados por `#[On('event-saved')]` / `#[On('event-deleted')]` em `AdvertiserDashboard`, `EventCatalog` e `EventDetails` para recarregar os dados da API automaticamente.
* `$this->dispatch('notify', message: ..., type: ...)` escutado por `ToastNotification` e `$this->dispatch('auth-changed')` / `$this->dispatch('cart-updated')` escutados por `Navbar`.

---

## 3. Atendimento aos 9 Requisitos da Etapa 08

| # | Requisito | Implementação no Projeto (`frontend-laravel/`) |
| :--- | :--- | :--- |
| **1** | **Componentização** | 13 componentes isolados em `app/Livewire/` pareados com views em `resources/views/livewire/` e layout base `resources/views/components/layouts/app.blade.php`. |
| **2** | **Reutilização de componentes** | `EventCard` reutilizado em `EventCatalog` (`:manage-mode="false"`) e `AdvertiserDashboard` (`:manage-mode="true"`); `EventFormModal` reutilizado tanto para criação (`eventId = null`) quanto para edição (`eventId = int`) em `AdvertiserDashboard` e `EventDetails`; `Navbar` e `ToastNotification` compartilhados em todas as rotas. |
| **3** | **Comunicação entre componentes** | Eventos `$this->dispatch(...)` e atributos `#[On(...)]` (`open-event-form`, `event-saved`, `event-deleted`, `notify`, `auth-changed`, `cart-updated`). |
| **4** | **Gerenciamento de estado** | Propriedades públicas reativas, `#[Url]` na busca do catálogo, estado derivado no `render()` e sessão Laravel para autenticação e carrinho. |
| **5** | **Consumo da API própria** | `App\Services\EventHubApiService` utilizando `Http::baseUrl('http://localhost:8000/api')` para todas as operações REST. |
| **6** | **Tratamento de estados de carregamento** | Diretivas `wire:loading`, `wire:loading.delay`, `wire:loading.attr="disabled"` e `wire:target` nos botões de login, checkout, exclusão, busca e salvamento de eventos. |
| **7** | **Tratamento de erros** | Exceção tipada `App\Exceptions\EventHubApiException` capturando falhas HTTP (`400`, `401`, `403`, `404`, `409`, `422`) e indisponibilidade de rede (`503`), exibindo alertas inline (`.lw-inline-alert`, `.form-error-box`) e toasts. |
| **8** | **Formulários** | Submissão reativa via `wire:submit`, binding `wire:model` / `wire:model.live`, campos dinâmicos de categorias (`addCategory`/`removeCategory`) e validação com `$this->validate()` e `@error`. |
| **9** | **Atualização da interface após CRUD** | Listeners `#[On('event-saved')]` e `#[On('event-deleted')]` disparam nova leitura na API e atualizam o DOM automaticamente sem *reload* completo. |

---

## 4. Jornada Completa Exigida na Entrega

A jornada completa de CRUD de eventos integra o front-end Livewire diretamente aos endpoints REST da Etapa 07:

1. **Consultar (`GET /api/events.php` e `GET /api/events.php?q=...`):**
   * Rota `/` (`EventCatalog`) lista eventos ativos e filtra em tempo real conforme o usuário digita no campo de busca (`wire:model.live.debounce.300ms="search"`).
   * Rota `/anunciante` (`AdvertiserDashboard`) lista os eventos do anunciante autenticado via `GET /api/events.php?anunciante_id={id}`.
2. **Visualizar (`GET /api/events.php?id={id}`):**
   * Rota `/eventos/{id}` (`EventDetails`) exibe pôster, estabelecimento, endereço, minimapa interativo, lotes disponíveis e mapa clicável de assentos numerados.
3. **Criar (`POST /api/events.php`):**
   * No painel `/anunciante`, o botão **"+ Publicar Novo Evento"** abre `EventFormModal` em modo criação, envia o payload JSON (`action: "create"`) e atualiza a listagem ao concluir.
4. **Editar (`GET /api/events.php?id={id}` + `PUT /api/events.php?id={id}`):**
   * O botão **"Editar"** no `EventCard` (em `/anunciante`) ou no topo de `EventDetails` (`/eventos/{id}`) abre `EventFormModal` preenchido com os dados atuais, submete via `PUT` para `EventRepository::update()` e reflete as alterações imediatamente na interface.
5. **Excluir (`DELETE /api/events.php?id={id}`):**
   * O botão **"Excluir"** solicita confirmação (`wire:confirm`), envia `DELETE` à API (respeitando a regra de integridade que bloqueia exclusão se houver ingressos vendidos) e remove o evento da interface.
