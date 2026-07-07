<?php
session_start();
include 'conexao.php'; // Certifique-se de que este arquivo conecta ao seu banco de dados

// Verifica se o usuário está logado
if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id'])) {
    echo "ID do pet não especificado.";
    exit();
}

$usuario_id = $_SESSION['id'];

// Busca os dados do usuário logado (para o header)
// **USAR PREPARED STATEMENTS AQUI TAMBÉM É UMA BOA PRÁTICA DE SEGURANÇA.**
$stmt_usuario_logado_header = $conexao->prepare("SELECT nome, tipo FROM usuarios WHERE id = ?");
if ($stmt_usuario_logado_header === false) {
    die('Erro na preparação da consulta de usuário para header: ' . $conexao->error);
}
$stmt_usuario_logado_header->bind_param("i", $usuario_id);
$stmt_usuario_logado_header->execute();
$result_usuario_logado_header = $stmt_usuario_logado_header->get_result();
$usuario_header_info = $result_usuario_logado_header->fetch_assoc();
$nome_usuario_logado = $usuario_header_info['nome'] ?? 'Usuário';
$usuario_logado_tipo = $usuario_header_info['tipo'] ?? 'padrao'; // Para o menu de admin
$stmt_usuario_logado_header->close();


$pet_id = intval($_GET['id']);

// **USAR PREPARED STATEMENTS AQUI TAMBÉM É FUNDAMENTAL PARA SEGURANÇA.**
$query = "SELECT pets.*, usuarios.nome AS nome_dono, usuarios.id AS id_dono_pet, usuarios.telefone AS telefone_dono
          FROM pets
          JOIN usuarios ON pets.usuario_id = usuarios.id
          WHERE pets.id = ?";
$stmt_pet = $conexao->prepare($query);
if ($stmt_pet === false) {
    die('Erro na preparação da consulta de pet: ' . $conexao->error);
}
$stmt_pet->bind_param("i", $pet_id);
$stmt_pet->execute();
$result = $stmt_pet->get_result();

if ($result->num_rows == 0) {
    echo "Pet não encontrado.";
    exit();
}

$pet = $result->fetch_assoc();
$stmt_pet->close(); // Fechar o statement do pet

// ----------------------------------------------------
// Lógica para Contar Notificações Não Lidas
// ----------------------------------------------------
$num_notificacoes_nao_lidas = 0;
$notificacoes_recentes = [];

// CORREÇÃO AQUI: Adicionada 'u.telefone' à query de notificações
$query_notif = "SELECT n.id, n.mensagem, n.lida, DATE_FORMAT(n.data_criacao, '%d/%m/%Y %H:%i') as data_formatada,
                       u.nome as remetente_nome, u.telefone as remetente_telefone, p.nome as pet_nome
                FROM notificacoes n
                JOIN usuarios u ON n.id_remetente = u.id
                JOIN pets p ON n.id_pet = p.id
                WHERE n.id_receptor = ?
                ORDER BY n.data_criacao DESC
                LIMIT 5"; // Limita para não sobrecarregar o pop-up

$stmt_notif = $conexao->prepare($query_notif);
if ($stmt_notif) {
    $stmt_notif->bind_param("i", $usuario_id);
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
    // Tratar erro na preparação da query, se necessário
    error_log("Erro na preparação da query de notificações: " . $conexao->error);
}

