# ENTITIES — Padrão de Entidades de Domínio

> Assistente COTEC API | Guia de engenharia para agentes de IA
>
> Destino: `docs/engineering/patterns/ENTITIES.md`

## 1. Objetivo e princípio central

Este documento estabelece regras obrigatórias para criar, manter e refatorar entidades. A entidade representa um conceito de negócio com identidade e continuidade no seu contexto delimitado (Bounded Context). Ela concentra o estado, as invariantes e os comportamentos que lhe pertencem.

**A entidade deve conhecer tudo sobre si mesma, mas nada sobre os mecanismos externos que a abastecem ou consomem, ressalvada a exceção explícita de `fromModel()` definida neste documento.**

Adotar um modelo de domínio rico: não deslocar regras que pertencem à entidade para controllers, use cases, repositories, adapters ou serviços. Não inventar comportamentos apenas para tornar uma classe aparentemente rica.

As palavras DEVE, NÃO DEVE e SOMENTE indicam requisitos obrigatórios deste padrão. Exemplos ilustrativos não constituem requisitos de negócio.

## 2. Fundamentação

- **DDD (Eric Evans):** identidade, linguagem ubíqua, contexto delimitado, ciclo de vida e distinção entre Entity, Value Object e Aggregate.
- **Clean Code (Robert C. Martin):** nomes expressivos, encapsulamento, funções coesas e simplicidade.
- **Clean Architecture (Robert C. Martin):** regras de negócio internas e dependências orientadas ao núcleo.
- **Implementing DDD (Vaughn Vernon):** fronteiras de consistência, proteção de invariantes e agregados pequenos.
- **Refactoring (Martin Fowler):** alterações estruturais graduais, com testes preservando comportamentos existentes.
- **SRP, DIP, DRY, KISS e YAGNI:** coesão, desacoplamento, fonte única das regras e ausência de abstrações especulativas.

Esses princípios fundamentam o padrão. As convenções PHP e a exceção `fromModel()` são escolhas locais do projeto, não prescrições universais das referências.

## 3. Quando criar uma entidade

Criar uma entidade SOMENTE quando existir um conceito de negócio cuja identidade deva ser acompanhada ao longo do tempo, inclusive quando seus atributos mudarem. Identificar previamente seu significado, identidade, ciclo de vida e invariantes conhecidas.

| Necessidade | Componente |
| --- | --- |
| Representar um conceito com identidade e ciclo de vida | Entity |
| Representar um valor definido pelos atributos | Value Object |
| Transportar dados de entrada ou saída | DTO |
| Representar persistência relacional pelo Eloquent | Model |
| Representar uma linha de consulta ou projeção sem identidade de domínio | DTO / Read Model |
| Representar conjunto fechado de opções | Enum |

Não criar uma entidade automaticamente para cada planilha, coluna, tabela, endpoint ou DTO. Não criar identidade artificial somente para justificar uma entidade. Se a identidade de negócio não estiver definida, explicitar a lacuna antes de implementar operações que dependam dela.

## 4. Estrutura e nomenclatura

Estrutura proposta para novos módulos, subordinada ao `ARCHITECTURE.md` e à organização efetivamente existente no projeto:

```text
app/<Module>/
├── Domain/
│   ├── Entity/<Concept>Entity.php
│   └── ValueObject/<Concept>ValueObject.php
├── Application/
│   ├── DTO/
│   └── Interfaces/Repository/<Concept>RepositoryInterface.php
├── Infra/
│   ├── Mapper/
│   ├── Repository/
│   └── Model/                 # somente se existir persistência ORM
└── Exception/
```

- Utilizar `declare(strict_types=1);`, namespace explícito, nome singular em PascalCase com sufixo `Entity` e métodos em camelCase.
- Toda classe de Value Object deve ter o sufixo `ValueObject` e o arquivo deve ter o mesmo nome da classe, como `MonetaryAmountValueObject.php`.
- Usar o vocabulário de negócio do módulo, em inglês conforme as convenções do código.
- Declarar tipos de atributos, parâmetros e retornos; usar tipos anuláveis apenas quando o domínio admitir ausência.
- Utilizar propriedades privadas; usar `readonly` para atributos que não podem mudar e `final` por padrão em novas entidades, salvo necessidade justificada.
- Não criar interfaces para entidades automaticamente. Interfaces de repository e mapper seguem seus próprios padrões.
- Não deslocar classes existentes nem alterar seus contratos apenas para adequação cosmética sem escopo autorizado.

## 5. Responsabilidades obrigatórias

A entidade DEVE:

