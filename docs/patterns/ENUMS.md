# ENUMS — Padrões de Engenharia de Software

## 1. Objetivo

Este documento estabelece as regras obrigatórias para criação, organização, utilização e manutenção de Enums no `assistente-cotec-api`.

Os agentes de Inteligência Artificial DEVEM seguir estas regras ao gerar, modificar ou refatorar código. O objetivo é manter a consistência entre módulos, preservar a separação de responsabilidades das camadas e garantir a identificação inequívoca dos códigos de exceção.

Este documento complementa `ARCHITECTURE.md`, `NAMING_CONVENTIONS.md` e `EXCEPTIONS.md`. A convenção de nomenclatura aqui definida é específica do projeto e prevalece sobre recomendações externas de estilo conflitantes.

Os termos **DEVE**, **NÃO DEVE** e **PROIBIDO** representam regras obrigatórias.

## 2. Organização arquitetural

Cada Enum DEVE pertencer ao módulo e à camada responsáveis pelo conceito que representa.

A localização obrigatória é:

```text
app/<Module>/<Layer>/Enum/<Name>Enum.php
```

As camadas previstas são `Application`, `Domain` e `Infra`. O diretório DEVE ser denominado `Enum`, no singular e com a inicial maiúscula.

Exemplo de estrutura possível:

```text
app/
├── Core/
│   ├── Application/
│   │   └── Enum/
│   │       └── CodeExceptionEnum.php
│   ├── Domain/
│   │   └── Enum/
│   │       └── CodeExceptionEnum.php
│   └── Infra/
│       └── Enum/
│           └── CodeExceptionEnum.php
└── BuildPanel/
    ├── Application/
    │   └── Enum/
    │       └── CodeExceptionEnum.php
    ├── Domain/
    │   └── Enum/
    │       └── CodeExceptionEnum.php
    └── Infra/
        └── Enum/
            └── CodeExceptionEnum.php
```

A estrutura acima é ilustrativa, não uma ordem para criar todos esses arquivos antecipadamente.

- `Application`: conceitos relacionados à execução e orquestração de casos de uso.
- `Domain`: conceitos, classificações e estados pertencentes ao domínio e às suas regras de negócio.
- `Infra`: conceitos técnicos de infraestrutura, persistência, integrações e comunicação externa.

A localização de um Enum DEVE respeitar a direção de dependências definida pela arquitetura. Um Enum de domínio NÃO DEVE depender da infraestrutura. O `Core` NÃO DEVE ser utilizado como destino genérico para Enums específicos de outros módulos.

## 3. Padrão de nomenclatura

### 3.1. Nome do Enum e do arquivo

Todo Enum DEVE:

- Utilizar nomenclatura em inglês, clara e expressiva.
- Utilizar `PascalCase` no nome da declaração.
- Possuir o sufixo `Enum`.
- Ser declarado em arquivo próprio, com nome idêntico ao da declaração e extensão `.php`.
- Possuir namespace correspondente à sua localização.
- Utilizar `declare(strict_types=1);`.

| Correto | Incorreto |
| --- | --- |
| `BuildStatusEnum.php` | `buildStatus.php` |
| `CodeExceptionEnum.php` | `ExceptionCodes.php` |
| `ReportTypeEnum.php` | `report_type_enum.php` |

### 3.2. Nomenclatura dos cases

**Todos os `cases` de todos os Enums DEVEM utilizar `UPPER_SNAKE_CASE` (também conhecido como `SCREAMING_SNAKE_CASE`).**

As palavras DEVEM ser escritas em letras maiúsculas e separadas por underscores (`_`). Essa regra vale para Enums de exceção, status, tipos, classificações, opções e quaisquer outros conceitos.

```php
// Correto
case MESSAGE_NOT_CONTENT;
case OPEN_AI_EMPTY_RESPONSE;
case GOOGLE_SHEET_READ;
case IN_PROGRESS;

// Incorreto
case MessageNotContent;
case OpenAIEmptyResponse;
case googleSheetRead;
case in_progress;
```

A utilização de `PascalCase`, `camelCase` ou `snake_case` minúsculo nos nomes dos cases é PROIBIDA, mesmo que uma convenção externa recomende outro estilo.

A regra aplica-se ao **identificador do case**, não necessariamente ao seu valor. Um Enum respaldado por `string` pode possuir valores em minúsculas, por exemplo, conforme o contrato ou significado de domínio. Valores existentes NÃO DEVEM ser alterados apenas para acompanhar uma mudança de nomenclatura do identificador.

## 4. Enums de códigos de exceção

### 4.1. Responsabilidade e criação sob demanda

