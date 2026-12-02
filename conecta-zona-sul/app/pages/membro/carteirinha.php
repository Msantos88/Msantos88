<?php
$u = require_membro();
$m = $u['membro'];
$sit = situacao_membro($m);
$rot = $sit === 'suspenso' ? ['Acesso suspenso', 'bad'] : ($sit === 'atraso' ? ['Mensalidade em atraso', 'warn'] : ['Membro ativo', '']);
$desde = $u['criado_em'];
page_start(['title' => 'Carteirinha', 'area' => 'membro', 'tab' => 'carteirinha']);
?>
<h1 class="h1">Carteirinha digital</h1>
<section class="idcard" aria-label="Carteirinha de membro">
  <div class="row"><span class="brand"><?= logo_svg() ?><span class="wm"><b>CONECTA</b><small>ZONA SUL</small></span></span><span class="status-pill <?= e($rot[1]) ?>"><?= e($rot[0]) ?></span></div>
  <div class="idbody">
    <div>
      <p class="idlabel">Membro</p>
      <p class="idname"><?= e($u['nome']) ?></p>
      <p class="idlabel"><?= e(TIPOS_MEMBRO[$m['tipo']] ?? '') ?></p>
      <p><?= e($m['empresa'] ?: $m['bairro']) ?></p>
    </div>
    <div class="qrbox" data-qr="<?= e(link_verificacao((string)$m['numero'])) ?>" data-qr-label="QR da carteirinha"></div>
  </div>
  <div class="idfoot"><span>Nº <?= e($m['numero']) ?></span><span>Desde <?= e(date('m/Y', strtotime($desde))) ?></span></div>
</section>
<p class="muted small center">O parceiro lê o QR com a câmera do celular e confere na hora se você é membro ativo. A carteirinha abre mesmo com internet fraca depois da primeira vez.</p>
<div class="btns" style="justify-content:center">
  <a class="btn ghost" href="<?= e(url('resgates')) ?>"><?= icon('ticket') ?> Meus códigos</a>
  <button type="button" class="btn ghost" data-install hidden><?= icon('plus') ?> Instalar na tela inicial</button>
</div>
<?php page_end();
