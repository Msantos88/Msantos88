<?php
$u = require_gestao();
$ini = date('Y-m-01 00:00:00');
$parceiros = all('SELECT * FROM parceiros WHERE ativo = 1');
$pagantes = 0; $receita = 0.0; $atraso = 0; $susp = 0;
foreach ($parceiros as $p) {
    $s = situacao_pagamento($p['pago_ate']);
    if ($s === 'suspenso') { $susp++; continue; }
    if ($s === 'atraso') $atraso++;
    $pagantes++;
    $receita += valor_plano($p['plano']);
}
$membros = (int)val("SELECT COUNT(*) FROM membros m JOIN usuarios u ON u.id = m.usuario_id WHERE u.status = 'ativo'");
$pend = (int)val("SELECT COUNT(*) FROM usuarios WHERE status = 'pendente'");
$resgMes = (int)val("SELECT COUNT(*) FROM resgates WHERE status = 'confirmado' AND confirmado_em >= ?", [$ini]);
$indMes = (int)val('SELECT COUNT(*) FROM indicacoes WHERE criado_em >= ?', [$ini]);
$fechMes = (int)val("SELECT COUNT(*) FROM indicacoes WHERE status = 'fechada' AND atualizado_em >= ?", [$ini]);
$meta = max(1, (int)setting('meta_pagantes', 76));
$top = all("SELECT p.nome, COUNT(r.id) AS usos FROM resgates r JOIN beneficios b ON b.id = r.beneficio_id JOIN parceiros p ON p.id = b.parceiro_id
    WHERE r.status = 'confirmado' AND r.confirmado_em >= ? GROUP BY p.id, p.nome ORDER BY usos DESC LIMIT 5", [$ini]);
$ultimas = all('SELECT i.nome, i.status, i.atualizado_em, p.nome AS parceiro FROM indicacoes i JOIN parceiros p ON p.id = i.parceiro_id ORDER BY i.atualizado_em DESC LIMIT 6');
page_start(['title' => 'Painel da gestão', 'area' => 'gestao', 'tab' => 'gestao', 'wide' => true]);
?>
<section class="stack" style="gap:4px"><p class="kicker">Gestão</p><h1 class="h1">Painel do clube</h1></section>
<?php if ($pend): ?>
  <a class="card soft row" style="text-decoration:none;color:inherit" href="<?= e(url('gestao/adesoes')) ?>"><span><b><?= $pend ?> <?= $pend === 1 ? 'adesão' : 'adesões' ?> aguardando aprovação</b><br><span class="muted small">Confira vaga e exclusividade antes de aprovar.</span></span><?= icon('users') ?></a>
<?php endif; ?>
<div class="stats four">
  <?= stat_box((string)count($parceiros), 'empresas parceiras') ?>
  <?= stat_box((string)$membros, 'membros ativos') ?>
  <?= stat_box((string)$resgMes, 'benefícios usados no mês') ?>
  <?= stat_box($indMes . ' / ' . $fechMes, 'indicações / fechadas no mês') ?>
</div>
<div class="grid2">
  <section class="card stack">
    <div class="row"><h2 class="h2">Mensalidades</h2><a class="small" href="<?= e(url('gestao/cobranca')) ?>">Cobrança</a></div>
    <div class="stats" style="grid-template-columns:repeat(2,1fr);border:0;padding:0">
      <?= stat_box(brl($receita), 'receita mensal prevista') ?>
      <?= stat_box($atraso . ' / ' . $susp, 'em atraso / suspensos') ?>
    </div>
    <div class="stack" style="gap:4px">
      <div class="row small"><span>Pagantes para cobrir os custos</span><span><b><?= $pagantes ?></b> de <?= $meta ?></span></div>
      <div class="track"><i style="width:<?= min(100, (int)round($pagantes / $meta * 100)) ?>%;background:var(--brand)"></i></div>
    </div>
  </section>
  <section class="card stack">
    <h2 class="h2">Parceiros mais usados no mês</h2>
    <div class="rows">
      <?php foreach ($top as $t): ?><div class="rowline"><span><?= e($t['nome']) ?></span><b><?= (int)$t['usos'] ?></b></div><?php endforeach; ?>
      <?php if (!$top): ?><?= empty_state('Nenhum benefício usado este mês.') ?><?php endif; ?>
    </div>
  </section>
</div>
<section class="card stack">
  <h2 class="h2">Últimas indicações</h2>
  <div class="rows">
    <?php foreach ($ultimas as $i): ?><div class="rowline"><span class="t"><b><?= e($i['nome']) ?></b><span>para <?= e($i['parceiro']) ?></span></span><span class="muted small"><?= e(STATUS_INDICACAO[$i['status']]) ?> · <?= e(ago($i['atualizado_em'])) ?></span></div><?php endforeach; ?>
    <?php if (!$ultimas): ?><?= empty_state('Nenhuma indicação ainda.') ?><?php endif; ?>
  </div>
</section>
<div class="btns">
  <a class="btn ghost" href="<?= e(url('gestao/pessoas')) ?>"><?= icon('user') ?> Pessoas</a>
  <a class="btn ghost" href="<?= e(url('gestao/config')) ?>"><?= icon('cog') ?> Ajustes do clube</a>
</div>
<?php page_end();
