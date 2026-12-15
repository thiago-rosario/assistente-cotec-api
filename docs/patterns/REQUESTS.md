# REQUESTS.md — Padrão de implementação dos Requests

## 1. Objetivo e escopo

Este documento estabelece as diretrizes obrigatórias para agentes de IA e desenvolvedores responsáveis pela criação, manutenção e refatoração dos Requests HTTP do Assistente COTEC API (PHP/Laravel 11).

Aplicar Clean Code, SRP, DIP, DRY, KISS e YAGNI de maneira pragmática. A validação de entrada deve ser explícita, previsível, segura, testável e independente das regras de negócio. Este documento complementa `ARCHITECTURE.md`, `CONTROLLERS.md`, `RESPONSES.md` e `TESTING_GUIDELINES.md`; não altera os contratos de API por conta própria.

**DEVE** indica regra obrigatória; **PODE** indica uso condicionado à necessidade; **NÃO DEVE** indica prática proibida neste contexto.

## 2. Localização e namespace

Todos os Form Requests da aplicação DEVEM residir em `app/Presentation/Http/Requests/` e utilizar o namespace `App\Presentation\Http\Requests` (acrescido de subnamespaces quando houver organização modular já definida).

```text
app/
└── Presentation/
    └── Http/
        └── Requests/
            ├── GoogleSheetRequest.php
            ├── SearchGoogleSheetRequest.php
            └── SearchTechnicalNotebookRequest.php
```

O namespace legado `App\Http\Requests` NÃO DEVE ser utilizado em novos Requests. Na migração, atualizar as referências existentes, sem criar cópias permanentes das classes. Adotar subpastas apenas quando a organização do projeto justificar.

## 3. Responsabilidade e limites arquiteturais

O Request DEVE representar a fronteira de entrada HTTP: extrair, normalizar e validar dados de entrada e, quando aplicável, delegar autorização e encaminhar erros de validação ao mecanismo de resposta da Presentation.

| Permitido | Proibido |
| --- | --- |
| Validar body, query string, parâmetros de rota e arquivos | Executar UseCases ou coordenar operações de negócio |
| Normalizar aliases e formatos de transporte | Implementar invariantes de domínio ou cálculos de negócio |
| Definir obrigatoriedade, tipos e limites de entrada | Persistir dados, abrir transações ou consultar diretamente repositórios/banco |
| Delegar autorização a Gates ou Policies | Implementar lógica de permissão complexa ou contornar autorização |
| Configurar mensagens e respostas HTTP de validação | Consumir Google Sheets, Microsoft Graph ou outras APIs |
| Usar regras de validação declarativas adequadas ao contrato | Construir entidades, executar Jobs ou produzir respostas de sucesso |

As camadas Application e Domain NÃO DEVEM importar FormRequest, Requests concretos, HTTP ou componentes de validação do Laravel. O fluxo esperado é:

```text
HTTP → FormRequest → Controller → Adapter/DTO (quando previsto) → UseCase → Domain
```

O Controller consome os dados validados e os encaminha conforme o contrato da Application. Não passar o objeto Request inteiro para UseCases, entidades ou repositórios. Invariantes de domínio devem continuar protegidas mesmo quando a operação é acionada por CLI, fila ou outra entrada não HTTP.

## 4. Estrutura, nomenclatura e tipagem

- DEVE utilizar `declare(strict_types=1);` imediatamente após a abertura PHP.
- DEVE estender `Illuminate\Foundation\Http\FormRequest`, diretamente ou por uma classe base HTTP já adotada pelo projeto.
- DEVE utilizar nomes em inglês, PascalCase e sufixo `Request`, representando a finalidade da operação (ex.: `SearchTechnicalNotebookRequest`, `StoreTechnicalInspectionReportRequest`).
- DEVE manter uma classe por arquivo, com o mesmo nome da classe.
- DEVE declarar tipos de parâmetros e retornos e PHPDoc de arrays quando necessário, preservando as convenções do projeto.
- DEVE utilizar imports explícitos e remover imports não utilizados.
- NÃO DEVE criar interfaces para Form Requests, métodos vazios sem necessidade, construtores desnecessários ou abstrações genéricas antecipadas.
- DEVE preferir métodos curtos e expressivos; evitar comentários que apenas repetem o código.

Ordem convencional dos métodos, quando aplicáveis:

1. `authorize(): bool`
2. `prepareForValidation(): void` (protected) ou `validationData(): array` (public)
3. `rules(): array`
4. `messages(): array`
5. `attributes(): array`
6. `failedValidation(Validator $validator): void` (protected)

