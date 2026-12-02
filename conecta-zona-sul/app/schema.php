<?php
declare(strict_types=1);

/** Tabelas do sistema. {PK} e {TAIL} mudam conforme o banco (MySQL na Hostinger, SQLite em testes). */
function schema_sql(string $driver): array
{
    $pk = $driver === 'sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
    $fk = $driver === 'sqlite' ? 'INTEGER' : 'INT UNSIGNED';
    $tail = $driver === 'sqlite' ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    $t = [];
    $t[] = "CREATE TABLE configuracoes (
        chave VARCHAR(60) PRIMARY KEY,
        valor VARCHAR(255) NOT NULL
    )$tail";

    $t[] = "CREATE TABLE bairros (
        id $pk,
        nome VARCHAR(80) NOT NULL UNIQUE,
        lat DECIMAL(9,6) NOT NULL,
        lng DECIMAL(9,6) NOT NULL
    )$tail";

    $t[] = "CREATE TABLE categorias (
        id $pk,
        nome VARCHAR(80) NOT NULL UNIQUE,
        tipo VARCHAR(10) NOT NULL DEFAULT 'produto'
    )$tail";

    // papel: membro | gestao. status: pendente | ativo | recusado | bloqueado
    $t[] = "CREATE TABLE usuarios (
        id $pk,
        nome VARCHAR(120) NOT NULL,
        email VARCHAR(160) NOT NULL UNIQUE,
        telefone VARCHAR(30) NOT NULL DEFAULT '',
        senha_hash VARCHAR(255) NOT NULL,
        papel VARCHAR(10) NOT NULL DEFAULT 'membro',
        status VARCHAR(12) NOT NULL DEFAULT 'pendente',
        criado_em DATETIME NOT NULL,
        ultimo_acesso DATETIME NULL
    )$tail";

    // tipo: empresario | equipe | cliente
    $t[] = "CREATE TABLE membros (
        id $pk,
        usuario_id $fk NOT NULL UNIQUE,
        numero VARCHAR(12) NULL UNIQUE,
        tipo VARCHAR(12) NOT NULL DEFAULT 'cliente',
        empresa VARCHAR(120) NOT NULL DEFAULT '',
        bairro VARCHAR(80) NOT NULL DEFAULT '',
        indicado_por VARCHAR(120) NOT NULL DEFAULT '',
        origem VARCHAR(60) NOT NULL DEFAULT '',
        parceiro_id $fk NULL,
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
    )$tail";

    // plano: padrao | exclusivo. pago_ate decide se está em dia, em atraso ou suspenso.
    $t[] = "CREATE TABLE parceiros (
        id $pk,
        usuario_id $fk NULL,
        nome VARCHAR(120) NOT NULL,
        categoria_id $fk NULL,
        bairro VARCHAR(80) NOT NULL DEFAULT '',
        lat DECIMAL(9,6) NULL,
        lng DECIMAL(9,6) NULL,
        descricao VARCHAR(255) NOT NULL DEFAULT '',
        servicos VARCHAR(255) NOT NULL DEFAULT '',
        whatsapp VARCHAR(30) NOT NULL DEFAULT '',
        instagram VARCHAR(60) NOT NULL DEFAULT '',
        endereco VARCHAR(200) NOT NULL DEFAULT '',
        plano VARCHAR(10) NOT NULL DEFAULT 'padrao',
        quer_exclusivo INT NOT NULL DEFAULT 0,
        pago_ate DATE NULL,
        ativo INT NOT NULL DEFAULT 0,
        criado_em DATETIME NOT NULL,
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
        FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE SET NULL
    )$tail";

    // tipo: desconto | gratis | especial | servico. publico: empresarios | empresarios_equipes | todos
    $t[] = "CREATE TABLE beneficios (
        id $pk,
        parceiro_id $fk NOT NULL,
        titulo VARCHAR(140) NOT NULL,
        tipo VARCHAR(10) NOT NULL DEFAULT 'desconto',
        valor INT NOT NULL DEFAULT 0,
        publico VARCHAR(20) NOT NULL DEFAULT 'todos',
        limite VARCHAR(12) NOT NULL DEFAULT 'sem_limite',
        validade DATE NULL,
        regras TEXT NULL,
        ativo INT NOT NULL DEFAULT 1,
        criado_em DATETIME NOT NULL,
        FOREIGN KEY (parceiro_id) REFERENCES parceiros(id) ON DELETE CASCADE
    )$tail";

    // status: pendente | confirmado | cancelado
    $t[] = "CREATE TABLE resgates (
        id $pk,
        codigo VARCHAR(16) NOT NULL UNIQUE,
        beneficio_id $fk NOT NULL,
        membro_id $fk NOT NULL,
        status VARCHAR(12) NOT NULL DEFAULT 'pendente',
        criado_em DATETIME NOT NULL,
        confirmado_em DATETIME NULL,
        nota INT NULL,
        comentario VARCHAR(400) NULL,
        avaliado_em DATETIME NULL,
        FOREIGN KEY (beneficio_id) REFERENCES beneficios(id) ON DELETE CASCADE,
        FOREIGN KEY (membro_id) REFERENCES membros(id) ON DELETE CASCADE
    )$tail";

    // status: enviada | contatada | fechada | perdida
    $t[] = "CREATE TABLE indicacoes (
        id $pk,
        membro_id $fk NOT NULL,
        parceiro_id $fk NOT NULL,
        nome VARCHAR(120) NOT NULL,
        contato VARCHAR(60) NOT NULL DEFAULT '',
        observacao VARCHAR(300) NOT NULL DEFAULT '',
        status VARCHAR(12) NOT NULL DEFAULT 'enviada',
        criado_em DATETIME NOT NULL,
        atualizado_em DATETIME NOT NULL,
        FOREIGN KEY (membro_id) REFERENCES membros(id) ON DELETE CASCADE,
        FOREIGN KEY (parceiro_id) REFERENCES parceiros(id) ON DELETE CASCADE
    )$tail";

    $t[] = "CREATE TABLE campanhas (
        id $pk,
        nome VARCHAR(100) NOT NULL,
        desconto_sugerido INT NOT NULL DEFAULT 10,
        inicio DATE NOT NULL,
        fim DATE NOT NULL,
        mensagem VARCHAR(400) NOT NULL DEFAULT '',
        criado_em DATETIME NOT NULL
    )$tail";

    // resposta: aceitou | recusou
    $t[] = "CREATE TABLE campanha_respostas (
        id $pk,
        campanha_id $fk NOT NULL,
        parceiro_id $fk NOT NULL,
        resposta VARCHAR(10) NOT NULL,
        desconto INT NOT NULL DEFAULT 0,
        respondido_em DATETIME NOT NULL,
        UNIQUE (campanha_id, parceiro_id),
        FOREIGN KEY (campanha_id) REFERENCES campanhas(id) ON DELETE CASCADE,
        FOREIGN KEY (parceiro_id) REFERENCES parceiros(id) ON DELETE CASCADE
    )$tail";

    $t[] = "CREATE TABLE pagamentos (
        id $pk,
        parceiro_id $fk NOT NULL,
        valor DECIMAL(10,2) NOT NULL,
        referencia VARCHAR(7) NOT NULL,
        forma VARCHAR(20) NOT NULL DEFAULT 'pix',
        pago_em DATE NOT NULL,
        registrado_por $fk NULL,
        criado_em DATETIME NOT NULL,
        FOREIGN KEY (parceiro_id) REFERENCES parceiros(id) ON DELETE CASCADE
    )$tail";

    $t[] = "CREATE TABLE avisos (
        id $pk,
        usuario_id $fk NOT NULL,
        texto VARCHAR(300) NOT NULL,
        link VARCHAR(160) NOT NULL DEFAULT '',
        lido INT NOT NULL DEFAULT 0,
        criado_em DATETIME NOT NULL,
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
    )$tail";

    $t[] = "CREATE TABLE tentativas_login (
        id $pk,
        chave VARCHAR(190) NOT NULL,
        criado_em DATETIME NOT NULL
    )$tail";

    $t[] = 'CREATE INDEX idx_resgates_membro ON resgates (membro_id)';
    $t[] = 'CREATE INDEX idx_indicacoes_parceiro ON indicacoes (parceiro_id)';
    $t[] = 'CREATE INDEX idx_indicacoes_membro ON indicacoes (membro_id)';
    $t[] = 'CREATE INDEX idx_avisos_usuario ON avisos (usuario_id, lido)';
    $t[] = 'CREATE INDEX idx_tentativas ON tentativas_login (chave, criado_em)';
    return $t;
}

