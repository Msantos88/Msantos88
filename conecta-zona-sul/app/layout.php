<?php
declare(strict_types=1);

const NAV = [
    'membro' => [
        ['inicio', 'Início', 'home'],
        ['beneficios', 'Benefícios', 'ticket'],
        ['carteirinha', 'Carteirinha', 'card'],
        ['indicar', 'Indicar', 'send'],
    ],
    'parceiro' => [
        ['parceiro', 'Resumo', 'chart'],
        ['parceiro/validar', 'Validar', 'scan'],
        ['parceiro/indicacoes', 'Indicações', 'users'],
        ['parceiro/campanhas', 'Campanhas', 'mega'],
        ['parceiro/beneficios', 'Benefícios', 'ticket'],
    ],
    'gestao' => [
        ['gestao', 'Painel', 'grid'],
        ['gestao/adesoes', 'Adesões', 'users'],
        ['gestao/vagas', 'Vagas', 'map'],
        ['gestao/campanhas', 'Campanhas', 'mega'],
        ['gestao/cobranca', 'Cobrança', 'money'],
    ],
];

/**
 * Abre a página. Opções: title, area (membro|parceiro|gestao), tab, back, layout (app|public), wide, head.
 */
function page_start(array $o): void
{
    $GLOBALS['PAGE'] = $o;
    $title = $o['title'] ?? 'Conecta Zona Sul';
    $layout = $o['layout'] ?? 'app';
    $u = $layout === 'app' ? current_user() : null;
    $area = $o['area'] ?? null;
    $tab = $o['tab'] ?? ($GLOBALS['ROUTE'] ?? '');
    ?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= e($title) ?> · Conecta Zona Sul</title>
<meta name="theme-color" content="#173B7B">
<meta name="color-scheme" content="light">
<meta name="description" content="Clube de benefícios e indicações entre empresários da Zona Sul.">
<link rel="manifest" href="<?= e(url('assets/manifest.webmanifest')) ?>">
<link rel="icon" href="<?= e(url('assets/icons/icon.svg')) ?>" type="image/svg+xml">
<link rel="apple-touch-icon" href="<?= e(url('assets/icons/icon-192.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Montserrat:wght@600;700;800&display=swap">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<?= $o['head'] ?? '' ?>
</head>
<body class="<?= $layout === 'app' && $u ? 'has-nav' : 'public' ?><?= !empty($o['wide']) ? ' wide' : '' ?>" data-base="<?= e(base_path()) ?>">
<?php if ($layout === 'app' && $u): ?>
<header class="appbar">
  <a class="brand" href="<?= e(url(home_for($u))) ?>" aria-label="Início">
    <?= logo_svg() ?><span class="wm"><b>CONECTA</b><small>ZONA SUL</small></span>
  </a>
  <?php if ($u['membro'] && $u['parceiro']): ?>
  <nav class="seg area-switch" aria-label="Área">
    <a href="<?= e(url('inicio')) ?>" <?= $area === 'membro' ? 'aria-current="page"' : '' ?>>Membro</a>
    <a href="<?= e(url('parceiro')) ?>" <?= $area === 'parceiro' ? 'aria-current="page"' : '' ?>>Parceiro</a>
  </nav>
  <?php endif; ?>
  <span class="sp"></span>
  <?php $n = avisos_nao_lidos((int)$u['id']); ?>
  <a class="iconbtn bell" href="<?= e(url('avisos')) ?>" aria-label="Avisos<?= $n ? ' (' . $n . ' novos)' : '' ?>"><?= icon('bell') ?><?= $n ? '<i class="dot">' . ($n > 9 ? '9+' : $n) . '</i>' : '' ?></a>
  <a class="iconbtn" href="<?= e(url('conta')) ?>" aria-label="Minha conta"><?= icon('user') ?></a>
</header>
<?php if ($area && isset(NAV[$area])): ?>
<nav class="tabbar" aria-label="Navegação">
  <?php foreach (NAV[$area] as [$href, $label, $ic]): ?>
    <a href="<?= e(url($href)) ?>" <?= $tab === $href ? 'aria-current="page"' : '' ?>><?= icon($ic) ?><span><?= e($label) ?></span></a>
  <?php endforeach; ?>
  <?php if ($area === 'gestao'): ?>
    <a class="desk-only" href="<?= e(url('gestao/pessoas')) ?>" <?= $tab === 'gestao/pessoas' ? 'aria-current="page"' : '' ?>><?= icon('user') ?><span>Pessoas</span></a>
    <a class="desk-only" href="<?= e(url('gestao/config')) ?>" <?= $tab === 'gestao/config' ? 'aria-current="page"' : '' ?>><?= icon('cog') ?><span>Ajustes</span></a>
  <?php endif; ?>
</nav>
<?php endif; ?>
<?php else: ?>
<header class="appbar public-bar">
  <a class="brand" href="<?= e(url('')) ?>"><?= logo_svg() ?><span class="wm"><b>CONECTA</b><small>ZONA SUL</small></span></a>
  <span class="sp"></span>
  <?php if (current_user()): ?>
    <a class="btn sm ghost" href="<?= e(url(home_for(current_user()))) ?>">Abrir o clube</a>
  <?php else: ?>
    <a class="btn sm ghost" href="<?= e(url('entrar')) ?>">Entrar</a>
  <?php endif; ?>
</header>
<?php endif; ?>
<main class="main" id="conteudo">
<?php if (!empty($o['back'])): ?>
  <a class="backlink" href="<?= e(url($o['back'])) ?>"><?= icon('back') ?>Voltar</a>
<?php endif; ?>
<?php foreach (flash() as [$msg, $kind]): ?>
  <div class="flash <?= e($kind) ?>" role="status"><?= e($msg) ?></div>
<?php endforeach; ?>
<?php
}