Não implementar todos os métodos por obrigação: apenas `rules()` e, por convenção deste projeto, `authorize()` são exigidos nos Requests concretos novos; outros métodos devem existir somente se necessários. Utilizar os hooks corretos em função da necessidade, sem duplicar normalização.

## 5. Autorização — authorize()

`authorize()` DEVE refletir a estratégia de autorização do endpoint. Retornar `true` somente quando o endpoint for público ou a autorização necessária estiver garantida em middleware, Policy/Gate ou outro limite explícito da aplicação. Autenticação não equivale a autorização.

```php
public function authorize(): bool
{
    return true;
}
```

O exemplo pressupõe proteção de acesso adequada fora do Request ou endpoint público. Quando a autorização ocorrer no próprio Request, delegar à Policy/Gate existente e tratar o usuário ausente de forma segura. Uma negativa deve manter a semântica de HTTP 403; falhas de autenticação devem respeitar o mecanismo de HTTP 401 da API. NÃO retornar `true` indiscriminadamente nem substituir controles existentes durante refatorações.

## 6. Preparação de dados

### 6.1 `validationData()`

PODE ser sobrescrito quando for necessário definir explicitamente as fontes que alimentarão a validação: query parameters, route parameters, aliases ou composição de dados. Para endpoints GET que recebem filtros, preferir `$this->query()` a `$this->all()` quando o contrato aceitar somente query string.

```php
/** @return array<string, mixed> */
public function validationData(): array
{
    return [
        ...$this->query(),
        'term' => $this->query('term', $this->query('q')),
    ];
}
```

O método fornece dados ao validador; não altera automaticamente o conteúdo bruto do Request. O Controller DEVE usar `validated()`/`safe()` para recuperar o valor normalizado. Para este alias, preservar a precedência de `term` não nulo sobre `q`. No Laravel 11, `query()` utiliza o valor padrão quando a chave está ausente ou nula. A presença da chave, usada no remapeamento de erros, é um critério distinto: se `term` estiver presente, o erro permanece em `term`, mesmo quando o valor validado veio de `q`. Confirmar esse comportamento com a versão instalada e os middlewares de normalização.

### 6.2 `prepareForValidation()`

PODE ser utilizado quando houver necessidade real de alterar ou mesclar dados do Request antes de validar (ex.: normalização textual compatível com o contrato). NÃO realizar casts que escondam entradas inválidas, converter arrays arbitrários em strings ou preencher campos obrigatórios silenciosamente. Usar apenas um mecanismo de preparação por transformação, salvo justificativa explícita.

### 6.3 Configurações internas e exemplos legados

`GoogleSheetRequest` e `SearchGoogleSheetRequest` atualmente incluem `spreadsheet_id` e `sheets` provenientes de `config()`. Esses valores são configuração do servidor, não dados do cliente.

- Na migração estrutural, preservar a composição e a precedência das fontes existentes: valores internos e parâmetros de rota devem prevalecer sobre chaves homônimas da entrada, quando essa for a regra atual.
- NÃO permitir que o cliente sobrescreva configuração interna por query string ou body.
- Em novas implementações, NÃO atribuir aos Requests a validação de configuração de integrações. Resolver configurações na composição da aplicação ou na infraestrutura/adapter responsável, conforme a arquitetura existente.
- Ausência de configuração interna é uma falha do servidor, não um erro de entrada do cliente. Sua correção e eventual mudança de resposta HTTP devem ocorrer em refatoração funcional separada, com testes e aprovação do contrato. Não mudar silenciosamente o comportamento legado de 422.
- NÃO criar novos acessos a `config('google_sheets...')` apenas para reproduzir um exemplo legado.

## 7. Regras de validação — rules()

Utilizar regras declarativas, explícitas e coerentes com o contrato do endpoint. Exemplo baseado no Request de pesquisa do caderno técnico:

```php
/** @return array<string, ValidationRule|array<mixed>|string> */
public function rules(): array
{
    return [
        'process' => ['nullable', 'string'],
        'municipality' => ['nullable', 'string'],
        'force' => ['nullable', 'string'],
        'build_status' => ['nullable', 'string'],
        'term' => ['nullable', 'string'],
    ];
}
```