Toda exceção específica do projeto DEVE possuir um código registrado no `CodeExceptionEnum` do mesmo módulo e da mesma camada à qual pertence.

O `CodeExceptionEnum` DEVE ser um backed enum do tipo `int`, com valores explícitos.

- Se a camada ainda não possuir exceções próprias, NÃO criar um `CodeExceptionEnum` vazio ou preventivo.
- Ao criar a primeira exceção da camada, criar obrigatoriamente seu `CodeExceptionEnum`.
- Se já existir um `CodeExceptionEnum` na camada, reutilizar esse arquivo e acrescentar o case necessário.
- NÃO criar um Enum de códigos por classe de exceção.
- NÃO centralizar códigos de diferentes módulos ou camadas em um único Enum global.

### 4.2. Estrutura numérica

Todo código DEVE possuir quatro dígitos e seguir o formato `MLSS`:

| Componente | Posição | Responsabilidade |
| --- | --- | --- |
| `M` | Primeiro dígito | Identificador do módulo, de 1 a 9 |
| `L` | Segundo dígito | Identificador da camada |
| `SS` | Dois últimos dígitos | Sequencial da exceção, de 01 a 99 |

Fórmula de composição:

```text
Código = (M × 1000) + (L × 100) + SS
```

Exemplo: `2103` identifica a terceira posição sequencial da camada `Domain` do módulo `BuildPanel`.

A fórmula descreve a convenção. Os valores DEVEM ser declarados literalmente no Enum, não calculados dinamicamente em tempo de execução.

### 4.3. Identificadores das camadas

| Camada | Identificador | Sequencial |
| --- | ---: | --- |
| Application | 0 | 01–99 |
| Domain | 1 | 01–99 |
| Infra | 2 | 01–99 |

O sequencial é independente para cada combinação de módulo e camada. Os códigos terminados em `00` NÃO DEVEM ser atribuídos a exceções. Os identificadores de camada de 3 a 9 não estão atribuídos pela convenção atual e NÃO DEVEM ser utilizados sem revisão deste documento.

### 4.4. Registro oficial de identificadores de módulos

| Módulo | Identificador | Faixa reservada | Application | Domain | Infra |
| --- | ---: | --- | --- | --- | --- |
| Core | 1 | 1000–1999 | 1001–1099 | 1101–1199 | 1201–1299 |
| BuildPanel | 2 | 2000–2999 | 2001–2099 | 2101–2199 | 2201–2299 |

O registro acima contém as atribuições confirmadas nesta convenção. As demais faixas estão disponíveis para futuras atribuições, sem vinculação antecipada a nomes de módulos.

| Identificador futuro | Faixa reservável | Application | Domain | Infra |
| ---: | --- | --- | --- | --- |
| 3 | 3000–3999 | 3001–3099 | 3101–3199 | 3201–3299 |
| 4 | 4000–4999 | 4001–4099 | 4101–4199 | 4201–4299 |
| 5 | 5000–5999 | 5001–5099 | 5101–5199 | 5201–5299 |
| 6 | 6000–6999 | 6001–6099 | 6101–6199 | 6201–6299 |
| 7 | 7000–7999 | 7001–7099 | 7101–7199 | 7201–7299 |
| 8 | 8000–8999 | 8001–8099 | 8101–8199 | 8201–8299 |
| 9 | 9000–9999 | 9001–9099 | 9101–9199 | 9201–9299 |

Ao introduzir um novo módulo:

1. Consultar o registro oficial e verificar os identificadores já atribuídos.
2. Verificar o código existente para identificar eventuais conflitos ou atribuições ainda não documentadas.
3. Utilizar o próximo identificador sequencial disponível e registrar a nova atribuição neste documento como parte da alteração que introduz o módulo, mediante aprovação dessa atribuição.
4. Preservar os identificadores já atribuídos, inclusive se um módulo for renomeado ou removido.
5. Criar os Enums de exceção somente quando surgirem exceções em suas respectivas camadas.

O próximo identificador previsto é `3`, desde que não exista atribuição conflitante no código ou no registro atualizado. A IA NÃO DEVE inventar identificadores, reservar faixas para módulos hipotéticos ou alterar atribuições existentes por conta própria.

### 4.5. Controle da sequência e unicidade

- O primeiro código de cada camada DEVE utilizar o sequencial `01`.
- Novas exceções DEVEM utilizar o próximo sequencial após o maior já atribuído naquela combinação de módulo e camada, considerando também códigos descontinuados.
- Os cases DEVEM permanecer em ordem numérica crescente.
- Códigos de exceção NÃO DEVEM ser duplicados em toda a aplicação, mesmo entre Enums distintos.
- Códigos já publicados ou atribuídos NÃO DEVEM ser renumerados para preencher lacunas ou reorganizar o arquivo.
- Códigos removidos NÃO DEVEM ser reutilizados. A descontinuação DEVE ser registrada no histórico do próprio Enum (por exemplo, comentário com o código reservado) ou em registro documental rastreável.
- Um mesmo tipo de exceção DEVE reutilizar seu case existente quando não houver mudança de significado; NÃO criar novos códigos apenas por existir um novo local de lançamento da mesma exceção.

