# TRAITS

## Padrão de criação, implementação e reutilização de Traits

**Projeto:** Assistente COTEC API
**Localização:** `docs/patterns/TRAITS.md`
**Aplicação:** agentes de IA e desenvolvedores responsáveis pela geração, manutenção e refatoração de código PHP/Laravel.

### 1. Objetivo e definição

Este documento estabelece as regras obrigatórias para identificar, criar, reutilizar, implementar e refatorar Traits. Seu objetivo é evitar duplicação de comportamento, preservar o encapsulamento e manter as responsabilidades das classes e das camadas bem delimitadas.

Uma Trait é um mecanismo de composição horizontal de comportamento oferecido pelo PHP. Permite compartilhar implementações entre classes sem exigir uma hierarquia de herança comum. Não é uma classe instanciável, um contrato de aplicação nem uma dependência registrada no Service Container.

Neste projeto, as Traits são blocos coesos de métodos auxiliares reutilizáveis, **exclusivamente privados**. A visibilidade privada é uma decisão arquitetural do projeto, não uma restrição da linguagem PHP.

A classe consumidora continua sendo responsável por seu comportamento principal e por seu contrato público. Uma Trait não constitui uma nova camada da arquitetura DDD.

### 2. Regras obrigatórias

| ID | Regra | Direcionamento para a IA |
| --- | --- | --- |
| TR-01 | Responsabilidade única (SRP) | Agrupe somente métodos relacionados a uma finalidade técnica específica e a um mesmo motivo de mudança. |
| TR-02 | Reutilização justificada (DRY/YAGNI) | Pesquise implementações existentes antes de criar uma Trait. Não extraia código por mera semelhança sintática ou reutilização hipotética. |
| TR-03 | Encapsulamento | Declare todos os métodos como `private`. Não exponha novos métodos públicos ou protegidos pela composição ou por aliases. |
| TR-04 | Limites arquiteturais | Posicione a Trait no módulo e na camada proprietários do comportamento. Preserve a direção das dependências. |
| TR-05 | Dependências explícitas | Prefira receber os dados necessários por parâmetros. Não dependa implicitamente de propriedades, serviços ou métodos da classe consumidora. |
| TR-06 | Ausência de estado próprio | Não declare propriedades mutáveis, propriedades estáticas, construtores ou métodos de ciclo de vida. Constantes privadas e específicas são permitidas. |
| TR-07 | Tipagem e legibilidade | Utilize `declare(strict_types=1);`, tipos de entrada e saída, nomes expressivos em inglês e PHPDoc quando a assinatura nativa não representar o contrato completo. |
| TR-08 | Não substituir componentes arquiteturais | Não utilize Traits para ocultar casos de uso, regras centrais de domínio, persistência, integrações externas ou dependências que exigem composição por interfaces. |
| TR-09 | Composição segura | Verifique todos os métodos e constantes das classes consumidoras, seus ancestrais e demais Traits. Não introduza colisões, sobrescritas silenciosas ou dependências circulares. |
| TR-10 | Contratos e tratamento de erros | Preserve a semântica de entradas, saídas, nulabilidade e exceções. Não oculte erros de programação ou infraestrutura por conveniência. |
| TR-11 | Testabilidade | Teste o comportamento pelo contrato público da classe consumidora ou por uma classe de suporte exclusiva dos testes. Cubra casos-limite e regressões. |
| TR-12 | Compatibilidade e manutenção | Confirme a versão de PHP, convenções do módulo e compatibilidade com os consumidores existentes antes de alterar uma Trait. |

As regras são cumulativas. A IA não deve violar SRP, DIP ou os limites entre camadas para satisfazer DRY ou reduzir o tamanho de uma classe.

### 3. Análise obrigatória antes da implementação

Antes de produzir código, a IA DEVE:

