<?php
require 'conexao.php';

if (isset($_GET['email']) && isset($_GET['token'])) {
    $email = mysqli_real_escape_string($conexao, $_GET['email']);
    $token = mysqli_real_escape_string($conexao, $_GET['token']);

    $query = "SELECT * FROM usuarios WHERE email = '$email' AND token_recuperacao = '$token'";
    $resultado = mysqli_query($conexao, $query);

    if (mysqli_num_rows($resultado) > 0) {
        // Formulário para nova senha
        ?>
        <!DOCTYPE html>
        <html lang="pt-BR">
        <head>
            <meta charset="UTF-8">
            <title>Nova Senha - PetConnect</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/css/bootstrap.min.css" rel="stylesheet">
            <style>
                body {
                    background-color: #F4F0F8;
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    height: 100vh;
                    font-family: 'Arial', sans-serif;
                    margin: 0;
                }

                .container {
                    background-color: #fff;
                    padding: 30px;
                    border-radius: 12px;
                    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
                    width: 90%;
                    max-width: 400px;
                    text-align: center;
                }

                h2 {
                    color: #9E50B1;
                    margin-bottom: 25px;
                    font-weight: bold;
                }

                label {
                    display: block;
                    text-align: left;
                    margin-bottom: 5px;
                    font-weight: 500;
                    color: #5D4C64;
                }

                input[type="password"],
                input[type="submit"] {
                    width: 100%;
                    padding: 12px;
                    margin-bottom: 20px;
                    border-radius: 6px;
                    border: 1px solid #C9A6D5;
                    font-size: 1rem;
                }

                input[type="submit"] {
                    background-color: #B98CF8;
                    color: white;
                    border: none;
                    font-weight: bold;
                    transition: background-color 0.3s ease;
                }

                input[type="submit"]:hover {
                    background-color: #6F3880;
                }

                .logo {
                    font-size: 1.5rem;
                    color: #2B2232;
                    font-weight: bold;
                    margin-bottom: 10px;
                }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="logo">PetConnect</div>
                <h2>Defina sua nova senha</h2>
                <form action="processa_resetar_senha.php" method="POST">
                    <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                    
                    <label for="senha">Nova Senha:</label>
                    <input type="password" name="senha" id="senha" placeholder="Digite sua nova senha" required>
                    
                    <input type="submit" value="Salvar Nova Senha">
                </form>
            </div>
        </body>
        </html>
        <?php
    } else {
        echo 'Link inválido ou expirado.';
    }
} else {
    echo 'Link inválido.';
}
?>

