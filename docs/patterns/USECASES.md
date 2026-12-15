# Usecases — Padrão de implementação

## 1. Objetivo

Estabelecer o padrão obrigatório para criação, manutenção e refatoração de Usecases no projeto Assistente COTEC API.

Este documento orienta os agentes de Inteligência Artificial a implementar casos de uso pequenos, legíveis, testáveis e com responsabilidades bem delimitadas, evitando dependências concretas, métodos auxiliares dentro das classes e mistura de regras de negócio com detalhes de infraestrutura.

O documento define o padrão de implementação de Usecases. A arquitetura global, os demais componentes e suas regras específicas serão definidos em documentos próprios.

## 2. Responsabilidade

Uma Usecase representa uma operação específica da aplicação, expressa em termos do negócio. Deve executar ou coordenar exclusivamente o fluxo necessário para cumprir essa operação.

A Usecase pode:

- Aplicar regras e decisões do fluxo da aplicação.
- Consultar ou persistir informações por meio de contratos de dependência.
- Coordenar entidades, Value Objects e serviços necessários à operação.
- Transformar os resultados no DTO de saída definido pelo contrato.
- Sinalizar falhas de negócio ou de aplicação conforme os contratos e exceções existentes.

As invariantes e comportamentos próprios do domínio devem permanecer nos objetos ou serviços de domínio responsáveis. A Usecase não deve duplicá-los nem concentrar toda a lógica do domínio em sua implementação.

## 3. Regras obrigatórias

### UC-01 — Uma responsabilidade por Usecase

- Cada Usecase deve representar uma única operação de negócio.
- O nome deve expressar a intenção da operação, e não o detalhe técnico utilizado para executá-la.
- Não combinar operações independentes de criação, atualização, exclusão e consulta em uma única Usecase.
- Não criar uma nova Usecase ou abstração se a alteração pertence claramente a uma operação existente.

### UC-02 — Interface obrigatória

- Toda Usecase deve possuir sua própria interface.
- A classe concreta deve implementar explicitamente essa interface.
- O contrato deve declarar o método `__invoke()` e seus tipos de entrada e saída.
- Não adicionar operações auxiliares à interface.
- Os consumidores devem depender da interface da Usecase, e não de sua implementação concreta, respeitando a configuração de injeção de dependências existente.

### UC-03 — Método `__invoke()` obrigatório

- A execução da Usecase deve ocorrer exclusivamente por meio do método público `__invoke()`.
- Não utilizar métodos de entrada alternativos como `execute()`, `handle()`, `run()` ou `process()`.
- Além do construtor, quando necessário, `__invoke()` deve ser o único método público da classe.
- O fluxo principal da operação deve estar explícito e ser compreensível dentro do `__invoke()`.
- Não utilizar o construtor para executar regras de negócio, consultas ou outras operações com efeitos colaterais.

### UC-04 — Proibição de métodos auxiliares na classe

- Não declarar métodos privados ou protegidos diretamente na classe da Usecase.
- Não criar métodos públicos auxiliares para contornar essa proibição.
- Quando uma operação auxiliar realmente precisar ser extraída, utilizar uma Trait apropriada para comportamento auxiliar compatível com sua responsabilidade.
- Não criar uma Trait para cada expressão simples ou apenas para reduzir a quantidade de linhas do `__invoke()`.
- O fluxo principal da operação deve continuar visível na Usecase.

> A proibição se aplica à declaração de métodos auxiliares na classe da Usecase. Uma Trait pode fornecer métodos privados ou protegidos, incorporados à classe pelo PHP. Isso não autoriza esconder o fluxo principal dentro da Trait.

### UC-05 — Utilização de Traits

