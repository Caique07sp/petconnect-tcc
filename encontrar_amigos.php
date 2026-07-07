<?php
session_start();
include("conexao.php"); // Inclua sua conexão com o banco de dados

// Redireciona se o usuário não estiver logado
if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

$usuario_logado_id = $_SESSION['id'];
$mensagem = ''; // Para exibir mensagens de sucesso ou erro
$termo_busca = ''; // Variável para armazenar o termo de busca

// Lógica para enviar pedido de amizade (permanece a mesma)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enviar_pedido'])) {
    $id_receptor = filter_input(INPUT_POST, 'id_receptor', FILTER_VALIDATE_INT);

    if ($id_receptor && $id_receptor != $usuario_logado_id) {
        // Verifica se já existe um pedido (pendente, aceito ou recusado)
        $stmt_check = $conexao->prepare("SELECT id, status, id_remetente FROM amizades WHERE (id_remetente = ? AND id_receptor = ?) OR (id_remetente = ? AND id_receptor = ?)");
        $stmt_check->bind_param("iiii", $usuario_logado_id, $id_receptor, $id_receptor, $usuario_logado_id);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows > 0) {
            $amizade_existente = $result_check->fetch_assoc();
            if ($amizade_existente['status'] == 'aceita') {
                $mensagem = "<div class='msg-erro'>Vocês já são amigos!</div>";
            } elseif ($amizade_existente['status'] == 'pendente') {
                if ($amizade_existente['id_remetente'] == $usuario_logado_id) {
                    $mensagem = "<div class='msg-erro'>Pedido de amizade já enviado!</div>";
                } else {
                    $mensagem = "<div class='msg-erro'>Você já tem um pedido de amizade pendente deste usuário. Verifique seus pedidos!</div>";
                }
            } else { // Recusada - permite enviar novamente
                // Se foi recusada, pode permitir enviar novamente, ou reativar, ou ter outra lógica.
                // Por simplicidade, vamos permitir enviar um novo pedido se foi recusada,
                // mas você pode ajustar para mudar o status da amizade antiga para 'pendente'
                $stmt_insert = $conexao->prepare("INSERT INTO amizades (id_remetente, id_receptor, status) VALUES (?, ?, 'pendente')");
                $stmt_insert->bind_param("ii", $usuario_logado_id, $id_receptor);
                if ($stmt_insert->execute()) {
                    $mensagem = "<div class='msg-sucesso'>Pedido de amizade enviado com sucesso!</div>";
                } else {
                    $mensagem = "<div class='msg-erro'>Erro ao enviar pedido de amizade: " . $conexao->error . "</div>";
                }
            }
        } else {
            // Insere o novo pedido
            $stmt_insert = $conexao->prepare("INSERT INTO amizades (id_remetente, id_receptor, status) VALUES (?, ?, 'pendente')");
            $stmt_insert->bind_param("ii", $usuario_logado_id, $id_receptor);
            if ($stmt_insert->execute()) {
                $mensagem = "<div class='msg-sucesso'>Pedido de amizade enviado com sucesso!</div>";
            } else {
                $mensagem = "<div class='msg-erro'>Erro ao enviar pedido de amizade: " . $conexao->error . "</div>";
            }
        }
    } else {
        $mensagem = "<div class='msg-erro'>Usuário inválido.</div>";
    }
}

// Lógica para processar a busca
if (isset($_GET['busca']) && !empty(trim($_GET['busca']))) {
    $termo_busca = trim($_GET['busca']);
}

// Constrói a consulta SQL para buscar usuários
$sql_usuarios = "
    SELECT u.id, u.nome, u.email, u.cidade, u.foto
    FROM usuarios u
    WHERE u.id != ?
";

// Adiciona a condição de busca se um termo foi fornecido
if (!empty($termo_busca)) {
    $sql_usuarios .= " AND u.nome LIKE ? "; // Busca por nome
}

