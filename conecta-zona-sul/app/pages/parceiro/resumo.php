<?php
$u = require_parceiro();
$p = $u['parceiro'];
$pid = (int)$p['id'];
$sit = situacao_pagamento($p['pago_ate']);
$ini = date('Y-m-01 00:00:00');
$resgMes = (int)val("SELECT COUNT(*) FROM resgates r JOIN beneficios b ON b.id = r.beneficio_id WHERE b.parceiro_id = ? AND r.status = 'confirmado' AND r.confirmado_em >= ?", [$pid, $ini]);
$indRec = (int)val('SELECT COUNT(*) FROM indicacoes WHERE parceiro_id = ?', [$pid]);
$indFech = (int)val("SELECT COUNT(*) FROM indicacoes WHERE parceiro_id = ? AND status = 'fechada'", [$pid]);
$indNovas = (int)val("SELECT COUNT(*) FROM indicacoes WHERE parceiro_id = ? AND status = 'enviada'", [$pid]);
$nota = nota_parceiro($pid);
// resgates confirmados nos últimos 6 meses
$meses = [];
for ($i = 5; $i >= 0; $i--) {
    $ref = date('Y-m', strtotime(date('Y-m-01') . " -$i month"));
    $meses[$ref] = 0;
}
foreach (all("SELECT r.confirmado_em FROM resgates r JOIN beneficios b ON b.id = r.beneficio_id WHERE b.parceiro_id = ? AND r.status = 'confirmado' AND r.confirmado_em >= ?", [$pid, array_key_first($meses) . '-01 00:00:00']) as $r) {
    $k = substr($r['confirmado_em'], 0, 7);
    if (isset($meses[$k])) $meses[$k]++;
}
$max = max(1, max($meses));
$nomesMes = ['01' => 'jan', '02' => 'fev', '03' => 'mar', '04' => 'abr', '05' => 'mai', '06' => 'jun', '07' => 'jul', '08' => 'ago', '09' => 'set', '10' => 'out', '11' => 'nov', '12' => 'dez'];

if (is_post()) {
    check_csrf();
    if (input('acao') === 'plano') {
        $quer = input('plano') === 'exclusivo' ? 'exclusivo' : 'padrao';
        if ($quer === 'exclusivo' && conflitos_exclusividade($p, true)) {
            flash('Já existe outro parceiro da sua categoria dentro do raio. A exclusividade não está disponível agora.', 'bad');
        } else {
            update('parceiros', ['plano' => $quer, 'quer_exclusivo' => $quer === 'exclusivo' ? 1 : 0], 'id = ?', [$pid]);
            avisar_gestao($p['nome'] . ' mudou para o plano ' . ($quer === 'exclusivo' ? 'Exclusivo' : 'Padrão') . '.', 'gestao/cobranca');
            flash($quer === 'exclusivo' ? 'Plano Exclusivo ativado. A nova mensalidade vale a partir do próximo pagamento.' : 'Você voltou ao plano Padrão.');
        }
    }
    redirect('parceiro');
}
$conf = conflitos_exclusividade($p, true);
$camp = campanha_atual();
$resp = $camp ? one('SELECT * FROM campanha_respostas WHERE campanha_id = ? AND parceiro_id = ?', [$camp['id'], $pid]) : null;
page_start(['title' => 'Resumo do parceiro', 'area' => 'parceiro', 'tab' => 'parceiro']);
?>
<section class="stack" style="gap:4px">
  <p class="kicker">Parceiro</p>
  <h1 class="h1"><?= e($p['nome']) ?></h1>
  <p class="muted small"><?= e($p['categoria']) ?> · <?= e($p['bairro']) ?></p>
</section>
<?php if ($sit !== 'em_dia'): ?>
  <div class="notice <?= $sit === 'suspenso' ? 'bad' : 'warn' ?>"><b><?= $sit === 'suspenso' ? 'Parceria suspensa.' : 'Mensalidade em atraso.' ?></b>
    <?= $sit === 'suspenso' ? 'Seus benefícios saíram do catálogo e a validação de códigos está pausada até o pagamento.' : 'Regularize para não ter o acesso suspenso.' ?></div>
