<?php
$enviado = !empty($_SESSION['adesao_ok']);
$erros = [];
if (is_post()) {
    check_csrf();
    keep_old();
    $tipo = (string)input('tipo');
    $nome = (string)input('nome');
    $email = mb_strtolower((string)input('email'));
    $tel = (string)input('telefone');
    $bairro = (string)input('bairro');
    $senha = (string)($_POST['senha'] ?? '');
    if (!isset(TIPOS_MEMBRO[$tipo])) $erros[] = 'Escolha como você quer participar.';
    if (mb_strlen($nome) < 3) $erros[] = 'Informe seu nome completo.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erros[] = 'Informe um e-mail válido.';
    elseif (val('SELECT id FROM usuarios WHERE email = ?', [$email])) $erros[] = 'Este e-mail já tem cadastro. Entre com ele ou fale com a gestão.';
    if (strlen(only_digits($tel)) < 10) $erros[] = 'Informe um WhatsApp com DDD.';
    if (!array_key_exists($bairro, opcoes_bairros())) $erros[] = 'Escolha o bairro.';
    if (strlen($senha) < 8) $erros[] = 'A senha precisa ter pelo menos 8 caracteres.';
    elseif ($senha !== ($_POST['senha2'] ?? '')) $erros[] = 'As duas senhas não são iguais.';
    if (empty($_POST['aceite'])) $erros[] = 'Confirme que concorda com o uso dos seus dados pelo clube.';
    $catId = input_int('categoria_id');
    if ($tipo === 'empresario') {
        if (mb_strlen((string)input('empresa')) < 2) $erros[] = 'Informe o nome da empresa.';
        if (!val('SELECT id FROM categorias WHERE id = ?', [$catId])) $erros[] = 'Escolha a categoria da empresa.';
    }
    if ($tipo === 'equipe' && mb_strlen((string)input('empresa_equipe')) < 2) $erros[] = 'Informe a empresa da rede onde você trabalha.';

    if (!$erros) {
        db()->beginTransaction();
        $uid = insert('usuarios', ['nome' => $nome, 'email' => $email, 'telefone' => $tel, 'senha_hash' => password_hash($senha, PASSWORD_DEFAULT),
            'papel' => 'membro', 'status' => 'pendente', 'criado_em' => now()]);
        $pid = null;
        $empresa = '';
        if ($tipo === 'empresario') {
            $empresa = (string)input('empresa');
            [$lat, $lng] = coord_bairro($bairro);
            $querEx = input('plano') === 'exclusivo' ? 1 : 0;
            $pid = insert('parceiros', ['usuario_id' => $uid, 'nome' => $empresa, 'categoria_id' => $catId, 'bairro' => $bairro, 'lat' => $lat, 'lng' => $lng,
                'descricao' => mb_substr((string)input('descricao'), 0, 255), 'servicos' => mb_substr((string)input('servicos'), 0, 255),
                'whatsapp' => $tel, 'instagram' => mb_substr((string)input('instagram'), 0, 60), 'plano' => $querEx ? 'exclusivo' : 'padrao',
                'quer_exclusivo' => $querEx, 'ativo' => 0, 'criado_em' => now()]);
        } elseif ($tipo === 'equipe') {
            $empresa = (string)input('empresa_equipe');
        }
        insert('membros', ['usuario_id' => $uid, 'tipo' => $tipo, 'empresa' => mb_substr($empresa, 0, 120), 'bairro' => $bairro,
            'indicado_por' => mb_substr((string)input('indicado_por'), 0, 120), 'origem' => mb_substr((string)input('origem'), 0, 60), 'parceiro_id' => $pid]);
        db()->commit();
        avisar_gestao('Nova adesão: ' . $nome . ($empresa ? ' (' . $empresa . ')' : '') . '.', 'gestao/adesoes');
        clear_old();
        $_SESSION['adesao_ok'] = $nome;
        redirect('adesao');
    }
}
if ($enviado && !is_post()) {
    $nome = $_SESSION['adesao_ok'];
    unset($_SESSION['adesao_ok']);
    page_start(['title' => 'Adesão enviada', 'layout' => 'public']);
    ?>
    <section class="card stack center" style="max-width:480px;margin:24px auto 0">
      <span class="okmark"><?= icon('check') ?></span>
      <h1 class="h1">Recebemos seu pedido, <?= e(explode(' ', $nome)[0]) ?>!</h1>
      <p class="muted">A gestão do clube analisa cada adesão. Quando for aprovada, você entra com o e-mail e a senha que acabou de criar.</p>
      <a class="btn ghost" href="<?= e(url('')) ?>">Voltar ao início</a>
    </section>
    <?php
    page_end();
    exit;
}

$parceirosAtivos = array_column(all('SELECT nome FROM parceiros WHERE ativo = 1 ORDER BY nome'), 'nome', 'nome');
$tipoSel = old('tipo', 'empresario');
page_start(['title' => 'Pedir adesão', 'layout' => 'public']);
?>
<section class="stack">
  <p class="kicker">Adesão em 2 minutos</p>
  <h1 class="h1">Faça parte do Conecta Zona Sul</h1>
  <p class="lede">Preencha os dados abaixo. A gestão aprova o cadastro e você recebe acesso à carteirinha e aos benefícios.</p>
</section>
<?php if ($erros): ?>
  <div class="flash bad" role="alert"><b>Confira o formulário:</b><br><?= implode('<br>', array_map('e', $erros)) ?></div>
