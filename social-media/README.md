# Plataforma de gestão de social media (nome de trabalho)

Sistema para social medias e pequenas agências conduzirem cada cliente do **briefing até a arte aprovada**,
com a IA como assistente e **aprovações explícitas** entre as etapas. Começa como ferramenta interna do seu
negócio e nasce preparado para ser vendido como SaaS.

> Status: blueprint (nenhum código ainda). Os pontos marcados com **[DECIDIR]** dependem de você.

## 1. A tese: o seu processo já é o produto

O fluxo que você usa hoje com as skills é um pipeline com portões de aprovação:

| Etapa | Pasta atual | O que acontece | Aprovação |
|---|---|---|---|
| 1. Briefing | `01-Briefing` | Cliente responde o questionário do negócio | — |
| 2. Análise de perfil | `02-Análise` | Diagnóstico com notas 0–10 e top 5 ações | Social media |
| 3. ID visual | `03-ID visual` | Tokens da marca: cores HEX, fontes, logo, estilo | Social media |
| 4. Calendário | `04-Calendário` | 16 posts/mês (reels, carrossel, estático) | Social media + **cliente** |
| 5. Copy | `05-Copy` | Slide a slide, roteiros e legendas | Social media + **cliente** |
| 6. Artes | `06-Artes` | HTML 4:5 exportado em PNG 1080x1350 | Social media + **cliente** |

Regra de ouro que vira regra de negócio: **nada vai ao cliente sem aprovação da social media**, e nenhuma
etapa seguinte começa sem a anterior aprovada.

O produto substitui "pastas + chat + status escritos à mão" por um sistema onde:

- cada cliente tem um **pipeline** com status por etapa;
- a IA gera rascunhos usando o contexto acumulado (briefing → análise → marca → calendário);
- o cliente aprova por um **link público** (sem criar conta);
- tudo fica versionado e auditável.

## 2. Para quem vender

**Cliente-alvo sugerido:** social media freelancer ou agência pequena (1–10 pessoas) que atende negócios locais
no Instagram. É exatamente o seu perfil de uso, então você é o usuário-zero.

**[DECIDIR]** Confirmar esse público. Alternativas: vender direto ao dono do negócio (muda o produto: menos
pipeline, mais "assistente de posts") ou a agências maiores (exige equipe, permissões e relatórios).

## 3. Roadmap

**Fase 0: núcleo interno (2–3 semanas).** Usar nos seus clientes reais.
Clientes, pipeline com status e aprovação, upload de arquivos, o briefing como formulário. Sem IA ainda.

**Fase 1: MVP com IA (4–6 semanas).**
Briefing público → análise de perfil, calendário e copy gerados por IA (os prompts das suas skills viram templates) →
link de aprovação para o cliente → ID visual como tokens → geração das artes e exportação em PNG.

**Fase 2: beta fechado (4 semanas).** 5–10 social medias convidados, cobrança manual (PIX), foco em aprender
onde o fluxo trava. Só aqui se decide preço.

**Fase 3: produto vendável.**
Planos e cobrança automática, white-label na página de aprovação (logo e cores da agência), onboarding,
relatório mensal para o cliente, LGPD (termos, exportação e exclusão de dados).

**Depois:** agendamento e publicação via API oficial da Meta, métricas, integração com Canva.

## 4. Modelo de negócio (hipótese a validar no beta)

Cobrança por **assinatura mensal**, com limite de **clientes gerenciados** e de **créditos de IA** por plano
(a IA tem custo variável real; sem limite ela come a margem). Sugestão de três degraus, valores só depois do beta:
Starter (poucos clientes), Pro, Agência (equipe + white-label).

## 5. Riscos que já dá para ver

| Risco | Mitigação |
|---|---|
| Custo da IA por cliente | Créditos por plano, cache de resultados, medir custo por etapa desde a Fase 1 |
| API do Instagram é restrita (revisão de app da Meta) | Fora do MVP; análise por upload de prints, como hoje. Nada de scraping |
| Dados pessoais de clientes dos seus clientes (LGPD) | Minimização, isolamento por tenant, exclusão e exportação |
| Tom de voz fixo nas skills | Tom de voz vira configuração por workspace e por cliente |
| Construir antes de validar | Fase 0 e 2 existem para provar o fluxo com uso real antes de investir em billing |

## 6. Próximos passos

1. Você responde os pontos **[DECIDIR]**.
2. Criamos o esqueleto Spring Boot seguindo `docs/ARQUITETURA.md`.
3. Entregamos a Fase 0 com um cliente real seu como piloto.

Detalhes técnicos: [`docs/ARQUITETURA.md`](docs/ARQUITETURA.md).
