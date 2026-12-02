<?php
$u = require_membro();
$m = $u['membro'];
$cat = (string)input('cat');
$soCamp = input('camp') === '1';
$camp = campanha_atual();
$campIds = $camp ? array_map('intval', array_column(all("SELECT parceiro_id FROM campanha_respostas WHERE campanha_id = ? AND resposta = 'aceitou'", [$camp['id']]), 'parceiro_id')) : [];
$lista = beneficios_visiveis();
$catsUsadas = [];
foreach ($lista as $b) {
    if ($b['categoria']) $catsUsadas[$b['categoria']] = $b['categoria_tipo'];
}
ksort($catsUsadas);
$lista = array_filter($lista, function ($b) use ($cat, $soCamp, $campIds) {
    if ($soCamp && !in_array((int)$b['parceiro_id'], $campIds, true)) return false;
    if ($cat === 'servicos') return $b['categoria_tipo'] === 'servico';
    if ($cat !== '') return $b['categoria'] === $cat;
    return true;
});
$norm = fn($s) => mb_strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s);
page_start(['title' => 'Benefícios', 'area' => 'membro', 'tab' => 'beneficios']);
?>
<h1 class="h1">Benefícios</h1>
<label class="search"><?= icon('search') ?><input type="search" placeholder="Buscar parceiro ou benefício" data-filter="#benList" aria-label="Buscar"></label>
<nav class="filters" aria-label="Categorias">
  <a href="<?= e(url('beneficios')) ?>" aria-current="<?= $cat === '' && !$soCamp ? 'true' : 'false' ?>">Todos</a>
  <?php if ($camp && $campIds): ?><a href="<?= e(url('beneficios', ['camp' => 1])) ?>" aria-current="<?= $soCamp ? 'true' : 'false' ?>"><?= e($camp['nome']) ?></a><?php endif; ?>
  <?php if (in_array('servico', $catsUsadas, true)): ?><a href="<?= e(url('beneficios', ['cat' => 'servicos'])) ?>" aria-current="<?= $cat === 'servicos' ? 'true' : 'false' ?>">Serviços sob demanda</a><?php endif; ?>
  <?php foreach ($catsUsadas as $c => $tp): if ($tp === 'servico') continue; ?>
    <a href="<?= e(url('beneficios', ['cat' => $c])) ?>" aria-current="<?= $cat === $c ? 'true' : 'false' ?>"><?= e($c) ?></a>
  <?php endforeach; ?>
</nav>
<?php if ($cat === 'servicos'): ?>
  <p class="notice">Empresas sem produto fixo. O benefício é uma condição: consulta ou diagnóstico sem custo, orçamento grátis ou desconto no primeiro contrato.</p>
<?php endif; ?>
<div class="list" id="benList">
<?php foreach ($lista as $b):
    $bloq = !publico_permite($b['publico'], $m['tipo']);
    $promo = in_array((int)$b['parceiro_id'], $campIds, true) ? desconto_campanha((int)$b['parceiro_id']) : null;
    $nota = nota_parceiro((int)$b['parceiro_id']);
?>
  <a class="item" href="<?= e(url('beneficio', ['id' => $b['id']])) ?>" data-search="<?= e($norm($b['titulo'] . ' ' . $b['parceiro'] . ' ' . $b['categoria'] . ' ' . $b['bairro'])) ?>">
    <span class="av"><?= e(initials($b['parceiro'])) ?></span>
    <span class="t">
      <b><?= e($b['titulo']) ?></b>
      <span><?= e($b['parceiro']) ?> · <?= e($b['bairro']) ?><?= $nota['media'] ? ' · ★ ' . e(number_format($nota['media'], 1, ',', '')) : '' ?></span>
      <?php if ($promo || $bloq): ?><span class="chips" style="margin-top:4px">
        <?= $promo ? chip($promo['nome'] . ' +' . $promo['desconto'] . '%', 'brand') : '' ?>
        <?= $bloq ? chip(PUBLICOS[$b['publico']]) : '' ?>
      </span><?php endif; ?>
    </span>
    <span class="selo"><?= e(selo_beneficio($b)) ?></span>
  </a>
<?php endforeach; ?>
  <p class="empty filter-empty" <?= $lista ? 'hidden' : '' ?>>Nenhum benefício encontrado.</p>
</div>
<?php page_end();