<?php endif; ?>
<?= form_open('adesao', 'class="form"') ?>
  <fieldset class="opts">
    <legend class="legend">Como você quer participar?</legend>
    <label class="opt"><input type="radio" name="tipo" value="empresario" <?= $tipoSel === 'empresario' ? 'checked' : '' ?>><span><b>Sou empresário</b><small>Minha empresa entra como parceira, oferece benefícios e paga a mensalidade.</small></span></label>
    <label class="opt"><input type="radio" name="tipo" value="equipe" <?= $tipoSel === 'equipe' ? 'checked' : '' ?>><span><b>Trabalho em uma empresa da rede</b><small>Sem mensalidade: quem paga é a empresa.</small></span></label>
    <label class="opt"><input type="radio" name="tipo" value="cliente" <?= $tipoSel === 'cliente' ? 'checked' : '' ?>><span><b>Sou cliente</b><small>Sem mensalidade. Uso os benefícios abertos a todos os membros.</small></span></label>
  </fieldset>

  <div class="card form">
    <h2 class="h2">Seus dados</h2>
    <?= field('nome', 'Nome completo', ['required' => true, 'attrs' => 'autocomplete="name"']) ?>
    <div class="fields2">
      <?= field('email', 'E-mail', ['type' => 'email', 'required' => true, 'attrs' => 'autocomplete="email"']) ?>
      <?= field('telefone', 'WhatsApp com DDD', ['type' => 'tel', 'required' => true, 'attrs' => 'autocomplete="tel" placeholder="(11) 90000-0000"']) ?>
    </div>
    <?= field('bairro', 'Bairro', ['type' => 'select', 'required' => true, 'options' => opcoes_bairros(), 'placeholder' => 'Escolha o bairro']) ?>
  </div>

  <div class="card form" data-show-when="tipo=empresario">
    <h2 class="h2">Sua empresa</h2>
    <?= field('empresa', 'Nome da empresa', ['attrs' => 'data-req']) ?>
    <?= field('categoria_id', 'Categoria', ['type' => 'select', 'options' => opcoes_categorias(), 'placeholder' => 'Escolha a categoria', 'attrs' => 'data-req']) ?>
    <?= field('descricao', 'O que a empresa faz, em uma frase', ['attrs' => 'maxlength="255"']) ?>
    <?= field('servicos', 'Se presta serviços sob demanda, quais serviços oferece e como atende', ['attrs' => 'maxlength="255"', 'hint' => 'Ex.: abertura de empresa e contabilidade mensal, presencial e online.']) ?>
    <?= field('instagram', 'Instagram da empresa', ['attrs' => 'placeholder="@suaempresa"']) ?>
    <fieldset class="opts">
      <legend class="legend">Plano</legend>
      <label class="opt"><input type="radio" name="plano" value="padrao" <?= old('plano', 'padrao') === 'padrao' ? 'checked' : '' ?>><span><b>Padrão · <?= e(brl(valor_plano('padrao'))) ?>/mês</b><small>Outras empresas da mesma categoria podem participar.</small></span></label>
      <label class="opt"><input type="radio" name="plano" value="exclusivo" <?= old('plano') === 'exclusivo' ? 'checked' : '' ?>><span><b>Exclusivo · <?= e(brl(valor_plano('exclusivo'))) ?>/mês</b><small>Nenhum concorrente da sua categoria entra a menos de <?= e(km(raio_km())) ?> km. Sujeito à vaga na região.</small></span></label>
    </fieldset>
  </div>

  <div class="card form" data-show-when="tipo=equipe">
    <h2 class="h2">Onde você trabalha</h2>
    <?php if ($parceirosAtivos): ?>
      <?= field('empresa_equipe', 'Empresa da rede', ['type' => 'select', 'options' => $parceirosAtivos, 'placeholder' => 'Escolha a empresa', 'attrs' => 'data-req']) ?>
    <?php else: ?>
      <?= field('empresa_equipe', 'Empresa da rede', ['attrs' => 'data-req']) ?>
    <?php endif; ?>
  </div>

  <div class="card form">
    <h2 class="h2">Como chegou até nós</h2>
    <?= field('indicado_por', 'Quem indicou você? (opcional)', ['hint' => 'Nome da pessoa ou da empresa da rede.']) ?>
    <?= field('origem', 'Por onde conheceu o clube', ['type' => 'select', 'options' => ['Instagram' => 'Instagram', 'WhatsApp' => 'WhatsApp', 'Indicação' => 'Indicação de alguém', 'Evento' => 'Evento ou encontro', 'Outro' => 'Outro']]) ?>
  </div>

  <div class="card form">
    <h2 class="h2">Crie sua senha</h2>
    <div class="fields2">
      <?= field('senha', 'Senha (mínimo 8 caracteres)', ['type' => 'password', 'required' => true, 'value' => '', 'attrs' => 'minlength="8" autocomplete="new-password"']) ?>
      <?= field('senha2', 'Repita a senha', ['type' => 'password', 'required' => true, 'value' => '', 'attrs' => 'minlength="8" autocomplete="new-password"']) ?>
    </div>
    <label class="check"><input type="checkbox" name="aceite" value="1" required><span>Concordo que o Conecta Zona Sul guarde meus dados para gerenciar a adesão, os benefícios e as indicações, conforme a LGPD.</span></label>
  </div>
  <button class="btn block" type="submit">Enviar pedido de adesão</button>
</form>
<?php page_end();
