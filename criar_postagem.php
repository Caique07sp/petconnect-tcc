<?php
session_start();
include 'conexao.php'; // Inclua sua conexão

// VERIFICAÇÃO DE ADMIN: IMPEDE ACESSO SE NÃO FOR ADMIN
if (!isset($_SESSION['id']) || $_SESSION['tipo_usuario'] !== 'admin') {
    header('Location: painel.php'); // Redireciona para o painel se não for admin
    exit;
}

$mensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = $_POST['titulo'];
    $conteudo = $_POST['conteudo'];
    $autor = $_SESSION['nome']; // O nome do admin logado será o autor da postagem

    // Inserção da postagem na tabela 'noticias' (ou o nome da sua tabela de posts)
    $stmt = $conexao->prepare("INSERT INTO noticias (titulo, conteudo, autor, data_publicacao) VALUES (?, ?, ?, NOW())");
    if ($stmt === false) {
        die('Erro na preparação da consulta: ' . $conexao->error);
    }
    $stmt->bind_param("sss", $titulo, $conteudo, $autor);

    if ($stmt->execute()) {
        $mensagem = 'Postagem criada com sucesso!';
        // Opcional: redirecionar para a página de gerenciamento de postagens após a criação
        // header('Location: admin_postagens.php?status=criado');
        // exit();
    } else {
        $mensagem = 'Erro ao criar postagem: ' . $stmt->error;
    }
    $stmt->close();
}
$conexao->close(); // Fecha a conexão
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar Nova Postagem</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #d0b1fa; color: #2B2232; margin: 0; padding: 20px; }
        .container { max-width: 800px; margin: 40px auto; background-color: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        h1 { color: #6F3880; text-align: center; margin-bottom: 25px; }
        form label { display: block; margin-bottom: 8px; font-weight: 600; color: #5D4C64; }
        form input[type="text"], form textarea {
            width: 100%;
            padding: 12px;
            margin-bottom: 20px;
            border: 1px solid #C9A6D5;
            border-radius: 8px;
            font-size: 16px;
            box-sizing: border-box;
        }
        form textarea { min-height: 250px; resize: vertical; }
        form button {
            background-color: #9E50B1;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-size: 18px;
            font-weight: 600;
            transition: background-color 0.3s ease;
            display: block;
            width: 100%;
        }
        form button:hover { background-color: #B469C6; }
        .mensagem-sucesso { background-color: #e6ffe6; color: #339933; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; border: 1px solid #8cc68c; }
        .mensagem-erro { background-color: #ffe6e6; color: #cc0000; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; border: 1px solid #e68a8a; }
        .back-link { display: block; text-align: center; margin-top: 20px; color: #6F3880; text-decoration: none; font-weight: 500; }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Criar Nova Postagem</h1>
        <?php if ($mensagem): ?>
            <p class="<?php echo (strpos($mensagem, 'sucesso') !== false) ? 'mensagem-sucesso' : 'mensagem-erro'; ?>">
                <?php echo htmlspecialchars($mensagem); ?>
            </p>
        <?php endif; ?>
        <form action="criar_postagem.php" method="post">
            <label for="titulo">Título da Postagem:</label>
            <input type="text" id="titulo" name="titulo" required>

            <label for="conteudo">Conteúdo da Postagem:</label>
            <textarea id="conteudo" name="conteudo" rows="15" required></textarea>

            <button type="submit">Publicar Postagem</button>
        </form>
        <a href="painel.php" class="back-link"><i class="fas fa-arrow-left"></i> Voltar ao Painel</a>
    </div>
</body>
</html>