# ARCHITECTURE

## 1. Diretriz arquitetural

A aplicação deve seguir uma arquitetura modular, orientada ao domínio e fundamentada em Domain-Driven Design (DDD), Clean Architecture e no princípio da inversão de dependências (DIP).

Cada módulo deve possuir exatamente quatro camadas arquiteturais:

1. Domain — Domínio.
2. Application — Aplicação.
3. Presentation — Apresentação.
4. Infra — Infraestrutura.

A organização deve ocorrer primeiro por módulo e, dentro de cada módulo, por camada e responsabilidade. Cada módulo deve possuir sua própria estrutura de apresentação, aplicação, domínio e infraestrutura.

Este documento estabelece as fronteiras, as responsabilidades, a localização arquitetural dos componentes e a direção das dependências. Não estabelece padrões de implementação individuais.

## 2. Leitura obrigatória dos patterns

Antes de criar, modificar ou refatorar qualquer componente, o agente de IA deve consultar os documentos existentes em:

```text
/Users/thiago/INOVA/assistente-cotec-api/docs/patterns
```

O caminho equivalente, relativo à raiz do repositório, é `docs/patterns/`. Utilizar o caminho relativo quando o ambiente de execução não possuir o caminho absoluto informado.

O agente deve identificar e ler os patterns aplicáveis aos componentes envolvidos antes de implementar a funcionalidade.

- O `ARCHITECTURE.md` define onde o componente pertence e quais dependências pode estabelecer.
- Os patterns definem como cada componente deve ser construído.
- Uma regra de implementação não deve ser duplicada neste documento.
- A nova organização em quatro camadas é a referência de localização arquitetural. Se um pattern anterior indicar uma localização incompatível com esta arquitetura, identificar a divergência e seguir a nova distribuição de camadas, preservando as regras de implementação compatíveis do pattern.
- Se houver um conflito que ultrapasse a localização dos arquivos ou exija alterar um contrato, não improvisar uma solução nem alterar os patterns silenciosamente. Sinalizar a incompatibilidade para decisão arquitetural.

## 3. Organização modular

Um módulo deve representar uma capacidade coesa do negócio ou uma responsabilidade arquitetural claramente delimitada. Seus limites devem ser determinados pela linguagem e pelas responsabilidades do domínio, e não pela tecnologia de persistência, pelo canal de entrada ou pelo framework.

Cada módulo deve ser proprietário de suas regras, operações, contratos, implementações técnicas e componentes de apresentação.

Não organizar os componentes de negócio em diretórios globais compartilhados por todos os módulos. Não criar Controllers, Requests ou Responses específicos de um módulo fora de sua camada Presentation.

A criação de um módulo não implica a criação de um serviço independente ou a adoção de microserviços. Os módulos compõem uma única aplicação modular.

A estrutura das quatro camadas deve ser preservada. Os subdiretórios e componentes devem ser criados somente quando necessários; a existência de uma categoria arquitetural não obriga a criar classes vazias ou abstrações sem finalidade.

## 4. Estrutura de diretórios

A estrutura abaixo é normativa quanto às quatro camadas e representa a distribuição dos componentes quando necessários. `{Module}` é um marcador para o nome do módulo, não um diretório literal.

```text
app/
└── {Module}/
    ├── Domain/
    │   ├── Entity/
    │   ├── ValueObject/<Concept>ValueObject.php
    │   ├── Repository/
    │   ├── Service/
    │   ├── Enum/
    │   └── Exception/
    ├── Application/
    │   ├── Usecase/
    │   ├── DTO/
    │   ├── Service/
    │   ├── Interfaces/
    │   │   ├── Usecase/
    │   │   ├── Adapter/
    │   │   ├── Service/
    │   │   ├── Mapper/
    │   │   ├── Parser/
    │   │   └── Rule/
    │   ├── Enum/
    │   └── Exception/
    ├── Presentation/
    │   └── Http/
    │       ├── Controllers/
    │       ├── Requests/
    │       └── Responses/
    └── Infra/
        ├── Adapter/
        ├── Repository/
        │   ├── Queries/
        │   └── Commands/
        ├── Service/
        ├── Jobs/
        └── Providers/
```

Os namespaces devem acompanhar a localização dos arquivos conforme o autoload do projeto: `App\{Module}\{Layer}\...`.

Enums, Exceptions, Mappers, Parsers, Rules e Traits devem pertencer à camada responsável pelo comportamento que representam, quando necessários. Não constituem camadas adicionais. A árvore não enumera todas as possíveis categorias internas; a nomenclatura específica deve seguir os patterns compatíveis com esta arquitetura.

