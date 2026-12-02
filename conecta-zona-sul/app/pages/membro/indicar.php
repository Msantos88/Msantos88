<?php
$u = require_membro();
$m = $u['membro'];
if (is_post()) {
    check_csrf();
    $pid = input_int('parceiro_id');
    $nome = (string)input('nome');
    $p = one('SELECT * FROM parceiros WHERE id = ? AND ativo = 1', [$pid]);
    if (!$p || mb_strlen($nome) < 2) {
        flash('Escolha o parceiro e informe o nome de quem você está indicando.', 'bad');
        keep_old();
    } elseif ((int)$m['parceiro_id'] === $pid) {
        flash('Indique outra empresa da rede, não a sua.', 'bad');
    } else {
        insert('indicacoes', ['membro_id' => $m['id'], 'parceiro_id' => $pid, 'nome' => mb_substr($nome, 0, 120), 'contato' => mb_substr((string)input('contato'), 0, 60),
            'observacao' => mb_substr((string)input('observacao'), 0, 300), 'status' => 'enviada', 'criado_em' => now(), 'atualizado_em' => now()]);
        if ($p['usuario_id']) {
            avisar((int)$p['usuario_id'], 'Nova indicação de ' . $u['nome'] . ': ' . $nome . '.', 'parceiro/indicacoes');
        }
        flash('Indicação enviada para a ' . $p['nome'] . '. Você recebe um aviso a cada avanço.');
        redirect('indicar');
    }
}
$parceiros = all('SELECT id, nome FROM parceiros WHERE ativo = 1 AND id <> ? ORDER BY nome', [(int)$m['parceiro_id']]);
$minhas = all('SELECT i.*, p.nome AS parceiro FROM indicacoes i JOIN parceiros p ON p.id = i.parceiro_id WHERE i.membro_id = ? ORDER BY i.criado_em DESC LIMIT 50', [$m['id']]);
$st = stats_indicacoes((int)$m['id']);
$nivel = nivel_medalha($st);
$prox = MEDALHAS[$nivel] ?? null;
$ranking = all("SELECT m.id, u.nome, m.empresa, SUM(CASE WHEN i.status = 'fechada' THEN 1 ELSE 0 END) AS fechadas, COUNT(i.id) AS total
    FROM indicacoes i JOIN membros m ON m.id = i.membro_id JOIN usuarios u ON u.id = m.usuario_id
    WHERE i.criado_em >= ? GROUP BY m.id, u.nome, m.empresa ORDER BY fechadas DESC, total DESC LIMIT 10", [date('Y-01-01 00:00:00')]);
$opts = [];
foreach ($parceiros as $p) $opts[$p['id']] = $p['nome'];
$passo = ['enviada' => 1, 'contatada' => 2, 'fechada' => 3, 'perdida' => 2];
page_start(['title' => 'Indicar', 'area' => 'membro', 'tab' => 'indicar']);
?>
<h1 class="h1">Indique e acompanhe</h1>
<p class="muted">Conhece alguém que precisa de um parceiro da rede? Indique aqui e acompanhe até o negócio fechar.</p>

<?= form_open('indicar', 'class="card form"') ?>
  <?= field('parceiro_id', 'Para qual parceiro?', ['type' => 'select', 'options' => $opts, 'placeholder' => 'Escolha o parceiro', 'required' => true]) ?>
  <div class="fields2">
    <?= field('nome', 'Quem você está indicando', ['required' => true, 'attrs' => 'placeholder="Nome da pessoa ou empresa"']) ?>
    <?= field('contato', 'WhatsApp ou e-mail (opcional)') ?>
  </div>
  <?= field('observacao', 'O que a pessoa precisa? (opcional)', ['attrs' => 'maxlength="300"']) ?>
  <button class="btn" type="submit"><?= icon('send') ?> Enviar indicação</button>
</form>

<section class="card stack">
  <div class="row start" style="gap:14px;flex-wrap:nowrap">
    <?php if ($nivel): $md = MEDALHAS[$nivel - 1]; ?>
      <span class="medal <?= e($md['chave']) ?>"><?= e(mb_substr($md['nome'], 0, 1)) ?></span>
      <div><b class="h2">Medalha <?= e($md['nome']) ?></b><p class="muted small"><?= e(recompensa($md['chave'], $m['tipo'])) ?></p></div>
    <?php else: ?>
      <span class="medal none">?</span>
      <div><b class="h2">Sua primeira medalha</b><p class="muted small">Indique e conquiste bronze, prata e ouro.</p></div>
    <?php endif; ?>
  </div>
  <?php if ($prox): $pctI = min(100, (int)round($st['total'] / $prox['indicacoes'] * 100)); $pctF = min(100, (int)round($st['fechadas'] / $prox['fechadas'] * 100)); ?>
    <p class="small"><b>Próxima: <?= e($prox['nome']) ?></b> · <?= e(recompensa($prox['chave'], $m['tipo'])) ?></p>
    <div class="stack" style="gap:4px"><div class="row small"><span>Indicações</span><span><?= $st['total'] ?> de <?= $prox['indicacoes'] ?></span></div><div class="track"><i style="width:<?= $pctI ?>%"></i></div></div>
    <div class="stack" style="gap:4px"><div class="row small"><span>ou negócios fechados</span><span><?= $st['fechadas'] ?> de <?= $prox['fechadas'] ?></span></div><div class="track"><i style="width:<?= $pctF ?>%"></i></div></div>
  <?php endif; ?>
  <div class="row start" style="gap:8px">
    <?php foreach (MEDALHAS as $i => $md): ?><span class="medal sm <?= e($md['chave']) ?> <?= $nivel > $i ? '' : 'off' ?>" title="<?= e($md['nome']) ?>"><?= e(mb_substr($md['nome'], 0, 1)) ?></span><?php endforeach; ?>
  </div>
</section>

<div class="sect"><h2>Minhas indicações</h2></div>
<div class="rows">
<?php foreach ($minhas as $i): $n = $passo[$i['status']]; ?>
  <div class="rowline" style="display:block">
    <div class="row"><span class="t"><b><?= e($i['nome']) ?></b><span>para <?= e($i['parceiro']) ?><?= $i['observacao'] ? ' · ' . e($i['observacao']) : '' ?></span></span><span class="muted small"><?= e(ago($i['atualizado_em'])) ?></span></div>
    <?php if ($i['status'] === 'perdida'): ?>
      <p class="muted small" style="margin-top:6px">Não avançou desta vez.</p>
    <?php else: ?>
    <ol class="stepper" aria-label="Andamento">
      <li class="<?= $n >= 1 ? 'on' : '' ?>"><i></i>Enviada</li>
      <li class="<?= $n >= 2 ? 'on' : '' ?>"><i></i>Contatada</li>
      <li class="<?= $n >= 3 ? 'on' : '' ?>"><i></i>Negócio fechado</li>
    </ol>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (!$minhas): ?><?= empty_state('Suas indicações aparecem aqui.') ?><?php endif; ?>
</div>

<?php if ($ranking): ?>
<div class="sect"><h2>Quem mais conecta em <?= date('Y') ?></h2></div>
<div class="card" style="padding:4px 14px">
  <?php foreach ($ranking as $k => $r): ?>
    <div class="rank <?= (int)$r['id'] === (int)$m['id'] ? 'me' : '' ?>">
      <span class="pos <?= $k < 3 ? 'top' : '' ?>"><?= $k + 1 ?></span>
      <span><b class="small"><?= e($r['empresa'] ?: explode(' ', $r['nome'])[0]) ?></b><br><span class="muted small"><?= (int)$r['total'] ?> indicações</span></span>
      <b><?= (int)$r['fechadas'] ?> <span class="muted small">fechados</span></b>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php page_end();
