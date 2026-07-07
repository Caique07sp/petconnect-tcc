<?php
require 'conexao.php';

$message = '';

if (isset($_GET['email']) && isset($_GET['token'])) {
    $email = mysqli_real_escape_string($conexao, $_GET['email']);
    $token = mysqli_real_escape_string($conexao, $_GET['token']);

    // Verifica se existe um usuário com esse e-mail e token
    $query = "SELECT * FROM usuarios WHERE email = '$email' AND token_recuperacao = '$token' AND verificado = 0";
    $resultado = mysqli_query($conexao, $query);

    if (mysqli_num_rows($resultado) > 0) {
        // Ativa a conta
        $update = "UPDATE usuarios SET verificado = 1, token_recuperacao = NULL WHERE email = '$email'";
        if (mysqli_query($conexao, $update)) {
            $message = 'Conta ativada com sucesso! Você já pode fazer login.';
        } else {
            $message = 'Erro ao ativar a conta. Tente novamente.';
        }
    } else {
        $message = 'Link inválido ou expirado.';
    }
} else {
    $message = 'Link inválido.';
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ativação de Conta - PetConnection</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f4f0f8;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }

        .container {
            background-color: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            text-align: center;
            max-width: 400px;
            width: 90%;
        }

        h1 {
            color: #B98CF8;
            font-size: 2rem;
        }

        .message {
          /*  font-size: 1.1rem;
            color: #333;
            margin-top: 20px;
            */
            color: #B98CF8;
            margin-bottom: 20px;
            font-weight: bold;
        }

        .success {
            color: #5D4C64;
            margin-bottom: 30px;
        }

        .error {
            color: #dc3545;
            font-weight: bold;
        }

        .btn {
            background-color: #B98CF8;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            transition: background-color 0.3s ease;
            display: inline-block;
        }

        .btn:hover {
            background-color: #6F3880;
        }
    </style>
</head>
<body>

<div class="container">
    <h1>PetConnect</h1>
    <?php if ($message): ?>
        <div class="message <?php echo (strpos($message, 'sucesso') !== false) ? 'success' : 'error'; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>
    <a href="login.php" class="btn">Fazer Login</a>
</div>

</body>
</html>
