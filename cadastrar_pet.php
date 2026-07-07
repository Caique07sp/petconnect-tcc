<?php
session_start();
include 'conexao.php'; // Certifique-se de que este caminho está correto

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

$nome_usuario_logado = 'Usuário'; // Valor padrão caso não encontre no banco ou ocorra erro
$usuario_logado_tipo = 'padrao'; // Valor padrão para o tipo de usuário

// Tenta buscar o nome e o tipo do usuário no banco de dados
if (isset($_SESSION['id'])) {
    $usuario_id = $_SESSION['id'];
    // Consulta para buscar o nome e o tipo do usuário.
    $query_usuario_info = "SELECT nome, tipo FROM usuarios WHERE id = ?";
    $stmt_usuario_info = $conexao->prepare($query_usuario_info);
    if ($stmt_usuario_info) {
        $stmt_usuario_info->bind_param("i", $usuario_id);
        $stmt_usuario_info->execute();
        $resultado_usuario_info = $stmt_usuario_info->get_result();
        if ($resultado_usuario_info->num_rows > 0) {
            $dados_usuario = $resultado_usuario_info->fetch_assoc();
            $nome_usuario_logado = htmlspecialchars($dados_usuario['nome']);
            $usuario_logado_tipo = $dados_usuario['tipo'] ?? 'padrao';
        }
        $stmt_usuario_info->close();
    } else {
        error_log("Erro ao preparar a consulta de nome e tipo do usuário: " . $conexao->error);
    }
}

// Lógica para o envio do formulário
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome = $_POST['nome'];
    $tipo = $_POST['tipo'];
    $raca = $_POST['raca'];
    $idade = $_POST['idade'];
    $porte = $_POST['porte'];
    $sexo = $_POST['sexo'];
    $saude = $_POST['saude'];
    $status = $_POST['status'];
    $descricao = $_POST['descricao'];
    $cidade = $_POST['cidade'];
    $telefone = $_POST['telefone'];

    // Tratamento do upload da imagem
    $imagem_nome = uniqid() . '_' . $_FILES['imagem']['name'];
    $imagem_tmp = $_FILES['imagem']['tmp_name'];
    $caminho_imagem = "uploads/" . $imagem_nome;

    if (!is_dir("uploads")) {
        mkdir("uploads", 0777, true);
    }

    if (move_uploaded_file($imagem_tmp, $caminho_imagem)) {
        $usuario_id = $_SESSION['id'];

        $query = "INSERT INTO pets (nome, tipo, raca, idade, porte, sexo, saude, status, descricao, cidade, imagem, usuario_id, telefone)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conexao->prepare($query);
        // "sssssssssssis" foi alterado para "sssssssssssis" (11 strings + 1 int + 1 string para telefone)
        // Certifique-se de que o tipo 'idade' e 'telefone' no seu DB são compatíveis com string ou ajuste o 's' para 'i'/'d' se forem numéricos.
        // Se 'idade' for VARCHAR no DB, 's' está correto. Se for INT, precisa ser 'i'.
        // O mesmo para 'telefone', se for numérico puro, pode ser 'i' ou 'd'. Como é comum ter caracteres em telefone, 's' geralmente é melhor.
        $stmt->bind_param("sssssssssssss", 
                            $nome, $tipo, $raca, $idade, $porte, $sexo, $saude, $status, $descricao, $cidade, $caminho_imagem, $usuario_id, $telefone);


        if ($stmt->execute()) {
            header("Location: painel.php?sucesso=1");
            exit();
        } else {
            echo "Erro ao cadastrar pet: " . $stmt->error;
        }
        $stmt->close();
    } else {
        echo "Erro ao fazer upload da imagem.";
    }
}

// Lógica de Notificações para o Header
$num_notificacoes_nao_lidas = 0;
$notificacoes_recentes = [];

$query_notif = "SELECT n.id, n.mensagem, n.lida, DATE_FORMAT(n.data_criacao, '%d/%m/%Y %H:%i') as data_formatada,
                       u.nome as remetente_nome, u.telefone as remetente_telefone, p.nome as pet_nome
                FROM notificacoes n
                LEFT JOIN usuarios u ON n.id_remetente = u.id
                LEFT JOIN pets p ON n.id_pet = p.id
                WHERE n.id_receptor = ?
                ORDER BY n.data_criacao DESC
                LIMIT 5";

