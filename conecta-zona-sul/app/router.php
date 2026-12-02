<?php
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$bp = base_path();
if ($bp !== '' && str_starts_with($path, $bp)) {
    $path = substr($path, strlen($bp));
}
$path = trim($path, '/');
if ($path === 'index.php') {
    $path = '';
}

$routes = [
    '' => 'publico/home',
    'entrar' => 'publico/entrar',
    'sair' => 'publico/sair',
    'adesao' => 'publico/adesao',
    'verificar' => 'publico/verificar',
    'instalar' => 'publico/instalar',
    'sw.js' => 'publico/sw',

    'inicio' => 'membro/inicio',
    'beneficios' => 'membro/beneficios',
    'beneficio' => 'membro/beneficio',
    'resgate' => 'membro/resgate',
    'resgates' => 'membro/resgates',
    'carteirinha' => 'membro/carteirinha',
    'indicar' => 'membro/indicar',
    'avisos' => 'membro/avisos',
    'conta' => 'membro/conta',

    'parceiro' => 'parceiro/resumo',
    'parceiro/validar' => 'parceiro/validar',
    'parceiro/indicacoes' => 'parceiro/indicacoes',
    'parceiro/campanhas' => 'parceiro/campanhas',
    'parceiro/beneficios' => 'parceiro/beneficios',
    'parceiro/perfil' => 'parceiro/perfil',

    'gestao' => 'gestao/painel',
    'gestao/adesoes' => 'gestao/adesoes',
    'gestao/vagas' => 'gestao/vagas',
    'gestao/campanhas' => 'gestao/campanhas',
    'gestao/cobranca' => 'gestao/cobranca',
    'gestao/pessoas' => 'gestao/pessoas',
    'gestao/parceiro' => 'gestao/parceiro',
    'gestao/config' => 'gestao/config',
];

if (!isset($routes[$path])) {
    if (!cfg('db')) {
        redirect('instalar');
    }
    not_found();
}

$page = $routes[$path];

// Sem config.php ou sem tabelas: só a instalação funciona.
if ($page !== 'publico/instalar' && $page !== 'publico/sw' && (!cfg('db') || !db_installed())) {
    redirect('instalar');
}

$GLOBALS['ROUTE'] = $path;
require APP . '/pages/' . $page . '.php';
