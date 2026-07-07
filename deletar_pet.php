<?php
session_start();
// file_put_contents('log.txt', "Entrou no deletar_pet\n", FILE_APPEND); // Remover em produção

if (!isset($_SESSION['id'])) {
    // file_put_contents('log.txt', "Usuário não logado\n", FILE_APPEND); // Remover em produção
    header("Location: login.php");
    exit();
}

include("conexao.php");

$usuario_id = $_SESSION['id'];
$pet_id = 0;

if (isset($_GET['id']) && !empty($_GET['id'])) {
    $pet_id = intval($_GET['id']);
} else {
    // Armazena a mensagem de erro na sessão
    $_SESSION['mensagem_delete'] = ['tipo' => 'erro', 'texto' => 'Erro: ID do pet não fornecido.'];
    header("Location: perfil.php");
    exit();
}

// file_put_contents('log.txt', "Tentando deletar pet ID: $pet_id para usuario ID: $usuario_id\n", FILE_APPEND); // Remover em produção

$query_select_pet = "SELECT imagem FROM pets WHERE id = ? AND usuario_id = ?";
$stmt_select_pet = $conexao->prepare($query_select_pet);

if ($stmt_select_pet === false) {
    $_SESSION['mensagem_delete'] = ['tipo' => 'erro', 'texto' => 'Erro interno ao preparar seleção do pet.'];
    header("Location: perfil.php");
    exit();
}

$stmt_select_pet->bind_param("ii", $pet_id, $usuario_id);
$stmt_select_pet->execute();
$resultado_pet = $stmt_select_pet->get_result();

if ($resultado_pet->num_rows > 0) {
    $dados_pet = $resultado_pet->fetch_assoc();
    $caminho_imagem_a_deletar = $dados_pet['imagem'];
    $stmt_select_pet->close();

    // 1. Deletar notificações relacionadas a este pet
    $query_delete_notificacoes = "DELETE FROM notificacoes WHERE id_pet = ?";
    $stmt_delete_notificacoes = $conexao->prepare($query_delete_notificacoes);

    if ($stmt_delete_notificacoes === false) {
        $_SESSION['mensagem_delete'] = ['tipo' => 'erro', 'texto' => 'Erro interno ao preparar exclusão de notificações.'];
        header("Location: perfil.php");
        exit();
    }
    $stmt_delete_notificacoes->bind_param("i", $pet_id);
    if (!$stmt_delete_notificacoes->execute()) {
        $_SESSION['mensagem_delete'] = ['tipo' => 'erro', 'texto' => 'Erro ao deletar notificações relacionadas.'];
        header("Location: perfil.php");
        exit();
    }
    $stmt_delete_notificacoes->close();

    // 2. Prepara e executa a query para deletar o pet
    $query_delete = "DELETE FROM pets WHERE id = ? AND usuario_id = ?";
    $stmt_delete = $conexao->prepare($query_delete);

    if ($stmt_delete === false) {
        $_SESSION['mensagem_delete'] = ['tipo' => 'erro', 'texto' => 'Erro interno ao preparar exclusão do pet.'];
        header("Location: perfil.php");
        exit();
    }

    $stmt_delete->bind_param("ii", $pet_id, $usuario_id);
    
    if ($stmt_delete->execute()) {
        // Tenta deletar a imagem física do servidor
        if (!empty($caminho_imagem_a_deletar) && file_exists($caminho_imagem_a_deletar) && $caminho_imagem_a_deletar != "uploads/") {
            unlink($caminho_imagem_a_deletar); // Não precisamos verificar o sucesso do unlink aqui para não interromper o fluxo
        }

        // Armazena a mensagem de sucesso na sessão
        $_SESSION['mensagem_delete'] = ['tipo' => 'sucesso', 'texto' => 'Pet deletado com sucesso!'];
        header("Location: perfil.php");
        exit();
    } else {
        // Armazena a mensagem de erro na sessão
        $_SESSION['mensagem_delete'] = ['tipo' => 'erro', 'texto' => 'Erro ao deletar o pet do banco de dados.'];
        header("Location: perfil.php");
        exit();
    }
    $stmt_delete->close();
} else {
    // Pet não encontrado ou não pertence ao usuário logado
    $_SESSION['mensagem_delete'] = ['tipo' => 'erro', 'texto' => 'Pet não encontrado ou você não tem permissão para deletá-lo.'];
    header("Location: perfil.php");
    exit();
}

$conexao->close();
?>