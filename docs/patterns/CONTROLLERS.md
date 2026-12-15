# Controllers — Padrão obrigatório de implementação

## 1. Objetivo

Este documento estabelece o padrão obrigatório para a criação, manutenção e refatoração de Controllers no projeto `assistente-cotec-api`.

Todos os agentes de Inteligência Artificial que produzirem código para a aplicação DEVEM seguir rigorosamente a estrutura, a nomenclatura, o fluxo de execução, a injeção de dependências, o tratamento de exceptions e a construção das respostas HTTP definidos neste documento.

Os exemplos de referência apresentados neste documento são normativos, e não apenas sugestões de implementação. A IA NÃO DEVE propor ou adotar estruturas alternativas por iniciativa própria.

## 2. Responsabilidade da Controller

A Controller pertence à camada de entrada HTTP da aplicação. Sua única responsabilidade é coordenar a comunicação entre a requisição HTTP e o Usecase responsável pela operação solicitada.

A Controller DEVE:

1. Receber uma requisição por meio de um Form Request específico.
2. Obter os dados validados por meio de `$request->validated()`.
3. Converter os dados de entrada por meio do Adapter correspondente.
4. Invocar o Usecase correspondente.
5. Converter o resultado por meio do mesmo Adapter.
6. Construir a resposta por meio de `ResponseJsend`.
7. Retornar um `JsonResponse`.
8. Tratar as exceptions específicas da operação e, por último, qualquer `\Throwable` não previsto.

A Controller NÃO DEVE executar regras de negócio, implementar validações, realizar consultas a bancos de dados, acessar integrações externas, construir manualmente DTOs ou Entities, nem assumir responsabilidades pertencentes ao Usecase ou ao Adapter.

Essa separação aplica o Single Responsibility Principle (SRP) e o Dependency Inversion Principle (DIP), preservando a independência da camada de aplicação em relação à entrada HTTP.

## 3. Localização e nomenclatura

Todas as Controllers DEVEM permanecer em:

```text
app/Http/Controllers/
```

O namespace DEVE ser:

```php
namespace App\Http\Controllers;
```

Regras obrigatórias:

- O nome da classe DEVE utilizar PascalCase e terminar com `Controller`.
- O nome do arquivo DEVE corresponder exatamente ao nome da classe.
- A classe DEVE estender `Controller`.
- O arquivo DEVE iniciar com `<?php`, seguido de `declare(strict_types=1);` e do namespace.
- Cada Controller DEVE representar uma única operação, utilizando o método mágico `__invoke`.
- A Controller NÃO DEVE concentrar múltiplas ações públicas, como `index`, `store`, `show`, `update` ou `destroy`.
- Não adicionar modificadores como `final`, traits, métodos auxiliares ou estruturas adicionais que alterem o desenho de referência.

## 4. Injeção de dependências

As dependências DEVEM ser recebidas exclusivamente por meio do construtor, utilizando Constructor Property Promotion e `private readonly`.

A ordem obrigatória é:

1. Interface do Usecase, atribuída à propriedade `$usecase`.
2. Interface do Adapter, atribuída à propriedade `$adapter`.

Exemplo:

```php
public function __construct(
    private readonly ReadGoogleSpreadsheetUsecaseInterface $usecase,
    private readonly ReadGoogleSpreadsheetAdapterInterface $adapter,
) {}
```

Regras obrigatórias:

- A Controller DEVE depender das interfaces, nunca das implementações concretas do Usecase ou do Adapter.
- As propriedades DEVEM se chamar exatamente `$usecase` e `$adapter`.
- O corpo do construtor DEVE permanecer vazio.
- As interfaces DEVEM ser importadas dos namespaces correspondentes ao módulo proprietário da operação.
- A resolução das implementações DEVE ocorrer por meio dos bindings dos Service Providers responsáveis, fora da Controller.
- Não utilizar `app()`, `resolve()`, Service Locator, instâncias manuais do Usecase ou do Adapter, nem injetar diretamente repositories, services ou clientes de integração.

## 5. Método `__invoke`

O método público responsável pela operação DEVE ser exclusivamente `__invoke`, recebendo o Form Request específico e declarando explicitamente `JsonResponse` como tipo de retorno.

```php
public function __invoke(GoogleSheetRequest $request): JsonResponse
```

A Controller NÃO DEVE substituir o Form Request específico por `Illuminate\Http\Request`, arrays de entrada ou validação manual.

Todo o fluxo da operação dentro de `__invoke` DEVE permanecer no bloco `try`, seguido dos blocos `catch` definidos neste documento.

### 5.1. Fluxo de execução obrigatório

