<?php
session_start();
include 'conexao.php'; // Inclua sua conexão com o banco de dados

// Verifica se o usuário está logado e é admin
if (!isset($_SESSION['id']) || ($_SESSION['tipo'] ?? 'padrao') !== 'admin') {
    header("Location: login.php");
    exit();
}

$usuario_logado_id = $_SESSION['id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $post_id = $_POST['id'] ?? null;

    if (!$post_id || !is_numeric($post_id)) {
        header("Location: admin_postagens.php?status=erro&mensagem_erro=" . urlencode("ID da postagem inválido."));
        exit();
    }

    // Primeiro, busca o caminho da imagem para deletá-la do servidor
    $query_imagem = "SELECT imagem FROM postagens WHERE id = ? AND usuario_id = ?";
    $stmt_imagem = $conexao->prepare($query_imagem);
    if ($stmt_imagem === false) {
        header("Location: admin_postagens.php?status=erro&mensagem_erro=" . urlencode("Erro ao preparar consulta de imagem: " . $conexao->error));
        exit();
    }
    $stmt_imagem->bind_param("ii", $post_id, $usuario_logado_id);
    $stmt_imagem->execute();
    $resultado_imagem = $stmt_imagem->get_result();
    $postagem_imagem = $resultado_imagem->fetch_assoc();
    $stmt_imagem->close();

    // Deleta a postagem do banco de dados
    $stmt = $conexao->prepare("DELETE FROM postagens WHERE id = ? AND usuario_id = ?");
    if ($stmt === false) {
        header("Location: admin_postagens.php?status=erro&mensagem_erro=" . urlencode("Erro ao preparar exclusão: " . $conexao->error));
        exit();
    }
    $stmt->bind_param("ii", $post_id, $usuario_logado_id);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            // Se a postagem foi deletada com sucesso, tenta deletar a imagem do servidor
            if ($postagem_imagem && !empty($postagem_imagem['imagem']) && file_exists($postagem_imagem['imagem'])) {
                unlink($postagem_imagem['imagem']);
            }
            header("Location: admin_postagens.php?status=sucesso_exclusao");
        } else {
            // Postagem não encontrada ou não pertence ao admin logado
            header("Location: admin_postagens.php?status=erro&mensagem_erro=" . urlencode("Postagem não encontrada ou você não tem permissão para excluí-la."));
        }
    } else {
        header("Location: admin_postagens.php?status=erro&mensagem_erro=" . urlencode("Erro ao excluir postagem: " . $stmt->error));
    }

    $stmt->close();
    $conexao->close();
} else {
    header("Location: admin_postagens.php?status=erro&mensagem_erro=" . urlencode("Requisição inválida."));
    exit();
}
?>