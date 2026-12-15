# TESTS.md — Padrões de Testes Automatizados

## 1. Objetivo

Este documento estabelece as regras obrigatórias para criação, organização, manutenção e execução de testes automatizados no Assistente COTEC API.

Todo agente de IA responsável pela implementação, correção ou refatoração de código DEVE seguir este documento em conjunto com as diretrizes arquiteturais e os padrões específicos de cada camada.

Os testes devem garantir confiabilidade, preservar regras de negócio, prevenir regressões, documentar comportamentos esperados e permitir refatorações seguras. Devem ser tratados com o mesmo rigor do código de produção.

## 2. Fundamentação e ferramentas

Adotar Clean Code, SOLID (especialmente SRP e DIP), Clean Architecture, DDD, DRY, KISS e YAGNI de forma pragmática. Cada teste deve ter uma intenção clara, respeitar os limites do módulo e verificar comportamento observável, não detalhes internos irrelevantes.

- Laravel 11: utilizar as suítes nativas `Unit` e `Feature`.
- PHPUnit: padrão proposto para novos testes, com classes e métodos explicitamente nomeados.
- Utilizar somente recursos compatíveis com a versão instalada, conferindo `composer.json`, `composer.lock`, `phpunit.xml` e os testes existentes antes de implementar.
- Não instalar, atualizar ou substituir frameworks de teste sem autorização. Se houver uma convenção existente conflitante, preservar os testes atuais e sinalizar a divergência antes de migrar.
- Não impor uma proporção fixa entre testes unitários e de integração/feature. Escolher o nível mais simples que forneça confiança suficiente no comportamento.

## 3. Classificação dos testes

### 3.1. Unit Tests — `tests/Unit/`

Validam uma unidade de comportamento isolada, como uma regra, caso de uso, entidade, value object ou transformação determinística. Devem estender `PHPUnit\Framework\TestCase`, sem inicializar o Laravel, acessar banco, rede, fila real ou recursos externos. Instanciar diretamente a classe testada e injetar suas dependências pelo construtor ou método conforme o contrato existente. Utilizar objetos reais simples e test doubles nas fronteiras necessárias.

### 3.2. Integration Tests — `tests/Feature/Integration/`

Validam a colaboração real entre componentes: persistência, resolução de dependências, serialização, leitura de arquivos e integração de clientes com protocolos externos simulados. Devem normalmente estender `Tests\TestCase` quando precisarem do Laravel. Utilizar infraestrutura local isolada quando necessária; serviços externos reais não devem ser acessados pela suíte padrão.

### 3.3. Feature Tests — `tests/Feature/`

Validam funcionalidades completas por suas entradas públicas (HTTP, comandos, webhooks ou outros fluxos relevantes). Devem estender `Tests\TestCase` quando utilizarem o framework. Exercitar roteamento, validação, autenticação, autorização, respostas, tratamento de erros e efeitos observáveis conforme o escopo. Não simular todos os componentes internos a ponto de deixar de testar a funcionalidade.

### 3.4. Regression Tests

Não constituem uma suíte independente. São testes unitários, de integração ou de funcionalidade que reproduzem um defeito conhecido e verificam sua correção. Devem permanecer no diretório correspondente ao componente ou fluxo afetado.

## 4. Organização obrigatória dos arquivos

### 4.1. Regra de espelhamento

A estrutura dos testes DEVE acompanhar o caminho real da classe de produção. Preservar os nomes dos módulos, camadas, subdiretórios e classes, inclusive sua capitalização. A única alteração no nome da classe/arquivo é o sufixo `Test`.

```text
app/<Caminho>/<Classe>.php
    → tests/Unit/<Caminho>/<Classe>Test.php
    → tests/Feature/Integration/<Caminho>/<Classe>Test.php
    → tests/Feature/<Caminho>/<Classe>Test.php
```

Escolher somente o nível pertinente. Uma classe pode ter testes em mais de uma suíte se os níveis verificarem comportamentos diferentes. Um fluxo transversal pode ter nome próprio e ser alocado no módulo responsável; controllers compartilhados devem acompanhar sua localização real.

### 4.2. Estrutura de referência

