<?php
require 'conexao.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Inicializando a variável de mensagem
$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = mysqli_real_escape_string($conexao, $_POST['email']);

    // Verifica se o e-mail está no banco de dados e se a conta está ativada
    $query = "SELECT * FROM usuarios WHERE email = '$email' AND verificado = 1";
    $resultado = mysqli_query($conexao, $query);

    if (mysqli_num_rows($resultado) > 0) {
        // Gerar token de recuperação
        $token = bin2hex(random_bytes(64));
        $update = "UPDATE usuarios SET token_recuperacao = '$token' WHERE email = '$email'";
        mysqli_query($conexao, $update);

        // Configurações do PHPMailer para enviar o link de recuperação
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'caiquemar47@gmail.com';
            $mail->Password = 'smhfvwxlucrkbrdw';
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;

            $mail->setFrom('caiquemar47@gmail.com', 'PetConnection');
            $mail->addAddress($email);

            $link = 'http://localhost/petconnect/resetar_senha.php?email=' . urlencode($email) . '&token=' . $token;
            $mail->isHTML(true);
            $mail->Subject = 'Recupere sua senha no PetConnection!';
            $mail->Body = 'Olá!<br><br>Para redefinir sua senha, clique no link abaixo:<br><br>
            <a href="' . $link . '">Resetar Senha</a><br><br>Se não foi você, apenas ignore.';

            $mail->send();
            $message = 'Um link de recuperação foi enviado para seu e-mail.';
        } catch (Exception $e) {
            $message = 'Erro ao enviar e-mail: ' . $mail->ErrorInfo;
        }
    } else {
        $message = 'E-mail não encontrado ou conta não ativada.';
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperação de Senha - PetConnect</title>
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
            color: #9E50B1;
           margin-bottom: 20px;
             font-weight: bold;
        }

        .message {
            color: #9E50B1;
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
        <div class="message <?php echo (strpos($message, 'enviado') !== false) ? 'success' : 'error'; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>
    <a href="login.php" class="btn">Fazer Login</a>
</div>

</body>
</html>
