<?php
// Conexão com o banco de dados SQLite
$pasta_banco = __DIR__ . '/banco';
if (!is_dir($pasta_banco)) {
    mkdir($pasta_banco, 0775, true);
}

$caminho_banco = $pasta_banco . '/estrela_pet.sqlite';
$banco_novo = !file_exists($caminho_banco);

$pdo = new PDO('sqlite:' . $caminho_banco);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('PRAGMA foreign_keys = ON;');

// Cria as tabelas se ainda não existirem
$arquivo_sql = $pasta_banco . '/schema.sql';
if (file_exists($arquivo_sql)) {
    $pdo->exec(file_get_contents($arquivo_sql));
}

// Cria o usuário administrador padrão se não existir nenhum
$total_usuarios = $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
if ($total_usuarios == 0) {
    $stmt = $pdo->prepare('INSERT INTO usuarios (nome, email, senha_hash, perfil) VALUES (?, ?, ?, ?)');
    $stmt->execute([
        'Administrador Estrela Pet',
        'admin@estrelapet.com.br',
        password_hash('admin123', PASSWORD_DEFAULT),
        'admin'
    ]);
}

// Insere dados iniciais de exemplo quando o banco é novo
$total_tutores = $pdo->query('SELECT COUNT(*) FROM tutores')->fetchColumn();
if ($banco_novo || $total_tutores == 0) {
    $tutores_iniciais = [
        ['Mariana Alves', '111.222.333-44', '(11) 98765-4321', 'mariana.alves@emailficticio.com', 'Rua das Palmeiras, 120 - Polvilho, Cajamar - SP', '2026-11-10'],
        ['Rafael Moreira', '222.333.444-55', '(11) 97654-3210', 'rafael.moreira@emailficticio.com', 'Av. Jordano Mendes, 450 - Jordanésia, Cajamar - SP', '2026-11-14'],
        ['Camila Santos', '333.444.555-66', '(11) 96543-2109', 'camila.santos@emailficticio.com', 'Rua Vereador José Mendes, 85 - Centro, Cajamar - SP', '2026-11-18']
    ];
    $stmt = $pdo->prepare('INSERT OR IGNORE INTO tutores (nome, cpf, telefone, email, endereco, data_cadastro) VALUES (?, ?, ?, ?, ?, ?)');
    foreach ($tutores_iniciais as $t) {
        $stmt->execute($t);
    }

    $vets_iniciais = [
        ['Dra. Fernanda Costa', 'CRMV-SP 90123', 'Clínica Geral', '(11) 94444-1001', 'fernanda@estrelapetcajamar.com.br', 'Ativo'],
        ['Dr. Lucas Oliveira', 'CRMV-SP 90456', 'Cirurgia Veterinária', '(11) 94444-1002', 'lucas@estrelapetcajamar.com.br', 'Ativo'],
        ['Dra. Juliana Prado', 'CRMV-SP 90789', 'Dermatologia Pet', '(11) 94444-1003', 'juliana@estrelapetcajamar.com.br', 'Ativo']
    ];
    $stmt = $pdo->prepare('INSERT OR IGNORE INTO veterinarios (nome, crmv, especialidade, telefone, email, situacao) VALUES (?, ?, ?, ?, ?, ?)');
    foreach ($vets_iniciais as $v) {
        $stmt->execute($v);
    }

    if ($pdo->query('SELECT COUNT(*) FROM pets')->fetchColumn() == 0) {
        $pets_iniciais = [
            [1, 'Bento', 'Cachorro', 'Golden Retriever', 'Macho', '2023-04-15', 28.5, 'Dourado', 'Muito dócil, vacinação em dia.', ''],
            [2, 'Luna', 'Gato', 'Siamês', 'Fêmea', '2024-02-10', 4.2, 'Creme e marrom', 'Sensível a barulhos altos.', ''],
            [3, 'Thor', 'Cachorro', 'Bulldog Francês', 'Macho', '2022-08-22', 12.0, 'Tigrado', 'Acompanhamento respiratório anual.', ''],
            [1, 'Mel', 'Gato', 'SRD', 'Fêmea', '2025-01-05', 3.4, 'Caramelo', 'Castrada em 2025.', '']
        ];
        $stmt = $pdo->prepare('INSERT INTO pets (tutor_id, nome, especie, raca, sexo, nascimento, peso, cor, observacoes, foto) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($pets_iniciais as $p) {
            $stmt->execute($p);
        }
    }

    if ($pdo->query('SELECT COUNT(*) FROM consultas')->fetchColumn() == 0) {
        $consultas_iniciais = [
            [1, 1, 1, '2026-12-03', '09:30', 'Check-up anual e reforço vacinal', 'Tutor solicitou avaliação odontológica.', 'Confirmada'],
            [2, 2, 3, '2026-12-03', '11:00', 'Avaliação dermatológica', 'Pequena alergia próxima à orelha.', 'Agendada'],
            [3, 3, 1, '2026-12-02', '14:00', 'Retorno de rotina', 'Exames laboratoriais normais.', 'Concluída']
        ];
        $stmt = $pdo->prepare('INSERT INTO consultas (tutor_id, pet_id, veterinario_id, data_consulta, horario, descricao, observacoes, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($consultas_iniciais as $c) {
            $stmt->execute($c);
        }
    }
}

