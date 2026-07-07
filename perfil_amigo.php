<?php
session_start();
include 'conexao.php'; // Inclua sua conexão com o banco de dados

// Verifica se o usuário está logado
if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

// Verifica se o ID do amigo foi passado na URL
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    echo "ID do perfil não especificado ou inválido.";
    exit();
}

$usuario_logado_id = $_SESSION['id'];
$amigo_id = intval($_GET['id']);

// Impede que o usuário veja o próprio perfil como "perfil do amigo" (opcional)
if ($amigo_id === $usuario_logado_id) {
    header("Location: perfil.php"); // Redireciona para o próprio perfil
    exit();
}

// ----------------------------------------------------
// Busca os dados do usuário logado para o header e tipo (para menu admin)
// ----------------------------------------------------
$sql_usuario_logado_header = "SELECT nome, tipo FROM usuarios WHERE id = ?";
$stmt_usuario_logado_header = $conexao->prepare($sql_usuario_logado_header);
if ($stmt_usuario_logado_header === false) {
    die('Erro na preparação da consulta de usuário: ' . $conexao->error);
}
$stmt_usuario_logado_header->bind_param("i", $usuario_logado_id);
$stmt_usuario_logado_header->execute();
$result_usuario_logado_header = $stmt_usuario_logado_header->get_result();
$usuario_logado_info = $result_usuario_logado_header->fetch_assoc();
$nome_usuario_logado = $usuario_logado_info['nome'] ?? 'Usuário';
$usuario_logado_tipo = $usuario_logado_info['tipo'] ?? 'padrao';
$stmt_usuario_logado_header->close();

// ----------------------------------------------------
// Lógica para Contar e Buscar Notificações (para o header)
// ----------------------------------------------------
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
if ($stmt_notif === false) {
    error_log("Erro na preparação da consulta de notificações: " . $conexao->error);
} else {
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
}

// ----------------------------------------------------
// Lógica para Buscar Dados do Amigo
// ----------------------------------------------------
$query_amigo = "SELECT id, nome, email, cidade, foto, descricao, telefone
                 FROM usuarios WHERE id = ?";
$stmt_amigo = $conexao->prepare($query_amigo);
$stmt_amigo->bind_param("i", $amigo_id);
$stmt_amigo->execute();
$result_amigo = $stmt_amigo->get_result();

if ($result_amigo->num_rows === 0) {
    echo "Perfil do amigo não encontrado.";
    exit();
}
$amigo = $result_amigo->fetch_assoc();
$stmt_amigo->close();

// ----------------------------------------------------
// Verifica se há amizade aceita entre os dois usuários
// --- INICIALIZAÇÃO DA VARIÁVEL CORRIGIDA ---
$eh_amigo = false; // Inicializa a variável para evitar Undefined variable
// ----------------------------------------------------
$query_check_amizade = "SELECT id FROM amizades
                        WHERE (id_remetente = ? AND id_receptor = ?)
                           OR (id_remetente = ? AND id_receptor = ?)
                        AND status = 'aceita'";
$stmt_check_amizade = $conexao->prepare($query_check_amizade);
$stmt_check_amizade->bind_param("iiii", $usuario_logado_id, $amigo_id, $amigo_id, $usuario_logado_id);
$stmt_check_amizade->execute();
$result_check_amizade = $stmt_check_amizade->get_result();
if ($result_check_amizade->num_rows > 0) {
    $eh_amigo = true;
}
$stmt_check_amizade->close();
$conexao->close(); // Fecha a conexão após todas as consultas