Arquivos de bootstrap, configuração, registro global de rotas e migrations podem permanecer nos locais convencionais do framework. Esses arquivos são mecanismos de composição da aplicação, não camadas adicionais dos módulos. Não devem concentrar regras de negócio.

## 5. Domain — Domínio

**Localização:** `app/{Module}/Domain/`

Domain é o núcleo do módulo. Representa os conceitos, comportamentos, invariantes e regras essenciais do negócio, independentemente de como a aplicação é executada ou de onde os dados são armazenados.

Pertencem a esta camada as Entities, Value Objects, serviços estritamente de domínio, contratos de Repository relativos ao domínio e tipos que representam conceitos ou falhas do negócio.

Toda classe de Value Object deve ter o sufixo `ValueObject` e o arquivo deve ter o mesmo nome da classe, como `MonetaryAmountValueObject.php`.

Regras arquiteturais:

- Domain não depende de Application, Presentation ou Infra.
- Domain não depende de HTTP, filas, ORM, banco de dados, clientes externos ou mecanismos do Laravel.
- Domain não deve conter detalhes de transporte, persistência ou serialização específicos de tecnologias externas.
- Regras e invariantes do domínio devem permanecer no domínio, independentemente de quantas operações da aplicação as utilizem.
- Contratos necessários ao domínio devem expressar necessidades do negócio, sem expor detalhes técnicos de implementação.

## 6. Application — Aplicação

**Localização:** `app/{Module}/Application/`

Application coordena a execução das operações disponíveis no módulo. É responsável por organizar o fluxo necessário à realização de uma ação, utilizando o domínio e os contratos de dependências necessários.

Pertencem a esta camada os Usecases, DTOs, serviços de aplicação, interfaces das operações e contratos de dependências técnicas requeridas pela aplicação. Interfaces relacionadas diretamente ao domínio permanecem em Domain.

Regras arquiteturais:

- Application pode depender de Domain e dos componentes internos de Application.
- Application não pode depender de Presentation ou de implementações concretas de Infra.
- Dependências externas necessárias à execução de uma operação devem ser representadas por contratos internos e resolvidas na composição da aplicação.
- Application determina a sequência das operações, mas não deve duplicar invariantes que pertencem ao domínio.
- Application não deve conhecer Requests, Responses, Controllers, SDKs externos ou detalhes de armazenamento e filas.
- O resultado de uma operação deve ser independente do canal de entrada e de sua representação HTTP.

## 7. Presentation — Apresentação

**Localização:** `app/{Module}/Presentation/`

Presentation é a fronteira de comunicação do módulo com seus consumidores. Recebe informações externas, encaminha a operação à camada Application e apresenta o resultado no formato exigido pelo canal de comunicação.

Controllers, Requests e Responses HTTP devem ficar em `Presentation/Http/`, dentro do próprio módulo. Outros mecanismos de apresentação, quando necessários, devem respeitar a mesma separação de responsabilidades.

Regras arquiteturais:

- Presentation depende dos contratos de Application e, quando necessário, dos tipos públicos de Domain, sem contornar as operações da aplicação.
- Presentation não deve executar regras de negócio, acessar diretamente mecanismos de persistência ou coordenar operações que pertencem a Application.
- A validação do formato de entrada pertence à fronteira de apresentação; invariantes do negócio permanecem em Domain e condições da operação em Application.
- Presentation não deve depender de implementações concretas de Infra para executar operações de negócio.
- Detalhes do protocolo de comunicação não devem ultrapassar a fronteira e contaminar as camadas internas.

## 8. Infra — Infraestrutura

**Localização:** `app/{Module}/Infra/`

Infra reúne os detalhes técnicos necessários à execução do módulo. É responsável por implementar contratos internos e conectar a aplicação aos mecanismos externos.

Pertencem a esta camada os Repositories concretos, Queries, Commands, Adapters técnicos, serviços de integração, Jobs e Providers. Os Providers realizam a composição e o registro das dependências do módulo.

Regras arquiteturais:

- Infra pode depender de Application e Domain para implementar seus contratos.
- Infra não deve definir políticas ou invariantes do negócio.
- A persistência, comunicação externa, integração com SDKs e mecanismos técnicos devem permanecer isolados nesta camada.
- A substituição de uma tecnologia externa não deve exigir alterações nas regras internas quando o contrato e o comportamento esperado forem preservados.
- Jobs são mecanismos de execução assíncrona; devem encaminhar a operação à Application, sem criar um fluxo paralelo de regras de negócio.
- A composição de dependências deve ocorrer nos Providers do módulo, e não dentro das classes responsáveis pelas regras de negócio.
- Infra não depende de Presentation para executar suas responsabilidades técnicas.

