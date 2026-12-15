# SERVICES — Padrões de implementação

> Projeto: `assistente-cotec-api` | Laravel / PHP | Guia normativo para agentes de IA

## 1. Objetivo

Estabelecer regras para criação, alteração e refatoração de Services, garantindo baixo acoplamento, alta coesão, responsabilidades bem delimitadas, contratos explícitos e testabilidade. O agente deve aplicar este documento em conjunto com `ARCHITECTURE.md`, `CODING_STANDARDS.md`, `NAMING_CONVENTIONS.md`, `USECASES.md`, `INTERFACES.md`, `REPOSITORIES.md`, `ADAPTERS.md`, `EXCEPTIONS.md` e `TESTING_GUIDELINES.md`, quando disponíveis.

**Regra inegociável do projeto: todo Service implementado pela aplicação DEVE possuir e implementar uma interface explícita.** A regra vale também para Services de uso interno, com uma única implementação ou sem dependências externas. Não se aplica a classes do framework ou de bibliotecas de terceiros, nem exige criar Services para todo método auxiliar.

Neste documento, DEVE e NÃO DEVE indicam regras obrigatórias; PREFIRA indica uma orientação aplicável conforme o contexto. Em caso de conflito com a arquitetura aprovada, o agente deve identificar o conflito antes de introduzir uma nova estrutura.

## 2. Fundamentação técnica

| Princípio | Aplicação nos Services |
| --- | --- |
| Clean Code | Nomes expressivos, métodos coesos, fluxo legível e contratos claros. |
| SRP | Uma responsabilidade e um motivo de mudança relacionado ao seu propósito. |
| DIP | Consumidores dependem de abstrações; detalhes concretos ficam atrás dos contratos. |
| ISP | Interfaces pequenas e coesas, sem operações que seus consumidores não precisam conhecer. |
| LSP | Implementações substituíveis devem preservar a semântica do contrato. |
| DDD | Preservar o comportamento das Entities e Value Objects; usar Domain Services quando a operação não pertence naturalmente a esses objetos. |
| Clean Architecture | Dependências apontam para as camadas internas; domínio não depende de infraestrutura. |
| DRY / KISS / YAGNI | Centralizar conhecimento duplicado quando ele representa a mesma responsabilidade, manter a solução simples e evitar abstrações especulativas. |

SRP não significa que toda classe deve ter somente um método. Uma classe pode expor várias operações desde que pertençam à mesma responsabilidade. A obrigatoriedade de interface para cada Service é uma convenção específica deste projeto, não uma exigência universal de DDD, SOLID ou Laravel.

## 3. Responsabilidade e limites

Um Service encapsula uma capacidade específica que tem significado próprio dentro da aplicação ou do domínio. Ele não é um destino genérico para códigos que não se sabe onde colocar.

| Componente | Responsabilidade |
| --- | --- |
| Controller | Receber a requisição e produzir a resposta HTTP, delegando o fluxo de aplicação. |
| Request | Validar e preparar dados na fronteira HTTP. |
| Usecase | Executar e coordenar uma intenção da aplicação, incluindo a sequência de operações e o limite transacional quando necessário. |
| Application Service | Encapsular uma capacidade auxiliar e coesa da aplicação, sem substituir a orquestração do Usecase. |
| Domain Service | Encapsular uma operação de negócio que não pertence naturalmente a uma Entity, Value Object ou Aggregate. |
| Entity / Value Object | Proteger suas invariantes e encapsular o comportamento que lhes pertence. |
| Repository | Abstrair recuperação e persistência de dados, conforme seu contrato. |
| Adapter | Traduzir formatos, protocolos e modelos entre fronteiras. |
| Infraestrutura | Implementar integrações, acesso a recursos externos e detalhes técnicos. |
| Job | Executar trabalho assíncrono, delegando a operação de aplicação ao Usecase. |
| Provider | Configurar a composição das dependências e os bindings. |

Na arquitetura deste projeto, o Usecase exerce a função principal de orquestração atribuída aos Application Services na literatura de DDD. O sufixo `Service` é reservado às capacidades específicas, não à duplicação de casos de uso. Um Service não precisa ser chamado por mais de um Usecase para ser justificável, mas reutilização futura hipotética não é justificativa suficiente para criá-lo.

## 4. Quando criar um Service

Antes de criar um Service, o agente DEVE verificar:

1. A operação já existe em outro componente? Reutilize o contrato existente se a semântica for a mesma.
2. A operação representa uma intenção completa do usuário ou do sistema? Use um Usecase.
3. A regra pertence naturalmente a uma Entity, Value Object ou Aggregate? Mantenha-a nesse objeto.
4. A operação é essencialmente consulta, persistência ou tradução de dados externos? Use Repository ou Adapter conforme o caso.
5. Trata-se apenas de um método privado simples, pertencente à responsabilidade de uma classe existente? Mantenha-o nessa classe.
6. Existe uma capacidade coesa, com propósito próprio e separação justificada? Crie um Service com sua interface.

Não criar uma camada intermediária que apenas repasse chamadas sem acrescentar uma responsabilidade identificável. Não criar uma interface adicional para cada método privado ou para cada classe auxiliar que não é um Service.

## 5. Classificação e direção das dependências

### 5.1. Application Services

- Podem receber DTOs, Entities, Value Objects e tipos PHP adequados à operação.
- Podem depender de contratos de Repositories, outros Services ou portas de integração, quando necessários à sua responsabilidade.
- Não devem conter regras de negócio que pertencem ao domínio, nem controlar o fluxo completo de um Usecase.
- Não devem manipular objetos HTTP, Eloquent, SDKs externos ou facades de infraestrutura diretamente.

### 5.2. Domain Services

- Devem utilizar a linguagem do domínio e preservar suas invariantes.
- Devem ser independentes de Laravel, HTTP, banco de dados, SDKs e da camada Application.
- Preferir operações determinísticas, sem estado de execução e sem efeitos colaterais técnicos. Dependências de domínio, quando indispensáveis, devem ser contratos definidos no próprio domínio e compatíveis com a arquitetura aprovada.
- Não devem deslocar indiscriminadamente o comportamento das Entities e Value Objects para classes de serviço.

### 5.3. Implementações de infraestrutura

- Integrações técnicas que implementam uma porta interna devem ficar na Infraestrutura, respeitando a nomenclatura especializada do projeto (Repository, Adapter, Sender etc.).
- Se uma integração for classificada como Service, ela também deve implementar uma interface; a camada interna consumidora define o contrato que necessita.
- Detalhes de Microsoft Graph, Google APIs, HTTP, storage e bibliotecas externas não devem vazar para os contratos de domínio ou aplicação.
- Não criar Services genéricos apenas para encapsular facades do Laravel sem uma fronteira ou capacidade justificável.

Fluxo típico (não é uma sequência obrigatória de todas as chamadas):

```text
Controller / Job
    -> UsecaseInterface -> Usecase
        -> ServiceInterface -> Service
        -> RepositoryInterface
        -> portas de integração

Infraestrutura -> implementa os contratos internos necessários
Provider       -> associa contratos às implementações concretas
```

As setas de execução não autorizam dependências de código do Core para classes concretas da Infraestrutura. Services NÃO DEVEM depender de Controllers, Jobs, Providers ou Usecases. Evitar dependências circulares entre Services e decomposição artificial de chamadas.

## 6. Organização de arquivos e nomenclatura

Convenção proposta para acompanhar o padrão `App\Core\Application\Interfaces\Usecase` e a organização do Core. O agente DEVE confirmar os diretórios e namespaces existentes no repositório antes de criar arquivos; não criar estruturas paralelas nem mover código somente para adequá-lo a um exemplo.

```text
app/Core/
├── Application/
│   ├── Interfaces/
│   │   └── Service/
│   │       └── TechnicalReportChecksumServiceInterface.php
│   └── Service/
│       └── TechnicalReportChecksumService.php
└── Infra/
    └── Provider/
        └── CoreServiceProvider.php
```

Para Domain Services, utilize a estrutura de domínio já aprovada e mantenha tanto o contrato quanto a implementação em camadas compatíveis com a regra de dependência. Não introduza `Domain/Service` ou uma nova pasta de interfaces de domínio sem verificar `ARCHITECTURE.md` e o código existente.

- Classes e arquivos em `PascalCase`, com sufixo `Service`.
- Interfaces e arquivos em `PascalCase`, com sufixo `ServiceInterface`.
- Métodos e variáveis em `camelCase`, com nomes em inglês e aderentes à linguagem do projeto.
- Nomes devem indicar o propósito, por exemplo `TechnicalReportChecksumService`, não `CommonService`, `HelperService`, `UtilsService`, `ManagerService` ou `GenericService`.
- Implementações alternativas podem identificar sua estratégia no nome, sem criar uma interface redundante por implementação quando todas realizam o mesmo contrato.
- Um arquivo por classe ou interface, seguindo PSR-4.