?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil de <?php echo htmlspecialchars($amigo['nome'] ?? 'Amigo'); ?> - PetConnect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* RESET BÁSICO */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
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

        /* --- HEADER --- */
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

        /* Barra de pesquisa no Header - visível apenas em desktop (ocultada nesta página) */
        .barra-pesquisa {
            display: none; /* Oculta a barra de pesquisa nesta página */
        }

        .barra-superior-direita {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 15px; /* Espaçamento entre os ícones e o nome */
            font-size: 1.2rem;
            margin-left: auto; /* Empurra para a direita */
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

        .menu-navegacao .item-navegacao:hover,
        .menu-navegacao .item-navegacao.ativo {
            background-color: #9E50B1;
            color: white;
            border-left: 4px solid #B469C6;
        }

        .menu-navegacao .item-sair {
            margin-top: auto; /* Empurra para a parte inferior da barra lateral */
            color: #8B0000;
        }

        .item-sair:hover {
            background-color: #9E50B1;
            color: white;
        }

        /* MAIN - CONTEÚDO PRINCIPAL (para a página de perfil) */
        main.conteudo-feed.perfil-amigo {
            flex: 1;
            background-color: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 15px #C9A6D5;
            min-height: 70vh;
            display: flex;
            flex-direction: column;
            align-items: center; /* Centraliza o conteúdo do perfil */
        }

        .titulo-secao {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 20px;
            color: #6F3880;
            text-align: center;
        }

        .perfil-card {
            background-color: #F4F0F8;
            border-radius: 12px;
            box-shadow: 0 0 10px #C9A6D5;
            padding: 30px;
            width: 100%;
            max-width: 600px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 20px;
        }

        .perfil-foto {
            width: 180px;
            height: 180px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid #9E50B1;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        .perfil-info {
            text-align: center;
        }

        .perfil-info h3 {
            font-size: 2rem;
            color: #6F3880;
            margin-bottom: 10px;
        }

        .perfil-info p {
            font-size: 1.1rem;
            color: #5D4C64;
            margin-bottom: 8px;
        }

        .perfil-info strong {
            color: #9E50B1;
        }

        .perfil-descricao {
            background-color: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.05);
            text-align: left;
            width: 100%;
            max-width: 550px;
            font-size: 1rem;
            color: #2B2232;
            line-height: 1.6;
        }

        .perfil-acoes {
            margin-top: 20px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap; /* Permite que os botões quebrem linha */
            justify-content: center; /* Centraliza as ações */
        }

        .perfil-acoes .botao-acao {
            background-color: #9E50B1;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 30px;
            cursor: pointer;
            font-weight: 600;
            font-size: 1rem;
            transition: background-color 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none; /* Para links */
        }

        .perfil-acoes .botao-acao:hover {
            background-color: #6F3880;
        }

        .botao-voltar-perfil {
            margin-top: 30px;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: #9E50B1;
            font-weight: 600;
            text-decoration: none;
            font-size: 1.1rem;
            transition: color 0.3s ease;
            align-self: flex-start; /* Alinha à esquerda */
        }

        .botao-voltar-perfil:hover {
            color: #6F3880;
        }
        
        /* Estilo para o link do WhatsApp no perfil do amigo */
        .perfil-acoes .whatsapp-link {
            background-color: #25D366; /* Cor oficial do WhatsApp */
            color: white;
        }

        .perfil-acoes .whatsapp-link:hover {
            background-color: #1DA851; /* Tom mais escuro no hover */
        }

        /* --- MODAL DE CONFIRMAÇÃO --- */
        .modal-personalizado {
            display: none; /* Inicia oculto */
            position: fixed; /* Posição fixa para cobrir a tela */
            z-index: 1000; /* Acima de outros elementos */
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto; /* Habilita scroll se o conteúdo for muito grande */
            background-color: rgba(0, 0, 0, 0.6); /* Fundo semi-transparente escuro */
            justify-content: center; /* Centraliza horizontalmente (quando display: flex) */
            align-items: center;    /* Centraliza verticalmente (quando display: flex) */
        }

        .modal-conteudo {
            background-color: #fefefe; /* Fundo branco do modal */
            margin: auto; /* Para garantir o centralização */
            padding: 30px; /* Espaçamento interno */
            border-radius: 10px; /* Cantos arredondados */
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3); /* Sombra suave */
            width: 90%; /* Largura padrão */
            max-width: 450px; /* Largura máxima */
            text-align: center; /* Centraliza o texto */
            position: relative; /* Para posicionar o botão de fechar */
            animation: fadeInScale 0.3s ease-out; /* Animação de entrada */
        }

        @keyframes fadeInScale {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .fechar-modal {
            color: #aaa;
            position: absolute;
            top: 10px;
            right: 15px;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s ease;
        }

        .fechar-modal:hover,
        .fechar-modal:focus {
            color: #333;
        }

        .modal-conteudo h2 {
            color: #9E50B1; /* Cor do título */
            margin-bottom: 15px;
            font-size: 24px;
        }

        .modal-conteudo p {
            color: #5D4C64; /* Cor do texto */
            margin-bottom: 25px;
            line-height: 1.6;
        }

        .modal-botoes {
            display: flex;
            justify-content: center;
            gap: 15px; /* Espaçamento entre os botões */
        }

        .botao-modal {
            padding: 10px 25px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none; /* Para o link de exclusão */
            display: inline-block; /* Para que o padding funcione corretamente no <a> */
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.2s ease;
            font-size: 15px;
        }

        .botao-modal.cancelar {
            background-color: #f0f0f0; /* Cinza claro */
            color: #5D4C64;
            border: 1px solid #ccc;
        }

        .botao-modal.cancelar:hover {
            background-color: #e0e0e0;
            transform: translateY(-1px);
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .botao-modal.confirmar {
            background-color: #dc3545; /* Vermelho forte */
            color: white;
        }

        .botao-modal.confirmar:hover {
            background-color: #c82333; /* Vermelho mais escuro */
            transform: translateY(-1px);
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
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
                order: 2; /* Move os ícones para o meio */
                margin-left: 0; /* Remove a margem automática */
                gap: 10px; /* Reduz o espaçamento */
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
                border-bottom: none; /* Removido separador do último item */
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
            
            main.conteudo-feed.perfil-amigo {
                padding: 20px; /* Ajustado padding */
                min-height: auto; /* Permite que o height se ajuste */
            }
            .perfil-card {
                padding: 20px;
            }
            .perfil-foto {
                width: 150px;
                height: 150px;
            }
            .perfil-info h3 {
                font-size: 1.6rem;
            }
            .perfil-info p {
                font-size: 1rem;
            }
            .perfil-descricao {
                padding: 10px;
                font-size: 0.95rem;
            }
            .perfil-acoes {
                flex-direction: column;
                gap: 10px;
            }
            .perfil-acoes .botao-acao {
                width: 100%;
                justify-content: center;
            }
            .botao-voltar-perfil {
                align-self: center; /* Centraliza o botão voltar */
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
            main.conteudo-feed.perfil-amigo {
                padding: 15px; /* Reduz ainda mais o padding */
            }
            .perfil-foto {
                width: 120px;
                height: 120px;
            }
            .perfil-info h3 {
                font-size: 1.3rem;
            }
            .perfil-info p {
                font-size: 0.9rem;
            }
            .perfil-acoes .botao-acao {
                font-size: 0.9rem;
                padding: 8px 15px;
            }
            .botao-voltar-perfil {
                font-size: 0.9rem;
                padding: 8px 15px;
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
                <a href="encontrar_amigos.php" class="item-navegacao"><i class="fas fa-users"></i> Encontrar Amigos</a>
                <a href="pedidos_amizade.php" class="item-navegacao"><i class="fas fa-handshake"></i> Pedidos de Amizade</a>
                <a href="meus_amigos.php" class="item-navegacao active"><i class="fas fa-user-friends"></i> Meus Amigos</a>
                <a href="noticias.php" class="item-navegacao"><i class="fas fa-newspaper"></i> Notícias</a>
                <?php if ($usuario_logado_tipo == 'admin'): ?>
                    <a href="criar_postagem.php" class="item-navegacao"><i class="fas fa-plus-circle"></i> Criar Notícia</a>
                    <a href="admin_postagens.php" class="item-navegacao"><i class="fas fa-cogs"></i> Gerenciar Notícias</a>
                <?php endif; ?>
                <a href="logout.php" class="item-navegacao item-sair"><i class="fas fa-sign-out-alt"></i> Sair</a>
            </nav>
        </aside>
        <main class="conteudo-feed perfil-amigo">
            <h2 class="titulo-secao">Perfil de Amigo: <?php echo htmlspecialchars($amigo['nome'] ?? 'Erro'); ?></h2>

            <div class="perfil-card">
                <img src="<?php echo htmlspecialchars($amigo['foto'] ?: 'img/default_user.png'); ?>" alt="Foto de perfil de <?php echo htmlspecialchars($amigo['nome'] ?? 'Amigo'); ?>" class="perfil-foto">
                <div class="perfil-info">
                    <h3><?php echo htmlspecialchars($amigo['nome'] ?? 'Nome não disponível'); ?></h3>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($amigo['email'] ?? 'Não disponível'); ?></p>
                    <p><strong>Cidade:</strong> <?php echo htmlspecialchars($amigo['cidade'] ?? 'Não informada'); ?></p>
                    <?php if (!empty($amigo['telefone'])): ?>
                         <p><strong>Telefone:</strong> <?php echo htmlspecialchars($amigo['telefone']); ?></p>
                    <?php endif; ?>
                </div>
                <?php if (!empty($amigo['descricao'])): ?>
                    <div class="perfil-descricao">
                        <p><strong>Sobre mim:</strong> <?php echo nl2br(htmlspecialchars($amigo['descricao'])); ?></p>
                    </div>
                <?php endif; ?>

                <div class="perfil-acoes">
                    <?php if ($eh_amigo): ?>
                        <button class="botao-acao btn-excluir-amigo" data-amigo-id="<?php echo $amigo['id'] ?? ''; ?>" style="background-color: #E74C3C;">
                            <i class="fas fa-user-minus"></i> Desfazer Amizade
                        </button>
                         <?php
                        // Link do WhatsApp apenas se o telefone do amigo estiver disponível
                        if (!empty($amigo['telefone'])) {
                            $telefone_limpo_amigo = preg_replace('/[^0-9]/', '', $amigo['telefone']);
                            $mensagem_whatsapp_amigo = urlencode("Olá, " . htmlspecialchars($amigo['nome'] ?? 'amigo') . "! Vi seu perfil no PetConnect e gostaria de conversar.");
                            $link_whatsapp_amigo = "https://wa.me/55" . $telefone_limpo_amigo . "?text=" . $mensagem_whatsapp_amigo;
                            echo '<a href="' . $link_whatsapp_amigo . '" target="_blank" class="botao-acao whatsapp-link"><i class="fab fa-whatsapp"></i> Conversar</a>';
                        }
                        ?>
                    <?php else: ?>
                        <p style="color: #6F3880; font-weight: bold;">Você não é amigo deste usuário.</p>
                        <?php
                        // Para mostrar o botão de adicionar amigo aqui, você precisaria de uma lógica
                        // similar à de `encontrar_amigos.php` para verificar se já há um pedido pendente.
                        // Por simplicidade, este exemplo só mostra a mensagem de "não é amigo".
                        ?>
                    <?php endif; ?>
                </div>
            </div>

            <a href="javascript:history.back()" class="botao-voltar-perfil"><i class="fas fa-arrow-left"></i> Voltar</a>
        </main>
    </div>

    <div id="confirmacaoModal" class="modal-personalizado">
        <div class="modal-conteudo">
            <span class="fechar-modal">&times;</span>
            <h2>Confirmar Ação</h2>
            <p>Tem certeza que deseja continuar? Esta ação não pode ser desfeita.</p>
            <div class="modal-botoes">
                <button id="cancelarAcao" class="botao-modal cancelar">Não, Manter</button>
                <a href="#" id="confirmarAcao" class="botao-modal confirmar">Sim, Continuar</a>
            </div>
        </div>
    </div>

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script>
        $(document).ready(function() {
            // --- Lógica para o modal de confirmação (agora mais genérico) ---
            const modal = document.getElementById('confirmacaoModal');
            const fecharBtn = document.querySelector('.fechar-modal');
            const cancelarBtn = document.getElementById('cancelarAcao'); // Renomeado ID para ser mais genérico
            const confirmarBtn = document.getElementById('confirmarAcao'); // Renomeado ID para ser mais genérico

            // Função para exibir o modal
            function showConfirmationModal(message, confirmUrl, redirectUrl) {
                modal.querySelector('p').innerHTML = message; // Altera a mensagem do modal
                confirmarBtn.href = confirmUrl; // Define o link do botão de confirmação
                // redirectUrl não é usado diretamente aqui, mas pode ser passado para o PHP se a ação for AJAX
                modal.style.display = 'flex'; // Exibe o modal
            }

            // Ativa o modal para o botão "Desfazer Amizade"
            $(document).on('click', '.btn-excluir-amigo', function(event) {
                event.preventDefault(); // Impede a ação padrão
                var amigoId = $(this).data('amigo-id');
                showConfirmationModal(
                    'Tem certeza que deseja desfazer a amizade com este usuário?',
                    'excluir_amizade.php?amigo_id=' + amigoId, // URL para processar a exclusão
                    'meus_amigos.php' // Redireciona para a lista de amigos após sucesso
                );
            });

            // Adiciona listener para o botão de confirmação no modal
            confirmarBtn.addEventListener('click', function(event) {
                event.preventDefault(); // Impede o redirecionamento imediato

                // Para desfazer amizade, geralmente redirecionamos após o sucesso no PHP.
                // Se a ação de exclusão do amigo for feita via AJAX, a lógica seria diferente aqui.
                // Como seu script PHP de exclusão faz um `header("Location: meus_amigos.php")`,
                // basta redirecionar para a URL do botão confirmar.
                window.location.href = confirmarBtn.href;
            });


            // Fecha o modal ao clicar no 'X'
            fecharBtn.addEventListener('click', function() {
                modal.style.display = 'none';
            });

            // Fecha o modal ao clicar no botão 'Não, Manter'
            cancelarBtn.addEventListener('click', function() {
                modal.style.display = 'none';
            });

            // Fecha o modal se o usuário clicar fora do conteúdo do modal
            window.addEventListener('click', function(event) {
                if (event.target == modal) {
                    modal.style.display = 'none';
                }
            });


            // --- Lógica para o pop-up de notificações ---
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
                        },
                        error: function(jqXHR, textStatus, errorThrown) {
                            console.error("Erro ao marcar notificações como lidas: " + textStatus + ' : ' + errorThrown);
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
                    },
                    error: function(jqXHR, textStatus, errorThrown) {
                        console.error("Erro ao marcar notificação individualmente: " + textStatus + ' : ' + errorThrown);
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
        });
    </script>
</body>
</html>