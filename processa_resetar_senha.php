<?php
require 'conexao.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = mysqli_real_escape_string($conexao, $_POST['email']);
    $token = mysqli_real_escape_string($conexao, $_POST['token']);
    $nova_senha = password_hash($_POST['senha'], PASSWORD_DEFAULT);

    $query = "SELECT * FROM usuarios WHERE email = '$email' AND token_recuperacao = '$token'";
    $resultado = mysqli_query($conexao, $query);

    if (mysqli_num_rows($resultado) > 0) {
        $update = "UPDATE usuarios SET senha = '$nova_senha', token_recuperacao = NULL WHERE email = '$email'";
        if (mysqli_query($conexao, $update)) {
            ?>
            <!DOCTYPE html>
            <html lang="pt-BR">
            <head>
                <meta charset="UTF-8">
                <title>Senha Alterada</title>
                <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/css/bootstrap.min.css" rel="stylesheet">
                <style>
                    body {
                        background-color: #F4F0F8;
                        display: flex;
                        justify-content: center;
                        align-items: center;
                        height: 100vh;
                        margin: 0;
                        font-family: Arial, sans-serif;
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

                    h2 {
                        color: #9E50B1;
                        margin-bottom: 20px;
                        font-weight: bold;
                    }

                    p {
                        color: #5D4C64;
                        margin-bottom: 30px;
                    }

                    .btn-login {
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

                    .btn-login:hover {
                        background-color: #6F3880;
                    }

                    .logo {
                        font-size: 1.5rem;
                        font-weight: bold;
                        color: #2B2232;
                        margin-bottom: 15px;
                    }
                </style>
            </head>
            <body>
                <div class="container">
                    <div class="logo">PetConnect</div>
                    <h2>Senha alterada com sucesso!</h2>
                    <p>Agora você já pode fazer login com sua nova senha.</p>
                    <a href="login.php" class="btn-login">Ir para o Login</a>
                </div>
            </body>
            </html>
            <?php
        } else {
            echo 'Erro ao redefinir a senha.';
        }
    } else {
        echo 'Token inválido.';
    }
} else {
    header('Location: esqueci_senha.php');
    exit();
}
?>
