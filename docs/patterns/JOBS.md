# JOBS — Padrões de implementação

> Projeto: `assistente-cotec-api`  
> Destino: `docs/engineering/patterns/JOBS.md`  
> Público: agentes de Inteligência Artificial e desenvolvedores responsáveis pela criação, manutenção e refatoração de Jobs.  
> Escopo: infraestrutura de processamento assíncrono com filas Laravel.

## 1. Objetivo e aplicação

Este documento estabelece as regras de engenharia para Jobs da aplicação. Deve ser consultado antes de criar, alterar, mover ou refatorar qualquer Job, juntamente com `AGENTS.md`, `ARCHITECTURE.md`, `USECASES.md`, `INTERFACES.md`, `EXCEPTIONS.md`, `PROVIDERS.md` e as diretrizes de testes e segurança, quando disponíveis.

- **DEVE / NÃO DEVE:** requisito obrigatório.
- **RECOMENDA-SE:** padrão preferencial, cuja exceção exige justificativa técnica.
- **PODE:** recurso opcional, empregado somente quando houver necessidade comprovada.

O agente não deve introduzir abstrações, dependências, novos mecanismos de filas ou alterações de infraestrutura apenas para aplicar este documento. Deve identificar conflitos com o código existente, preservar comportamentos e sinalizar mudanças arquiteturais que exijam aprovação.

## 2. Fundamentação técnica

| Fundamento | Aplicação aos Jobs |
| --- | --- |
| Clean Architecture | O Job é um adaptador de entrada da infraestrutura; as dependências apontam para a aplicação. |
| Domain-Driven Design (DDD) | O Job pertence ao módulo responsável pela operação e utiliza a linguagem do contexto de negócio. |
| SRP — Single Responsibility Principle | Uma classe representa uma operação assíncrona, sem acumular decisões de negócio ou responsabilidades de integração. |
| DIP — Dependency Inversion Principle | A execução depende do contrato do Usecase, não de sua implementação concreta. |
| Clean Code | Nomes expressivos, tipos explícitos, fluxo legível e métodos pequenos. |
| KISS | Priorizar os recursos existentes do Laravel e a delegação direta. |
| YAGNI | Não criar Jobs, interfaces, classes-base, filas ou estratégias de retry sem necessidade real. |
| Processamento assíncrono | Separar a aceitação da operação de sua execução e considerar falhas e atrasos entre essas etapas. |
| Idempotência | Permitir reexecuções sem duplicação indevida de efeitos de negócio. |
| Resiliência | Limitar falhas, tempo de execução e tentativas; recuperar operações de maneira controlada e observável. |

A documentação oficial de Queues do Laravel 11 é a referência técnica solicitada. A versão realmente instalada deve orientar a implementação concreta (ver seção 3). As regras normativas deste guia são decisões arquiteturais do projeto, não exigências universais do framework.

## 3. Organização arquitetural e situação verificada

### 3.1. Evidências do repositório

