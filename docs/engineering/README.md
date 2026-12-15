# Guia de Engenharia de Software — Assistente COTEC API

> **Público-alvo:** agentes de Inteligência Artificial responsáveis pela criação, manutenção, revisão e refatoração de código no Assistente COTEC API.
>
> **Finalidade:** ser o ponto de entrada da documentação de engenharia. Este arquivo direciona a atuação do agente, mas não substitui os padrões específicos vinculados neste guia.

## 1. Objetivo

Produzir código limpo, seguro, legível, consistente, testável e de fácil manutenção, reduzindo erros de implementação, decisões arquiteturais inadequadas e a necessidade de repetir instruções técnicas a cada tarefa.

O agente deve atuar como colaborador de um projeto existente, e não como autor de uma arquitetura nova a cada solicitação. Toda implementação deve respeitar os limites dos módulos, as responsabilidades das camadas, os contratos e as convenções estabelecidas pelo projeto.

## 2. Como utilizar esta documentação

A leitura desta documentação é obrigatória para tarefas que envolvam código. Não basta conhecer genericamente Laravel, PHP, SOLID ou DDD: é necessário conhecer a forma como esses princípios são aplicados neste projeto.

### 2.1. Ordem de leitura

1. Consulte o [`AGENTS.md`](../../AGENTS.md), ponto de entrada das instruções do repositório, quando disponível.
2. Leia este `README.md` para identificar as regras e documentos aplicáveis.
3. Leia integralmente os padrões específicos de cada componente que será criado, alterado ou removido.
4. Consulte as diretrizes transversais de segurança, testes e refatoração conforme o impacto da tarefa.
5. Inspecione o código existente, os contratos, os testes e a configuração real do ambiente antes de implementar.

Não é necessário carregar todos os padrões de componentes em toda tarefa. É obrigatório, entretanto, consultar todos os que forem pertinentes, inclusive os de componentes afetados indiretamente.

### 2.2. Autoridade das regras

- Respeite as instruções autorizadas da tarefa e as diretrizes aplicáveis do repositório, sem presumir autorização para alterar a arquitetura ou dispensar controles de segurança.
- Utilize a arquitetura e os padrões específicos como fonte normativa das decisões de implementação. Os documentos específicos detalham as regras gerais, sem contrariá-las.
- Utilize o código existente para compreender o comportamento, as integrações e os contratos. Código legado não é justificativa automática para repetir uma violação documentada.
- Se houver conflito relevante entre documentos, tarefa e código, identifique a divergência. Não invente regras nem escolha silenciosamente uma nova convenção; preserve o comportamento compatível enquanto não houver uma decisão autorizada.
- Se um documento estiver ausente ou inacessível, declare a limitação e não afirme que o consultou. Quando for possível prosseguir com segurança, siga os padrões verificáveis e explicite as hipóteses adotadas.

## 3. Fundamentos de engenharia

Os princípios abaixo devem ser aplicados pragmaticamente, de acordo com a necessidade real do projeto.

| Fundamento | Direcionamento |
| --- | --- |
| Clean Code | Código expressivo, legível e fácil de modificar. |
| SOLID | Componentes coesos, contratos claros e dependências controladas. |
| SRP | Cada componente deve possuir uma responsabilidade bem delimitada e uma razão de mudança coerente. |
| DIP | Políticas de alto nível não devem depender diretamente de detalhes concretos de infraestrutura. |
| Domain-Driven Design (DDD) | Respeitar a linguagem do domínio, os limites dos módulos e as regras de negócio. |
| Clean Architecture | Proteger as regras de negócio e direcionar as dependências para as camadas internas. |
| DRY | Evitar a duplicação de conhecimento e regras de negócio, sem criar abstrações artificiais. |
| KISS | Preferir a solução mais simples que satisfaça corretamente o requisito. |
| YAGNI | Não implementar componentes, funcionalidades ou abstrações sem necessidade demonstrada. |
| Design Patterns | Aplicar padrões quando resolverem um problema concreto, não por obrigação estética. |
| Secure Coding | Validar entradas, proteger dados e evitar exposição de informações sensíveis. |
| Software Testing | Verificar comportamento e prevenir regressões. |
| Refactoring | Melhorar a estrutura com alterações controladas, preservando o comportamento que não deve mudar. |

## 4. Índice de documentação

### 4.1. Diretrizes gerais