```text
project/
├── app/
│   ├── BuildPanel/
│   │   ├── Application/
│   │   │   └── Usecase/
│   │   │       └── SearchTechnicalNotebookUsecase.php
│   │   └── Infra/
│   │       └── Adapter/
│   │           └── SearchTechnicalNotebookAdapter.php
│   ├── Core/
│   │   └── ...
│   └── Http/
│       └── Controllers/
│           └── ...
├── tests/
│   ├── TestCase.php
│   ├── Unit/
│   │   ├── BuildPanel/
│   │   │   ├── Application/
│   │   │   │   └── Usecase/
│   │   │   │       └── SearchTechnicalNotebookUsecaseTest.php
│   │   │   └── Infra/
│   │   │       └── Adapter/
│   │   │           └── SearchTechnicalNotebookAdapterTest.php
│   │   └── Core/
│   │       └── ...
│   ├── Feature/
│   │   ├── Http/
│   │   │   └── Controllers/
│   │   │       └── ...
│   │   └── Integration/
│   │       ├── BuildPanel/
│   │       │   └── ...
│   │       └── Core/
│   │           └── ...
│   └── Support/                 # Opcional: fixtures, builders e fakes reutilizáveis
└── phpunit.xml
```

Esta árvore é ilustrativa, não um inventário do repositório. Antes de criar arquivos, localizar a implementação real e copiar seu caminho relativo a `app/`. Não inventar módulos, mover classes existentes, criar pastas vazias nem forçar a árvore ilustrativa sobre o código real. Se o componente estiver fora de `app/`, preservar sua organização conforme o autoload e as convenções existentes.

### 4.3. Namespaces

```php
// Produção
namespace App\BuildPanel\Infra\Adapter;

// Teste unitário
namespace Tests\Unit\BuildPanel\Infra\Adapter;

// Teste de integração (se necessário)
namespace Tests\Feature\Integration\BuildPanel\Infra\Adapter;
```

Respeitar o mapeamento PSR-4 de desenvolvimento em `composer.json` (normalmente `Tests\\` → `tests/`). A separação `Unit`/`Feature` não altera a organização interna do módulo.

## 5. Nomenclatura e estrutura das classes

- Arquivos e classes: PascalCase com o sufixo `Test`, por exemplo `SearchTechnicalNotebookAdapterTest.php`.
- Métodos: `test` seguido de uma descrição em inglês, camelCase, usando o formato `testShould<Behavior>When<Condition>` quando houver condição relevante.
- Todos os arquivos PHP novos devem declarar `strict_types=1`.
- Classes de teste devem ser `final` por padrão; métodos de teste devem ser `public` e retornar `void`.
- Não utilizar nomes genéricos como `testSuccess`, `testError`, `testExecute` ou `testCase1`.
- Manter uma classe de teste por classe testada, por nível de teste, salvo testes explícitos de fluxos que envolvam múltiplas classes.
- Não criar interfaces para classes de teste. Interfaces de produção são contratos; testar o comportamento de suas implementações e consumidores, não a mera existência de assinaturas.

Exemplos de nomes:

```php
public function testShouldMapSnakeCaseBuildStatus(): void
public function testShouldThrowExceptionWhenGidIsInvalid(): void
public function testShouldNotDispatchJobWhenMessageIsDuplicated(): void
public function testShouldReturnUnauthorizedWhenTokenIsMissing(): void
```

Os nomes devem refletir regras que realmente existem no componente, não requisitos inventados.

## 6. Padrão AAA — Arrange, Act, Assert

Cada teste DEVE possuir três etapas identificáveis:

1. **Arrange:** preparar o objeto, entradas, estado e dependências.
2. **Act:** executar a operação pública que está sendo validada.
3. **Assert:** verificar o resultado, exceção ou efeito observável.

Utilizar separação visual por linhas em branco e, quando útil, comentários `// Arrange`, `// Act` e `// Assert`. Manter um cenário comportamental por método. Múltiplas assertions são permitidas quando verificam aspectos do mesmo resultado; não impor uma única assertion por teste.

Não repetir a implementação da regra de negócio dentro do teste para calcular o valor esperado. Utilizar valores esperados explícitos e representativos. Configurar expectativas de exceções e de mocks antes da ação correspondente.

## 7. Exemplo de teste unitário — Adapter

