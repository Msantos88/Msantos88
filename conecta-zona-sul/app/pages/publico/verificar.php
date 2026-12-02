<?php
$n = strtoupper((string)input('n'));
$s = (string)input('s');
$m = null;
if ($n !== '' && hash_equals(assinatura_membro($n), $s)) {
    $m = one('SELECT m.*, u.nome, u.status FROM membros m JOIN usuarios u ON u.id = m.usuario_id WHERE m.numero = ?', [$n]);
}
$viewer = current_user();
$podeVerTudo = $viewer && ($viewer['papel'] === 'gestao' || $viewer['parceiro']);
page_start(['title' => 'Verificar carteirinha', 'layout' => 'public']);
?>
<section class="card stack center" style="max-width:460px;width:100%;margin:24px auto 0">
<?php if (!$m || $m['status'] !== 'ativo'): ?>
  <span class="okmark" style="background:var(--bad-soft);color:var(--bad)">!</span>
  <h1 class="h1">Carteirinha não encontrada</h1>
  <p class="muted">Este QR code não corresponde a um membro ativo do Conecta Zona Sul.</p>
<?php else: $sit = situacao_membro($m); ?>
  <span class="okmark" <?= $sit === 'suspenso' ? 'style="background:var(--bad-soft);color:var(--bad)"' : '' ?>><?= icon('check') ?></span>
  <p class="kicker">Carteirinha <?= e($m['numero']) ?></p>
  <h1 class="h1"><?= e($podeVerTudo ? $m['nome'] : explode(' ', $m['nome'])[0]) ?></h1>
  <p><?= e(TIPOS_MEMBRO[$m['tipo']] ?? '') ?><?= $podeVerTudo && $m['empresa'] ? ' · ' . e($m['empresa']) : '' ?></p>
  <?= $sit === 'suspenso' ? chip('Acesso suspenso', 'bad') : chip('Membro ativo', 'ok') ?>
  <?php if ($viewer && $viewer['parceiro']): ?>
    <a class="btn" href="<?= e(url('parceiro/validar')) ?>">Validar um código de benefício</a>
  <?php endif; ?>
<?php endif; ?>
</section>
<?php page_end();