1. Identificar o módulo, a camada, a classe consumidora e o comportamento solicitado.
2. Consultar `ARCHITECTURE.md`, `USECASES.md` (quando aplicável), `CODING_STANDARDS.md` e `NAMING_CONVENTIONS.md`, caso existam no repositório.
3. Pesquisar Traits e componentes equivalentes pelo nome, namespace, finalidade e métodos; verificar também os consumidores com `use NomeDaTrait;`.
4. Verificar se existe reutilização efetiva ou uma necessidade concreta e já identificada de composição auxiliar.
5. Comparar a responsabilidade pretendida com a responsabilidade das implementações encontradas. Não reutilizar código apenas porque os métodos têm assinaturas parecidas.
6. Identificar os dados de entrada, saída, casos-limite, dependências, efeitos colaterais e possíveis falhas.
7. Escolher entre reutilizar uma Trait existente, ampliá-la sem violar SRP, criar uma nova Trait ou utilizar outro componente apropriado.
8. Verificar colisões de nomes, dependências implícitas, limites entre módulos e camadas e compatibilidade com o PHP configurado no `composer.json` e no ambiente de execução.
9. Planejar os testes pertinentes e limitar as mudanças ao escopo solicitado.

A IA deve justificar brevemente a decisão na sua resposta de implementação, indicando a Trait selecionada ou criada, sua responsabilidade e as dependências relevantes. Se não puder inspecionar arquivos ou executar testes, deve declarar a limitação; nunca afirmar que verificações foram realizadas sem evidência.

#### 3.1. Critérios de decisão

| Situação | Decisão esperada |
| --- | --- |
| Já existe uma Trait com o mesmo contrato e finalidade | Reutilizar a Trait existente. |
| Existe uma Trait coesa que precisa de um método relacionado | Ampliar a Trait após verificar SRP e impacto nos consumidores. |
| Comportamento auxiliar compartilhado e coeso, sem dependência própria de serviço | Criar uma Trait específica, se a composição for a solução mais simples. |
| Operação trivial ou exclusiva de uma classe, sem benefício real de composição | Não criar uma Trait. Aplicar a regra da classe consumidora e escolher a solução mais simples permitida. |
| Regra central de negócio ou invariante de domínio | Avaliar Entity, Value Object, Domain Service ou Policy, conforme a responsabilidade. |
| Comportamento que depende de I/O, estado, configuração externa complexa ou substituição por implementação | Preferir um componente explícito com dependências injetadas por contratos quando aplicável. |
| Orquestração de uma ação da aplicação | Implementar na Usecase apropriada. |

Não estabelecer um número mínimo artificial de métodos ou consumidores como critério isolado. A responsabilidade e a necessidade concreta de composição são mais importantes que a contagem.

### 4. Organização arquitetural e nomenclatura

A IA deve seguir a organização real do módulo, sem criar uma estrutura paralela apenas para acomodar uma Trait.

Exemplo de estrutura a partir do módulo `BuildPanel` fornecido:

```text
app/
└── BuildPanel/
    └── Infra/
        └── Trait/
            ├── CastsSpreadsheetValues.php
            ├── HandlesGoogleSheetRows.php
            └── SearchableEntityMatcherTrait.php
```

- Namespace observado: `App\BuildPanel\Infra\Trait`.
- Diretório observado: `Trait` (singular).
- Um arquivo por Trait; o nome do arquivo deve corresponder exatamente ao nome declarado.
- Utilizar `PascalCase` para o nome da Trait e `camelCase` para seus métodos.
- Utilizar nomes em inglês que descrevam a finalidade ou o comportamento: `CastsSpreadsheetValues`, `HandlesGoogleSheetRows`, `SearchableEntityMatcherTrait`.
- O sufixo `Trait` não é obrigatório, pois os exemplos existentes adotam ambas as formas. Preservar a convenção local e não renomear Traits existentes somente para uniformizar o sufixo.
- Evitar nomes genéricos como `UtilsTrait`, `CommonTrait`, `HelpersTrait` ou `GenericTrait`.

#### 4.1. Limites entre camadas

| Camada proprietária | Comportamentos compatíveis, quando necessários |
| --- | --- |
| Domain | Comportamento auxiliar estritamente de domínio que preserve invariantes e não dependa de Laravel ou infraestrutura. Avaliar primeiro Entity, Value Object e Domain Service. |
| Application | Transformação ou preparação auxiliar de dados de aplicação, independente de implementações de infraestrutura. |
| Infra | Conversões de dados externos, mapeamentos, normalizações técnicas e tratamento estrutural de respostas de provedores. |

