<?php
session_start();
include 'conexao.php'; // Inclua sua conexão com o banco de dados

// Verifica se o usuário está logado (opcional, mas recomendado)
if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

$usuario_logado_id = $_SESSION['id'];

// --- Busca os dados do usuário logado para o header (copiado do painel.php) ---
$sql_usuario_logado = "SELECT nome, tipo FROM usuarios WHERE id = ?";
$stmt_usuario_logado = $conexao->prepare($sql_usuario_logado);
if ($stmt_usuario_logado === false) {
    die('Erro na preparação da consulta de usuário: ' . $conexao->error);
}
$stmt_usuario_logado->bind_param("i", $usuario_logado_id);
$stmt_usuario_logado->execute();
$result_usuario_logado = $stmt_usuario_logado->get_result();
$usuario_logado_info = $result_usuario_logado->fetch_assoc();
$nome_usuario_logado = $usuario_logado_info['nome'] ?? 'Usuário';
$usuario_logado_tipo = $usuario_logado_info['tipo'] ?? 'padrao';
$stmt_usuario_logado->close();

// ----------------------------------------------------
// Lógica para Contar e Buscar Notificações (copiado do painel.php)
// ----------------------------------------------------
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
    die('Erro na preparação da consulta de notificações: ' . $conexao->error);
}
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

// ----------------------------------------------------
// Marca notificações como lidas (copiado do painel.php)
// ----------------------------------------------------
if (!empty($notificacoes_recentes)) {
    $ids_para_marcar = [];
    foreach ($notificacoes_recentes as $notif) {
        if (!$notif['lida']) {
            $ids_para_marcar[] = $notif['id'];
        }
    }

    if (!empty($ids_para_marcar)) {
        $placeholders = implode(',', array_fill(0, count($ids_para_marcar), '?'));
        $stmt_marcar_lida = $conexao->prepare("UPDATE notificacoes SET lida = 1 WHERE id IN ($placeholders)");
        if ($stmt_marcar_lida === false) {
            error_log("Erro na preparação da consulta de marcar como lida: " . $conexao->error);
        } else {
            $types = str_repeat('i', count($ids_para_marcar));
            $stmt_marcar_lida->bind_param($types, ...$ids_para_marcar);
            $stmt_marcar_lida->execute();
            $stmt_marcar_lida->close();
            $num_notificacoes_nao_lidas = 0;
        }
    }
}

// ----------------------------------------------------
// LÓGICA PARA BUSCAR TODAS AS NOTÍCIAS (com filtro de busca)
// ----------------------------------------------------
$busca_noticia = $_GET['busca_noticia'] ?? '';
$sql_noticias = "SELECT id, titulo, imagem, SUBSTRING(conteudo, 1, 300) AS resumo, data_publicacao FROM noticias";

if (!empty($busca_noticia)) {
    $sql_noticias .= " WHERE titulo LIKE ? OR conteudo LIKE ?";
}

$sql_noticias .= " ORDER BY data_publicacao DESC";

$stmt_noticias = $conexao->prepare($sql_noticias);

if ($stmt_noticias === false) {
    error_log("Erro ao preparar a consulta de notícias: " . $conexao->error);
    $noticias_encontradas = false;
} else {
    if (!empty($busca_noticia)) {
        $termo_busca_param = "%" . $busca_noticia . "%";
        $stmt_noticias->bind_param("ss", $termo_busca_param, $termo_busca_param);
    }
    $stmt_noticias->execute();
    $result_noticias = $stmt_noticias->get_result();
    $noticias_encontradas = ($result_noticias->num_rows > 0);
    $stmt_noticias->close();
}

$conexao->close(); // Fecha a conexão após todas as consultas

