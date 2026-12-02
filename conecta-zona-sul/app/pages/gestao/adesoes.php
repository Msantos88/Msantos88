<?php
$g = require_gestao();
if (is_post()) {
    check_csrf();
    $uid = input_int('usuario_id');
    $alvo = one("SELECT * FROM usuarios WHERE id = ? AND status = 'pendente'", [$uid]);
    if ($alvo) {
        $m = one('SELECT * FROM membros WHERE usuario_id = ?', [$uid]);
        $p = $m && $m['parceiro_id'] ? one('SELECT * FROM parceiros WHERE id = ?', [$m['parceiro_id']]) : null;
        if (input('acao') === 'aprovar') {
            $plano = input('plano') === 'exclusivo' ? 'exclusivo' : 'padrao';
            if ($p && $plano === 'exclusivo' && conflitos_exclusividade($p, true)) {
                flash('Não dá para aprovar no plano Exclusivo: há parceiro da categoria dentro do raio. Aprove no Padrão ou recuse.', 'bad');
                redirect('gestao/adesoes');
            }
            if ($p && $plano === 'padrao') {
                $c = array_filter(conflitos_exclusividade($p, false), fn($x) => $x['exclusivo']);
                if ($c) {
                    $c = array_values($c)[0];
                    flash('Vaga ocupada: ' . $c['nome'] . ' tem exclusividade a ' . km($c['km']) . ' km. Recuse ou ajuste o raio.', 'bad');
                    redirect('gestao/adesoes');
                }
            }
            db()->beginTransaction();
            update('usuarios', ['status' => 'ativo'], 'id = ?', [$uid]);
            if ($m && !$m['numero']) update('membros', ['numero' => proximo_numero_membro()], 'id = ?', [$m['id']]);
            if ($p) update('parceiros', ['ativo' => 1, 'plano' => $plano, 'quer_exclusivo' => 0, 'pago_ate' => $p['pago_ate'] ?: today()], 'id = ?', [$p['id']]);
            db()->commit();
            avisar($uid, 'Bem-vindo ao Conecta Zona Sul! Sua adesão foi aprovada.' . ($p ? ' Cadastre seu primeiro benefício na área do parceiro.' : ''), $p ? 'parceiro/beneficios' : 'carteirinha');
            $_SESSION['aprovado'] = $uid;
            flash($alvo['nome'] . ' aprovado(a).');
        } elseif (input('acao') === 'recusar') {
            update('usuarios', ['status' => 'recusado'], 'id = ?', [$uid]);
            flash('Adesão de ' . $alvo['nome'] . ' recusada.', 'info');
        }
    }
    redirect('gestao/adesoes');
}
$aprov = null;
if (!empty($_SESSION['aprovado'])) {
    $aprov = one('SELECT * FROM usuarios WHERE id = ?', [(int)$_SESSION['aprovado']]);
    unset($_SESSION['aprovado']);
}
$pend = all("SELECT u.*, m.tipo, m.empresa, m.bairro AS m_bairro, m.indicado_por, m.origem, m.parceiro_id FROM usuarios u JOIN membros m ON m.usuario_id = u.id
    WHERE u.status = 'pendente' ORDER BY u.criado_em");
page_start(['title' => 'Adesões', 'area' => 'gestao', 'tab' => 'gestao/adesoes', 'wide' => true]);
?>
<h1 class="h1">Adesões</h1>
<?php if ($aprov && $aprov['telefone']): ?>
  <div class="card soft row"><span>Avise <?= e($aprov['nome']) ?> pelo WhatsApp que o acesso está liberado.</span>
    <a class="btn sm wa" target="_blank" rel="noopener" href="<?= e(wa_link($aprov['telefone'], 'Olá, ' . explode(' ', $aprov['nome'])[0] . '! Sua adesão ao Conecta Zona Sul foi aprovada. Entre em ' . absolute_url('entrar') . ' com seu e-mail e senha.')) ?>"><?= icon('chat') ?> Avisar</a></div>
<?php endif; ?>
<p class="muted">Cada pedido mostra a categoria, o bairro e se há conflito de exclusividade no raio de <?= e(km(raio_km())) ?> km.</p>
<div class="grid2">
<?php foreach ($pend as $a):
    $p = $a['parceiro_id'] ? one('SELECT p.*, c.nome AS categoria, c.tipo AS categoria_tipo FROM parceiros p LEFT JOIN categorias c ON c.id = p.categoria_id WHERE p.id = ?', [$a['parceiro_id']]) : null;
    $confEx = $p ? conflitos_exclusividade($p, true) : [];
    $bloqPadrao = $p ? array_values(array_filter(conflitos_exclusividade($p, false), fn($x) => $x['exclusivo'])) : [];
?>
  <section class="card stack">
    <div class="row start" style="gap:12px;flex-wrap:nowrap">
      <span class="av"><?= e(initials($a['empresa'] ?: $a['nome'])) ?></span>
      <div style="min-width:0"><b class="h2"><?= e($a['empresa'] ?: $a['nome']) ?></b><p class="muted small"><?= e($a['nome']) ?> · <?= e(TIPOS_MEMBRO[$a['tipo']] ?? '') ?></p></div>
    </div>
    <dl class="kv">
      <?php if ($p): ?><div><dt>Categoria</dt><dd><?= e($p['categoria']) ?><?= $p['categoria_tipo'] === 'servico' ? ' (serviço)' : '' ?></dd></div><?php endif; ?>
      <div><dt>Bairro</dt><dd><?= e($a['m_bairro']) ?></dd></div>
      <div><dt>Contato</dt><dd><?= e($a['email']) ?><br><?= e($a['telefone']) ?></dd></div>
      <?php if ($a['indicado_por']): ?><div><dt>Indicado por</dt><dd><?= e($a['indicado_por']) ?></dd></div><?php endif; ?>
      <?php if ($a['origem']): ?><div><dt>Origem</dt><dd><?= e($a['origem']) ?></dd></div><?php endif; ?>
      <?php if ($p && $p['servicos']): ?><div><dt>Serviços</dt><dd><?= e($p['servicos']) ?></dd></div><?php endif; ?>
      <div><dt>Pedido em</dt><dd><?= e(fmt_date($a['criado_em'])) ?></dd></div>
    </dl>
    <?php if ($p): ?>
      <?php if ($p['quer_exclusivo']): ?><span class="chip brand" style="align-self:flex-start">Quer o plano Exclusivo</span><?php endif; ?>
      <?php if ($bloqPadrao): ?>
        <p class="hint bad">Vaga ocupada: <?= e($bloqPadrao[0]['nome']) ?> (<?= e($bloqPadrao[0]['bairro']) ?>) tem exclusividade <?= e(distancia_txt($bloqPadrao[0]['km'])) ?>.</p>
      <?php elseif ($confEx): ?>
        <p class="hint">Exclusividade indisponível: <?= e($confEx[0]['nome']) ?> está <?= e(distancia_txt($confEx[0]['km'])) ?>. Pode entrar no plano Padrão.</p>
      <?php else: ?>
        <p class="chip ok">Vaga livre na categoria dentro do raio</p>
      <?php endif; ?>
    <?php endif; ?>
    <?= form_open('gestao/adesoes', 'class="btns"') ?>
      <input type="hidden" name="usuario_id" value="<?= (int)$a['id'] ?>">
      <?php if (!$bloqPadrao): ?>
        <?php if ($p && $p['quer_exclusivo'] && !$confEx): ?>
          <button class="btn sm" name="acao" value="aprovar" onclick="this.form.plano.value='exclusivo'">Aprovar no Exclusivo</button>
          <button class="btn sm ghost" name="acao" value="aprovar">Aprovar no Padrão</button>
        <?php else: ?>
          <button class="btn sm" name="acao" value="aprovar">Aprovar<?= $p ? ' no Padrão' : '' ?></button>
        <?php endif; ?>
      <?php endif; ?>
      <input type="hidden" name="plano" value="padrao">
      <button class="btn sm danger" name="acao" value="recusar" onclick="return confirm('Recusar esta adesão?')">Recusar</button>
      <?php if ($a['telefone']): ?><a class="btn sm ghost" target="_blank" rel="noopener" href="<?= e(wa_link($a['telefone'])) ?>"><?= icon('chat') ?></a><?php endif; ?>
    </form>
  </section>
<?php endforeach; ?>
</div>
<?php if (!$pend): ?><?= empty_state('Nenhuma adesão aguardando. Divulgue o link ' . absolute_url('adesao') . ' no Instagram e no WhatsApp.') ?><?php endif; ?>
<?php page_end();