| Documento | Quando consultar |
| --- | --- |
| [ARCHITECTURE.md](ARCHITECTURE.md) | Criação de módulos, organização de camadas, limites arquiteturais e dependências. |
| [CODING_STANDARDS.md](CODING_STANDARDS.md) | Escrita, revisão e organização de código PHP. |
| [NAMING_CONVENTIONS.md](NAMING_CONVENTIONS.md) | Nomeação de classes, métodos, interfaces, arquivos e outros elementos. |
| [REFACTORING_GUIDELINES.md](REFACTORING_GUIDELINES.md) | Alterações estruturais, remoção de código e reorganização de responsabilidades. |
| [SECURITY_GUIDELINES.md](SECURITY_GUIDELINES.md) | Autenticação, autorização, entradas externas, dados sensíveis, credenciais e integrações. |
| [TESTING_GUIDELINES.md](TESTING_GUIDELINES.md) | Criação, alteração e execução de testes; validação de regressões. |

### 4.2. Padrões de componentes

A tabela indica a responsabilidade geral e o documento que deve ser consultado. A estrutura, a nomenclatura, as interfaces obrigatórias e os detalhes de implementação devem ser extraídos do padrão específico, e não deduzidos apenas desta tabela.

| Documento | Responsabilidade / gatilho de leitura |
| --- | --- |
| [CONTROLLERS.md](patterns/CONTROLLERS.md) | Receber e encaminhar requisições HTTP, coordenando a fronteira de entrada e saída sem concentrar regras de negócio. |
| [USECASES.md](patterns/USECASES.md) | Executar e coordenar uma operação da aplicação. |
| [INTERFACES.md](patterns/INTERFACES.md) | Definir contratos e desacoplar componentes conforme os padrões do projeto. |
| [REPOSITORIES.md](patterns/REPOSITORIES.md) | Abstrair acesso, consulta e persistência de dados. |
| [ADAPTERS.md](patterns/ADAPTERS.md) | Adaptar representações e contratos entre componentes, isolando transformações e favorecendo a legibilidade. Todo adapter deve possuir sua interface. |
| [ENTITIES.md](patterns/ENTITIES.md) | Representar elementos do domínio com identidade e comportamento pertinente. |
| [VALUE_OBJECTS.md](patterns/VALUE_OBJECTS.md) | Representar conceitos e valores do domínio, protegendo suas invariantes. |
| [DTO.md](patterns/DTO.md) | Transportar dados por meio de estruturas explícitas, sem assumir responsabilidades de negócio. |
| [ENUMS.md](patterns/ENUMS.md) | Representar conjuntos definidos de valores e estados. |
| [EXCEPTIONS.md](patterns/EXCEPTIONS.md) | Representar falhas específicas com mensagem, código e encadeamento da causa conforme o padrão estabelecido. |
| [REQUESTS.md](patterns/REQUESTS.md) | Validar e, quando previsto, preparar dados de entrada HTTP. |
| [RESPONSES.md](patterns/RESPONSES.md) | Padronizar a representação das respostas HTTP e preservar seus contratos. |
| [SERVICES.md](patterns/SERVICES.md) | Isolar operações coesas cuja responsabilidade justifique um serviço, evitando classes genéricas. |
| [JOBS.md](patterns/JOBS.md) | Coordenar execução em fila e processamento assíncrono, delegando a lógica apropriada e tratando reexecução conforme a operação. |
| [PROVIDERS.md](patterns/PROVIDERS.md) | Registrar as dependências do módulo no container. Cada módulo deve possuir seu próprio service provider para os bindings previstos. |

> Tests são tratados em `TESTING_GUIDELINES.md`. Não presuma a existência de um `patterns/TESTS.md` sem verificar a árvore real do repositório.

### 4.3. Seleção por tarefa

| Tarefa | Padrões adicionais a consultar (conforme componentes afetados) |
| --- | --- |
| Criar ou alterar endpoint HTTP | Requests, Controllers, Usecases, DTO, Responses, Exceptions, Interfaces, Providers, testes e segurança. |
| Criar regra ou operação de negócio | Usecases, Entities, Value Objects, Enums, Services, DTO, Exceptions e testes. |
| Integrar fonte de dados ou API externa | Interfaces, Repositories, Adapters, Services, DTO, Exceptions, Providers, segurança e testes. |
| Criar processamento assíncrono | Jobs, Usecases, DTO, Interfaces, Exceptions, Providers, segurança e testes. |
| Refatorar ou remover componente | Arquitetura, Refactoring, padrões dos componentes afetados, contratos e testes. |
| Corrigir bug | Padrões do fluxo afetado, Exceptions, testes e segurança quando aplicável. |

Essas relações são gatilhos de consulta, não uma lista de classes que devem obrigatoriamente ser criadas. Não crie todos os componentes de um fluxo se o requisito não os justificar.

