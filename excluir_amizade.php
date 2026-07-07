<?php
session_start();
include 'conexao.php'; // Sua conexão com o banco de dados

header('Content-Type: application/json'); // Responde em JSON

// Verifica se o usuário está logado
if (!isset($_SESSION['id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuário não logado.']);
    exit();
}

// Verifica se o ID do amigo a ser excluído foi enviado
if (!isset($_POST['amigo_id'])) {
    echo json_encode(['success' => false, 'message' => 'ID do amigo não especificado.']);
    exit();
}

$usuario_logado_id = $_SESSION['id'];
$amigo_id = intval($_POST['amigo_id']);

// Valida se o ID do amigo é diferente do ID do usuário logado
if ($amigo_id === $usuario_logado_id) {
    echo json_encode(['success' => false, 'message' => 'Você não pode excluir a si mesmo como amigo!']);
    exit();
}

// Prepara a consulta para deletar a amizade
// Deleta onde (o remetente sou eu E o receptor é o amigo) OU (o remetente é o amigo E o receptor sou eu)
$query = "DELETE FROM amizades 
          WHERE (id_remetente = ? AND id_receptor = ?) 
             OR (id_remetente = ? AND id_receptor = ?)";

$stmt = $conexao->prepare($query);
$stmt->bind_param("iiii", $usuario_logado_id, $amigo_id, $amigo_id, $usuario_logado_id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'Amizade excluída com sucesso!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Amizade não encontrada ou já excluída.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Erro ao excluir amizade: ' . $conexao->error]);
}

$stmt->close();
$conexao->close();
?>