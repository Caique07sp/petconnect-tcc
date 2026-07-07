<?php
session_start();
include 'conexao.php'; // Certifique-se de que 'conexao.php' está no caminho correto

$mensagem_erro = ''; // Variável para armazenar mensagens de erro

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = mysqli_real_escape_string($conexao, $_POST['email']);
    $senha = mysqli_real_escape_string($conexao, $_POST['senha']);

    $query = "SELECT * FROM usuarios WHERE email = '$email' LIMIT 1";
    $resultado = mysqli_query($conexao, $query);

    if (mysqli_num_rows($resultado) == 1) {
        $usuario = mysqli_fetch_assoc($resultado);

        if ($usuario['verificado'] == 0) {
            $mensagem_erro = "Sua conta ainda não foi verificada. Verifique seu e-mail.";
        } elseif (password_verify($senha, $usuario['senha'])) {
            $_SESSION['id'] = $usuario['id'];
            $_SESSION['nome'] = $usuario['nome'];
            $_SESSION['email'] = $usuario['email'];
            $_SESSION['tipo_usuario'] = $usuario['tipo'];
            header("Location: painel.php");
            exit();
        } else {
            $mensagem_erro = "Usuário ou Senha incorreta.";
        }
    } else {
        $mensagem_erro = "Usuário não encontrado.";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - PetConnect</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@200;400;500;700&display=swap" rel="stylesheet">
    <style>
        body {
            background-color: #d0b1fa;
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh; /* Garante que o body ocupe toda a altura da viewport */
            display: flex;
            justify-content: center;
            align-items: center;
        }

        #fundo {
            width: 120vw;
            max-width: 1500px; /* Limita a largura máxima para desktops muito grandes */
            height: 96vh;
            max-height: 900px; /* Limita a altura máxima */
            background-color: #e8d8ff;
            border-radius: 30px;
            display: flex;
            flex-direction: row; /* Padrão: logo/animal à esquerda, login à direita */
            justify-content: space-between; /* Espaço entre as seções */
            align-items: center; /* Alinha verticalmente no centro */
            padding: 20px 40px; /* Padding geral para o container */
            box-sizing: border-box;
            overflow: hidden; /* Garante que elementos fora não apareçam */
            position: relative; /* Para posicionar elementos internos se necessário */
        }

        .secao-esquerda {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            align-items: flex-start;
            height: 100%; /* Ocupa a altura total do #fundo */
            padding-bottom: 20px; /* Espaço para a imagem do animal */
        }

        .logo {
            width: 250px; /* Tamanho ajustável da logo */
            height: auto;
            margin-top: -40px; /* Espaço do topo */
        }

        .animal {
            width: 550px; /* Tamanho ajustável do animal */
            height: auto;
            position: relative; /* Para o posicionamento dentro da seção */
            bottom: 0; /* Alinha na parte inferior da seção */
        }

        .login {
            background-color: white;
            padding: 30px 40px; /* Ajustado para um padding mais balanceado */
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            max-width: 450px; /* Um pouco menor para melhor proporção */
            width: 100%; /* Garante que ocupe a largura disponível */
            margin-left: 20px; /* Espaço entre o animal e o formulário */
            display: flex; /* Transforma em flexbox para centralizar conteúdo interno */
            flex-direction: column;
            align-items: center; /* Centraliza horizontalmente */
            text-align: center; /* Centraliza texto */
        }

        .login h2 {
            color: #B468F8;
            font-size: 60px; /* Ajustado para ser mais responsivo */
            font-weight: 700;
            margin-bottom: 20px; /* Espaço para o formulário */
            line-height: 1.2;
            text-align: center; /* Centraliza o título */
        }

        .login form {
            display: flex;
            flex-direction: column;
            width: 100%; /* Formulário ocupa a largura total do container .login */
        }

        .login label {
            font-size: 18px; /* Ajustado */
            margin-bottom: 5px;
            color: #2B2232;
            text-align: left; /* Alinha o label à esquerda */
            width: 100%;
        }

        .login input {
            padding: 15px; /* Ajustado */
            margin-bottom: 20px;
            border: none;
            border-radius: 8px;
            background-color: #e1cfe9;
            color: #2B2232;
            font-size: 16px; /* Ajustado */
            width: calc(100% - 30px); /* Ocupa 100% menos o padding */
            box-sizing: border-box; /* Inclui padding na largura total */
        }

        .login input:focus {
            outline: 2px solid #9E50B1;
        }

        .login .link {
            text-align: left; /* Alinha o link à direita */
            color: #205484;
            font-size: 15px; /* Ajustado */
            margin-bottom: 20px;
            text-decoration: none;
            display: block; /* Garante que ocupe a linha toda para alinhamento */
            width: 100%;
        }

        .login .link:hover {
            text-decoration: underline;
            color: #9E50B1;
        }

        .login button {
            background-color: #B98CF8;
            color: white;
            font-size: 24px; /* Ajustado */
            padding: 15px; /* Ajustado */
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.3s;
            margin-top: 10px; /* Espaço extra antes do botão */
        }

        .login button:hover {
            background-color: #9e50b1; /* Cor mais escura no hover, mantendo a paleta */
        }

        .login .cadastrar {
            font-size: 15px; /* Ajustado */
            color: #2B2232;
            margin-top: 20px; /* Espaço acima */
            text-align: center;
        }

        .login .cadastrar a {
            color: #6f3880;
            text-decoration: none;
            font-weight: bold; /* Adicionado para destaque */
        }

        .login .cadastrar a:hover {
            text-decoration: underline;
        }

        .alert, .alert-danger {
            position: fixed; /* Torna o elemento flutuante e independente da rolagem */
            top: 20px; /* Distância do topo da tela */
            left: 50%; /* Centraliza horizontalmente */
            transform: translateX(-50%); /* Ajusta a centralização horizontal */
            padding: 12px 20px;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 500;
            background-color: #f8d7da;
            color: #721c24;
            border-left: 6px solid #f5c6cb;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2); /* Sombra mais pronunciada para destaque */
            z-index: 1000; /* Garante que fique acima de outros elementos */
            width: auto; /* A largura se ajusta ao conteúdo */
            max-width: 90vw; /* Limita a largura máxima para não estourar em telas pequenas */
            text-align: center;
            box-sizing: border-box;
        }
        

        /* --- MEDIA QUERIES --- */

        /* Para telas menores que 1200px (Laptops menores) */
        @media (max-width: 1200px) {
            #fundo {
                padding: 20px;
            }

            .logo {
                width: 200px;
            }

            .animal {
                width: 450px;

            }

            .login {
                padding: 25px 35px;
                max-width: 400px;
            }

            .login h2 {
                font-size: 50px;
            }

            .login label {
                font-size: 16px;
            }

            .login input {
                padding: 12px;
                font-size: 15px;
            }

            .login .link,
            .login .cadastrar {
                font-size: 14px;
            }

            .login button {
                font-size: 20px;
                padding: 12px;
            }

            .alert {
                font-size: 14px;
                padding: 10px 15px;
            }
        }

        /* Para telas menores que 992px (Tablets em paisagem) */
        @media (max-width: 992px) {
            #fundo {
                flex-direction: column; /* Empilha os elementos verticalmente */
                height: auto; /* Permite que a altura se ajuste ao conteúdo */
                padding: 30px 20px;
                max-width: 90vw;
            }

            .secao-esquerda {
                flex-direction: row; /* Logo e animal lado a lado (se couber) */
                justify-content: center;
                align-items: flex-end; /* Alinha o animal ao fundo da linha */
                width: 100%;
                margin-bottom: 30px;
            }
            
            .logo {
                position: absolute; /* Posiciona a logo no topo */
                top: 30px;
                left: 50%;
                transform: translateX(-50%);
                width: 180px;
            }

            .animal {
               display: none;
            }

            .login {
                margin-left: 0; /* Remove a margem lateral */
                max-width: 450px; /* Ajusta largura para o novo contexto */
            }
        }

        /* Para telas menores que 768px (Tablets em retrato e smartphones grandes) */
        @media (max-width: 768px) {
            #fundo {
                padding: 20px 15px;
            }

            .logo {
                width: 150px;
                top: 20px;
            }

            .animal {
                width: 300px;
                margin-top: 40px;
            }

            .login {
                padding: 20px 25px;
            }

            .login h2 {
                font-size: 40px;
            }

            .login label {
                font-size: 15px;
            }

            .login input {
                padding: 10px;
                font-size: 14px;
            }

            .login .link,
            .login .cadastrar {
                font-size: 13px;
            }

            .login button {
                font-size: 18px;
                padding: 10px;
            }

            .alert {
                font-size: 13px;
                padding: 8px 12px;
            }
        }

        /* Para telas menores que 600px (Smartphones) */
        @media (max-width: 600px) {
            #fundo {
                border-radius: 20px;
                padding: 15px 10px;
            }

            .secao-esquerda {
                flex-direction: column; /* Empilha logo e animal */
                align-items: center;
                margin-bottom: 20px;
            }

            .logo {
                position: relative; /* Volta ao fluxo normal */
                top: auto;
                left: auto;
                transform: none;
                margin-bottom: 20px;
                width: 120px;
            }

            .animal {
                width: 250px;
                margin-top: 0;
            }

            .login {
                padding: 15px 20px;
            }

            .login h2 {
                font-size: 32px;
            }

            .login label {
                font-size: 14px;
            }

            .login input {
                font-size: 13px;
            }

            .login .link,
            .login .cadastrar {
                font-size: 12px;
            }

            .login button {
                font-size: 16px;
                padding: 8px;
            }

            .alert {
                font-size: 12px;
                padding: 6px 10px;
            }
        }

        /* Para telas muito pequenas (smartphones menores) */
        @media (max-width: 400px) {
            .animal {
                width: 200px;
            }

            .login h2 {
                font-size: 28px;
            }
        }
    </style>
</head>

<body>
    <div id="fundo">
        <div class="secao-esquerda">
            <img class="logo" src="img/PetConnect.png" alt="Logo">
            <img class="animal" src="img/CA.avif" alt="Cachorro">
        </div>

        <div class="login">
            <h2>PetConnect</h2>
            
            <?php if (!empty($mensagem_erro)): ?>
                <div class="alert alert-danger" role="alert">
                    <?php echo $mensagem_erro; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <label for="email">E-mail do usuário:</label>
                <input type="email" id="email" name="email" required>

                <label for="senha">Senha do usuário:</label>
                <input type="password" id="senha" name="senha" required>

                <a href="esqueci_senha.php" class="link">Esqueceu sua senha?</a>

                <button type="submit">Entrar</button>

                <p class="cadastrar">
                    Não tem uma conta? <a href="form_cadastro.php">Cadastre-se</a>
                </p>
            </form>
        </div>
    </div>
</body>

</html>