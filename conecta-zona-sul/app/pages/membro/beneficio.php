<?php
$u = require_membro();
$m = $u['membro'];
$id = input_int('id');
$rows = beneficios_visiveis('AND b.id = ?', [$id]);
$b = $rows[0] ?? null;
if (!$b) {
    not_found();
}
$bloqueio = bloqueio_resgate($b, $m);

if (is_post()) {
    check_csrf();
    if ($bloqueio) {
        flash($bloqueio, 'bad');
        redirect('beneficio', ['id' => $id]);
    }
    $existente = val("SELECT codigo FROM resgates WHERE beneficio_id = ? AND membro_id = ? AND status = 'pendente'", [$id, $m['id']]);
    $codigo = $existente ?: gerar_codigo_resgate();
    if (!$existente) {
        insert('resgates', ['codigo' => $codigo, 'beneficio_id' => $id, 'membro_id' => $m['id'], 'status' => 'pendente', 'criado_em' => now()]);
    }
    redirect('resgate', ['c' => $codigo]);
}

$promo = desconto_campanha((int)$b['parceiro_id']);
$nota = nota_parceiro((int)$b['parceiro_id']);
$coments = all("SELECT r.nota, r.comentario, r.avaliado_em FROM resgates r JOIN beneficios b ON b.id = r.beneficio_id
    WHERE b.parceiro_id = ? AND r.nota IS NOT NULL AND r.comentario <> '' ORDER BY r.avaliado_em DESC LIMIT 4", [$b['parceiro_id']]);
$maps = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(($b['endereco'] ?: $b['parceiro'] . ' ' . $b['bairro']) . ' São Paulo');
page_start(['title' => $b['titulo'], 'area' => 'membro', 'tab' => 'beneficios', 'back' => 'beneficios']);
?>
<section class="row start" style="gap:14px;flex-wrap:nowrap">
  <span class="av lg"><?= e(initials($b['parceiro'])) ?></span>
  <div class="stack" style="gap:2px">
    <h1 class="h2" style="font-size:20px"><?= e($b['parceiro']) ?></h1>
    <span class="muted small"><?= e($b['categoria']) ?> · <?= e($b['bairro']) ?><?= $nota['media'] ? ' · ★ ' . e(number_format($nota['media'], 1, ',', '')) . ' (' . $nota['total'] . ')' : '' ?></span>
  </div>
</section>
<?php if ($b['parceiro_desc']): ?><p class="muted"><?= e($b['parceiro_desc']) ?></p><?php endif; ?>

<section class="card stack">
  <span class="selo big"><?= e(selo_beneficio($b)) ?></span>
  <h2 class="h2"><?= e($b['titulo']) ?></h2>
  <?php if ($promo): ?><span class="chip brand" style="align-self:flex-start"><?= icon('mega') ?> <?= e($promo['nome']) ?>: +<?= (int)$promo['desconto'] ?>% até <?= e(fmt_date($promo['fim'])) ?></span><?php endif; ?>
  <dl class="kv">
    <div><dt>Quem pode usar</dt><dd><?= e(PUBLICOS[$b['publico']] ?? '') ?></dd></div>
    <div><dt>Limite</dt><dd><?= e(LIMITES[$b['limite']] ?? '') ?></dd></div>
    <div><dt>Validade</dt><dd><?= $b['validade'] ? 'até ' . e(fmt_date($b['validade'])) : 'Sem prazo' ?></dd></div>
  </dl>
  <?php if ($b['regras']): ?><p class="muted small"><?= nl2br(e($b['regras'])) ?></p><?php endif; ?>
  <?php if ($bloqueio): ?>
    <p class="notice"><?= e($bloqueio) ?></p>
  <?php else: ?>
    <?= form_open('beneficio?id=' . $b['id']) ?>
      <button class="btn block" type="submit"><?= icon('ticket') ?> Gerar código de uso</button>
    </form>
    <p class="muted small">Gere o código na hora de usar e mostre ao parceiro. Ele confirma no sistema.</p>
  <?php endif; ?>
</section>

<div class="btns">
  <?php if ($b['whatsapp']): ?><a class="btn wa" href="<?= e(wa_link($b['whatsapp'], 'Olá! Sou membro do Conecta Zona Sul e vi o benefício "' . $b['titulo'] . '".')) ?>" target="_blank" rel="noopener"><?= icon('chat') ?> WhatsApp</a><?php endif; ?>
  <?php if ($b['instagram']): ?><a class="btn ghost" href="<?= e(ig_link($b['instagram'])) ?>" target="_blank" rel="noopener"><?= icon('insta') ?> Instagram</a><?php endif; ?>
  <a class="btn ghost" href="<?= e($maps) ?>" target="_blank" rel="noopener"><?= icon('pin') ?> Como chegar</a>
</div>

<?php if ($coments): ?>
<div class="sect"><h2>O que dizem os membros</h2></div>
<div class="rows">
  <?php foreach ($coments as $c): ?>
    <div class="rowline"><span class="t"><b><?= str_repeat('★', (int)$c['nota']) ?></b><span><?= e($c['comentario']) ?></span></span><span class="muted small"><?= e(ago($c['avaliado_em'])) ?></span></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php page_end();