A localização exata de Traits fora de `Infra` deve seguir a estrutura real do projeto. A tabela não determina a criação obrigatória de diretórios nas demais camadas.

Não importar `App\...\Infra\Trait` em uma Usecase ou em uma entidade de domínio. Uma Trait que utiliza `Illuminate\Support\Str` ou `config()` possui dependência do framework e não deve ser promovida a uma camada interna sem revisão dessa dependência.

Não criar Traits compartilhadas globalmente em `Core` ou `Shared` apenas porque dois módulos possuem código semelhante. Uma extração entre módulos exige semântica realmente comum e respeito aos limites dos respectivos domínios.

### 5. Estrutura padrão de implementação

#### 5.1. Modelo de Trait

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Trait;

use Illuminate\Support\Str;

trait NormalizesSpreadsheetText
{
    private function normalizeSpreadsheetText(string $value): string
    {
        return Str::of($value)
            ->trim()
            ->lower()
            ->ascii()
            ->replaceMatches('/\s+/', ' ')
            ->toString();
    }
}
```

O exemplo é ilustrativo. O comportamento de normalização já aparece em `HandlesGoogleSheetRows`; não criar `NormalizesSpreadsheetText` no projeto sem a análise de reutilização prevista na seção 3.

#### 5.2. Modelo de composição

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra;

use App\BuildPanel\Infra\Trait\NormalizesSpreadsheetText;

final class SpreadsheetRowMapper
{
    use NormalizesSpreadsheetText;

    public function mapName(string $name): string
    {
        return $this->normalizeSpreadsheetText($name);
    }
}
```

A classe consumidora define o contrato público. O método da Trait permanece privado e acessível dentro da classe que a compõe. O exemplo não prescreve a criação de `SpreadsheetRowMapper` no repositório.

#### 5.3. Métodos, constantes e dependências

- Declarar todos os métodos concretos como `private`, inclusive métodos auxiliares internos da própria Trait.
- Preferir funções determinísticas, com parâmetros explícitos e sem alteração de estado.
- Utilizar chamadas entre métodos privados da mesma Trait quando mantiverem uma responsabilidade coesa.
- Utilizar constantes privadas quando representarem valores fixos inerentes à responsabilidade da Trait. Não duplicar configurações ou constantes de domínio existentes.
- Respeitar a versão de PHP do projeto. Constantes em Traits exigem PHP 8.2 ou superior; constantes tipadas, como `private const string TechnicalNotebookSheetKey`, exigem PHP 8.3 ou superior.
- Não declarar métodos abstratos como solução padrão para exigir comportamentos da classe consumidora. Preferir parâmetros, uma interface explícita ou um componente dedicado quando houver um contrato a impor.
- Não resolver serviços com `app()`, `resolve()` ou Service Locator dentro de Traits. Não injetar dependências por um construtor da Trait.
- Leituras de configuração já existentes na infraestrutura podem ser preservadas quando necessárias; em novas implementações, preferir valores recebidos explicitamente da classe responsável.
- Não compor outras Traits sem justificativa; evitar cadeias de composição e dependências entre Traits que não sejam evidentes.
- Não utilizar `insteadof` ou `as` para mascarar colisões de responsabilidade ou alterar a visibilidade privada. Revisar a composição antes de introduzir esses mecanismos.

### 6. Responsabilidades permitidas e proibidas

#### 6.1. Permitidas

Quando coesas, reutilizáveis e compatíveis com a camada:

- Normalização e transformação de textos.
- Conversão de valores externos para tipos esperados.
- Tratamento estrutural de arrays, cabeçalhos e linhas de planilhas.
- Comparação e correspondência de dados de pesquisa.
- Validações auxiliares de formato técnico, sem substituir validação de entrada ou invariantes do domínio.
- Extração de informações de valores recebidos por parâmetros.
- Pequenos cálculos auxiliares que não representem, por si só, políticas centrais de negócio.