<?php endif; ?>
<?php if ($camp && !$resp): ?>
  <a class="card soft row" style="text-decoration:none;color:inherit" href="<?= e(url('parceiro/campanhas')) ?>"><span><span class="chip brand"><?= icon('mega') ?> Convite</span><br><b>Campanha <?= e($camp['nome']) ?></b><br><span class="muted small">Entre com um toque e apareça em destaque.</span></span><?= icon('send') ?></a>
<?php endif; ?>
<?php if ($indNovas): ?>
  <a class="card row" style="text-decoration:none;color:inherit" href="<?= e(url('parceiro/indicacoes')) ?>"><span><b><?= $indNovas ?> indicaç<?= $indNovas === 1 ? 'ão nova' : 'ões novas' ?></b><br><span class="muted small">Entre em contato e atualize o andamento.</span></span><?= icon('users') ?></a>
<?php endif; ?>

<div class="stats four">
  <?= stat_box((string)$resgMes, 'benefícios usados este mês') ?>
  <?= stat_box((string)$indRec, 'indicações recebidas') ?>
  <?= stat_box((string)$indFech, 'negócios fechados') ?>
  <?= stat_box($nota['media'] ? number_format($nota['media'], 1, ',', '') : '—', 'nota média (' . $nota['total'] . ' avaliações)') ?>
</div>

<section class="card stack">
  <h2 class="h2">Benefícios usados por mês</h2>
  <div class="bars">
    <?php foreach ($meses as $k => $v): ?>
      <div class="bar <?= $k === date('Y-m') ? 'cur' : '' ?>"><b><?= $v ?></b><i style="height:<?= max(3, (int)round($v / $max * 100)) ?>%"></i><span><?= $nomesMes[substr($k, 5)] ?></span></div>
    <?php endforeach; ?>
  </div>
</section>

<section class="card stack">
  <h2 class="h2">Plano e exclusividade</h2>
  <div class="row start" style="gap:8px">
    <?= chip($p['plano'] === 'exclusivo' ? 'Exclusivo · ' . brl(valor_plano('exclusivo')) : 'Padrão · ' . brl(valor_plano('padrao')), 'brand') ?>
    <?= chip_situacao($sit) ?>
    <span class="muted small">Pago até <?= e(fmt_date($p['pago_ate'])) ?></span>
  </div>
  <?php if ($p['plano'] === 'exclusivo'): ?>
    <p class="muted small">Nenhum outro parceiro de <?= e($p['categoria']) ?> entra a menos de <?= e(km(raio_km())) ?> km de você.</p>
    <?= form_open('parceiro', 'data-confirm="Voltar ao plano Padrão? Outros parceiros da categoria poderão entrar perto de você."') ?><input type="hidden" name="acao" value="plano"><input type="hidden" name="plano" value="padrao"><button class="btn sm ghost" type="submit">Voltar ao plano Padrão</button></form>
  <?php elseif ($conf): ?>
    <p class="hint">Exclusividade indisponível: <?= e($conf[0]['nome']) ?> (<?= e($conf[0]['bairro']) ?>) está <?= e(distancia_txt($conf[0]['km'])) ?>.</p>
  <?php else: ?>
    <p class="muted small">Nenhum outro parceiro de <?= e($p['categoria']) ?> a menos de <?= e(km(raio_km())) ?> km. Você pode garantir a exclusividade.</p>
    <?= form_open('parceiro') ?><input type="hidden" name="acao" value="plano"><input type="hidden" name="plano" value="exclusivo"><button class="btn sm" type="submit">Ativar exclusividade (<?= e(brl(valor_plano('exclusivo'))) ?>/mês)</button></form>
  <?php endif; ?>
</section>
<?php page_end();
