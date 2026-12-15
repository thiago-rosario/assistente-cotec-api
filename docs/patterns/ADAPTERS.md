# ADAPTERS — Padrões de implementação

## 1. Objetivo

Este documento estabelece as diretrizes obrigatórias para criação, implementação, utilização e refatoração de Adapters no `assistente-cotec-api`.

Os agentes de IA DEVEM utilizar este documento como referência ao implementar ou modificar componentes dessa natureza. O objetivo é preservar a legibilidade, a coesão, a separação de responsabilidades, a direção das dependências e a testabilidade, sem introduzir abstrações desnecessárias.

## 2. Fundamentação arquitetural

Um Adapter é um componente responsável por compatibilizar a comunicação entre contratos, representações de dados ou limites arquiteturais distintos. Deve proteger seus consumidores de detalhes de adaptação que não pertencem às suas responsabilidades.

A criação de Adapters deve considerar:

- **SRP (Single Responsibility Principle):** cada Adapter deve possuir uma responsabilidade coesa de adaptação e uma razão bem delimitada para mudar. SRP não significa possuir apenas um método.
- **Clean Architecture:** a adaptação deve preservar os limites da aplicação e impedir que detalhes externos contaminem as regras internas.
- **DIP (Dependency Inversion Principle):** os consumidores devem depender dos contratos, não das implementações concretas.
- **Clean Code:** a adaptação deve tornar a intenção do código mais explícita e reduzir ruído no fluxo principal.
- **DRY:** centralizar adaptações equivalentes que representam o mesmo conhecimento, evitando duplicação injustificada.
- **KISS e YAGNI:** não criar intermediários sem necessidade concreta, nem abstrações antecipando necessidades hipotéticas.

A melhoria de legibilidade é uma consequência desejada da adaptação, mas NÃO é, isoladamente, motivo suficiente para transformar qualquer trecho de código em um Adapter.

## 3. Responsabilidade dos Adapters

Um Adapter DEVE compatibilizar uma comunicação ou representação e preservar a semântica da operação adaptada.

Pode ser responsável por:

- Compatibilizar contratos ou assinaturas de componentes.
- Converter entradas e saídas entre formatos distintos.
- Encapsular detalhes técnicos de comunicação, quando essa for sua responsabilidade específica.
- Delegar a execução a um Usecase por meio de sua interface.
- Encaminhar uma operação já identificada ao componente correspondente, quando esse encaminhamento for apenas técnico.
- Reutilizar outros Adapters por meio de suas interfaces, quando necessário para cumprir a adaptação.

Um Adapter NÃO DEVE assumir a responsabilidade de executar regras de negócio, decidir políticas da aplicação, determinar permissões ou implementar fluxos de negócio. A orquestração de negócio pertence ao Usecase ou ao componente de aplicação apropriado; o Adapter pode apenas coordenar as etapas técnicas da adaptação.

## 4. Quando criar um Adapter

A IA DEVE primeiro identificar a incompatibilidade concreta que precisa ser resolvida: formato, contrato, protocolo, assinatura ou mecanismo de comunicação.

A criação é justificada quando existir uma necessidade real de adaptação e sua extração preservar um limite arquitetural, isolar detalhes técnicos, reduzir duplicação de adaptação ou retirar do consumidor uma responsabilidade que não lhe pertence.

| Situação | Direcionamento |
| --- | --- |
| Um consumidor recebe filtros em um formato incompatível com o contrato de um Usecase. | Criar ou reutilizar um Adapter. |
| Um canal de comunicação precisa invocar um Usecase sem conhecer seus detalhes de entrada e saída. | Criar ou reutilizar um Adapter de comunicação. |
| A mesma adaptação precisa ser mantida em diversos consumidores. | Centralizar a adaptação, se sua responsabilidade for coesa. |
| Um Controller precisa converter dados validados em DTO e serializar o retorno. | Avaliar um Adapter de DTO; não é obrigatório. |
| O consumidor já possui um contrato compatível e uma chamada direta expressiva. | Não criar Adapter apenas para repassar a chamada. |
| Existe apenas uma transformação local trivial, sem benefício arquitetural concreto. | Manter a solução simples no componente apropriado. |
| O código precisa executar cálculos, validar políticas ou coordenar operações de negócio. | Utilizar Usecase, Service, Rule ou componente de domínio apropriado. |
| O único motivo é reduzir linhas ou evitar um método longo. | Avaliar a responsabilidade real antes de criar qualquer classe. |