// Função auxiliar para referências para bind_param (copiado do painel.php, caso precise)
function refValues($arr){
    if (strnatcmp(phpversion(),'5.3') >= 0) // PHP 5.3+
    {
        $refs = array();
        foreach($arr as $key => $value)
            $refs[$key] = &$arr[$key];
        return $refs;
    }
    return $arr;
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notícias - PetConnect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/aos@next/dist/aos.css" />
    <style>
        /* RESET BÁSICO */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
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

        /* Barra de pesquisa no Header - visível apenas em desktop */
        .barra-pesquisa {
            display: none;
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
            gap: 15px; /* Espaçamento entre os ícones e o nome */
            margin-left: auto; /* Empurra para a direita */
        }

        .barra-superior-direita i {
            font-size: 1.2rem;
            cursor: pointer;
            color: white;
        }

        .barra-superior-direita span {
            font-weight: 600;
            color: white;
            white-space: nowrap; /* Evita que o nome quebre a linha */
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

        /* Conteúdo principal (onde as notícias serão exibidas) */
        main.conteudo-feed {
            flex: 1;
            background-color: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 15px #C9A6D5;
            min-height: calc(100vh - 100px);
            display: flex;
            flex-direction: column;
        }

        .titulo-secao {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 20px;
            color: #6F3880;
        }

        /* Estilos para a lista de notícias */
        .lista-noticias {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .card-noticia {
            background-color: #F4F0F8;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            display: flex;
            flex-direction: row; /* Layout horizontal para imagem e texto */
            gap: 15px;
            align-items: flex-start;
        }

        .card-noticia img {
            width: 150px; /* Largura fixa da imagem */
            height: 100px; /* Altura fixa da imagem */
            object-fit: cover;
            border-radius: 5px;
            flex-shrink: 0; /* Impede a imagem de encolher */
        }

        .card-noticia .conteudo-noticia {
            flex-grow: 1; /* Permite que o conteúdo da notícia preencha o espaço restante */
        }

        .card-noticia:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .card-noticia h3 {
            font-size: 1.2rem;
            color: #6F3880;
            margin-bottom: 5px;
        }

        .card-noticia p {
            font-size: 0.95rem;
            color: #5D4C64;
            margin-bottom: 8px;
        }

        .card-noticia small {
            font-size: 0.8rem;
            color: #888;
            display: block;
            margin-top: auto; /* Empurra a data para o final */
        }

        .card-noticia a {
            color: #9E50B1;
            text-decoration: none;
            font-weight: 600;
        }

        .card-noticia a:hover {
            text-decoration: underline;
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
                order: 3; /* Move a barra de pesquisa para baixo */
                flex-basis: 100%; /* Ocupa a largura total */
                margin: 10px 0; /* Centraliza verticalmente */
            }
           .barra-superior-direita {
                order: 3; /* Move os ícones de notificação/perfil para a direita */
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
                top: 140px; /* Altura do header com barra de pesquisa (ajuste se seu header mudar de altura) */
                left: 0;
                padding: 0; 
                min-height: calc(100vh - 140px); /* Ocupa o restante da tela */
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
            
            main.conteudo-feed {
                padding: 20px; /* Ajustado padding */
                min-height: auto; /* Permite que o height se ajuste */
            }
            .lista-noticias {
                gap: 10px;
            }
            .card-noticia {
                flex-direction: column; /* Empilha imagem e conteúdo */
                align-items: center;
                text-align: center;
            }
            .card-noticia img {
                width: 100%; /* Imagem ocupa a largura total */
                height: 180px; /* Aumenta a altura para melhor visualização */
                margin-bottom: 10px;
            }
        }

        @media (max-width: 600px) {
            .barra-superior {
                padding: 10px;
            }
            .logo {
                max-width: 120px; /* Reduz ainda mais o logo */
            }
            .barra-pesquisa input[type="text"] {
                font-size: 12px;
            }
            .barra-pesquisa button {
                font-size: 12px;
                padding: 8px 10px;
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
            main.conteudo-feed {
                padding: 15px; /* Reduz ainda mais o padding */
            }
            .card-noticia {
                padding: 10px;
                gap: 10px;
            }
            .card-noticia img {
                height: 150px; /* Ajuste para mobile */
            }
            .card-noticia h3 {
                font-size: 1rem;
            }
            .card-noticia p {
                font-size: 0.85rem;
            }
            .card-noticia small {
                font-size: 0.75rem;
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
        
        <form class="barra-pesquisa" method="GET" action="noticias.php">
            <input type="text" name="busca_noticia" placeholder="Pesquisar notícias..." value="<?php echo htmlspecialchars($busca_noticia); ?>">
            <button type="submit"><i class="fas fa-search"></i></button>
        </form>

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
                <a href="noticias.php" class="item-navegacao active"><i class="fas fa-newspaper"></i> Notícias</a>
                <?php if ($usuario_logado_tipo == 'admin'): ?>
                    <a href="criar_postagem.php" class="item-navegacao"><i class="fas fa-plus-circle"></i> Criar Notícia</a>
                    <a href="admin_postagens.php" class="item-navegacao"><i class="fas fa-cogs"></i> Gerenciar Notícias</a>
                <?php endif; ?>
                <a href="logout.php" class="item-navegacao item-sair"><i class="fas fa-sign-out-alt"></i> Sair</a>
            </nav>
        </aside>

        <main class="conteudo-feed">
            <h2 class="titulo-secao">Todas as Notícias</h2>
            <div class="lista-noticias">
                <?php if ($noticias_encontradas): ?>
                    <?php while ($noticia = $result_noticias->fetch_assoc()): /* Usar fetch_assoc() com prepared statements */ ?>
                        <div class="card-noticia" data-aos="fade-up">
                            <img src="<?php echo htmlspecialchars($noticia['imagem']); ?>" alt="Imagem da Notícia">
                            <div class="conteudo-noticia">
                                <h3><a href="ver_noticia.php?id=<?php echo htmlspecialchars($noticia['id']); ?>"><?php echo htmlspecialchars($noticia['titulo']); ?></a></h3>
                                <p><?php echo htmlspecialchars($noticia['resumo']); ?>...</p>
                                <small>Publicado em: <?php echo date('d/m/Y H:i', strtotime($noticia['data_publicacao'])); ?></small>
                                <a href="ver_noticia.php?id=<?php echo htmlspecialchars($noticia['id']); ?>">Leia mais</a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="text-align: center; color: #888; padding: 20px;">Nenhuma notícia encontrada no momento.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://unpkg.com/aos@next/dist/aos.js"></script>
    <script>
        AOS.init({
            duration: 800,
            easing: 'ease-in-out',
            once: true
        });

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
        });
    </script>
</body>
</html>