$sql_usuarios .= "
    AND u.id NOT IN (
        SELECT CASE
            WHEN id_remetente = ? THEN id_receptor
            ELSE id_remetente
        END
        FROM amizades
        WHERE (id_remetente = ? OR id_receptor = ?)
        AND status IN ('aceita', 'pendente')
    )
    ORDER BY u.nome ASC
";

$stmt_usuarios = $conexao->prepare($sql_usuarios);

// Bind dos parâmetros
if (!empty($termo_busca)) {
    $param_termo_busca = "%" . $termo_busca . "%";
    $stmt_usuarios->bind_param("isiii", $usuario_logado_id, $param_termo_busca, $usuario_logado_id, $usuario_logado_id, $usuario_logado_id);
} else {
    $stmt_usuarios->bind_param("iiii", $usuario_logado_id, $usuario_logado_id, $usuario_logado_id, $usuario_logado_id);
}
$stmt_usuarios->execute();
$result_usuarios = $stmt_usuarios->get_result();

// --- Carrega dados do usuário logado para a barra superior e tipo (para menu admin) ---
$sql_usuario_logado_header = "SELECT nome, tipo FROM usuarios WHERE id = ?";
$stmt_usuario_logado_header = $conexao->prepare($sql_usuario_logado_header);

if ($stmt_usuario_logado_header === false) {
    die('Erro na preparação da consulta de usuário para header: ' . $conexao->error);
}

$stmt_usuario_logado_header->bind_param("i", $usuario_logado_id);
$stmt_usuario_logado_header->execute();
$result_usuario_logado_header = $stmt_usuario_logado_header->get_result();
$usuario_logado_info = $result_usuario_logado_header->fetch_assoc();

$nome_usuario_logado = $usuario_logado_info['nome'] ?? 'Usuário';
$usuario_logado_tipo = $usuario_logado_info['tipo'] ?? 'padrao'; // Usa 'padrao' como fallback se não encontrar

