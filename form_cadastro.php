<?php
$mensagemErro = "";
if (isset($_GET['erro'])) {
    if ($_GET['erro'] === "email") {
        $mensagemErro = "Este e-mail já está cadastrado. Faça login ou use outro.";
    } elseif ($_GET['erro'] === "servidor") {
        $mensagemErro = "Erro ao cadastrar. Tente novamente mais tarde.";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar - PetConnect</title>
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
            flex-direction: row; /* Padrão: logo/animal à esquerda, cadastro à direita */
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

        .login { /* Renomeei para .cadastro-form, mas mantive .login como classe para reuso */
            background-color: white;
            padding: 20px 40px; /* Ajustado para um padding mais balanceado */
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            max-width: 450px; /* Um pouco menor para melhor proporção */
            max-height: 630px;
            height: 100%;
            width: 100%; /* Garante que ocupe a largura disponível */
            margin-left: 20px; /* Espaço entre o animal e o formulário */
            display: flex; /* Transforma em flexbox para centralizar conteúdo interno */
            flex-direction: column;
            align-items: center; /* Centraliza horizontalmente */
            text-align: center; /* Centraliza texto */
            /* Removi max-height aqui para permitir que o formulário cresça conforme necessário */
        }

        .login h2 {
            color: #B468F8;
            font-size: 44px; /* Ajustado para ser mais responsivo e adequado para um formulário de cadastro */
            font-weight: 700;
            margin-bottom: 10px; /* Espaço para o formulário */
            line-height: 1.2;
            text-align: center; /* Centraliza o título */
            /* Removidos position: relative, bottom e left */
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
            padding: 12px; /* Ajustado */
            margin-bottom: 15px; /* Ajustado */
            border: none;
            border-radius: 8px;
            background-color: #e1cfe9;
            color: #2B2232;
            font-size: 16px; /* Ajustado */
            width: calc(100% - 24px); /* Ocupa 100% menos o padding lateral */
            box-sizing: border-box; /* Inclui padding na largura total */
        }

        .login input:focus {
            outline: 2px solid #9E50B1;
        }

        .login button {
            background-color: #B98CF8;
            color: white;
            font-size: 24px; /* Ajustado */
            padding: 10px; /* Ajustado */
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
            margin-top: 10px; /* Espaço acima */
            text-align: center;
            /* Removidos position: absolute e top */
            width: 100%; /* Garante que ocupe a largura total para centralização */
        }

        .login .cadastrar a {
            color: #6f3880;
            text-decoration: none;
            font-weight: bold; /* Adicionado para destaque */
        }

        .login .cadastrar a:hover {
            text-decoration: underline;
        }

       .erro-msg {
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
                font-size: 38px; /* Ajustado */
            }

            .login label {
                font-size: 16px;
            }

            .login input {
                padding: 10px;
                font-size: 15px;
            }

            .login .cadastrar {
                font-size: 14px;
            }

            .login button {
                font-size: 20px;
                padding: 12px;
            }

            .erro-msg {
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
                font-size: 34px;
            }

            .login label {
                font-size: 15px;
            }

            .login input {
                padding: 8px;
                font-size: 14px;
            }

            .login .cadastrar {
                font-size: 13px;
            }

            .login button {
                font-size: 18px;
                padding: 10px;
            }

            .erro-msg {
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
                font-size: 28px;
            }

            .login label {
                font-size: 14px;
            }

            .login input {
                font-size: 13px;
            }

            .login .cadastrar {
                font-size: 12px;
            }

            .login button {
                font-size: 16px;
                padding: 8px;
            }

            .erro-msg {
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
                font-size: 24px; /* Ajustado para telas muito pequenas */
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
            <h2>Connect Por aqui!</h2>
            
            <?php if (!empty($mensagemErro)): ?>
                <div class="erro-msg" role="alert">
                    <?php echo $mensagemErro; ?>
                </div>
            <?php endif; ?>

            <div id="passwordError" class="erro-msg" style="display: none;"></div>

            <form action="cadastro.php" method="POST" id="cadastroForm">
                <label for="email">E-mail:</label>
                <input type="email" id="email" name="email" required>

                <label for="username">Nome de usuário:</label>
                <input type="text" name="nome" id="nome" required>

                <label for="telefone">Telefone:</label>
                <input type="text" id="telefone" name="telefone" placeholder="(XX) XXXXX-XXXX">
                
                <label for="senha">Senha:</label>
                <input type="password" id="senha" name="senha" required>

                <label for="confirmarSenha">Confirmar Senha:</label>
                <input type="password" id="confirmarSenha" name="confirmarSenha" required>

                <button type="submit">Cadastrar</button>
                
                <p class="cadastrar">
                    <a href="login.php">Já tem conta? Entrar</a>
                </p>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const cadastroForm = document.getElementById('cadastroForm');
            const senhaInput = document.getElementById('senha');
            const confirmarSenhaInput = document.getElementById('confirmarSenha');
            const passwordErrorDiv = document.getElementById('passwordError');

            cadastroForm.addEventListener('submit', function(event) {
                event.preventDefault(); // Impede o envio imediato para validar as senhas

                const senha = senhaInput.value;
                const confirmarSenha = confirmarSenhaInput.value;

                if (senha === confirmarSenha) {
                    passwordErrorDiv.style.display = 'none';
                    passwordErrorDiv.textContent = '';
                    
                    // Se as senhas coincidirem, o formulário é enviado programaticamente
                    cadastroForm.submit();

                } else {
                    // Se as senhas não coincidirem, exibe a mensagem de erro
                    passwordErrorDiv.textContent = 'As senhas não coincidem. Por favor, tente novamente.';
                    passwordErrorDiv.style.display = 'block';
                    confirmarSenhaInput.focus(); // Coloca o foco no campo de confirmação
                }
            });
        });
    </script>
</body>

</html>