#### 6.2. Proibidas

- Orquestrar fluxos completos de aplicação ou implementar `__invoke()` de uma Usecase.
- Receber requisições HTTP, autorizar usuários ou construir respostas de Controller.
- Executar consultas ao banco, enviar mensagens, fazer chamadas HTTP ou escrever em planilhas.
- Encapsular transações, persistência ou integração com provedores no lugar de Repositories, Adapters ou Services.
- Esconder regras centrais de negócio, cálculos de domínio e invariantes que pertencem a componentes próprios.
- Manter estado mutável, depender de propriedades implícitas do consumidor ou modificar o contrato público da classe.
- Concentrar funções não relacionadas em um agrupamento genérico.
- Duplicar implementações existentes ou criar abstrações exclusivamente para reduzir linhas de código.
- Capturar falhas indiscriminadamente e devolver `null`, `false` ou coleções vazias sem que isso faça parte do contrato esperado.

### 7. Relação com Usecases

Este documento complementa `USECASES.md`. A Usecase representa uma ação específica, possui interface individual e mantém `__invoke()` como único método de execução declarado, além do construtor necessário à injeção de dependências.

- Reutilizar uma Trait compatível com a camada Application quando houver comportamento auxiliar cuja composição seja justificada.
- Os métodos privados incorporados pela Trait não devem ampliar o contrato público da Usecase.
- Manter a orquestração da ação dentro de `__invoke()`; não transferir o fluxo inteiro para uma Trait.
- Preservar a injeção de dependências por interfaces na Usecase; não transferir essa resolução para a Trait.
- Não utilizar Traits de Infra em Usecases para manipular diretamente planilhas, configurações ou SDKs.
- Não criar uma Trait exclusiva para cada Usecase com o simples objetivo de retirar métodos auxiliares. Se a operação não justificar uma Trait, avaliar uma implementação simples em `__invoke()` ou um componente explícito e coeso, respeitando `USECASES.md`.

### 8. Referências reais do projeto e cuidados de implementação

Os exemplos fornecidos são referências de nomenclatura, composição e visibilidade, não uma aprovação automática de todas as decisões internas. A IA deve preservar o comportamento atual em tarefas de documentação e somente refatorá-lo quando a alteração fizer parte do escopo.

#### 8.1. `CastsSpreadsheetValues`

**Responsabilidade observada:** localizar valores em linhas de planilha e convertê-los para tipos utilizados pela aplicação.

| Métodos existentes | Finalidade |
| --- | --- |
| `rowValue`, `normalizeRowKey` | Localizar valores por chaves originais ou normalizadas. |
| `toString`, `toInt`, `toFloat` | Converter valores externos. |
| `toDateTimeImmutable`, `dateWasParsedWithoutErrors` | Interpretar datas e verificar avisos e erros do parser. |

Direcionamentos específicos:

- Preservar a diferença entre ausência de chave e chave presente com valor `null`, conforme o contrato de `rowValue`.
- Verificar colisões de cabeçalhos após normalização; não escolher um valor silenciosamente sem regra definida.
- Antes de converter `mixed`, verificar quais tipos são aceitos. Arrays e objetos não conversíveis em string não devem gerar warnings ou erros inesperados.
- Distinguir zero de ausência. Validar conversões inteiras para não truncar decimais indevidamente.
- Definir o formato numérico do provedor antes de remover separadores: o `toFloat` atual presume formato brasileiro e pode converter `1234.56` em `123456`.
- Não utilizar `float` como representação de precisão financeira exata sem avaliar o contrato monetário do domínio.
- Definir formatos e timezone de datas aceitos. O fallback de `DateTimeImmutable` pode interpretar datas relativas, normalizar datas inválidas ou aceitar entradas ambíguas. A coexistência de dia/mês e mês/dia exige uma política de precedência explícita.
- Capturar somente falhas esperadas da conversão; não utilizar `catch (Throwable)` como padrão genérico para ocultar erros de programação.

#### 8.2. `HandlesGoogleSheetRows`

