<?php
$g = require_gestao();
$senhaNova = null;
if (is_post()) {
    check_csrf();
    $acao = input('acao');
    $uid = input_int('usuario_id');
    $alvo = one('SELECT * FROM usuarios WHERE id = ?', [$uid]);
    if ($acao === 'limpar_exemplo') {
        $ids = array_column(all("SELECT id FROM usuarios WHERE email LIKE '%@exemplo.com'"), 'id');
        foreach ($ids as $id) {
            q('DELETE FROM parceiros WHERE usuario_id = ?', [$id]);
            q('DELETE FROM usuarios WHERE id = ?', [$id]);
        }
        q('DELETE FROM parceiros WHERE usuario_id IS NULL');
        flash(count($ids) . ' cadastros de exemplo apagados.', 'info');
    } elseif ($alvo && (int)$alvo['id'] !== (int)$g['id']) {
        if ($acao === 'bloquear' || $acao === 'desbloquear') {
            update('usuarios', ['status' => $acao === 'bloquear' ? 'bloqueado' : 'ativo'], 'id = ?', [$uid]);
            flash($acao === 'bloquear' ? 'Acesso bloqueado.' : 'Acesso liberado.');
        } elseif ($acao === 'senha') {
            $senhaNova = substr(str_replace(['+', '/', '='], '', base64_encode(random_bytes(9))), 0, 10);
            update('usuarios', ['senha_hash' => password_hash($senhaNova, PASSWORD_DEFAULT)], 'id = ?', [$uid]);
            $_SESSION['senha_nova'] = [$alvo['nome'], $senhaNova, $alvo['telefone'], $alvo['email']];
        } elseif ($acao === 'excluir') {
            q('DELETE FROM parceiros WHERE usuario_id = ?', [$uid]);
            q('DELETE FROM usuarios WHERE id = ?', [$uid]);
            flash('Cadastro de ' . $alvo['nome'] . ' excluído.', 'info');
        } elseif ($acao === 'gestao') {
            update('usuarios', ['papel' => $alvo['papel'] === 'gestao' ? 'membro' : 'gestao'], 'id = ?', [$uid]);
            flash($alvo['papel'] === 'gestao' ? 'Acesso de gestão removido.' : $alvo['nome'] . ' agora também é da gestão.');
        }
    }
    redirect('gestao/pessoas', ['f' => input('f'), 'q' => input('q')]);
}
$sn = $_SESSION['senha_nova'] ?? null;
unset($_SESSION['senha_nova']);
$f = (string)input('f', 'todos');
$busca = (string)input('q');
$where = match ($f) {
    'parceiros' => "AND p.id IS NOT NULL AND u.status = 'ativo'",
    'membros' => "AND p.id IS NULL AND u.status = 'ativo' AND u.papel = 'membro'",
    'gestao' => "AND u.papel = 'gestao'",
    'inativos' => "AND u.status IN ('bloqueado','recusado')",
    default => "AND u.status <> 'pendente'",
};
$params = [];
if ($busca !== '') {
    $where .= ' AND (u.nome LIKE ? OR u.email LIKE ? OR m.empresa LIKE ? OR m.numero LIKE ?)';
    $params = array_fill(0, 4, '%' . $busca . '%');
}
$lista = all("SELECT u.*, m.numero, m.tipo, m.empresa, m.bairro, p.id AS pid, p.nome AS pnome FROM usuarios u LEFT JOIN membros m ON m.usuario_id = u.id
    LEFT JOIN parceiros p ON p.usuario_id = u.id WHERE 1=1 $where ORDER BY u.nome LIMIT 300", $params);
$temExemplo = (int)val("SELECT COUNT(*) FROM usuarios WHERE email LIKE '%@exemplo.com'");
page_start(['title' => 'Pessoas', 'area' => 'gestao', 'tab' => 'gestao/pessoas', 'wide' => true]);
?>
<h1 class="h1">Pessoas</h1>
<?php if ($sn): ?>
  <div class="card soft stack"><b>Nova senha de <?= e($sn[0]) ?>: <span class="code" style="font-size:20px"><?= e($sn[1]) ?></span></b>
    <p class="muted small">Ela aparece só agora. Envie para a pessoa e peça para trocar em Minha conta.</p>
    <div class="btns"><button type="button" class="btn sm ghost" data-copy="<?= e($sn[1]) ?>">Copiar</button>
    <?php if ($sn[2]): ?><a class="btn sm wa" target="_blank" rel="noopener" href="<?= e(wa_link($sn[2], 'Olá! Sua nova senha do Conecta Zona Sul é ' . $sn[1] . ' (e-mail ' . $sn[3] . '). Entre em ' . absolute_url('entrar') . ' e troque em Minha conta.')) ?>"><?= icon('chat') ?> Enviar no WhatsApp</a><?php endif; ?></div></div>
<?php endif; ?>
<form method="get" action="<?= e(url('gestao/pessoas')) ?>" class="search"><?= icon('search') ?><input type="search" name="q" value="<?= e($busca) ?>" placeholder="Nome, e-mail, empresa ou nº da carteirinha"><input type="hidden" name="f" value="<?= e($f) ?>"></form>
<nav class="filters">
  <?php foreach (['todos' => 'Todos', 'parceiros' => 'Empresas parceiras', 'membros' => 'Clientes e equipes', 'gestao' => 'Gestão', 'inativos' => 'Bloqueados e recusados'] as $k => $t): ?>
    <a href="<?= e(url('gestao/pessoas', ['f' => $k, 'q' => $busca])) ?>" aria-current="<?= $f === $k ? 'true' : 'false' ?>"><?= e($t) ?></a>
  <?php endforeach; ?>
</nav>
<div class="rows">
<?php foreach ($lista as $p): ?>
  <div class="rowline">
    <span class="t"><b><?= e($p['nome']) ?><?= $p['papel'] === 'gestao' ? ' · gestão' : '' ?></b>
      <span><?= e($p['email']) ?><?= $p['telefone'] ? ' · ' . e($p['telefone']) : '' ?></span>
      <span><?= $p['numero'] ? e($p['numero']) . ' · ' : '' ?><?= e(TIPOS_MEMBRO[$p['tipo']] ?? '') ?><?= $p['empresa'] ? ' · ' . e($p['empresa']) : '' ?><?= $p['status'] !== 'ativo' ? ' · ' . chip(ucfirst($p['status']), 'bad') : '' ?></span></span>
    <?php if ((int)$p['id'] !== (int)$g['id']): ?>
    <?= form_open('gestao/pessoas', 'class="btns"') ?>
      <input type="hidden" name="usuario_id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="f" value="<?= e($f) ?>"><input type="hidden" name="q" value="<?= e($busca) ?>">
      <?php if ($p['pid']): ?><a class="btn sm ghost" href="<?= e(url('gestao/parceiro', ['id' => $p['pid']])) ?>">Editar empresa</a><?php endif; ?>
      <button class="btn sm ghost" name="acao" value="senha">Nova senha</button>
      <?php if ($p['status'] === 'ativo'): ?><button class="btn sm ghost" name="acao" value="bloquear" onclick="return confirm('Bloquear o acesso?')">Bloquear</button>
      <?php elseif (in_array($p['status'], ['bloqueado', 'recusado'], true)): ?><button class="btn sm ghost" name="acao" value="desbloquear">Liberar</button><?php endif; ?>
      <?php if ($p['status'] === 'ativo'): ?><button class="btn sm ghost" name="acao" value="gestao" onclick="return confirm('<?= $p['papel'] === 'gestao' ? 'Remover o acesso de gestão?' : 'Dar acesso de gestão a esta pessoa?' ?>')"><?= $p['papel'] === 'gestao' ? 'Tirar da gestão' : 'Tornar gestão' ?></button><?php endif; ?>
      <button class="btn sm danger" name="acao" value="excluir" onclick="return confirm('Excluir o cadastro e todo o histórico dessa pessoa? Não dá para desfazer.')">Excluir</button>
    </form>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (!$lista): ?><?= empty_state('Ninguém encontrado.') ?><?php endif; ?>
</div>
<?php if ($temExemplo): ?>
  <?= form_open('gestao/pessoas', 'data-confirm="Apagar todos os cadastros de exemplo (e-mails @exemplo.com) com benefícios, códigos e indicações?"') ?>
    <input type="hidden" name="acao" value="limpar_exemplo"><button class="btn danger" type="submit">Apagar os <?= $temExemplo ?> cadastros de exemplo</button>
  </form>
<?php endif; ?>
<?php page_end();