A quantidade de métodos, de linhas ou de consumidores não determina sozinha a necessidade de um Adapter. Uma única integração pode justificar uma adaptação se houver um limite real a proteger.

## 5. Categorias de Adapters no projeto

Esta classificação é uma convenção do `assistente-cotec-api`, não uma classificação formal da Clean Architecture.

### 5.1. Adapters de comunicação arquitetural — prioridade principal

São os Adapters destinados a compatibilizar a comunicação entre componentes e consumidores da aplicação, evitando que estes conheçam detalhes de contratos e representações que não lhes pertencem.

Devem delegar operações aos componentes responsáveis, utilizando suas interfaces, e podem compor conversões de entrada e saída com outros Adapters.

Exemplo: `WhatsappMessageSearchAdapter`, que recebe uma intenção já identificada e filtros, prepara a entrada do Usecase correspondente e adapta seu retorno para o contrato de comunicação do consumidor.

O Adapter não interpreta a mensagem para descobrir a intenção, não decide regras de busca e não executa a consulta por conta própria.

### 5.2. Adapters de conversão de DTOs — prioridade secundária

São componentes auxiliares utilizados principalmente pelos Controllers e, quando necessário, por outros Adapters, para simplificar a comunicação com a aplicação.

Podem realizar:

- `array` → DTO de entrada, por meio de `fromArray()`;
- DTO de saída → `array`, por meio de `toArray()`;
- Compatibilização de nomes de campos e formatos de fronteira, sem alterar seu significado.

Exemplo: `SearchTechnicalNotebookAdapter`.

A criação de um novo DTO ou Controller NÃO exige a criação automática de um Adapter. A conversão direta de dados já validados é aceitável quando simples e expressiva. Quando existir um Adapter adequado, ele deve ser reutilizado.

O Adapter de DTO não deve invocar Usecases, consultar bancos de dados, aplicar regras de negócio ou realizar autorização. Seu papel é exclusivamente a adaptação de dados.

## 6. Estrutura de diretórios e nomenclatura

Cada Adapter deve pertencer ao módulo responsável pela adaptação.

```text
app/
└── BuildPanel/
    ├── Application/
    │   ├── DTO/
    │   └── Interfaces/
    │       ├── Adapter/
    │       │   ├── SearchTechnicalNotebookAdapterInterface.php
    │       │   └── WhatsappMessageSearchAdapterInterface.php
    │       └── Usecase/
    └── Infra/
        ├── Adapter/
        │   ├── SearchTechnicalNotebookAdapter.php
        │   └── WhatsappMessageSearchAdapter.php
        └── Providers/
```

Convenções obrigatórias:

- Implementação: `App\<Module>\Infra\Adapter`.
- Interface: `App\<Module>\Application\Interfaces\Adapter`.
- Classe: `<Responsibility>Adapter`.
- Interface: `<Responsibility>AdapterInterface`.
- Nomes em inglês, descritivos e em PascalCase para classes e interfaces.
- Métodos em camelCase, com nomes que expressem a operação.
- Evitar nomes genéricos como `GenericAdapter`, `CommonAdapter` ou `HelperAdapter`.

Não criar uma categoria genérica no `Core` apenas porque existe a possibilidade de reutilização futura. Respeitar os limites de cada módulo e utilizar contratos públicos apropriados para comunicação entre módulos.

## 7. Interfaces e injeção de dependências

TODO Adapter, inclusive os Adapters auxiliares de DTOs, DEVE possuir sua própria interface correspondente em `Application/Interfaces/Adapter` e implementá-la explicitamente.

É obrigatório:

- Declarar `strict_types=1` na interface e na implementação.
- Utilizar tipos explícitos nos parâmetros e retornos.
- Documentar estruturas de arrays via PHPDoc quando sua forma não puder ser expressa pelo tipo nativo.
- Injetar dependências pelo construtor, utilizando interfaces e propriedades `private readonly` quando não houver necessidade de reatribuição.
- Registrar o binding entre interface e implementação no Service Provider do módulo responsável.
- Preservar contratos existentes durante refatorações, salvo mudança expressamente autorizada.

