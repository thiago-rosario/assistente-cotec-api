# Exceptions — Padrão de Engenharia

## 1. Objetivo

Estabelecer o padrão obrigatório para criação, organização, nomenclatura, lançamento e reutilização de exceptions no `assistente-cotec-api`.

Este documento deve ser seguido por desenvolvedores e agentes de Inteligência Artificial durante a criação, manutenção e refatoração de código. O objetivo é garantir exceptions específicas, rastreáveis, semanticamente claras e organizadas de acordo com os limites de cada módulo e camada.

As regras deste documento são obrigatórias. A IA não deve introduzir padrões alternativos de exceptions sem autorização explícita.

## 2. Organização arquitetural

A partir desta definição, cada camada de cada módulo deve possuir seu próprio diretório `Exception`, quando necessário. As exceptions não devem mais ser centralizadas em um diretório genérico na raiz do módulo.

Exemplo de organização do módulo `BuildPanel`:

```text
app/
└── BuildPanel/
    ├── Application/
    │   └── Exception/
    ├── Domain/
    │   └── Exception/
    ├── Infra/
    │   └── Exception/
    └── Presentation/
        └── Exception/
```

| Camada | Responsabilidade das exceptions |
| --- | --- |
| `Application/Exception` | Falhas relacionadas à execução de casos de uso, operações e fluxos da aplicação. |
| `Domain/Exception` | Violações de regras de negócio, invariantes e condições inválidas do domínio. |
| `Infra/Exception` | Falhas relacionadas a persistência, integrações externas, comunicação e outros detalhes de infraestrutura. |
| `Presentation/Exception` | Falhas específicas da camada de apresentação e de seus mecanismos de entrada e saída. |

O namespace deve corresponder exatamente à localização do arquivo:

```php
namespace App\BuildPanel\Application\Exception;
namespace App\BuildPanel\Domain\Exception;
namespace App\BuildPanel\Infra\Exception;
namespace App\BuildPanel\Presentation\Exception;
```

Os namespaces acima são alternativas de localização, não declarações a serem reunidas em um único arquivo.

### 2.1. Definição da camada responsável

A exception deve pertencer à camada responsável pela condição de erro que representa, e não necessariamente à camada que a captura ou propaga.

Por exemplo, uma violação de regra de negócio identificada por uma entidade pertence ao `Domain/Exception`, mesmo quando essa exception é tratada por um use case ou controller.

Não criar diretórios vazios antecipadamente nem duplicar uma exception apenas porque ela é utilizada em mais de uma camada.

## 3. Compartilhamento de exceptions

### 3.1. Entre camadas do mesmo módulo — permitido

Uma exception pode ser lançada, capturada, tratada ou propagada por outra camada do mesmo módulo, quando semanticamente apropriado.

A organização por camada define a responsabilidade e a localização da exception, não uma obrigação de uso exclusivo pela camada proprietária.

Exemplos de reutilização permitida:

- Um use case captura uma exception de domínio.
- Um controller captura uma exception da aplicação.
- Um adapter de infraestrutura lança uma exception definida pela aplicação, quando ela representa uma falha prevista pelo contrato da aplicação.

O compartilhamento não elimina as regras de direção das dependências estabelecidas pela arquitetura. Não introduzir dependência de `Domain` para `Infra` ou `Presentation`, por exemplo, apenas para reutilizar uma exception.

### 3.2. Entre módulos diferentes — evitar sempre que possível

Cada módulo deve ser responsável por suas próprias exceptions. Evitar importar exceptions de outros módulos para representar falhas internas do módulo atual.

O compartilhamento entre módulos não é absolutamente proibido, mas deve ocorrer somente quando a exception representa uma condição efetivamente compartilhada ou faz parte de um contrato de integração existente e adequado.

Não mover exceptions específicas de um módulo para `Core` apenas para facilitar sua reutilização. Não duplicar exceptions genuinamente compartilhadas sem necessidade.

## 4. Estrutura obrigatória de uma exception

Toda exception criada no projeto deve seguir um dos dois modelos definidos neste documento.

Regras obrigatórias:

1. Criar um arquivo PHP específico para cada exception, com uma única classe de exception.
2. Iniciar o arquivo com `<?php` e `declare(strict_types=1);`.
3. Declarar o namespace correspondente ao módulo e à camada responsável.
4. Estender `RuntimeException`, utilizando importação (`use RuntimeException;`) ou o nome totalmente qualificado (`\RuntimeException`, conforme os exemplos).
5. Importar `Throwable` com `use Throwable;`.
6. Declarar explicitamente o construtor público, com os parâmetros `string $message`, `int $code` e `?Throwable $previous`, nessa ordem.
7. Definir uma mensagem padrão específica e descritiva em português.
8. Definir um código de erro inteiro padrão por constante privada tipada ou pelo enum de códigos de exceptions adotado pelo módulo.
9. Definir `null` como valor padrão de `$previous`.
10. Executar apenas `parent::__construct($message, $code, $previous);` no corpo do construtor.

