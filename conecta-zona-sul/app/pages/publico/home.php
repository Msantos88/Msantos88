<?php
$padrao = valor_plano('padrao');
$exclusivo = valor_plano('exclusivo');
$nParceiros = (int)val('SELECT COUNT(*) FROM parceiros WHERE ativo = 1');
$nBeneficios = count(beneficios_visiveis());
page_start(['title' => 'Clube de benefícios e indicações', 'layout' => 'public']);
?>
<section class="hero-pub">
  <p class="kicker">Zona Sul de São Paulo</p>
  <h1>Empresários que se <em>indicam</em> e se fortalecem.</h1>
  <p class="lede">O Conecta Zona Sul é um clube de benefícios e indicações entre empresas da região. O WhatsApp e o Instagram continuam sendo os canais. Aqui fica registrado quem entrou, quais benefícios existem, quem usou e quem indicou quem.</p>
  <div class="btns">
    <a class="btn" href="<?= e(url('adesao')) ?>">Quero participar</a>
    <a class="btn ghost" href="<?= e(url('entrar')) ?>">Já sou membro</a>
  </div>
  <?php if ($nParceiros): ?>
  <div class="stats" style="grid-template-columns:repeat(2,1fr)">
    <?= stat_box((string)$nParceiros, 'empresas parceiras') ?>
    <?= stat_box((string)$nBeneficios, 'benefícios ativos') ?>
  </div>
  <?php endif; ?>
</section>

<section class="stack">
  <h2 class="h2">Como funciona</h2>
  <div class="grid2">
    <div class="feat"><span class="av"><?= icon('card') ?></span><div><b>Carteirinha digital</b><p class="muted small">Com QR code, sempre no celular. O parceiro confere em segundos.</p></div></div>
    <div class="feat"><span class="av"><?= icon('ticket') ?></span><div><b>Benefícios com código</b><p class="muted small">Escolha o benefício, gere o código e apresente no balcão. Depois, avalie o atendimento.</p></div></div>
    <div class="feat"><span class="av"><?= icon('send') ?></span><div><b>Indicações que contam</b><p class="muted small">Cada indicação tem acompanhamento até o negócio fechar e rende medalhas de bronze, prata e ouro.</p></div></div>
    <div class="feat"><span class="av"><?= icon('mega') ?></span><div><b>Campanhas do mês</b><p class="muted small">Dia das Mães, Black Friday, Natal: os parceiros entram com um toque.</p></div></div>
  </div>
</section>

<section class="stack">
  <h2 class="h2">Para empresas parceiras</h2>
  <div class="grid2">
    <div class="plan">
      <b>Plano Padrão</b>
      <span class="price"><?= e(brl($padrao)) ?><small class="muted small"> /mês</small></span>
      <p class="muted small">Divulgue seus benefícios, receba indicações e participe das campanhas.</p>
    </div>
    <div class="plan hl">
      <b>Plano Exclusivo</b>
      <span class="price"><?= e(brl($exclusivo)) ?><small class="muted small"> /mês</small></span>
      <p class="muted small">Tudo do Padrão e nenhum concorrente da mesma categoria entra dentro do raio de <?= e(km(raio_km())) ?> km.</p>
    </div>
  </div>
  <p class="muted small">Clientes e equipes das empresas parceiras participam sem mensalidade.</p>
  <a class="btn" href="<?= e(url('adesao')) ?>" style="align-self:flex-start">Pedir adesão</a>
</section>
<?php page_end();