A camada `Application` NÃO DEVE importar implementações de `Infra`. Contratos na aplicação não devem expor tipos de frameworks ou fornecedores externos. A camada `Infra` pode depender dos contratos da aplicação. O registro de dependências fica no Service Provider, não no Adapter.

Exemplo de bindings no método `register()` do Provider do módulo `BuildPanel`, utilizando os imports correspondentes:

```php
$this->app->bind(
    SearchTechnicalNotebookAdapterInterface::class,
    SearchTechnicalNotebookAdapter::class,
);

$this->app->bind(
    WhatsappMessageSearchAdapterInterface::class,
    WhatsappMessageSearchAdapter::class,
);
```

Não instanciar Adapters concretos dentro dos consumidores com `new`, nem resolver dependências por `app()` ou pelo container dentro do fluxo de execução. A instanciação de DTOs pelo Adapter, por outro lado, é permitida.

## 8. Exemplo principal: Adapter de comunicação

### 8.1. Interface

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Interfaces\Adapter;

interface WhatsappMessageSearchAdapterInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array{term: string|null, total: int, data: list<array<string, mixed>>}
     */
    public function search(string $intent, array $filters): array;
}
```

### 8.2. Implementação

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Adapter;

use App\BuildPanel\Application\Interfaces\Adapter\SearchTechnicalNotebookAdapterInterface;
use App\BuildPanel\Application\Interfaces\Adapter\WhatsappMessageSearchAdapterInterface;
use App\BuildPanel\Application\Interfaces\Usecase\SearchTechnicalNotebookUsecaseInterface;

class WhatsappMessageSearchAdapter implements WhatsappMessageSearchAdapterInterface
{
    public function __construct(
        private readonly SearchTechnicalNotebookUsecaseInterface $searchTechnicalNotebook,
        private readonly SearchTechnicalNotebookAdapterInterface $technicalNotebookAdapter,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array{term: string|null, total: int, data: list<array<string, mixed>>}
     */
    public function search(string $intent, array $filters): array
    {
        return match ($intent) {
            'search_technical_notebook' => $this->technicalNotebookAdapter->toArray(
                ($this->searchTechnicalNotebook)($this->technicalNotebookAdapter->fromArray($filters)),
            ),
            default => $this->emptyResult(),
        };
    }

    /**
     * @return array{term: string|null, total: int, data: list<array<string, mixed>>}
     */
    private function emptyResult(): array
    {
        return [
            'term' => null,
            'total' => 0,
            'data' => [],
        ];
    }
}
```

### 8.3. Análise da responsabilidade

O Adapter recebe uma intenção já resolvida e filtros, encaminha a operação de busca, delega a conversão dos dados ao Adapter especializado, executa o Usecase por sua interface e devolve o formato esperado pelo consumidor.

O `match` é permitido neste exemplo porque representa um encaminhamento técnico. Não deve evoluir para um mecanismo que determine políticas de negócio ou concentre todas as operações do WhatsApp. Caso isso aconteça, a decisão deve ser transferida ao componente de aplicação responsável.

O `emptyResult()` preserva o comportamento apresentado no exemplo para intenções não suportadas. Esse retorno não constitui uma regra universal: em novos Adapters, a conduta diante de operações desconhecidas deve respeitar o contrato. Nunca transformar falhas de execução, autorização ou integração em resultados vazios silenciosamente.

## 9. Exemplo auxiliar: Adapter de DTO

### 9.1. Interface

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Interfaces\Adapter;

use App\BuildPanel\Application\DTO\SearchTechnicalNotebookInputDTO;
use App\BuildPanel\Application\DTO\SearchTechnicalNotebookOutputDTO;

interface SearchTechnicalNotebookAdapterInterface
{
    public function fromArray(array $payload): SearchTechnicalNotebookInputDTO;

