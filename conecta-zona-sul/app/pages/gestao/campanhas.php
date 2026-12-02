<?php
$g = require_gestao();
const CALENDARIO = [['Dia das Mães', '05-01', '05-12', 10], ['Dia dos Namorados', '06-01', '06-12', 10], ['Dia dos Pais', '08-01', '08-10', 10],
    ['Dia das Crianças', '10-01', '10-12', 10], ['Black Friday', '11-20', '11-30', 20], ['Natal', '12-01', '12-24', 15]];
if (is_post()) {
    check_csrf();
    $acao = input('acao');
    if ($acao === 'criar') {
        $nome = (string)input('nome');
        $ini = (string)input('inicio');
        $fim = (string)input('fim');
        if (mb_strlen($nome) < 3 || !strtotime($ini) || !strtotime($fim) || $fim < $ini) {
            flash('Informe nome, início e fim (o fim não pode ser antes do início).', 'bad');
            keep_old();
        } else {
            insert('campanhas', ['nome' => mb_substr($nome, 0, 100), 'desconto_sugerido' => max(1, min(90, input_int('desconto', 10))), 'inicio' => $ini, 'fim' => $fim,
                'mensagem' => mb_substr((string)input('mensagem'), 0, 400), 'criado_em' => now()]);
            foreach (all('SELECT usuario_id FROM parceiros WHERE ativo = 1 AND usuario_id IS NOT NULL') as $p) {
                avisar((int)$p['usuario_id'], 'Convite: campanha ' . $nome . ' (' . fmt_date($ini) . ' a ' . fmt_date($fim) . '). Entre com um toque.', 'parceiro/campanhas');
            }
            flash('Campanha criada e convite enviado aos parceiros pelo sistema. Use os botões de WhatsApp para reforçar.');
        }
    } elseif ($acao === 'responder') {
        $cid = input_int('campanha_id');
        $pid = input_int('parceiro_id');
        $c = one('SELECT * FROM campanhas WHERE id = ?', [$cid]);
        if ($c && one('SELECT id FROM parceiros WHERE id = ?', [$pid])) {
            $resp = input('resposta') === 'recusou' ? 'recusou' : 'aceitou';
            q('DELETE FROM campanha_respostas WHERE campanha_id = ? AND parceiro_id = ?', [$cid, $pid]);
            insert('campanha_respostas', ['campanha_id' => $cid, 'parceiro_id' => $pid, 'resposta' => $resp, 'desconto' => $resp === 'aceitou' ? (int)$c['desconto_sugerido'] : 0, 'respondido_em' => now()]);
            flash('Resposta registrada.');
        }
    } elseif ($acao === 'excluir') {
        q('DELETE FROM campanhas WHERE id = ?', [input_int('campanha_id')]);
        flash('Campanha excluída.', 'info');
    }
    redirect('gestao/campanhas', ['ver' => input('campanha_id')]);
}
$campanhas = all('SELECT c.*, (SELECT COUNT(*) FROM campanha_respostas r WHERE r.campanha_id = c.id AND r.resposta = \'aceitou\') AS aceitos FROM campanhas c ORDER BY c.inicio DESC LIMIT 30');
$atual = campanha_atual();
$verId = input_int('ver') ?: (int)($atual['id'] ?? ($campanhas[0]['id'] ?? 0));
$ver = $verId ? one('SELECT * FROM campanhas WHERE id = ?', [$verId]) : null;
$parceiros = $ver ? all('SELECT p.id, p.nome, p.whatsapp, r.resposta, r.desconto FROM parceiros p LEFT JOIN campanha_respostas r ON r.parceiro_id = p.id AND r.campanha_id = ? WHERE p.ativo = 1 ORDER BY r.resposta, p.nome', [$ver['id']]) : [];
$ano = date('Y');
$sug = null;
foreach (CALENDARIO as $c) { if ("$ano-{$c[2]}" >= today()) { $sug = $c; break; } }
$sug = $sug ?? CALENDARIO[0];
$anoSug = "$ano-{$sug[2]}" >= today() ? $ano : $ano + 1;
page_start(['title' => 'Campanhas', 'area' => 'gestao', 'tab' => 'gestao/campanhas', 'wide' => true]);
?>
<h1 class="h1">Campanhas do mês</h1>
<p class="muted">O convite chega para cada parceiro no sistema, com aceite em um toque. Quem preferir responder no WhatsApp, você registra aqui.</p>
<div class="grid2">
<?= form_open('gestao/campanhas', 'class="card form"') ?>
  <input type="hidden" name="acao" value="criar">
  <h2 class="h2">Nova campanha</h2>
  <?= field('nome', 'Nome', ['value' => old('nome', $sug[0]), 'required' => true]) ?>
  <div class="fields2">
    <?= field('inicio', 'Início', ['type' => 'date', 'value' => old('inicio', max(today(), "$anoSug-{$sug[1]}")), 'required' => true]) ?>
    <?= field('fim', 'Fim', ['type' => 'date', 'value' => old('fim', "$anoSug-{$sug[2]}"), 'required' => true]) ?>
  </div>
  <?= field('desconto', 'Desconto sugerido (%)', ['type' => 'number', 'value' => old('desconto', (string)$sug[3]), 'attrs' => 'min="1" max="90"']) ?>
  <?= field('mensagem', 'Mensagem do convite', ['type' => 'textarea', 'value' => old('mensagem', 'Campanha ' . $sug[0] . ' no Conecta Zona Sul! Entre com um desconto especial para os membros.'), 'attrs' => 'maxlength="400"']) ?>
  <button class="btn" type="submit"><?= icon('mega') ?> Lançar e convidar parceiros</button>
  <p class="muted small">Calendário: <?= e(implode(', ', array_column(CALENDARIO, 0))) ?>.</p>
