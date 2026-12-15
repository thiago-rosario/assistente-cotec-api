# DTO — Data Transfer Object

## 1. Objetivo

Estabelecer o padrão obrigatório para criação, manutenção e refatoração de Data Transfer Objects (DTOs) na aplicação `assistente-cotec-api`.

O DTO possui uma única responsabilidade: transportar dados entre componentes e camadas da aplicação. Não executa operações, não possui regras de negócio e não é responsável por validar, transformar ou processar informações.

Este documento estabelece regras obrigatórias para os agentes de Inteligência Artificial responsáveis pela geração de código. Os exemplos apresentados representam o padrão estrutural que deve ser reproduzido.

## 2. Regra principal

> Todo DTO deve possuir exclusivamente um construtor público com corpo vazio. Nenhum outro método, propriedade declarada fora do construtor ou comportamento deve ser implementado na classe.

O construtor deve ser utilizado exclusivamente para declarar e inicializar as propriedades por meio de Constructor Property Promotion.

O corpo do construtor deve permanecer exatamente no formato `) {}`.

Essa regra se aplica a todos os DTOs, incluindo Input DTOs, Output DTOs e DTOs de transporte intermediário.

Não existem exceções a essa regra estrutural.

## 3. Localização

Cada módulo deve possuir seus próprios DTOs na camada de aplicação, dentro do diretório `Application/DTO`.

```text
app/
└── BuildPanel/
    └── Application/
        └── DTO/
            ├── SearchTechnicalNotebookInputDTO.php
            ├── SearchTechnicalNotebookOutputDTO.php
            └── WhatsappMessageInterpretationDTO.php
```

O namespace deve corresponder ao módulo e à localização do arquivo:
 
```php
namespace App\BuildPanel\Application\DTO;
```

Cada arquivo deve conter apenas uma classe DTO. O nome do arquivo deve corresponder exatamente ao nome da classe.

## 4. Tipos de DTO

### 4.1. Input DTO

Responsável exclusivamente por transportar os dados de entrada necessários à execução de uma operação.

Nomenclatura: `<NomeDaOperacao>InputDTO`.

Exemplo obrigatório de referência:

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\DTO;

readonly class SearchTechnicalNotebookInputDTO
{
    public function __construct(
        public ?string $process = null,
        public ?string $municipality = null,
        public ?string $force = null,
        public ?string $buildStatus = null,
        public ?string $term = null,
    ) {}
}
```

O Input DTO recebe os dados necessários à operação. A validação, a interpretação e a execução desses dados são responsabilidades externas ao DTO.

### 4.2. Output DTO

Responsável exclusivamente por transportar os dados resultantes da execução de uma operação.

Nomenclatura: `<NomeDaOperacao>OutputDTO`.

Exemplo obrigatório de referência:

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\DTO;

readonly class SearchTechnicalNotebookOutputDTO
{
    /**
     * @param  list<array<string, mixed>>  $data
     */
    public function __construct(
        public ?string $term,
        public int $total,
        public array $data,
    ) {}
}
```

O Output DTO deve receber os resultados previamente processados. Não deve calcular totais, formatar respostas HTTP, serializar informações ou executar qualquer outra operação.

### 4.3. DTO de transporte intermediário

Quando necessário, um DTO pode representar um conjunto específico de dados transportados entre componentes internos da aplicação, sem corresponder diretamente à entrada ou à saída de um caso de uso.

Nomenclatura: `<NomeDescritivo>DTO`.

Exemplo obrigatório de referência:

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\DTO;