if ($pdo->query('SELECT COUNT(*) FROM prontuarios')->fetchColumn() == 0) {
    $prontuarios_iniciais = [
        [3, 1, 3, '2026-12-02', 'Quadro respiratório estável; leve sensibilidade sazonal.', 'Soro fisiológico nasal 2x ao dia por 5 dias.', 'Manter ambiente ventilado e evitar passeios em horários de calor intenso.'],
        [1, 1, 1, '2026-11-20', 'Check-up preventivo sem alterações clínicas.', 'Vacina V10 (reforço anual) e vermífugo dose única.', 'Peso ideal para a raça. Retorno em 12 meses.'],
        [2, 3, 2, '2026-11-28', 'Dermatite alérgica leve na região auricular.', 'Pomada otológica hipoalergênica 1x ao dia por 7 dias.', 'Reavaliar em 10 dias caso persista coceira.']
    ];
    $stmt = $pdo->prepare('INSERT INTO prontuarios (pet_id, veterinario_id, consulta_id, data_atendimento, diagnostico, medicamentos_prescritos, observacoes_veterinarias) VALUES (?, ?, ?, ?, ?, ?, ?)');
    foreach ($prontuarios_iniciais as $pr) {
        $stmt->execute($pr);
    }
}

if ($pdo->query('SELECT COUNT(*) FROM estoque_medicamentos')->fetchColumn() == 0) {
    $meds_iniciais = [
        ['Vacina V10 Polivalente', 'Vacinas', 'Dose', 'LOTE-V10-26A', '2027-06-30', 18, 10],
        ['Vacina Antirrábica', 'Vacinas', 'Dose', 'LOTE-AR-26B', '2027-08-15', 4, 8],
        ['Amoxicilina Veterinária 250mg', 'Antibióticos', 'Caixa', 'LOTE-AMX-26', '2027-03-20', 12, 5],
        ['Vermífugo Amplo Espectro', 'Antiparasitários', 'Comprimido', 'LOTE-VRM-26', '2027-11-10', 3, 10],
        ['Pomada Otológica Pet', 'Dermatológico', 'Bisnaga', 'LOTE-OTO-26', '2027-05-01', 9, 4]
    ];
    $stmt = $pdo->prepare('INSERT INTO estoque_medicamentos (nome, categoria, unidade, lote, validade, quantidade_atual, estoque_minimo) VALUES (?, ?, ?, ?, ?, ?, ?)');
    foreach ($meds_iniciais as $m) {
        $stmt->execute($m);
    }

    $movs_iniciais = [
        [1, 'Entrada', 20, 'Compra inicial de estoque'],
        [1, 'Saída', 2, 'Aplicação em consultas de rotina'],
        [2, 'Entrada', 10, 'Reposição fornecedor VetSul'],
        [2, 'Saída', 6, 'Campanha de vacinação'],
        [4, 'Entrada', 15, 'Compra mensal'],
        [4, 'Saída', 12, 'Dispensa em atendimentos']
    ];
    $stmt = $pdo->prepare('INSERT INTO estoque_movimentacoes (medicamento_id, tipo, quantidade, motivo) VALUES (?, ?, ?, ?)');
    foreach ($movs_iniciais as $mv) {
        $stmt->execute($mv);
    }
}

if ($pdo->query('SELECT COUNT(*) FROM financeiro_lancamentos')->fetchColumn() == 0) {
    $lancamentos_iniciais = [
        ['Receita', 3, 'Consulta', 'Retorno de rotina - Thor (Camila Santos)', 180.00, '2026-12-02', 'PIX', 'Pago'],
        ['Receita', 1, 'Consulta + Vacina', 'Check-up anual e reforço vacinal - Bento (Mariana Alves)', 260.00, '2026-12-03', 'Cartão de Crédito', 'Pendente'],
        ['Receita', 2, 'Consulta Especialidade', 'Avaliação dermatológica - Luna (Rafael Moreira)', 220.00, '2026-12-03', 'PIX', 'Pendente'],
        ['Despesa', null, 'Insumos e Medicamentos', 'Reposição de vacinas e seringas (Fornecedor fictício)', 450.00, '2026-11-29', 'Boleto', 'Pago'],
        ['Despesa', null, 'Infraestrutura', 'Energia elétrica e água da clínica', 320.00, '2026-12-01', 'Débito Automático', 'Pago']
    ];
    $stmt = $pdo->prepare('INSERT INTO financeiro_lancamentos (tipo, consulta_id, categoria, descricao, valor, data_lancamento, forma_pagamento, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($lancamentos_iniciais as $l) {
        $stmt->execute($l);
    }
}

// Função simples para exibir texto com segurança no HTML
function texto($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

// Funções auxiliares compatíveis com o layout do sistema
function getDB() {
    global $pdo;
    return $pdo;
}

function e($valor) {
    return texto($valor);
}