- Preferir arrays de regras (`['required', 'string']`) em vez de strings separadas por `|`.
- Definir obrigatoriedade de modo explícito. `nullable` permite valor nulo; `sometimes` condiciona a validação à presença da chave; `required` exige valor presente e não vazio conforme o Laravel.
- Utilizar limites de tamanho, formato, intervalo, listas permitidas e regras para campos aninhados quando previstos no contrato. Em arrays associativos, delimitar chaves aceitas para evitar transportar dados extras.
- NÃO adicionar regras arbitrárias, valores default ou obrigatoriedade sem respaldo no contrato existente.
- `integer` valida uma representação aceitável de inteiro, mas não garante conversão do tipo PHP. Converter explicitamente na fronteira de mapeamento quando o DTO/UseCase exigir `int`, após validação.
- Regras customizadas devem ser utilizadas apenas quando as declarativas forem insuficientes. Invariantes de negócio permanecem no domínio. A IA não deve introduzir dependência de persistência (incluindo novas regras `exists`/`unique`) sem avaliar a arquitetura e o contrato.
- Validação HTTP não substitui autorização, proteção contra SQL injection, escaping de saída nem restrições de integridade da persistência.

## 8. Mensagens de validação — messages()

Personalizar mensagens somente quando houver ganho de clareza ou exigência do contrato. Manter mensagens existentes e idioma português (Brasil) nas mensagens customizadas da API; utilizar traduções existentes quando aplicáveis.

```php
/** @return array<string, string> */
public function messages(): array
{
    return [
        'search.required' => 'O parâmetro q é obrigatório para busca.',
    ];
}
```

Usar `attributes()` quando for necessário personalizar nomes de atributos sem alterar o contrato de chaves dos erros. Não expor configurações, segredos, stack traces ou detalhes internos em mensagens retornadas ao cliente.

## 9. Falhas de validação — JSend

Para endpoints que seguem o padrão JSend, falhas de entrada DEVEM manter HTTP 422 e o envelope produzido por `ResponseJsend`, com status `fail` e erros em `data`. O formato final é definido pelo helper existente; não inventar campos adicionais.

Preferir o mecanismo centralizado de tratamento de validação se ele já existir e cobrir o contrato. Caso contrário, durante a migração preservar `failedValidation()` nos Requests que já o utilizam. A centralização em handler ou classe base HTTP é uma melhoria possível, não uma obrigação desta migração. Não criar uma classe base apenas por antecipação.

Ao normalizar aliases, preservar as chaves públicas dos erros: `search` deve ser apresentado como `q` em `SearchGoogleSheetRequest`; em `SearchTechnicalNotebookRequest`, `term` deve ser apresentado como `q` apenas se `q` foi enviado e `term` não foi enviado. Não renomear chaves arbitrariamente.

O `GoogleSheetRequest` fornecido não sobrescreve `failedValidation()`. Antes de padronizá-lo, verificar o tratamento global e os testes existentes. Não presumir que ele já produz JSend nem alterar seu contrato silenciosamente.

## 10. Exemplo de referência — SearchTechnicalNotebookRequest

O exemplo a seguir move a classe para Presentation e conserva as regras e o comportamento fornecidos. O import de `ResponseJsend` permanece no namespace atual demonstrado; a mudança de localização do helper, se prevista em `RESPONSES.md`, exige atualização conjunta e verificação do caminho real.

```php
<?php

declare(strict_types=1);

namespace App\Presentation\Http\Requests;

use App\Http\Helper\ResponseJsend;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class SearchTechnicalNotebookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        return [
            ...$this->query(),
            'term' => $this->query('term', $this->query('q')),
        ];
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'process' => ['nullable', 'string'],
            'municipality' => ['nullable', 'string'],
            'force' => ['nullable', 'string'],
            'build_status' => ['nullable', 'string'],
            'term' => ['nullable', 'string'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $errors = $validator->errors()->toArray();

        if (
            array_key_exists('term', $errors)
            && $this->query->has('q')
            && ! $this->query->has('term')
        ) {
            $errors['q'] = $errors['term'];
            unset($errors['term']);
        }

        $response = new ResponseJsend(
            data: $errors,
            status: ResponseJsend::STATUS_FAIL,
        );

        throw new HttpResponseException(
            response()->json($response->toArray(), 422),
        );
    }
}
```

O `authorize()` acima reproduz o exemplo existente; verificar a proteção real da rota antes de reutilizá-lo.

## 11. Consumo dos dados no Controller

Usar injeção do Form Request específico na assinatura do método do Controller. Consumir apenas dados aprovados pelo validador e selecionar as chaves necessárias. Não repetir validação estrutural que já ocorreu no Request.

```php
$validated = $request->validated();
```

Quando for necessário um subconjunto:

```php
$filters = $request->safe()->only([
    'process',
    'municipality',
    'force',
    'build_status',
    'term',
]);
```

O mapeamento para os contratos da Application deve seguir a convenção de Adapter/DTO do projeto. Não utilizar `$request->all()` como argumento de um UseCase, como payload de persistência ou como substituto de `validated()`; o uso em `validationData()` para composição legada é uma situação distinta.