// Fechar a conexão no final do arquivo, se não for mais usá-la.
$conexao->close();

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalhes do Pet - <?php echo htmlspecialchars($pet['nome']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/aos@next/dist/aos.css" />
    <style>
        /* Reset básico */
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

        /* Barra de pesquisa pode não ser necessária na página de detalhes do pet,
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
            /* Removida `position: relative; top: 90px;` para melhor fluxo flex */
        }

        .item-sair:hover {
            background-color: #9E50B1;
            color: white;
        }

        /* MAIN - CONTEÚDO PRINCIPAL (DETALHES DO PET) */
        main.conteudo-feed.detalhes-pet {
            flex: 1;
            background-color: white;
            padding: 30px; /* Reduzido o padding para mobile */
            border-radius: 10px;
            box-shadow: 0 0 15px #C9A6D5;
            display: flex;
            flex-direction: column;
        }
        
        .titulo-secao {
            font-size: 28px; /* Aumentado para destaque */
            font-weight: 700;
            margin-bottom: 25px; /* Maior espaçamento */
            color: #9E50B1; 
            text-align: center; /* Centralizado */
        }

        /* DETALHES DO PET CARD */
        .detalhes-card-pet {
            display: flex;
            flex-direction: row; /* Padrão desktop: lado a lado */
            align-items: flex-start; /* Alinha o topo da imagem/texto */
            gap: 30px; /* Aumentado o espaçamento entre a imagem e as informações */
            background-color: #F4F0F8;
            border-radius: 12px;
            box-shadow: 0 0 10px #C9A6D5;
            padding: 20px; /* Padding interno do card */
        }

        .Imagem-pet {
            width: 300px;
            height: 250px; /* Altura fixa para consistência */
            object-fit: cover;
            border: 3px solid #9E50B1; 
            border-radius: 15px;
            /* Removi posições relativas (top, left) que quebravam o layout flex */
        }

        .Sobre-pet {
            flex-grow: 1; /* Permite que o texto ocupe o espaço restante */
            /* Removi posições relativas (bottom, left) que quebravam o layout flex */
        }

        .Sobre-pet h3 {
            font-size: 1.5rem; /* Aumentado o tamanho do nome do pet */
            color: #9E50B1;
            margin-bottom: 1rem;
            font-weight: 700;
        }

        .Sobre-pet p {
            margin-bottom: 0.5rem; /* Ajustado espaçamento */
            font-size: 1rem; /* Aumentado o tamanho da fonte para leitura */
        }

        .Sobre-pet strong {
            color: #6F3880;
        }

        /* BOTÕES DE AÇÃO */
        .detalhes-acoes {
            display: flex;
            gap: 15px; /* Espaçamento entre os botões */
            margin-top: 25px; /* Espaçamento do conteúdo acima */
            justify-content: flex-start; /* Alinha os botões à esquerda */
            flex-wrap: wrap; /* Permite que os botões quebrem linha */
            /* Removi posições relativas (bottom, left) que quebravam o layout flex */
        }

        .botao-interessado, .botao-compartilhar {
            background-color: #9E50B1;
            border: none;
            color: white;
            padding: 0.5rem 0.9rem;
            font-size: 1.1rem;
            border-radius: 30px;
            cursor: pointer;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        .botao-interessado:hover, .botao-compartilhar:hover {
            background-color: #6F3880;
            transform: translateY(-2px); /* Efeito sutil ao hover */
        }
        
        .detalhes-acoes .seu-pet-aviso {
            color: #6F3880; 
            font-weight: bold;
            /* Removi posições relativas (bottom, left) que quebravam o layout flex */
            margin-top: 10px; /* Adiciona um pequeno espaçamento */
        }

        /* BOTÃO VOLTAR */
        .botao-voltar {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 30px; /* Aumentado o espaçamento superior */
            color: #9E50B1;
            font-weight: 600;
            text-decoration: none;
            font-size: 1.1rem;
            transition: color 0.3s ease;
            align-self: flex-start; /* Alinha à esquerda dentro do main */
            margin-left: 0; /* Alinha com o padding do main */
        }

        .botao-voltar i {
            margin-right: 5px;
        }

        .botao-voltar:hover {
            color: #6F3880;
        }

        /* Estilo para a Notificação Toast */
        .toast-notification {
            visibility: hidden; /* Escondido por padrão */
            min-width: 250px; /* Largura mínima da notificação */
            background-color: #6F3880; /* Cor roxa do seu tema */
            color: #fff; /* Cor do texto (branco) */
            text-align: center;
            border-radius: 8px; /* Bordas arredondadas */
            padding: 16px; /* Espaçamento interno */
            position: fixed; /* Fixa na tela, não rola com o conteúdo */
            z-index: 1000; /* Garante que fique acima de outros elementos */
            left: 50%; /* Centraliza horizontalmente */
            transform: translateX(-50%); /* Ajuste para centralização perfeita */
            bottom: 30px; /* Posição na parte inferior da tela */
            font-size: 17px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2); /* Sombra para dar profundidade */
            opacity: 0; /* Começa invisível */
            /* Transição suave para aparecer e desaparecer */
            transition: visibility 0s, opacity 0.5s ease-in-out, background-color 0.3s ease;
            display: flex; /* Para alinhar o ícone e o texto */
            align-items: center; /* Alinha verticalmente no centro */
            justify-content: center; /* Alinha horizontalmente no centro */
            gap: 10px; /* Espaçamento entre ícone e texto */
        }

        /* Quando a classe 'show' é adicionada, a notificação aparece */
        .toast-notification.show {
            visibility: visible;
            opacity: 1;
        }

        /* Estilo para o ícone dentro do toast */
        .toast-notification i {
            font-size: 1.3em; /* Tamanho do ícone maior */
        }
        
        /* CURSOR PONTEIRO NOS BOTÕES */
        button, .botao-saiba-mais {
            cursor: pointer;
        }

        /* --- Estilos para o Modal de Confirmação (Mantido como estava, está correto) --- */
        .modal-personalizado {
            display: none; 
            position: fixed; 
            z-index: 1000; 
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto; 
            background-color: rgba(0, 0, 0, 0.6); 
            justify-content: center; 
            align-items: center; 
        }

        .modal-conteudo {
            background-color: #fefefe; 
            margin: auto; 
            padding: 30px; 
            border-radius: 10px; 
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3); 
            width: 90%; 
            max-width: 450px; 
            text-align: center; 
            position: relative; 
            animation: fadeInScale 0.3s ease-out; 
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
            color: #9E50B1; 
            margin-bottom: 15px;
            font-size: 24px;
        }

        .modal-conteudo p {
            color: #5D4C64; 
            margin-bottom: 25px;
            line-height: 1.6;
        }

        .modal-botoes {
            display: flex;
            justify-content: center;
            gap: 15px; 
        }

        .botao-modal {
            padding: 10px 25px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none; 
            display: inline-block; 
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.2s ease;
            font-size: 15px;
        }

        .botao-modal.cancelar {
            background-color: #f0f0f0; 
            color: #5D4C64;
            border: 1px solid #ccc;
        }

        .botao-modal.cancelar:hover {
            background-color: #e0e0e0;
            transform: translateY(-1px);
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .botao-modal.confirmar {
            background-color: #dc3545; 
            color: white;
        }

        .botao-modal.confirmar:hover {
            background-color: #c82333; 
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
                padding: 10px;
                /* Removi position:relative; bottom: 100px; daqui também */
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
            
            main.conteudo-feed.detalhes-pet {
                padding: 20px; /* Ajustado padding */
            }
            .detalhes-card-pet {
                flex-direction: column; /* Empilha a imagem e os detalhes do pet */
                align-items: center; /* Centraliza verticalmente */
                text-align: center; /* Centraliza o texto */
            }
            .Imagem-pet {
                width: 100%; /* Ocupa a largura total */
                height: 250px; /* Mantém altura consistente */
                margin-bottom: 20px; /* Espaço entre imagem e texto */
            }
            .Sobre-pet {
                text-align: center;
            }
            .detalhes-acoes {
                justify-content: center; /* Centraliza os botões de ação */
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
            main.conteudo-feed.detalhes-pet {
                padding: 15px; /* Reduz ainda mais o padding */
            }
            .detalhes-card-pet {
                padding: 15px;
                gap: 15px;
            }
            .Sobre-pet h3 {
                font-size: 1.3rem;
            }
            .Sobre-pet p {
                font-size: 0.9rem;
            }
            .botao-interessado, .botao-compartilhar {
                padding: 0.5rem 0.8rem;
                font-size: 0.9rem;
                gap: 0.5rem;
            }
            .botao-voltar {
                font-size: 0.9rem;
                margin-top: 20px;
            }
        }
    </style>
</head>

<body>
    <div id="toastNotification" class="toast-notification">
        <i class="fas fa-check-circle"></i> <span id="toastMessage"></span>
    </div>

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
                                    // Certifique-se de que sua query de notificações acima (`$query_notif`)
                                    // está realmente buscando `remetente_nome`, `remetente_telefone` e `pet_nome`
                                    // Se não estiver, o link do WhatsApp não funcionará e pode gerar warnings.
                                    if (!empty($notif['remetente_telefone'])) {
                                        $telefone_limpo = preg_replace('/[^0-9]/', '', $notif['remetente_telefone']);
                                        $remetente_nome_display = htmlspecialchars($notif['remetente_nome'] ?? 'Alguém');
                                        $pet_notificado_nome_display = htmlspecialchars($notif['pet_nome'] ?? 'um pet');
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
                <a href="meus_amigos.php" class="item-navegacao"><i class="fas fa-user-friends"></i> Meus Amigos</a>
                <a href="noticias.php" class="item-navegacao"><i class="fas fa-newspaper"></i> Notícias</a>
                <?php if ($usuario_logado_tipo == 'admin'): ?>
                    <a href="criar_postagem.php" class="item-navegacao"><i class="fas fa-plus-circle"></i> Criar Postagem</a>
                    <a href="admin_postagens.php" class="item-navegacao"><i class="fas fa-cogs"></i> Gerenciar Postagens</a>
                <?php endif; ?>
                <a href="logout.php" class="item-navegacao item-sair"><i class="fas fa-sign-out-alt"></i> Sair</a>
            </nav>
        </aside>

        <main class="conteudo-feed detalhes-pet">
            <h2 class="titulo-secao">Detalhes do Pet</h2>
            <div class="detalhes-card-pet">
                <img class="Imagem-pet" src="<?php echo htmlspecialchars($pet['imagem']); ?>" alt="Imagem do pet">
                
                <div class="Sobre-pet">
                    <h3><?php echo htmlspecialchars($pet['nome']); ?> - <?php echo htmlspecialchars($pet['tipo']); ?></h3>
                    <p><strong>Raça:</strong> <?php echo htmlspecialchars($pet['raca']); ?></p>
                    <p><strong>Idade:</strong> <?php echo htmlspecialchars($pet['idade']); ?></p>
                    <p><strong>Porte:</strong> <?php echo htmlspecialchars($pet['porte']); ?></p>
                    <p><strong>Sexo:</strong> <?php echo htmlspecialchars($pet['sexo']); ?></p>
                    <p><strong>Saúde:</strong> <?php echo htmlspecialchars($pet['saude']); ?></p>
                    <p><strong>Status:</strong> <?php echo htmlspecialchars($pet['status']); ?></p>
                    <p><strong>Cidade:</strong> <?php echo htmlspecialchars($pet['cidade']); ?></p>
                    <p><strong>Descrição:</strong> <?php echo htmlspecialchars($pet['descricao']); ?></p>

                    <div class="detalhes-acoes">
                        <?php if ($pet['id_dono_pet'] != $usuario_id): // Só mostra o botão se não for o próprio dono ?>
                            <button class="botao-interessado" id="btn-interessado" data-pet-id="<?php echo $pet['id']; ?>">
                                <i class="fas fa-heart"></i> Tenho Interesse
                            </button>
                        <?php else: ?>
                            <p class="seu-pet-aviso">Este é o seu pet!</p>
                        <?php endif; ?>
                        <button class="botao-compartilhar" id="btn-compartilhar"><i class="fas fa-share-alt"></i> Compartilhar</button>
                    </div>
                </div>
            </div>
            
            <a href="painel.php" class="botao-voltar"><i class="fas fa-arrow-left"></i> Voltar para Pets para Adotar</a>
        </main>
    </div>

    <div id="confirmacaoModal" class="modal-personalizado">
        <div class="modal-conteudo">
            <span class="fechar-modal">&times;</span>
            <h2>Confirmar Exclusão</h2>
            <p>Tem certeza que deseja excluir este pet?</p>
            <div class="modal-botoes">
                <button id="cancelarExclusao" class="botao-modal cancelar">Não, Manter</button>
                <a href="#" id="confirmarExclusao" class="botao-modal confirmar">Sim, Excluir</a>
            </div>
        </div>
    </div>


    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://unpkg.com/aos@next/dist/aos.js"></script>
    <script>
        // Inicializa AOS
        AOS.init({
            duration: 800,
            easing: 'ease-in-out',
            once: true
        });

        $(document).ready(function() {
            // --- Lógica do Modal de Confirmação ---
            const modal = document.getElementById('confirmacaoModal');
            const fecharBtn = document.querySelector('.fechar-modal');
            const cancelarBtn = document.getElementById('cancelarExclusao');
            const confirmarBtn = document.getElementById('confirmarExclusao');
            // Como esta é a página de detalhes, o botão de exclusão só aparece se for o dono do pet,
            // e normalmente estaria em um link de "editar pet", não nesta página direta de "detalhes".
            // Se houver um botão de exclusão nesta página, você pode adaptar.
            // Para o contexto atual, manter a lógica do modal de exclusão é redundante se não houver um botão que o ative.
            // Mas, para não quebrar o código, mantemos a lógica, mas sem um gatilho direto aqui.

            // --- Lógica do botão "Tenho Interesse" ---
            $('#btn-interessado').on('click', function() {
                var petId = $(this).data('pet-id');
                var btn = $(this);
                var originalHtml = btn.html();
                var originalBg = btn.css('background-color');

                $.ajax({
                    url: 'processar_interesse.php', // Seu arquivo PHP que processa o interesse
                    type: 'POST',
                    data: { pet_id: petId },
                    dataType: 'json',
                    beforeSend: function() {
                        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Enviando...');
                    },
                    success: function(response) {
                        var toastNotification = $('#toastNotification');
                        var toastMessage = $('#toastMessage');
                        toastMessage.text(response.message);

                        if (response.success) {
                            btn.html('<i class="fas fa-check"></i> Enviado!').css({
                                'background-color': '#28a745', // Cor verde de sucesso
                                'pointer-events': 'none' // Impede cliques repetidos
                            });
                            toastNotification.css('background-color', '#28a745');
                            toastNotification.find('i').removeClass('fa-exclamation-triangle').addClass('fa-check-circle');
                        } else {
                            btn.prop('disabled', false).html(originalHtml).css({
                                'background-color': originalBg,
                                'pointer-events': 'auto'
                            });
                            toastNotification.css('background-color', '#E74C3C');
                            toastNotification.find('i').removeClass('fa-check-circle').addClass('fa-exclamation-triangle');
                        }

                        toastNotification.addClass('show');
                        setTimeout(function() {
                            toastNotification.removeClass('show');
                        }, 3000);
                    },
                    error: function(jqXHR, textStatus, errorThrown) {
                        var toastNotification = $('#toastNotification');
                        var toastMessage = $('#toastMessage');
                        toastMessage.text('Erro ao enviar interesse. Tente novamente!');
                        toastNotification.css('background-color', '#E74C3C');
                        toastNotification.find('i').removeClass('fa-check-circle').addClass('fa-exclamation-triangle');
                        toastNotification.addClass('show');
                        setTimeout(function() {
                            toastNotification.removeClass('show');
                            toastNotification.find('i').removeClass('fa-exclamation-triangle').addClass('fa-check-circle');
                        }, 3000);
                        console.error("Erro AJAX: " + textStatus + ' : ' + errorThrown);
                        btn.prop('disabled', false).html(originalHtml).css({
                            'background-color': originalBg,
                            'pointer-events': 'auto'
                        });
                    }
                });
            });

            // --- Lógica para o pop-up de notificações ---
            var notificacaoBell = $('#notificacao-bell');
            var notificacoesPopup = $('#notificacoes-popup');

            notificacaoBell.on('click', function(event) {
                event.stopPropagation();
                notificacoesPopup.toggleClass('show');

                if (notificacoesPopup.hasClass('show')) {
                    $.ajax({
                        url: 'marcar_notificacoes_lidas.php', // Você precisará criar este arquivo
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

            // Marcar notificação individualmente como lida ao clicar (e não no link do WhatsApp)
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

            // --- Lógica para o botão "Compartilhar" ---
            $('#btn-compartilhar').on('click', function() {
                var petNome = "<?php echo htmlspecialchars($pet['nome']); ?>";
                var petTipo = "<?php echo htmlspecialchars($pet['tipo']); ?>";
                var petRaca = "<?php echo htmlspecialchars($pet['raca']); ?>";
                var petIdade = "<?php echo htmlspecialchars($pet['idade']); ?>";
                var petCidade = "<?php echo htmlspecialchars($pet['cidade']); ?>";
                var petDescricao = "<?php echo htmlspecialchars($pet['descricao']); ?>";
                var petDonoTelefone = "<?php echo htmlspecialchars($pet['telefone_dono']); ?>";
                var petUrl = window.location.href;

                var mensagem = `🐾 Olá! Encontrei um pet incrível buscando um lar! 🐾\n\n`;
                mensagem += `Nome: ${petNome}\n`;
                mensagem += `Espécie: ${petTipo}\n`;
                mensagem += `Raça: ${petRaca}\n`;
                mensagem += `Idade: ${petIdade}\n`;
                mensagem += `Cidade: ${petCidade}\n`;
                mensagem += `Descrição: ${petDescricao}\n\n`;
                if (petDonoTelefone) {
                    mensagem += `Contato do dono: ${petDonoTelefone}\n\n`;
                }
                mensagem += `Veja mais detalhes e adote este pet: ${petUrl}`;

                var mensagemCodificada = encodeURIComponent(mensagem);

                if (navigator.share) {
                    navigator.share({
                        title: 'Pet para Adoção: ' + petNome,
                        text: mensagem,
                        url: petUrl,
                    }).then(() => console.log('Conteúdo compartilhado com sucesso!'))
                    .catch((error) => console.error('Erro ao compartilhar:', error));
                } else {
                    var whatsappUrl = `https://api.whatsapp.com/send?text=${mensagemCodificada}`;
                    window.open(whatsappUrl, '_blank');
                }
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