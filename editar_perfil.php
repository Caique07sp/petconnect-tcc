<?php
session_start();
include("conexao.php"); // Certifique-se de que este arquivo define a variável $conexao

// Verifica se o usuário está logado
if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

$usuario_id = $_SESSION['id'];

// --- INICIALIZAÇÃO DA VARIÁVEL CORRIGIDA ---
$nome_usuario_logado = 'Usuário'; // Inicializa com um valor padrão para evitar Undefined variable
// --- FIM DA INICIALIZAÇÃO ---

// 1. ATUALIZAÇÃO AQUI: Adicione 'telefone' e 'tipo' à sua consulta SELECT
// **CORREÇÃO IMPORTANTE**: Use prepared statements para todas as consultas mysqli_query diretamente.
$stmt_consulta_usuario = $conexao->prepare("SELECT nome, email, cidade, foto, descricao, telefone, tipo FROM usuarios WHERE id = ?");
if ($stmt_consulta_usuario === false) {
    die('Erro na preparação da consulta de usuário: ' . $conexao->error);
}
$stmt_consulta_usuario->bind_param("i", $usuario_id);
$stmt_consulta_usuario->execute();
$resultado_usuario = $stmt_consulta_usuario->get_result();
$usuario = $resultado_usuario->fetch_assoc();
$stmt_consulta_usuario->close();

// Se os dados não forem encontrados (erro inesperado), redireciona
if (!$usuario) {
    header("Location: perfil.php");
    exit();
}

// Pega mensagens de sucesso ou erro da sessão, se existirem (vindas de 'atualizar_perfil.php')
$erro = '';
$sucesso = '';

if (isset($_SESSION['erro'])) {
    $erro = $_SESSION['erro'];
    unset($_SESSION['erro']); // Limpa a mensagem após exibir
}
if (isset($_SESSION['sucesso'])) {
    $sucesso = $_SESSION['sucesso'];
    unset($_SESSION['sucesso']); // Limpa a mensagem após exibir
}

// Define o caminho padrão para a foto se não houver uma no banco
$caminho_foto_perfil = !empty($usuario['foto']) ? htmlspecialchars($usuario['foto']) : 'https://via.placeholder.com/120/8E44AD/FFFFFF?text=Avatar';

// O nome do usuário logado e o tipo já estão disponíveis em $usuario
$nome_usuario_logado = $usuario['nome'] ?? 'Usuário'; 
$usuario_logado_tipo = $usuario['tipo'] ?? 'padrao';

// Lógica de Notificações para o Header (Copied from previous files for consistency)
$num_notificacoes_nao_lidas = 0;
$notificacoes_recentes = [];

$query_notif = "
    SELECT
        n.id,
        n.mensagem,
        n.lida,
        DATE_FORMAT(n.data_criacao, '%d/%m/%Y %H:%i') as data_formatada,
        u.nome as remetente_nome,
        u.telefone as remetente_telefone,
        p.nome as pet_nome
    FROM
        notificacoes n
    LEFT JOIN usuarios u ON n.id_remetente = u.id
    LEFT JOIN pets p ON n.id_pet = p.id
    WHERE
        n.id_receptor = ?
    ORDER BY
        n.data_criacao DESC
    LIMIT 5
";

$stmt_notif = $conexao->prepare($query_notif);
if ($stmt_notif === false) {
    error_log("Erro na preparação da consulta de notificações: " . $conexao->error);
} else {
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
}