## 7. Contratos obrigatórios

Cada Service DEVE:

- Declarar `implements NomeServiceInterface` explicitamente.
- Ser consumido por meio da interface, inclusive entre Services, exceto na composição de dependências e em testes diretos da implementação.
- Declarar todos os tipos de parâmetros e retornos nos contratos e implementações, inclusive `void` quando aplicável.
- Expor apenas operações necessárias à responsabilidade; métodos auxiliares devem ser privados.
- Documentar por PHPDoc semânticas não evidentes, formatos de entrada e retorno, tipos de elementos de coleções e exceções esperadas quando relevantes.
- Preservar as garantias comportamentais do contrato em todas as implementações.

NÃO criar interfaces vazias, genéricas ou que espelham métodos internos sem necessidade. Não usar `mixed` ou arrays sem forma conhecida como alternativa à modelagem adequada. Preferir DTOs e Value Objects quando o significado, as invariantes ou a complexidade dos dados justificarem.

## 8. Injeção de dependências e ciclo de vida

- Injetar colaboradores pelo construtor, usando interfaces e propriedades `private readonly` sempre que aplicável.
- Não instanciar colaboradores concretos com `new` dentro dos Services; construir Entities, Value Objects, DTOs e exceções quando necessário não viola essa regra.
- Não buscar dependências via `app()`, `resolve()`, container ou facades dentro de Services do Core (Service Locator).
- Registrar os bindings necessários no Provider responsável, usando `bind()` como padrão. Reutilizar o Provider existente.
- `singleton()` ou `scoped()` somente com justificativa explícita de ciclo de vida e ausência de vazamento de estado. Considerar processos de fila e workers de longa duração.
- Não armazenar dados de requisições, usuários ou operações anteriores em propriedades mutáveis do Service. Não executar I/O no construtor.
- Classes concretas podem ser `final` por padrão quando não houver extensão por herança prevista; a substituição ocorre pelo contrato.
- Não criar dependências não utilizadas nem interfaces próprias para toda classe externa sem necessidade de isolamento arquitetural.

## 9. Clean Code, segurança e tratamento de falhas

1. Usar `declare(strict_types=1);` em cada arquivo PHP novo ou alterado de acordo com o padrão do projeto.
2. Escrever métodos curtos e coesos; preferir guard clauses quando melhorarem a leitura e reduzir aninhamentos desnecessários.
3. Evitar parâmetros booleanos que alternam responsabilidades, argumentos sem significado explícito, números mágicos e abstrações prematuras. Não impor limites arbitrários de linhas ou parâmetros; investigar quando a complexidade indicar baixa coesão.
4. Diferenciar validação estrutural na fronteira HTTP, invariantes do domínio e pré-condições próprias do Service. Não confiar apenas no Controller para preservar o contrato.
5. Usar exceções específicas e semanticamente adequadas. Não esconder falhas retornando `null`, `false` ou `[]` sem que isso faça parte do contrato. Um resultado negativo previsto pelo negócio não é necessariamente uma exceção.
6. Capturar exceções somente quando houver tratamento, tradução de fronteira, recuperação ou contexto útil; preservar a causa quando traduzir uma falha. Não converter todo erro em resposta HTTP dentro do Service.
7. Preferir ausência de efeitos colaterais. Quando inerentes à responsabilidade, torná-los explícitos no contrato e delegar I/O às portas adequadas. Não duplicar transações, retries ou logs de um mesmo erro em várias camadas. Coordenar transações e idempotência no nível responsável pelo fluxo; não presumir atomicidade entre banco de dados e APIs externas.
8. Não registrar credenciais, tokens, conteúdo de documentos sensíveis ou dados pessoais desnecessários. Não hardcodar segredos. Tratar entradas externas como não confiáveis.
9. Preservar compatibilidade do contrato e comportamento existente durante refatorações; não misturar mudanças de regra de negócio sem solicitação explícita.

## 10. Exemplo de referência

Exemplo didático de uma capacidade técnica de aplicação: calcular e conferir um checksum SHA-256 de conteúdo de relatório. Não representa uma funcionalidade já existente ou uma nova demanda do produto. O exemplo considera conteúdo binário já carregado na memória; para arquivos grandes, avalie processamento por streaming e limites de tamanho. Um checksum sem referência confiável não autentica a origem do documento.

