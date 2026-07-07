<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar senha - PetConnect</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@200;400;500;700&display=swap" rel="stylesheet">
    <style>
        body {
            background-color: #d0b1fa;
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        #fundo {
            width: 100vw;
            max-width: 1500px; /* Limita a largura máxima para desktops muito grandes */
            height: 96vh;
            max-height: 900px; /* Limita a altura máxima */
            background-color: #e8d8ff;
            border-radius: 30px;
            display: flex;
            flex-direction: row; /* Padrão: imagens à esquerda, formulário à direita */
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

        /* Container do Formulário de Recuperação */
        .recuperacao {
            background-color: white;
            padding: 30px 40px;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            max-width: 500px; /* Largura máxima para o formulário */
            width: 100%; /* Garante que ocupe a largura disponível */
            margin-left: 20px; /* Espaço entre o animal e o formulário */
            display: flex;
            flex-direction: column;
            align-items: center; /* Centraliza conteúdo horizontalmente */
            text-align: center; /* Centraliza texto */
        }

        .recuperacao h2 {
            color: #B468F8;
            font-size: 48px; /* Ajustado para ser mais responsivo */
            font-weight: 700;
            margin-bottom: 15px; /* Espaço para o parágrafo */
            line-height: 1.2;
            text-align: center;
            /* Removidos position: relative, bottom e left */
        }

        .recuperacao p {
            font-size: 20px; /* Ajustado */
            font-weight: 400; /* Levemente mais ousado que 100 */
            margin-bottom: 25px; /* Espaço para o label */
            text-align: center;
            /* Removidos position: relative, bottom e left */
        }

        .recuperacao form {
            display: flex;
            flex-direction: column;
            align-items: center; /* Centraliza os elementos do formulário */
            width: 100%; /* Formulário ocupa a largura total do container .recuperacao */
        }

        .recuperacao label {
            font-size: 20px;
            margin-bottom: 5px;
            color: #2B2232;
            text-align: center; /* Centraliza o label */
            width: 100%; /* Ocupa a largura total para centralização */
        }

        .recuperacao input {
            padding: 15px 20px; /* Ajustado para um tamanho mais confortável e responsivo */
            margin-bottom: 25px; /* Espaço abaixo do input */
            border: none;
            border-radius: 8px;
            background-color: #e1cfe9; /* Cor de fundo do input */
            color: #2B2232;
            font-size: 16px;
            width: calc(100% - 40px); /* Ocupa 100% menos o padding lateral */
            box-sizing: border-box; /* Inclui padding na largura total */
        }

        .recuperacao input:focus {
            outline: 2px solid #9E50B1;
        }

        .recuperacao button {
            background-color: #B98CF8;
            color: white;
            font-size: 26px;
            padding: 15px 70px; /* Ajustado */
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.3s;
            /* Removidos position: relative e left */
        }

        .recuperacao button:hover {
            background-color: #9e50b1;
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

            .recuperacao {
                padding: 25px 30px;
                max-width: 450px;
            }

            .recuperacao h2 {
                font-size: 42px;
            }

            .recuperacao p {
                font-size: 18px;
            }

            .recuperacao label {
                font-size: 18px;
            }

            .recuperacao input {
                padding: 12px 15px;
                font-size: 15px;
            }

            .recuperacao button {
                font-size: 22px;
                padding: 12px 60px;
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
                width: 350px;
                margin-top: 50px; /* Espaço para a logo */
                position: relative;
                left: auto;
                bottom: auto;
            }

            .recuperacao {
                margin-left: 0; /* Remove a margem lateral */
                max-width: 400px; /* Ajusta largura para o novo contexto */
            }

            .recuperacao h2 {
                font-size: 36px;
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

            .recuperacao {
                padding: 20px 25px;
            }

            .recuperacao h2 {
                font-size: 30px;
            }

            .recuperacao p {
                font-size: 16px;
            }

            .recuperacao label {
                font-size: 16px;
            }

            .recuperacao input {
                padding: 10px 12px;
                font-size: 14px;
            }

            .recuperacao button {
                font-size: 20px;
                padding: 10px 50px;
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

            .recuperacao {
                padding: 15px 20px;
            }

            .recuperacao h2 {
                font-size: 26px;
            }

            .recuperacao p {
                font-size: 14px;
            }

            .recuperacao label {
                font-size: 14px;
            }

            .recuperacao input {
                font-size: 13px;
                padding: 8px 10px;
            }

            .recuperacao button {
                font-size: 18px;
                padding: 8px 40px;
            }
        }

        /* Para telas muito pequenas (smartphones menores) */
        @media (max-width: 400px) {
            .animal {
                width: 200px;
            }

            .recuperacao h2 {
                font-size: 22px;
            }
            .recuperacao p {
                font-size: 12px;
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

        <div class="recuperacao">
            <h2>Redefinição de senha!</h2>
            <form action="processa_esqueci_senha.php" method="POST">
                <p>
                    Informe um e-mail e enviaremos um link <br> para a recuperação da sua senha
                </p>
                <label for="email">E-mail:</label>
                <input type="email" id="email" name="email" required>
                <button type="submit">Enviar link</button>
            </form>
        </div>
    </div>
</body>

</html>