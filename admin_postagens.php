<?php
session_start();
include 'conexao.php'; // Inclua sua conexão

// VERIFICAÇÃO DE ADMIN: IMPEDE ACESSO SE NÃO FOR ADMIN
if (!isset($_SESSION['id']) || $_SESSION['tipo_usuario'] !== 'admin') {
    header('Location: painel.php'); // Redireciona para o painel se não for admin
    exit;
}

$mensagem = '';
if (isset($_GET['status'])) {
    if ($_GET['status'] == 'criado') {
        $mensagem = 'Postagem criada com sucesso!';
    } elseif ($_GET['status'] == 'editado') {
        $mensagem = 'Postagem editada com sucesso!';
    } elseif ($_GET['status'] == 'deletado') {
        $mensagem = 'Postagem deletada com sucesso!';
    }
}

// Busca todas as postagens
$query_postagens = "SELECT id, titulo, autor, data_publicacao FROM noticias ORDER BY data_publicacao DESC";
$result_postagens = mysqli_query($conexao, $query_postagens);

if ($result_postagens === false) {
    die('Erro ao buscar postagens: ' . mysqli_error($conexao));
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Postagens</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #d0b1fa; color: #2B2232; margin: 0; padding: 20px; }
        .container { max-width: 960px; margin: 40px auto; background-color: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        h1 { color: #6F3880; text-align: center; margin-bottom: 25px; }
        .btn-criar {
            background-color: #28a745; /* Verde para criar */
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
            transition: background-color 0.3s ease;
        }
        .btn-criar:hover { background-color: #218838; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        table th, table td { padding: 12px; border: 1px solid #ddd; text-align: left; }
        table th { background-color: #E1CFE9; color: #6F3880; font-weight: 600; }
        table tr:nth-child(even) { background-color: #f9f9f9; }
        .acoes { display: flex; gap: 10px; }
        .acoes a {
            padding: 6px 12px;
            border-radius: 5px;
            text-decoration: none;
            color: white;
            font-size: 0.9em;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .acoes .btn-editar { background-color: #007bff; }
        .acoes .btn-editar:hover { background-color: #0056b3; }
        .acoes .btn-deletar { background-color: #dc3545; }
        .acoes .btn-deletar:hover { background-color: #c82333; }
        .mensagem-sucesso { background-color: #e6ffe6; color: #339933; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; border: 1px solid #8cc68c; }
        .mensagem-erro { background-color: #ffe6e6; color: #cc0000; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; border: 1px solid #e68a8a; }
        .back-link { display: block; text-align: center; margin-top: 20px; color: #6F3880; text-decoration: none; font-weight: 500; }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Gerenciar Postagens</h1>
        <?php if ($mensagem): ?>
            <p class="<?php echo (strpos($mensagem, 'sucesso') !== false || strpos($mensagem, 'editado') !== false || strpos($mensagem, 'deletado') !== false) ? 'mensagem-sucesso' : 'mensagem-erro'; ?>">
                <?php echo htmlspecialchars($mensagem); ?>
            </p>
        <?php endif; ?>
        <a href="criar_postagem.php" class="btn-criar"><i class="fas fa-plus"></i> Nova Postagem</a>
        <?php if (mysqli_num_rows($result_postagens) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Título</th>
                        <th>Autor</th>
                        <th>Data de Publicação</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($postagem = mysqli_fetch_assoc($result_postagens)): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($postagem['id']); ?></td>
                            <td><?php echo htmlspecialchars($postagem['titulo']); ?></td>
                            <td><?php echo htmlspecialchars($postagem['autor']); ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($postagem['data_publicacao'])); ?></td>
                            <td class="acoes">
                                <a href="editar_postagem.php?id=<?php echo $postagem['id']; ?>" class="btn-editar"><i class="fas fa-edit"></i> Editar</a>
                                <a href="deletar_postagem.php?id=<?php echo $postagem['id']; ?>" class="btn-deletar" onclick="return confirm('Tem certeza que deseja deletar esta postagem?');"><i class="fas fa-trash-alt"></i> Deletar</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="text-align: center; padding: 20px; color: #888;">Nenhuma postagem encontrada.</p>
        <?php endif; ?>
        <a href="painel.php" class="back-link"><i class="fas fa-arrow-left"></i> Voltar ao Painel</a>
    </div>
</body>
</html>
<?php mysqli_close($conexao); ?>