    public function toArray(SearchTechnicalNotebookOutputDTO $dto): array;
}
```

### 9.2. Implementação

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Adapter;

use App\BuildPanel\Application\DTO\SearchTechnicalNotebookInputDTO;
use App\BuildPanel\Application\DTO\SearchTechnicalNotebookOutputDTO;
use App\BuildPanel\Application\Interfaces\Adapter\SearchTechnicalNotebookAdapterInterface;

class SearchTechnicalNotebookAdapter implements SearchTechnicalNotebookAdapterInterface
{
    public function fromArray(array $payload): SearchTechnicalNotebookInputDTO
    {
        return new SearchTechnicalNotebookInputDTO(
            process: $payload['process'] ?? null,
            municipality: $payload['municipality'] ?? null,
            force: $payload['force'] ?? null,
            buildStatus: $payload['build_status'] ?? $payload['buildStatus'] ?? null,
            term: $payload['term'] ?? null,
        );
    }

    public function toArray(SearchTechnicalNotebookOutputDTO $dto): array
    {
        return [
            'term' => $dto->term,
            'total' => $dto->total,
            'data' => $dto->data,
        ];
    }
}
```

### 9.3. Análise da responsabilidade

Os métodos `fromArray()` e `toArray()` pertencem à mesma responsabilidade: compatibilizar os dados da operação de busca do caderno técnico. A presença de dois métodos não viola, por si só, o SRP.

A aceitação de `build_status` e `buildStatus` representa compatibilidade técnica de nomenclatura. A precedência do primeiro campo não nulo é mantida conforme o exemplo. Campos opcionais podem receber `null` apenas quando o contrato assim permitir.

Esses exemplos pressupõem DTOs e interfaces de Usecase já existentes e dados de entrada compatíveis com seus tipos. Em novas implementações, documentar a estrutura exata dos arrays conforme os contratos reais; não inferir tipos de campos sem verificar os DTOs. O Adapter não substitui a validação de entrada realizada pelo componente de fronteira nem a validação de invariantes pelo domínio.

## 10. Fluxo de comunicação

Exemplo de fluxo de execução de uma busca recebida por um canal externo:

```text
Consumidor (canal WhatsApp)
    │
    ▼
WhatsappMessageSearchAdapter (via interface)
    │
    ├── SearchTechnicalNotebookAdapter::fromArray()
    │       └── InputDTO
    │
    ├── SearchTechnicalNotebookUsecase (via interface)
    │       └── OutputDTO
    │
    └── SearchTechnicalNotebookAdapter::toArray()
            └── Retorno adaptado ao consumidor
```

Este fluxo representa a execução em runtime, não a direção das dependências de código-fonte. Os contratos e DTOs pertencem à camada de aplicação e as implementações permanecem na infraestrutura.

Em Controllers, a utilização de Adapter de DTO é opcional: dados validados podem ser convertidos diretamente se o código permanecer simples. A execução do Usecase deve continuar sendo explícita e as responsabilidades de resposta HTTP permanecem no componente apropriado.

## 11. Limites de responsabilidade

| Componente | Responsabilidade predominante |
| --- | --- |
| Controller | Receber a requisição, delegar a operação e construir a resposta HTTP. |
| Adapter | Compatibilizar contratos, formatos e comunicação entre componentes. |
| Usecase | Executar e coordenar uma operação de negócio da aplicação. |
| Service | Encapsular uma operação especializada de aplicação, domínio ou infraestrutura conforme sua natureza. |
| Repository | Abstrair o acesso e a persistência de dados. |
| Mapper | Mapear representações ou estruturas de dados conforme responsabilidade específica. |
| Parser | Interpretar uma representação de entrada segundo um formato definido. |
| Rule | Encapsular uma regra ou condição específica. |
| DTO | Transportar dados entre componentes. |
| Provider | Registrar os bindings de dependências do módulo. |

A distinção é feita pela responsabilidade predominante, não pela quantidade de métodos ou pela mera presença de conversões. Se um Mapper ou Parser existente já resolve a transformação, não duplicá-la em um Adapter. Um Adapter de integração pode utilizar um cliente externo quando necessário para compatibilizar o contrato, mas não deve absorver a responsabilidade de um Repository, nem incorporar consultas SQL ou persistência que pertençam a ele.

## 12. Restrições e antipadrões

É proibido:

