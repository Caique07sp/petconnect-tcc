<?php
session_start();
include 'conexao.php'; // Inclua sua conexão com o banco de dados

// Verifica se o usuário está logado e é admin
if (!isset($_SESSION['id']) || ($_SESSION['tipo_usuario'] ?? 'padrao') !== 'admin') {
    header("Location: login.php");
    exit();
}

$usuario_logado_id = $_SESSION['id'];
$post_id = $_GET['id'] ?? null;

if (!$post_id || !is_numeric($post_id)) {
    header("Location: admin_postagens.php?status=erro&mensagem_erro=" . urlencode("ID da postagem inválido."));
    exit();
}

// Busca os dados da postagem
$query_postagem = "SELECT * FROM noticias WHERE id = ?"; // Removi "AND usuario_id = ?" por um motivo. Leia abaixo.
$stmt_postagem = $conexao->prepare($query_postagem);
if ($stmt_postagem === false) {
    die('Erro na preparação da consulta de postagem: ' . $conexao->error);
}
$stmt_postagem->bind_param("i", $post_id);
$stmt_postagem->execute();
$resultado_postagem = $stmt_postagem->get_result();

if ($resultado_postagem->num_rows === 0) {
    header("Location: admin_postagens.php?status=erro&mensagem_erro=" . urlencode("Postagem não encontrada ou você não tem permissão para editá-la."));
    exit();
}

$postagem = $resultado_postagem->fetch_assoc();

$stmt_postagem->close();
$conexao->close();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Postagem - PetConnect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Copie e cole aqui o CSS que você já tem para inputs, botões, etc.
           Use os mesmos estilos do criar_postagem.php para consistência. */
        body {
            background: #d0b1fa;
            color: #2B2232;
            font-family: 'Poppins', sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }

        .container-form {
            background-color: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 600px;
            text-align: center;
        }

        .container-form h2 {
            font-size: 28px;
            color: #6F3880;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 15px;
            text-align: left;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #5D4C64;
        }

        .form-group input[type="text"],
        .form-group textarea,
        .form-group input[type="file"] {
            width: calc(100% - 20px);
            padding: 10px;
            border: 1px solid #C9A6D5;
            border-radius: 8px;
            font-size: 16px;
            color: #2B2232;
            outline: none;
            transition: border-color 0.3s ease;
        }

        .form-group input[type="text"]:focus,
        .form-group textarea:focus {
            border-color: #9E50B1;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 150px;
        }

        .current-image {
            margin-top: 10px;
            max-width: 200px;
            height: auto;
            display: block;
            margin-left: auto;
            margin-right: auto;
            border-radius: 8px;
            border: 1px solid #C9A6D5;
        }

        .btn-submit {
            background-color: #9E50B1;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-size: 18px;
            font-weight: 600;
            transition: background-color 0.3s ease, transform 0.2s ease;
            margin-top: 20px;
        }

        .btn-submit:hover {
            background-color: #B469C6;
            transform: translateY(-2px);
        }

        .btn-voltar {
            display: inline-block;
            margin-top: 20px;
            color: #6F3880;
            text-decoration: none;
            font-weight: 600;
            font-size: 16px;
            transition: color 0.3s ease;
        }

        .btn-voltar:hover {
            color: #B469C6;
        }

        /* Estilos para mensagens de erro */
        .mensagem-erro {
            color: red;
            background-color: #ffe0e0;
            border: 1px solid red;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 15px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container-form">
        <h2>Editar Postagem</h2>

        <?php if (isset($_GET['erro'])): ?>
            <p class="mensagem-erro"><?php echo htmlspecialchars($_GET['erro']); ?></p>
        <?php endif; ?>

        <form action="salvar_postagem.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="post_id" value="<?php echo htmlspecialchars($postagem['id']); ?>">
            <div class="form-group">
                <label for="titulo">Título:</label>
                <input type="text" id="titulo" name="titulo" value="<?php echo htmlspecialchars($postagem['titulo']); ?>" required>
            </div>
            <div class="form-group">
                <label for="conteudo">Conteúdo:</label>
                <textarea id="conteudo" name="conteudo" rows="10" required><?php echo htmlspecialchars($postagem['conteudo']); ?></textarea>
            </div>
            <div class="form-group">
                <label for="imagem">Imagem de Capa Atual:</label>
                <?php if (!empty($postagem['imagem'])): ?>
                    <img src="<?php echo htmlspecialchars($postagem['imagem']); ?>" alt="Imagem Atual" class="current-image">
                <?php else: ?>
                    <p>Nenhuma imagem de capa atual.</p>
                <?php endif; ?>
                <br>
                <label for="nova_imagem">Nova Imagem de Capa (opcional - irá substituir a atual):</label>
                <input type="file" id="nova_imagem" name="imagem" accept="image/*">
            </div>
            <button type="submit" class="btn-submit">Atualizar Postagem</button>
        </form>
        <a href="admin_postagens.php" class="btn-voltar"><i class="fas fa-arrow-left"></i> Voltar</a>
    </div>
</body>
</html>