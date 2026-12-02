<?php
$u = require_parceiro();
$p = $u['parceiro'];
$editId = input_int('editar');
if (is_post()) {
    check_csrf();
    $acao = input('acao');
    $id = input_int('id');
    if ($acao === 'salvar') {
        $dados = [
            'titulo' => mb_substr((string)input('titulo'), 0, 140),
            'tipo' => array_key_exists((string)input('tipo'), TIPOS_BENEFICIO) ? (string)input('tipo') : 'desconto',
            'valor' => max(0, min(100, input_int('valor'))),
            'publico' => array_key_exists((string)input('publico'), PUBLICOS) ? (string)input('publico') : 'todos',
            'limite' => array_key_exists((string)input('limite'), LIMITES) ? (string)input('limite') : 'sem_limite',
            'validade' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)input('validade')) ? (string)input('validade') : null,
            'regras' => mb_substr((string)input('regras'), 0, 1000),
        ];
        if (mb_strlen($dados['titulo']) < 4) {
            flash('Dê um título ao benefício, como "10% no café da manhã".', 'bad');
            keep_old();
            redirect('parceiro/beneficios', $id ? ['editar' => $id] : ['novo' => 1]);
        }
        if ($id && one('SELECT id FROM beneficios WHERE id = ? AND parceiro_id = ?', [$id, $p['id']])) {
            update('beneficios', $dados, 'id = ?', [$id]);
            flash('Benefício atualizado.');
        } else {
            insert('beneficios', $dados + ['parceiro_id' => $p['id'], 'ativo' => 1, 'criado_em' => now()]);
            flash('Benefício publicado no catálogo.');
        }
    } elseif ($acao === 'pausar' || $acao === 'ativar') {
        update('beneficios', ['ativo' => $acao === 'ativar' ? 1 : 0], 'id = ? AND parceiro_id = ?', [$id, $p['id']]);
        flash($acao === 'ativar' ? 'Benefício de volta ao catálogo.' : 'Benefício pausado. Ele saiu do catálogo.');
    }
    redirect('parceiro/beneficios');
}
$lista = all('SELECT b.*, (SELECT COUNT(*) FROM resgates r WHERE r.beneficio_id = b.id AND r.status = \'confirmado\') AS usos FROM beneficios b WHERE b.parceiro_id = ? ORDER BY b.ativo DESC, b.criado_em DESC', [$p['id']]);
$ed = $editId ? one('SELECT * FROM beneficios WHERE id = ? AND parceiro_id = ?', [$editId, $p['id']]) : null;
$mostrarForm = $ed || input('novo') === '1' || !$lista;
$v = fn($k, $d = '') => $ed[$k] ?? old($k, $d);
page_start(['title' => 'Meus benefícios', 'area' => 'parceiro', 'tab' => 'parceiro/beneficios']);
?>
<div class="row"><h1 class="h1">Meus benefícios</h1><?php if (!$mostrarForm): ?><a class="btn sm" href="<?= e(url('parceiro/beneficios', ['novo' => 1])) ?>"><?= icon('plus') ?> Novo</a><?php endif; ?></div>
<?php if ($mostrarForm): ?>
<?= form_open('parceiro/beneficios', 'class="card form"') ?>
  <input type="hidden" name="acao" value="salvar"><input type="hidden" name="id" value="<?= (int)($ed['id'] ?? 0) ?>">
  <h2 class="h2"><?= $ed ? 'Editar benefício' : 'Novo benefício' ?></h2>
  <?= field('titulo', 'Título', ['value' => $v('titulo'), 'required' => true, 'attrs' => 'maxlength="140" placeholder="Ex.: Desconto na primeira mensalidade"']) ?>
  <div class="fields2">
    <?= field('tipo', 'Tipo', ['type' => 'select', 'options' => TIPOS_BENEFICIO, 'value' => $v('tipo', $p['categoria_tipo'] === 'servico' ? 'servico' : 'desconto')]) ?>
    <?= field('valor', 'Desconto em % (se houver)', ['type' => 'number', 'value' => (string)$v('valor', '10'), 'attrs' => 'min="0" max="100"']) ?>
    <?= field('publico', 'Quem pode usar', ['type' => 'select', 'options' => PUBLICOS, 'value' => $v('publico', 'todos')]) ?>
    <?= field('limite', 'Limite de uso', ['type' => 'select', 'options' => LIMITES, 'value' => $v('limite', '1_mes')]) ?>
    <?= field('validade', 'Válido até (opcional)', ['type' => 'date', 'value' => (string)$v('validade')]) ?>
  </div>
  <?= field('regras', 'Regras (como usar, horários, o que não vale)', ['type' => 'textarea', 'value' => (string)$v('regras'), 'attrs' => 'maxlength="1000"']) ?>
  <div class="btns"><button class="btn" type="submit">Salvar e publicar</button><?php if ($lista): ?><a class="btn ghost" href="<?= e(url('parceiro/beneficios')) ?>">Cancelar</a><?php endif; ?></div>
</form>
<?php endif; ?>
<div class="list">
<?php foreach ($lista as $b): ?>
  <div class="item">
    <span class="av"><?= icon('ticket') ?></span>
    <span class="t"><b><?= e($b['titulo']) ?></b><span><?= e(selo_beneficio($b)) ?> · <?= e(LIMITES[$b['limite']] ?? '') ?> · <?= (int)$b['usos'] ?> uso<?= (int)$b['usos'] === 1 ? '' : 's' ?></span>
      <span><?= $b['ativo'] ? chip('No catálogo', 'ok') : chip('Pausado') ?></span></span>
    <span class="btns" style="justify-content:flex-end">
      <a class="btn sm ghost" href="<?= e(url('parceiro/beneficios', ['editar' => $b['id']])) ?>">Editar</a>
      <?= form_open('parceiro/beneficios', 'class="inline-form"') ?><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><button class="btn sm ghost" name="acao" value="<?= $b['ativo'] ? 'pausar' : 'ativar' ?>"><?= $b['ativo'] ? 'Pausar' : 'Ativar' ?></button></form>
    </span>
  </div>
<?php endforeach; ?>
</div>
<a class="btn ghost" href="<?= e(url('parceiro/perfil')) ?>"><?= icon('cog') ?> Dados da empresa no catálogo</a>
<?php page_end();