function seed_basico(): void
{
    $cfgs = [
        'raio_km' => '5',
        'valor_padrao' => '49.90',
        'valor_exclusivo' => '79.90',
        'dias_tolerancia' => '7',
        'dias_suspensao' => '15',
        'nome_clube' => 'Conecta Zona Sul',
        'whatsapp_gestao' => '',
    ];
    foreach ($cfgs as $k => $v) {
        insert('configuracoes', ['chave' => $k, 'valor' => $v]);
    }

    // Posições aproximadas do centro de cada bairro (a gestão pode ajustar o ponto de cada parceiro no mapa).
    $bairros = [
        'Santo Amaro' => [-23.6536, -46.7106], 'Brooklin' => [-23.6190, -46.6880], 'Campo Belo' => [-23.6260, -46.6690],
        'Moema' => [-23.6000, -46.6650], 'Vila Mariana' => [-23.5890, -46.6340], 'Saúde' => [-23.6180, -46.6390],
        'Jabaquara' => [-23.6470, -46.6420], 'Cursino' => [-23.6200, -46.6170], 'Ipiranga' => [-23.5900, -46.6060],
        'Cidade Ademar' => [-23.6740, -46.6530], 'Pedreira' => [-23.6970, -46.6500], 'Campo Grande' => [-23.6720, -46.6870],
        'Vila Campo Grande' => [-23.6800, -46.6800], 'Socorro' => [-23.6800, -46.7050], 'Interlagos' => [-23.7000, -46.6900],
        'Cidade Dutra' => [-23.7150, -46.7000], 'Grajaú' => [-23.7600, -46.6800], 'Vila Andrade' => [-23.6300, -46.7350],
        'Morumbi' => [-23.6000, -46.7200], 'Campo Limpo' => [-23.6400, -46.7600], 'Capão Redondo' => [-23.6700, -46.7800],
        'Jardim São Luís' => [-23.6600, -46.7400], 'Jardim Ângela' => [-23.7100, -46.7700], 'Parelheiros' => [-23.8300, -46.7300],
    ];
    foreach ($bairros as $n => [$la, $ln]) {
        insert('bairros', ['nome' => $n, 'lat' => $la, 'lng' => $ln]);
    }

    $cats = [
        'Esporte e treino' => 'produto', 'Saúde e bem-estar' => 'produto', 'Saúde mental' => 'produto', 'Odontologia' => 'produto',
        'Barbearia' => 'produto', 'Beleza e estética' => 'produto', 'Padaria e café' => 'produto', 'Restaurante' => 'produto',
        'Confeitaria' => 'produto', 'Pet' => 'produto', 'Automotivo' => 'produto', 'Moda e costura' => 'produto', 'Educação' => 'produto',
        'Contabilidade' => 'servico', 'Consultoria empresarial' => 'servico', 'Advocacia' => 'servico', 'TI e suporte' => 'servico',
        'Design e marketing' => 'servico', 'Elétrica e reparos' => 'servico', 'Seguros' => 'servico',
    ];
    foreach ($cats as $n => $tp) {
        insert('categorias', ['nome' => $n, 'tipo' => $tp]);
    }
}