O exemplo utiliza o `SearchTechnicalNotebookAdapter::fromArray()` apresentado como referência no projeto. Ajustar a leitura da propriedade do DTO ao contrato real antes de incorporar o código.

**Arquivo:** `tests/Unit/BuildPanel/Infra/Adapter/SearchTechnicalNotebookAdapterTest.php`

```php
<?php

declare(strict_types=1);

namespace Tests\Unit\BuildPanel\Infra\Adapter;

use App\BuildPanel\Application\DTO\SearchTechnicalNotebookInputDTO;
use App\BuildPanel\Infra\Adapter\SearchTechnicalNotebookAdapter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SearchTechnicalNotebookAdapterTest extends TestCase
{
    #[DataProvider('buildStatusPayloadProvider')]
    public function testShouldMapBuildStatus(
        array $payload,
        ?string $expectedBuildStatus
    ): void {
        // Arrange
        $adapter = new SearchTechnicalNotebookAdapter();

        // Act
        $input = $adapter->fromArray($payload);

        // Assert
        $this->assertInstanceOf(SearchTechnicalNotebookInputDTO::class, $input);
        $this->assertSame($expectedBuildStatus, $input->buildStatus);
    }

    public static function buildStatusPayloadProvider(): array
    {
        return [
            'snake case' => [['build_status' => 'EM EXECUÇÃO'], 'EM EXECUÇÃO'],
            'camel case' => [['buildStatus' => 'EM EXECUÇÃO'], 'EM EXECUÇÃO'],
            'missing status' => [[], null],
            'snake case takes precedence' => [
                ['build_status' => 'EM EXECUÇÃO', 'buildStatus' => 'INAUGURADA'],
                'EM EXECUÇÃO',
            ],
        ];
    }
}
```

Este exemplo pressupõe uma propriedade pública `buildStatus`; se o DTO expuser um getter ou outro acesso público, utilizar esse contrato. Os valores de status são exemplos de strings para exercitar o mapeamento, não uma declaração do catálogo oficial.

## 8. O que testar em cada componente

| Componente | Nível preferencial | Comportamentos relevantes |
| --- | --- | --- |
| Entity | Unit | Invariantes, alterações de estado, regras de negócio. |
| Value Object | Unit | Validação, normalização, igualdade e limites. |
| Usecase | Unit + Feature quando necessário | Resultado, decisões, exceções, interação necessária com portas, efeitos do fluxo. |
| Service / Rule | Unit ou Integration | Regras, decisões, limites e colaboração real quando necessária. |
| Adapter / Mapper / Parser | Unit ou Integration | Mapeamento, campos ausentes, aliases, conversões, entradas inválidas conforme contrato. |
| Repository | Integration | Persistência e leitura, filtros, ordenação, paginação, consultas e erros; clientes externos com respostas simuladas. |
| Controller | Feature | Rotas, status HTTP, validação, autorização e contrato de resposta. |
| Request | Feature | Regras de validação, autorização, mensagens/erros contratuais e entradas inválidas. |
| Response | Feature ou Unit | Estrutura e serialização da resposta, status, ausência de dados sensíveis. |
| Job | Unit/Integration + Feature | Delegação, execução, falhas, retry/idempotência quando previstos e despacho correto. |
| Provider | Integration | Binds necessários entre interfaces e implementações, resolução pelo container. |
| DTO / Enum | Unit quando houver comportamento | Validação, conversão e valores estáveis quando integrarem contratos relevantes. |
| Exception | Unit/Feature quando relevante | Tipo, código, mensagem e encadeamento quando contratuais; tradução correta para resposta pública. |
| Interface | Indireto | Implementações concretas e colaboração com consumidores. |

Não criar testes triviais de getters, construtores passivos, enums sem comportamento relevante ou código nativo do Laravel apenas para cumprir cobertura. Testar valores de DTOs/enums/exceptions quando estes constituírem um contrato importante.

## 9. Dependências, mocks, stubs e fakes