$stmt_notif = $conexao->prepare($query_notif);
if ($stmt_notif) {
    $stmt_notif->bind_param("i", $_SESSION['id']); // Usando $_SESSION['id'] diretamente
    $stmt_notif->execute();
    $result_notif = $stmt_notif->get_result();

    while ($notif = $result_notif->fetch_assoc()) {
        $notificacoes_recentes[] = $notif;
        if (!$notif['lida']) {
            $num_notificacoes_nao_lidas++;
        }
    }
    $stmt_notif->close();
} else {
    error_log("Erro na preparação da query de notificações: " . $conexao->error);
}

$conexao->close(); // Fechar a conexão após todas as consultas

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Pet - PetConecta</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Reset básico */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Poppins', sans-serif;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #d0b1fa;
            color: #2B2232;
            line-height: 1.5;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }


        /* --- Barra superior (Header) --- */
        .barra-superior {
            top: 0;
            display: flex;
            justify-content: space-between;
            align-items: center;/* Cor alterada para sua cor principal */
            padding: 10px 20px;
            color: white;
            font-weight: 600;
            flex-wrap: wrap;
            gap: 10px;
        }

        .logo {
            max-width: 200px; /* Ajustado para um logo um pouco menor no header */
            height: auto;
            margin-right: 20px; /* Espaço entre o logo e a pesquisa */
        }
        

        /* Barra de pesquisa pode não ser necessária nesta página,
           se sim, adicione-a ao HTML e CSS conforme o `painel.php`.
           Por enquanto, a removi do HTML para simplificar. */
        .barra-pesquisa {
             display: none; /* Oculta a barra de pesquisa se ela não for usada nesta página */
        }

        .barra-superior-direita {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 15px; /* Espaçamento entre os ícones e o nome */
            font-size: 1.2rem;
            margin-left: auto; /* Empurra para a direita */
            /* Removi posições relativas (top) para flexibilidade */
        }

        .barra-superior-direita span {
            font-weight: 600;
            color: white;
            white-space: nowrap; /* Evita que o nome do usuário quebre a linha */
        }

        /* Notificação Bell Icon */
        .notificacao-bell {
            position: relative;
            cursor: pointer;
        }

        .notificacao-contador {
            position: absolute;
            top: -5px;
            right: -10px;
            background-color: #E74C3C; /* Vermelho */
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 0.7rem;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: center;
            min-width: 18px;
            height: 18px;
            border: 1px solid white;
        }

        .notificacoes-popup {
            display: none;
            position: absolute;
            top: 40px; /* Ajuste conforme necessário para ficar abaixo do sino */
            right: 0;
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            width: 300px;
            max-height: 400px;
            overflow-y: auto;
            z-index: 1000;
            color: #2B2232;
        }

        .notificacoes-popup.show {
            display: block;
        }

        .notificacoes-popup h4 {
            padding: 10px 15px;
            margin-bottom: 0;
            border-bottom: 1px solid #eee;
            font-size: 1rem;
            color: #6F3880;
        }

        .notificacoes-lista {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .notificacoes-lista li {
            padding: 10px 15px;
            border-bottom: 1px solid #eee;
            font-size: 0.9rem;
            line-height: 1.4;
            cursor: pointer;
            transition: background-color 0.2s ease;
            display: flex;
            flex-direction: column; /* Para empilhar mensagem e data/contato */
            gap: 5px;
        }

        .notificacoes-lista li:last-child {
            border-bottom: none;
        }

        .notificacoes-lista li:hover {
            background-color: #f5f5f5;
        }

        .notificacoes-lista li.nao-lida {
            background-color: #E1CFE9; /* Cor de destaque para não lida */
            font-weight: bold;
        }

        .notificacoes-lista p {
            margin: 0;
        }

        .notificacoes-lista small {
            display: block;
            color: #888;
            margin-top: 5px;
            font-size: 0.8rem;
        }

        .notificacoes-lista .notificacao-vazia {
            padding: 15px;
            text-align: center;
            color: #888;
        }
        /* Estilo para o link do WhatsApp na notificação */
        .notificacao-whatsapp-link {
            display: inline-flex;
            align-items: center;
            background-color: #25D366; /* Cor oficial do WhatsApp */
            color: white;
            padding: 5px 10px;
            border-radius: 15px;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
            transition: background-color 0.3s ease;
            margin-top: 5px;
            width: fit-content;
        }

        .notificacao-whatsapp-link i {
            margin-right: 5px;
        }

        .notificacao-whatsapp-link:hover {
            background-color: #1DA851; /* Tom mais escuro no hover */
        }

        /* --- HAMBURGER MENU STYLES --- */
        .hamburger-menu {
            display: none; /* Oculta por padrão em telas grandes */
            cursor: pointer;
            padding: 5px;
            z-index: 1002; /* Maior que a barra de notificação */
            margin-right: 15px; /* Espaço para separar dos outros ícones */
        }

        .hamburger-menu .bar {
            width: 28px;
            height: 3px;
            background-color: white;
            margin: 6px 0;
            transition: 0.4s;
        }

        .hamburger-menu.open .bar:nth-child(1) {
            transform: translateY(9px) rotate(45deg);
        }

        .hamburger-menu.open .bar:nth-child(2) {
            opacity: 0;
        }

        .hamburger-menu.open .bar:nth-child(3) {
            transform: translateY(-9px) rotate(-45deg);
        }

        /* --- LAYOUT PRINCIPAL --- */
        .conteudo-layout-principal {
            display: flex;
            gap: 20px;
            padding: 20px;
            flex: 1; /* Permite que o container cresça para ocupar espaço */
            align-items: flex-start; /* Alinha o início da barra lateral com o início do conteúdo */
            /* Removido position:relative; bottom: 70px; daqui para evitar conflitos */
            margin-top: -50px;
        }

        /* --- BARRA LATERAL ESQUERDA (Menu de Navegação Principal) --- */
        .barra-lateral-esquerda {
            width: 220px;
            background-color: #E1CFE9;
            border-radius: 10px;
            padding: 20px 0;
            height: fit-content; /* Ajusta a altura ao conteúdo */
            min-height: calc(100vh - 140px); /* Garante que ela ocupe a maior parte da tela */
            position: sticky; /* Mantém a barra lateral "grudada" na tela ao rolar */
            top: 20px; /* Distância do topo da tela quando ela se torna sticky */
            align-self: flex-start; /* Garante que ela se alinha ao topo do flex container */
            margin: 0; /* Remove margens extras */
        }
        
        .menu-navegacao {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .menu-navegacao .item-navegacao {
            display: flex;
            align-items: center;
            color: #5D4C64;
            text-decoration: none;
            padding: 10px 20px;
            font-weight: 600;
            border-left: 4px solid transparent;
            transition: background-color 0.3s ease, border-color 0.3s ease, color 0.3s ease;
        }

        .menu-navegacao .item-navegacao i {
            margin-right: 10px;
        }

        .menu-navegacao .item-navegacao:hover,
        .menu-navegacao .item-navegacao.ativo {
            background-color: #9E50B1;
            color: white;
            border-left: 4px solid #B469C6;
        }

        .menu-navegacao .item-sair {
            margin-top: auto; /* Empurra para a parte inferior da barra lateral */
            color: #8B0000;
            /* Removida `position: relative; top: 150px;` para melhor fluxo flex */
        }

        .item-sair:hover {
            background-color: #9E50B1;
            color: white;
        }

        /* Conteúdo principal - Formulário de Cadastro de Pet */
        main.conteudo-feed.cadastrar-pet {
            flex: 1;
            background: white;
            border-radius: 10px;
            padding: 30px 40px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .titulo-secao {
            color: #9E50B1;
            margin-bottom: 25px;
            font-weight: 700;
            font-size: 28px;
        }

        /* Formulário */
        .formulario-cadastro-pet {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .form-grupo {
            display: flex;
            flex-direction: column;
        }

        .form-grupo label {
            font-weight: 600;
            margin-bottom: 6px;
            color: #5D4C64;
        }

        .form-grupo input[type="text"],
        .form-grupo select,
        .form-grupo textarea,
        .form-grupo input[type="file"] {
            padding: 10px 12px;
            border: 1.8px solid #C9A6D5;
            border-radius: 7px;
            font-size: 16px;
            transition: border-color 0.3s ease;
        }

        .form-grupo input[type="text"]:focus,
        .form-grupo select:focus,
        .form-grupo textarea:focus,
        .form-grupo input[type="file"]:focus {
            outline: none;
            border-color: #9E50B1;
        }

        .form-grupo textarea {
            resize: vertical;
        }

        .dica-upload {
            font-size: 13px;
            color: #6F3880;
            margin-top: 4px;
        }

        /* Botão enviar */
        .botao-enviar-cadastro {
            margin: 20px 0px;
            background-color: #9E50B1;
            color: white;
            font-weight: 700;
            font-size: 18px;
            padding: 12px 25px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            align-self: flex-start;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        .botao-enviar-cadastro i {
            font-size: 20px;
        }

        .botao-enviar-cadastro:hover {
            background-color: #B469C6;
            transform: translateY(-2px);
        }

        /* Removi a barra lateral direita que não estava no HTML */
        
        /* --- RESPONSIVIDADE --- */
        @media (max-width: 1024px) {
            .barra-superior {
                flex-direction: row; /* Mantém a linha principal */
                flex-wrap: wrap; 
                justify-content: space-between;
                padding: 10px 15px; 
            }
            .logo {
                order: 2; /* Move o logo para o meio do header, após o hambúrguer */
                margin-right: auto; /* Empurra os próximos itens para a direita */
            }
            .barra-pesquisa {
                display: none; /* Oculta a barra de pesquisa no header do perfil em mobile, se não for necessária */
            }
            .barra-superior-direita {
                order: 3; /* Move os ícones de notificação/perfil para a direita */
                margin-left: 0; 
                gap: 10px; 
            }
            .hamburger-menu {
                display: block; /* Exibe o ícone do hambúrguer */
                order: 1; /* Coloca o hambúrguer à esquerda */
                margin-right: 15px; /* Espaçamento entre hambúrguer e logo */
            }

            /* Removi a div #fundo que encapsulava o logo e conteudo-layout-principal */
            /* A `body` já é um flex container de coluna, e o `conteudo-layout-principal` também. */
            /* A div `fundo` estava adicionando um nível desnecessário e posições relativas que atrapalhavam. */
            
            .conteudo-layout-principal {
                flex-direction: column; /* Empilha o conteúdo e a barra lateral */
                padding: 10px;
                /* Removi position:relative; bottom: 70px; daqui também */
                margin-top: -30px;
            }
            .barra-lateral-esquerda {
                display: none; /* **Oculta a barra lateral original por padrão em mobile** */
                width: 100%;
                height: auto;
                position: absolute; /* Posição absoluta para cobrir o conteúdo */
                top: 70px; /* Altura do header (ajuste se seu header mudar de altura) */
                left: 0;
                padding: 0; 
                min-height: calc(100vh - 70px); /* Ocupa o restante da tela */
                z-index: 90; /* Fica abaixo da notificação e hambúrguer */
                border-radius: 0; /* Remove border-radius para cobrir toda a largura */
                background-color: #E1CFE9; /* Garante a cor de fundo do menu aberto */
                box-shadow: 0 4px 8px rgba(0,0,0,0.2);
                overflow-y: auto; /* Permite scroll se o menu for muito longo */
            }
            /* Classe para exibir o menu lateral quando o hambúrguer é clicado */
            .barra-lateral-esquerda.active {
                display: flex; /* Exibe o menu lateral quando ativado pelo JS */
                flex-direction: column; /* Itens do menu empilhados */
            }

            .menu-navegacao {
                gap: 0; /* Remove gap entre os itens de navegação em mobile */
            }
            .menu-navegacao .item-navegacao {
                padding: 15px 20px; /* Mais padding para links de toque */
                border-left: none; /* Remove borda lateral */
                border-bottom: 1px solid rgba(0,0,0,0.1); /* Adiciona separador */
            }
            .menu-navegacao .item-navegacao:last-child {
                border-bottom: none; /* Remove separador do último item */
            }
            .menu-navegacao .item-navegacao:hover,
            .menu-navegacao .item-navegacao.ativo {
                border-left: none; /* Certifica-se de que a borda lateral está desativada */
                border-bottom: 1px solid #B469C6; /* Mantém borda inferior ativa */
            }
            .menu-navegacao .item-sair {
                margin-top: 10px; /* Ajusta a margem superior */
                width: 100%;
                justify-content: center;
                text-align: center;
            }
            
            main.conteudo-feed.cadastrar-pet {
                padding: 20px; /* Ajustado padding */
            }
            .formulario-cadastro-pet {
                gap: 15px; /* Reduz o espaçamento entre grupos de formulário */
            }
            .botao-enviar-cadastro {
                width: 100%; /* Botão ocupa a largura total */
                justify-content: center;
            }
        }

        @media (max-width: 600px) {
            .barra-superior {
                padding: 10px;
            }
            .logo {
                max-width: 120px; /* Reduz ainda mais o logo */
            }
            .barra-superior-direita span {
                font-size: 0.8rem;
            }
            .barra-superior-direita i {
                font-size: 0.9rem;
            }
            .menu-navegacao .item-navegacao {
                font-size: 0.9rem;
                padding: 12px 15px;
            }
            main.conteudo-feed.cadastrar-pet {
                padding: 15px; /* Reduz ainda mais o padding */
            }
            .form-grupo label {
                font-size: 0.9rem;
            }
            .form-grupo input, .form-grupo select, .form-grupo textarea {
                font-size: 0.9rem;
                padding: 8px 10px;
            }
            .botao-enviar-cadastro {
                font-size: 1rem;
                padding: 10px 15px;
            }
        }
    </style>
</head>

<body>
    <header class="barra-superior">
        <div class="hamburger-menu" id="hamburger-icon">
            <div class="bar"></div>
            <div class="bar"></div>
            <div class="bar"></div>
        </div>

        <img class="logo" src="img/PetConnect.png" alt="Logo PetConnect">
        
        <div class="barra-superior-direita">
            <div class="notificacao-bell" id="notificacao-bell">
                <i class="fas fa-bell"></i>
                <?php if ($num_notificacoes_nao_lidas > 0): ?>
                    <span class="notificacao-contador"><?php echo $num_notificacoes_nao_lidas; ?></span>
                <?php endif; ?>
                <div class="notificacoes-popup" id="notificacoes-popup">
                    <h4>Notificações</h4>
                    <ul class="notificacoes-lista">
                        <?php if (empty($notificacoes_recentes)): ?>
                            <li class="notificacao-vazia">Nenhuma notificação recente.</li>
                        <?php else: ?>
                            <?php foreach ($notificacoes_recentes as $notif): ?>
                                <li class="<?php echo $notif['lida'] ? '' : 'nao-lida'; ?>" data-id="<?php echo $notif['id']; ?>">
                                    <p><?php echo htmlspecialchars($notif['mensagem']); ?></p>
                                    <small><?php echo htmlspecialchars($notif['data_formatada']); ?></small>
                                    <?php
                                    // Adiciona o link do WhatsApp APENAS se tivermos o telefone
                                    // Verifique se sua query de notificações (`$query_notif`) está buscando
                                    // 'remetente_nome', 'remetente_telefone', e 'pet_nome'.
                                    if (!empty($notif['remetente_telefone'])) {
                                        $telefone_limpo = preg_replace('/[^0-9]/', '', $notif['remetente_telefone']);
                                        $remetente_nome_display = htmlspecialchars($notif['remetente_nome'] ?? 'Alguém');
                                        $pet_notificado_nome_display = htmlspecialchars($notif['pet_nome'] ?? 'um pet'); // Assume 'pet_nome' existe da query
                                        $mensagem_whatsapp = urlencode("Olá, {$remetente_nome_display}! Vi seu interesse em {$pet_notificado_nome_display} e gostaria de conversar sobre a adoção.");
                                        $link_whatsapp = "https://wa.me/55" . $telefone_limpo . "?text=" . $mensagem_whatsapp;
                                        ?>
                                        <a href="<?php echo $link_whatsapp; ?>" target="_blank" class="notificacao-whatsapp-link">
                                            <i class="fab fa-whatsapp"></i> Contatar <?php echo $remetente_nome_display; ?>
                                        </a>
                                        <?php
                                    }
                                    ?>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            <span>Olá, <?php echo $nome_usuario_logado; ?></span>
            <a href="perfil.php" style="color: white; text-decoration: none;"><i class="fas fa-user-circle"></i></a>
        </div>
    </header>

    <div class="conteudo-layout-principal">
        <aside class="barra-lateral-esquerda" id="sidebar-menu">
            <nav class="menu-navegacao">
                <a href="painel.php" class="item-navegacao"><i class="fas fa-paw"></i> Pets Adotar</a>
                <a href="perfil.php" class="item-navegacao"><i class="fas fa-user"></i> Meu perfil</a>
                <a href="encontrar_amigos.php" class="item-navegacao"><i class="fas fa-users"></i> Encontrar Amigos</a>
                <a href="pedidos_amizade.php" class="item-navegacao"><i class="fas fa-handshake"></i> Pedidos de Amizade</a>
                <a href="meus_amigos.php" class="item-navegacao"><i class="fas fa-user-friends"></i> Meus Amigos</a>
                <a href="noticias.php" class="item-navegacao"><i class="fas fa-newspaper"></i> Notícias</a>
                <?php if ($usuario_logado_tipo == 'admin'): ?>
                    <a href="criar_postagem.php" class="item-navegacao active"><i class="fas fa-plus-circle"></i> Criar Postagem</a>
                    <a href="admin_postagens.php" class="item-navegacao"><i class="fas fa-cogs"></i> Gerenciar Postagens</a>
                <?php endif; ?>
                <a href="logout.php" class="item-navegacao item-sair"><i class="fas fa-sign-out-alt"></i> Sair</a>
            </nav>
        </aside>

        <main class="conteudo-feed cadastrar-pet">
            <h2 class="titulo-secao">Cadastrar Novo Pet</h2>
            <form action="" method="POST" enctype="multipart/form-data" class="formulario-cadastro-pet">
                <div class="form-grupo">
                    <label for="nome">Nome do Pet:</label>
                    <input type="text" id="nome" name="nome" required>
                </div>

                <div class="form-grupo">
                    <label for="tipo">Tipo:</label>
                    <select id="tipo" name="tipo" required>
                        <option value="">Selecione</option>
                        <option value="Cachorro">Cachorro</option>
                        <option value="Gato">Gato</option>
                        <option value="Passaro">Pássaro</option>
                        <option value="Outro">Outro</option>
                    </select>
                </div>

                <div class="form-grupo">
                    <label for="raca">Raça:</label>
                    <input type="text" id="raca-pet" name="raca" placeholder="Ex: Golden Retriever, Siamês">
                </div>

                <div class="form-grupo">
                    <label for="idade">Idade (aprox.):</label>
                    <input type="text" id="idade-pet" name="idade" placeholder="Ex: 2 anos, 6 meses">
                </div>

                <div class="form-grupo">
                    <label for="porte">Porte:</label>
                    <select id="porte" name="porte" required>
                        <option value="">Selecione</option>
                        <option value="Pequeno">Pequeno</option>
                        <option value="Médio">Médio</option>
                        <option value="Grande">Grande</option>
                    </select>
                </div>

                <div class="form-grupo">
                    <label for="sexo">Sexo:</label>
                    <select id="sexo" name="sexo" required>
                        <option value="">Selecione</option>
                        <option value="Macho">Macho</option>
                        <option value="Fêmea">Fêmea</option>
                    </select>
                </div>

                <div class="form-grupo">
                    <label for="saude">Saúde:</label>
                    <textarea id="saude-pet" name="saude" rows="4"
                                placeholder="Descreva a saúde, comportamento, se é castrado, vacinado, etc."></textarea>
                </div>

                <div class="form-grupo">
                    <label for="status">Status:</label>
                    <select id="status" name="status" required>
                        <option value="Disponível">Disponível</option>
                        <option value="Adotado">Adotado</option>
                    </select>
                </div>

                <div class="form-grupo">
                    <label for="descricao">Descrição:</label>
                    <textarea id="descricao" name="descricao" rows="4" required></textarea>
                </div>

                <div class="form-grupo">
                    <label for="cidade">Cidade:</label>
                    <input type="text" id="cidade" name="cidade" required>
                </div>

                <div class="form-grupo">
                    <label for="telefone">Telefone:</label>
                    <input type="text" id="telefone" name="telefone" required>
                </div>

                <div class="form-grupo">
                    <label for="imagem">Imagem do Pet:</label>
                    <input type="file" id="imagem" name="imagem" accept="image/*" required>
                    <p class="dica-upload">Envie uma foto clara e atraente do seu pet.</p>
                </div>

                <button type="submit" class="botao-enviar-cadastro"><i class="fas fa-paper-plane"></i>Cadastrar Pet</button>
            </form>
        </main>
    </div>

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://unpkg.com/aos@next/dist/aos.js"></script>
    <script>
        // Inicializa AOS (se houver elementos com data-aos)
        AOS.init({
            duration: 800,
            easing: 'ease-in-out',
            once: true
        });

        $(document).ready(function() {
            // --- Lógica das Notificações ---
            var notificacaoBell = $('#notificacao-bell');
            var notificacoesPopup = $('#notificacoes-popup');

            // Toggle do pop-up ao clicar no sino
            notificacaoBell.on('click', function(event) {
                event.stopPropagation(); // Impede que o clique se propague para o document
                notificacoesPopup.toggleClass('show');

                // Se o pop-up for aberto, marcar todas as notificações como lidas
                if (notificacoesPopup.hasClass('show')) {
                    $.ajax({
                        url: 'marcar_notificacoes_lidas.php', // Você precisará criar este arquivo
                        type: 'POST',
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                $('.notificacao-contador').remove(); // Remove o contador
                                $('.notificacoes-lista li').removeClass('nao-lida'); // Remove destaque de não lida
                            }
                        }
                    });
                }
            });

            // Esconder o pop-up ao clicar fora dele
            $(document).on('click', function(event) {
                if (!notificacaoBell.is(event.target) && notificacaoBell.has(event.target).length === 0 &&
                    !notificacoesPopup.is(event.target) && notificacoesPopup.has(event.target).length === 0) {
                    notificacoesPopup.removeClass('show');
                }
            });

            // Opcional: Marcar notificação individualmente como lida ao clicar (e não no link do WhatsApp)
            $(document).on('click', '.notificacoes-lista li.nao-lida', function(event) {
                if ($(event.target).closest('.notificacao-whatsapp-link').length) {
                    return; // Não faz nada se o clique for no link do WhatsApp
                }
                var notificacaoId = $(this).data('id');
                var listItem = $(this);

                $.ajax({
                    url: 'marcar_notificacao_lida_individual.php', // Crie este arquivo se quiser marcar individualmente
                    type: 'POST',
                    data: { id: notificacaoId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            listItem.removeClass('nao-lida');
                            var $contador = $('.notificacao-contador');
                            if ($contador.length > 0) {
                                var currentCount = parseInt($contador.text());
                                if (currentCount > 1) {
                                    $contador.text(currentCount - 1);
                                } else {
                                    $contador.remove();
                                }
                            }
                        }
                    }
                });
            });

            // --- Lógica do Menu Hambúrguer ---
            const hamburgerIcon = $('#hamburger-icon');
            const sidebarMenu = $('#sidebar-menu'); // O elemento 'barra-lateral-esquerda'

            hamburgerIcon.on('click', function() {
                sidebarMenu.toggleClass('active'); // Alterna a classe 'active' para exibir/ocultar
                hamburgerIcon.toggleClass('open'); // Alterna a classe 'open' para animar o ícone
            });

            // Fecha o menu hambúrguer ao clicar em um link
            $('.menu-navegacao .item-navegacao').on('click', function() {
                if (sidebarMenu.hasClass('active')) { // Só fecha se o menu estiver aberto
                    sidebarMenu.removeClass('active');
                    hamburgerIcon.removeClass('open');
                }
            });

            // Fecha o menu hambúrguer ao clicar fora dele
            $(document).on('click', function(event) {
                // Se o clique não foi dentro do menu lateral E não foi no ícone do hambúrguer
                // E o menu lateral está ativo (aberto)
                if (!sidebarMenu.is(event.target) && sidebarMenu.has(event.target).length === 0 &&
                    !hamburgerIcon.is(event.target) && hamburgerIcon.has(event.target).length === 0 &&
                    sidebarMenu.hasClass('active')) {
                    sidebarMenu.removeClass('active');
                    hamburgerIcon.removeClass('open');
                }
            });

            // Fecha o menu hambúrguer ao redimensionar a tela para desktop
            $(window).on('resize', function() {
                if (window.innerWidth > 1024) { // Mesma largura da media query que oculta o hambúrguer
                    sidebarMenu.removeClass('active');
                    hamburgerIcon.removeClass('open');
                }
            });
        });
    </script>
</body>

</html>