### 10.1. Interface

`app/Core/Application/Interfaces/Service/TechnicalReportChecksumServiceInterface.php`

```php
<?php

declare(strict_types=1);

namespace App\Core\Application\Interfaces\Service;

interface TechnicalReportChecksumServiceInterface
{
    /** Retorna o SHA-256 hexadecimal em letras minúsculas. */
    public function calculate(string $contents): string;

    /** Retorna false se o checksum informado não corresponder ao conteúdo. */
    public function matches(string $contents, string $expectedChecksum): bool;
}
```

### 10.2. Implementação

`app/Core/Application/Service/TechnicalReportChecksumService.php`

```php
<?php

declare(strict_types=1);

namespace App\Core\Application\Service;

use App\Core\Application\Interfaces\Service\TechnicalReportChecksumServiceInterface;

final class TechnicalReportChecksumService implements TechnicalReportChecksumServiceInterface
{
    public function calculate(string $contents): string
    {
        return hash('sha256', $contents);
    }

    public function matches(string $contents, string $expectedChecksum): bool
    {
        return hash_equals($this->calculate($contents), $expectedChecksum);
    }
}
```

Ambos os métodos pertencem à mesma responsabilidade: integridade por checksum. A representação esperada é a produzida por `calculate()`; valores diferentes, inclusive formatos inválidos, não correspondem ao resultado. O Service não acessa arquivos, não salva relatórios, não conhece HTTP e não chama um Usecase.

### 10.3. Registro no Provider

Trecho a incorporar ao `register()` do Provider existente, preservando os demais bindings:

```php
use App\Core\Application\Interfaces\Service\TechnicalReportChecksumServiceInterface;
use App\Core\Application\Service\TechnicalReportChecksumService;

// Dentro de register():
$this->app->bind(
    TechnicalReportChecksumServiceInterface::class,
    TechnicalReportChecksumService::class,
);
```

Se o Provider ainda não estiver registrado, verificar o mecanismo de registro do Laravel adotado no projeto (`bootstrap/providers.php` no Laravel 11). Não criar outro Provider apenas para repetir um registro existente.

### 10.4. Consumo em um Usecase

Trecho ilustrativo de injeção em um Usecase já responsável pelo fluxo do relatório:

```php
use App\Core\Application\Interfaces\Service\TechnicalReportChecksumServiceInterface;

// Dentro da classe Usecase:
public function __construct(
    private readonly TechnicalReportChecksumServiceInterface $checksumService,
) {}

// Dentro do método do Usecase, após obter o conteúdo:
$checksum = $this->checksumService->calculate($contents);
```

O Usecase decide quando calcular e como utilizar o resultado. O Service decide como realizar a operação prevista no contrato. Não criar um novo Usecase que só encaminha a chamada do exemplo sem uma intenção de aplicação real.

## 11. Antipadrões proibidos

| Antipadrão | Correção esperada |
| --- | --- |
| `ReportService` que consulta, salva, envia mensagens, formata HTTP e calcula indicadores. | Separar responsabilidades entre Usecases, Services específicos, Repositories e Adapters. |
| `new TechnicalReportChecksumService()` dentro de um Usecase. | Injetar `TechnicalReportChecksumServiceInterface` pelo construtor. |
| `app(ServiceInterface::class)` dentro de um Service. | Declarar a dependência no construtor. |
| `Http::get()`, `DB::table()` ou SDK externo diretamente em Service do Core. | Delegar a uma porta e implementar o detalhe na Infraestrutura. |
| Service que recebe `Request` ou devolve `JsonResponse`. | Manter tipos HTTP na fronteira e utilizar tipos internos no contrato. |
| Service que transfere todas as regras de uma Entity para métodos externos. | Restaurar comportamento e invariantes no modelo de domínio. |
| `catch (Throwable)` que devolve `false` para qualquer falha. | Distinguir falhas reais de resultados previstos pelo contrato. |
| Service vazio ou repassador criado apenas para manter uma estrutura. | Eliminar a abstração sem responsabilidade própria. |

## 12. Testes obrigatórios

Todo Service novo ou alterado deve ter cobertura proporcional ao comportamento e ao risco da mudança:

