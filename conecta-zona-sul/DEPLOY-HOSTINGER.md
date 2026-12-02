# Publicar o Conecta Zona Sul na Hostinger (hospedagem compartilhada)

Tempo estimado: 20 minutos. Não precisa de terminal nem de VPS: tudo é feito pelo hPanel.

## O que você precisa

- Um plano de hospedagem compartilhada da Hostinger (Premium, Business ou Cloud).
- Um domínio ou subdomínio. Sugestão: `app.conectazonasul.com.br`.
- PHP 8.1 ou mais novo (o padrão atual da Hostinger já atende).

## 1. Criar o subdomínio

1. hPanel > **Domínios > Subdomínios**.
2. Crie `app` no domínio do clube. A Hostinger cria a pasta, por exemplo `public_html/app`.
3. Em **Segurança > SSL**, confirme que o SSL gratuito está ativo para o subdomínio. O sistema força HTTPS.

> Também dá para usar o domínio principal: basta enviar os arquivos direto para `public_html`.

## 2. Conferir a versão do PHP

hPanel > **Avançado > Configuração do PHP**. Escolha **PHP 8.2** ou **8.3**. As extensões `pdo_mysql` e `mbstring` já vêm ativas.

## 3. Criar o banco de dados

1. hPanel > **Bancos de dados > Gerenciamento**.
2. Crie um banco novo. Anote o **nome do banco**, o **usuário** e a **senha** (a Hostinger coloca um prefixo como `u123456789_`).

## 4. Enviar os arquivos

1. Gere o pacote: baixe a pasta `conecta-zona-sul` do repositório (ou peça o `.zip` pronto).
2. hPanel > **Arquivos > Gerenciador de arquivos** > abra a pasta do subdomínio (`public_html/app`).
3. Envie o `.zip` e use **Extrair**. A pasta deve ficar assim:

```
public_html/app/
  .htaccess
  index.php
  config.example.php
  app/
  assets/
  storage/
```

Confira que o arquivo `.htaccess` foi junto (ele começa com ponto e às vezes fica oculto).

## 5. Criar o config.php

1. No Gerenciador de arquivos, copie `config.example.php` com o nome `config.php`.
2. Edite e preencha:

```php
'db' => [
    'driver' => 'mysql',
    'host' => 'localhost',
    'name' => 'u123456789_conecta',   // nome do banco
    'user' => 'u123456789_conecta',   // usuário do banco
    'pass' => 'a-senha-do-banco',
],
'base_url' => 'https://app.conectazonasul.com.br',
'install_key' => 'um-texto-longo-que-so-voce-sabe',
```

O `config.php` fica protegido pelo `.htaccess`: ninguém consegue abri-lo pelo navegador.

## 6. Instalar

1. Abra `https://app.conectazonasul.com.br/instalar`.
2. Informe a chave de instalação (a mesma do `config.php`), seu nome, e-mail e uma senha de pelo menos 10 caracteres.
3. Marque **Incluir dados de exemplo** se quiser apresentar o sistema ao cliente com parceiros e indicações fictícias. Eles têm e-mail `@exemplo.com` e senha `exemplo123`, e saem com um botão em **Gestão > Pessoas**.
4. Clique em **Instalar**. Você entra direto no painel da gestão.

Depois de instalado, a página `/instalar` só mostra "o sistema já está instalado".

## 7. Primeiros ajustes

- **Gestão > Ajustes**: valores dos planos (hoje R$ 49,90 e R$ 79,90, ainda exemplos), dias de tolerância e de suspensão, meta de pagantes (76) e WhatsApp da gestão.
- **Gestão > Vagas**: raio de exclusividade (3, 5 ou 10 km).
- Divulgue o link `https://app.conectazonasul.com.br/adesao` no Instagram e nos grupos de WhatsApp.

## Atualizar uma nova versão

Envie os arquivos novos por cima, **sem apagar** o `config.php` nem a pasta `storage/`. O banco continua igual.

## Backup

A Hostinger faz backup automático (hPanel > **Arquivos > Backups**). Para uma cópia manual do banco: hPanel > **Bancos de dados > phpMyAdmin** > **Exportar**.

## Problemas comuns

| Sintoma | O que fazer |
|---|---|
| Página em branco ou erro 500 | Confira a versão do PHP (8.1+). Para ver o erro, mude `'debug' => true` no `config.php` e volte para `false` depois. |
| "Não consegui conectar ao banco" | Nome do banco, usuário ou senha errados no `config.php`. |
| Links internos dão erro 404 | O `.htaccess` não foi enviado. Envie de novo. |
| Mapa não aparece | Precisa de internet: o mapa usa o OpenStreetMap. |
| Esqueceram a senha | Gestão > Pessoas > **Nova senha**, e envie pelo WhatsApp. |