## 12. Refatoração dos Requests existentes

Executar alterações estruturais e funcionais separadamente. Antes de modificar uma classe, localizar seus consumidores e identificar testes, contratos HTTP e regras de autorização.

| Classe | Preservar na migração |
| --- | --- |
| `GoogleSheetRequest` | `spreadsheet_id`, `sheets`, precedência da configuração e tratamento efetivo de falhas atual |
| `SearchGoogleSheetRequest` | Parâmetro de rota `sheetId`, query `q`, normalização para `sheet_id`/`search`, erros em `q` e JSend 422 |
| `SearchTechnicalNotebookRequest` | Filtros opcionais, precedência de `term` não nulo sobre `q`, remapeamento condicional dos erros e JSend 422 |

Sequência obrigatória:

1. Inventariar Requests, consumidores, middleware, autorização e tratamento de exceções.
2. Registrar o comportamento atual por testes quando não estiver coberto.
3. Mover as classes para `app/Presentation/Http/Requests/` e atualizar namespaces.
4. Atualizar imports, referências qualificadas e eventuais registros explícitos.
5. Preservar rotas, parâmetros, regras, mensagens, códigos HTTP e formato de resposta.
6. Verificar que não existem referências obsoletas ao namespace legado e executar análise estática e testes disponíveis.
7. Propor em mudanças separadas a retirada de configurações internas, a centralização de JSend ou alterações de regras.

Não remover classes/integrações por suposição. Não alterar a arquitetura de outros componentes como efeito colateral da migração.

## 13. Testes e critérios de aceitação

Preferir testes Feature que passem pela rota HTTP para verificar o ciclo real do Form Request, incluindo autorização, validação e serialização dos erros. Testes isolados podem complementar regras complexas.

Cobrir conforme o contrato de cada endpoint:

- [ ] Entrada válida chega ao Controller/UseCase com os dados esperados.
- [ ] Campos obrigatórios ausentes, tipos incorretos e limites inválidos são rejeitados.
- [ ] Filtros opcionais ausentes e nulos mantêm o comportamento esperado.
- [ ] `q` isolado, `term` isolado, ambos presentes e `term` nulo respeitam a precedência definida.
- [ ] `q` ou `term` inválido produz a chave pública de erro correta quando rejeitado.
- [ ] Parâmetros de rota prevalecem sobre chaves conflitantes da query quando previsto.
- [ ] Configurações internas não podem ser sobrescritas pelo cliente nos Requests legados.
- [ ] HTTP 422 e JSend `fail` são preservados nos endpoints que adotam esse contrato.
- [ ] Usuário sem autenticação ou autorização recebe a resposta correspondente, quando aplicável.
- [ ] Validação malsucedida não executa o UseCase nem gera efeitos colaterais.
- [ ] Campos não validados não são encaminhados à Application.
- [ ] Nenhuma camada interna depende de Requests ou de FormRequest.
- [ ] Não existem referências obsoletas ao namespace anterior.

## 14. Instruções finais para agentes de IA

Antes de criar ou alterar um Request, ler as diretrizes arquiteturais relacionadas e examinar os contratos e implementações existentes. Não inventar regras de negócio, permissões, namespaces de dependências, formatos de resposta ou campos de entrada. Aplicar a menor alteração coerente com o escopo solicitado.

Ao finalizar, informar arquivos alterados, testes executados, resultados, limitações e mudanças de comportamento, se houver. Não declarar testes aprovados sem executá-los. Em caso de incompatibilidade entre documentos, sinalizar a divergência e preservar o contrato até decisão explícita.

## 15. Referências

- Laravel 11 — Validation / Form Request Validation: https://laravel.com/docs/11.x/validation#form-request-validation
- Laravel 11 — implementação de query()/retrieveItem(): https://github.com/laravel/framework/blob/11.x/src/Illuminate/Http/Concerns/InteractsWithInput.php
- Laravel 11 — API FormRequest: https://api.laravel.com/docs/11.x/Illuminate/Foundation/Http/FormRequest.html
- Robert C. Martin — Single Responsibility Principle: https://blog.cleancoder.com/uncle-bob/2014/05/08/SingleReponsibilityPrinciple.html
- Robert C. Martin — *Clean Code* (2008); *Clean Architecture* (2017).
- Eric Evans — *Domain-Driven Design* (2003/2004).
- Martin Fowler — *Refactoring*, 2ª edição (2018).

As regras de localização, nomenclatura, JSend e migração são convenções específicas deste projeto, não imposições do Laravel ou do DDD.
