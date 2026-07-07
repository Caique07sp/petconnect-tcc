<?php
require 'conexao.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome = $_POST['nome'];
    $email = $_POST['email'];
    $senha = password_hash($_POST['senha'], PASSWORD_DEFAULT);
    $telefone = $_POST['telefone'];
    $cidade = $_POST['cidade'];
    $token = bin2hex(random_bytes(16));

    // Verifica se o e-mail já está cadastrado
    $verifica_email = "SELECT * FROM usuarios WHERE email = '$email'";
    $resultado = mysqli_query($conexao, $verifica_email);

    if (mysqli_num_rows($resultado) > 0) {
        header("Location: form_cadastro.php?erro=email");
        exit;
    }

    // Insere o usuário com o campo 'verificado' como 0
    $query = "INSERT INTO usuarios (nome, email, senha, telefone, cidade, verificado, token_recuperacao) 
              VALUES ('$nome', '$email', '$senha', '$telefone', '$cidade', 0, '$token')";

    if (mysqli_query($conexao, $query)) {
        $mail = new PHPMailer(true);

        try {
            // Configurações do servidor SMTP
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'caiquemar47@gmail.com'; // Seu e-mail
            $mail->Password = 'smhfvwxlucrkbrdw';       // Sua senha especial (App Password)
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;

            // Remetente e destinatário
            $mail->setFrom('caiquemar47@gmail.com', 'PetConnect');
            $mail->addAddress($email, $nome);

            // Conteúdo do e-mail
            $link = 'http://localhost/petconnectionn/ativar.php?email=' . urlencode($email) . '&token=' . $token;
            $mail->isHTML(true);
            $mail->Subject = 'Confirme seu cadastro no PetConnect!';
            $mail->Body = 'Olá ' . htmlspecialchars($nome) . ',<br><br> 
            Por favor, clique no link abaixo para ativar sua conta:<br><br>
            <a href="' . $link . '">Ativar Conta</a><br><br>
            Se não foi você que se cadastrou, ignore este e-mail.';

            $mail->send();
            
            // Redireciona para a página de sucesso
            header("Location: sucesso.php");
            exit();
        } catch (Exception $e) {
            echo 'Erro ao enviar e-mail: ', $mail->ErrorInfo;
        }
    } else {
        echo 'Erro ao cadastrar: ' . mysqli_error($conexao);
    }
}
?>

