# Barbearia: agendamento com sinal via PIX para quem faltou

Site responsivo (funciona como app no celular, com opção "Adicionar à tela inicial") onde o cliente:

1. escolhe o **serviço** e o **barbeiro**;
2. escolhe o **dia** e um **horário livre**;
3. informa nome, telefone e e-mail;
4. confirma o horário na hora. Clientes marcados pela barbearia (ex.: faltaram) **pagam um sinal via PIX** para
   garantir a reserva, e o restante é pago na barbearia. O sinal também pode valer para todos (`PERCENTUAL_SINAL`).

Quando há sinal, o horário fica **segurado por 30 minutos** aguardando o PIX. Se o pagamento não chegar nesse prazo, a reserva
expira e o horário volta a ficar disponível. A confirmação aparece sozinha na tela assim que o PIX é pago.

A barbearia tem um painel (`/admin.html`) com a agenda do dia, os sinais recebidos, o valor a receber no
balcão, link direto para o WhatsApp do cliente e botões para concluir ou cancelar atendimentos.

| Serviço | Horário | Pagamento PIX | Confirmado |
|---|---|---|---|
| ![](docs/1-servico.png) | ![](docs/2-horario.png) | ![](docs/4-pix.png) | ![](docs/5-confirmado.png) |

![Painel da barbearia](docs/6-admin.png)

## Tecnologias

Java 21 · Spring Boot 3.5 · Spring Data JPA · Flyway · PostgreSQL (H2 em desenvolvimento) · Spring Security ·
HTML/CSS/JS puro (sem build de front-end) · Mercado Pago (PIX)

```
src/main/java/br/com/barbearia
├── domain/                 Agendamento, Servico, Barbeiro, PoliticaDeSinal (regra dos 50%)
├── application/            AgendamentoService (regras), porta GatewayPagamento, repositórios
├── adapters/
│   ├── web/                API REST, webhook do Mercado Pago, painel admin
│   └── payment/            MercadoPagoGateway (real) e SimuladorGateway (desenvolvimento)
└── config/                 Segurança e relógio (fuso America/Sao_Paulo)
```

## Rodando localmente

```bash
cd barbearia
mvn spring-boot:run
```

Abra http://localhost:8080. Painel: http://localhost:8080/admin.html, usuário `admin`. Não existe senha
padrão: se `ADMIN_SENHA` não for definida, uma senha temporária aparece no console ao iniciar
(`ADMIN_SENHA não definida. Senha temporária do painel...`).

Em desenvolvimento o pagamento é **simulado**: na tela do PIX aparece o botão "Simular pagamento", que pede o
login do painel (assim, mesmo com o simulador ligado num servidor público, clientes não conseguem "pagar" de mentira).

Testes: `mvn test`.

## Colocando em produção com Mercado Pago

1. Crie uma aplicação em https://www.mercadopago.com.br/developers/panel e copie o **Access Token**
   (use o de teste `TEST-...` primeiro, depois o de produção `APP_USR-...`). A conta precisa ter uma
   **chave PIX cadastrada**.
2. Em *Webhooks*, cadastre a URL `https://SEU-DOMINIO/api/pagamentos/webhook/mercadopago` com o evento
   **Pagamentos** e copie a **assinatura secreta**.
3. Suba a aplicação com as variáveis:

| Variável | Exemplo |
|---|---|
| `PAGAMENTO_PROVEDOR` | `mercadopago` |
| `MERCADOPAGO_ACCESS_TOKEN` | `APP_USR-...` |
| `MERCADOPAGO_WEBHOOK_SECRET` | assinatura secreta do webhook |
| `MERCADOPAGO_NOTIFICATION_URL` | `https://SEU-DOMINIO/api/pagamentos/webhook/mercadopago` |
| `DATABASE_URL` | `jdbc:postgresql://host:5432/barbearia` |
| `DATABASE_USER` / `DATABASE_PASSWORD` | credenciais do PostgreSQL |
| `ADMIN_USUARIO` / `ADMIN_SENHA` | login do painel (senha com 10+ caracteres) |
| `BARBEARIA_NOME` | `Barbearia Dom Corte` |

```bash
docker build -t barbearia .
docker run -p 8080:8080 --env-file .env barbearia
```

O site precisa estar em **HTTPS**. Passo a passo para a Hostinger (VPS + Docker Compose + HTTPS automático): [DEPLOY-HOSTINGER.md](DEPLOY-HOSTINGER.md).

## Personalização

Em `src/main/resources/application.yml` (seção `barbearia`): percentual do sinal, prazo para pagar,
horário de abertura e fechamento, dias de funcionamento, intervalo da grade, antecedência mínima e quantos
dias à frente é possível agendar. Os serviços, preços e barbeiros iniciais estão em
`src/main/resources/db/migration/V1__estrutura_inicial.sql`. Para mudanças depois de entrar em produção,
crie uma nova migração (`V2__...sql`).