function page_end(string $scripts = ''): void
{
    clear_old();
    ?>
</main>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<?= $scripts ?>
</body>
</html>
<?php
}

/** Formulário POST com CSRF já incluso. */
function form_open(string $action = '', string $attrs = ''): string
{
    return '<form method="post" action="' . e($action === '' ? ($_SERVER['REQUEST_URI'] ?? '') : url($action)) . '" ' . $attrs . '>' . csrf_field();
}

function field(string $name, string $label, array $o = []): string
{
    $type = $o['type'] ?? 'text';
    $val = $o['value'] ?? old($name);
    $req = !empty($o['required']) ? ' required' : '';
    $extra = $o['attrs'] ?? '';
    $hint = !empty($o['hint']) ? '<small class="muted">' . e($o['hint']) . '</small>' : '';
    $id = 'f_' . preg_replace('/\W/', '_', $name);
    if ($type === 'textarea') {
        $inp = '<textarea id="' . $id . '" name="' . e($name) . '"' . $req . ' ' . $extra . '>' . e($val) . '</textarea>';
    } elseif ($type === 'select') {
        $inp = '<select id="' . $id . '" name="' . e($name) . '"' . $req . ' ' . $extra . '>';
        if (isset($o['placeholder'])) {
            $inp .= '<option value="">' . e($o['placeholder']) . '</option>';
        }
        foreach ($o['options'] as $k => $v) {
            if (is_array($v)) {
                $inp .= '<optgroup label="' . e($k) . '">';
                foreach ($v as $kk => $vv) {
                    $inp .= '<option value="' . e($kk) . '"' . ((string)$kk === (string)$val ? ' selected' : '') . '>' . e($vv) . '</option>';
                }
                $inp .= '</optgroup>';
            } else {
                $inp .= '<option value="' . e($k) . '"' . ((string)$k === (string)$val ? ' selected' : '') . '>' . e($v) . '</option>';
            }
        }
        $inp .= '</select>';
    } else {
        $inp = '<input id="' . $id . '" type="' . e($type) . '" name="' . e($name) . '" value="' . e($val) . '"' . $req . ' ' . $extra . '>';
    }
    return '<div class="field"><label for="' . $id . '">' . e($label) . '</label>' . $inp . $hint . '</div>';
}

function opcoes_bairros(): array
{
    $o = [];
    foreach (bairros() as $b) {
        $o[$b['nome']] = $b['nome'];
    }
    return $o;
}

function opcoes_categorias(): array
{
    $o = ['Produtos e comércio' => [], 'Serviços sob demanda' => []];
    foreach (categorias() as $c) {
        $o[$c['tipo'] === 'servico' ? 'Serviços sob demanda' : 'Produtos e comércio'][$c['id']] = $c['nome'];
    }
    return $o;
}

function empty_state(string $txt): string
{
    return '<p class="empty">' . e($txt) . '</p>';
}

function stat_box(string $valor, string $rotulo): string
{
    return '<div class="stat"><b>' . e($valor) . '</b><span>' . e($rotulo) . '</span></div>';
}