A unicidade global precisa ser verificada entre os diferentes arquivos. O PHP não garante a unicidade de valores entre Enums distintos.

### 4.6. Capacidade atual

A convenção suporta nove identificadores de módulos e 99 códigos por camada, incluindo códigos descontinuados que não podem ser reutilizados.

Essa capacidade é suficiente para o escopo atual. NÃO introduzir códigos de cinco dígitos, novos identificadores de camada, mecanismos dinâmicos de geração ou estratégias de expansão antecipadas.

Caso a capacidade seja efetivamente atingida, a alteração do padrão DEVE ser discutida, aprovada e documentada antes de novas atribuições. NÃO ultrapassar silenciosamente os limites definidos.

## 5. Exemplos de implementação

Todos os códigos e cases desta seção são exemplos didáticos de estrutura. Eles NÃO constituem um inventário real de exceções e NÃO DEVEM ser copiados para a aplicação sem consultar os Enums existentes.

### 5.1. Core — Application

`app/Core/Application/Enum/CodeExceptionEnum.php`

```php
<?php

declare(strict_types=1);

namespace App\Core\Application\Enum;

enum CodeExceptionEnum: int
{
    case MESSAGE_NOT_CONTENT = 1001;
    case OPEN_AI_EMPTY_RESPONSE = 1002;
}
```

### 5.2. BuildPanel — Application

`app/BuildPanel/Application/Enum/CodeExceptionEnum.php`

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Enum;

enum CodeExceptionEnum: int
{
    case SEARCH_TECHNICAL_NOTEBOOK_ERROR = 2001;
    case MESSAGE_INTERPRETATION_ERROR = 2002;
    case MUNICIPALITY_EXTRACTION_ERROR = 2003;
}
```

### 5.3. BuildPanel — Domain

`app/BuildPanel/Domain/Enum/CodeExceptionEnum.php`

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Domain\Enum;

enum CodeExceptionEnum: int
{
    case INVALID_MUNICIPALITY = 2101;
    case INVALID_SEI_PROCESS = 2102;
    case INVALID_BUILD_STATUS = 2103;
}
```

### 5.4. BuildPanel — Infra

`app/BuildPanel/Infra/Enum/CodeExceptionEnum.php`

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Enum;

enum CodeExceptionEnum: int
{
    case GOOGLE_SHEET_READ_ERROR = 2201;
    case GOOGLE_SHEET_CONNECTION_ERROR = 2202;
    case EXTERNAL_API_RESPONSE_ERROR = 2203;
}
```

## 6. Integração com Exceptions

A classe de exceção DEVE importar o `CodeExceptionEnum` correspondente ao próprio módulo e camada e acessar o valor numérico por meio de `->value`.

Exemplo de integração, considerando uma exceção de Application:

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Exception;

use App\BuildPanel\Application\Enum\CodeExceptionEnum;
use RuntimeException;
use Throwable;

class SearchTechnicalNotebookException extends RuntimeException
{
    public function __construct(
        string $message = 'Erro ao buscar informações na aba do caderno técnico',
        int $code = CodeExceptionEnum::SEARCH_TECHNICAL_NOTEBOOK_ERROR->value,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}
```

O exemplo demonstra a utilização do Enum. As demais regras de implementação, nomenclatura e organização de exceções são definidas em `EXCEPTIONS.md`.

É PROIBIDO declarar o código diretamente na classe de exceção por meio de um número literal ou de uma constante numérica privada. Também é PROIBIDO importar o `CodeExceptionEnum` de outra camada ou módulo para atribuir um código a uma exceção própria.

```php
// Incorreto: número literal na declaração da exceção.
int $code = 2001;

// Incorreto: constante privada para armazenar o código.
private const int SEARCH_TECHNICAL_NOTEBOOK_ERROR_CODE = 2001;

// Correto: utilizar o case do Enum correspondente.
int $code = CodeExceptionEnum::SEARCH_TECHNICAL_NOTEBOOK_ERROR->value;
```

O agente NÃO DEVE substituir o código padrão por um valor arbitrário ao instanciar uma exceção. O parâmetro `code` permanece no construtor conforme o contrato adotado para as Exceptions.

## 7. Enums de outros conceitos