A ordem, os nomes das variáveis e a estrutura das instruções DEVEM seguir exatamente este padrão:

```php
$input = $this->adapter->fromArray($request->validated());

$result = $this->usecase->__invoke($input);

$response = new ResponseJsend($this->adapter->toArray($result));

return response()
    ->json($response->toArray());
```

| Etapa | Responsabilidade |
| --- | --- |
| `$request->validated()` | Disponibilizar exclusivamente os dados validados pelo Form Request. |
| `$this->adapter->fromArray(...)` | Converter os dados de entrada para o formato esperado pelo Usecase. |
| `$this->usecase->__invoke($input)` | Executar a operação da camada de aplicação. |
| `$this->adapter->toArray($result)` | Converter o resultado para a representação de saída. |
| `new ResponseJsend(...)` | Construir o envelope padronizado da resposta. |
| `response()->json($response->toArray())` | Retornar a resposta HTTP em JSON. |

É obrigatório chamar explicitamente `$this->usecase->__invoke($input)`. Não substituir por `execute()`, `handle()` ou pela sintaxe `$this->usecase($input)`.

Não utilizar `$request->all()`, `$request->input()` ou conversões manuais em substituição a `$request->validated()` e aos métodos do Adapter.

## 6. Padronização das respostas HTTP

Todas as respostas geradas pela Controller DEVEM utilizar:

```php
use App\Http\Helper\ResponseJsend;
use Illuminate\Http\JsonResponse;
```

### 6.1. Resposta de sucesso

```php
$response = new ResponseJsend($this->adapter->toArray($result));

return response()
    ->json($response->toArray());
```

A resposta de sucesso DEVE preservar a construção acima, sem declarar explicitamente status, mensagem, código ou status HTTP. O status HTTP padrão dessa chamada é 200.

A Controller NÃO DEVE criar manualmente o envelope JSend, utilizar `JsonResource` como substituto, retornar arrays diretamente ou omitir a transformação do resultado pelo Adapter.

### 6.2. Resposta de erro

Para exceptions específicas, a resposta DEVE ser construída com os argumentos nomeados, nesta ordem:

```php
$response = new ResponseJsend(
    status: ResponseJsend::STATUS_ERROR,
    message: $e->getMessage(),
    code: $e->getCode(),
);
```

O status HTTP DEVE ser informado separadamente no segundo argumento de `json()`.

O código da exception e o status HTTP possuem finalidades distintas. É proibido utilizar automaticamente `$e->getCode()` como status HTTP.

## 7. Tratamento de exceptions

### 7.1. Exceptions específicas

As exceptions conhecidas da operação DEVEM ser capturadas individualmente, antes do `catch` genérico.

Cada bloco `catch` DEVE:

- Capturar explicitamente a classe da exception, importada com `use`.
- Utilizar `$e` como nome da variável.
- Criar uma nova instância de `ResponseJsend` com `ResponseJsend::STATUS_ERROR`.
- Utilizar `$e->getMessage()` e `$e->getCode()`.
- Retornar imediatamente a resposta JSON com o status HTTP correspondente à exception.

Exemplo obrigatório:

```php
} catch (GoogleSheetReadException $e) {
    $response = new ResponseJsend(
        status: ResponseJsend::STATUS_ERROR,
        message: $e->getMessage(),
        code: $e->getCode(),
    );

    return response()
        ->json($response->toArray(), 500);
}
```

Mapeamentos estabelecidos pelos exemplos de referência:

| Exception | Status JSend | Status HTTP |
| --- | --- | --- |
| `GoogleSheetNotConfiguredException` | `ResponseJsend::STATUS_ERROR` | `400` |
| `GoogleSheetReadException` | `ResponseJsend::STATUS_ERROR` | `500` |
| `\Throwable` não previsto | `ResponseJsend::STATUS_ERROR` | `500` |

Esses mapeamentos DEVEM ser preservados para as exceptions apresentadas. Para outras operações, utilizar apenas as exceptions aplicáveis e respeitar os respectivos status HTTP estabelecidos pelo projeto. A IA NÃO DEVE inventar novos mapeamentos quando não houver definição suficiente.

Quando houver mais de uma exception específica, cada uma DEVE possuir seu próprio bloco `catch`. Exceptions derivadas DEVEM ser capturadas antes de suas classes-base, quando aplicável.

As mensagens e os códigos das exceptions específicas são definidos nas próprias classes de exception, conforme `EXCEPTIONS.md`. Como essas mensagens são devolvidas ao cliente, as exceptions destinadas a esse fluxo não devem conter credenciais, stack traces ou informações internas sensíveis.

### 7.2. Exceptions inesperadas

