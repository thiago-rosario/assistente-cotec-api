# REPOSITORIES — Padrões de engenharia

## 1. Objetivo e escopo

Este documento estabelece as regras obrigatórias para criação, manutenção e refatoração dos repositórios do Assistente COTEC API. Deve orientar agentes de IA na produção de código previsível, legível, testável e independente da tecnologia de persistência, respeitando a arquitetura do módulo.

O padrão adotado é uma decisão arquitetural do projeto, baseada na preferência do desenvolvedor por separar operações em classes especializadas e centralizar a implementação do contrato em um repositório delegador. Fundamenta-se em SRP, DIP, Clean Code, DDD e Clean Architecture, aplicados pragmaticamente (KISS, DRY e YAGNI).

As palavras **DEVE**, **NÃO DEVE** e **PODE** indicam, respectivamente, obrigação, proibição e opção condicionada à necessidade real.

## 2. Responsabilidades e dependências

| Componente | Localização | Responsabilidade |
|---|---|---|
| Repository Interface | `Domain/Repository/` | Contrato de acesso aos dados relevantes ao domínio |
| Repository | `Infra/Repository/` | Implementar o contrato e delegar operações |
| Queries | `Infra/Repository/Queries/` | Leitura, busca, filtragem e recuperação de dados |
| Commands | `Infra/Repository/Commands/` | Inserção, alteração, remoção e outras operações de persistência |

Fluxo em execução:

```text
Usecase → RepositoryInterface (resolvida pelo container)
                    ↓
          Repository concreto
                    ↓
           Query ou Command
                    ↓
             Fonte de dados
```

A direção das dependências no código é `Application → Domain` e `Infra → Domain`. O domínio não deve importar implementações da infraestrutura. O caso de uso depende da interface, não da classe concreta. O container do Laravel conecta o contrato à implementação.

Uma entidade não deve consultar o repositório por conta própria para se hidratar. O repositório disponibiliza entidades ou outros resultados previstos pelo contrato aos seus consumidores; a entidade protege seu estado e suas invariantes.

A separação Commands/Queries é uma convenção interna de organização da infraestrutura. Não implica CQRS completo, barramento de comandos, event sourcing, bancos separados ou criação de novas camadas.

## 3. Estrutura de diretórios

Utilizar `Repository` no singular, conforme a estrutura existente do Assistente COTEC API.

```text
app/
└── BuildPanel/
    ├── Domain/
    │   ├── Entity/
    │   │   └── TechnicalNotebookEntity.php
    │   └── Repository/
    │       └── TechnicalNotebookRepositoryInterface.php
    └── Infra/
        └── Repository/
            ├── Queries/
            │   ├── FindAllTechnicalNotebookGoogleSheetRepository.php
            │   ├── FindTechnicalNotebookByBuildStatusGoogleSheetRepository.php
            │   ├── FindTechnicalNotebookByForceGoogleSheetRepository.php
            │   ├── FindTechnicalNotebookByMunicipalityGoogleSheetRepository.php
            │   ├── FindTechnicalNotebookByProcessGoogleSheetRepository.php
            │   └── SearchTechnicalNotebookGoogleSheetRepository.php
            └── TechnicalNotebookGoogleSheetRepository.php
```

Criar `Commands/` somente quando o módulo precisar escrever dados. Criar `Queries/` somente para operações de leitura necessárias. Não criar diretórios vazios, CRUDs especulativos, classes ou interfaces sem propósito.

Não utilizar `Gateway/` ou `SheetRepository/` para organizar os novos repositórios deste padrão. A tecnologia de persistência deve estar identificada no nome das classes concretas, não substituir a separação por responsabilidade.

## 4. Repository Interface — contrato do domínio

### 4.1 Regras obrigatórias

