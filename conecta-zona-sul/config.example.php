<?php
// Copie este arquivo para config.php e preencha com os dados do banco criado no hPanel da Hostinger.
return [
    'db' => [
        'driver' => 'mysql',          // 'mysql' na Hostinger; 'sqlite' só para testes locais
        'host' => 'localhost',
        'name' => 'u000000000_conecta', // nome do banco (hPanel > Bancos de dados MySQL)
        'user' => 'u000000000_conecta', // usuário do banco
        'pass' => 'troque-esta-senha',
        'sqlite_path' => __DIR__ . '/storage/conecta.sqlite',
    ],
    // Endereço público do sistema, sem barra no final. Ex.: https://app.conectazonasul.com.br
    'base_url' => 'https://app.conectazonasul.com.br',
    // Chave para liberar a página /instalar. Troque por um texto longo e só seu.
    'install_key' => 'troque-por-uma-chave-longa',
    'timezone' => 'America/Sao_Paulo',
    'debug' => false,
];
