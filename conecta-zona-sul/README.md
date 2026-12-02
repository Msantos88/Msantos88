# Conecta Zona Sul · sistema web

Clube de benefícios e indicações entre empresários da Zona Sul. O WhatsApp e o Instagram continuam sendo os canais; o sistema registra quem entrou, quais benefícios existem, quem usou e quem indicou quem.

Feito para rodar em **hospedagem compartilhada da Hostinger**: PHP 8.1+ e MySQL/MariaDB, sem Composer, sem Node e sem servidor próprio. Funciona no celular e pode ser instalado na tela inicial como um app (PWA).

Como publicar: [DEPLOY-HOSTINGER.md](DEPLOY-HOSTINGER.md).

| Membro | Carteirinha | Parceiro | Gestão |
|---|---|---|---|
| ![Início](docs/1-inicio.png) | ![Carteirinha](docs/2-carteirinha.png) | ![Parceiro](docs/5-parceiro.png) | ![Painel](docs/7-gestao-painel.png) |

## O que tem nesta versão

**Membro** (empresário, equipe de empresa da rede ou cliente)
- Adesão por formulário, com "quem indicou você" e aceite de uso dos dados (LGPD).
- Carteirinha digital com QR code assinado: o parceiro lê com a câmera e confere se o membro está ativo.
- Catálogo de benefícios com busca, categorias, serviços sob demanda e destaque da campanha do mês.
- Resgate por código (com QR), regras de público e de limite (1 por pessoa, 1 por mês ou sem limite).
- Avaliação do atendimento depois do uso confirmado.
- Indicações com andamento em 3 etapas, medalhas bronze, prata e ouro, e ranking do ano.
- Avisos a cada avanço (indicação contatada, negócio fechado, medalha, benefício confirmado).

**Parceiro** (a empresa do empresário; ele alterna entre Membro e Parceiro no topo)
- Resumo: benefícios usados por mês, indicações recebidas, negócios fechados e nota média.
- Validar código no balcão.
- Cadastrar, editar e pausar benefícios.
- Entrar na campanha do mês com um toque.
- Atualizar o andamento das indicações recebidas.
- Plano Padrão ou Exclusivo, com checagem de concorrente da mesma categoria dentro do raio.

**Gestão**
- Aprovar ou recusar adesões, já vendo se há conflito de exclusividade, e avisar pelo WhatsApp.
- Vagas por região: raio de 3, 5 ou 10 km, mapa por categoria e fila de adesão.
- Campanhas com calendário (Dia das Mães, Black Friday, Natal...), convite pelo sistema e pelo WhatsApp, e registro de quem respondeu no WhatsApp.
- Cobrança: em dia, em atraso e suspenso, registro de pagamento, lembrete pelo WhatsApp e meta de pagantes (76).
- Pessoas: busca, nova senha, bloqueio, acesso de gestão e limpeza dos dados de exemplo.
- Ajustes: valores dos planos, prazos de tolerância e suspensão, categorias e bairros.

### Regras de cobrança

Só as empresas pagam. Cada empresa tem um "pago até". Até X dias depois (tolerância, padrão 7) ela segue em dia; depois fica **em atraso** (aviso para o parceiro e para o empresário). Passados Y dias (padrão 15) fica **suspensa**: os benefícios saem do catálogo, a validação de códigos para e a carteirinha do empresário mostra acesso suspenso. Registrar um pagamento estende o "pago até" em um mês.

### Fica para a próxima versão

- Cobrança automática por Pix ou cartão (Asaas ou Mercado Pago) com baixa automática.
- Avisos automáticos pelo WhatsApp (API oficial) e por e-mail.
- Recuperação de senha por e-mail (hoje a gestão gera uma nova senha).

## Estrutura

```
index.php            entrada única (o .htaccess manda tudo para cá)
.htaccess            HTTPS, URLs limpas e bloqueio de app/, storage/ e config.php
config.example.php   modelo do config.php (banco, endereço, chave de instalação)
app/
  bootstrap.php      sessão segura, cabeçalhos e carregamento
  router.php         mapa de endereços para páginas
  db.php             PDO (MySQL na Hostinger, SQLite para testes)
  schema.php         tabelas, dados básicos (bairros, categorias) e dados de exemplo
  auth.php           login com limite de tentativas, papéis
  domain.php         regras: cobrança, benefícios, medalhas, exclusividade, avisos
  layout.php         cabeçalho, navegação e campos de formulário
  pages/             publico/, membro/, parceiro/, gestao/
assets/              CSS, JS, ícones, manifest e bibliotecas (QR code e Leaflet) locais
```

## Segurança

Senhas com `password_hash`, token CSRF em todos os formulários, consultas preparadas (PDO), saída escapada, sessão com cookie `HttpOnly`/`SameSite`, limite de 6 tentativas de login a cada 15 minutos, e QR da carteirinha assinado com HMAC para não dar para adivinhar números.

## Rodar localmente

```bash
cp config.example.php config.php   # use 'driver' => 'sqlite' para testar sem MySQL
php -S localhost:8000 index.php
```

Abra `http://localhost:8000/instalar`.