- Toda interface de repositório de entidade deve permanecer no domínio do módulo, em `Domain/Repository/`.
- Utilizar o padrão `<Entity>RepositoryInterface`.
- O contrato deve representar operações necessárias aos consumidores, usando linguagem do domínio.
- Não incluir detalhes de Eloquent, HTTP, SQL, Google Sheets, Microsoft Graph, credenciais, índices de colunas ou mecanismos de cache em contratos de entidades de negócio.
- Utilizar tipos PHP explícitos para parâmetros e retornos; documentar tipos de elementos de arrays com PHPDoc.
- Retornar entidades, value objects, coleções nativas tipadas por PHPDoc, escalares ou outros tipos internos adequados à operação. Não retornar modelos Eloquent ou respostas brutas de provedores externos em contratos de negócio.
- Uma consulta singular que admite ausência deve explicitar essa possibilidade, normalmente com `?Entity`. Consultas de múltiplos registros devem retornar `[]` quando não houver resultados.
- Preservar contratos públicos existentes durante refatorações internas, salvo mudança explicitamente solicitada.
- Não criar uma interface para cada classe especializada por padrão. O contrato público do repositório é o ponto de abstração obrigatório; outros contratos exigem uma necessidade real.

### 4.2 Exemplo: contrato existente de caderno técnico

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Domain\Repository;

use App\BuildPanel\Domain\Entity\TechnicalNotebookEntity;

interface TechnicalNotebookRepositoryInterface
{
    /** @return list<TechnicalNotebookEntity> */
    public function all(): array;

    /** @return list<TechnicalNotebookEntity> */
    public function search(string $term): array;

    /** @return list<TechnicalNotebookEntity> */
    public function findByMunicipality(string $municipality): array;

    public function findByProcess(string $process): ?TechnicalNotebookEntity;

    /** @return list<TechnicalNotebookEntity> */
    public function findByForce(string $force): array;

    /** @return list<TechnicalNotebookEntity> */
    public function findByBuildStatus(string $status): array;
}
```

A interface não precisa saber se os dados vêm de uma planilha, banco relacional ou API externa.

### 4.3 Contratos de integração existentes

O `GoogleSheetRepositoryInterface`, em `App\Core\Domain\Repository`, representa uma integração específica já existente. Ele utiliza `GoogleSheetEntity`, metadados da planilha e `Illuminate\Support\Collection`. Esse contrato é diferente de um contrato de persistência de entidade de negócio, como `TechnicalNotebookRepositoryInterface`.

A dependência de `Collection` do Laravel constitui acoplamento ao framework e não deve ser reproduzida automaticamente nos novos contratos de negócio. Preservar o contrato existente até uma refatoração de integração autorizada; não remover tipos ou mover contratos automaticamente ao aplicar este documento.

## 5. Queries — operações de leitura

Uma Query deve representar uma operação coesa de leitura. Cada operação semanticamente distinta deve possuir sua própria classe, conforme a preferência arquitetural do projeto. Métodos privados auxiliares são permitidos; não dividir artificialmente uma operação coesa.

Exemplos: `FindAll`, `FindById`, `FindByMunicipality`, `Search`, `Paginate`, `Count` e `Exists`.

### 5.1 Regras obrigatórias

- Implementar leitura, seleção, projeção, ordenação, paginação e filtragem referentes à recuperação de dados.
- Não alterar o estado de negócio nem realizar persistência.
- Concentrar a construção de queries SQL/Eloquent ou a leitura/filtragem da planilha nas classes especializadas, não no repositório principal.
- Converter registros da fonte em tipos previstos pelo domínio na fronteira de infraestrutura. Reutilizar mecanismos de mapeamento existentes quando apropriados.
- Diferenciar ausência de resultados de falha de conexão, autorização, configuração ou parsing. Não mascarar erros retornando `[]` ou `null` indiscriminadamente.
- Aplicar filtros no provedor sempre que a tecnologia permitir e isso for adequado; se a fonte exigir leitura seguida de filtragem em memória, manter essa lógica na Query.
- Evitar chamadas remotas redundantes e consultas repetidas desnecessariamente. Não introduzir cache, paginação artificial ou nova infraestrutura sem necessidade justificada.

### 5.2 Exemplo: Query de planilha

A adaptação abaixo mantém o leitor existente `FindAllTechnicalNotebookGoogleSheetRepository` e a trait existente `HandlesGoogleSheetRows`. A Query especializada recebe o leitor por injeção e coordena apenas a recuperação e o filtro necessários à sua operação.

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Repository\Queries;

use App\BuildPanel\Domain\Entity\TechnicalNotebookEntity;
use App\BuildPanel\Infra\Trait\HandlesGoogleSheetRows;

class FindTechnicalNotebookByBuildStatusGoogleSheetRepository
{
    use HandlesGoogleSheetRows;

    public function __construct(
        private readonly FindAllTechnicalNotebookGoogleSheetRepository $findAllRepository,
    ) {}

    /** @return list<TechnicalNotebookEntity> */
    public function findByBuildStatus(string $status): array
    {
        $normalizedStatus = $this->normalize($status);
        $technicalNotebooks = $this->findAllRepository->findAllSheet();

        return array_values(array_filter(
            $technicalNotebooks,
            fn (TechnicalNotebookEntity $technicalNotebook): bool =>
                $technicalNotebook->buildStatus !== null
                && $this->normalize($technicalNotebook->buildStatus) === $normalizedStatus,
        ));
    }
}
```

