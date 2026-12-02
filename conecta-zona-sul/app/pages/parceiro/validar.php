<?php
$u = require_parceiro();
$p = $u['parceiro'];
$sit = situacao_pagamento($p['pago_ate']);
$achado = null;
$erro = '';
$codigo = normalizar_codigo((string)input('codigo'));
if ($codigo !== '') {
    $achado = one('SELECT r.*, b.titulo, b.parceiro_id, b.limite, u.nome AS membro, m.numero, m.tipo, m.parceiro_id AS membro_parceiro_id
        FROM resgates r JOIN beneficios b ON b.id = r.beneficio_id JOIN membros m ON m.id = r.membro_id JOIN usuarios u ON u.id = m.usuario_id
        WHERE r.codigo = ?', [$codigo]);
    if (!$achado || (int)$achado['parceiro_id'] !== (int)$p['id']) {
        $erro = 'Código não encontrado entre os benefícios da ' . $p['nome'] . '. Confira as letras e números.';
        $achado = null;
    }
}
if (is_post() && $achado) {
    check_csrf();
    if ($sit === 'suspenso') {
        flash('A validação está pausada enquanto a mensalidade estiver em aberto.', 'bad');
    } elseif ($achado['status'] !== 'pendente') {
        flash('Este código já foi ' . ($achado['status'] === 'confirmado' ? 'usado' : 'cancelado') . '.', 'bad');
    } else {
        $m = one('SELECT * FROM membros WHERE id = ?', [$achado['membro_id']]);
        if (situacao_membro($m) === 'suspenso') {
            flash('O acesso deste membro está suspenso. Não confirme o benefício.', 'bad');
        } else {
            update('resgates', ['status' => 'confirmado', 'confirmado_em' => now()], 'id = ?', [$achado['id']]);
            avisar((int)val('SELECT usuario_id FROM membros WHERE id = ?', [$achado['membro_id']]), 'Benefício confirmado na ' . $p['nome'] . '. Conte como foi o atendimento!', 'resgate?c=' . $achado['codigo']);
            flash('Benefício confirmado para ' . $achado['membro'] . '.');
        }
    }
    redirect('parceiro/validar', ['codigo' => $codigo]);
}
$recentes = all("SELECT r.codigo, r.confirmado_em, b.titulo, u.nome FROM resgates r JOIN beneficios b ON b.id = r.beneficio_id JOIN membros m ON m.id = r.membro_id JOIN usuarios u ON u.id = m.usuario_id
    WHERE b.parceiro_id = ? AND r.status = 'confirmado' ORDER BY r.confirmado_em DESC LIMIT 8", [$p['id']]);
page_start(['title' => 'Validar código', 'area' => 'parceiro', 'tab' => 'parceiro/validar']);
?>
<h1 class="h1">Validar código</h1>
<p class="muted">Digite o código que o membro mostrar na tela. Para conferir a carteirinha, basta ler o QR com a câmera do celular.</p>
<?php if ($sit === 'suspenso'): ?><div class="notice bad"><b>Validação pausada.</b> Regularize a mensalidade para voltar a confirmar benefícios.</div><?php endif; ?>
<form method="get" action="<?= e(url('parceiro/validar')) ?>" class="card form">
  <?= field('codigo', 'Código do benefício', ['value' => $codigo, 'required' => true, 'attrs' => 'placeholder="ABC-123" autocapitalize="characters" autocomplete="off" style="font:700 22px ui-monospace,monospace;letter-spacing:.1em;text-transform:uppercase"']) ?>
  <button class="btn" type="submit"><?= icon('search') ?> Conferir</button>
</form>
<?php if ($erro): ?><div class="flash bad" role="alert"><?= e($erro) ?></div><?php endif; ?>
<?php if ($achado): ?>
<section class="card stack">
  <div class="row"><span class="code" style="font-size:22px"><?= e($achado['codigo']) ?></span>
    <?= $achado['status'] === 'pendente' ? chip('Pronto para usar', 'ok') : ($achado['status'] === 'confirmado' ? chip('Já usado em ' . fmt_datetime($achado['confirmado_em']), 'warn') : chip('Cancelado', 'bad')) ?></div>
  <dl class="kv">
    <div><dt>Benefício</dt><dd><?= e($achado['titulo']) ?></dd></div>
    <div><dt>Membro</dt><dd><?= e($achado['membro']) ?></dd></div>
    <div><dt>Carteirinha</dt><dd><?= e($achado['numero']) ?> · <?= e(TIPOS_MEMBRO[$achado['tipo']] ?? '') ?></dd></div>
  </dl>
  <?php if ($achado['status'] === 'pendente' && $sit !== 'suspenso'): ?>
    <?= form_open('parceiro/validar?codigo=' . rawurlencode($achado['codigo'])) ?><button class="btn block" type="submit"><?= icon('check') ?> Confirmar uso do benefício</button></form>
  <?php endif; ?>
</section>
<?php endif; ?>
<div class="sect"><h2>Últimos confirmados</h2></div>
<div class="rows">
<?php foreach ($recentes as $r): ?>
  <div class="rowline"><span class="t"><b><?= e($r['nome']) ?></b><span><?= e($r['titulo']) ?> · <?= e($r['codigo']) ?></span></span><span class="muted small"><?= e(fmt_datetime($r['confirmado_em'])) ?></span></div>
<?php endforeach; ?>
<?php if (!$recentes): ?><?= empty_state('Nenhum benefício confirmado ainda.') ?><?php endif; ?>
</div>
<?php page_end();