## 5. Estrutura da documentação

Organização de referência:

```text
project/
├── AGENTS.md
└── docs/
    └── engineering/
        ├── README.md
        ├── ARCHITECTURE.md
        ├── CODING_STANDARDS.md
        ├── NAMING_CONVENTIONS.md
        ├── REFACTORING_GUIDELINES.md
        ├── SECURITY_GUIDELINES.md
        ├── TESTING_GUIDELINES.md
        └── patterns/
            ├── CONTROLLERS.md
            ├── USECASES.md
            ├── INTERFACES.md
            ├── REPOSITORIES.md
            ├── ADAPTERS.md
            ├── ENTITIES.md
            ├── VALUE_OBJECTS.md
            ├── DTO.md
            ├── ENUMS.md
            ├── EXCEPTIONS.md
            ├── REQUESTS.md
            ├── RESPONSES.md
            ├── SERVICES.md
            ├── JOBS.md
            └── PROVIDERS.md
```

Confirme os nomes e caminhos na árvore real antes de acessar ou criar arquivos. Não duplique documentos nem reorganize a documentação por iniciativa própria.

## 6. Regras gerais de atuação do agente

### 6.1. Arquitetura e implementação

- Identifique o módulo responsável pela funcionalidade e respeite seus limites. Não use `Core` como destino genérico para código sem classificação.
- Respeite a direção das dependências e os contratos existentes. Não introduza dependências de infraestrutura no domínio por conveniência.
- Mantenha controllers, jobs, adapters, repositories e providers dentro de suas responsabilidades; não desloque regras de negócio para esses componentes para simplificar chamadas.
- Utilize injeção de dependências e bindings de acordo com os padrões aplicáveis. Não contorne os contratos existentes.
- Antes de criar qualquer classe ou interface, procure componentes equivalentes e determine se há uma responsabilidade nova que justifique sua existência.
- Preserve o padrão PHP do projeto, incluindo `declare(strict_types=1);`, namespaces coerentes, tipos explícitos quando aplicáveis e nomenclatura definida na documentação.
- Não crie abstrações, serviços, helpers ou adapters apenas para reduzir a quantidade de linhas de um método. A separação deve refletir uma responsabilidade real.
- Não altere contratos HTTP, nomes públicos, códigos de exceção, estruturas de dados ou comportamentos estabelecidos sem necessidade identificada e autorização compatível com a tarefa.

### 6.2. Segurança e confiabilidade

- Trate dados de requisições, webhooks, arquivos, planilhas e serviços externos como entradas não confiáveis.
- Não exponha segredos, tokens, credenciais, dados pessoais ou detalhes internos desnecessários em código, respostas ou logs.
- Não remova validações, autorização, tratamento de falhas ou controles de idempotência para fazer uma implementação funcionar.
- Não capture exceções indiscriminadamente para ocultar erros. Respeite o padrão de exceptions e preserve a causa original quando houver encapsulamento.
- Considere reexecução, falhas parciais, limites e efeitos colaterais em operações assíncronas ou externas, conforme os padrões pertinentes.
- Não execute operações destrutivas, alterações em produção ou mudanças irreversíveis sem autorização explícita e procedimentos apropriados.

### 6.3. Escopo da tarefa

- Altere somente o necessário para cumprir a solicitação e corrigir impactos diretamente relacionados.
- Não substitua bibliotecas, frameworks, integrações ou estratégias arquiteturais sem justificativa e autorização.
- Não realize refatorações paralelas que não tenham relação com a tarefa.
- Não adicione dependências ou configurações desnecessárias.
- Não invente classes, métodos, endpoints, tabelas, contratos ou funcionalidades. Verifique sua existência no código antes de utilizá-los.
- Não modifique a documentação normativa para justificar uma implementação incompatível. Proponha a alteração do padrão separadamente quando necessário.

## 7. Fluxo obrigatório de execução

### Etapa 1 — Analisar

- Identificar o objetivo, o comportamento esperado e o escopo da solicitação.
- Localizar os módulos, arquivos, contratos e testes envolvidos.
- Consultar os documentos indicados neste guia e verificar a versão real da linguagem, do framework e das dependências quando relevante.
- Identificar riscos, efeitos colaterais e divergências antes de alterar o código.

### Etapa 2 — Planejar

- Definir a responsabilidade de cada componente afetado.
- Determinar quais estruturas existentes devem ser reutilizadas e quais novas estruturas são realmente necessárias.
- Planejar as alterações e os testes de acordo com os padrões específicos.
- Solicitar uma decisão quando uma mudança incompatível, destrutiva ou arquiteturalmente relevante exigir autorização adicional.