/** Dados de exemplo para apresentar o sistema. Todos com "(exemplo)" ou senha conhecida, para apagar depois. */
function seed_exemplo(): void
{
    $cat = fn($n) => (int)val('SELECT id FROM categorias WHERE nome = ?', [$n]);
    $coord = fn($b) => one('SELECT lat, lng FROM bairros WHERE nome = ?', [$b]) ?: ['lat' => null, 'lng' => null];
    $hash = password_hash('exemplo123', PASSWORD_DEFAULT);
    $mesQueVem = date('Y-m-d', strtotime('+20 days'));

    $parceiros = [
        ['GF Sports', 'Esporte e treino', 'Vila Campo Grande', 'Assessoria esportiva e treinos', 'exclusivo', $mesQueVem,
            ['Desconto na primeira mensalidade de treino', 'desconto', 15, 'todos', '1_pessoa', 'Válido para novos alunos. Apresente a carteirinha digital antes de contratar.']],
        ['Barbearia Navalha Fina', 'Barbearia', 'Campo Grande', 'Corte, barba e cuidados', 'padrao', $mesQueVem,
            ['Corte e barba com desconto', 'desconto', 20, 'todos', '1_mes', 'Com hora marcada. Não acumula com outras promoções.']],
        ['Pão & Prosa', 'Padaria e café', 'Santo Amaro', 'Padaria e café da vizinhança', 'padrao', $mesQueVem,
            ['Desconto no café da manhã', 'desconto', 10, 'todos', '1_mes', 'Válido de segunda a sexta, até as 10h.']],
        ['Contabilidade Exata', 'Contabilidade', 'Santo Amaro', 'Contabilidade para pequenas empresas', 'exclusivo', $mesQueVem,
            ['Diagnóstico fiscal gratuito para empresas da rede', 'servico', 0, 'empresarios', '1_pessoa', 'Duração de 45 minutos, online ou presencial.']],
        ['Pet Casa Amiga', 'Pet', 'Interlagos', 'Banho, tosa e acessórios', 'padrao', date('Y-m-d', strtotime('-10 days')),
            ['Desconto no banho', 'desconto', 15, 'todos', '1_mes', 'Válido para cães de pequeno e médio porte.']],
        ['Auto Center Sul', 'Automotivo', 'Socorro', 'Revisão, freios e suspensão', 'padrao', date('Y-m-d', strtotime('-25 days')),
            ['Check-up de 20 itens na revisão', 'gratis', 0, 'empresarios_equipes', '1_pessoa', 'Mediante agendamento. Válido na contratação da revisão.']],
        ['Almeida Advocacia', 'Advocacia', 'Campo Grande', 'Direito empresarial e contratos', 'padrao', $mesQueVem,
            ['Primeira consulta jurídica gratuita', 'servico', 0, 'empresarios', '1_pessoa', 'Consulta inicial de até 40 minutos.']],
    ];
    $ids = [];
    $i = 0;
    foreach ($parceiros as [$nome, $c, $b, $desc, $plano, $pago, $ben]) {
        $i++;
        $email = 'parceiro' . $i . '@exemplo.com';
        $uid = insert('usuarios', ['nome' => 'Responsável ' . $nome, 'email' => $email, 'telefone' => '11999990' . str_pad((string)$i, 3, '0', STR_PAD_LEFT),
            'senha_hash' => $hash, 'papel' => 'membro', 'status' => 'ativo', 'criado_em' => now()]);
        $co = $coord($b);
        $pid = insert('parceiros', ['usuario_id' => $uid, 'nome' => $nome, 'categoria_id' => $cat($c), 'bairro' => $b, 'lat' => $co['lat'], 'lng' => $co['lng'],
            'descricao' => $desc, 'whatsapp' => '11999990' . str_pad((string)$i, 3, '0', STR_PAD_LEFT), 'instagram' => '', 'plano' => $plano,
            'pago_ate' => $pago, 'ativo' => 1, 'criado_em' => now()]);
        insert('membros', ['usuario_id' => $uid, 'numero' => proximo_numero_membro(), 'tipo' => 'empresario', 'empresa' => $nome, 'bairro' => $b,
            'origem' => 'Exemplo', 'parceiro_id' => $pid]);
        insert('beneficios', ['parceiro_id' => $pid, 'titulo' => $ben[0], 'tipo' => $ben[1], 'valor' => $ben[2], 'publico' => $ben[3], 'limite' => $ben[4],
            'validade' => date('Y-12-31', strtotime('+1 year')), 'regras' => $ben[5], 'ativo' => 1, 'criado_em' => now()]);
        $ids[$nome] = $pid;
    }

    $uid = insert('usuarios', ['nome' => 'Mariana Souza (exemplo)', 'email' => 'membro@exemplo.com', 'telefone' => '11988887777',
        'senha_hash' => $hash, 'papel' => 'membro', 'status' => 'ativo', 'criado_em' => now()]);
    $mid = insert('membros', ['usuario_id' => $uid, 'numero' => proximo_numero_membro(), 'tipo' => 'cliente', 'empresa' => '', 'bairro' => 'Santo Amaro', 'origem' => 'Exemplo']);

    $inds = [
        ['Contabilidade Exata', 'Roberto Lima', 'Quer abrir um CNPJ', 'fechada'],
        ['Pet Casa Amiga', 'Fernanda Alves', 'Banho e tosa', 'contatada'],
        ['GF Sports', 'Diego Martins', 'Treino para os filhos', 'enviada'],
    ];
    foreach ($inds as [$p, $n, $o, $s]) {
        insert('indicacoes', ['membro_id' => $mid, 'parceiro_id' => $ids[$p], 'nome' => $n, 'contato' => '', 'observacao' => $o, 'status' => $s,
            'criado_em' => now(), 'atualizado_em' => now()]);
    }

    $hoje = today();
    $cid = insert('campanhas', ['nome' => 'Natal', 'desconto_sugerido' => 15, 'inicio' => $hoje, 'fim' => date('Y-m-d', strtotime('+3 weeks')),
        'mensagem' => 'Campanha de Natal: desconto especial para os membros da rede.', 'criado_em' => now()]);
    foreach (['Barbearia Navalha Fina' => 15, 'Pão & Prosa' => 10] as $p => $d) {
        insert('campanha_respostas', ['campanha_id' => $cid, 'parceiro_id' => $ids[$p], 'resposta' => 'aceitou', 'desconto' => $d, 'respondido_em' => now()]);
    }

    $pend = [
        ['Renata Campos', 'renata@exemplo.com', 'Ateliê Renata', 'Moda e costura', 'Jabaquara', 0],
        ['Rafael Gomes', 'rafael@exemplo.com', 'Barbearia do Rafa', 'Barbearia', 'Jabaquara', 0],
        ['Helena Rocha', 'helena@exemplo.com', 'Padaria Pão Quente', 'Padaria e café', 'Santo Amaro', 1],
    ];
    foreach ($pend as [$n, $em, $emp, $c, $b, $ex]) {
        $u = insert('usuarios', ['nome' => $n, 'email' => $em, 'telefone' => '', 'senha_hash' => $hash, 'papel' => 'membro', 'status' => 'pendente', 'criado_em' => now()]);
        $co = $coord($b);
        $pid = insert('parceiros', ['usuario_id' => $u, 'nome' => $emp, 'categoria_id' => $cat($c), 'bairro' => $b, 'lat' => $co['lat'], 'lng' => $co['lng'],
            'plano' => $ex ? 'exclusivo' : 'padrao', 'quer_exclusivo' => $ex, 'ativo' => 0, 'criado_em' => now()]);
        insert('membros', ['usuario_id' => $u, 'tipo' => 'empresario', 'empresa' => $emp, 'bairro' => $b, 'origem' => 'Comentário "EU QUERO"', 'parceiro_id' => $pid]);
    }
    $u = insert('usuarios', ['nome' => 'Paulo Mendes', 'email' => 'paulo@exemplo.com', 'telefone' => '', 'senha_hash' => $hash, 'papel' => 'membro', 'status' => 'pendente', 'criado_em' => now()]);
    insert('membros', ['usuario_id' => $u, 'tipo' => 'cliente', 'bairro' => 'Socorro', 'indicado_por' => 'GF Sports', 'origem' => 'Direct do Instagram']);
}
