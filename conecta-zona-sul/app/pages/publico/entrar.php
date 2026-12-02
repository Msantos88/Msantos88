<?php
if (current_user()) {
    redirect(home_for(current_user()));
}
$erro = '';
if (is_post()) {
    check_csrf();
    $erro = tentar_login((string)input('email'), (string)($_POST['senha'] ?? ''));
    if ($erro === '') {
        $volta = $_SESSION['voltar'] ?? '';
        unset($_SESSION['voltar']);
        if (is_string($volta) && str_starts_with($volta, base_path() . '/') && !str_contains($volta, '//')) {
            header('Location: ' . $volta);
            exit;
        }
        redirect(home_for(current_user(true)));
    }
}
page_start(['title' => 'Entrar', 'layout' => 'public']);
?>
<section class="stack" style="max-width:420px;width:100%;margin:24px auto 0">
  <p class="kicker">Clube de benefícios</p>
  <h1 class="h1">Entrar no Conecta Zona Sul</h1>
  <?php if ($erro): ?><div class="flash bad" role="alert"><?= e($erro) ?></div><?php endif; ?>
  <?= form_open('entrar', 'class="form card"') ?>
    <?= field('email', 'E-mail', ['type' => 'email', 'required' => true, 'value' => (string)input('email'), 'attrs' => 'autocomplete="email" autofocus']) ?>
    <?= field('senha', 'Senha', ['type' => 'password', 'required' => true, 'value' => '', 'attrs' => 'autocomplete="current-password"']) ?>
    <button class="btn block" type="submit">Entrar</button>
    <p class="muted small">Esqueceu a senha? Fale com a gestão do clube pelo WhatsApp para criar uma nova.</p>
  </form>
  <p class="center muted">Ainda não faz parte? <a href="<?= e(url('adesao')) ?>">Peça sua adesão</a></p>
</section>
<?php page_end();