## 9. Direção das dependências

A direção das dependências deve apontar para as camadas internas. Domain é a camada mais interna; Application depende de Domain; Presentation e Infra são fronteiras externas independentes entre si.

```mermaid
flowchart TD
    P[Presentation] --> A[Application]
    A --> D[Domain]
    I[Infra] --> A
    I --> D
    P --> D
```

As setas representam dependências de código, e não a sequência de execução. A dependência de Presentation sobre Domain é permitida apenas para tipos públicos necessários à fronteira; a execução das operações deve continuar passando pela Application.

| Origem | Domain | Application | Presentation | Infra |
| --- | --- | --- | --- | --- |
| Domain | Permitido | Proibido | Proibido | Proibido |
| Application | Permitido | Permitido | Proibido | Proibido |
| Presentation | Restrito a tipos públicos | Permitido | Permitido | Proibido |
| Infra | Permitido | Permitido | Proibido | Permitido |

A tabela se refere às dependências de código dos componentes do módulo. O bootstrap global pode registrar e conectar as fronteiras da aplicação, sem transferir essa responsabilidade para as camadas internas.

### Inversão de dependências

Quando uma camada interna necessita de um comportamento cuja implementação depende de tecnologia externa, o contrato deve pertencer à camada interna responsável por essa necessidade. A implementação concreta pertence à Infra.

O container realiza a associação entre o contrato e sua implementação. Durante a execução, Application pode utilizar uma implementação de Infra através de uma interface, sem importar ou conhecer sua classe concreta.

É proibido estabelecer dependências circulares, acessar a infraestrutura por atalhos ou utilizar a apresentação como intermediária entre camadas internas.

## 10. Fluxo arquitetural

O fluxo síncrono de uma operação deve respeitar as fronteiras do módulo:

```text
Entrada externa
    ↓
Presentation
    ↓
Application
    ├── Domain: comportamento e regras de negócio
    └── Contratos internos: dependências necessárias
            ↓ resolução pelo container
        Infra: execução técnica
    ↓
Resultado da Application
    ↓
Presentation
    ↓
Saída externa
```

Para operações assíncronas, o mecanismo técnico de execução em Infra aciona o contrato da operação em Application. A operação continua utilizando as mesmas fronteiras internas, independentemente do mecanismo que a iniciou.

O fluxo não exige que todas as operações utilizem todos os componentes ou acessem Infra. Cada operação deve atravessar apenas as fronteiras necessárias à sua responsabilidade, sem violar a direção das dependências.

## 11. Comunicação entre módulos

A comunicação entre módulos deve ocorrer por meio de contratos públicos explícitos, expostos pela Application ou, quando se tratar de conceitos compartilhados intencionalmente, por contratos públicos de Domain. A direção das dependências entre camadas continua válida nas relações entre módulos.

Um módulo não deve acessar diretamente Repositories concretos, Controllers, Jobs, detalhes de armazenamento ou outros componentes internos de outro módulo.

Cada módulo deve preservar a propriedade de suas regras e dados. Componentes compartilhados devem possuir uma responsabilidade coesa e não podem ser utilizados como atalhos para contornar as fronteiras arquiteturais.

Não estabelecer dependências circulares entre módulos. A introdução de dependências compartilhadas deve manter o isolamento e a autonomia de suas responsabilidades.

## 12. Preservação da arquitetura

Antes de definir a localização de um componente, o agente deve identificar o módulo proprietário, a responsabilidade do componente, a camada correspondente e os contratos permitidos entre as camadas.

A criação de arquivos deve seguir a estrutura de quatro camadas. Não criar arquiteturas paralelas, novas camadas, diretórios globais de componentes de negócio ou dependências incompatíveis como alternativa à estrutura definida neste documento.

A separação de responsabilidades (SRP), a inversão de dependências (DIP), a coesão modular e o isolamento do domínio devem orientar as decisões arquiteturais. A arquitetura não exige abstrações sem necessidade nem a criação indiscriminada de componentes.

A estrutura existente que ainda não esteja organizada conforme este documento deve ser adequada de forma controlada, dentro do escopo autorizado. A nova arquitetura não constitui autorização para migrar indiscriminadamente arquivos ou alterar contratos públicos.

Qualquer alteração nas quatro camadas, em suas responsabilidades ou na direção de suas dependências exige uma decisão arquitetural explícita.