// Fecha a conexão no final do arquivo, se não for mais usá-la.
$conexao->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Perfil - PetConecta</title>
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

        body {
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

        /* Página de edição de perfil */
        .conteudo-feed.editar-perfil {
            flex: 1;
            background-color: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 15px #C9A6D5;
            display: flex;
            flex-direction: column;
            gap: 30px;
            min-height: 80vh;
        }

        .titulo-secao {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 0; /* Removido margin-bottom para controlar com gap do flex */
            color: #6F3880;
        }

        .formulario-editar-perfil {
            display: flex;
            flex-direction: column;
            gap: 20px; /* Ajustado gap para mais coesão */
        }

        .campo-avatar-edicao {
            display: flex;
            align-items: center;
            gap: 20px;
            padding-bottom: 20px; /* Adicionado padding para separar da seção de campos */
            border-bottom: 1px solid #eee; /* Linha divisória */
        }

        .campo-avatar-edicao img {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #9E50B1;
        }

        .botao-upload-avatar {
            background-color: #9E50B1;
            color: white;
            padding: 10px 18px;
            border-radius: 20px;
            font-weight: 600;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            display: inline-flex; /* Para alinhar o texto e o ícone se adicionado */
            align-items: center;
            justify-content: center;
            gap: 8px; /* Espaçamento se houver ícone */
            transition: background-color 0.3s ease;
        }

        .botao-upload-avatar:hover {
            background-color: #B469C6;
        }

        .botao-upload-avatar input[type="file"] {
            position: absolute;
            opacity: 0;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }

        .campos-edicao {
            display: flex;
            flex-direction: column;
            gap: 15px; /* Espaçamento entre os campos */
        }
        .campos-edicao .campo {
            display: flex;
            flex-direction: column;
        }

        .campos-edicao .campo label {
            font-weight: 600;
            margin-bottom: 8px;
            color: #5D4C64;
        }

        .campos-edicao .campo input,
        .campos-edicao .campo textarea {
            padding: 10px 14px;
            border-radius: 8px;
            border: 1px solid #C9A6D5;
            font-size: 15px;
            outline: none;
            background-color: #F4F0F8;
            transition: border-color 0.3s ease;
        }

        .campos-edicao .campo input:focus,
        .campos-edicao .campo textarea:focus {
            border-color: #9E50B1;
        }

        .campos-edicao .campo textarea {
            resize: vertical;
        }

        .acoes-formulario-editar {
            display: flex;
            gap: 15px;
            margin-top: 20px;
            justify-content: flex-start; /* Alinha à esquerda */
            flex-wrap: wrap; /* Permite quebrar linha em mobile */
        }

        .botao-salvar {
            background-color: #9E50B1;
            color: white;
            padding: 10px 20px;
            font-weight: 600;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .botao-salvar:hover {
            background-color: #B469C6;
        }

        .botao-cancelar {
            background-color: transparent;
            border: 2px solid #9E50B1;
            color: #9E50B1;
            padding: 10px 20px;
            font-weight: 600;
            border-radius: 20px;
            text-decoration: none;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        .botao-cancelar:hover {
            background-color: #9E50B1;
            color: white;
        }
        .msg-erro, .msg-sucesso {
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 5px;
            text-align: center;
            font-weight: 600;
            opacity: 0; /* Escondido por padrão */
            transition: opacity 0.5s ease-in-out;
            position: fixed; /* Fixo na tela */
            top: 10px; /* No topo */
            left: 50%;
            transform: translateX(-50%);
            z-index: 1001; /* Acima de tudo */
            min-width: 280px;
        }
        .msg-erro.show, .msg-sucesso.show {
            opacity: 1; /* Mostra a mensagem */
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
            
            .conteudo-feed.editar-perfil {
                padding: 20px; /* Ajustado padding */
                min-height: auto; /* Permite que o height se ajuste */
            }
            .campo-avatar-edicao {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }
            .campo-avatar-edicao img {
                margin-bottom: 0; /* Removido margin-bottom extra */
            }
            .acoes-formulario-editar {
                justify-content: center; /* Centraliza os botões */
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
            .conteudo-feed.editar-perfil {
                padding: 15px; /* Reduz ainda mais o padding */
            }
            .campos-edicao .campo label {
                font-size: 0.9rem;
            }
            .campos-edicao .campo input,
            .campos-edicao .campo textarea {
                font-size: 0.9rem;
                padding: 8px 10px;
            }
            .botao-salvar, .botao-cancelar {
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
                <a href="perfil.php" class="item-navegacao active"><i class="fas fa-user"></i> Meu perfil</a>
                <a href="encontrar_amigos.php" class="item-navegacao"><i class="fas fa-users"></i> Encontrar Amigos</a>
                <a href="pedidos_amizade.php" class="item-navegacao"><i class="fas fa-handshake"></i> Pedidos de Amizade</a>
                <a href="meus_amigos.php" class="item-navegacao"><i class="fas fa-user-friends"></i> Meus Amigos</a>
                <a href="noticias.php" class="item-navegacao"><i class="fas fa-newspaper"></i> Notícias</a>
                <?php if ($usuario_logado_tipo == 'admin'): ?>
                    <a href="criar_postagem.php" class="item-navegacao"><i class="fas fa-plus-circle"></i> Criar Notícia</a>
                    <a href="admin_postagens.php" class="item-navegacao"><i class="fas fa-cogs"></i> Gerenciar Notícias</a>
                <?php endif; ?>
                <a href="logout.php" class="item-navegacao item-sair"><i class="fas fa-sign-out-alt"></i> Sair</a>
            </nav>
        </aside>

        <main class="conteudo-feed editar-perfil">
            <h2 class="titulo-secao">Editar Perfil</h2>

            <?php if (!empty($erro)): ?>
                <div class="msg-erro show"><?php echo $erro; ?></div>
            <?php endif; ?>

            <?php if (!empty($sucesso)): ?>
                <div class="msg-sucesso show"><?php echo $sucesso; ?></div>
            <?php endif; ?>

            <form action="atualizar_perfil.php" method="POST" class="formulario-editar-perfil" enctype="multipart/form-data">
                <div class="campo-avatar-edicao">
                    <img src="<?php echo $caminho_foto_perfil; ?>" alt="Avatar atual" />
                    <label class="botao-upload-avatar">
                        <i class="fas fa-camera"></i> Trocar Avatar
                        <input type="file" name="avatar" accept="image/*" />
                    </label>
                </div>

                <div class="campos-edicao">
                    <div class="campo">
                        <label for="nome">Nome</label>
                        <input type="text" id="nome" name="nome" value="<?php echo htmlspecialchars($usuario['nome']); ?>" required />
                    </div>

                    <div class="campo">
                        <label for="email">E-mail</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($usuario['email']); ?>" required />
                    </div>

                    <div class="campo">
                        <label for="telefone">Telefone</label>
                        <input type="text" id="telefone" name="telefone" 
                               value="<?php echo htmlspecialchars($usuario['telefone'] ?? ''); ?>" 
                               placeholder="(XX) XXXXX-XXXX" />
                    </div>

                    <div class="campo">
                        <label for="cidade">Cidade</label>
                        <input type="text" id="cidade" name="cidade" value="<?php echo htmlspecialchars($usuario['cidade']); ?>" required />
                    </div>

                    <div class="campo">
                        <label for="descricao">Sobre mim:</label>
                        <textarea id="descricao" name="descricao" rows="4"><?php echo htmlspecialchars($usuario['descricao']); ?></textarea>
                    </div>

                    <div class="campo">
                        <label for="senha">Nova Senha</label>
                        <input
                            type="password"
                            id="senha"
                            name="senha"
                            placeholder="Deixe em branco para manter a senha atual"
                        />
                    </div>

                    <div class="acoes-formulario-editar">
                        <button type="submit" class="botao-salvar">Salvar Alterações</button>
                        <a href="perfil.php" class="botao-cancelar">Cancelar</a>
                    </div>
                </div>
            </form>
        </main>
    </div>

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script>
        // Não é necessário AOS.init aqui, pois não há elementos com data-aos
        // AOS.init({ duration: 800, easing: 'ease-in-out', once: true });

        $(document).ready(function() {
            // --- Lógica das Notificações ---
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
                        console.error("Erro ao marcar notificação individual como lida: " + textStatus + ' : ' + errorThrown);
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
            var toastMessageContainer = $('.msg-erro.show, .msg-sucesso.show'); // Seleciona se já estiver com 'show'
            if (toastMessageContainer.length > 0) {
                setTimeout(function() {
                    toastMessageContainer.removeClass('show');
                }, 4000); // Esconde a mensagem após 4 segundos
            }
        });
    </script>
</body>
</html>