- Utilizar `createStub()` para controlar respostas ou falhas de uma dependência, quando sua interação não for o objetivo do teste.
- Utilizar `createMock()` quando a chamada, seus argumentos ou sua ausência forem comportamentos importantes.
- Preferir as interfaces existentes em `Application/Interfaces/` para doubles de dependências externas ou fronteiras do módulo. Não criar interfaces artificiais apenas para permitir mocks.
- Utilizar entidades, DTOs, value objects, enums e serviços puros reais sempre que forem simples e seguros.
- Fakes são implementações alternativas úteis, por exemplo um repositório em memória. Não presumir que um fake comprova o funcionamento da implementação real.
- Nunca mockar o próprio objeto sob teste, métodos privados, ou o resultado que o teste deveria demonstrar.
- Não fixar ordem, contagem ou argumentos de chamadas internas sem relevância contratual. Evitar partial mocks e verificações frágeis de implementação.
- Em testes com Laravel, registrar doubles no container para as interfaces corretas, quando necessário; não alterar bindings globais de produção.
- Utilizar uma única abordagem de mocking por cenário sempre que possível. Quando usar Mockery, garantir sua finalização conforme a infraestrutura do projeto.

## 10. Casos de uso e exceções

Para cada regra nova ou alterada, selecionar os cenários relevantes: sucesso, ausência de resultados, entradas válidas e inválidas, limites, dependência indisponível, exceções de negócio e efeitos que não podem ocorrer em caso de falha.

Para testar exceptions, utilizar `expectException()` e, quando fizerem parte do contrato, `expectExceptionCode()` e `expectExceptionMessage()`. Configurar a expectativa imediatamente antes da ação, depois de preparar as dependências. `expectExceptionMessage()` não garante igualdade exata de texto; quando necessário, verificar a mensagem explicitamente. Não envolver o teste inteiro em `try/catch` genérico nem aceitar `Throwable` como substituto de uma exception específica.

Exemplo de fluxo para um usecase: injetar um stub da interface do repositório, definir o retorno, executar o método público real e validar o DTO/entidade ou exception esperada. Para falhas, programar o stub para lançar a exceção pertinente e verificar o tratamento previsto pelo contrato. Não inventar assinaturas de interfaces ou exceções não declaradas no código.

## 11. Testes HTTP, Requests e Responses

- Executar requisições com `getJson()`, `postJson()`, `patchJson()` ou equivalente nas rotas reais.
- Verificar status HTTP específicos e campos/estrutura relevantes com `assertOk()`, `assertCreated()`, `assertUnauthorized()`, `assertForbidden()`, `assertUnprocessable()`, `assertJsonPath()`, `assertJsonValidationErrors()` e outras assertions apropriadas.
- Validar autenticação, autorização, recursos inexistentes, entradas inválidas e falhas de integração quando aplicáveis. Não presumir que todos os endpoints exigem a mesma autenticação ou os mesmos códigos.
- Verificar ausência de campos sensíveis, efeito persistido ou ausência de efeito em requisições rejeitadas, conforme o contrato.
- Não testar controllers chamando seus métodos diretamente como substituto do teste de rota. Não desativar middleware de segurança em cenários que pretendem validá-lo.

## 12. Testes de Jobs e Webhooks

Separar o teste do despacho do teste do processamento. `Queue::fake()` verifica o despacho, mas não executa o Job.

- No teste de despacho, utilizar `Queue::fake()` e `Queue::assertPushed()` / `Queue::assertNotPushed()` (ou `Bus::fake()` quando a interação for com o bus) e verificar argumentos relevantes do Job.
- No teste de execução, chamar `handle()` com suas dependências conforme a assinatura real, ou executar um fluxo de integração controlado sem fake que impeça o processamento.
- Testar falhas, ausência de efeitos indevidos, propagação/tratamento de exceptions e interações de fila (`release`, `fail`, `delete`) quando previstas. Utilizar `withFakeQueueInteractions()` se compatível e apropriado.
- Testar idempotência de mensagens repetidas e reprocessamento seguro quando implementados. Cache em memória não comprova garantias de concorrência entre processos; se isso for crítico, testar com backend de cache isolado equivalente ao real.
- `Queue::fake()` e chamadas diretas a `handle()` não comprovam serialização, comportamento do worker, retry real ou concorrência; testar esses aspectos separadamente quando forem requisitos.

## 13. Testes de persistência e integrações externas