## Avaliações e nota do Google

**Avaliações dos clientes.** Depois que a barbearia marca um atendimento como concluído, o painel mostra o botão
**Pedir avaliação**, que abre o WhatsApp do cliente com o link do agendamento. Nesse link o cliente dá de 1 a 5
estrelas e um comentário. Só quem foi atendido avalia (o link do agendamento é secreto), uma vez por atendimento e
até 30 dias depois. O site mostra a média, as últimas avaliações (com primeiro nome e inicial, nunca o nome completo)
e as respostas da barbearia. No painel dá para responder e ocultar uma avaliação ofensiva.

**Google.** Com `GOOGLE_PLACE_ID` configurado, o site ganha o botão **Avaliar no Google** (gratuito) e o link do mapa.
Quem dá 4 ou 5 estrelas aqui é convidado a avaliar também no Google. Opcionalmente, com `GOOGLE_PLACES_API_KEY`, o site
mostra a nota do Google ao lado da nota dos clientes:

- Crie a chave no Google Cloud com a **Places API (New)** ativada e restrinja a chave a essa API.
- A consulta de nota é cobrada por uso (cerca de 1.000 grátis por mês na faixa usada). `GOOGLE_PLACES_LIMITE_DIARIO`
  (padrão 30) garante que o site nunca passe disso: atingido o limite, a nota do Google some até o dia seguinte.
- `GOOGLE_PLACES_COMENTARIOS=true` mostra também até 5 comentários do Google (faixa mais cara).
- Os termos do Google não permitem guardar a nota no banco nem misturá-la com a nota própria: ela é consultada a cada
  visita e exibida separada, com a atribuição do Google.

| Site | Avaliar | Painel |
|---|---|---|
| ![](docs/7-avaliacoes.png) | ![](docs/8-avaliar.png) | ![](docs/9-admin-avaliacoes.png) |

## Sinal obrigatório para quem faltou

`PERCENTUAL_SINAL` define o sinal padrão via PIX. O padrão é `0`: quem não está marcado agenda sem PIX, a reserva
é confirmada na hora e o cliente paga tudo na barbearia. Use, por exemplo, `50` para cobrar sinal de todos.

No painel, o botão **Não veio** registra a falta e pergunta o percentual que esse cliente passa a pagar nas próximas
reservas (ex.: 50% ou 100%). Também dá para marcar um cliente pelo telefone na seção **Clientes com sinal obrigatório**,
e remover a marcação depois. O cliente é reconhecido pelo telefone (com ou sem 55 e formatação) ou pelo e-mail.
Vale sempre o maior entre o sinal padrão e o do cliente, e a tela do PIX explica ao cliente o motivo.

| Cliente marcado | Painel |
|---|---|
| ![](docs/10-sinal-cliente-marcado.png) | ![](docs/11-admin-clientes-marcados.png) |

## Como o pagamento é garantido

- **Sem horário duplicado:** a reserva trava o barbeiro no banco (`SELECT ... FOR UPDATE`) antes de verificar
  conflitos, então dois clientes nunca pegam o mesmo horário.
- **Webhook não é confiável por si só:** a assinatura `x-signature` é validada e, mesmo assim, o status e o
  valor são sempre conferidos consultando a API do Mercado Pago.
- **Webhook perdido:** a cada minuto, os pagamentos pendentes são consultados no Mercado Pago.
- **PIX pago depois do prazo:** se o horário ainda estiver livre, a reserva é confirmada; se outra pessoa
  já pegou o horário, ela fica como **"Devolver sinal"** no painel.
- O link do agendamento usa um identificador aleatório (UUID) e não mostra telefone nem e-mail.

## Proteções contra abuso

| Proteção | Padrão (`barbearia.seguranca` no `application.yml`) |
|---|---|
| Cada cliente (telefone **ou** e-mail) só segura **1 horário sem pagar** por vez | fixo |
| Reservas criadas por IP | 5 por hora |
| Requisições à API por IP | 120 por minuto |
| Senhas erradas no painel | 10 erros → IP bloqueado por 15 min (a senha certa zera a contagem) |
| Simulador de pagamento | só com login do painel |
| Senha do painel | sem senha padrão; mínimo 10 caracteres; recusa a senha de exemplo |

O IP do cliente vem do cabeçalho `X-Forwarded-For` definido pelo Caddy, e só é aceito quando vem de um proxy
da rede interna: um visitante não consegue trocar de IP falsificando esse cabeçalho. Os limites ficam em
memória, então valem para uma instância da aplicação (o caso do VPS).

## Próximos passos sugeridos

- Política de cancelamento pelo cliente e estorno automático via API do Mercado Pago.
- Lembrete por WhatsApp/e-mail na véspera.
- Cadastro de serviços, barbeiros, folgas e feriados pelo painel.