O padrão numérico `MLSS` é exclusivo de `CodeExceptionEnum`. Os demais Enums NÃO DEVEM adotar essa numeração automaticamente.

A escolha entre um Enum puro, um backed enum de `string` ou um backed enum de `int` DEVE ser determinada pela necessidade real do conceito e pelos contratos existentes.

### 7.1. Exemplo de backed enum de string

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Domain\Enum;

enum BuildStatusEnum: string
{
    case IN_PROGRESS = 'in_progress';
    case COMPLETED = 'completed';
    case PARALYZED = 'paralyzed';
}
```

### 7.2. Regras de responsabilidade

- Cada Enum DEVE representar um conjunto finito, coeso e semanticamente relacionado de alternativas.
- NÃO agrupar conceitos independentes em um Enum genérico apenas para reduzir a quantidade de arquivos.
- NÃO utilizar Enums para conjuntos dinâmicos de dados que necessitem de persistência ou configuração variável.
- NÃO introduzir acesso a banco de dados, requisições externas, resolução de dependências ou orquestração de casos de uso dentro de Enums.
- Métodos simples e coesos diretamente relacionados ao significado do Enum podem ser utilizados quando necessários, respeitando o SRP e a camada responsável.
- Utilizar o tipo do Enum em parâmetros e retornos quando representar diretamente o conceito modelado; utilizar `->value` quando o contrato exigir o valor escalar.

## 8. Adequação de código legado

O padrão anteriormente apresentado em `App\Core\Enum\CodeExceptionEnum` e os identificadores em PascalCase devem ser considerados legados em relação a esta convenção.

A adoção do novo padrão não autoriza a IA a modificar silenciosamente toda a aplicação. A migração de código existente DEVE ser conduzida como alteração controlada:

1. Inventariar Enums, exceções, códigos existentes, namespaces e referências.
2. Classificar cada exceção por módulo e camada de responsabilidade.
3. Identificar conflitos entre códigos existentes e as novas faixas, inclusive códigos terminados em `00`.
4. Planejar e aprovar explicitamente eventuais renumerações necessárias para a migração inicial, mantendo um mapeamento entre valores antigos e novos.
5. Atualizar imports, referências aos cases, configurações, testes e consumidores afetados, inclusive usos de `->name`, serialização e contratos externos quando existentes.
6. Preservar os valores dos Enums de negócio, salvo mudança de contrato aprovada.
7. Executar os testes aplicáveis e verificar duplicidades, compatibilidade e referências antigas.

A regra de imutabilidade dos códigos vale para as atribuições estabelecidas. Qualquer exceção necessária à migração inicial exige decisão explícita e registro; não é autorização para renumeração rotineira.

## 9. Checklist obrigatório para agentes de IA

Antes de concluir uma criação ou alteração envolvendo Enums, verificar:

- [ ] O Enum está no módulo e na camada responsáveis pelo conceito.
- [ ] O diretório está denominado `Enum` e o namespace corresponde ao caminho.
- [ ] Existe `declare(strict_types=1);`.
- [ ] O nome está em PascalCase, possui sufixo `Enum` e corresponde ao arquivo.
- [ ] Todos os cases estão em UPPER_SNAKE_CASE e possuem nomes expressivos em inglês.
- [ ] O tipo do Enum é adequado à sua responsabilidade e aos contratos existentes.
- [ ] Não foram criados Enums vazios ou preventivos.
- [ ] Para exceções, foi utilizado o `CodeExceptionEnum: int` do próprio módulo e camada.
- [ ] O identificador do módulo consta no registro oficial.
- [ ] O código está na faixa correta e possui um sequencial válido.
- [ ] Não existem códigos duplicados, reutilizados ou renumerados sem aprovação.
- [ ] Os cases de códigos estão organizados em ordem numérica crescente.
- [ ] A exceção referencia o case correspondente por `->value`.
- [ ] As dependências respeitam a arquitetura e a responsabilidade do Enum.
- [ ] As referências existentes e os testes aplicáveis foram verificados.

Se alguma regra não puder ser atendida, o agente DEVE identificar o impedimento e NÃO DEVE inventar uma convenção alternativa.

## 10. Diretriz final

Enums são componentes de modelagem e padronização. Devem possuir responsabilidade específica, nomenclatura consistente e localização arquitetural adequada.

Para os códigos de exceção, o módulo identifica a faixa de milhares, a camada identifica a faixa de centenas e os dois últimos dígitos identificam a posição sequencial da exceção. A criação sob demanda e a preservação das atribuições existentes são obrigatórias.

O padrão do projeto DEVE prevalecer sobre preferências individuais ou sugestões automáticas de ferramentas de geração de código.