1. Representar seu estado e identidade com tipos adequados.
2. Garantir suas invariantes na construção, reconstituição e em toda alteração pública de estado.
3. Expressar comportamentos e consultas de negócio com nomes significativos, como `canBeCancelled()` ou `calculateInvestmentDifference()`, quando essas operações realmente existirem no domínio.
4. Concentrar cálculos dependentes de seu estado e proteger transições de estado.
5. Utilizar Value Objects para conceitos com semântica e validação próprias, quando justificado, e enums para estados fechados efetivamente definidos.
6. Expor apenas os getters e comportamentos necessários aos consumidores legítimos.
7. Emitir exceptions específicas conforme `EXCEPTIONS.md` quando uma invariante for violada.

Não deve consultar APIs, planilhas ou banco de dados; executar SQL; injetar repositories, clients HTTP ou services de infraestrutura; utilizar facades Laravel; controlar cache, logs, filas, transações, autenticação HTTP, autorização de acesso ao sistema ou formatação de respostas.

Regra de negócio que dependa de múltiplos agregados, informações externas, unicidade global ou workflow deve ser coordenada pelo use case ou serviço de domínio apropriado. A entidade recebe os fatos de que necessita, sem buscá-los por conta própria. Um cálculo global sobre várias obras não pertence automaticamente a uma única `BuildEntity`.

## 6. Identidade, estado e encapsulamento

- A identidade deve ser estável ao longo do ciclo de vida. Para dados de planilhas, utilizar uma chave de negócio comprovadamente estável e única ou uma identidade persistida definida pelo projeto.
- Número da linha, índice de array, nome do município ou processo SEI não são automaticamente identificadores únicos. Não gerar novo UUID a cada leitura do mesmo registro.
- Comparação de identidade, quando necessária, deve utilizar a identidade do mesmo conceito e contexto, não a igualdade de todos os atributos.
- Preferir métodos de intenção a setters genéricos. Uma operação que altera estado deve validar antes de modificar; em caso de erro, preservar o estado anterior.
- Evitar expor coleções ou objetos mutáveis capazes de contornar invariantes; utilizar representações imutáveis ou cópias quando necessário.
- Não introduzir status, regras de transição, limites monetários, defaults ou valores obrigatórios sem evidência do domínio.
- Não utilizar `float` para dinheiro quando precisão exata for necessária. Preferir centavos inteiros ou Value Object monetário com aritmética decimal adequada.

## 7. Construção e reconstituição

O construtor deve estabelecer um estado válido e receber dados tipados. Métodos estáticos de criação ou reconstituição podem existir quando houver diferenças reais no ciclo de vida, como `create()` e `restore()`. Não criar fábricas redundantes por obrigação.

Dados históricos também devem ser tratados de forma explícita: registros incompletos ou incompatíveis não podem ser silenciosamente completados com valores fictícios nem ignorar validações. O repository deve reportar ou tratar a falha conforme a política de importação estabelecida. Se o domínio admite estados incompletos, modelá-los explicitamente.

A entidade não deve depender de `Request`, arrays de payload HTTP, JSON, nomes de colunas ou posições de células. Mapear formatos externos antes da construção. Não usar hidratação genérica, reflexão ou atribuição em massa para contornar invariantes.

## 8. Integração atual: planilhas

Para entidades abastecidas por Google Sheets, Excel ou outra fonte sem Model Eloquent correspondente:

- NÃO implementar `fromModel()`.
- NÃO criar Models fictícios nem migrations para viabilizar esse método.
- O repository acessa a fonte, diretamente ou por integração especializada, e coordena a reconstituição de entidades.
- O mapper transforma registros externos em valores de domínio tipados; o repository retorna a entidade válida ou uma projeção conforme seu contrato.
- Normalizar células vazias, valores monetários, datas, enumerações e chaves externas na fronteira. A entidade continua responsável pelas invariantes sem conhecer a estrutura da planilha.
- Não criar `fromArray()` obrigatório; se houver necessidade real de fábrica baseada em dados normalizados, definir contrato explícito sem chaves específicas da fonte.

```text
Usecase → RepositoryInterface → implementação do Repository
                                    ↓
                              Fonte de dados
                                    ↓
                                  Mapper
                                    ↓
                              Entidade válida → Usecase
```

As setas acima representam fluxo operacional simplificado, não imports da entidade para infraestrutura.

## 9. Integração futura: Models Eloquent e banco de dados

### 9.1. Regra obrigatória de projeto

Quando houver uma Model Eloquent real correspondente a uma entidade, essa entidade DEVE possuir `public static function fromModel(...) : self`, com o tipo concreto da Model e retorno `self`. A implementação não deve ser antecipada em entidades exclusivamente de planilha.

