<?php
$u = require_login();
if (is_post()) {
    check_csrf();
    $acao = input('acao');
    if ($acao === 'dados') {
        $nome = (string)input('nome');
        if (mb_strlen($nome) < 3) {
            flash('Informe seu nome.', 'bad');
        } else {
            update('usuarios', ['nome' => mb_substr($nome, 0, 120), 'telefone' => mb_substr((string)input('telefone'), 0, 30)], 'id = ?', [$u['id']]);
            flash('Dados atualizados.');
        }
    } elseif ($acao === 'senha') {
        $atual = (string)($_POST['atual'] ?? '');
        $nova = (string)($_POST['nova'] ?? '');
        if (!password_verify($atual, $u['senha_hash'])) {
            flash('A senha atual não confere.', 'bad');
        } elseif (strlen($nova) < 8) {
            flash('A nova senha precisa ter pelo menos 8 caracteres.', 'bad');
        } else {
            update('usuarios', ['senha_hash' => password_hash($nova, PASSWORD_DEFAULT)], 'id = ?', [$u['id']]);
            flash('Senha alterada.');
        }
    }
    redirect('conta');
}
$area = $u['papel'] === 'gestao' ? 'gestao' : 'membro';
page_start(['title' => 'Minha conta', 'area' => $area, 'tab' => '']);
?>
<h1 class="h1">Minha conta</h1>
<?= form_open('conta', 'class="card form"') ?>
  <input type="hidden" name="acao" value="dados">
  <?= field('nome', 'Nome', ['value' => $u['nome'], 'required' => true]) ?>
  <?= field('telefone', 'WhatsApp', ['type' => 'tel', 'value' => $u['telefone']]) ?>
  <p class="muted small">E-mail de acesso: <b><?= e($u['email']) ?></b></p>
  <button class="btn" type="submit">Salvar</button>
</form>
<?= form_open('conta', 'class="card form"') ?>
  <input type="hidden" name="acao" value="senha">
  <h2 class="h2">Trocar senha</h2>
  <?= field('atual', 'Senha atual', ['type' => 'password', 'value' => '', 'required' => true, 'attrs' => 'autocomplete="current-password"']) ?>
  <?= field('nova', 'Nova senha (mínimo 8 caracteres)', ['type' => 'password', 'value' => '', 'required' => true, 'attrs' => 'minlength="8" autocomplete="new-password"']) ?>
  <button class="btn ghost" type="submit">Trocar senha</button>
</form>
<?php if ($u['parceiro']): ?><a class="btn ghost" href="<?= e(url('parceiro/perfil')) ?>"><?= icon('cog') ?> Dados da empresa</a><?php endif; ?>
<a class="btn danger" href="<?= e(url('sair')) ?>"><?= icon('out') ?> Sair</a>
<?php page_end();
