<?php
$u = require_membro();
$m = $u['membro'];
$sit = situacao_membro($m);
$st = stats_indicacoes((int)$m['id']);
$nivel = nivel_medalha($st);
$resg = (int)val("SELECT COUNT(*) FROM resgates WHERE membro_id = ? AND status = 'confirmado'", [$m['id']]);
$pendentes = all("SELECT r.codigo, b.titulo, p.nome AS parceiro FROM resgates r JOIN beneficios b ON b.id = r.beneficio_id JOIN parceiros p ON p.id = b.parceiro_id
    WHERE r.membro_id = ? AND r.status = 'pendente' ORDER BY r.criado_em DESC LIMIT 3", [$m['id']]);
$avaliar = one("SELECT r.codigo, p.nome AS parceiro FROM resgates r JOIN beneficios b ON b.id = r.beneficio_id JOIN parceiros p ON p.id = b.parceiro_id
    WHERE r.membro_id = ? AND r.status = 'confirmado' AND r.nota IS NULL ORDER BY r.confirmado_em DESC LIMIT 1", [$m['id']]);
$camp = campanha_atual();
$nCamp = $camp ? (int)val("SELECT COUNT(*) FROM campanha_respostas WHERE campanha_id = ? AND resposta = 'aceitou'", [$camp['id']]) : 0;
$novos = array_slice(array_reverse(beneficios_visiveis()), 0, 6);
$primeiro = explode(' ', preg_replace('/\s*\(.*\)$/', '', $u['nome']))[0];

page_start(['title' => 'Início', 'area' => 'membro', 'tab' => 'inicio']);
?>
<section class="stack" style="gap:6px">
  <p class="muted">Olá, <?= e($primeiro) ?></p>
  <h1 class="h1">Seus benefícios na <span style="color:var(--gold-ink)">Zona Sul</span></h1>
</section>

<?php if ($sit === 'atraso'): ?>
  <div class="notice warn"><b>Mensalidade da empresa em atraso.</b> Regularize para manter os benefícios. Depois de <?= (int)setting('dias_suspensao', 15) ?> dias sem pagamento o acesso é suspenso.</div>
<?php elseif ($sit === 'suspenso'): ?>
  <div class="notice bad"><b>Acesso suspenso.</b> A mensalidade da empresa está em aberto. Fale com a gestão para regularizar.</div>
<?php endif; ?>

<?php if ($avaliar): ?>
  <a class="card row" style="text-decoration:none;color:inherit" href="<?= e(url('resgate', ['c' => $avaliar['codigo']])) ?>">
    <span><b>Como foi na <?= e($avaliar['parceiro']) ?>?</b><br><span class="muted small">Avalie o atendimento em um toque.</span></span><?= icon('star') ?>
  </a>
<?php endif; ?>

<?php foreach ($pendentes as $p): ?>
  <a class="card row" style="text-decoration:none;color:inherit" href="<?= e(url('resgate', ['c' => $p['codigo']])) ?>">
    <span><span class="muted small">Código aguardando uso</span><br><b><?= e($p['titulo']) ?></b> <span class="muted small">· <?= e($p['parceiro']) ?></span></span>
    <span class="code" style="font-size:18px"><?= e($p['codigo']) ?></span>
  </a>
<?php endforeach; ?>

<?php if ($camp): ?>
  <a class="card soft stack" style="text-decoration:none;color:inherit" href="<?= e(url('beneficios', ['camp' => 1])) ?>">
    <span class="chip brand" style="align-self:flex-start"><?= icon('mega') ?> Campanha do mês</span>
    <b class="h2"><?= e($camp['nome']) ?></b>
    <span class="muted small"><?= $nCamp ?> parceiro<?= $nCamp === 1 ? '' : 's' ?> com desconto extra até <?= e(fmt_date($camp['fim'])) ?>.</span>
  </a>
<?php endif; ?>

<div class="stats">
  <?= stat_box((string)$resg, 'benefícios usados') ?>
  <?= stat_box((string)$st['total'], 'indicações feitas') ?>
  <?= stat_box((string)$st['fechadas'], 'negócios fechados') ?>
</div>

<a class="card row start" style="text-decoration:none;color:inherit;gap:14px" href="<?= e(url('indicar')) ?>">
  <?php if ($nivel): $md = MEDALHAS[$nivel - 1]; ?>
    <span class="medal sm <?= e($md['chave']) ?>"><?= e(mb_substr($md['nome'], 0, 1)) ?></span>
    <span><b>Medalha <?= e($md['nome']) ?></b><br><span class="muted small"><?= $nivel < 3 ? 'Continue indicando para chegar à ' . e(MEDALHAS[$nivel]['nome']) . '.' : 'Você está no topo. Obrigado por conectar a rede!' ?></span></span>
  <?php else: ?>
    <span class="medal sm none">?</span>
    <span><b>Indique e ganhe medalhas</b><br><?php $fi = MEDALHAS[0]['indicacoes'] - $st['total']; $ff = MEDALHAS[0]['fechadas'] - $st['fechadas']; ?><span class="muted small">Faltam <?= $fi ?> indicaç<?= $fi === 1 ? 'ão' : 'ões' ?> ou <?= $ff ?> negócio<?= $ff === 1 ? '' : 's' ?> fechado<?= $ff === 1 ? '' : 's' ?> para a Bronze.</span></span>
  <?php endif; ?>
</a>

<div class="sect"><h2>Benefícios na rede</h2><a href="<?= e(url('beneficios')) ?>">Ver todos</a></div>
<div class="list">
<?php foreach ($novos as $b): ?>
  <a class="item" href="<?= e(url('beneficio', ['id' => $b['id']])) ?>">
    <span class="av"><?= e(initials($b['parceiro'])) ?></span>
    <span class="t"><b><?= e($b['titulo']) ?></b><span><?= e($b['parceiro']) ?> · <?= e($b['bairro']) ?></span></span>
    <span class="selo"><?= e(selo_beneficio($b)) ?></span>
  </a>
<?php endforeach; ?>
<?php if (!$novos): ?><?= empty_state('Os primeiros benefícios aparecem aqui assim que os parceiros cadastrarem.') ?><?php endif; ?>
</div>
<button type="button" class="btn ghost" data-install hidden><?= icon('plus') ?> Instalar na tela inicial</button>
<?php page_end();
