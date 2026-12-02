<?php
$u = require_membro();
$lista = all('SELECT r.*, b.titulo, p.nome AS parceiro FROM resgates r JOIN beneficios b ON b.id = r.beneficio_id JOIN parceiros p ON p.id = b.parceiro_id
    WHERE r.membro_id = ? ORDER BY r.criado_em DESC LIMIT 100', [$u['membro']['id']]);
$rot = ['pendente' => ['Aguardando uso', 'warn'], 'confirmado' => ['Confirmado', 'ok'], 'cancelado' => ['Cancelado', '']];
page_start(['title' => 'Meus códigos', 'area' => 'membro', 'tab' => 'beneficios', 'back' => 'carteirinha']);
?>
<h1 class="h1">Meus códigos</h1>
<div class="list">
<?php foreach ($lista as $r): ?>
  <a class="item noav" href="<?= e(url('resgate', ['c' => $r['codigo']])) ?>">
    <span class="t"><b><?= e($r['titulo']) ?></b><span><?= e($r['parceiro']) ?> · <?= e(fmt_date($r['criado_em'])) ?> · <?= e($r['codigo']) ?></span></span>
    <?= chip(...$rot[$r['status']]) ?>
  </a>
<?php endforeach; ?>
<?php if (!$lista): ?><?= empty_state('Você ainda não gerou nenhum código.') ?><?php endif; ?>
</div>
<?php page_end();
