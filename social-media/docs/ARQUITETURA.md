# Arquitetura

## Princípios

1. **Monolito modular**, não microsserviços. Um deploy só, módulos com fronteiras claras que podem ser
   separados no futuro. É o que cabe numa pessoa só e numa VPS pequena.
2. **Arquitetura hexagonal**, a mesma da `barbearia/`: domínio puro, portas na aplicação, adaptadores nas bordas.
3. **Multi-tenant desde o primeiro commit.** Transformar sistema de um usuário em SaaS depois é reescrita.
4. **IA atrás de uma porta.** O provedor, o modelo e os prompts são detalhes de adaptador, trocáveis e medidos.
5. **Humano no controle.** Todo conteúdo gerado nasce como `RASCUNHO`.

## Stack recomendada

Mesma stack que você já domina, para ir rápido: **Java 21, Spring Boot 3.5, Spring Data JPA, Flyway, PostgreSQL,
Spring Security**, Docker Compose + Caddy para deploy.

Front-end: **Thymeleaf + HTMX** no MVP (um projeto só, sem build de JS), mantendo a API REST organizada
para trocar por SPA se o produto crescer. **[DECIDIR]** se prefere começar já com React/Next.

Arquivos (logos, prints, PNGs): armazenamento compatível com S3 atrás de uma porta (disco local em dev).
Renderização das artes para PNG: no navegador do usuário (html2canvas, como nas skills) no MVP; Playwright no
servidor quando precisar de geração em lote.

## Domínio

```
Workspace (tenant: o social media ou a agência)
 ├─ Membro (usuário + papel: DONO, SOCIAL_MEDIA)
 ├─ Assinatura / Plano / Uso de créditos de IA
 └─ Cliente (o negócio atendido)
     ├─ KitDeMarca        cores HEX, fonte de título e corpo, logo, estilo de imagem, tom de voz
     ├─ Briefing          respostas do questionário
     ├─ AnaliseDePerfil   notas por área, top 5 ações, resumo para as próximas etapas
     ├─ CalendarioMensal  mês + 16 Posts (tema, objetivo, formato, ideia)
     │   └─ Post          formato: REEL | CARROSSEL | ESTATICO | FIXO
     │       ├─ Copy      slides, frase da arte, roteiro com tempos, legenda
     │       └─ Arte      HTML + PNGs exportados
     └─ Aprovacao         etapa, quem decidiu, resultado, comentário, link público com token
```

### Máquina de estados de cada etapa

```
RASCUNHO → EM_REVISAO → AGUARDANDO_CLIENTE → APROVADO
                │               │
                └── AJUSTES ←───┘
```

Regras no domínio (não no controller): uma etapa só abre se a anterior está `APROVADO`; o cliente só vê itens
`AGUARDANDO_CLIENTE`; reabrir uma etapa aprovada invalida as dependentes (a copy depende do calendário aprovado).

## Módulos e pacotes

```
src/main/java/br/com/<produto>
├── identidade/      login, convites, papéis
├── workspace/       tenant, planos, limites, assinatura
├── clientes/        cadastro do negócio atendido
├── marca/           kit de marca (tokens)
├── briefing/
├── analise/
├── calendario/      calendário mensal e posts
├── copy/
├── artes/
├── aprovacao/       fluxo, links públicos, histórico
├── ia/              porta GeradorDeConteudo + adaptador do provedor, prompts versionados, medição de custo
└── compartilhado/   tenant atual, auditoria, erros, relógio
```

Cada módulo segue `domain/`, `application/` e `adapters/` (web, persistência, externos).

## Multi-tenancy

- Toda tabela de negócio tem `workspace_id`.
- Isolamento por filtro automático no repositório **e** por Row Level Security do PostgreSQL como segunda
  barreira (um esquecimento de filtro não vaza dados de outro tenant).
- O tenant vem do usuário autenticado, nunca de parâmetro da requisição.
- Teste automatizado obrigatório: "usuário do workspace A não lê nada do workspace B" para cada módulo.
- Link público de aprovação: token longo e aleatório, com expiração, escopo de uma etapa e rate limit
  (o `LimitadorDeTaxa` da barbearia pode ser reaproveitado).

## IA

```java
public interface GeradorDeConteudo {
    ResultadoIA gerar(PedidoIA pedido);   // tipo da tarefa, contexto acumulado, tom de voz
}
```

- Os prompts das skills (análise, calendário, copy) viram **templates versionados** no código, com o tom de
  voz padrão como valor inicial editável por workspace.
- Cada chamada registra modelo, tokens e custo por workspace e etapa: base para limites de plano e para saber
  a margem real.
- Contexto encadeado: a copy recebe briefing + resumo da análise + kit de marca + post aprovado, como no fluxo atual.
- Regra herdada das skills: **nunca inventar fatos, preços ou depoimentos** que não estejam no briefing.
  Vale como instrução do prompt e como revisão humana antes de aprovar.
- Adaptador de teste fixo (como o `SimuladorGateway` da barbearia) para rodar tudo sem custo.

## Checklist para ser vendável

- [ ] Cadastro, login, recuperação de senha e convite de membros
- [ ] Isolamento entre workspaces testado
- [ ] Planos, limites e bloqueio gracioso ao atingir o limite
- [ ] Cobrança recorrente (Asaas, Stripe ou Mercado Pago, atrás de uma porta)
- [ ] Página de aprovação do cliente com a marca da agência (white-label)
- [ ] Auditoria: quem aprovou o quê e quando
- [ ] LGPD: termos, política de privacidade, exportação e exclusão de dados
- [ ] Backups automáticos e restauração testada
- [ ] Observabilidade: logs estruturados, métricas, alertas de erro
- [ ] CI com testes, migrações Flyway versionadas, ambientes de homologação e produção
- [ ] Documentação de uso e onboarding guiado

## Reaproveitamento do que você já tem

| Já existe em `barbearia/` | Uso aqui |
|---|---|
| Estrutura hexagonal e testes | Mesmo padrão de pacotes |
| `LimitadorDeTaxa` e `ProtecaoContraAbusoFilter` | Proteção do link público e do login |
| Gateway de pagamento com simulador | Modelo para a porta de cobrança e para a porta de IA |
| Docker Compose + Caddy + guia de VPS | Deploy inicial |
| Flyway | Migrações do novo schema |
