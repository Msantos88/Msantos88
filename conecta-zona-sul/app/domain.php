<?php
declare(strict_types=1);

/* ---------- textos fixos ---------- */
const TIPOS_MEMBRO = ['empresario' => 'Empresário', 'equipe' => 'Equipe de empresa da rede', 'cliente' => 'Cliente'];
const PUBLICOS = ['empresarios' => 'Só empresários', 'empresarios_equipes' => 'Empresários e equipes', 'todos' => 'Todos os membros'];
const LIMITES = ['1_pessoa' => '1 vez por pessoa', '1_mes' => '1 vez por mês', 'sem_limite' => 'Sem limite'];
const TIPOS_BENEFICIO = ['desconto' => 'Desconto (%)', 'gratis' => 'Grátis', 'especial' => 'Condição especial', 'servico' => 'Serviço: consulta, diagnóstico ou orçamento sem custo'];
const STATUS_INDICACAO = ['enviada' => 'Enviada', 'contatada' => 'Contatada', 'fechada' => 'Negócio fechado', 'perdida' => 'Não avançou'];
const MEDALHAS = [
    ['chave' => 'bronze', 'nome' => 'Bronze', 'indicacoes' => 5, 'fechadas' => 2],
    ['chave' => 'prata', 'nome' => 'Prata', 'indicacoes' => 15, 'fechadas' => 6],
    ['chave' => 'ouro', 'nome' => 'Ouro', 'indicacoes' => 30, 'fechadas' => 12],
];
const RECOMPENSAS = [
    'empresario' => ['bronze' => 'Selo Bronze no perfil e no ranking.', 'prata' => '10% de desconto na mensalidade.', 'ouro' => '1 mês de mensalidade grátis e destaque no catálogo.'],
    'outros' => ['bronze' => 'Selo Bronze e cupom de boas-vindas.', 'prata' => 'Cupom de 10% em um parceiro à escolha.', 'ouro' => 'Brinde exclusivo de um parceiro e vaga no sorteio do mês.'],
];

function bairros(): array
{
    static $b = null;
    return $b ??= all('SELECT * FROM bairros ORDER BY nome');
}

function categorias(): array
{
    static $c = null;
    return $c ??= all('SELECT * FROM categorias ORDER BY tipo, nome');
}

function proximo_numero_membro(): string
{
    $max = (string)(val("SELECT MAX(numero) FROM membros WHERE numero LIKE 'CZS-%'") ?? '');
    $n = $max ? (int)substr($max, 4) + 1 : 1;
    return 'CZS-' . str_pad((string)$n, 4, '0', STR_PAD_LEFT);
}

function gerar_codigo_resgate(): string
{
    $alf = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $c = '';
        for ($i = 0; $i < 6; $i++) {
            $c .= $alf[random_int(0, strlen($alf) - 1)];
        }
        $c = substr($c, 0, 3) . '-' . substr($c, 3);
    } while (val('SELECT id FROM resgates WHERE codigo = ?', [$c]));
    return $c;
}

function normalizar_codigo(string $c): string
{
    $c = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $c));
    return strlen($c) === 6 ? substr($c, 0, 3) . '-' . substr($c, 3) : $c;
}

/* ---------- cobrança ---------- */
function valor_plano(string $plano): float
{
    return (float)setting($plano === 'exclusivo' ? 'valor_exclusivo' : 'valor_padrao', $plano === 'exclusivo' ? '79.90' : '49.90');
}

/** em_dia | atraso | suspenso, a partir da data até onde o parceiro pagou. */
function situacao_pagamento(?string $pagoAte): string
{
    if (!$pagoAte) {
        return 'atraso';
    }
    $dias = (int)floor((strtotime(today()) - strtotime($pagoAte)) / 86400);
    if ($dias <= (int)setting('dias_tolerancia', 7)) {
        return 'em_dia';
    }
    if ($dias <= (int)setting('dias_suspensao', 15)) {
        return 'atraso';
    }
    return 'suspenso';
}

function dias_vencido(?string $pagoAte): int
{
    if (!$pagoAte) {
        return 0;
    }
    return max(0, (int)floor((strtotime(today()) - strtotime($pagoAte)) / 86400));
}