`array_values()` garante os índices sequenciais exigidos pelo tipo `list`. A normalização é parte do critério técnico de consulta; se expressar uma regra de negócio, ela deve pertencer ao domínio.

A mesma organização é aplicável às consultas por força, município e processo. Cada classe pode reutilizar o leitor comum, sem duplicar a integração com Google Sheets.

O código legado em que o repositório principal fornece a lista a uma classe de filtragem pode ser mantido até a refatoração pertinente, desde que a filtragem permaneça na classe especializada. O formato preferencial para novas implementações é a delegação direta a uma operação autossuficiente, utilizando dependências compartilhadas por injeção.

## 6. Commands — operações de escrita

Um Command deve implementar uma operação coesa que modifica o estado persistido, como criação, atualização ou remoção de registros.

### 6.1 Regras obrigatórias

- Utilizar classes distintas para operações de escrita semanticamente diferentes.
- Implementar o mecanismo de persistência dentro do Command, não no repositório principal.
- Receber entidades ou dados conforme o contrato existente e retornar o resultado contratado. Um Command pode retornar a entidade persistida.
- Não decidir regras de negócio, permissões, fluxos de aplicação ou políticas que pertençam ao domínio ou ao caso de uso.
- Utilizar transações quando várias alterações precisarem ser atômicas e o provedor oferecer esse recurso. Se a operação de aplicação envolver múltiplos repositórios, o limite transacional deve ser coordenado no nível apropriado, não fragmentado arbitrariamente.
- Em planilhas e serviços externos, não assumir que transações de banco ou rollback do Laravel se aplicam. Tratar falhas parciais, concorrência e repetição de operações conforme as garantias da fonte e as necessidades do caso de uso.
- Não implementar escrita para módulos exclusivamente de leitura.

### 6.2 Exemplo externo: Command com Eloquent

Exemplo ilustrativo de outro tipo de projeto, não uma solicitação para adicionar um módulo de usuários ao Assistente COTEC API. O mapper representa um componente de infraestrutura hipotético; utilizar o mapeamento real do módulo em uma implementação concreta. Os campos abaixo foram reduzidos para exemplificar o padrão e não constituem um esquema completo de usuários.

```php
<?php

declare(strict_types=1);

namespace src\Modules\Identity\Infra\Repository\Commands;

use src\Modules\Identity\Domain\Entity\UserEntity;
use src\Modules\Identity\Infra\Mapper\UserEloquentMapper;
use src\Modules\Identity\Model\User as UserModel;

class CreateUserEloquentRepository
{
    public function __construct(
        private readonly UserEloquentMapper $mapper,
    ) {}

    public function insert(UserEntity $user): UserEntity
    {
        $model = UserModel::query()->create(
            $this->mapper->toAttributes($user),
        );

        return $this->mapper->toEntity($model);
    }
}
```

Caso uma criação envolva também o vínculo de papéis, como no exemplo externo fornecido pelo desenvolvedor, a gravação do usuário e dos vínculos pode integrar a mesma transação de banco. O Command não deve definir quais papéis são permitidos; essa política pertence às camadas internas. Não adicionar um mapper apenas para imitar este exemplo se já existir uma solução adequada. Evitar introduzir novos métodos em entidades de domínio que dependam diretamente de modelos Eloquent.

## 7. Repository — implementação principal do contrato

O repositório principal deve ser o ponto de entrada da infraestrutura para o contrato de domínio. Sua responsabilidade é delegar a execução às classes especializadas.

