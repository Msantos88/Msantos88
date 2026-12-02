<?php
declare(strict_types=1);

function current_user(bool $refresh = false): ?array
{
    static $u = false;
    if ($refresh) {
        $u = false;
    }
    if ($u !== false) {
        return $u;
    }
    $id = (int)($_SESSION['uid'] ?? 0);
    if (!$id) {
        return $u = null;
    }
    $row = one('SELECT * FROM usuarios WHERE id = ?', [$id]);
    if (!$row || $row['status'] !== 'ativo') {
        unset($_SESSION['uid']);
        return $u = null;
    }
    $row['membro'] = one('SELECT * FROM membros WHERE usuario_id = ?', [$id]);
    $row['parceiro'] = one('SELECT p.*, c.nome AS categoria, c.tipo AS categoria_tipo FROM parceiros p LEFT JOIN categorias c ON c.id = p.categoria_id WHERE p.usuario_id = ? AND p.ativo = 1', [$id]);
    return $u = $row;
}

function is_gestao(): bool
{
    $u = current_user();
    return $u && $u['papel'] === 'gestao';
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        $_SESSION['voltar'] = $_SERVER['REQUEST_URI'] ?? '';
        flash('Entre com seu e-mail e senha para continuar.', 'info');
        redirect('entrar');
    }
    return $u;
}

function require_gestao(): array
{
    $u = require_login();
    if ($u['papel'] !== 'gestao') {
        http_response_code(403);
        flash('Esta área é só da gestão do clube.', 'bad');
        redirect(home_for($u));
    }
    return $u;
}

function require_membro(): array
{
    $u = require_login();
    if (!$u['membro']) {
        redirect(home_for($u));
    }
    return $u;
}

function require_parceiro(): array
{
    $u = require_login();
    if (!$u['parceiro']) {
        flash('Esta área é dos parceiros do clube.', 'bad');
        redirect(home_for($u));
    }
    return $u;
}

function home_for(?array $u): string
{
    if (!$u) {
        return '';
    }
    if ($u['papel'] === 'gestao') {
        return 'gestao';
    }
    return 'inicio';
}

function login_bloqueado(string $chave): bool
{
    $desde = date('Y-m-d H:i:s', time() - 15 * 60);
    return (int)val('SELECT COUNT(*) FROM tentativas_login WHERE chave = ? AND criado_em > ?', [$chave, $desde]) >= 6;
}

function tentar_login(string $email, string $senha): string
{
    $email = mb_strtolower(trim($email));
    $chave = substr($email . '|' . ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 190);
    if (login_bloqueado($chave)) {
        return 'Muitas tentativas. Espere 15 minutos e tente de novo.';
    }
    $u = one('SELECT * FROM usuarios WHERE email = ?', [$email]);
    if (!$u || !password_verify($senha, $u['senha_hash'])) {
        insert('tentativas_login', ['chave' => $chave, 'criado_em' => now()]);
        return 'E-mail ou senha incorretos.';
    }
    if ($u['status'] === 'pendente') {
        return 'Seu cadastro ainda está em análise. Você recebe um aviso quando a gestão aprovar.';
    }
    if ($u['status'] !== 'ativo') {
        return 'Este acesso não está ativo. Fale com a gestão do clube.';
    }
    q('DELETE FROM tentativas_login WHERE chave = ?', [$chave]);
    if (password_needs_rehash($u['senha_hash'], PASSWORD_DEFAULT)) {
        update('usuarios', ['senha_hash' => password_hash($senha, PASSWORD_DEFAULT)], 'id = ?', [$u['id']]);
    }
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    update('usuarios', ['ultimo_acesso' => now()], 'id = ?', [$u['id']]);
    return '';
}

function logout(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}
