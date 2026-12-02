<?php
$u = require_parceiro();
$p = $u['parceiro'];
$camp = campanha_atual();
$proximas = all('SELECT * FROM campanhas WHERE inicio > ? ORDER BY inicio LIMIT 6', [today()]);
if (is_post()) {
    check_csrf();
    $c = one('SELECT * FROM campanhas WHERE id = ? AND fim >= ?', [input_int('campanha_id'), today()]);
    if ($c) {
        $resp = input('resposta') === 'recusou' ? 'recusou' : 'aceitou';
        $desc = max(0, min(90, input_int('desconto', (int)$c['desconto_sugerido'])));
        q('DELETE FROM campanha_respostas WHERE campanha_id = ? AND parceiro_id = ?', [$c['id'], $p['id']]);
        insert('campanha_respostas', ['campanha_id' => $c['id'], 'parceiro_id' => $p['id'], 'resposta' => $resp, 'desconto' => $resp === 'aceitou' ? $desc : 0, 'respondido_em' => now()]);
        flash($resp === 'aceitou' ? 'Você está na campanha ' . $c['nome'] . ' com ' . $desc . '% de desconto.' : 'Tudo bem, você ficou fora desta campanha.');
    }
    redirect('parceiro/campanhas');
}
$todas = array_filter(array_merge($camp ? [$camp] : [], $proximas));
page_start(['title' => 'Campanhas', 'area' => 'parceiro', 'tab' => 'parceiro/campanhas']);
?>
<h1 class="h1">Campanhas do mês</h1>
<p class="muted">Entre com um toque. Seu desconto aparece em destaque no catálogo durante a campanha.</p>
<?php foreach ($todas as $c): $r = one('SELECT * FROM campanha_respostas WHERE campanha_id = ? AND parceiro_id = ?', [$c['id'], $p['id']]); $ativa = $camp && $c['id'] === $camp['id']; ?>
<section class="card stack">
  <div class="row"><b class="h2"><?= e($c['nome']) ?></b><?= $ativa ? chip('Acontecendo agora', 'ok') : chip('Começa em ' . fmt_date($c['inicio'])) ?></div>
  <p class="muted small"><?= e(fmt_date($c['inicio'])) ?> a <?= e(fmt_date($c['fim'])) ?> · desconto sugerido de <?= (int)$c['desconto_sugerido'] ?>%</p>
  <?php if ($c['mensagem']): ?><p class="bubble"><?= e($c['mensagem']) ?></p><?php endif; ?>
  <?php if ($r): ?>
    <p><?= $r['resposta'] === 'aceitou' ? chip('Você entrou com ' . $r['desconto'] . '%', 'ok') : chip('Você ficou fora', '') ?></p>
  <?php endif; ?>
  <?= form_open('parceiro/campanhas', 'class="row start" style="gap:8px"') ?>
    <input type="hidden" name="campanha_id" value="<?= (int)$c['id'] ?>">
    <label class="field" style="width:120px"><span class="legend">Desconto %</span><input type="number" name="desconto" min="1" max="90" value="<?= (int)($r && $r['resposta'] === 'aceitou' ? $r['desconto'] : $c['desconto_sugerido']) ?>"></label>
    <button class="btn" type="submit" name="resposta" value="aceitou" style="align-self:flex-end"><?= icon('check') ?> <?= $r && $r['resposta'] === 'aceitou' ? 'Atualizar' : 'Quero participar' ?></button>
    <?php if (!$r || $r['resposta'] === 'aceitou'): ?><button class="btn ghost" type="submit" name="resposta" value="recusou" style="align-self:flex-end">Não desta vez</button><?php endif; ?>
  </form>
</section>
<?php endforeach; ?>
<?php if (!$todas): ?><?= empty_state('Nenhuma campanha aberta. Você recebe um aviso quando a gestão lançar a próxima.') ?><?php endif; ?>
<?php page_end();
