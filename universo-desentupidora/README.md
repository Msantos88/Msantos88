# Universo Desentupidora: site one-page

Site estático (HTML, CSS e JS, sem cookies nem rastreadores) da Universo Desentupidora. O WhatsApp é a conversão principal: o formulário de orçamento monta a mensagem e abre o WhatsApp, sem guardar dados.

## Estrutura

`public_html/` é exatamente o que vai para a pasta `public_html` da Hostinger:

- `index.html`, `404.html`, `robots.txt`, `sitemap.xml`, `site.webmanifest`, ícones e `og-image.jpg`
- `assets/css`, `assets/js`, `assets/img`, `assets/fonts` (Oswald e Barlow hospedadas no próprio site), `assets/video`
- `.htaccess` (versão simplificada que passa no verificador da Hostinger) e `htaccess.txt` com o mesmo conteúdo, de reserva
- `.well-known/security.txt`

## Regras

- CSP restritiva e sem nada inline: nada de `style=""`, `onclick=""` ou `<script>` inline.
- CSS e JS referenciados com `?v=N` para furar o cache; aumente o número quando mudar o arquivo.
- HTTPS pelo botão "Forçar HTTPS" do hPanel.

## Publicar

Envie o conteúdo de `public_html/` (incluindo os arquivos que começam com ponto) para `public_html` na Hostinger.

## Observações

- A imagem da seção "Sem quebra-quebra" (`assets/img/tubulacao.webp`) foi gerada com IA no Canva e é ilustrativa.
- A foto de "Dedetização em comércio" ainda é provisória.