- Reutilizar uma Trait existente quando seu propósito atender exatamente à necessidade.
- Criar uma nova Trait somente quando houver uma responsabilidade auxiliar bem definida e sua extração for justificável.
- Utilizar nomes que descrevam o comportamento fornecido, como `NullableResultTrait`.
- As Traits auxiliares devem, preferencialmente, receber os dados necessários por parâmetros e devolver resultados explícitos, sem depender implicitamente de propriedades da Usecase.
- Não utilizar Traits como depósito de regras desconexas, mecanismo de acesso à infraestrutura ou substituto de serviços de domínio e de aplicação com responsabilidades próprias.
- Regras de negócio que pertencem a uma entidade, Value Object ou serviço de domínio devem ser implementadas no componente responsável, não deslocadas artificialmente para uma Trait.

### UC-06 — Injeção e inversão de dependências

- Receber as dependências necessárias pelo construtor.
- Depender de contratos, como interfaces de repositórios e serviços, em vez de implementações concretas de infraestrutura.
- Utilizar propriedades promovidas `private readonly` para dependências que não precisam ser reatribuídas, seguindo o padrão apresentado.
- Não instanciar implementações concretas de repositórios, clientes HTTP ou integrações externas dentro da Usecase.
- Não utilizar o Service Container como Service Locator para obter dependências durante a execução (`app()`, `resolve()` ou equivalentes).
- Não adicionar dependências que não são utilizadas pela operação.
- A associação entre interface e implementação deve ser realizada externamente à Usecase, conforme o padrão de composição do projeto.

### UC-07 — Regras de negócio e independência de infraestrutura

A implementação deve tratar exclusivamente do fluxo de aplicação relacionado à operação de negócio, sem assumir responsabilidades de transporte, apresentação ou infraestrutura.

Não implementar diretamente dentro da Usecase:

- Leitura de `Request` HTTP ou construção de `Response`, `JsonResponse` ou códigos de status HTTP.
- Consultas Eloquent, Query Builder ou SQL e detalhes de persistência.
- Requisições HTTP externas e acesso direto a APIs, planilhas ou sistemas de arquivos.
- Lógica de apresentação ou formatação específica de um canal de comunicação.
- Tratamento genérico de exceções que oculte falhas ou produza respostas HTTP.

Quando necessário, a Usecase deve acionar essas operações por meio dos contratos responsáveis. Efeitos colaterais mediados por dependências são permitidos quando fazem parte da operação; a Usecase não precisa ser uma função pura no sentido funcional.

Helpers utilitários de manipulação e verificação de dados, como `filled()` no exemplo oficial, não são proibidos por este documento. Não utilizar helpers para acessar serviços ou recursos de infraestrutura de forma implícita.

### UC-08 — Contrato de entrada e saída

Para operações com entrada e resultado estruturados, utilizar DTOs específicos e tipados:

- `[Operation]InputDTO` para os dados de entrada.
- `[Operation]OutputDTO` para o resultado.
- Manter os mesmos tipos na interface e na implementação.
- Não receber objetos de transporte HTTP como entrada da Usecase.
- Não devolver objetos de transporte HTTP como resultado da Usecase.
- Não alterar o formato de um DTO existente sem avaliar seus consumidores.

Os casos sem entrada ou sem resultado estruturado não são padronizados por este documento. Não criar DTOs vazios ou alterar contratos existentes automaticamente para esses casos.

### UC-09 — Tipagem e legibilidade

- Iniciar os arquivos PHP com `declare(strict_types=1);`.
- Declarar os tipos de parâmetros, retornos e dependências.
- Utilizar nomes expressivos em inglês, seguindo a nomenclatura existente no projeto.
- Priorizar fluxos simples, decisões explícitas e retornos compreensíveis.
- Utilizar `match`, `if` ou outras estruturas de controle conforme a necessidade real da operação. Nenhuma estrutura é obrigatória para todos os casos.
- Evitar abstrações especulativas, código duplicado e complexidade desnecessária.

## 4. Nomenclatura e localização

Utilizar a estrutura de módulos já existente no projeto. Para o módulo `BuildPanel`, o padrão apresentado é:

