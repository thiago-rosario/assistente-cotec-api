# Assistente COTEC API

API Laravel para consulta de dados da COTEC a partir de mensagens recebidas pelo WhatsApp. O fluxo padrão recebe webhooks HTTP de uma instalação externa da EditaCódigo API, interpreta e processa as mensagens no Laravel, consulta Google Sheets e envia a resposta de volta ao WhatsApp pelo endpoint local da EditaCódigo.

## Visão geral

O assistente recebe mensagens de usuários, identifica a consulta solicitada, busca registros nas planilhas configuradas e devolve uma resposta amigável para o WhatsApp.

Principais capacidades:

- Receber payloads de mensagens pela rota `POST /api/whatsapp/messages`.
- Normalizar webhooks da EditaCódigo e aliases legados para `ReceivedMessageInputDTO`.
- Enfileirar o processamento e retornar `202 Accepted` rapidamente.
- Enviar respostas ao WhatsApp via `POST {EDITACODIGO_BOT_WEBHOOK_URL}`.
- Reconhecer municípios em mensagens e consultar o extrato de obras no Google Sheets.
- Expor endpoints REST para buscas em planilhas.
- Padronizar respostas no formato JSend.

## Tecnologias

- PHP 8.4 / Laravel 13
- Laravel Sanctum
- Pest 4 / PHPUnit 12
- Laravel Pint
- OpenAI PHP Laravel
- Revolution Laravel Google Sheets
- PostgreSQL
- Docker, Nginx e PHP-FPM
- Vite e Tailwind CSS 4

## Arquitetura

O projeto separa a aplicação nos módulos `src/Core` e `src/BuildPanel`, mantendo as camadas:

- `Core`: fluxo de entrada do WhatsApp, webhooks, jobs, envio de respostas e integrações compartilhadas.
- `BuildPanel`: consulta e formatação do extrato de obras por município para o WhatsApp.
- Cada módulo organiza `Domain`, `Application` e `Infra` conforme a responsabilidade.

O container de dependências é configurado pelos providers `CoreServiceProvider` e `BuildPanelServiceProvider`, registrados em `bootstrap/providers.php`.

Fonte do fluxograma em Mermaid:

```mermaid
flowchart TD
    A[Usuário envia mensagem no WhatsApp] --> B[EditaCódigo API externa na VPS]

    B --> C[POST /api/whatsapp/messages]
    C --> D[WhatsappMessageController]
    D --> E[WhatsappWebhookPayloadAdapter]
    E --> F[ReceivedMessageInputDTO]
    F --> G[AcceptIncomingWhatsappWebhookUsecase]
    G --> H[ProcessIncomingWhatsappMessageJob]

    H --> I[ProcessIncomingWhatsappWebhookUsecase]
    I --> J[ProcessWhatsappMessageUsecase]

    J --> K[BuildPanelWhatsappMessageAdapter]
    K --> M[SearchTechnicalNotebookUsecase]
    M --> L{Município reconhecido?}

    L -->|Sim| R[Repositório consulta as obras do município no Google Sheets]
    L -->|Não| Q[Resposta orienta o envio do nome do município]
    R --> U[Formatter monta o extrato consolidado]

    U --> V[WhatsappMessageSenderInterface]
    Q --> V
    V --> W[EditaCodigoWhatsappMessageSender]
    W --> Y[POST https://host.docker.internal:8443/]
    Y --> Z[EditaCódigo envia resposta no WhatsApp]
    Z --> X[Usuário recebe a resposta]
```

## Endpoints

| Método | Rota | Descrição |
| --- | --- | --- |
| `GET` | `/api/google-sheet` | Lê dados de uma planilha configurada. |
| `GET` | `/api/google-sheets/{sheetId}/search` | Busca genérica por planilha. |
| `POST` | `/api/whatsapp/messages` | Aceita uma mensagem recebida pelo WhatsApp, normaliza e despacha o processamento assíncrono. |

## Configuração

Copie o arquivo de ambiente e ajuste as variáveis necessárias:

```bash
cp .env.example .env
```

Variáveis importantes:

