<?php
$u = require_parceiro();
$p = $u['parceiro'];
if (is_post()) {
    check_csrf();
    $ind = one('SELECT * FROM indicacoes WHERE id = ? AND parceiro_id = ?', [input_int('id'), $p['id']]);
    $novo = (string)input('status');
    if ($ind && isset(STATUS_INDICACAO[$novo]) && $novo !== $ind['status']) {
        mudar_status_indicacao($ind, $novo);
        flash('Indicação atualizada. Quem indicou recebe o aviso.');
    }
    redirect('parceiro/indicacoes', ['f' => input('f')]);
}
$f = (string)input('f', 'abertas');
$where = $f === 'fechadas' ? "AND i.status IN ('fechada','perdida')" : "AND i.status IN ('enviada','contatada')";
$lista = all("SELECT i.*, u.nome AS quem, m.empresa AS quem_empresa, u.telefone AS quem_tel FROM indicacoes i JOIN membros m ON m.id = i.membro_id JOIN usuarios u ON u.id = m.usuario_id
    WHERE i.parceiro_id = ? $where ORDER BY i.criado_em DESC LIMIT 100", [$p['id']]);
page_start(['title' => 'Indicações recebidas', 'area' => 'parceiro', 'tab' => 'parceiro/indicacoes']);
?>
<h1 class="h1">Indicações recebidas</h1>
<p class="muted">Entre em contato e atualize o andamento. Quem indicou recebe um aviso a cada passo e soma pontos para as medalhas.</p>
<nav class="filters">
  <a href="<?= e(url('parceiro/indicacoes')) ?>" aria-current="<?= $f !== 'fechadas' ? 'true' : 'false' ?>">Em aberto</a>
  <a href="<?= e(url('parceiro/indicacoes', ['f' => 'fechadas'])) ?>" aria-current="<?= $f === 'fechadas' ? 'true' : 'false' ?>">Concluídas</a>
</nav>
<div class="rows">
<?php foreach ($lista as $i): ?>
  <div class="rowline">
    <span class="t">
      <b><?= e($i['nome']) ?></b>
      <span><?= e($i['observacao'] ?: 'Sem observação') ?></span>
      <span>Indicado por <?= e($i['quem_empresa'] ?: $i['quem']) ?> · <?= e(ago($i['criado_em'])) ?></span>
      <?php if ($i['contato']): ?>
        <span><?php if (strlen(only_digits($i['contato'])) >= 10): ?><a href="<?= e(wa_link($i['contato'], 'Olá, ' . $i['nome'] . '! Recebi sua indicação pelo Conecta Zona Sul.')) ?>" target="_blank" rel="noopener">Chamar no WhatsApp</a><?php else: ?><?= e($i['contato']) ?><?php endif; ?></span>
      <?php endif; ?>
    </span>
    <?= form_open('parceiro/indicacoes', 'class="row start" style="gap:6px"') ?>
      <input type="hidden" name="id" value="<?= (int)$i['id'] ?>"><input type="hidden" name="f" value="<?= e($f) ?>">
      <select name="status" aria-label="Andamento" style="min-height:38px;border:1px solid var(--line);border-radius:10px;padding:0 8px;background:#fff">
        <?php foreach (STATUS_INDICACAO as $k => $v): ?><option value="<?= e($k) ?>" <?= $k === $i['status'] ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
      </select>
      <button class="btn sm" type="submit">Salvar</button>
    </form>
  </div>
<?php endforeach; ?>
<?php if (!$lista): ?><?= empty_state($f === 'fechadas' ? 'Nenhuma indicação concluída ainda.' : 'Nenhuma indicação em aberto.') ?><?php endif; ?>
</div>
<?php page_end();
