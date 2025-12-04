<?php
require_once 'C:/xampp/setup_scripts/conexaoServer.php';

// Nome do banco
$nomeBanco = "consultorio";

// Criar banco de dados
if ($conn->query("CREATE DATABASE IF NOT EXISTS $nomeBanco") !== TRUE) {
    die("Erro ao criar o banco de dados: " . $conn->error);
}

// Selecionar banco
if (!$conn->select_db($nomeBanco)) {
    die("Erro ao selecionar o banco de dados: " . $conn->error);
}

// ===============================
// CRIAÇÃO DAS TABELAS
// ===============================

// Administrador
$conn->query("
CREATE TABLE IF NOT EXISTS administrador (
    id_admin INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    cpf VARCHAR(100) NOT NULL UNIQUE,
    telefone VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    tipo VARCHAR(50) NOT NULL DEFAULT 'admin'
);
");

// Recepcionista
$conn->query("
CREATE TABLE IF NOT EXISTS recepcionista (
    id_recepcionista INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    cpf VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    telefone VARCHAR(100) NOT NULL,
    senha VARCHAR(255) NOT NULL,
    tipo VARCHAR(50) NOT NULL DEFAULT 'recepcao'
);
");

// Paciente
$conn->query("
CREATE TABLE IF NOT EXISTS paciente (
    id_paciente INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    data_nascimento DATE NOT NULL,
    cpf VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    telefone VARCHAR(100) NOT NULL,
    endereco VARCHAR(150) NOT NULL
);
");

// Especialidade
$conn->query("
CREATE TABLE IF NOT EXISTS especialidade (
    id_especialidade INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL UNIQUE
);
");

// Médicos
$conn->query("
CREATE TABLE IF NOT EXISTS medicos (
    id_medico INT AUTO_INCREMENT PRIMARY KEY,
    crm VARCHAR(150) UNIQUE NOT NULL,
    nome VARCHAR(100) NOT NULL,
    cpf VARCHAR(100) NOT NULL UNIQUE,
    telefone VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    tipo VARCHAR(50) NOT NULL DEFAULT 'medico'
);
");

// Relação médico ↔ especialidade
$conn->query("
CREATE TABLE IF NOT EXISTS medico_especialidade (
    id_medico INT NOT NULL,
    id_especialidade INT NOT NULL,
    PRIMARY KEY (id_medico, id_especialidade),
    FOREIGN KEY (id_medico) REFERENCES medicos(id_medico) ON DELETE CASCADE,
    FOREIGN KEY (id_especialidade) REFERENCES especialidade(id_especialidade) ON DELETE CASCADE
);
");

// Agenda dos médicos
$conn->query("
CREATE TABLE IF NOT EXISTS agenda (
    id_agenda INT AUTO_INCREMENT PRIMARY KEY,
    dia_semana VARCHAR(20) NOT NULL,
    data_agenda DATE NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fim TIME NOT NULL,
    fk_id_medico INT NOT NULL,
    FOREIGN KEY (fk_id_medico) REFERENCES medicos(id_medico) ON DELETE CASCADE
);
");

// Agendamento (corrigido)
$conn->query("
CREATE TABLE IF NOT EXISTS agendamento (
    id_agendamento INT AUTO_INCREMENT PRIMARY KEY,
    fk_id_paciente INT NOT NULL,
    fk_id_agenda INT NOT NULL,
    dia_consulta DATE NOT NULL,
    data_agendamento DATETIME DEFAULT CURRENT_TIMESTAMP,
    hora_agendada TIME NOT NULL,
    status ENUM('pendente', 'pago', 'cancelado', 'finalizado') DEFAULT 'pendente',
    observacoes TEXT,
    FOREIGN KEY (fk_id_paciente) REFERENCES paciente(id_paciente) ON DELETE CASCADE,
    FOREIGN KEY (fk_id_agenda) REFERENCES agenda(id_agenda) ON DELETE CASCADE,
    UNIQUE KEY unique_agenda_dia_hora (fk_id_agenda, dia_consulta, hora_agendada)
);
");

// Consultas (com histórico)
$conn->query("
CREATE TABLE IF NOT EXISTS consulta (
    id_consulta INT AUTO_INCREMENT PRIMARY KEY,
    data_hora DATETIME NOT NULL,
    status ENUM('pendente', 'confirmada', 'cancelada', 'concluída') DEFAULT 'pendente',
    observacoes TEXT,
    sintomas TEXT,
    diagnostico TEXT,
    prescricao TEXT,
    exames_solicitados TEXT,
    fk_id_paciente INT NOT NULL,
    fk_id_medico INT NOT NULL,
    fk_id_agenda INT NOT NULL,
    FOREIGN KEY (fk_id_paciente) REFERENCES paciente(id_paciente) ON DELETE CASCADE,
    FOREIGN KEY (fk_id_medico) REFERENCES medicos(id_medico) ON DELETE CASCADE,
    FOREIGN KEY (fk_id_agenda) REFERENCES agenda(id_agenda) ON DELETE CASCADE
);
");

// Pagamentos
$conn->query("
CREATE TABLE IF NOT EXISTS pagamentos (
    id_pagamento INT AUTO_INCREMENT PRIMARY KEY,
    data_pagamento DATE,
    valor DECIMAL(10,2) NOT NULL,
    forma_de_pagamento VARCHAR(50) NOT NULL,
    status ENUM('pendente', 'pago', 'cancelado') DEFAULT 'pendente',
    fk_id_consulta INT NOT NULL,
    FOREIGN KEY (fk_id_consulta) REFERENCES consulta(id_consulta) ON DELETE CASCADE
);
");

// Histórico clínico
$conn->query("
CREATE TABLE IF NOT EXISTS historico_clinico (
    id_historico INT AUTO_INCREMENT PRIMARY KEY,
    fk_id_paciente INT NOT NULL,
    fk_id_medico INT NOT NULL,
    data_registro DATETIME DEFAULT CURRENT_TIMESTAMP,
    sintomas TEXT,
    diagnostico TEXT,
    prescricao TEXT,
    observacoes TEXT,
    FOREIGN KEY (fk_id_paciente) REFERENCES paciente(id_paciente) ON DELETE CASCADE,
    FOREIGN KEY (fk_id_medico) REFERENCES medicos(id_medico) ON DELETE CASCADE
);
");

// Popula especialidades se vazio
$result = $conn->query("SELECT COUNT(*) AS total FROM especialidade");
$row = $result->fetch_assoc();
if ($row['total'] == 0) {
    $especialidades = [
        'Cardiologia', 'Dermatologia', 'Ginecologia', 'Pediatria',
        'Ortopedia', 'Psiquiatria', 'Oftalmologia', 'Endocrinologia',
        'Neurologia', 'Clínico Geral'
    ];
    $stmt = $conn->prepare("INSERT INTO especialidade (nome) VALUES (?)");
    foreach ($especialidades as $esp) {
        $stmt->bind_param("s", $esp);
        $stmt->execute();
    }
    $stmt->close();
}

// Admin padrão
$result = $conn->query("SELECT COUNT(*) AS total FROM administrador");
$row = $result->fetch_assoc();
if ($row['total'] == 0) {
    $senhaAdmin = password_hash('admin', PASSWORD_BCRYPT);
    $conn->query("INSERT INTO administrador (nome, cpf, telefone, email, senha, tipo)
                  VALUES ('Administrador', '00000000000', '00000000000', 'admin', '$senhaAdmin', 'admin')");
}

echo "✅ Banco de dados 'consultorio' criado e corrigido com sucesso!";
?>