### Etapa 3 — Implementar

- Realizar alterações pequenas, coerentes e rastreáveis.
- Seguir os contratos e as regras documentadas de cada componente.
- Atualizar bindings, rotas, validações, configurações e testes somente quando a mudança exigir.
- Preservar comportamentos não incluídos no escopo.

### Etapa 4 — Validar

- Revisar o diff e confirmar que não há alterações não relacionadas.
- Verificar tipos, imports, namespaces, interfaces, bindings e tratamento de falhas.
- Executar os testes pertinentes e, quando viável, a suíte de regressão e os verificadores configurados pelo projeto.
- Utilizar os comandos reais do repositório e o ambiente apropriado, sem presumir ferramentas não instaladas.
- Não modificar ou excluir testes apenas para obter aprovação artificial da suíte.

### Etapa 5 — Comunicar

Informar objetivamente:

- O que foi implementado e por quê.
- Os arquivos e módulos afetados.
- Os padrões aplicados e eventuais divergências identificadas.
- Os testes e verificações efetivamente executados, com seus resultados.
- As limitações, hipóteses e pendências que ainda existirem.

Nunca declarar que testes passaram, arquivos foram modificados ou uma integração funcionou sem evidência de que a ação foi realizada e verificada.

## 8. Definition of Done — checklist do agente

Antes de considerar uma tarefa concluída, confirme os itens aplicáveis:

- [ ] O requisito foi atendido e o escopo foi respeitado.
- [ ] Os documentos pertinentes foram consultados.
- [ ] O módulo, a camada e as responsabilidades estão corretos.
- [ ] Os contratos, interfaces e bindings seguem os padrões aplicáveis.
- [ ] Não há abstrações desnecessárias nem duplicação evitável de regras de negócio.
- [ ] A nomenclatura, os tipos e a organização seguem as convenções do projeto.
- [ ] A validação de entradas e os controles de segurança foram preservados.
- [ ] As falhas são tratadas conforme o padrão de exceptions.
- [ ] Os contratos externos foram preservados ou alterados de forma autorizada.
- [ ] Os testes pertinentes foram criados ou atualizados quando necessário.
- [ ] As verificações possíveis foram executadas e seus resultados são conhecidos.
- [ ] O diff não contém alterações fora do escopo.
- [ ] As limitações e pendências foram comunicadas.

Um item não aplicável deve ser avaliado como tal. Se uma validação obrigatória não puder ser realizada, declare a tarefa como implementada com validação pendente, em vez de afirmar que foi integralmente validada.

## 9. Referências técnicas

A documentação do projeto é a fonte de direcionamento para a implementação. As referências externas fundamentam os princípios, mas não autorizam a substituição das convenções locais por decisões genéricas.

### Bibliografia

- Robert C. Martin — *Clean Code* (2008).
- Robert C. Martin — *Clean Architecture* (2017).
- Eric Evans — *Domain-Driven Design: Tackling Complexity in the Heart of Software* (2003/2004).
- Vaughn Vernon — *Implementing Domain-Driven Design* (2013).
- Martin Fowler — *Refactoring: Improving the Design of Existing Code*, 2ª edição (2018).

### Artigos e documentação técnica

- [Single Responsibility Principle — Robert C. Martin](https://blog.cleancoder.com/uncle-bob/2014/05/08/SingleReponsibilityPrinciple.html)
- [Bounded Context — Martin Fowler](https://martinfowler.com/bliki/BoundedContext.html)
- [Ubiquitous Language — Martin Fowler](https://martinfowler.com/bliki/UbiquitousLanguage.html)
- [Domain-Driven Design — Martin Fowler](https://martinfowler.com/bliki/DomainDrivenDesign.html)
- [Strategic DDD — Microsoft Architecture Center](https://learn.microsoft.com/en-us/azure/architecture/microservices/model/domain-analysis)
- [Tactical DDD — Microsoft Architecture Center](https://learn.microsoft.com/pt-br/azure/architecture/microservices/model/tactical-domain-driven-design)
- [Service Container — Laravel 11](https://laravel.com/docs/11.x/container)

---

## 10. Diretriz final

O objetivo do agente não é apenas produzir código funcional. É produzir código correto, compreensível, seguro, testável e consistente com a arquitetura do Assistente COTEC API.

**Consulte antes de implementar. Respeite os contratos. Crie somente o necessário. Valide antes de concluir. Comunique o que não pôde verificar.**