$stmt_usuario_logado_header->close();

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
    $stmt_notif->bind_param("i", $usuario_logado_id);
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
    <title>Encontrar Amigos - PetConecta</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Reset e base */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body { /* Removido .login-page da tag body para ser mais genérico */
            background-color: #d0b1fa;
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


        /* Barra de pesquisa no Header - visível apenas em desktop */
        .barra-pesquisa {
            display: flex;
            align-items: center;
            flex-grow: 1; /* Ocupa o máximo de espaço disponível */
            max-width: 600px; /* Largura máxima para a barra de pesquisa */
            margin: 0 20px; /* Margem horizontal para centralizar */
        }

        .barra-pesquisa input[type="text"] {
            flex: 1;
            padding: 8px 12px;
            border-radius: 20px 0 0 20px;
            border: none;
            outline: none;
            font-size: 14px;
        }

        .barra-pesquisa button {
            background-color: #9E50B1; /* Cor do botão de pesquisa */
            border: none;
            padding: 8px 16px;
            border-radius: 0 20px 20px 0;
            color: white;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .barra-pesquisa button:hover {
            background-color: #B469C6;
        }

        .barra-superior-direita {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 15px; /* Espaçamento entre os ícones e o nome */
            font-size: 1.2rem;
            margin-left: auto; /* Empurra para a direita */
            /* Removi posições relativas (bottom, top) para flexibilidade */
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
        /* Removido #fundo e suas propriedades absolutas/relativas, que atrapalham o layout flex */
        /* O body já é um flex column, então o conteúdo se alinhará. */
        
        .conteudo-layout-principal {
            display: flex;
            gap: 20px;
            padding: 20px;
            flex: 1; /* Faz o conteúdo principal crescer */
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

        .barra-lateral-esquerda i {
            margin-right: 10px; /* Espaçamento para ícones no menu */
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

        /* Conteúdo principal - encontrar amigos */
        .conteudo-feed {
            flex: 1;
            background-color: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 15px #C9A6D5;
            min-height: 80vh;
        }

        .titulo-secao {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 20px;
            color: #6F3880;
        }

        /* Nova seção de busca */
        .secao-busca {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
        }

        .secao-busca input[type="text"] {
            flex: 1;
            padding: 10px 15px;
            border-radius: 20px;
            border: 1px solid #C9A6D5;
            font-size: 16px;
            outline: none;
            background-color: #F4F0F8;
        }

        .secao-busca button {
            background-color: #9E50B1;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            font-weight: 600;
            transition: background-color 0.3s ease;
        }

        .secao-busca button:hover {
            background-color: #B469C6;
        }

        .lista-usuarios {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
        }

        .card-usuario {
            background-color: #F4F0F8;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .card-usuario img {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 15px;
            border: 3px solid #9E50B1;
        }

        .card-usuario h4 {
            font-size: 20px;
            margin-bottom: 5px;
            color: #6F3880;
        }

        .card-usuario p {
            font-size: 14px;
            color: #5D4C64;
            margin-bottom: 15px;
        }

        .card-usuario button {
            background-color: #9E50B1;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            font-weight: 600;
            transition: background-color 0.3s ease;
        }

        .card-usuario button:hover {
            background-color: #B469C6;
        }

        .msg-erro, .msg-sucesso {
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 5px;
            text-align: center;
            font-weight: 600;
            opacity: 0; /* Começa invisível */
            transition: opacity 0.5s ease-in-out; /* Transição suave */
            position: fixed; /* Fixa na tela */
            top: 10px; /* Posição no topo */
            left: 50%;
            transform: translateX(-50%);
            z-index: 1001; /* Acima de tudo */
            min-width: 280px;
        }

        .msg-erro.show, .msg-sucesso.show {
            opacity: 1; /* Torna visível */
        }

        .msg-erro {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .msg-sucesso {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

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
            
            .conteudo-layout-principal {
                flex-direction: column; /* Empilha o conteúdo e a barra lateral */
                margin-top: -20px;
                padding: 10px;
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
            
            .conteudo-feed {
                padding: 20px; /* Ajustado padding */
                min-height: auto; /* Permite que o height se ajuste */
            }
            .secao-busca {
                flex-direction: column; /* Empilha o input e o botão de busca */
            }
            .secao-busca input[type="text"],
            .secao-busca button {
                width: 100%; /* Ocupa a largura total */
            }
            .lista-usuarios {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); /* Ajuste para mais cards por linha, se couber */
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
            .conteudo-feed {
                padding: 15px; /* Reduz ainda mais o padding */
            }
            .card-usuario {
                padding: 15px;
            }
            .card-usuario h4 {
                font-size: 18px;
            }
            .card-usuario p {
                font-size: 13px;
            }
            .card-usuario button {
                font-size: 0.9rem;
                padding: 8px 12px;
            }
            .lista-usuarios {
                grid-template-columns: 1fr; /* Uma única coluna */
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
            <span>Olá, <?php echo htmlspecialchars($nome_usuario_logado); ?></span>
            <a href="perfil.php" style="color: white; text-decoration: none;"><i class="fas fa-user-circle"></i></a>
        </div>
    </header>

    <div class="conteudo-layout-principal">
        <aside class="barra-lateral-esquerda" id="sidebar-menu">
            <nav class="menu-navegacao">
                <a href="painel.php" class="item-navegacao"><i class="fas fa-paw"></i> Pets Adotar</a>
                <a href="perfil.php" class="item-navegacao"><i class="fas fa-user"></i> Meu perfil</a>
                <a href="encontrar_amigos.php" class="item-navegacao active"><i class="fas fa-users"></i> Encontrar Amigos</a>
                <a href="pedidos_amizade.php" class="item-navegacao"><i class="fas fa-handshake"></i> Pedidos de Amizade</a>
                <a href="meus_amigos.php" class="item-navegacao"><i class="fas fa-user-friends"></i> Meus Amigos</a>
                <a href="noticias.php" class="item-navegacao"><i class="fas fa-newspaper"></i> Notícias</a>
                <?php if ($usuario_logado_tipo == 'admin'): ?>
                    <a href="criar_postagem.php" class="item-navegacao"><i class="fas fa-plus-circle"></i> Criar Postagem</a>
                    <a href="admin_postagens.php" class="item-navegacao"><i class="fas fa-cogs"></i> Gerenciar Postagens</a>
                <?php endif; ?>
                <a href="logout.php" class="item-navegacao item-sair"><i class="fas fa-sign-out-alt"></i> Sair</a>
            </nav>
        </aside>

        <main class="conteudo-feed">
            <h2 class="titulo-secao">Encontrar Amigos</h2>

            <?php if (!empty($mensagem)): ?>
                <div id="toast-message-container" class="<?php echo strpos($mensagem, 'sucesso') !== false ? 'msg-sucesso' : 'msg-erro'; ?>">
                    <?php echo $mensagem; ?>
                </div>
            <?php endif; ?>

            <form action="encontrar_amigos.php" method="GET" class="secao-busca">
                <input type="text" name="busca" placeholder="Buscar por nome de usuário..." value="<?php echo htmlspecialchars($termo_busca); ?>">
                <button type="submit"><i class="fas fa-search"></i> Buscar</button>
            </form>

            <div class="lista-usuarios">
                <?php if ($result_usuarios->num_rows > 0): ?>
                    <?php while ($usuario = $result_usuarios->fetch_assoc()): ?>
                        <div class="card-usuario">
                            <?php
                            $caminho_foto = !empty($usuario['foto']) && file_exists($usuario['foto'])
                                ? htmlspecialchars($usuario['foto'])
                                : 'https://via.placeholder.com/100/CCCCCC/FFFFFF?text=Avatar';
                            ?>
                            <img src="<?php echo $caminho_foto; ?>" alt="Foto de <?php echo htmlspecialchars($usuario['nome']); ?>">
                            <h4><?php echo htmlspecialchars($usuario['nome']); ?></h4>
                            <p><?php echo htmlspecialchars($usuario['cidade']); ?></p>
                            <form action="encontrar_amigos.php" method="POST">
                                <input type="hidden" name="id_receptor" value="<?php echo $usuario['id']; ?>">
                                <button type="submit" name="enviar_pedido">Adicionar Amigo</button>
                            </form>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="text-align: center; grid-column: 1 / -1; color: #888; padding: 20px;">
                        Nenhum usuário encontrado com este nome ou para adicionar como amigo.
                    </p>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script>
        $(document).ready(function() {
            // --- Lógica das Notificações (adaptada) ---
            var notificacaoBell = $('#notificacao-bell');
            var notificacoesPopup = $('#notificacoes-popup');

            notificacaoBell.on('click', function(event) {
                event.stopPropagation();
                notificacoesPopup.toggleClass('show');

                if (notificacoesPopup.hasClass('show') && $('.notificacao-contador').length > 0) {
                    $.ajax({
                        url: 'marcar_notificacoes_lidas.php',
                        type: 'POST',
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                $('.notificacao-contador').remove();
                                $('.notificacoes-lista li').removeClass('nao-lida');
                            }
                        }
                    });
                }
            });

            $(document).on('click', function(event) {
                if (!notificacaoBell.is(event.target) && notificacaoBell.has(event.target).length === 0 &&
                    !notificacoesPopup.is(event.target) && notificacoesPopup.has(event.target).length === 0) {
                    notificacoesPopup.removeClass('show');
                }
            });

            $(document).on('click', '.notificacoes-lista li.nao-lida', function(event) {
                if ($(event.target).closest('.notificacao-whatsapp-link').length) {
                    return; 
                }
                var notificacaoId = $(this).data('id');
                var listItem = $(this);

                $.ajax({
                    url: 'marcar_notificacao_lida_individual.php',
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

            // --- Lógica para exibir a mensagem de sucesso/erro (toast-like) ---
            var toastMessageContainer = $('#toast-message-container');
            if (toastMessageContainer.length && toastMessageContainer.text().trim() !== '') {
                toastMessageContainer.addClass('show');
                setTimeout(function() {
                    toastMessageContainer.removeClass('show');
                }, 4000); // Esconde a mensagem após 4 segundos
            }
        });
    </script>
</body>
</html>