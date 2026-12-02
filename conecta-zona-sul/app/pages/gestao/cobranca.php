<?php
$g = require_gestao();
if (is_post()) {
    check_csrf();
    $pid = input_int('parceiro_id');
    $p = one('SELECT * FROM parceiros WHERE id = ? AND ativo = 1', [$pid]);
    if ($p) {
        $valor = (float)str_replace(',', '.', (string)input('valor', (string)valor_plano($p['plano'])));
        $data = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)input('pago_em')) ? (string)input('pago_em') : today();
        $forma = in_array(input('forma'), ['pix', 'dinheiro', 'cartao', 'boleto', 'transferencia'], true) ? (string)input('forma') : 'pix';
        registrar_pagamento($pid, $valor, $forma, $data, (int)$g['id']);
        flash('Pagamento de ' . $p['nome'] . ' registrado.');
    }
    redirect('gestao/cobranca', ['f' => input('f')]);
}
$f = (string)input('f');
$lista = all('SELECT p.*, c.nome AS categoria, u.telefone FROM parceiros p LEFT JOIN categorias c ON c.id = p.categoria_id LEFT JOIN usuarios u ON u.id = p.usuario_id WHERE p.ativo = 1 ORDER BY p.nome');
$cont = ['em_dia' => 0, 'atraso' => 0, 'suspenso' => 0];
foreach ($lista as &$p) {
    $p['sit'] = situacao_pagamento($p['pago_ate']);
    $cont[$p['sit']]++;
}
unset($p);
$ordem = ['suspenso' => 0, 'atraso' => 1, 'em_dia' => 2];
usort($lista, fn($a, $b) => [$ordem[$a['sit']], $a['pago_ate']] <=> [$ordem[$b['sit']], $b['pago_ate']]);
if (isset($cont[$f])) $lista = array_filter($lista, fn($p) => $p['sit'] === $f);
$recebido = (float)val('SELECT COALESCE(SUM(valor),0) FROM pagamentos WHERE pago_em >= ?', [date('Y-m-01')]);
$ultimos = all('SELECT g.*, p.nome FROM pagamentos g JOIN parceiros p ON p.id = g.parceiro_id ORDER BY g.criado_em DESC LIMIT 8');
page_start(['title' => 'Cobrança', 'area' => 'gestao', 'tab' => 'gestao/cobranca', 'wide' => true]);
?>
<h1 class="h1">Cobrança</h1>
<p class="muted">Só as empresas pagam. Até <?= (int)setting('dias_tolerancia', 7) ?> dias após o vencimento a empresa segue em dia; depois fica em atraso e, passados <?= (int)setting('dias_suspensao', 15) ?> dias, é suspensa: benefícios saem do catálogo e a validação para. <a href="<?= e(url('gestao/config')) ?>">Mudar prazos</a></p>
<div class="stats four">
  <?= stat_box((string)$cont['em_dia'], 'em dia') ?>
  <?= stat_box((string)$cont['atraso'], 'em atraso') ?>
  <?= stat_box((string)$cont['suspenso'], 'suspensos') ?>
  <?= stat_box(brl($recebido), 'recebido este mês') ?>
</div>
<nav class="filters">
  <a href="<?= e(url('gestao/cobranca')) ?>" aria-current="<?= $f === '' ? 'true' : 'false' ?>">Todos</a>
  <?php foreach (SITUACOES as $k => [$t]): ?><a href="<?= e(url('gestao/cobranca', ['f' => $k])) ?>" aria-current="<?= $f === $k ? 'true' : 'false' ?>"><?= e($t) ?></a><?php endforeach; ?>
</nav>
<div class="rows">
<?php foreach ($lista as $p): $valor = valor_plano($p['plano']); $dias = dias_vencido($p['pago_ate']); $tel = $p['whatsapp'] ?: $p['telefone']; ?>
  <div class="rowline">
    <span class="t">
      <b><?= e($p['nome']) ?></b>
      <span><?= $p['plano'] === 'exclusivo' ? 'Exclusivo' : 'Padrão' ?> · <?= e(brl($valor)) ?> · pago até <?= e(fmt_date($p['pago_ate'])) ?><?= $dias ? ' · vencido há ' . $dias . ' dia' . ($dias > 1 ? 's' : '') : '' ?></span>
      <span><?= chip_situacao($p['sit']) ?></span>
    </span>
    <div class="btns" style="align-items:flex-start">
      <?php if ($p['sit'] !== 'em_dia' && $tel): ?>
        <a class="btn sm wa" target="_blank" rel="noopener" href="<?= e(wa_link($tel, 'Olá! Aqui é da gestão do Conecta Zona Sul. A mensalidade da ' . $p['nome'] . ' (' . brl($valor) . ') venceu em ' . fmt_date($p['pago_ate']) . '. Pode regularizar para manter os benefícios ativos?')) ?>"><?= icon('chat') ?> Lembrar</a>
      <?php endif; ?>
      <details class="pay">
        <summary class="btn sm">Registrar pagamento</summary>
        <?= form_open('gestao/cobranca') ?>
          <input type="hidden" name="parceiro_id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="f" value="<?= e($f) ?>">
          <input type="text" inputmode="decimal" name="valor" value="<?= e(number_format($valor, 2, ',', '')) ?>" aria-label="Valor" style="width:84px;min-height:38px;border:1px solid var(--line);border-radius:10px;padding:0 8px">
          <select name="forma" aria-label="Forma" style="min-height:38px;border:1px solid var(--line);border-radius:10px;padding:0 6px;background:#fff"><option value="pix">Pix</option><option value="dinheiro">Dinheiro</option><option value="cartao">Cartão</option><option value="boleto">Boleto</option><option value="transferencia">Transferência</option></select>
          <input type="date" name="pago_em" value="<?= e(today()) ?>" aria-label="Data do pagamento" style="min-height:38px;border:1px solid var(--line);border-radius:10px;padding:0 6px">
          <button class="btn sm" type="submit">Confirmar</button>
        </form>
      </details>
    </div>
  </div>
<?php endforeach; ?>
<?php if (!$lista): ?><?= empty_state('Nenhuma empresa nesta situação.') ?><?php endif; ?>
</div>
<?php if ($ultimos): ?>
<section class="card stack">
  <h2 class="h2">Últimos pagamentos registrados</h2>
  <div class="table-wrap"><table class="tbl"><thead><tr><th>Empresa</th><th>Data</th><th>Forma</th><th class="num">Valor</th></tr></thead><tbody>
  <?php foreach ($ultimos as $x): ?><tr><td><?= e($x['nome']) ?></td><td><?= e(fmt_date($x['pago_em'])) ?></td><td><?= e(ucfirst($x['forma'])) ?></td><td class="num"><?= e(brl($x['valor'])) ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<?php endif; ?>
<?php page_end();
