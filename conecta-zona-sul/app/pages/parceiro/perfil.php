<?php
$u = require_parceiro();
$p = $u['parceiro'];
if (is_post()) {
    check_csrf();
    update('parceiros', [
        'descricao' => mb_substr((string)input('descricao'), 0, 255),
        'servicos' => mb_substr((string)input('servicos'), 0, 255),
        'whatsapp' => mb_substr((string)input('whatsapp'), 0, 30),
        'instagram' => mb_substr((string)input('instagram'), 0, 60),
        'endereco' => mb_substr((string)input('endereco'), 0, 200),
    ], 'id = ?', [$p['id']]);
    flash('Dados da empresa atualizados.');
    redirect('parceiro/perfil');
}
page_start(['title' => 'Dados da empresa', 'area' => 'parceiro', 'tab' => 'parceiro/beneficios', 'back' => 'parceiro/beneficios']);
?>
<h1 class="h1"><?= e($p['nome']) ?></h1>
<p class="muted small"><?= e($p['categoria']) ?> · <?= e($p['bairro']) ?>. Para mudar nome, categoria ou bairro, fale com a gestão (isso afeta a exclusividade).</p>
<?= form_open('parceiro/perfil', 'class="card form"') ?>
  <?= field('descricao', 'O que a empresa faz, em uma frase', ['value' => $p['descricao'], 'attrs' => 'maxlength="255"']) ?>
  <?= field('servicos', 'Serviços sob demanda e forma de atendimento', ['value' => $p['servicos'], 'attrs' => 'maxlength="255"']) ?>
  <div class="fields2">
    <?= field('whatsapp', 'WhatsApp de atendimento', ['type' => 'tel', 'value' => $p['whatsapp']]) ?>
    <?= field('instagram', 'Instagram', ['value' => $p['instagram'], 'attrs' => 'placeholder="@suaempresa"']) ?>
  </div>
  <?= field('endereco', 'Endereço (para o botão "Como chegar")', ['value' => $p['endereco']]) ?>
  <button class="btn" type="submit">Salvar</button>
</form>
<?php page_end();