### 9.2. Exceção arquitetural explícita

A assinatura com uma Model concreta introduz uma dependência de compilação/autoload do domínio para uma classe de infraestrutura; não atende integralmente à Dependency Rule nem à persistência ignorante da Clean Architecture. O projeto adota essa exceção deliberada para respeitar seu padrão de hidratação. Não a apresentar como recomendação de DDD ou Clean Architecture. A alternativa estrita seria colocar `fromModel()` no mapper de infraestrutura e manter a entidade independente; não substituir automaticamente a convenção exigida pelo projeto.

### 9.3. Regras do método

- Receber uma Model já carregada pelo repository, com os atributos necessários e casts previamente definidos.
- Mapear explicitamente os atributos para o construtor ou fábrica de reconstituição, preservando identidade e invariantes.
- Não executar `find()`, `query()`, `save()`, `load()` ou qualquer operação de I/O. Não acessar relações ou accessors que possam disparar consultas ocultas.
- Não armazenar a Model dentro da entidade, não herdar de Eloquent, não retornar Model como propriedade pública e não importar outras dependências de infraestrutura.
- Não mascarar nulos ou dados inválidos com casts permissivos ou defaults artificiais. Normalizar ou rejeitar dados incompatíveis na fronteira, conforme contrato.
- Se a reconstituição envolver relações, o repository deve garantir que os dados necessários estejam carregados e validados; evitar lazy loading.
- A persistência inversa pertence ao repository/mapper. Não criar `toModel()`, `save()` ou `delete()` na entidade.

## 10. Relação com o repository e aggregates

O repository é responsável por obter, reconstituir e persistir entidades ou raízes de agregados conforme o contrato. A entidade não conhece o repository. Não retornar registros brutos nem Models Eloquent em métodos que prometam entidades.

No DDD, um aggregate é uma fronteira de consistência. Quando houver entidades internas, suas mutações devem ser coordenadas pela raiz na medida exigida pelas invariantes do agregado. Não criar repository para cada entidade interna automaticamente; preferir repository por raiz quando acesso independente não for necessário.

Para consultas analíticas e listagens, uma projeção/DTO pode ser mais adequada do que hidratar entidades completas. Não utilizar essa exceção para contornar invariantes de operações de escrita.

## 11. Exemplo ilustrativo (planilha)

O exemplo abaixo utiliza uma obra simplificada, com identificador hipotético e dois valores em centavos. As invariantes de identificação não vazia e valores não negativos são ilustrativas, não requisitos confirmados do painel. Os nomes e o namespace devem ser adaptados ao código real. As exceptions citadas devem existir e obedecer a `EXCEPTIONS.md`; não inventar seus códigos.

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Domain\Entity;

use App\BuildPanel\Exception\InvalidBuildIdentityException;
use App\BuildPanel\Exception\InvalidBuildInvestmentException;