readonly class WhatsappMessageInterpretationDTO
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        public string $intent,
        public array $filters = [],
    ) {}
}
```

A existência desse tipo de DTO não altera nenhuma regra estrutural. Não deve ser criado um DTO intermediário sem necessidade real de transporte de dados.

## 5. Regras estruturais obrigatórias

- Utilizar `declare(strict_types=1);` em todos os arquivos.
- Declarar a classe utilizando `readonly class`.
- Utilizar o sufixo `DTO`, preservando `InputDTO` e `OutputDTO` para os respectivos contratos de entrada e saída.
- Declarar exatamente um método: `public function __construct`.
- Manter o corpo do construtor vazio, utilizando `) {}`.
- Utilizar exclusivamente Constructor Property Promotion para declarar as propriedades.
- Todas as propriedades devem ser públicas e possuir tipagem explícita.
- Declarar um parâmetro por linha, com vírgula ao final, inclusive no último parâmetro.
- Utilizar nomes descritivos em inglês e no formato `camelCase` para as propriedades.
- Utilizar tipos anuláveis (`?string`, por exemplo) somente quando `null` for um valor válido para o contrato.
- Definir valores padrão somente quando fizerem parte do contrato. Não tornar um campo opcional sem necessidade.
- Posicionar parâmetros obrigatórios antes dos parâmetros opcionais.
- Utilizar PHPDoc no construtor quando for necessário especificar tipos que a declaração nativa não detalha, como `list<array<string, mixed>>` e `array<string, mixed>`.
- Importar apenas os tipos efetivamente utilizados, quando necessário.

O PHPDoc é permitido exclusivamente como documentação da tipagem, não como justificativa para adicionar comportamento ao DTO.

## 6. Proibições

É expressamente proibido adicionar a um DTO:

- Qualquer método além do construtor, inclusive getters, setters, factories, `fromArray()`, `toArray()`, `toJson()`, `jsonSerialize()`, `validate()` ou métodos privados e protegidos.
- Qualquer instrução dentro do corpo do construtor, inclusive validações, condições, atribuições manuais, conversões ou lançamento de exceptions.
- Propriedades declaradas fora do construtor, constantes ou propriedades estáticas.
- Regras de negócio, cálculos, normalização, sanitização ou formatação de dados.
- Herança, implementação de interfaces ou utilização de traits para introduzir comportamento.
- Injeção de serviços, repositórios, adapters ou outros componentes responsáveis pela execução de operações.
- Consultas a bancos de dados, requisições HTTP, acesso a arquivos ou integrações externas.
- Dependências de mecanismos de transporte do Laravel, como `Request`, `JsonResource` ou classes de resposta HTTP, para executar responsabilidades de apresentação.

O DTO não deve se transformar em Entity, Value Object, Mapper, Adapter, Service, Request ou Response.

## 7. Exemplo de implementação proibida

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\DTO;

readonly class SearchTechnicalNotebookInputDTO
{
    public function __construct(
        public ?string $term = null,
    ) {
        if ($this->term === '') {
            throw new \InvalidArgumentException('Termo inválido.');
        }
    }

    public function toArray(): array
    {
        return ['term' => $this->term];
    }
}
```

A implementação acima viola o padrão por possuir validação no construtor, lançamento de exception e um método adicional de conversão.

Essas responsabilidades devem permanecer nos componentes apropriados da arquitetura. Não devem ser transferidas para o DTO por conveniência.

## 8. Responsabilidade dos componentes

| Necessidade | Responsabilidade |
| --- | --- |
| Transportar dados | DTO |
| Validar dados de uma requisição HTTP | Request ou componente de validação apropriado |
| Garantir invariantes do domínio | Entity ou Value Object |
| Mapear ou converter estruturas de dados | Mapper ou Adapter, conforme a responsabilidade |
| Executar ou coordenar uma operação | Usecase ou componente apropriado da aplicação |
| Formatar uma resposta HTTP | Componente de apresentação responsável pela resposta |

Não criar componentes ou abstrações adicionais automaticamente. Utilizar os componentes já existentes e respeitar os documentos arquiteturais correspondentes.

## 9. Direcionamento obrigatório para a IA

Ao criar, alterar ou refatorar um DTO, o agente deve:

1. Identificar o módulo proprietário e a finalidade do transporte de dados.
2. Identificar se o contrato é de entrada, saída ou transporte intermediário.
3. Definir exclusivamente as propriedades necessárias, com tipos compatíveis com o contrato existente.
4. Reproduzir a estrutura dos exemplos oficiais, utilizando uma classe `readonly` com um único construtor público vazio.
5. Preservar o contrato existente durante refatorações, salvo quando uma alteração de contrato for expressamente solicitada.
6. Manter qualquer comportamento fora do DTO, no componente responsável.
7. Verificar a implementação utilizando o checklist abaixo antes de concluir a tarefa.

O agente não deve adicionar métodos auxiliares, abstrações ou funcionalidades que não tenham sido solicitadas. Uma necessidade de conversão, validação ou processamento não autoriza modificar o padrão de DTO.

## 10. Checklist obrigatório

- [ ] O DTO está localizado em `Application/DTO` do módulo correto?
- [ ] O nome da classe e do arquivo seguem o padrão correspondente?
- [ ] O arquivo possui `declare(strict_types=1);`?
- [ ] A classe foi declarada como `readonly class`?
- [ ] Existe exatamente um método na classe, sendo ele o construtor público?
- [ ] O corpo do construtor está completamente vazio?
- [ ] Todas as propriedades são públicas, tipadas e promovidas pelo construtor?
- [ ] Os tipos, a nulabilidade e os valores padrão respeitam o contrato?
- [ ] As estruturas de arrays estão documentadas quando necessário?
- [ ] Não existem métodos adicionais, constantes, propriedades externas ao construtor ou comportamentos?
- [ ] O DTO possui exclusivamente a responsabilidade de transportar dados?

Se qualquer item não for atendido, a implementação deve ser corrigida antes da conclusão da tarefa.

## 11. Princípio final

**DTO transporta dados. DTO não executa comportamento.**

**Uma classe, um construtor público com corpo vazio e nada mais.**
