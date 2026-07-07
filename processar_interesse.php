<?php
session_start();
include 'conexao.php';

header('Content-Type: application/json');

if (!isset($_SESSION['id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuário não logado.']);
    exit();
}

if (!isset($_POST['pet_id'])) {
    echo json_encode(['success' => false, 'message' => 'ID do pet não fornecido.']);
    exit();
}

$interessado_id = $_SESSION['id'];
$pet_id = intval($_POST['pet_id']);

// 1. Obter informações do interessado (nome e telefone)
$query_interessado = "SELECT nome, telefone FROM usuarios WHERE id = ?";
$stmt_interessado = $conexao->prepare($query_interessado);
$stmt_interessado->bind_param("i", $interessado_id);
$stmt_interessado->execute();
$result_interessado = $stmt_interessado->get_result();
$interessado = $result_interessado->fetch_assoc();
$stmt_interessado->close();

if (!$interessado) {
    echo json_encode(['success' => false, 'message' => 'Erro ao obter dados do interessado.']);
    exit();
}

$interessado_nome = $interessado['nome'];
$interessado_telefone = $interessado['telefone'];

// 2. Obter informações do pet e do dono do pet
$query_pet_dono = "SELECT nome, usuario_id FROM pets WHERE id = ?";
$stmt_pet_dono = $conexao->prepare($query_pet_dono);
$stmt_pet_dono->bind_param("i", $pet_id);
$stmt_pet_dono->execute();
$result_pet_dono = $stmt_pet_dono->get_result();
$pet_data = $result_pet_dono->fetch_assoc();
$stmt_pet_dono->close();

if (!$pet_data) {
    echo json_encode(['success' => false, 'message' => 'Pet não encontrado.']);
    exit();
}

$pet_nome = $pet_data['nome'];
$dono_pet_id = $pet_data['usuario_id'];

// Evitar que o dono do pet manifeste interesse no próprio pet
if ($dono_pet_id == $interessado_id) {
    echo json_encode(['success' => false, 'message' => 'Você não pode manifestar interesse no seu próprio pet.']);
    exit();
}

// 3. Verificar se o interesse já foi manifestado para evitar duplicatas
$query_check_interesse = "SELECT COUNT(*) FROM notificacoes WHERE id_remetente = ? AND id_receptor = ? AND id_pet = ? AND mensagem LIKE '%interesse no pet%'";
$stmt_check_interesse = $conexao->prepare($query_check_interesse);
$stmt_check_interesse->bind_param("iii", $interessado_id, $dono_pet_id, $pet_id);
$stmt_check_interesse->execute();
$stmt_check_interesse->bind_result($count_interesse);
$stmt_check_interesse->fetch();
$stmt_check_interesse->close();

if ($count_interesse > 0) {
    echo json_encode(['success' => false, 'message' => 'Você já manifestou interesse neste pet.']);
    exit();
}

// 4. Inserir a notificação na tabela 'notificacoes'
$mensagem_notificacao = "O usuário " . $interessado_nome . " está interessado no pet " . $pet_nome . ". Contato: " . $interessado_telefone;
$lida = 0; // Notificação não lida por padrão

$query_insert_notif = "INSERT INTO notificacoes (id_remetente, id_receptor, id_pet, mensagem, lida, data_criacao) VALUES (?, ?, ?, ?, ?, NOW())";
$stmt_insert_notif = $conexao->prepare($query_insert_notif);
$stmt_insert_notif->bind_param("iiisi", $interessado_id, $dono_pet_id, $pet_id, $mensagem_notificacao, $lida);

if ($stmt_insert_notif->execute()) {
    echo json_encode(['success' => true, 'message' => 'Interesse enviado com sucesso! O dono do pet será notificado.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Erro ao registrar interesse: ' . $stmt_insert_notif->error]);
}

$stmt_insert_notif->close();
$conexao->close();
?>