- Banco: utilizar banco exclusivo de teste, nunca produção ou homologação. Usar `RefreshDatabase` quando adequado e configurar PostgreSQL de teste para consultas dependentes de seu dialeto; SQLite não substitui a validação de recursos específicos do PostgreSQL.
- Criar dados mínimos via factories ou fixtures; usar `assertDatabaseHas()` e `assertDatabaseMissing()` conforme o cenário. Testar transações/commits reais quando a garantia depender deles, pois isolamento por transação pode mascarar esses efeitos.
- HTTP: utilizar `Http::fake()` com URLs e respostas específicas e `Http::preventStrayRequests()` para o cliente HTTP do Laravel. Verificar payload, parâmetros e tratamento de erros quando contratuais.
- SDKs ou clientes independentes do HTTP do Laravel: utilizar seus mecanismos de teste ou injetar um transporte simulado. `Http::fake()` não intercepta qualquer cliente externo automaticamente.
- Arquivos: usar `Storage::fake()` para discos Laravel e arquivos/fixtures sintéticos; isolar e remover temporários fora desses discos.
- Google Sheets, Google Drive, Microsoft Graph/Excel, WhatsApp e serviços de IA (quando presentes no código) não devem receber requisições reais pela suíte padrão. Simular retorno válido, vazio, formato inesperado, timeout ou falha de autenticação/rate limit conforme as regras reais da integração.
- Em testes de adaptadores de integração, simular a fronteira externa, não o próprio adaptador. Quando necessária uma validação real de contrato externo, criar execução separada e opt-in com sandbox e credenciais dedicadas, sem dados institucionais reais.

## 14. Isolamento, dados e determinismo

- Cada teste deve ser executável isoladamente e em qualquer ordem. Não depender de estado criado por outro teste.
- Utilizar `setUp()` somente para preparação comum e necessária, chamando `parent::setUp()` quando sobrescrito. Restaurar estado e chamar `parent::tearDown()` ao sobrescrever a finalização.
- Fixar relógio e timezone quando relevantes (`freezeTime()`, `travelTo()` no Laravel ou abstração de relógio existente), restaurando o estado. Controlar aleatoriedade, IDs e datas esperadas.
- Preferir data providers nomeados para variações da mesma regra; não inicializar container ou recursos externos dentro deles.
- Não utilizar `sleep()` como sincronização de testes, dependência de internet, datas correntes não controladas ou valores aleatórios que tornem o resultado instável.
- Configurar `.env.testing` ou `phpunit.xml` para recursos descartáveis e segregados. Verificar efetivamente destino do banco, cache, storage e fila antes da execução; `APP_ENV=testing` sozinho não impede conexão com produção.
- Não versionar segredos, tokens, telefones reais, dados pessoais, processos SEI reais ou documentos institucionais. Utilizar dados sintéticos sem possibilidade de envio real.
- Criar fixtures, builders e fakes compartilhados em `tests/Support/` somente quando houver necessidade demonstrada; não transferir lógica de negócio para helpers de teste.

## 15. Cobertura e prevenção de regressões

Priorizar a cobertura dos comportamentos de maior risco e das regras novas ou modificadas. A ausência de uma meta percentual inicial não elimina a obrigação de testar regras relevantes. Cobertura de linhas não comprova correção.

- Nova funcionalidade: adicionar testes de sucesso e falhas relevantes.
- Correção de bug: criar teste que reproduza o defeito; quando viável, confirmar que falha pelo motivo esperado antes da correção e passa após ela.
- Refatoração: preservar testes existentes, complementar lacunas com testes de caracterização quando necessário e verificar que o comportamento público permaneceu estável.
- Não alterar valores esperados, excluir, ignorar ou enfraquecer testes apenas para obter resultado verde. Mudanças legítimas de contrato exigem justificativa.
- Não utilizar testes vazios, assertions tautológicas, `assertTrue(true)`, catches silenciosos ou mocks que reproduzam a própria resposta esperada sem executar o comportamento testado.

## 16. Execução e validação

Executar no ambiente PHP do projeto (inclusive dentro do container adequado quando a aplicação usar Docker). Confirmar nomes de serviços e configuração antes de executar.