- Criar Adapter sem interface ou sem binding no Provider responsável.
- Criar Adapter genérico para armazenar funções que não possuem relação entre si.
- Criar Adapter apenas para diminuir a quantidade de linhas de um arquivo.
- Criar intermediários que apenas encaminham chamadas sem adaptação ou justificativa arquitetural.
- Transferir regras de negócio de Usecases, Services, Rules ou entidades para Adapters.
- Realizar autorização de negócio ou substituir a validação de entrada por valores padrão arbitrários.
- Acoplar a camada de aplicação a implementações de infraestrutura ou tipos externos.
- Duplicar uma adaptação existente ou criar dependências circulares entre Adapters.
- Capturar indiscriminadamente exceções, ocultar falhas ou devolver sucesso/resultados vazios quando a operação falhar.
- Expor dados sensíveis ao serializar DTOs; construir saídas explicitamente conforme o contrato.

Quando houver necessidade de traduzir uma exceção técnica de fronteira, fazê-lo de maneira específica, preservando a causa e seguindo `EXCEPTIONS.md`. Não alterar a política de erro da aplicação por conveniência do Adapter.

## 13. Testabilidade

Novos Adapters e refatorações de comportamento devem possuir testes compatíveis com sua responsabilidade, utilizando PHPUnit e os padrões de testes do projeto.

Para Adapters de comunicação, testar quando aplicável:

- Encaminhamento correto da operação suportada.
- Conversão dos filtros e delegação ao Usecase pela interface.
- Contrato do retorno adaptado.
- Comportamento definido para operações não suportadas.
- Propagação ou tradução prevista de falhas, sem mascará-las.

Para Adapters de DTOs, testar quando aplicável:

- Conversões de entrada e saída.
- Campos opcionais, aliases e precedência entre representações.
- Preservação dos valores e estrutura de retorno.
- Comportamento contratado diante de entradas incompatíveis.

Utilizar mocks ou stubs das interfaces quando necessário. Testes unitários de Adapters de conversão não devem exigir banco de dados, rede ou inicialização desnecessária do Laravel. Verificar a resolução dos bindings em teste de integração quando pertinente.

## 14. Checklist obrigatório para os agentes de IA

Antes de criar ou modificar um Adapter, verificar:

- [ ] Existe uma necessidade concreta de adaptação entre contratos, formatos ou componentes?
- [ ] A responsabilidade pode ser descrita de forma específica e coesa?
- [ ] Já existe um Adapter, Mapper ou Parser que pode resolver essa necessidade sem duplicação?
- [ ] A classe está no módulo correto, em `Infra/Adapter`?
- [ ] A interface está em `Application/Interfaces/Adapter` e é implementada explicitamente?
- [ ] As dependências são injetadas por interfaces e o Provider do módulo registra o binding?
- [ ] Os tipos e contratos de entrada e saída estão definidos?
- [ ] As regras de negócio permanecem nos componentes responsáveis?
- [ ] O Adapter preserva o contrato e não mascara falhas?
- [ ] A adaptação melhora a comunicação sem introduzir complexidade desnecessária?
- [ ] Os testes relevantes foram adicionados ou atualizados?

Se não existir uma necessidade concreta de adaptação, NÃO criar um Adapter. Se a responsabilidade pertencer a outro tipo de componente, utilizar o componente adequado. Uma vez decidida a criação de um Adapter, sua interface e seu binding são obrigatórios, independentemente de sua categoria.

## 15. Referências técnicas

- Martin, Robert C. *The Single Responsibility Principle* (2014). https://blog.cleancoder.com/uncle-bob/2014/05/08/SingleReponsibilityPrinciple.html
- Martin, Robert C. *The Clean Architecture* (2012). https://blog.cleancoder.com/uncle-bob/2012/08/13/the-clean-architecture.html
- Martin, Robert C. *Clean Code* (2008).
- Martin, Robert C. *Clean Architecture* (2017).
- Laravel 11 — Service Container. https://laravel.com/docs/11.x/container

As referências fundamentam os princípios gerais. A estrutura de namespaces, a obrigatoriedade de uma interface por Adapter, os bindings por módulo e a priorização das categorias são convenções específicas deste projeto.