```text
app/BuildPanel/Application/
├── DTO/
│   ├── SearchTechnicalNotebookInputDTO.php
│   └── SearchTechnicalNotebookOutputDTO.php
├── Interfaces/
│   └── Usecase/
│       └── SearchTechnicalNotebookUsecaseInterface.php
└── Usecase/
    └── SearchTechnicalNotebookUsecase.php
```

| Componente | Convenção |
| --- | --- |
| Usecase | `[Verb][Subject]Usecase.php` |
| Interface | `[Verb][Subject]UsecaseInterface.php` |
| DTO de entrada | `[Verb][Subject]InputDTO.php` |
| DTO de saída | `[Verb][Subject]OutputDTO.php` |
| Método de execução | `__invoke()` |

Preservar a grafia `Usecase` e `UsecaseInterface` adotada no projeto. O nome da interface deve corresponder ao nome da implementação acrescido do sufixo `Interface`.

Exemplos: `SearchTechnicalNotebookUsecase`, `CreateTechnicalInspectionReportUsecase`, `ListTechnicalInspectionReportsUsecase`.

## 5. Exemplo oficial de referência

O exemplo a seguir foi fornecido como referência de implementação. Sua lógica de busca é específica do Painel de Obras e não deve ser reproduzida indiscriminadamente em outras Usecases.

### 5.1. Interface

Arquivo: `SearchTechnicalNotebookUsecaseInterface.php`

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

### 5.2. Implementação

Arquivo: `SearchTechnicalNotebookUsecase.php`

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Application\Usecase;

use App\BuildPanel\Application\DTO\SearchTechnicalNotebookInputDTO;
use App\BuildPanel\Application\DTO\SearchTechnicalNotebookOutputDTO;
use App\BuildPanel\Application\Interfaces\Usecase\SearchTechnicalNotebookUsecaseInterface;
use App\BuildPanel\Domain\Entity\TechnicalNotebookEntity;
use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use App\Core\Application\Trait\NullableResultTrait;

class SearchTechnicalNotebookUsecase implements SearchTechnicalNotebookUsecaseInterface
{
    use NullableResultTrait;

    public function __construct(
        private readonly TechnicalNotebookRepositoryInterface $repository,
    ) {}