Toda Controller DEVE possuir, obrigatoriamente, o seguinte bloco como último `catch`:

```php
} catch (\Throwable) {
    $response = new ResponseJsend(
        status: ResponseJsend::STATUS_ERROR,
        message: 'An unexpected error occurred',
        code: 500,
    );

    return response()
        ->json($response->toArray(), 500);
}
```

Regras obrigatórias:

- Utilizar exatamente `catch (\Throwable)`, sem declarar uma variável para a exception.
- Manter exatamente a mensagem `'An unexpected error occurred'`.
- Manter o código de erro `500` e o status HTTP `500`.
- Nunca retornar a mensagem original, o stack trace ou detalhes internos da exception inesperada.
- Não substituir o bloco por `catch (\Exception)`, helpers genéricos, métodos privados ou tratamento global de exceptions.

### 7.3. Limites do tratamento

A validação e a autorização do Form Request ocorrem antes da execução de `__invoke`. Portanto, o `try/catch` da Controller não captura falhas ocorridas nessa etapa. O tratamento dessas falhas pertence ao padrão de Requests e Responses da aplicação, não devendo ser reproduzido dentro da Controller.

Este documento padroniza o tratamento de exceptions dentro da Controller e não introduz um novo mecanismo de logging ou observabilidade.

## 8. Exemplos oficiais de implementação

Os exemplos abaixo foram definidos como referência obrigatória do projeto e DEVEM ser preservados integralmente. Para uma nova operação, adaptar exclusivamente os nomes da Controller, do Form Request, das interfaces, dos imports e das exceptions específicas aplicáveis, mantendo o mesmo desenho.

### 8.1. Controller com uma exception específica

```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Application\Interfaces\Adapter\ReadGoogleSpreadsheetAdapterInterface;
use App\Core\Application\Interfaces\Usecase\ReadGoogleSpreadsheetUsecaseInterface;
use App\Core\Exception\GoogleSheetReadException;
use App\Http\Helper\ResponseJsend;
use App\Http\Requests\GoogleSheetRequest;
use Illuminate\Http\JsonResponse;

class GoogleSheetController extends Controller
{
    public function __construct(
        private readonly ReadGoogleSpreadsheetUsecaseInterface $usecase,
        private readonly ReadGoogleSpreadsheetAdapterInterface $adapter,
    ) {}

    public function __invoke(GoogleSheetRequest $request): JsonResponse
    {
        try {
            $input = $this->adapter->fromArray($request->validated());

            $result = $this->usecase->__invoke($input);

            $response = new ResponseJsend($this->adapter->toArray($result));

            return response()
                ->json($response->toArray());
        } catch (GoogleSheetReadException $e) {
            $response = new ResponseJsend(
                status: ResponseJsend::STATUS_ERROR,
                message: $e->getMessage(),
                code: $e->getCode(),
            );

            return response()
                ->json($response->toArray(), 500);
        } catch (\Throwable) {
            $response = new ResponseJsend(
                status: ResponseJsend::STATUS_ERROR,
                message: 'An unexpected error occurred',
                code: 500,
            );

            return response()
                ->json($response->toArray(), 500);
        }
    }
}
```

### 8.2. Controller com múltiplas exceptions específicas

```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Application\Interfaces\Adapter\SearchGoogleSheetAdapterInterface;
use App\Core\Application\Interfaces\Usecase\SearchGoogleSheetUsecaseInterface;
use App\Core\Exception\GoogleSheetNotConfiguredException;
use App\Core\Exception\GoogleSheetReadException;
use App\Http\Helper\ResponseJsend;
use App\Http\Requests\SearchGoogleSheetRequest;
use Illuminate\Http\JsonResponse;

class SearchGoogleSheetController extends Controller
{
    public function __construct(
        private readonly SearchGoogleSheetUsecaseInterface $usecase,
        private readonly SearchGoogleSheetAdapterInterface $adapter,
    ) {}

    public function __invoke(SearchGoogleSheetRequest $request): JsonResponse
    {
        try {
            $input = $this->adapter->fromArray($request->validated());

            $result = $this->usecase->__invoke($input);

            $response = new ResponseJsend($this->adapter->toArray($result));

            return response()
                ->json($response->toArray());
        } catch (GoogleSheetNotConfiguredException $e) {
            $response = new ResponseJsend(
                status: ResponseJsend::STATUS_ERROR,
                message: $e->getMessage(),
                code: $e->getCode(),
            );

            return response()
                ->json($response->toArray(), 400);
        } catch (GoogleSheetReadException $e) {
            $response = new ResponseJsend(
                status: ResponseJsend::STATUS_ERROR,
                message: $e->getMessage(),
                code: $e->getCode(),
            );

            return response()
                ->json($response->toArray(), 500);
        } catch (\Throwable) {
            $response = new ResponseJsend(
                status: ResponseJsend::STATUS_ERROR,
                message: 'An unexpected error occurred',
                code: 500,
            );

            return response()
                ->json($response->toArray(), 500);
        }
    }
}
```