</form>
<section class="card stack">
  <h2 class="h2">Campanhas</h2>
  <div class="rows">
  <?php foreach ($campanhas as $c): ?>
    <a class="rowline" style="text-decoration:none;color:inherit<?= (int)$c['id'] === $verId ? ';background:var(--brand-soft);border-radius:10px;padding-inline:10px' : '' ?>" href="<?= e(url('gestao/campanhas', ['ver' => $c['id']])) ?>">
      <span class="t"><b><?= e($c['nome']) ?></b><span><?= e(fmt_date($c['inicio'])) ?> a <?= e(fmt_date($c['fim'])) ?></span></span>
      <span class="small"><?= (int)$c['aceitos'] ?> parceiros<?= $atual && (int)$atual['id'] === (int)$c['id'] ? ' · ' . chip('Agora', 'ok') : '' ?></span>
    </a>
  <?php endforeach; ?>
  <?php if (!$campanhas): ?><?= empty_state('Nenhuma campanha criada.') ?><?php endif; ?>
  </div>
</section>
</div>
<?php if ($ver): $link = absolute_url('parceiro/campanhas'); ?>
<section class="card stack">
  <div class="row"><h2 class="h2">Respostas · <?= e($ver['nome']) ?></h2>
    <?= form_open('gestao/campanhas', 'data-confirm="Excluir esta campanha e as respostas?"') ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="campanha_id" value="<?= (int)$ver['id'] ?>"><button class="btn sm danger">Excluir</button></form></div>
  <div class="rows">
  <?php foreach ($parceiros as $p): $msg = 'Olá! ' . $ver['mensagem'] . ' Responda em um toque: ' . $link; ?>
    <div class="rowline">
      <span class="t"><b><?= e($p['nome']) ?></b><span><?= $p['resposta'] === 'aceitou' ? 'Entrou com ' . (int)$p['desconto'] . '%' : ($p['resposta'] === 'recusou' ? 'Ficou fora' : 'Sem resposta') ?></span></span>
      <?= form_open('gestao/campanhas', 'class="btns"') ?>
        <input type="hidden" name="acao" value="responder"><input type="hidden" name="campanha_id" value="<?= (int)$ver['id'] ?>"><input type="hidden" name="parceiro_id" value="<?= (int)$p['id'] ?>">
        <?php if ($p['resposta'] !== 'aceitou'): ?><button class="btn sm ghost" name="resposta" value="aceitou">Marcar que entrou</button><?php endif; ?>
        <?php if (!$p['resposta']): ?><button class="btn sm ghost" name="resposta" value="recusou">Ficou fora</button><?php endif; ?>
        <?php if (!$p['resposta'] && $p['whatsapp']): ?><a class="btn sm wa" target="_blank" rel="noopener" href="<?= e(wa_link($p['whatsapp'], $msg)) ?>"><?= icon('chat') ?> Convidar</a><?php endif; ?>
      </form>
    </div>
  <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
<?php page_end();