- `APP_PORT`: porta local usada pela aplicação, padrão `4200`.
- `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`: conexão PostgreSQL.
- `GOOGLE_SHEETS_COTEC_SPREADSHEET_ID`: ID da planilha principal da COTEC.
- `EDITACODIGO_BOT_WEBHOOK_URL`: endpoint local do bot EditaCódigo para envio de respostas, padrão `https://host.docker.internal:8443/`.
- `EDITACODIGO_BOT_USER`: usuário configurado no bot EditaCódigo.
- `EDITACODIGO_BOT_TOKEN`: token configurado no bot EditaCódigo.
- `EDITACODIGO_BOT_TIMEOUT`: timeout da chamada HTTP de envio.
- `EDITACODIGO_BOT_RETRY_TIMES`: tentativas da chamada HTTP de envio.
- `EDITACODIGO_BOT_VERIFY_TLS`: validação TLS do endpoint de envio. Use `false` quando a EditaCódigo local usar certificado self-signed em `host.docker.internal`.
- `EDITACODIGO_API_URL` e `EDITACODIGO_API_KEY`: API de licenciamento/carregamento da EditaCódigo. Não confunda com `EDITACODIGO_BOT_WEBHOOK_URL`.

As abas conhecidas da planilha COTEC estão configuradas em `config/google_sheets.php`.

## Execução local

Instale as dependências e prepare a aplicação:

```bash
composer install
npm install
php artisan key:generate
php artisan migrate
```

Suba o ambiente de desenvolvimento:

```bash
composer run dev
```

Esse comando inicia, em paralelo, o servidor Laravel, a fila, o log com Pail e o Vite.

Para executar apenas a API:

```bash
php artisan serve --port=4200
```

## Execução com Docker

Suba os containers:

```bash
docker compose up --build
```

Serviços principais:

- `nginx`: expõe a aplicação em `http://localhost:${APP_PORT:-4200}`.
- `app`: PHP-FPM com a aplicação Laravel.
- `queue`: worker de filas Laravel.
- `db`: PostgreSQL 16.

Os serviços `app` e `queue` possuem `extra_hosts` para resolver `host.docker.internal`, usado pelo Laravel dentro do Docker para acessar a EditaCódigo API executada diretamente na VPS.

## WhatsApp e EditaCódigo

No fluxo padrão, a EditaCódigo API externa envia mensagens para:

```text
POST http://127.0.0.1:4200/api/whatsapp/messages
```

A aplicação Laravel processa a mensagem em fila e envia a resposta para:

```text
POST https://host.docker.internal:8443/
```

Exemplo de webhook de entrada:

```bash
curl -X POST http://127.0.0.1:4200/api/whatsapp/messages \
  -H "Content-Type: application/json" \
  -d '{
    "customer_contact": "5571999999999",
    "content": "Olá",
    "external_id": "teste-integracao-001",
    "source": "editacodigo"
  }'
```

Resposta esperada da API Laravel:

```json
{
  "status": "success",
  "data": {
    "accepted": true,
    "external_id": "teste-integracao-001",
    "duplicate": false
  }
}
```

Payload enviado pelo Laravel para a EditaCódigo:

```json
{
  "usuario": "editacodigo_user",
  "token": "",
  "action": "EnviarMsg",
  "message": {
    "telefone": "5571999999999",
    "msg": "Resposta gerada pelo assistente",
    "id_msg": "teste-integracao-001"
  }
}
```


## Testes e qualidade

Execute os testes:

```bash
php artisan test --compact
```

Execute um teste específico:

```bash
php artisan test --compact tests/Feature/App/Http/Controllers/WhatsappMessageControllerTest.php
```

Formate arquivos PHP modificados:

```bash
vendor/bin/pint --dirty --format agent
```

## Estrutura de dados

O BuildPanel lê a aba configurada com a chave `caderno-tecnico` no Google Sheets. O repositório em `src/BuildPanel/Infra/Repository` delega a leitura da aba e o filtro por município. O `TechnicalNotebookSheetMapper` converte as linhas em registros tipados e o `WhatsappMessageResponseFormatter` reúne todos os registros retornados em um extrato.
