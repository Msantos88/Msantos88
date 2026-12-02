<?php
require_once APP . '/schema.php';

$etapa = 'form';
$erro = '';
if (!cfg('db')) {
    $etapa = 'sem_config';
} else {
    try {
        db();
        if (db_installed() && (int)val("SELECT COUNT(*) FROM usuarios WHERE papel = 'gestao'") > 0) {
            $etapa = 'pronto';
        }
    } catch (Throwable $t) {
        $etapa = 'sem_banco';
        $erro = $t->getMessage();
    }
}

if ($etapa === 'form' && is_post()) {
    check_csrf();
    $chave = (string)($_POST['chave'] ?? '');
    $nome = (string)input('nome');
    $email = mb_strtolower((string)input('email'));
    $senha = (string)($_POST['senha'] ?? '');
    if (!hash_equals((string)cfg('install_key', ''), $chave) || cfg('install_key') === 'troque-por-uma-chave-longa') {
        $erro = 'Chave de instalação incorreta. Use a mesma que está no config.php (e troque a chave de exemplo).';
    } elseif (mb_strlen($nome) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($senha) < 10) {
        $erro = 'Preencha nome, e-mail válido e uma senha com pelo menos 10 caracteres.';
    } else {
        try {
            if (!db_installed()) {
                foreach (schema_sql(db_driver()) as $sql) {
                    db()->exec($sql);
                }
                seed_basico();
            }
            insert('usuarios', ['nome' => $nome, 'email' => $email, 'telefone' => '', 'senha_hash' => password_hash($senha, PASSWORD_DEFAULT),
                'papel' => 'gestao', 'status' => 'ativo', 'criado_em' => now()]);
            if (!empty($_POST['exemplo'])) {
                seed_exemplo();
            }
            tentar_login($email, $senha);
            flash('Sistema instalado. Bem-vindo à gestão do Conecta Zona Sul!');
            redirect('gestao');
        } catch (Throwable $t) {
            $erro = 'Não foi possível criar as tabelas: ' . $t->getMessage();
        }
    }
}

page_start(['title' => 'Instalação', 'layout' => 'public']);
?>
<section class="stack" style="max-width:520px;width:100%;margin:16px auto 0">
  <p class="kicker">Instalação</p>
  <h1 class="h1">Preparar o Conecta Zona Sul</h1>
<?php if ($etapa === 'sem_config'): ?>
  <div class="card stack">
    <p>Falta o arquivo <b>config.php</b>.</p>
    <ol class="muted small" style="margin:0;padding-left:18px;display:grid;gap:6px">
      <li>No hPanel da Hostinger, crie um banco MySQL em <b>Bancos de dados &gt; Gerenciamento</b>.</li>
      <li>No Gerenciador de Arquivos, copie <b>config.example.php</b> com o nome <b>config.php</b>.</li>
      <li>Preencha nome do banco, usuário, senha, endereço do site e uma chave de instalação.</li>
      <li>Volte a esta página.</li>
    </ol>
  </div>
<?php elseif ($etapa === 'sem_banco'): ?>
  <div class="flash bad">Não consegui conectar ao banco. Confira nome, usuário e senha no config.php.</div>
  <?php if (cfg('debug')): ?><p class="muted small"><?= e($erro) ?></p><?php endif; ?>
<?php elseif ($etapa === 'pronto'): ?>
  <div class="card stack">
    <p>O sistema já está instalado.</p>
    <a class="btn" href="<?= e(url('entrar')) ?>">Entrar</a>
  </div>
<?php else: ?>
  <?php if ($erro): ?><div class="flash bad" role="alert"><?= e($erro) ?></div><?php endif; ?>
  <?= form_open('instalar', 'class="form card"') ?>
    <p class="muted small">Vou criar as tabelas no banco e o primeiro acesso da gestão.</p>
    <?= field('chave', 'Chave de instalação (a do config.php)', ['type' => 'password', 'required' => true, 'value' => '']) ?>
    <?= field('nome', 'Seu nome', ['required' => true]) ?>
    <?= field('email', 'Seu e-mail de acesso', ['type' => 'email', 'required' => true]) ?>
    <?= field('senha', 'Senha da gestão (mínimo 10 caracteres)', ['type' => 'password', 'required' => true, 'value' => '', 'attrs' => 'minlength="10" autocomplete="new-password"']) ?>
    <label class="check"><input type="checkbox" name="exemplo" value="1"><span>Incluir dados de exemplo para apresentar (parceiros, benefícios, indicações e adesões fictícias, senha <b>exemplo123</b>). Dá para apagar depois em Pessoas.</span></label>
    <button class="btn block" type="submit">Instalar</button>
  </form>
<?php endif; ?>
</section>
<?php page_end();
