# Service Providers

## 1. Objetivo

Estabelecer o padrão de criação e manutenção dos Service Providers dos módulos da aplicação, centralizando o registro das dependências no Service Container do Laravel.

O Service Provider de um módulo atua como ponto de composição das suas dependências. Sua responsabilidade é associar os contratos às respectivas implementações concretas, sem executar regras de negócio.

## 2. Localização e nomenclatura

Cada módulo deve possuir seu próprio Service Provider, localizado na camada de infraestrutura.

```text
app/
└── BuildPanel/
    └── Infra/
        └── Providers/
            └── BuildPanelServiceProvider.php
```

Padrão de nomenclatura: `<ModuleName>ServiceProvider`.

Padrão de namespace: `App\<ModuleName>\Infra\Providers`.

## 3. Regras obrigatórias

- Utilizar `declare(strict_types=1);`.
- Estender `Illuminate\Support\ServiceProvider`.
- Declarar o método `public function register(): void`.
- Registrar os vínculos de dependência exclusivamente no método `register()`.
- Utilizar `$this->app->bind(Interface::class, Implementation::class)` como padrão para vincular interfaces às implementações concretas.
- Utilizar referências `::class`, com imports explícitos e sem imports não utilizados.
- Registrar as interfaces que necessitam de resolução pelo container, respeitando a responsabilidade de cada módulo e os contratos compartilhados cuja implementação pertence a ele.
- Garantir que a classe concreta implemente a interface registrada.
- Manter os bindings existentes atualizados quando uma implementação ou contrato for alterado ou removido.
- Não duplicar bindings em providers diferentes, salvo configuração intencional e justificada de resolução contextual.
- Utilizar `singleton()` ou `scoped()` somente quando houver necessidade comprovada de um ciclo de vida diferente do padrão.
- Não declarar um método `boot()` vazio ou sem necessidade. Os providers descritos neste documento são destinados aos bindings dos módulos.

## 4. Responsabilidades proibidas

O agente de IA não deve utilizar o Service Provider para:

- Executar regras de negócio, casos de uso ou validações de domínio.
- Realizar consultas ao banco de dados ou chamadas a APIs externas durante o registro.
- Processar requisições, mensagens ou respostas HTTP.
- Registrar dependências pertencentes a outros módulos sem que o módulo seja responsável pela respectiva implementação.
- Criar interfaces, classes auxiliares ou abstrações apenas para organizar os bindings.
- Registrar bindings em controllers, use cases, entidades ou serviços de negócio.

## 5. Exemplo de implementação

Exemplo reduzido baseado no módulo `BuildPanel`. Os demais contratos do módulo devem ser registrados conforme a necessidade real de resolução pelo container.

```php
<?php

declare(strict_types=1);

namespace App\BuildPanel\Infra\Providers;

use App\BuildPanel\Application\Interfaces\Adapter\SearchTechnicalNotebookAdapterInterface;
use App\BuildPanel\Application\Interfaces\Mapper\TechnicalNotebookSheetMapperInterface;
use App\BuildPanel\Application\Interfaces\Usecase\SearchTechnicalNotebookUsecaseInterface;
use App\BuildPanel\Application\Usecase\SearchTechnicalNotebookUsecase;
use App\BuildPanel\Domain\Repository\TechnicalNotebookRepositoryInterface;
use App\BuildPanel\Infra\Adapter\SearchTechnicalNotebookAdapter;
use App\BuildPanel\Infra\Mapper\TechnicalNotebookSheetMapper;
use App\BuildPanel\Infra\Repository\Gateway\TechnicalNotebookGoogleSheetGatewayRepository;
use Illuminate\Support\ServiceProvider;

class BuildPanelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SearchTechnicalNotebookAdapterInterface::class, SearchTechnicalNotebookAdapter::class);
        $this->app->bind(SearchTechnicalNotebookUsecaseInterface::class, SearchTechnicalNotebookUsecase::class);
        $this->app->bind(TechnicalNotebookSheetMapperInterface::class, TechnicalNotebookSheetMapper::class);
        $this->app->bind(TechnicalNotebookRepositoryInterface::class, TechnicalNotebookGoogleSheetGatewayRepository::class);
    }
}
```

## 6. Registro do Service Provider

Na estrutura padrão do Laravel 11, todo novo Service Provider deve ser registrado em `bootstrap/providers.php`.

Adicionar a classe do módulo ao array existente, preservando os demais providers registrados:

```php
App\BuildPanel\Infra\Providers\BuildPanelServiceProvider::class,
```

Caso a aplicação utilize uma estrutura de bootstrap personalizada, verificar o mecanismo de registro existente antes de alterá-lo.

## 7. Checklist de implementação

Antes de concluir uma implementação ou refatoração, o agente de IA deve verificar:

- [ ] O módulo possui seu próprio Service Provider na camada `Infra/Providers`.
- [ ] Todos os contratos que precisam de binding possuem uma configuração válida no container.
- [ ] As implementações concretas respeitam seus contratos.
- [ ] Não existem imports não utilizados, bindings obsoletos ou registros conflitantes.
- [ ] O provider está registrado no mecanismo de bootstrap da aplicação.
- [ ] O método `register()` contém apenas configuração de dependências.
- [ ] As dependências adicionadas ou alteradas podem ser resolvidas pelo Service Container, conforme os testes aplicáveis.

## 8. Fundamentação técnica

- SRP — responsabilidade de composição e registro das dependências do módulo.
- DIP — associação dos contratos às implementações no ponto de composição, sem acoplar as camadas internas à infraestrutura.
- KISS — registros diretos, explícitos e sem abstrações desnecessárias.

Referências:

- [Laravel 11 — Service Providers](https://laravel.com/docs/11.x/providers)
- [Laravel 11 — Service Container](https://laravel.com/docs/11.x/container)