**Responsabilidades observadas:** estruturação de linhas, normalização e comparação de dados de pesquisa e leitura de configuração da planilha.

| Métodos existentes | Finalidade |
| --- | --- |
| `combineHeader`, `hasUsefulData` | Preparar e identificar linhas com conteúdo. |
| `normalize`, `normalizeMunicipality` | Normalizar textos e nomes de municípios. |
| `municipalitiesMatch`, `allowedMunicipalityDistance` | Comparar municípios por igualdade e aproximação textual. |
| `processesMatch`, `extractSeiProcesses` | Localizar e comparar processos SEI. |
| `spreadsheetId`, `sheetName` | Ler configurações da planilha. |

Direcionamentos específicos:

- Verificar cabeçalhos vazios ou duplicados, linhas menores ou maiores que o cabeçalho e entradas de tipos inesperados.
- Preservar `0` quando representar dado válido; definir o tratamento de booleanos e strings vazias.
- Não replicar regras de correspondência aproximada em outros módulos sem verificar a semântica de pesquisa.
- Testar municípios vazios, acentos, partículas, limites de distância e falsos positivos.
- Validar termos vazios de processo antes de comparações por substring; uma busca vazia pode corresponder a qualquer string.
- A leitura por `config()` pertence à infraestrutura. Não transportar essas dependências para Application ou Domain.
- A Trait reúne responsabilidades potencialmente distintas: estruturação de linhas, matching e configuração. Antes de adicionar novos métodos, revisar SRP. Se uma refatoração específica for autorizada e houver motivos distintos de mudança, avaliar separação ou transferência para componentes apropriados, sem criar abstrações desnecessárias.

#### 8.3. `SearchableEntityMatcherTrait`

**Responsabilidade observada:** verificar a correspondência entre os valores pesquisáveis de uma entidade e um termo normalizado.

```php
trait SearchableEntityMatcherTrait
{
    /**
     * @param object{toSearchableArray: callable(): array<int, string|null>} $entity
     */
    private function matchesSearchTerm(object $entity, string $normalizedTerm): bool
    {
        foreach ($entity->toSearchableArray() as $value) {
            if ($value !== null && str_contains($this->normalize($value), $normalizedTerm)) {
                return true;
            }
        }

        return false;
    }
}
```

Direcionamentos específicos:

- O exemplo preserva os métodos privados, mas possui dependência implícita de `normalize()`, que não é declarado na própria Trait. A IA deve verificar como a classe consumidora fornece esse comportamento e não reproduzir dependências ocultas em código novo.
- O tipo `object` não garante a existência de `toSearchableArray()`; o PHPDoc apresentado não cria um contrato executável e não deve ser tratado como garantia de método. Avaliar uma interface específica, se houver necessidade real de contrato, ou receber diretamente os valores pesquisáveis.
- Validar a semântica de termos vazios e a normalização consistente de ambos os lados.
- A comparação por substring é apropriada apenas quando definida pelo contrato de pesquisa; não confundi-la com correspondência de identificadores exatos.

Exemplo ilustrativo de alternativa para reduzir dependências implícitas, quando compatível com o contrato real da pesquisa:

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Trait;