### 7.1 Regras obrigatórias

- Implementar explicitamente a interface de domínio correspondente.
- Receber as Queries e Commands necessários pelo construtor, utilizando injeção de dependência.
- Não instanciar dependências com `new` dentro dos métodos; a resolução de objetos cabe ao container ou à composição explícita no ponto de configuração.
- Cada método deve preferencialmente delegar a uma operação especializada e retornar seu resultado sem transformação adicional.
- Não construir consultas SQL/Eloquent, acessar APIs, filtrar listas, mapear linhas, validar regras de negócio ou implementar persistência diretamente no repositório principal.
- Não retornar `JsonResponse`, `Request`, status HTTP ou estruturas destinadas exclusivamente à apresentação.
- Preservar os tipos, a semântica e os nomes definidos pelo contrato.
- Não utilizar o sufixo `Gateway` nem criar uma camada intermediária de Gateway exclusivamente para envolver o repositório.

### 7.2 Exemplo: repositório principal de caderno técnico

Este exemplo pressupõe que as Queries filtradas tenham sido adaptadas ao mesmo formato de injeção e assinatura da Query da seção 5.2. O contrato público permanece idêntico ao exemplo existente.

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Repository;

use App\BuildPanel\Domain\Entity\TechnicalNotebookEntity;
use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use App\BuildPanel\Infra\Repository\Queries\FindAllTechnicalNotebookGoogleSheetRepository;
use App\BuildPanel\Infra\Repository\Queries\FindTechnicalNotebookByBuildStatusGoogleSheetRepository;
use App\BuildPanel\Infra\Repository\Queries\FindTechnicalNotebookByForceGoogleSheetRepository;
use App\BuildPanel\Infra\Repository\Queries\FindTechnicalNotebookByMunicipalityGoogleSheetRepository;
use App\BuildPanel\Infra\Repository\Queries\FindTechnicalNotebookByProcessGoogleSheetRepository;
use App\BuildPanel\Infra\Repository\Queries\SearchTechnicalNotebookGoogleSheetRepository;

final readonly class TechnicalNotebookGoogleSheetRepository implements TechnicalNotebookRepositoryInterface
{
    public function __construct(
        private FindAllTechnicalNotebookGoogleSheetRepository $findAllRepository,
        private SearchTechnicalNotebookGoogleSheetRepository $searchRepository,
        private FindTechnicalNotebookByMunicipalityGoogleSheetRepository $findByMunicipalityRepository,
        private FindTechnicalNotebookByProcessGoogleSheetRepository $findByProcessRepository,
        private FindTechnicalNotebookByForceGoogleSheetRepository $findByForceRepository,
        private FindTechnicalNotebookByBuildStatusGoogleSheetRepository $findByBuildStatusRepository,
    ) {}

    public function all(): array
    {
        return $this->findAllRepository->findAllSheet();
    }

    public function search(string $term): array
    {
        return $this->searchRepository->search($term);
    }

    public function findByMunicipality(string $municipality): array
    {
        return $this->findByMunicipalityRepository->findByMunicipality($municipality);
    }

    public function findByProcess(string $process): ?TechnicalNotebookEntity
    {
        return $this->findByProcessRepository->findByProcess($process);
    }

    public function findByForce(string $force): array
    {
        return $this->findByForceRepository->findByForce($force);
    }

    public function findByBuildStatus(string $status): array
    {
        return $this->findByBuildStatusRepository->findByBuildStatus($status);
    }
}
```

A declaração `final readonly` é preferencial para o repositório delegador quando compatível com a versão PHP e a estratégia de testes existentes. Não aplicar `readonly` a classes ou traits incompatíveis, nem alterar a arquitetura de testes apenas para adotar esse modificador.

## 8. Convenções de nomenclatura

| Tipo | Formato | Exemplo |
|---|---|---|
| Interface | `<Entity>RepositoryInterface` | `TechnicalNotebookRepositoryInterface` |
| Repositório concreto | `<Entity><Technology>Repository` | `TechnicalNotebookGoogleSheetRepository` |
| Query | `<Operation><Entity><Criterion?><Technology>Repository` | `FindTechnicalNotebookByForceGoogleSheetRepository` |
| Command | `<Operation><Entity><Technology>Repository` | `CreateUserEloquentRepository` |

Usar nomes em inglês, PascalCase para classes e interfaces, camelCase para métodos e propriedades. Os arquivos devem ter o nome da classe/interface correspondente e respeitar o autoload do módulo.

Exemplos de tecnologias: `GoogleSheet`, `Eloquent`, `MicrosoftExcel` (quando esta implementação existir). Utilizar o nome que descreva corretamente a fonte real. Não renomear `GoogleSheet` para `GoogleSheets` ou `Repository` para `Repositories` de forma arbitrária.

Preservar nomes públicos existentes como `all()`, `findByProcess()` e `insert()`. Não substituir `all()` por `findAll()` apenas por preferência estética quando isso quebrar consumidores. Novos métodos devem ter nomes expressivos e coerentes com o contrato do módulo.

## 9. Service Container — resolução de dependências

Registrar o vínculo no Service Provider responsável pelo módulo, reutilizando sua estrutura existente. Exemplo de trecho do método `register()`:

```php
use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use App\BuildPanel\Infra\Repository\TechnicalNotebookGoogleSheetRepository;