- Testes unitários do comportamento público, sem inicializar Laravel quando a lógica for independente do framework.
- Cenário nominal, limites de entrada, resultados negativos previstos e falhas relevantes.
- Uso de mocks ou fakes de interfaces para colaboradores externos, sem testar métodos privados ou detalhes de implementação desnecessários.
- Teste de resolução do contrato no container para bindings novos ou modificados; testes de integração quando houver infraestrutura real envolvida.
- Preservação de testes existentes e verificação de regressões dos Usecases consumidores.

Exemplo de teste unitário (ajustar namespace e diretório à suíte existente):

```php
<?php

declare(strict_types=1);

namespace Tests\Unit\Core\Application\Service;

use App\Core\Application\Service\TechnicalReportChecksumService;
use PHPUnit\Framework\TestCase;

final class TechnicalReportChecksumServiceTest extends TestCase
{
    public function test_calculates_sha256_checksum(): void
    {
        $service = new TechnicalReportChecksumService();

        self::assertSame(
            'ba7816bf8f01cfea414140de5dae2223b00361a396177a9cb410ff61f20015ad',
            $service->calculate('abc'),
        );
    }

    public function test_matches_expected_checksum(): void
    {
        $service = new TechnicalReportChecksumService();
        $checksum = $service->calculate('report');

        self::assertTrue($service->matches('report', $checksum));
        self::assertFalse($service->matches('changed report', $checksum));
        self::assertFalse($service->matches('report', 'invalid'));
    }
}
```

## 13. Checklist de execução para agentes de IA

Antes de concluir qualquer tarefa envolvendo Services, verificar:

- [ ] Li os documentos de arquitetura e padrões aplicáveis e inspecionei os Services e contratos existentes.
- [ ] A criação ou alteração do Service é necessária e tem responsabilidade específica.
- [ ] A operação não deveria pertencer a um Usecase, Entity, Value Object, Repository ou Adapter.
- [ ] O Service possui interface explícita e implementa integralmente seu contrato.
- [ ] Os consumidores dependem da interface, e o binding necessário foi registrado sem duplicação.
- [ ] Namespaces, diretórios, nomes, tipos e assinaturas respeitam o padrão existente.
- [ ] As dependências são injetadas e respeitam a direção arquitetural, sem ciclos.
- [ ] Não há acoplamento indevido com HTTP, framework ou infraestrutura no Core.
- [ ] As invariantes, exceções, efeitos colaterais e dados sensíveis estão adequadamente tratados.
- [ ] Não introduzi abstrações prematuras, duplicação de regras ou alterações de escopo.
- [ ] Criei ou atualizei os testes pertinentes e executei as verificações disponíveis.
- [ ] Informei testes não executados, limitações e divergências encontradas, sem declarar sucesso não verificado.

O agente NÃO DEVE considerar a implementação concluída se houver violação conhecida de uma regra obrigatória. Quando não puder realizar uma verificação, deve informar a limitação explicitamente; não inventar resultados de testes nem iniciar refatorações fora do escopo para corrigir todo o legado.

## 14. Referências

Bibliografia adotada no projeto:

- MARTIN, Robert C. *Clean Code*. 2008.
- MARTIN, Robert C. *Clean Architecture*. 2017.
- EVANS, Eric. *Domain-Driven Design: Tackling Complexity in the Heart of Software*. 2003/2004.
- VERNON, Vaughn. *Implementing Domain-Driven Design*. 2013.
- FOWLER, Martin. *Refactoring: Improving the Design of Existing Code*. 2ª ed., 2018.

Documentação técnica consultada para este padrão:

- Robert C. Martin. [The Single Responsibility Principle](https://blog.cleancoder.com/uncle-bob/2014/05/08/SingleReponsibilityPrinciple.html).
- Microsoft Azure Architecture Center. [Usar o DDD tático para criar microsserviços — serviços de domínio e aplicativo](https://learn.microsoft.com/pt-br/azure/architecture/microservices/model/tactical-domain-driven-design). A referência é usada pelos conceitos de DDD tático, não para prescrever a adoção de microsserviços.
- Laravel 11. [Service Container — Binding Interfaces to Implementations](https://laravel.com/docs/11.x/container#binding-interfaces-to-implementations).

As regras de nomenclatura, obrigatoriedade de interfaces e divisão específica entre Usecases e Services são convenções de engenharia deste projeto, fundamentadas nessas referências, e não transcrições literais dos autores.