```bash
# Suíte completa
php artisan test

# Testes unitários
php artisan test --testsuite=Unit

# Testes Feature (inclui Integration, se a descoberta for recursiva)
php artisan test --testsuite=Feature

# Testes de integração
php artisan test tests/Feature/Integration

# Testes de um módulo
php artisan test tests/Unit/BuildPanel

# Uma classe específica
php artisan test --filter=SearchTechnicalNotebookAdapterTest

# Um arquivo específico
php artisan test tests/Unit/BuildPanel/Infra/Adapter/SearchTechnicalNotebookAdapterTest.php

# Cobertura (requer driver e configuração de cobertura, como Xdebug ou PCOV)
php artisan test --coverage
```

Confirmar que `phpunit.xml` inclui `tests/Unit` e `tests/Feature` recursivamente, que os namespaces são carregados e que os testes novos são descobertos. Não registrar a pasta `Integration` também em outra suíte que faça os mesmos testes rodarem duas vezes por padrão. Só utilizar execução paralela após garantir isolamento dos recursos compartilhados.

Executar primeiro os testes relacionados à alteração e depois a suíte completa antes de declarar a tarefa validada, quando o ambiente permitir. Em CI, a falha da suíte deve impedir a aprovação automática. Reportar falhas, erros, avisos, testes ignorados e limitações reais; nunca declarar que um teste passou sem executá-lo. Se não for possível executar, informar comando, motivo e o que permaneceu sem validação.

## 17. Processo obrigatório para agentes de IA

1. Inspecionar a implementação, o contrato público, os testes existentes, os padrões arquiteturais e a configuração de execução.
2. Identificar o módulo, a camada e o nível adequado de teste.
3. Definir os comportamentos e cenários de risco com base nos requisitos reais.
4. Criar ou atualizar o arquivo de teste no caminho espelhado, sem reorganizar arquivos não relacionados.
5. Preparar dados sintéticos e controlar dependências, respeitando interfaces e limites arquiteturais.
6. Implementar assertions específicas e significativas no padrão AAA.
7. Executar os testes pertinentes e a suíte completa quando possível; verificar descoberta e resultado.
8. Entregar resumo dos arquivos criados/alterados, cenários cobertos, comandos executados, resultados e impedimentos.

## 18. Checklist de conformidade

- [ ] O arquivo espelha o caminho real do componente e utiliza namespace correto?
- [ ] O nível de teste escolhido corresponde ao comportamento que se deseja provar?
- [ ] A nomenclatura descreve a regra e a condição relevantes?
- [ ] O teste respeita `strict_types`, AAA e isolamento?
- [ ] As assertions verificam um resultado observável significativo?
- [ ] As dependências foram controladas apenas quando necessário?
- [ ] Sucesso, falhas, limites e regressões pertinentes foram considerados?
- [ ] Nenhum serviço ou dado real está em risco durante a execução?
- [ ] Os testes novos são descobertos e os existentes foram preservados?
- [ ] A execução e eventuais limitações foram reportadas sem alegações não verificadas?

## 19. Referências técnicas

- Laravel 11 — Testing: https://laravel.com/docs/11.x/testing
- Laravel 11 — HTTP Tests: https://laravel.com/docs/11.x/http-tests
- Laravel 11 — Database Testing: https://laravel.com/docs/11.x/database-testing
- Laravel 11 — Mocking: https://laravel.com/docs/11.x/mocking
- Laravel 11 — Queues: https://laravel.com/docs/11.x/queues
- Laravel 11 — HTTP Client: https://laravel.com/docs/11.x/http-client
- PHPUnit 11.5 — Writing Tests: https://docs.phpunit.de/en/11.5/writing-tests-for-phpunit.html
- PHPUnit 11.5 — Test Doubles: https://docs.phpunit.de/en/11.5/test-doubles.html
- Ham Vocke — The Practical Test Pyramid: https://martinfowler.com/articles/practical-test-pyramid.html
- Robert C. Martin — Clean Code (2008) e Clean Architecture (2017).
- Martin Fowler — Refactoring, 2ª edição (2018).
- Gerard Meszaros — xUnit Test Patterns (2007).

As referências fundamentam as boas práticas; a estrutura espelhada por módulo, a convenção de nomenclatura e a alocação de Integration dentro de Feature são decisões de padronização propostas especificamente para este projeto.