// Dentro de register():
$this->app->bind(
    TechnicalNotebookRepositoryInterface::class,
    TechnicalNotebookGoogleSheetRepository::class,
);
```

As classes concretas com dependências resolvíveis podem ser construídas automaticamente pelo container Laravel. Configurações, interfaces auxiliares e argumentos primitivos devem ter sua resolução configurada conforme necessário.

Casos de uso devem receber `TechnicalNotebookRepositoryInterface` e não a implementação Google Sheets. Não utilizar `app()` como service locator nos métodos de negócio para contornar injeção de dependência. Não registrar indiscriminadamente todas as classes como singleton.

## 10. Particularidades das fontes de dados

| Fonte | Query/Command | Contrato do domínio |
|---|---|---|
| Google Sheets | Leitura por integração, mapeamento de linhas e filtragem quando necessária | Entidades e critérios de negócio |
| Microsoft Excel / Graph | Leitura/escrita via integração, mapeamento e filtros suportados | Mesmo contrato, se mantida a semântica |
| Banco relacional / Eloquent | Consultas parametrizadas, mapeamento e persistência | Mesmo contrato, se mantida a semântica |

Em Google Sheets, reutilizar o leitor/mapeador existente para não duplicar interpretação de linhas, nomes de colunas e normalização. Buscar dados apenas o necessário para a operação; quando não houver filtro remoto adequado, filtrar localmente. Não presumir que a leitura completa seja sempre necessária ou eficiente.

Na mudança de fonte, preservar o contrato, ajustar o vínculo no container e verificar comportamento, tipos, ausência de dados, ordenação e tratamento de erros. Não remover a integração Google existente sem solicitação expressa. Não implementar antecipadamente Microsoft Graph ou banco relacional somente porque são possíveis alternativas.

## 11. Qualidade, erros e segurança

- Iniciar arquivos PHP com `declare(strict_types=1);` e utilizar tipos explícitos.
- Preferir código direto, nomes expressivos e métodos coesos. Evitar comentários que apenas repetem o nome do método; manter PHPDoc útil para arrays e contratos complexos.
- Reutilizar lógica técnica comum quando houver duplicação real; não criar abstrações genéricas prematuramente.
- Não concatenar entrada de usuários em SQL; usar parâmetros e validar por lista permitida identificadores/ordenação quando não parametrizáveis.
- Não expor tokens, credenciais, informações sensíveis ou respostas brutas de serviços externos em logs ou exceções públicas.
- Não capturar exceções genericamente para ocultar falhas. Traduzir erros de infraestrutura quando o contrato ou a política de exceções exigir, mantendo informações diagnósticas adequadas e sem dados sensíveis.
- Manter validação de invariantes e decisões de negócio no domínio/caso de uso. Restrições técnicas de consulta e persistência permanecem na infraestrutura.
- Não criar um `BaseRepository`, CRUD genérico, barramento, fábrica ou service adicional sem uma necessidade concreta.

## 12. Testes e critérios de aceitação

Testar cada operação especializada de acordo com sua responsabilidade. Utilizar dados de teste, fakes ou mocks de integração quando apropriado, sem depender de planilhas de produção. Testes de integração devem utilizar recursos de teste controlados.

Cobrir, conforme aplicável: resultados esperados, ausência de registros, normalização e filtros, campos nulos, retorno `list` com índices sequenciais, falhas do provedor, persistência e atomicidade quando suportada. Verificar que o repositório principal implementa o contrato, resolve pelo container e delega corretamente, sem duplicar os testes de comportamento das operações especializadas. Preservar testes de regressão dos consumidores ao mover classes ou trocar a fonte.

## 13. Procedimento obrigatório para agentes de IA

Antes de implementar ou refatorar:

1. Identificar o módulo, a entidade, o contrato existente e os consumidores da operação.
2. Verificar a fonte de dados, os mecanismos existentes de integração, mapeamento, testes e binding.
3. Classificar a operação como Query (leitura) ou Command (escrita). Não adicionar operações não solicitadas.
4. Criar ou modificar o contrato apenas se a funcionalidade realmente exigir. Preservar assinaturas existentes em refatorações internas.
5. Criar ou reutilizar uma classe especializada na pasta correspondente.
6. Injetar a operação no repositório principal e delegar o método contratado.
7. Atualizar namespaces, imports, bindings e testes quando mover ou renomear classes.
8. Verificar que não ficaram referências antigas a `GatewayRepository` ou aos namespaces removidos no escopo alterado.
9. Executar os testes e verificações disponíveis; informar explicitamente os que não puderem ser executados.
10. Não ampliar a refatoração para outros módulos, contratos ou integrações sem justificativa e autorização.

### Checklist final

- [ ] Contrato da entidade permanece em `Domain/Repository/`.
- [ ] Caso de uso depende da interface, não da tecnologia de persistência.
- [ ] Repositório concreto implementa o contrato e não utiliza `Gateway` no nome.
- [ ] Operações de leitura estão em `Queries/`; escritas necessárias, em `Commands/`.
- [ ] Cada classe especializada possui responsabilidade coesa.
- [ ] Repositório principal delega operações sem concentrar regras ou consultas.
- [ ] Dependências são injetadas, com binding compatível no Service Provider.
- [ ] Dados externos são mapeados na fronteira apropriada; o domínio não recebe modelos ou respostas brutas do provedor.
- [ ] Ausência de dados e falha de infraestrutura são distinguidas.
- [ ] Tipos, PHPDoc, namespaces e nomenclaturas estão corretos.
- [ ] Contratos, comportamento e integrações fora do escopo foram preservados.
- [ ] Testes aplicáveis foram criados/atualizados e executados quando possível.

## 14. Fundamentação e relação com outros documentos

Este padrão é uma convenção específica do projeto, não uma exigência universal do DDD ou do SOLID. A divisão por operação é a preferência expressa do desenvolvedor. As referências abaixo compõem a fundamentação previamente definida para o guia; não representam pesquisa externa nova realizada para este documento.

- Robert C. Martin. *Clean Code* (2008) e *Clean Architecture* (2017).
- Robert C. Martin. [Single Responsibility Principle](https://blog.cleancoder.com/uncle-bob/2014/05/08/SingleReponsibilityPrinciple.html).
- Eric Evans. *Domain-Driven Design: Tackling Complexity in the Heart of Software*.
- Vaughn Vernon. *Implementing Domain-Driven Design* (2013).
- Martin Fowler. *Refactoring*, 2ª edição (2018).
- Laravel 11. [Service Container](https://laravel.com/docs/11.x/container).

Consultar também `../ARCHITECTURE.md`, `../CODING_STANDARDS.md`, `../NAMING_CONVENTIONS.md`, `../REFACTORING_GUIDELINES.md`, `../SECURITY_GUIDELINES.md`, `../TESTING_GUIDELINES.md`, `INTERFACES.md`, `ENTITIES.md`, `USECASES.md` e `PROVIDERS.md`, conforme estiverem disponíveis no guia de engenharia. Este documento complementa essas diretrizes, sem substituí-las.

## 15. Regra central

**O domínio define o contrato. A infraestrutura implementa o contrato. O repositório principal delega. Cada Query ou Command executa uma operação coesa. A fonte de dados é um detalhe de infraestrutura.**