const SITUACOES = ['em_dia' => ['Em dia', 'ok'], 'atraso' => ['Em atraso', 'warn'], 'suspenso' => ['Suspenso', 'bad']];

function chip_situacao(string $s): string
{
    [$t, $k] = SITUACOES[$s] ?? ['—', ''];
    return chip($t, $k);
}

/** Situação de acesso do membro: ativo, atraso ou suspenso (empresário depende da mensalidade da empresa). */
function situacao_membro(array $membro): string
{
    if ($membro['tipo'] === 'empresario' && $membro['parceiro_id']) {
        $p = one('SELECT pago_ate, ativo FROM parceiros WHERE id = ?', [$membro['parceiro_id']]);
        if ($p && (int)$p['ativo'] === 1) {
            return situacao_pagamento($p['pago_ate']);
        }
    }
    return 'em_dia';
}

function registrar_pagamento(int $parceiroId, float $valor, string $forma, string $pagoEm, ?int $por): void
{
    $p = one('SELECT * FROM parceiros WHERE id = ?', [$parceiroId]);
    if (!$p) {
        return;
    }
    // Estende o "pago até" em um mês a partir do vencimento atual (ou de hoje, se estava muito atrasado).
    $base = $p['pago_ate'] && situacao_pagamento($p['pago_ate']) !== 'suspenso' ? $p['pago_ate'] : today();
    $novo = date('Y-m-d', strtotime($base . ' +1 month'));
    insert('pagamentos', ['parceiro_id' => $parceiroId, 'valor' => $valor, 'referencia' => substr($base, 0, 7), 'forma' => $forma,
        'pago_em' => $pagoEm, 'registrado_por' => $por, 'criado_em' => now()]);
    update('parceiros', ['pago_ate' => $novo], 'id = ?', [$parceiroId]);
    if ($p['usuario_id']) {
        avisar((int)$p['usuario_id'], 'Pagamento de ' . brl($valor) . ' registrado. Sua mensalidade está paga até ' . fmt_date($novo) . '.', 'parceiro');
    }
}

/* ---------- benefícios ---------- */
function selo_beneficio(array $b): string
{
    return match ($b['tipo']) {
        'desconto' => $b['valor'] . '% OFF',
        'gratis' => 'GRÁTIS',
        'servico' => $b['valor'] > 0 ? $b['valor'] . '% OFF' : 'SEM CUSTO',
        default => 'ESPECIAL',
    };
}

function publico_permite(string $publico, string $tipoMembro): bool
{
    return match ($publico) {
        'empresarios' => $tipoMembro === 'empresario',
        'empresarios_equipes' => in_array($tipoMembro, ['empresario', 'equipe'], true),
        default => true,
    };
}