Não adicionar regras de negócio, consultas, logs, chamadas externas, atributos ou outros métodos à classe de exception. Não criar classes-base adicionais ou hierarquias alternativas sem autorização.

## 5. Modelos oficiais

Os modelos abaixo preservam os formatos fornecidos como referência, atualizando os namespaces para a nova organização por camada. A classificação concreta de cada exception deve considerar sua responsabilidade real no código.

### 5.1. Modelo A — código definido por constante privada

Arquivo ilustrativo: `app/BuildPanel/Application/Exception/SearchTechnicalNotebookException.php`.

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Exception;

use Throwable;

class SearchTechnicalNotebookException extends \RuntimeException
{
    private const int SearchTechnicalNotebookErrorCode = 1008;

    public function __construct(
        string $message = 'Erro ao buscar informações na aba do caderno técnico',
        int $code = self::SearchTechnicalNotebookErrorCode,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}
```

Quando o código for definido na própria classe, utilizar uma constante `private const int` com nomenclatura em PascalCase e sufixo `ErrorCode`, seguindo o modelo apresentado. Constantes de classe tipadas exigem PHP 8.3 ou superior.

### 5.2. Modelo B — código definido por enum

Arquivo ilustrativo: `app/Core/Application/Exception/GoogleSheetGidInvalidException.php`.

```php
<?php

declare(strict_types=1);

namespace App\Core\Application\Exception;

use App\Core\Enum\CodeExceptionEnum;
use RuntimeException;
use Throwable;

class GoogleSheetGidInvalidException extends RuntimeException
{
    public function __construct(
        string $message = 'O gid da aba da planilha Google deve ser maior que zero.',
        int $code = CodeExceptionEnum::GoogleSheetGidInvalid->value,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}
```

Arquivo ilustrativo: `app/Core/Application/Exception/GoogleSheetNameRequiredException.php`.

```php
<?php

declare(strict_types=1);

namespace App\Core\Application\Exception;

use App\Core\Enum\CodeExceptionEnum;
use RuntimeException;
use Throwable;

class GoogleSheetNameRequiredException extends RuntimeException
{
    public function __construct(
        string $message = 'O nome da aba da planilha Google deve ser informado.',
        int $code = CodeExceptionEnum::GoogleSheetNameRequired->value,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}
```

Quando existir um enum de códigos apropriado, sua utilização é permitida conforme os exemplos. A posição do enum foi preservada conforme o código de referência; este documento não redefine a arquitetura dos enums.

### 5.3. Escolha do modelo e códigos de erro

Ambos os modelos são válidos. Respeitar a convenção já adotada no módulo e verificar os códigos existentes antes de definir novos valores.

- Não inventar valores de códigos sem consultar as definições existentes.
- Não inserir números arbitrários diretamente no `throw` ou como valor padrão de `$code` no construtor.
- Não alterar códigos de exceptions existentes durante uma refatoração exclusivamente estrutural.
- Evitar colisões dentro do escopo em que os códigos são registrados e interpretados.
- Não criar um enum global adicional apenas para centralizar os códigos de todos os módulos.

Se não houver convenção definida ou código disponível, sinalizar a decisão pendente em vez de assumir uma política global de numeração.

## 6. Nomenclatura

O nome da classe deve estar em inglês, em PascalCase, terminar com `Exception` e representar a condição de erro de forma específica.

O nome do arquivo deve corresponder exatamente ao nome da classe, acrescido da extensão `.php`.

Exemplos válidos:

- `SearchTechnicalNotebookException.php`
- `GoogleSheetGidInvalidException.php`
- `GoogleSheetNameRequiredException.php`

Evitar nomes vagos como `GenericException`, `CustomException`, `ApplicationErrorException` ou `InvalidDataException` quando não identificarem a condição real de erro.

A mensagem padrão deve explicar a falha, sem expor credenciais, tokens, dados sensíveis ou detalhes internos desnecessários.

## 7. Lançamento de exceptions

É proibido lançar exceptions genéricas diretamente no código da aplicação. Toda condição de erro lançada explicitamente pelo código do projeto deve possuir uma classe de exception específica, criada em seu próprio arquivo.

### 7.1. Incorreto

```php
throw new \Exception('O nome da aba da planilha Google deve ser informado.');
throw new \RuntimeException('Erro ao buscar informações na aba do caderno técnico');
throw new \InvalidArgumentException('Gid inválido');
```

Também é proibido utilizar classes anônimas, criar uma exception genérica como solução temporária ou utilizar uma classe sem relação semântica com a falha apenas para evitar criar o arquivo correto.

### 7.2. Correto

```php
if ($name === '') {
    throw new GoogleSheetNameRequiredException();
}

if ($gid <= 0) {
    throw new GoogleSheetGidInvalidException();
}
```

As classes devem ser importadas a partir de seus namespaces reais no arquivo consumidor.

Sempre utilizar a mensagem e o código padrão quando forem suficientes. A substituição dos valores é permitida pelo construtor, mas deve ser justificada pelo contexto e não deve descaracterizar a exception.

## 8. Tratamento e preservação da exception original

Quando for necessário traduzir uma falha externa ou de baixo nível para uma exception específica do projeto, preservar a causa original por meio do parâmetro `$previous`.

Exemplo ilustrativo, dentro de uma operação que acessa uma integração externa:

```php
try {
    $result = $client->search($criteria);
} catch (\RuntimeException $exception) {
    throw new SearchTechnicalNotebookException(previous: $exception);
}
```

O tipo capturado deve corresponder à falha esperada da dependência real. O exemplo não estabelece `RuntimeException` como captura obrigatória.

- Não capturar uma exception apenas para relançá-la sem necessidade.
- Não descartar a causa original ao traduzir exceptions.
- Não capturar `Throwable` indiscriminadamente; utilizá-lo somente em limites de tratamento que justifiquem essa abrangência.
- Não ocultar erros retornando `null`, arrays vazios ou resultados de sucesso como substituição indevida do tratamento da falha.
- Não confundir código interno de exception com status HTTP; a tradução para respostas HTTP deve respeitar o tratamento definido pela aplicação.

Exceptions nativas do PHP, do Laravel e de bibliotecas externas podem ser capturadas e tratadas. A proibição de exceptions genéricas refere-se à criação e ao lançamento explícito de falhas próprias do projeto, não à alteração do comportamento de dependências externas.

## 9. Refatoração das exceptions existentes

Durante a migração do padrão antigo para a nova organização:

1. Identificar as exceptions existentes em diretórios genéricos como `app/BuildPanel/Exception`.
2. Analisar a responsabilidade semântica de cada exception e escolher a camada proprietária.
3. Mover o arquivo para o diretório `Exception` da camada correspondente.
4. Atualizar namespace, imports, referências, handlers, testes e demais consumidores afetados.
5. Preservar nomes, mensagens, códigos e encadeamento de exceptions, salvo alteração explicitamente solicitada.
6. Substituir lançamentos genéricos do código próprio por exceptions específicas, reutilizando uma existente quando semanticamente equivalente.
7. Verificar que as dependências arquiteturais continuam válidas e executar os testes e verificações disponíveis.
8. Remover diretórios antigos somente depois de eliminar suas referências e confirmar a migração.

Não realizar alterações em outros módulos fora do escopo solicitado, exceto quando indispensáveis para corrigir referências diretamente afetadas pela movimentação.

## 10. Checklist obrigatório para os agentes de IA

Antes de concluir uma implementação ou refatoração envolvendo exceptions, validar:

- [ ] Cada condição lançada pelo código próprio possui uma exception específica em arquivo próprio.
- [ ] A exception pertence ao módulo e à camada responsáveis pela falha.
- [ ] O namespace corresponde ao caminho do arquivo.
- [ ] O nome da classe e do arquivo termina com `Exception`.
- [ ] O arquivo utiliza `declare(strict_types=1);`.
- [ ] A classe estende `RuntimeException` e importa `Throwable`.
- [ ] O construtor segue exatamente um dos dois modelos oficiais.
- [ ] A mensagem padrão é específica e o código respeita a convenção existente.
- [ ] O construtor encaminha `$message`, `$code` e `$previous` ao construtor pai.
- [ ] Não existem lançamentos genéricos introduzidos pelo código próprio.
- [ ] A reutilização entre camadas é semanticamente correta e não viola a direção das dependências.
- [ ] O compartilhamento entre módulos foi evitado quando possível.
- [ ] A causa original foi preservada quando houve tradução de exceptions.
- [ ] Os consumidores e testes afetados foram atualizados e as verificações executadas quando disponíveis.

## 11. Regra final

Toda exception deve representar uma condição de erro específica, possuir uma classe e um arquivo próprios e estar localizada na camada responsável de seu módulo. A reutilização entre camadas é permitida; a reutilização entre módulos deve ser evitada sempre que possível. Nenhum agente de IA deve substituir esse padrão pelo lançamento direto de exceptions genéricas.