Inspeção da branch `main`, commit [`5677eb6baecb37e4a3d177c08816ed5e07457acb`](https://github.com/thiago-rosario/assistente-cotec-api/commit/5677eb6baecb37e4a3d177c08816ed5e07457acb), em 14/12/2026:

- `composer.json` declara `laravel/framework: ^13.0`, PHP `^8.3` e mapeamentos PSR-4 `App\Core\`, `App\BuildPanel\` e `App\Contract\` para os respectivos diretórios em `src/`. O `AGENTS.md` registra Laravel 13 e PHP 8.4 como contexto do ambiente.
- O Job existente é `app/Jobs/ProcessIncomingWhatsappMessageJob.php`, com namespace `App\Jobs`. Implementa `ShouldQueue`, utiliza `Queueable`, recebe um array `readonly` e injeta `ProcessIncomingWhatsappWebhookUsecaseInterface` em `handle()`.
- `config/queue.php` define `database` como conexão padrão na ausência de configuração externa, `retry_after` padrão de 90 segundos para essa conexão, `after_commit` desativado e armazenamento padrão de falhas em `failed_jobs` (`database-uuids`).
- `docker-compose.yml` possui worker dedicado com `queue:work --tries=3 --timeout=90 --sleep=3`. O Job de WhatsApp define `tries = 3`, `timeout = 60` e `backoff()` retornando `[1, 5, 10]`.

Esses valores são evidências de configuração versionada, não uma verificação do ambiente de produção nem padrões a copiar. Há um risco na igualdade entre o timeout padrão do worker e o `retry_after` padrão da conexão: Jobs que herdarem esse timeout podem ser disponibilizados novamente antes de o worker anterior encerrar. Revisar a configuração efetiva antes de introduzir novos Jobs. O Job existente, isoladamente, declara timeout menor.

**Divergência de versão:** este documento adota o Laravel 11 como base conceitual solicitada e consulta também o Laravel 13 para compatibilidade. O agente DEVE conferir `composer.json`, `composer.lock`, a documentação da versão instalada e as instruções do `AGENTS.md` da branch de trabalho. Não deve realizar downgrade ou upgrade por conta própria.

### 3.2. Padrão de localização

O padrão para novos Jobs de módulos existentes é:

```text
src/{Module}/Infra/Jobs/{OperationName}Job.php
```

Namespace correspondente: `App\{Module}\Infra\Jobs`.

```text
src/
├── BuildPanel/
│   ├── Application/
│   │   ├── DTO/
│   │   └── Interfaces/
│   │       └── Usecase/
│   └── Infra/
│       └── Jobs/
├── Core/
│   ├── Application/
│   └── Infra/
│       └── Jobs/
app/
└── Jobs/
    └── ProcessIncomingWhatsappMessageJob.php  # localização existente
```

Os diretórios `Infra/Jobs` acima representam o padrão proposto para operações futuras, não diretórios já constatados. Não utilizar `app/{Module}/Infra/Jobs` para módulos mapeados em `src/`. `app/Jobs` permanece aceitável para Jobs legados e operações genuinamente transversais sem módulo proprietário, mediante justificativa. Não usar `Core` como depósito de operações específicas de outros módulos.

O agente NÃO DEVE mover Jobs existentes automaticamente. A mudança de classe ou namespace pode invalidar payloads serializados ainda pendentes ou armazenados em `failed_jobs`. Uma migração aprovada deve prever compatibilidade temporária ou drenagem controlada, revisão de imports, pontos de dispatch, testes, estratégia de reprocessamento e reinício dos workers. Nenhuma fila deve ser descartada para facilitar refatorações.

### 3.3. Direção das dependências

```mermaid
flowchart TD
    E[Controller / Webhook / Scheduler] --> D[Dispatch do Job]
    D --> Q[Fila Laravel]
    Q --> W[Worker Laravel]
    W --> J[Job - Infra]
    J --> I[Interface do Usecase - Application]
    U[Implementação do Usecase - Application] -. implementa .-> I
    U --> DM[Domain]
    U --> R[Portas de saída]
    RI[Implementações de infraestrutura] -. implementam .-> R
```

- O Job pode conhecer Laravel, contratos e DTOs da camada de aplicação.
- O Usecase e o Domain não devem depender de Jobs concretos, workers, `ShouldQueue`, `Queueable` ou objetos da fila Laravel.
- Quando a própria aplicação precisar solicitar uma execução assíncrona, reutilizar uma porta de saída apropriada, se existir; criar uma interface de despacho somente se o limite arquitetural realmente exigir. Sua implementação de infraestrutura despacha o Job.
- Os Service Providers do módulo resolvem as interfaces dos Usecases. Não se exige interface própria para o Job nem binding específico para a classe do Job.

## 4. Responsabilidade dos Jobs

Um Job é um componente de infraestrutura responsável por conectar o mecanismo de filas às operações da aplicação. Assim como um Controller adapta uma requisição HTTP, o Job adapta uma mensagem da fila para uma chamada ao Usecase.

O Job DEVE:

1. Receber somente os dados necessários à operação.
2. Disponibilizar uma representação serializável desses dados.
3. Resolver o contrato do Usecase por injeção de dependências em `handle()`.
4. Adaptar dados e metadados técnicos de maneira mínima, quando necessário.
5. Delegar a operação a um Usecase responsável.
6. Configurar a política de execução, falhas e concorrência quando necessário.
7. Permitir que o worker reconheça corretamente o resultado técnico da execução.

O Job NÃO DEVE:

- Implementar regras de negócio, cálculos, validações de domínio ou decisões de autorização.
- Consultar ou alterar diretamente bancos, planilhas, arquivos ou APIs externas para executar a operação de negócio.
- Injetar repositories ou serviços de domínio para substituir o Usecase.
- Realizar orquestração de múltiplos Usecases independentes; a composição de negócio pertence à aplicação.
- Produzir `JsonResponse`, códigos HTTP ou respostas de Controller.
- Conter parsing complexo, formatação extensa ou transformação de dados duplicada; reutilizar DTOs e adapters existentes.
- Conter regras de idempotência de negócio ou compensações de negócio diretamente em `failed()`.

Configuração da fila, middleware de execução e logs técnicos de falha são responsabilidades legítimas da infraestrutura. Pequenos métodos auxiliares técnicos são permitidos quando melhorarem a clareza; não extrair classes apenas para reduzir artificialmente o tamanho do Job.

## 5. Quando criar um Job

Criar um Job quando a execução puder ser desacoplada de quem solicita a operação e existir benefício verificável, como redução da latência, absorção de picos ou recuperação de falhas transitórias.

| Cenário | Decisão recomendada |
| --- | --- |
| Webhook de WhatsApp que precisa ser aceito rapidamente e processado posteriormente | Job; preservar o identificador da mensagem e a ordem necessária. |
| Processamento de PDF, geração de relatório ou importação volumosa | Job se a execução for demorada e o arquivo estiver acessível ao worker. |
| Sincronização de dados de planilhas ou serviços externos | Job quando puder ser eventual e houver política segura de repetição. |
| Integração externa com latência variável ou indisponibilidade temporária | Job se o chamador não precisar do resultado imediato e a repetição for segura. |
| Operação que exige novas tentativas após falha transitória | Job se a operação tolerar execução posterior e possuir estratégia de idempotência. |
| Consulta usada imediatamente para retornar dados em HTTP | Usecase síncrono, salvo redesenho explícito do contrato da API. |
| Validação, cálculo simples, transformação de DTO ou leitura rápida | Não criar Job apenas para dividir código. |
| Operação que precisa participar atomicamente da transação corrente | Manter síncrona; colocar somente os efeitos posteriores compatíveis na fila. |
| Operação sem necessidade de processamento em segundo plano | Não criar Job como fachada de um Usecase síncrono. |

Antes de criar, o agente DEVE identificar o módulo proprietário, o Usecase existente, a necessidade assíncrona, o mecanismo de aceitação, o momento de execução, os efeitos repetíveis, as dependências externas e a forma de observar o resultado. Se houver exigência de entrega durável, não confundir trabalho após resposta HTTP com persistência em fila.

Não transformar indiscriminadamente integrações externas em Jobs. Uma leitura indispensável à resposta pode permanecer síncrona, com timeout adequado. Não usar `dispatchSync()` como solução habitual quando o Usecase pode ser chamado diretamente. Um Job com `ShouldQueue` executado na conexão `sync` não representa processamento assíncrono real.

## 6. Padrões obrigatórios de implementação

### 6.1. Nomenclatura e estrutura

- Utilizar `declare(strict_types=1);`.
- Nome da classe e do arquivo em PascalCase, com sufixo obrigatório `Job`.
- Expressar uma operação por verbo e objeto, em inglês, conforme os padrões existentes: `ProcessIncomingWhatsappMessageJob`, `SynchronizeBuildPanelJob`, `ProcessInspectionReportJob`.
- Não usar nomes genéricos como `GenericJob`, `WorkerJob`, `ProcessJob` ou `ExecuteTaskJob`.
- Implementar `Illuminate\Contracts\Queue\ShouldQueue` em Jobs destinados à fila.
- Utilizar preferencialmente `Illuminate\Foundation\Queue\Queueable`, conforme o Job existente. Não duplicar traits já agregadas por ele.
- Declarar tipos de propriedades, argumentos e retornos; usar `void` em `handle()` e `failed()`.
- Preferir promoção de propriedades no construtor e `private readonly` para dados imutáveis. Não tornar a classe inteira `readonly`, pois os recursos nativos da fila mantêm estado mutável.
- O construtor transporta dados, não executa a operação nem realiza I/O.

### 6.2. Injeção de dependências

O Usecase DEVE ser recebido por sua interface em `handle()`. A instância executável não deve ser serializada junto com os dados do Job. Respeitar a assinatura real do contrato (`__invoke()` quando adotado pelo projeto).

Não instanciar Usecases concretos com `new`, não resolver o Usecase por `app()` dentro de `handle()` e não fazer binding Job → interface artificial. O container do Laravel resolve os parâmetros de `handle()` a partir dos bindings existentes dos Usecases.

### 6.3. Payload e serialização

- Preferir identificadores estáveis, escalares, arrays pequenos tipados via PHPDoc e DTOs de aplicação comprovadamente serializáveis.
- Definir se o Usecase precisa de um snapshot no momento do dispatch ou do estado atual no momento da execução. Não trocar uma semântica pela outra durante refatorações.
- Para arquivos, transportar uma referência persistente, identificador ou caminho em storage acessível ao worker. Não transportar `UploadedFile`, streams, recursos PHP, binários extensos ou caminhos temporários locais de uma requisição.
- Não transportar `Request`, `Response`, closures arbitrárias, serviços, clientes HTTP, conexões, containers, credenciais ou objetos não serializáveis.
- Evitar modelos Eloquent completos e relações carregadas. Quando justificado, considerar que o Laravel restaura modelos a partir de seus identificadores, podendo encontrar estado diferente ou registro removido. Não ignorar modelos ausentes automaticamente sem decisão explícita.
- Minimizar dados pessoais (por exemplo, telefone e conteúdo de mensagem), segredos e metadados desnecessários. Proteger acesso a filas e falhas; usar `ShouldBeEncrypted` quando o payload sensível for indispensável e a política de chaves permitir. Criptografia não substitui controle de acesso nem higienização de logs.
- Considerar compatibilidade de payloads pendentes ao alterar propriedades, namespaces e DTOs.

### 6.4. Exemplo de referência — delegação mínima

Exemplo ilustrativo para um futuro Job modular. O contrato `SynchronizeBuildPanelUsecaseInterface` e o identificador `$synchronizationId` são hipotéticos: não devem ser criados automaticamente se houver um contrato equivalente ou se a operação não existir.

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Jobs;

use App\BuildPanel\Application\Interfaces\Usecase\SynchronizeBuildPanelUsecaseInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SynchronizeBuildPanelJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly string $synchronizationId,
    ) {}

    public function handle(SynchronizeBuildPanelUsecaseInterface $usecase): void
    {
        $usecase($this->synchronizationId);
    }
}
```

O exemplo demonstra exclusivamente a estrutura mínima. Antes de utilizar em produção, definir política de tentativas/timeout herdada ou específica, observabilidade terminal, tratamento de falhas e idempotência conforme as seções seguintes. Não copiar parâmetros fictícios nem alterar contratos reais para se adequar ao exemplo.

Exemplo de dispatch na borda de infraestrutura (após a aceitação e quando existir o identificador real):

```php
SynchronizeBuildPanelJob::dispatch($synchronizationId);
```

## 7. Resiliência e confiabilidade

### 7.1. Princípios gerais

Assumir que uma operação pode ser executada mais de uma vez, inclusive depois de concluir um efeito externo, mas antes de confirmar o sucesso à fila. Não assumir entrega ou execução exatamente uma vez, nem ordem global de execução.

Toda operação assíncrona DEVE possuir uma política de falhas e execução identificável. A configuração do worker pode ser suficiente para Jobs simples; os parâmetros específicos são obrigatórios quando os defaults não atenderem à operação. Não adotar valores universais. Justificar limites considerando duração observada, tamanho do trabalho, SLA, janela de validade, disponibilidade do provedor, custo, limites de API, concorrência e configuração do worker.

### 7.2. `tries` — limite de tentativas

- Usar `public int $tries` quando a operação necessitar de um limite diferente do worker. O valor do Job prevalece sobre a opção `--tries` quando definido; a primeira execução conta como tentativa.
- Dimensionar o limite para evitar insistência inútil em falhas permanentes e permitir recuperação de falhas temporárias.
- Liberações com `release()` e contenções de middleware podem consumir tentativas mesmo sem execução completa do Usecase. Considerar esse consumo ao dimensionar a política.
- Não definir tentativas ilimitadas (`0`) sem um limite temporal ou outro mecanismo explícito e justificado. Considerar `$maxExceptions` se falhas por exceção precisarem de limite independente.

### 7.3. `timeout` — limite de duração por execução

- Usar `public int $timeout` quando o tempo permitido diferir do worker. Definir também timeouts de conexão/leitura nas integrações; o limite do Job não substitui esses controles.
- Para drivers com `retry_after`, manter o timeout efetivo de cada Job **estritamente menor** do que o prazo de nova disponibilização, com margem operacional. Para SQS, coordenar com o visibility timeout da fila.
- O timeout do Job tem precedência sobre o timeout padrão do worker; verificar ambos, assim como a extensão PCNTL e o comportamento real do ambiente CLI.
- Considerar `public bool $failOnTimeout = true` quando expirar deve encerrar definitivamente a tentativa de processamento, sem repetição automática. Não usar indiscriminadamente; avaliar se repetir é seguro e útil.
- O timeout pode encerrar o processo sem concluir `finally` ou logs locais. Não depender de limpeza em memória para garantir consistência.
- Dividir trabalhos excessivamente longos em unidades de negócio independentes quando houver benefício, em vez de aumentar indefinidamente os limites.

### 7.4. `backoff` — intervalo entre tentativas

- Definir `public int $backoff` ou `backoff(): int|array` quando a repetição imediata for inadequada. Para arrays, documentar `list<int>`: os valores representam segundos; o último intervalo é reutilizado nas tentativas seguintes.
- Preferir intervalos crescentes para indisponibilidade externa. Considerar jitter limitado quando muitos Jobs puderem repetir simultaneamente e respeitar `Retry-After` quando disponível.
- Calcular intervalos em função da janela máxima de validade e do orçamento de tentativas. Não duplicar retries agressivos do cliente HTTP com retries do Job sem avaliar a multiplicação total de chamadas.
- Não usar `sleep()` para aguardar nova tentativa no worker. Se a falha exigir um intervalo específico, considerar `release($delay)` com retorno imediato e classificação explícita; nunca continuar a operação depois de liberar o Job.

### 7.5. `retryUntil()` — prazo de validade

Utilizar quando a operação deve deixar de ser tentada após um instante de negócio ou operacional, por exemplo uma janela de sincronização ou validade de uma solicitação.

- Retornar um `DateTime` ou `DateTimeInterface` compatível com a versão instalada; o prazo deve ser finito e estável para a mesma operação. Preferir transportar a data de expiração original quando ela tiver significado de negócio.
- Na implementação padrão do Laravel, a janela temporal prevalece sobre o limite de tentativas quando ambos são definidos. Não pressupor que serão aplicados cumulativamente. Conferir a versão instalada e usar um mecanismo explícito se ambos os limites forem necessários.
- O prazo controla a possibilidade de novas execuções, não substitui o timeout de uma execução já iniciada.
- Não renovar o prazo artificialmente a cada retry ou reprocessamento manual sem decisão de negócio.

Exemplo de método opcional, supondo que `$expiresAt` seja uma propriedade `readonly` do tipo `DateTimeImmutable` recebida no construtor:

```php
public function retryUntil(): \DateTimeInterface
{
    return $this->expiresAt;
}
```

### 7.6. Falhas transitórias e permanentes

| Categoria | Exemplos | Conduta |
| --- | --- | --- |
| Transitória | Timeout de rede, indisponibilidade temporária, HTTP 429/503, deadlock recuperável | Propagar exceção apropriada ou liberar explicitamente com atraso quando necessário; repetir somente com segurança. |
| Permanente para a entrada atual | Payload inválido, regra de domínio definitivamente violada, recurso definitivamente inexistente | Não repetir cegamente. Marcar falha terminal ou concluir como resultado esperado somente se o contrato de negócio assim definir. |
| Configuração / credencial | Credencial revogada, permissão ausente, configuração incorreta | Diagnosticar e alertar; não insistir com a mesma configuração. Pode permitir reprocessamento após correção. |
| Resultado externo incerto | Timeout após envio de mensagem ou escrita em planilha | Não assumir que o efeito falhou. Consultar estado externo ou reconciliar antes de repetir, conforme o contrato do provedor. |
| Erro inesperado de programação | TypeError, violação de invariantes inesperada | Propagar, observar e corrigir; limitar tentativas. Nunca mascarar como sucesso. |

A classificação depende do contexto: nem todo 4xx é permanente (429, por exemplo), nem todo 5xx pode ser repetido com segurança. O Usecase e os adapters de saída devem representar as falhas com significado suficiente para a infraestrutura escolher a política técnica. O Job não deve interpretar textos de mensagens de erro nem criar regra de domínio a partir de status HTTP do provedor.

**Regra obrigatória:** não capturar `Throwable` ou `Exception` e apenas registrar, retornando normalmente. O worker interpretaria a execução como concluída. Se necessário, registrar contexto sanitizado e relançar a mesma exceção ou encapsulá-la preservando `previous`, conforme `EXCEPTIONS.md`.

Para falhas explicitamente classificadas como permanentes, o Job pode chamar `$this->fail($exception)` e retornar imediatamente; essa decisão técnica não deve ocultar a falha. Não criar tipos de exceção artificiais se os contratos existentes já representarem a classificação. Resultados de negócio esperados podem concluir sem exceção somente quando isso estiver especificado pelo Usecase; um retorno de erro não tratado não pode ser confundido com sucesso da fila.

### 7.7. `failed()` — tratamento terminal

O método `failed(?Throwable $exception): void` deve tratar a falha terminal, e não cada tentativa transitória. Em conformidade com a orientação existente no repositório, novos Jobs devem ter tratamento terminal explícito, normalmente por `failed()`. Uma política central equivalente, já existente e comprovada, pode evitar duplicação mediante justificativa e aprovação do padrão aplicável.

Responsabilidades permitidas:

- Registrar falha terminal com identificador de correlação, classe do Job, categoria da exceção e contexto técnico sanitizado.
- Emitir alerta ou delegar tratamento terminal a um Usecase apropriado quando houver requisito de negócio (ex.: atualizar estado persistido de uma operação).
- Liberar recursos técnicos cuja propriedade seja comprovada. Nunca remover indiscriminadamente a reserva de outra execução ou a evidência de uma operação concluída.

O Laravel pode reconstruir a instância antes de chamar `failed()`: não depender de propriedades alteradas em `handle()`, nem presumir que a contagem de tentativas ou o objeto de fila estará disponível nesse callback. Utilizar dados do payload ou estado durável. A assinatura recebe a exceção, não dependências adicionais injetadas como em `handle()`. Para tratamento de negócio terminal, reutilizar listener de falha com injeção de contrato, quando adequado, ou justificar resolução localizada do contrato no callback (nunca no construtor).

Exemplo técnico opcional, com `$synchronizationId` persistido no payload do exemplo anterior:

```php
public function failed(?\Throwable $exception): void
{
    \Illuminate\Support\Facades\Log::error('build_panel_sync_failed', [
        'synchronization_id' => $this->synchronizationId,
        'exception_class' => $exception === null ? null : $exception::class,
    ]);
}
```

Não disparar o próprio Job novamente em `failed()` para contornar os limites de tentativas. O callback também deve tolerar repetição e falhas; erros secundários de limpeza devem ser observáveis sem apagar a causa original. O mecanismo de failed jobs e monitoramento é necessário mesmo quando o callback existe.

### 7.8. `ShouldBeUnique` — deduplicação de dispatch

Utilizar quando dois enfileiramentos para a mesma operação lógica forem redundantes, por exemplo uma sincronização que pode ser coalescida sem perda de informação.

- Implementar `ShouldBeUnique` adicionalmente a `ShouldQueue`. Definir `uniqueId(): string` com chave de negócio estável e, quando necessário, `uniqueFor` com duração adequada ao tempo de espera e de processamento.
- Todos os processos que despacham ou executam devem utilizar cache compartilhado com suporte a locks atômicos. Validar o driver e a configuração efetiva; não pressupor cache distribuído.
- Considerar que a expiração do lock permite outro dispatch mesmo que o trabalho anterior ainda não tenha terminado; o lock é normalmente liberado ao concluir ou esgotar tentativas.
- Não usar chave global quando operações de entidades diferentes precisam coexistir. Não descartar eventos distintos apenas porque se referem ao mesmo recurso.
- As restrições de unicidade não são aplicadas aos Jobs dentro de batches. Não presumir que inserções diretas no backend, execução síncrona ou todos os caminhos de dispatch passem pela mesma aquisição de lock.
- `ShouldBeUniqueUntilProcessing` pode ser usado quando a deduplicação só deve durar até o início do processamento; não impede concorrência durante a execução.

Exemplo de chave em uma classe que também implementa `ShouldBeUnique`:

```php
public function uniqueId(): string
{
    return $this->synchronizationId;
}
```

### 7.9. `WithoutOverlapping` — controle de concorrência durante a execução

Utilizar quando duas operações não podem modificar o mesmo recurso simultaneamente, ainda que ambas devam ser processadas. O middleware mantém um lock durante a execução; não impede por si só que ambos os Jobs sejam enfileirados.

- Retornar `WithoutOverlapping` em `middleware(): array`, com chave específica do recurso protegido.
- `releaseAfter($seconds)` define espera antes de nova tentativa quando houver contenção. `expireAfter($seconds)` define expiração do lock para recuperação após interrupções. Ajustar ambos ao tempo real de execução e aos limites de tentativa.
- `shared()` permite compartilhar a chave entre classes de Jobs diferentes que disputem o mesmo recurso. Usar somente quando ambas realmente precisarem de exclusão mútua.
- `dontRelease()` elimina o Job que não conseguiu o lock. Só utilizar quando perder aquela execução for comprovadamente aceitável.
- A contenção pode consumir tentativas. Monitorar esse comportamento e impedir starvation ou reprocessamentos excessivos.
- Não utilizar `WithoutOverlapping::untilProcessing()`: não é a API desse middleware. A liberação antecipada da unicidade pertence ao contrato `ShouldBeUniqueUntilProcessing`.

Exemplo de composição, assumindo propriedades tipadas `$resourceId`, `$overlapRetryDelaySeconds` e `$lockExpirationSeconds` previamente definidas de acordo com a operação:

```php
/** @return list<\Illuminate\Queue\Middleware\WithoutOverlapping> */
public function middleware(): array
{
    return [
        (new \Illuminate\Queue\Middleware\WithoutOverlapping(
            'build-panel:'.$this->resourceId,
        ))->releaseAfter($this->overlapRetryDelaySeconds)
            ->expireAfter($this->lockExpirationSeconds),
    ];
}
```

Não impor este middleware a todos os Jobs. Para recursos independentes, a concorrência é desejável. Verificar também se operações síncronas ou outros processos acessam o mesmo recurso fora do middleware; quando necessário, proteger invariantes no armazenamento (transações, restrições únicas, locks de linha ou controle otimista).

### 7.10. `afterCommit()` — consistência transacional

Utilizar quando um Job depender de registros criados ou modificados em uma transação de banco ainda aberta.

```php
SynchronizeBuildPanelJob::dispatch($synchronizationId)->afterCommit();
```

- Com o despacho após commit, o worker não deverá receber o Job antes da confirmação da transação relevante. Em rollback, o despacho pendente é descartado.
- Se a conexão de fila já estiver configurada com `after_commit = true`, avaliar a necessidade de explicitar o comportamento no dispatch. No repositório analisado, o default versionado é `false`.
- Não utilizar `afterCommit()` indiscriminadamente em operações independentes de transações.
- Não confundir esta proteção com atomicidade entre sistemas: pode ocorrer falha depois do commit do banco e antes de publicar na fila. Se a operação exigir garantia durável de publicação, avaliar padrão Transactional Outbox com reconciliação, mediante requisito real e decisão arquitetural aprovada.

### 7.11. Idempotência de negócio — requisito independente

A operação delegada pelo Job DEVE ser segura para repetição. Idempotência significa que repetir a mesma operação lógica não produz efeitos de negócio indevidos adicionais; não significa que o código só será executado uma vez.

Para operações com efeitos persistentes ou externos, o agente deve:

1. Identificar uma chave de operação estável (por exemplo, ID externo de mensagem, ID de solicitação ou ID do relatório e versão da operação).
2. Definir onde a evidência de processamento será persistida e por quanto tempo. A retenção deve abranger a janela de entregas repetidas e reprocessamentos autorizados.
3. Garantir aquisição atômica da operação, evitando sequências vulneráveis de leitura e escrita. Utilizar restrições únicas, atualizações condicionais, transações ou mecanismos já disponíveis e apropriados.
4. Distinguir operações em andamento, concluídas e falhas/pendentes de reconciliação quando a complexidade exigir. Não marcar como concluída antes do efeito correspondente.
5. Para efeitos externos, utilizar chave de idempotência do provedor quando suportada, upsert determinístico ou consulta/reconciliação por identificador estável. Se o efeito for incerto e o provedor não oferecer deduplicação, documentar a limitação e evitar retries cegos.
6. Permitir recuperação após interrupção parcial, protegendo a propriedade de reservas e impedindo que uma tentativa antiga apague estado de uma nova execução.

Exemplos aplicados ao projeto:

- WhatsApp: distinguir recebimento duplicado do webhook, reexecução de processamento e envio duplicado de resposta. Uma reserva de recebimento em cache não prova que a resposta externa foi enviada exatamente uma vez.
- Relatórios: usar a identidade lógica do relatório para não gerar cópias indevidas no storage ou no catálogo após um retry.
- Sincronização: preservar a identidade/versionamento do recurso e evitar sobrescrever dados mais recentes com uma execução atrasada.

**`ShouldBeUnique` não substitui idempotência. `WithoutOverlapping` não substitui idempotência. Locks e tentativas limitadas não garantem execução exatamente uma vez.**

| Mecanismo | Problema tratado | Não garante |
| --- | --- | --- |
| `ShouldBeUnique` | Dispatch redundante durante a vigência do lock | Ausência de reexecução depois de falhas ou expiração |
| `WithoutOverlapping` | Execução simultânea sobre recurso protegido | Ausência de duplicação em execuções sequenciais |
| Idempotência | Efeitos indevidos em reexecuções | Ordem global ou exclusão mútua universal |
| `afterCommit()` | Disponibilidade de dados após transação | Entrega atômica entre sistemas independentes |

O controle da idempotência de negócio pertence ao Usecase e aos contratos de persistência/integração utilizados por ele. O Job pode transportar a chave e aplicar controles de infraestrutura, mas não deve assumir a lógica de consistência do negócio.

## 8. Failed Jobs e operação dos workers

O ambiente que executar filas duráveis DEVE manter o armazenamento de falhas habilitado, com acesso restrito, retenção definida e possibilidade de diagnóstico e recuperação. Monitorar backlog, idade das mensagens, tempo de processamento, falhas terminais, retries, contenção e saúde dos workers. Logs devem conter contexto de correlação sem payloads integrais, dados pessoais desnecessários, tokens ou credenciais.

Comandos operacionais de referência (não executar em produção sem autorização):

```bash
php artisan queue:failed
php artisan queue:retry <id>
php artisan queue:forget <id>
php artisan queue:prune-failed --hours=<retencao_em_horas>
php artisan queue:restart
```

- `queue:failed`: inspecionar falhas armazenadas.
- `queue:retry`: reprocessar somente após classificar a causa, corrigir problemas, validar prazo, compatibilidade do payload e segurança da repetição. O operador deve observar o resultado.
- `queue:forget` e `queue:prune-failed`: remover registros de falha mediante política de retenção, sem tratar exclusão como solução do problema.
- `queue:restart`: solicitar reinício gracioso de workers após implantação, garantindo que o gerenciador de processos os inicialize novamente. Verificar o comportamento do container e do cache de sinalização.

Não executar `queue:retry all`, `queue:flush`, `queue:clear` ou limpezas destrutivas de maneira automática. Antes de alterar filas, nomes, conexões, timeout ou escala, revisar capacidade do worker e impacto em Jobs pendentes. Não introduzir Redis, Horizon ou serviços externos exclusivamente para seguir este guia; avaliar quando a operação justificar (Horizon requer Redis).

Utilizar filas dedicadas, rate limiting, throttling de exceções, batches ou chains somente quando houver requisitos de isolamento, capacidade, ordem ou acompanhamento. Configurar workers para consumir as filas correspondentes. Um batch não equivale a uma transação atômica de negócio; uma chain não estabelece ordenação global.

## 9. Aplicação ao Job existente de WhatsApp

`app/Jobs/ProcessIncomingWhatsappMessageJob.php` já apresenta elementos adequados: `strict_types`, sufixo `Job`, `ShouldQueue`, `Queueable`, payload `readonly`, injeção de interface em `handle()` e política de execução explícita. O contrato verificado recebe `ReceivedMessageInputDTO` e opcionalmente o número da tentativa, retornando um array.

Em futura refatoração autorizada:

- Preservar o contrato real `ProcessIncomingWhatsappWebhookUsecaseInterface` e a semântica da chamada. Verificar se o retorno representa falhas que deveriam ser propagadas ao worker.
- Avaliar se a construção do DTO e normalizações privadas devem reutilizar adapters existentes ou permanecer como adaptação mínima. Não criar novos componentes sem necessidade.
- Revisar a liberação da reserva `whatsapp:incoming:{externalId}` em `failed()`: confirmar propriedade do lock, estado final e riscos de envio duplicado. O `Cache::forget()` por chave, isoladamente, não demonstra essas garantias.
- Revisar a dependência de `attempts()` no callback terminal e a exposição de dados pessoais e conteúdo de exceções nos logs.
- Revisar o orçamento combinado de retries, timeout efetivo e `retry_after`, sobretudo para Jobs que herdem a configuração padrão.

Esses pontos são oportunidades de revisão identificadas pela leitura estática. Não constituem diagnóstico de incidentes reais nem autorização para alterar o comportamento existente.

## 10. Testes obrigatórios

Utilizar o framework e a organização de testes da branch atual (o repositório analisado declara Pest 4). O agente deve ativar as instruções de testes do projeto e executar os testes relevantes após alterações de código.

| Cenário | Verificação |
| --- | --- |
| Delegação | Mock do contrato do Usecase; conferir argumentos, identidade da operação e número de chamadas. |
| Dispatch | `Queue::fake()` / `Bus::fake()` conforme o mecanismo testado; verificar classe e payload corretos. |
| Falha transitória | Verificar que a exceção é propagada ou que a liberação tem comportamento explícito. |
| Falha permanente | Verificar falha terminal sem insistência indevida, incluindo o caminho que chama `fail()` quando aplicável. |
| Callback terminal | Confirmar contexto sanitizado, delegação de tratamento quando necessária e ausência de dependência de estado efêmero de `handle()`. |
| Serialização | Exercitar payload representativo e sua restauração, especialmente após alterações de DTOs. |
| Idempotência | Executar a mesma operação duas vezes e comprovar que efeitos persistentes/externos não são duplicados. |
| Concorrência e unicidade | Quando utilizadas, testar o lock compartilhado, chaves distintas, contenção, recuperação e efeito de novas tentativas. |
| Transações | Quando aplicável, comprovar dispatch após commit e ausência de dispatch em rollback. |
| Configuração efetiva | Quando alterada, validar worker, retry_after/visibilidade, timeout e armazenamento de falhas em ambiente representativo. |

Fakes verificam a intenção de despacho, não a execução real do worker, os retries, a serialização completa ou a segurança do lock distribuído. Combinar testes unitários com integração usando driver/cache apropriados em ambiente isolado para as propriedades que exigirem comportamento real. Não chamar serviços reais de produção nos testes.

## 11. Checklist obrigatório para agentes de IA

Antes de concluir uma criação ou refatoração, verificar:

- [ ] Existe motivo concreto para processamento assíncrono.
- [ ] O módulo, namespace e diretório seguem o autoload e a arquitetura da branch.
- [ ] O Job possui `strict_types`, PascalCase, sufixo `Job`, tipos explícitos, `ShouldQueue` e traits adequadas.
- [ ] O construtor recebe apenas dados necessários e serializáveis; propriedades imutáveis são `readonly` quando apropriado.
- [ ] `handle()` recebe a interface real do Usecase e delega a operação; não contém regras de negócio.
- [ ] Não foram criados interfaces do Job, bindings, abstrações ou dependências desnecessárias.
- [ ] Tentativas, timeout, backoff e prazo têm política identificável e justificativa quando específicos; timeout e visibilidade são compatíveis.
- [ ] Falhas transitórias, permanentes e resultados externos incertos têm tratamento seguro; exceptions não são silenciosamente ignoradas.
- [ ] O tratamento terminal e os registros de falhas são observáveis e não expõem segredos.
- [ ] Os efeitos de negócio toleram duplicações, falhas parciais e reprocessamento; unicidade e concorrência foram avaliadas separadamente.
- [ ] Transações, disponibilidade de arquivos, ordenação e estado atual versus snapshot foram avaliados quando aplicáveis.
- [ ] A mudança é compatível com Jobs já enfileirados ou possui plano de migração aprovado.
- [ ] Os testes relevantes foram criados/atualizados e executados; limitações de verificação foram comunicadas.

**Regra final:** o Job transporta dados, configura a execução assíncrona e delega a operação. O Usecase executa a lógica da aplicação. O Domain protege as regras de negócio. A fila não deve determinar a arquitetura interna da aplicação.

## 12. Referências

### Documentação oficial

- Laravel 11 — [Queues](https://laravel.com/docs/11.x/queues) (criação de Jobs, injeção, unicidade, middleware, transações, retries, workers e falhas).
- Laravel 13 — [Queues](https://laravel.com/docs/13.x/queues) (compatibilidade com a versão declarada no repositório inspecionado).
- Laravel 11 — [Service Container](https://laravel.com/docs/11.x/container).
- Laravel 11 — [Cache: Atomic Locks](https://laravel.com/docs/11.x/cache#atomic-locks).

### Engenharia de software

- MARTIN, Robert C. *Clean Code*. Prentice Hall, 2008.
- MARTIN, Robert C. *Clean Architecture*. Prentice Hall, 2017.
- MARTIN, Robert C. [The Clean Architecture](https://blog.cleancoder.com/uncle-bob/2012/08/13/the-clean-architecture.html), 2012.
- MARTIN, Robert C. [The Single Responsibility Principle](https://blog.cleancoder.com/uncle-bob/2014/05/08/SingleReponsibilityPrinciple.html), 2014.
- EVANS, Eric. *Domain-Driven Design: Tackling Complexity in the Heart of Software*. Addison-Wesley, 2003.
- FOWLER, Martin. *Refactoring: Improving the Design of Existing Code*. 2. ed., Addison-Wesley, 2018.

### Evidências do projeto

Arquivos consultados no commit `5677eb6baecb37e4a3d177c08816ed5e07457acb`:

- [`composer.json`](https://github.com/thiago-rosario/assistente-cotec-api/blob/5677eb6baecb37e4a3d177c08816ed5e07457acb/composer.json) e [`AGENTS.md`](https://github.com/thiago-rosario/assistente-cotec-api/blob/5677eb6baecb37e4a3d177c08816ed5e07457acb/AGENTS.md).
- [`ProcessIncomingWhatsappMessageJob.php`](https://github.com/thiago-rosario/assistente-cotec-api/blob/5677eb6baecb37e4a3d177c08816ed5e07457acb/app/Jobs/ProcessIncomingWhatsappMessageJob.php).
- [`ProcessIncomingWhatsappWebhookUsecaseInterface.php`](https://github.com/thiago-rosario/assistente-cotec-api/blob/5677eb6baecb37e4a3d177c08816ed5e07457acb/src/Core/Application/Interfaces/Usecase/ProcessIncomingWhatsappWebhookUsecaseInterface.php).
- [`config/queue.php`](https://github.com/thiago-rosario/assistente-cotec-api/blob/5677eb6baecb37e4a3d177c08816ed5e07457acb/config/queue.php) e [`docker-compose.yml`](https://github.com/thiago-rosario/assistente-cotec-api/blob/5677eb6baecb37e4a3d177c08816ed5e07457acb/docker-compose.yml).
- [Skill de Laravel — regras de filas](https://github.com/thiago-rosario/assistente-cotec-api/blob/5677eb6baecb37e4a3d177c08816ed5e07457acb/.agents/skills/laravel-best-practices/rules/queue-jobs.md). Em caso de divergência de API ou semântica, conferir a documentação e a implementação do framework da versão instalada.

Os exemplos são ilustrativos. Este guia não altera o repositório, a configuração operacional nem a versão do framework.