/** SQL base dos benefícios visíveis no catálogo: ativos, dentro da validade e de parceiros ativos e não suspensos. */
function beneficios_visiveis(string $extraWhere = '', array $params = []): array
{
    $rows = all("SELECT b.*, p.nome AS parceiro, p.bairro, p.descricao AS parceiro_desc, p.whatsapp, p.instagram, p.endereco, p.pago_ate, p.lat, p.lng,
            c.nome AS categoria, c.tipo AS categoria_tipo
        FROM beneficios b JOIN parceiros p ON p.id = b.parceiro_id LEFT JOIN categorias c ON c.id = p.categoria_id
        WHERE b.ativo = 1 AND p.ativo = 1 AND (b.validade IS NULL OR b.validade >= ?) $extraWhere
        ORDER BY p.nome", array_merge([today()], $params));
    return array_values(array_filter($rows, fn($r) => situacao_pagamento($r['pago_ate']) !== 'suspenso'));
}

/** Motivo para o membro não poder gerar código agora, ou '' se pode. */
function bloqueio_resgate(array $b, array $membro): string
{
    if (situacao_membro($membro) === 'suspenso') {
        return 'Seu acesso está suspenso por falta de pagamento da mensalidade. Fale com a gestão para regularizar.';
    }
    if (!publico_permite($b['publico'], $membro['tipo'])) {
        return 'Este benefício é para ' . mb_strtolower(PUBLICOS[$b['publico']]) . '.';
    }
    if ($membro['parceiro_id'] && (int)$membro['parceiro_id'] === (int)$b['parceiro_id']) {
        return 'Este benefício é da sua própria empresa.';
    }
    if ($b['limite'] === '1_pessoa' && val("SELECT id FROM resgates WHERE beneficio_id = ? AND membro_id = ? AND status = 'confirmado'", [$b['id'], $membro['id']])) {
        return 'Você já usou este benefício. Ele vale uma vez por pessoa.';
    }
    if ($b['limite'] === '1_mes' && val("SELECT id FROM resgates WHERE beneficio_id = ? AND membro_id = ? AND status = 'confirmado' AND confirmado_em >= ?", [$b['id'], $membro['id'], date('Y-m-01 00:00:00')])) {
        return 'Você já usou este benefício este mês. Ele volta no dia 1º.';
    }
    return '';
}

function nota_parceiro(int $parceiroId): array
{
    $r = one('SELECT AVG(r.nota) AS media, COUNT(r.nota) AS total FROM resgates r JOIN beneficios b ON b.id = r.beneficio_id WHERE b.parceiro_id = ? AND r.nota IS NOT NULL', [$parceiroId]);
    return ['media' => $r && $r['total'] ? round((float)$r['media'], 1) : null, 'total' => (int)($r['total'] ?? 0)];
}

/* ---------- campanhas ---------- */
function campanha_atual(): ?array
{
    return one('SELECT * FROM campanhas WHERE inicio <= ? AND fim >= ? ORDER BY inicio DESC, id DESC LIMIT 1', [today(), today()]);
}

function desconto_campanha(int $parceiroId): ?array
{
    $c = campanha_atual();
    if (!$c) {
        return null;
    }
    $r = one("SELECT * FROM campanha_respostas WHERE campanha_id = ? AND parceiro_id = ? AND resposta = 'aceitou'", [$c['id'], $parceiroId]);
    return $r ? ['nome' => $c['nome'], 'desconto' => (int)$r['desconto'], 'fim' => $c['fim']] : null;
}

/* ---------- indicações e medalhas ---------- */
function stats_indicacoes(int $membroId): array
{
    $r = one("SELECT COUNT(*) AS total, SUM(CASE WHEN status = 'fechada' THEN 1 ELSE 0 END) AS fechadas FROM indicacoes WHERE membro_id = ?", [$membroId]);
    return ['total' => (int)($r['total'] ?? 0), 'fechadas' => (int)($r['fechadas'] ?? 0)];
}

/** Índice da medalha atual (0 = nenhuma, 1 bronze, 2 prata, 3 ouro). */
function nivel_medalha(array $st): int
{
    $n = 0;
    foreach (MEDALHAS as $i => $m) {
        if ($st['total'] >= $m['indicacoes'] || $st['fechadas'] >= $m['fechadas']) {
            $n = $i + 1;
        }
    }
    return $n;
}

function recompensa(string $chave, string $tipoMembro): string
{
    return RECOMPENSAS[$tipoMembro === 'empresario' ? 'empresario' : 'outros'][$chave] ?? '';
}

/** Avisa o membro quando uma indicação muda de status e quando ele sobe de medalha. */
function mudar_status_indicacao(array $ind, string $novo): void
{
    $m = one('SELECT m.*, u.id AS uid FROM membros m JOIN usuarios u ON u.id = m.usuario_id WHERE m.id = ?', [$ind['membro_id']]);
    $antes = $m ? nivel_medalha(stats_indicacoes((int)$m['id'])) : 0;
    update('indicacoes', ['status' => $novo, 'atualizado_em' => now()], 'id = ?', [$ind['id']]);
    if (!$m) {
        return;
    }
    $parceiro = (string)val('SELECT nome FROM parceiros WHERE id = ?', [$ind['parceiro_id']]);
    $txt = match ($novo) {
        'contatada' => $ind['nome'] . ' foi contatado(a) pela ' . $parceiro . '.',
        'fechada' => $ind['nome'] . ' fechou negócio com a ' . $parceiro . '. Parabéns pela indicação!',
        'perdida' => 'A indicação de ' . $ind['nome'] . ' para a ' . $parceiro . ' não avançou desta vez.',
        default => '',
    };
    if ($txt) {
        avisar((int)$m['uid'], $txt, 'indicar');
    }
    $depois = nivel_medalha(stats_indicacoes((int)$m['id']));
    if ($depois > $antes) {
        $md = MEDALHAS[$depois - 1];
        avisar((int)$m['uid'], 'Você conquistou a medalha ' . $md['nome'] . '! ' . recompensa($md['chave'], $m['tipo']), 'indicar');
    }
}

/* ---------- regiões e exclusividade ---------- */
function distancia_km(?float $lat1, ?float $lng1, ?float $lat2, ?float $lng2): ?float
{
    if ($lat1 === null || $lat2 === null || $lng1 === null || $lng2 === null) {
        return null;
    }
    $r = 6371;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

function raio_km(): float
{
    return (float)setting('raio_km', 5);
}

function km(float $d): string
{
    return $d == floor($d) ? (string)(int)$d : number_format($d, 1, ',', '.');
}

function distancia_txt(float $d): string
{
    return $d < 0.3 ? 'no mesmo bairro' : 'a ' . km($d) . ' km';
}

/**
 * Conflitos de exclusividade de um parceiro (ativo ou candidato): parceiros ativos da mesma categoria
 * dentro do raio, quando algum dos dois tem (ou pede) o plano Exclusivo.
 */
function conflitos_exclusividade(array $p, ?bool $querExclusivo = null): array
{
    if (!$p['categoria_id'] || $p['lat'] === null) {
        return [];
    }
    $querEx = $querExclusivo ?? ($p['plano'] === 'exclusivo' || (int)($p['quer_exclusivo'] ?? 0) === 1);
    $out = [];
    $outros = all('SELECT * FROM parceiros WHERE ativo = 1 AND categoria_id = ? AND id <> ?', [$p['categoria_id'], $p['id'] ?? 0]);
    foreach ($outros as $o) {
        $d = distancia_km((float)$p['lat'], (float)$p['lng'], $o['lat'] !== null ? (float)$o['lat'] : null, $o['lng'] !== null ? (float)$o['lng'] : null);
        if ($d === null || $d >= raio_km()) {
            continue;
        }
        if ($querEx || $o['plano'] === 'exclusivo') {
            $out[] = ['nome' => $o['nome'], 'bairro' => $o['bairro'], 'km' => $d, 'exclusivo' => $o['plano'] === 'exclusivo'];
        }
    }
    usort($out, fn($a, $b) => $a['km'] <=> $b['km']);
    return $out;
}

/* ---------- avisos ---------- */
function avisar(int $usuarioId, string $texto, string $link = ''): void
{
    insert('avisos', ['usuario_id' => $usuarioId, 'texto' => mb_substr($texto, 0, 300), 'link' => $link, 'lido' => 0, 'criado_em' => now()]);
}

function avisar_gestao(string $texto, string $link = ''): void
{
    foreach (all("SELECT id FROM usuarios WHERE papel = 'gestao' AND status = 'ativo'") as $g) {
        avisar((int)$g['id'], $texto, $link);
    }
}

function avisos_nao_lidos(int $usuarioId): int
{
    return (int)val('SELECT COUNT(*) FROM avisos WHERE usuario_id = ? AND lido = 0', [$usuarioId]);
}

function coord_bairro(string $bairro): array
{
    $b = one('SELECT lat, lng FROM bairros WHERE nome = ?', [$bairro]);
    return $b ? [(float)$b['lat'], (float)$b['lng']] : [null, null];
}

/* ---------- QR da carteirinha ---------- */
function assinatura_membro(string $numero): string
{
    return substr(hash_hmac('sha256', $numero, (string)cfg('install_key', 'czs')), 0, 12);
}

function link_verificacao(string $numero): string
{
    return absolute_url('verificar', ['n' => $numero, 's' => assinatura_membro($numero)]);
}
