<?php
$u = require_membro();
$m = $u['membro'];
$codigo = normalizar_codigo((string)input('c'));
$r = one('SELECT r.*, b.titulo, b.tipo, b.valor, p.nome AS parceiro FROM resgates r JOIN beneficios b ON b.id = r.beneficio_id JOIN parceiros p ON p.id = b.parceiro_id
    WHERE r.codigo = ? AND r.membro_id = ?', [$codigo, $m['id']]);
if (!$r) {
    not_found();
}
if (is_post()) {
    check_csrf();
    $acao = input('acao');
    if ($acao === 'avaliar' && $r['status'] === 'confirmado' && $r['nota'] === null) {
        $nota = input_int('nota');
        if ($nota < 1 || $nota > 5) {
            flash('Escolha de 1 a 5 estrelas.', 'bad');
        } else {
            update('resgates', ['nota' => $nota, 'comentario' => mb_substr((string)input('comentario'), 0, 400), 'avaliado_em' => now()], 'id = ?', [$r['id']]);
            flash('Obrigado pela avaliação!');
        }
    } elseif ($acao === 'cancelar' && $r['status'] === 'pendente') {
        update('resgates', ['status' => 'cancelado'], 'id = ?', [$r['id']]);
        flash('Código cancelado.', 'info');
        redirect('beneficios');
    }
    redirect('resgate', ['c' => $codigo]);
}
page_start(['title' => 'Código ' . $r['codigo'], 'area' => 'membro', 'tab' => 'beneficios', 'back' => 'resgates']);
?>
<section class="card stack center">
<?php if ($r['status'] === 'pendente'): ?>
  <p class="kicker">Mostre ao parceiro</p>
  <h1 class="h2"><?= e($r['titulo']) ?></h1>
  <p class="muted small"><?= e($r['parceiro']) ?></p>
  <div class="qrbox big" data-qr="<?= e($r['codigo']) ?>" data-qr-label="QR do código <?= e($r['codigo']) ?>"></div>
  <span class="code"><?= e($r['codigo']) ?></span>
  <p class="muted small">O parceiro digita este código na área dele para confirmar. Esta tela atualiza sozinha depois da confirmação.</p>
  <?= form_open('', 'data-confirm="Cancelar este código?"') ?><input type="hidden" name="acao" value="cancelar"><button class="btn sm ghost" type="submit">Cancelar código</button></form>
<?php elseif ($r['status'] === 'confirmado'): ?>
  <span class="okmark"><?= icon('check') ?></span>
  <h1 class="h2">Benefício confirmado</h1>
  <p class="muted small"><?= e($r['titulo']) ?> · <?= e($r['parceiro']) ?> · <?= e(fmt_datetime($r['confirmado_em'])) ?></p>
  <?php if ($r['nota'] === null): ?>
    <?= form_open('', 'class="form" style="width:100%;text-align:left"') ?>
      <input type="hidden" name="acao" value="avaliar">
      <p class="legend">Como foi o atendimento?</p>
      <div class="stars" role="radiogroup" aria-label="Nota">
        <?php for ($i = 1; $i <= 5; $i++): ?><label><input type="radio" name="nota" value="<?= $i ?>" required><span aria-label="<?= $i ?> estrela<?= $i > 1 ? 's' : '' ?>">★</span></label><?php endfor; ?>
      </div>
      <?= field('comentario', 'Comentário (opcional)', ['type' => 'textarea', 'attrs' => 'maxlength="400"']) ?>
      <button class="btn block" type="submit">Enviar avaliação</button>
    </form>
  <?php else: ?>
    <p>Sua nota: <b><?= str_repeat('★', (int)$r['nota']) ?></b></p>
  <?php endif; ?>
<?php else: ?>
  <h1 class="h2">Código cancelado</h1>
  <a class="btn ghost" href="<?= e(url('beneficios')) ?>">Ver benefícios</a>
<?php endif; ?>
</section>
<?php
$auto = $r['status'] === 'pendente' ? '<script>setTimeout(function(){location.reload()},15000)</script>' : '';
page_end($auto);
