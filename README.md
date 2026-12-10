# EventHub — Plataforma de Venda e Validação de Ingressos

Aplicação web full-stack desenvolvida para a disciplina de **Construção de Software**, evoluída até a **Etapa 08** com front-end reativo em **Laravel 13 + Livewire 4.4** consumindo a **API REST em PHP 8 + PDO + MySQL 8.0** desenvolvida na Etapa 07.

## Arquitetura e Estrutura de Diretórios

```text
EventHub/
├── api/                     # Endpoints REST JSON da Etapa 07 (auth, users, events [GET/POST/PUT/DELETE], orders, tickets, validate)
├── database/
│   └── schema.sql           # DDL das 6 tabelas (3FN) e carga inicial (seed)
├── docs/
│   ├── etapa-07.md          # DER, Dicionário de Dados e Contratos REST
│   ├── etapa-08.md          # Arquitetura Laravel + Livewire, Estado, Componentes e Jornada CRUD
│   └── eventhub-postman.json# Coleção Postman v2.1 para testes da API
├── frontend-laravel/        # Aplicação Front-End Laravel 13 + Livewire 4.4 (Etapa 08)
│   ├── app/
│   │   ├── Exceptions/      # EventHubApiException
│   │   ├── Livewire/        # 13 componentes reativos (EventCatalog, EventCard, EventDetails, EventFormModal, AdvertiserDashboard, etc.)
│   │   ├── Services/        # EventHubApiService (cliente HTTP para localhost:8000/api)
│   │   └── Support/         # QrSvgHelper (QR Code SVG determinístico e minimapa)
│   ├── resources/views/     # Layout base e views Blade dos componentes Livewire
│   └── routes/web.php       # Rotas da aplicação Laravel
├── src/                     # Camada PDO/Repositories da API (Etapa 07)
├── docker-compose.yml       # Banco de dados MySQL 8.0 (porta 3307)
└── router.php               # Roteador do servidor embutido da API PHP (porta 8000)
```

## Como Executar Localmente (Etapa 08)

### 1. Subir o banco MySQL 8.0 e a API REST (Terminal 1 — Porta `8000`)
```bash
docker compose up -d
php -S localhost:8000 router.php
```

### 2. Iniciar o Front-End Laravel + Livewire (Terminal 2 — Porta `8001`)
```bash
cd frontend-laravel
composer install
cp -n .env.example .env && php artisan key:generate
php artisan serve --port=8001
```
Acesse **`http://localhost:8001`** no navegador.

## Credenciais de Teste

| Perfil | E-mail / Login | Senha | Permissões |
| :--- | :--- | :--- | :--- |
| **Cliente** | `maximusrosadonascimento@gmail.com` | `1234` | Consultar catálogo, visualizar detalhes/assentos, comprar ingressos e exibir QR Codes. |
| **Anunciante** | `anunciante@eventhub.com` | `1234` | Jornada CRUD completa de eventos (consultar, visualizar, criar, editar, excluir) e vínculo de validadores. |
| **Validador** | `validador@eventhub.com` | `1234` | Consultar QR Codes na portaria e confirmar check-in único. |