    public function __invoke(SearchTechnicalNotebookInputDTO $input): SearchTechnicalNotebookOutputDTO
    {
        $results = match (true) {
            filled($input->process) => $this->nullableResult($this->repository->findByProcess($input->process)),
            filled($input->municipality) => $this->repository->findByMunicipality($input->municipality),
            filled($input->force) => $this->repository->findByForce($input->force),
            filled($input->buildStatus) => $this->repository->findByBuildStatus($input->buildStatus),
            filled($input->term) => $this->repository->search($input->term),
            default => $this->repository->all(),
        };

        $data = array_map(
            fn (TechnicalNotebookEntity $technicalNotebook): array => get_object_vars($technicalNotebook),
            $results,
        );

        return new SearchTechnicalNotebookOutputDTO(
            term: $input->term,
            total: count($data),
            data: $data,
        );
    }
}
```

Características que devem ser reproduzidas: interface própria, `__invoke()`, dependência por contrato, ausência de métodos auxiliares declarados na classe, uso justificado de Trait e resultado tipado.

Características específicas do exemplo que não são regras gerais: ordem de prioridade dos filtros, `match (true)`, `NullableResultTrait`, formato do resultado e `get_object_vars()`. Em especial, o primeiro filtro preenchido prevalece nessa implementação; não presumir essa semântica em novas operações. Para novos DTOs, preferir o mapeamento explícito dos campos quando a saída precisar ser controlada, evitando exposição involuntária de propriedades. Não modificar o exemplo automaticamente.

## 6. Antipadrões

| Não fazer | Aplicar |
| --- | --- |
| Criar Usecase sem interface | Implementar contrato próprio |
| Expor `execute()`, `handle()` ou múltiplas operações públicas | Utilizar exclusivamente `__invoke()` para execução |
| Declarar `private function` ou `protected function` na Usecase | Usar Trait auxiliar quando justificada ou delegar ao componente responsável |
| Transferir todo o fluxo para uma Trait | Manter a orquestração visível no `__invoke()` |
| Instanciar repositório concreto ou resolver pelo container | Injetar contrato pelo construtor |
| Consultar banco de dados ou APIs diretamente | Delegar por meio dos contratos responsáveis |
| Retornar resposta HTTP | Retornar o resultado definido pelo contrato da Usecase |
| Criar uma Usecase genérica com responsabilidades independentes | Separar por operação de negócio |
| Duplicar invariantes de domínio | Delegar ao objeto ou serviço de domínio responsável |

## 7. Procedimento obrigatório para agentes de IA

Antes de criar ou alterar uma Usecase:

1. Identificar a operação de negócio e sua responsabilidade.
2. Verificar se já existe uma Usecase, interface, DTO, dependência ou Trait que atenda à necessidade.
3. Preservar a estrutura, os nomes e os contratos existentes quando não houver solicitação de mudança.
4. Definir ou atualizar a interface com `__invoke()`.
5. Definir os DTOs necessários e injetar as dependências por contrato.
6. Implementar o fluxo principal no `__invoke()`, sem métodos auxiliares declarados na classe.
7. Reutilizar ou criar Traits somente quando houver justificativa; delegar responsabilidades de domínio ao componente correto.
8. Verificar a resolução da interface e a compatibilidade dos consumidores se o contrato ou suas dependências tiverem sido alterados.
9. Criar ou atualizar os testes pertinentes, cobrindo os caminhos relevantes e utilizando substitutos de dependências quando apropriado.
10. Revisar o checklist antes de concluir. Se não for possível executar os testes, informar essa limitação; não declarar validação inexistente.

## 8. Checklist de conformidade

- [ ] A Usecase representa uma única operação de negócio?
- [ ] Possui e implementa uma interface específica?
- [ ] O único método público de execução é `__invoke()`?
- [ ] Não possui métodos auxiliares declarados diretamente na classe?
- [ ] As Traits utilizadas possuem responsabilidade auxiliar clara e justificada?
- [ ] O fluxo principal permanece explícito no `__invoke()`?
- [ ] As dependências são recebidas pelo construtor e dependem de contratos?
- [ ] A entrada e a saída respeitam os tipos definidos na interface?
- [ ] A classe está livre de detalhes HTTP, persistência e integrações diretas?
- [ ] As regras de domínio permanecem nos componentes responsáveis?
- [ ] A implementação utiliza tipagem estrita e nomes expressivos?
- [ ] Os consumidores e a configuração de injeção de dependências foram considerados?
- [ ] Os testes pertinentes foram criados ou atualizados e seu resultado foi informado?

## 9. Fundamentação

Este padrão adota os fundamentos de SRP, DIP, Clean Code, Clean Architecture, DDD, DRY, KISS e YAGNI definidos para a documentação de engenharia do projeto.

A obrigatoriedade de interfaces individuais, `__invoke()` e a ausência de métodos auxiliares declarados na classe são convenções específicas do Assistente COTEC API. Não devem ser apresentadas como exigências universais desses princípios.

## 10. Diretriz final

Os agentes de IA devem tratar as regras obrigatórias deste documento como critérios de implementação e revisão de Usecases. O exemplo orienta a estrutura, mas não autoriza copiar regras de negócio específicas para outros contextos.

Não inventar uma nova convenção, impor refatorações abrangentes ou alterar contratos existentes sem que a tarefa justifique a mudança. Se uma implementação exigir uma exceção ao padrão ou houver conflito com outro documento de engenharia, explicitar o motivo e solicitar direcionamento antes de introduzir a exceção.