## 9. Implementações proibidas

A IA NÃO DEVE:

- Criar Controllers com múltiplas operações públicas ou métodos auxiliares.
- Implementar regras de negócio, cálculos, filtros de negócio ou decisões de domínio na Controller.
- Acessar diretamente Models Eloquent, Query Builder, repositories, services, APIs externas ou clientes de integração.
- Instanciar diretamente Usecases ou Adapters concretos.
- Adicionar dependências além das interfaces do Usecase e do Adapter ao desenho definido.
- Validar dados manualmente ou utilizar dados não validados.
- Construir DTOs, Entities ou estruturas de saída manualmente.
- Alterar a ordem Adapter → Usecase → Adapter → ResponseJsend.
- Renomear as propriedades `$usecase`, `$adapter` ou as variáveis `$input`, `$result` e `$response`.
- Retornar uma resposta sem passar por `ResponseJsend`.
- Omitir exceptions específicas aplicáveis ou o `catch (\Throwable)` final.
- Agrupar exceptions específicas em um único `catch`, extrair os blocos para helpers ou substituir o tratamento por um Handler global.
- Alterar os textos e códigos padronizados de erro inesperado.
- Criar abstrações adicionais para reduzir a repetição dos blocos de resposta: a repetição estrutural presente nos exemplos é intencional e deve ser preservada.
- Refatorar o desenho oficial com base em preferências pessoais, convenções genéricas do Laravel ou sugestões automáticas de arquitetura.

## 10. Checklist obrigatório de revisão

Antes de considerar uma Controller concluída, a IA DEVE verificar:

- [ ] O arquivo está em `app/Http/Controllers/` e possui o namespace correto.
- [ ] O arquivo declara `strict_types=1`.
- [ ] O nome da classe termina com `Controller` e corresponde ao arquivo.
- [ ] A classe estende `Controller` e possui uma única operação pública em `__invoke`.
- [ ] O construtor possui exclusivamente as interfaces do Usecase e do Adapter, nessa ordem, com `private readonly` e corpo vazio.
- [ ] O método `__invoke` recebe o Form Request específico e retorna `JsonResponse`.
- [ ] A entrada provém exclusivamente de `$request->validated()`.
- [ ] O Adapter realiza `fromArray()` antes da execução do Usecase.
- [ ] O Usecase é executado explicitamente por `->__invoke($input)`.
- [ ] O resultado é convertido pelo Adapter com `toArray()`.
- [ ] Todas as respostas da Controller utilizam `ResponseJsend` e `response()->json()`.
- [ ] As exceptions específicas aplicáveis são tratadas individualmente e antes do `\Throwable`.
- [ ] Os códigos de exception e os status HTTP estão corretamente separados.
- [ ] O último `catch` é exatamente `catch (\Throwable)` e preserva a mensagem e os códigos oficiais.
- [ ] Não existem regras de negócio, acesso direto à infraestrutura ou responsabilidades de outras camadas.
- [ ] O desenho final corresponde aos exemplos oficiais deste documento.

## 11. Documentos relacionados

- `../ARCHITECTURE.md` — organização das camadas e direção das dependências.
- `USECASES.md` — padrão de execução das operações de aplicação.
- `ADAPTERS.md` — padrão de conversão de entrada e saída.
- `INTERFACES.md` — contratos de dependências.
- `REQUESTS.md` — validação e autorização das requisições HTTP.
- `RESPONSES.md` — estrutura das respostas da aplicação.
- `EXCEPTIONS.md` — estrutura, mensagens e códigos das exceptions.
- `PROVIDERS.md` — bindings das interfaces com as implementações.

## 12. Diretriz final aos agentes de IA

O padrão de Controller deste projeto é obrigatório. A IA DEVE reproduzir o desenho apresentado, alterando apenas os elementos específicos da operação e preservando a estrutura de execução e de tratamento de erros.

O princípio DRY não autoriza a remoção da repetição estrutural expressamente estabelecida neste documento. A simplicidade, a previsibilidade e a consistência do código prevalecem sobre abstrações não solicitadas.

Se uma nova operação exigir uma estrutura incompatível com este padrão, a IA DEVE identificar e comunicar a incompatibilidade, sem criar uma exceção arquitetural ou modificar o padrão por conta própria.