trait SearchableEntityMatcherTrait
{
    /**
     * @param list<string|null> $normalizedValues
     */
    private function matchesSearchTerm(
        array $normalizedValues,
        string $normalizedTerm
    ): bool {
        if ($normalizedTerm === '') {
            return false;
        }

        foreach ($normalizedValues as $value) {
            if ($value !== null && str_contains($value, $normalizedTerm)) {
                return true;
            }
        }

        return false;
    }
}
```

Neste exemplo, a normalização é uma pré-condição explícita e o termo vazio não encontra resultados. A assinatura e a semântica diferem do código existente; não substituí-lo automaticamente. Confirmar se a busca vazia deve retornar nenhum resultado, todos ou um erro, conforme o caso de uso. Uma mudança real exige revisão dos consumidores e testes de regressão.

### 9. Checklist obrigatório para a IA

Antes de concluir a implementação, verificar:

- [ ] A responsabilidade da Trait está clara e é única (TR-01).
- [ ] Pesquisei Traits e componentes existentes, evitando duplicação ou abstração prematura (TR-02).
- [ ] Todos os métodos são privados e nenhum alias altera essa visibilidade (TR-03).
- [ ] O módulo, namespace e camada respeitam os limites arquiteturais (TR-04).
- [ ] As dependências estão explícitas e nenhuma chamada depende de comportamento implícito não verificado (TR-05).
- [ ] Não há propriedades mutáveis, construtor ou estado oculto (TR-06).
- [ ] O arquivo utiliza `strict_types`, tipos adequados, nomes expressivos e PHPDoc útil (TR-07).
- [ ] A Trait não substitui uma Usecase, Repository, Adapter ou componente de domínio (TR-08).
- [ ] Verifiquei colisões de métodos e constantes, incluindo demais Traits e classes consumidoras (TR-09).
- [ ] Entradas, saídas, exceções, valores nulos, vazios e zero respeitam o contrato esperado (TR-10).
- [ ] Os testes cobrem o comportamento público relevante e os casos-limite; resultados reais foram registrados (TR-11).
- [ ] Verifiquei compatibilidade com a versão do PHP e impacto sobre consumidores existentes (TR-12).
- [ ] Mantive a alteração dentro do escopo solicitado e preservei os demais comportamentos.

Executar os testes, lint e análise estática já configurados no repositório quando disponíveis. Não adicionar ferramentas ou dependências novas somente para cumprir o checklist. Não mudar a visibilidade de métodos para facilitar testes. Registrar verificações não executadas e os motivos.

### 10. Fundamentação técnica e integração documental

| Fundamento | Aplicação |
| --- | --- |
| Clean Code | Métodos expressivos, pequenos quando apropriado, tipados e fáceis de compreender. |
| SRP | Uma responsabilidade coesa por Trait; evitar agrupar motivos distintos de mudança. |
| DIP e Clean Architecture | Dependências explícitas e dirigidas conforme os limites arquiteturais. |
| DDD | Comportamento auxiliar não substitui a modelagem do domínio ou atravessa contextos sem justificativa. |
| DRY | Reutilizar conhecimento e comportamento com a mesma semântica, não apenas trechos parecidos. |
| KISS e YAGNI | Evitar Traits genéricas, composição excessiva e reutilização especulativa. |
| Secure Coding e Software Testing | Validar entradas, preservar contratos, evitar falhas silenciosas e testar regressões. |
| Refactoring | Alterar a estrutura de forma controlada, preservando comportamento salvo quando a mudança funcional for solicitada. |

Referências:

- PHP Manual — [Traits](https://www.php.net/manual/pt_BR/language.oop5.traits.php).
- PHP Manual — [Constantes de classe](https://www.php.net/manual/pt_BR/language.oop5.constants.php).
- Robert C. Martin — *Clean Code* (2008); *Clean Architecture* (2017); [The Single Responsibility Principle](https://blog.cleancoder.com/uncle-bob/2014/05/08/SingleReponsibilityPrinciple.html).
- Eric Evans — *Domain-Driven Design: Tackling Complexity in the Heart of Software* (2003/2004).
- Martin Fowler — *Refactoring: Improving the Design of Existing Code*, 2ª edição (2018).

Documentos relacionados: `../ARCHITECTURE.md`, `../CODING_STANDARDS.md`, `../NAMING_CONVENTIONS.md`, `../REFACTORING_GUIDELINES.md`, `../TESTING_GUIDELINES.md`, `USECASES.md`, `INTERFACES.md`, `REPOSITORIES.md`, `ADAPTERS.md`, `ENTITIES.md`, `VALUE_OBJECTS.md` e `SERVICES.md`. Consultar os documentos existentes, sem presumir que todos já foram implementados.

**Diretriz final:** uma Trait deve existir porque um comportamento auxiliar coeso precisa ser composto e reutilizado de maneira segura, não porque a IA deseja esconder complexidade, reduzir artificialmente uma classe ou contornar os padrões arquiteturais estabelecidos.
