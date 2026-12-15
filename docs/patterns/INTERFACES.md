# Interfaces

## 1. Objetivo

Estabelecer os padrões para criação e manutenção das interfaces da aplicação, garantindo contratos claros, específicos, tipados e coerentes com a responsabilidade de cada componente.

As interfaces devem favorecer a inversão de dependências, o baixo acoplamento e a separação de responsabilidades, sem introduzir abstrações desnecessárias.

## 2. Organização e nomenclatura

- Cada interface deve possuir seu próprio arquivo PHP.
- O nome do arquivo deve corresponder exatamente ao nome da interface.
- O nome deve representar a responsabilidade do contrato e possuir o sufixo `Interface`.
- As interfaces de aplicação devem pertencer ao módulo responsável pelo contrato e ser organizadas em `Application/Interfaces/{Categoria}`.
- O namespace deve corresponder à localização do arquivo e à categoria do componente.
- Para categorias não abordadas neste documento, consultar os padrões existentes no módulo e as diretrizes arquiteturais do projeto antes de definir sua estrutura.

Exemplo de organização:

```text
app/
└── BuildPanel/
    └── Application/
        └── Interfaces/
            ├── Adapter/
            │   └── SearchTechnicalNotebookAdapterInterface.php
            ├── Mapper/
            │   └── TechnicalNotebookSheetMapperInterface.php
            ├── Parser/
            │   └── WhatsappMessageInterpretationParserInterface.php
            └── Usecase/
                └── SearchTechnicalNotebookUsecaseInterface.php
```

## 3. Regras gerais

- Utilizar `declare(strict_types=1);` em todos os arquivos.
- Declarar explicitamente a visibilidade `public`, os tipos dos parâmetros e os tipos de retorno dos métodos.
- Utilizar nomes de métodos claros e coerentes com a finalidade do contrato.
- Manter apenas os métodos necessários à responsabilidade da interface, evitando contratos genéricos ou excessivamente abrangentes.
- Utilizar PHPDoc quando a tipagem nativa do PHP não for suficiente para representar a estrutura dos dados, como array shapes e tipos dos elementos de uma coleção.
- Não adicionar PHPDoc redundante quando a assinatura já expressar integralmente o contrato.
- Não implementar lógica de negócio, transformação de dados ou detalhes de execução na interface.
- Não introduzir dependências de implementações concretas de infraestrutura ou de detalhes do framework nos contratos da camada de aplicação.
- Não criar interfaces, métodos ou abstrações para necessidades futuras não demonstradas.

## 4. Padrões por categoria

Cada categoria possui uma responsabilidade específica. As assinaturas apresentadas a seguir são referências do projeto e não devem ser replicadas indiscriminadamente em outros contratos.

### 4.1. Adapter Interfaces

**Localização:** `Application/Interfaces/Adapter/`

Definem contratos de adaptação de dados entre representações utilizadas pela aplicação e seus consumidores.

- Utilizar nomes que expressem a transformação realizada, como `fromArray` e `toArray`, quando aplicáveis.
- Utilizar DTOs tipados quando eles fizerem parte do contrato.
- Documentar a estrutura dos arrays quando ela for conhecida e relevante para o contrato.
- Não exigir os dois métodos em todos os adapters. Declarar apenas as transformações necessárias.

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Interfaces\Adapter;

use App\BuildPanel\Application\DTO\SearchTechnicalNotebookInputDTO;
use App\BuildPanel\Application\DTO\SearchTechnicalNotebookOutputDTO;

interface SearchTechnicalNotebookAdapterInterface
{
    /**
     * @param  array{process?: string|null, municipality?: string|null, force?: string|null, build_status?: string|null, buildStatus?: string|null, term?: string|null}  $payload
     */
    public function fromArray(array $payload): SearchTechnicalNotebookInputDTO;

    /**
     * @return array{term: string|null, total: int, data: list<array<string, mixed>>}
     */
    public function toArray(SearchTechnicalNotebookOutputDTO $dto): array;
}
```

### 4.2. Mapper Interfaces

**Localização:** `Application/Interfaces/Mapper/`

Definem contratos de mapeamento entre representações de dados e objetos da aplicação ou do domínio.

- Nomear os métodos conforme a origem ou a operação de mapeamento, como `fromRow`.
- Declarar explicitamente o tipo de retorno correspondente ao objeto mapeado.
- Não adicionar operações de persistência, busca ou orquestração ao contrato de mapeamento.

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Interfaces\Mapper;

use App\BuildPanel\Domain\Entity\TechnicalNotebookEntity;

interface TechnicalNotebookSheetMapperInterface
{
    public function fromRow(array $row): TechnicalNotebookEntity;
}
```

### 4.3. Parser Interfaces

**Localização:** `Application/Interfaces/Parser/`

Definem contratos de interpretação de dados em determinado formato para uma representação estruturada.

- Utilizar `parse` como nome do método de interpretação.
- Declarar apenas os formatos de entrada realmente suportados.
- Utilizar union types quando o contrato precisar aceitar mais de um tipo de entrada.
- Declarar explicitamente o tipo de retorno da interpretação.

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Interfaces\Parser;

use App\BuildPanel\Application\DTO\WhatsappMessageInterpretationDTO;

interface WhatsappMessageInterpretationParserInterface
{
    /**
     * @param  array<string, mixed>|string  $interpretation
     */
    public function parse(array|string $interpretation): WhatsappMessageInterpretationDTO;
}
```

### 4.4. Usecase Interfaces

**Localização:** `Application/Interfaces/Usecase/`

Definem o contrato de execução de um caso de uso da aplicação.

- Cada interface deve representar um único caso de uso.
- Utilizar `__invoke` como método de execução.
- Declarar os tipos de entrada e saída de acordo com a necessidade do caso de uso, utilizando os DTOs correspondentes quando aplicáveis.
- Não adicionar métodos auxiliares de implementação ao contrato.

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Interfaces\Usecase;

use App\BuildPanel\Application\DTO\SearchTechnicalNotebookInputDTO;
use App\BuildPanel\Application\DTO\SearchTechnicalNotebookOutputDTO;

interface SearchTechnicalNotebookUsecaseInterface
{
    public function __invoke(SearchTechnicalNotebookInputDTO $input): SearchTechnicalNotebookOutputDTO;
}
```

## 5. Implementação e resolução de dependências

A interface define o contrato. A classe responsável por implementá-lo deve respeitar esse contrato e as diretrizes específicas de sua categoria.

Quando uma interface precisar ser resolvida pelo Service Container, o binding deverá ser registrado no Service Provider do módulo responsável, conforme as diretrizes de `PROVIDERS.md`.

## 6. Diretrizes para agentes de IA

Antes de criar ou modificar uma interface:

1. Verificar se já existe um contrato que atenda à necessidade.
2. Identificar a categoria, a responsabilidade e o módulo proprietário do contrato.
3. Consultar as interfaces existentes e o documento específico da categoria, quando disponível.
4. Definir somente as assinaturas necessárias, respeitando os tipos e a nomenclatura do projeto.
5. Ao alterar um contrato existente, verificar os impactos nas implementações, consumidores, bindings e testes.

Não utilizar a ausência de uma regra neste documento como autorização para introduzir novos padrões arquiteturais. Em caso de conflito ou ausência de um padrão identificável, sinalizar a dúvida antes de estabelecer uma nova convenção.