final class BuildEntity
{
    public function __construct(
        private readonly string $id,
        private readonly int $initialInvestmentInCents,
        private int $currentInvestmentInCents,
    ) {
        if (trim($id) === '') {
            throw new InvalidBuildIdentityException();
        }

        $this->ensureValidInvestment($initialInvestmentInCents);
        $this->ensureValidInvestment($currentInvestmentInCents);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getInitialInvestmentInCents(): int
    {
        return $this->initialInvestmentInCents;
    }

    public function getCurrentInvestmentInCents(): int
    {
        return $this->currentInvestmentInCents;
    }

    public function calculateInvestmentDifferenceInCents(): int
    {
        return $this->currentInvestmentInCents
            - $this->initialInvestmentInCents;
    }

    public function updateCurrentInvestment(int $investmentInCents): void
    {
        $this->ensureValidInvestment($investmentInCents);

        $this->currentInvestmentInCents = $investmentInCents;
    }

    private function ensureValidInvestment(int $investmentInCents): void
    {
        if ($investmentInCents < 0) {
            throw new InvalidBuildInvestmentException();
        }
    }
}
```

A diferença calculada é assinada; não equivale automaticamente ao valor aditado nem ao saldo a pagar. Esses conceitos exigem suas definições reais de negócio.

## 12. Exemplo futuro: `fromModel()`

Apenas quando a Model existir. Adicionar o import `use App\BuildPanel\Infra\Model\BuildModel;` ao exemplo anterior e o seguinte método dentro de `BuildEntity`. Supõe-se que o repository e os casts da Model forneçam `id` como string e os valores como inteiros não nulos, sem consultas implícitas. Não constitui implementação de uma Model real.

```php
public static function fromModel(BuildModel $model): self
{
    return new self(
        id: $model->id,
        initialInvestmentInCents: $model->initial_investment_in_cents,
        currentInvestmentInCents: $model->current_investment_in_cents,
    );
}
```

A validação é reaproveitada no construtor; não duplicar as invariantes no mapper ou na fábrica. Testar a hidratação com a Model concreta quando essa integração existir.

## 13. Testes obrigatórios

- Construção válida e rejeição de estados iniciais inválidos.
- Limites, ausência de valores permitidos e cálculos de domínio.
- Transições permitidas e proibidas; estado preservado quando a operação falhar.
- Identidade preservada em leituras/reconstituições equivalentes.
- Testes unitários de comportamento sem rede, planilha, banco, container Laravel ou mocks de infraestrutura.
- Testes de mapper/repository para formatos externos, dados inválidos, identidade estável e contratos de hidratação.
- Quando houver `fromModel()`, testes de equivalência de reconstituição, casts, nulos e ausência de consultas implícitas.

Não introduzir regras inéditas em uma refatoração. Cobrir o comportamento conhecido antes de mover regras e realizar alterações pequenas e verificáveis.

## 14. Checklist de revisão para agentes de IA

- [ ] A classe representa conceito com identidade de domínio justificada?
- [ ] O nome pertence à linguagem do módulo?
- [ ] O estado é tipado, encapsulado e válido?
- [ ] A entidade concentra suas próprias regras, sem absorver orquestração ou persistência?
- [ ] Há métodos de intenção em vez de setters indiscriminados?
- [ ] As invariantes estão protegidas em todas as entradas públicas?
- [ ] A identidade é preservada e não depende da posição da linha?
- [ ] A entidade é abastecida pelo repository, sem conhecer sua implementação?
- [ ] Não há dependências de infraestrutura, exceto a integração `fromModel()` expressamente autorizada?
- [ ] `fromModel()` existe somente quando há Model concreta correspondente e não realiza I/O?
- [ ] As exceptions respeitam `EXCEPTIONS.md` e os códigos oficiais?
- [ ] Os testes cobrem as regras efetivamente existentes, sem inventar requisitos?

## 15. Referências técnicas

Bibliografia-base do projeto (não implica leitura integral nesta elaboração):

- MARTIN, Robert C. *Clean Code*. 2008. Capítulos sobre objetos, estruturas de dados, funções e classes.
- MARTIN, Robert C. *Clean Architecture*. 2017. Regras de negócio e direção das dependências.
- EVANS, Eric. *Domain-Driven Design: Tackling Complexity in the Heart of Software*. 2003/2004.
- VERNON, Vaughn. *Implementing Domain-Driven Design*. 2013.
- FOWLER, Martin. *Refactoring: Improving the Design of Existing Code*. 2ª ed., 2018.

Materiais públicos consultados na elaboração:

- Evans — [DDD Reference (página oficial)](https://www.domainlanguage.com/ddd/reference/).
- Martin — [The Clean Architecture](https://blog.cleancoder.com/uncle-bob/2012/08/13/the-clean-architecture.html) e [Single Responsibility Principle](https://blog.cleancoder.com/uncle-bob/2014/05/08/SingleReponsibilityPrinciple.html).
- Fowler — [Anemic Domain Model](https://martinfowler.com/bliki/AnemicDomainModel.html), [Repository](https://martinfowler.com/eaaCatalog/repository.html), [Data Mapper](https://martinfowler.com/eaaCatalog/dataMapper.html), [Bounded Context](https://martinfowler.com/bliki/BoundedContext.html), [Ubiquitous Language](https://martinfowler.com/bliki/UbiquitousLanguage.html) e [Refactoring](https://martinfowler.com/books/refactoring.html).
- Vernon — [Implementing Domain-Driven Design: Aggregates (excerto)](https://www.informit.com/articles/article.aspx?p=2020371&seqNum=4).
- Microsoft — [Tactical DDD](https://learn.microsoft.com/en-us/azure/architecture/microservices/model/tactical-ddd) e [Domain model validations](https://learn.microsoft.com/dotnet/architecture/microservices/microservice-ddd-cqrs-patterns/domain-model-layer-validations).
- Laravel — [Eloquent ORM 11.x](https://laravel.com/docs/11.x/eloquent).

## 16. Diretriz final

A entidade é a fonte de verdade para as regras que pertencem ao seu conceito de domínio. O repository abastece e persiste; o mapper traduz; o use case coordena; a entidade protege e expressa o negócio. Não transformar uma entidade em classe utilitária, serviço de integração, DTO ou ORM.
