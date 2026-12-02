<?php
$u = require_login();
$lista = all('SELECT * FROM avisos WHERE usuario_id = ? ORDER BY criado_em DESC, id DESC LIMIT 60', [$u['id']]);
q('UPDATE avisos SET lido = 1 WHERE usuario_id = ? AND lido = 0', [$u['id']]);
$area = $u['papel'] === 'gestao' ? 'gestao' : 'membro';
page_start(['title' => 'Avisos', 'area' => $area, 'tab' => '']);
?>
<h1 class="h1">Avisos</h1>
<div class="list">
<?php foreach ($lista as $a): ?>
  <a class="item noav" href="<?= e($a['link'] ? url($a['link']) : '#') ?>" <?= !$a['lido'] ? 'style="background:var(--brand-soft);border-radius:10px;padding-inline:10px"' : '' ?>>
    <span class="t"><span style="color:var(--ink);font-size:14px"><?= e($a['texto']) ?></span><span><?= e(ago($a['criado_em'])) ?></span></span>
    <?= !$a['lido'] ? chip('Novo', 'brand') : '' ?>
  </a>
<?php endforeach; ?>
<?php if (!$lista): ?><?= empty_state('Nenhum aviso por enquanto.') ?><?php endif; ?>
</div>
<?php page_end();
