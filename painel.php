<?php
session_start();
include 'conexao.php'; // Inclua sua conexão com o banco de dados

// Verifica se o usuário está logado
if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

$usuario_logado_id = $_SESSION['id'];

// --- Busca os dados do usuário logado para o header ---
$sql_usuario_logado = "SELECT nome, tipo FROM usuarios WHERE id = ?"; // Adicionado 'tipo' para o menu de admin
$stmt_usuario_logado = $conexao->prepare($sql_usuario_logado);
if ($stmt_usuario_logado === false) {
    die('Erro na preparação da consulta de usuário: ' . $conexao->error);
}
$stmt_usuario_logado->bind_param("i", $usuario_logado_id);
$stmt_usuario_logado->execute();
$result_usuario_logado = $stmt_usuario_logado->get_result();
$usuario_logado_info = $result_usuario_logado->fetch_assoc();
$nome_usuario_logado = $usuario_logado_info['nome'] ?? 'Usuário';
$usuario_logado_tipo = $usuario_logado_info['tipo'] ?? 'padrao'; // Assume 'padrao' se não houver tipo
$stmt_usuario_logado->close();

// ----------------------------------------------------
// Lógica para Contar e Buscar Notificações
// ----------------------------------------------------
$num_notificacoes_nao_lidas = 0;
$notificacoes_recentes = [];

// ATENÇÃO: Confirme se os nomes das colunas na sua tabela 'notificacoes' são EXATOS.
// Se eles forem diferentes de 'nome_interessado', 'telefone_interessado', 'nome_pet_notificado',
// você DEVE ajustá-los aqui nesta query e no HTML/PHP que exibe as notificações.
// No seu arquivo painel.php, procure por $query_notif
$query_notif = "
    SELECT
        n.id,
        n.mensagem,
        n.lida,
        DATE_FORMAT(n.data_criacao, '%d/%m/%Y %H:%i') as data_formatada,
        u.nome as nome_interessado,       -- Alias para o nome do remetente
        u.telefone as telefone_interessado,   -- Alias para o telefone do remetente
        p.nome as nome_pet_notificado     -- Alias para o nome do pet
    FROM
        notificacoes n
    LEFT JOIN usuarios u ON n.id_remetente = u.id -- Conecta com usuários para pegar nome e telefone do remetente (interessado)
    LEFT JOIN pets p ON n.id_pet = p.id           -- Conecta com pets para pegar o nome do pet notificado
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
        $num_notificacoes_nao_lidas++; // <<--- AQUI O CONTADOR É INCREMENTADO
    }
}
$stmt_notif->close();

// --- DEBUG: Adicione este bloco para verificar a contagem de notificações não lidas ---
// echo "";
// --- FIM DEBUG ---

// ----------------------------------------------------
// Marca notificações como lidas (se o usuário abriu o painel e as viu)
// Isso é opcional, mas é bom para manter o controle de "lido/não lido"
// ----------------------------------------------------
// REMOVIDO: A lógica para marcar todas as notificações recentes como lidas logo ao carregar a página.
// Isso pode estar causando o contador a sumir antes mesmo de ser exibido.
// A marcação como lida agora será feita apenas via AJAX quando o sino for clicado.

// ----------------------------------------------------
// Lógica de Filtros e Busca de Pets (EXISTENTE)
// ----------------------------------------------------
$cidade = isset($_GET['cidade']) ? $conexao->real_escape_string($_GET['cidade']) : "";
$tipo = isset($_GET['tipo']) ? $conexao->real_escape_string($_GET['tipo']) : "";
$raca = isset($_GET['raca']) ? $conexao->real_escape_string($_GET['raca']) : "";

$condicoes = [];
$tipos_parametros = '';
$valores_parametros = [];

// Adiciona filtro por cidade (do campo de pesquisa principal)
if ($cidade !== "") {
    $condicoes[] = "pets.cidade LIKE ?";
    $tipos_parametros .= 's';
    $valores_parametros[] = '%' . $cidade . '%';
}
// Adiciona filtro por raça (do campo de filtro específico)
if ($raca !== "") {
    $condicoes[] = "pets.raca LIKE ?";
    $tipos_parametros .= 's';
    $valores_parametros[] = '%' . $raca . '%';
}
// Adiciona filtro por tipo (do select de filtro)
if ($tipo !== "") {
    $condicoes[] = "pets.tipo = ?";
    $tipos_parametros .= 's';
    $valores_parametros[] = $tipo;
}

$where = count($condicoes) ? "WHERE " . implode(" AND ", $condicoes) : "";

$query_pets = "SELECT pets.*, usuarios.telefone FROM pets
                JOIN usuarios ON pets.usuario_id = usuarios.id
                $where ORDER BY pets.id DESC";

$stmt_pets = $conexao->prepare($query_pets);
if ($stmt_pets === false) {
    die('Erro na preparação da consulta de pets: ' . $conexao->error);
}

if (!empty($valores_parametros)) {
    // Usamos call_user_func_array para bind_param quando há um número variável de parâmetros
    $parametros_para_bind = array_merge([$tipos_parametros], $valores_parametros);
    call_user_func_array([$stmt_pets, 'bind_param'], refValues($parametros_para_bind));
}

$stmt_pets->execute();
$resultado_pets = $stmt_pets->get_result();
$total_pets = $resultado_pets->num_rows;

$conexao->close(); // Fecha a conexão após todas as consultas

// Função auxiliar para referências para bind_param (necessário para call_user_func_array)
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
    <title>Painel - PetConnect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/aos@next/dist/aos.css" />
    <style>
        /* Reset e base */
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

        /* --- Estilos do Header e Menu Hambúrguer --- */
        .barra-superior {
            top: 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 20px;
            color: white;
            font-weight: 600;
            flex-wrap: wrap;
            gap: 10px;
        }

        .logo {
            max-width: 200px;
            height: auto;
            margin-right: 20px;
        }

        .barra-pesquisa {
            display: flex;
            align-items: center; /* Corrigido para alinhar no centro */
            flex-grow: 1;
            margin-right: 0px;
            max-width: 1000px;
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
            background-color: #9E50B1;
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
            gap: 15px;
            margin-left: auto;
        }

        .barra-superior-direita i {
            font-size: 1.2rem;
            cursor: pointer;
            color: white;
        }

        .barra-superior-direita span {
            font-weight: 600;
            color: white;
            white-space: nowrap;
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
            background-color: #E74C3C; /* Cor vermelha para o contador */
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
            z-index: 1001; /* Garante que fique acima dos outros elementos do header */
        }

        .notificacoes-popup {
            display: none;
            position: absolute;
            top: 40px;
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
            transition: background-color 0.2s ease;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .notificacoes-lista li:last-child {
            border-bottom: none;
        }

        .notificacoes-lista li:hover {
            background-color: #f5f5f5;
        }

        .notificacoes-lista li.nao-lida {
            background-color: #E1CFE9;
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

        /* Novo estilo para o link do WhatsApp na notificação */
        .notificacao-whatsapp-link {
            display: inline-flex;
            align-items: center;
            background-color: #25D366;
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
            background-color: #1DA851;
        }

        /* --- Hamburger Menu Styles --- */
        .hamburger-menu {
            display: none;
            cursor: pointer;
            padding: 5px;
            z-index: 1002;
            margin-left: 15px;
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

        /* --- Navegação Principal (Menu Lateral) --- */
        .barra-lateral-esquerda {
            width: 220px;
            background-color: #E1CFE9;
            border-radius: 10px;
            padding: 20px 0;
            height: fit-content;
            min-height: calc(100vh - 140px);
            position: sticky;
            top: 20px;
            align-self: flex-start;
            margin: 0;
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
        
        /* Remove o estilo inline do item-sair no PHP, e lida com isso aqui */
        .menu-navegacao .item-sair {
            margin-top: auto;
            color: #8B0000;
        }

        .menu-navegacao .item-sair:hover {
            background-color: #9E50B1;
            color: white;
        }

        /* Layout principal do Conteúdo */
        .conteudo-layout-principal {
            display: flex;
            gap: 20px;
            padding: 20px;
            flex: 1;
            margin-top: -50px;
        }

        .conteudo-feed.pets-para-adotar {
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

        /* Filtros e botão cadastrar */
        .busca {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .busca input, .busca select {
            padding: 8px 12px;
            border: 1px solid #C9A6D5;
            border-radius: 8px;
            font-size: 16px;
            flex: 1;
            min-width: 150px;
            outline: none;
        }

        .busca button, .btn-limpar {
            background-color: #9E50B1;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            font-weight: 600;
            transition: background-color 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            justify-content: center;
        }

        .busca button:hover, .btn-limpar:hover, .botao-cadastrar-pet:hover {
            background-color: #B469C6;
        }

        .botao-cadastrar-pet {
            background-color: #9E50B1;
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 20px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: background-color 0.3s ease;
            justify-content: center;
        }

        .contador {
            margin: 20px 0px;
            color: #5D4C64;
            font-weight: 500;
        }

        /* Lista de pets */
        .lista-pets {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 20px;
        }

        /* Card do pet */
        .card-pet {
            background-color: #F4F0F8;
            border-radius: 12px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding-bottom: 20px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .card-pet:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0,0,0,0.15);
        }

        .card-pet img {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-bottom: 3px solid #9E50B1;
        }

        .card-pet h3 {
            margin: 10px 0 6px 0;
            color: #6F3880;
            font-weight: 700;
            font-size: 18px;
            text-align: center;
        }

        .card-pet p {
            font-size: 14px;
            color: #5D4C64;
            margin: 2px 0;
            text-align: center;
        }

        .botao-detalhes {
            margin-top: 12px;
            background-color: #9E50B1;
            color: white;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            transition: background-color 0.3s ease;
        }

        .botao-detalhes:hover {
            background-color: #B469C6;
        }

        /* --- Media Queries Responsivas (Ajustadas para o Menu Hambúrguer) --- */
        @media (max-width: 1024px) {
            .barra-superior {
                flex-direction: row;
                flex-wrap: wrap;
                justify-content: space-between;
                padding: 10px 15px;
            }
            .logo {
                margin-right: 10px;
                max-width: 120px;
            }
            .barra-pesquisa {
                flex-basis: 100%;
                order: 3;
                margin: 10px 0;
            }
            .barra-superior-direita {
                order: 2;
                margin-left: 0;
                gap: 10px;
            }
            .hamburger-menu {
                display: block;
                order: 1;
                margin-left: 0;
            }
            .barra-superior .logo {
                order: 2;
                margin-right: auto;
            }

            .conteudo-layout-principal {
                flex-direction: column;
                margin-top: -20px;
                padding: 10px;
            }
            .barra-lateral-esquerda {
                display: none;
                width: 100%;
                height: auto;
                position: static;
                padding: 0;
                margin-bottom: 0;
                min-height: auto;
                border-radius: 0;
            }
            .menu-navegacao {
                flex-direction: column;
                gap: 0;
                background-color: #E1CFE9;
                padding: 10px 0;
                box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            }
            .menu-navegacao .item-navegacao {
                padding: 15px 20px;
                border-left: none;
                border-bottom: 1px solid rgba(0,0,0,0.1);
            }
            .menu-navegacao .item-navegacao:last-child {
                border-bottom: none;
            }
            .menu-navegacao .item-navegacao:hover,
            .menu-navegacao .item-navegacao.ativo {
                background-color: #9E50B1;
                color: white;
                border-left: none;
                border-bottom: 1px solid #B469C6;
            }
            .menu-navegacao .item-sair {
                margin-top: 10px;
                width: 100%;
                justify-content: center;
                text-align: center;
            }
            /* Classe para exibir o menu lateral quando o hambúrguer é clicado */
            .barra-lateral-esquerda.active {
                display: flex;
                position: absolute;
                top: 70px;
                left: 0;
                width: 100%;
                min-height: calc(100vh - 70px);
                z-index: 90;
                flex-direction: column;
            }

            .conteudo-feed.pets-para-adotar {
                min-height: auto;
                padding: 15px;
            }
            .busca {
                flex-direction: column;
                align-items: stretch;
            }
            .busca input, .busca select, .busca button, .btn-limpar, .botao-cadastrar-pet {
                width: 100%;
                min-width: unset;
            }
        }

        @media (max-width: 480px) {
            .barra-superior {
                padding: 10px;
            }
            .lista-pets {
                grid-template-columns: 1fr;
            }
            .barra-pesquisa input[type="text"] {
                font-size: 12px;
            }
            .barra-pesquisa button {
                font-size: 12px;
                padding: 8px 10px;
            }
            .barra-superior-direita span {
                font-size: 0.9rem;
            }
            .barra-superior-direita i {
                font-size: 1rem;
            }
            .menu-navegacao .item-navegacao {
                font-size: 0.9rem;
                padding: 10px 15px;
            }
        }
    </style>
</head>
<body>
<?php
// No topo do painel.php
if (isset($_GET['sucesso_delete']) && $_GET['sucesso_delete'] == 1) {
    echo '<p style="color: green; font-weight: bold; text-align: center;">Pet deletado com sucesso!</p>';
}
if (isset($_GET['erro']) && $_GET['erro'] == 'id_pet_invalido') {
    echo '<p style="color: red; font-weight: bold; text-align: center;">Erro: ID do pet inválido ou não fornecido.</p>';
}
// Adicione outras mensagens de erro do script deletar_pet.php conforme necessário
?>
    <header class="barra-superior">
        <div class="hamburger-menu" id="hamburger-icon">
            <div class="bar"></div>
            <div class="bar"></div>
            <div class="bar"></div>
        </div>

        <img class="logo" src="img/PetConnect.png" alt="Logo PetConnect">
        
        <form class="barra-pesquisa" method="GET" action="painel.php">
            <input type="text" name="cidade" placeholder="Pesquisar cidade..." value="<?php echo htmlspecialchars($cidade); ?>">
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
                                    // --- O BLOCO ABAIXO É O QUE PRECISA ESTAR AQUI ---
                                    if (!empty($notif['telefone_interessado'])) {
                                        // Limpa o número de telefone para o formato do WhatsApp (somente dígitos)
                                        $telefone_limpo = preg_replace('/[^0-9]/', '', $notif['telefone_interessado']);
                                        
                                        // Garante que nome_interessado e nome_pet_notificado existam e sejam seguros
                                        $nome_interessado_display = htmlspecialchars($notif['nome_interessado'] ?? 'Interessado(a)');
                                        $nome_pet_display = htmlspecialchars($notif['nome_pet_notificado'] ?? 'Seu Pet');

                                        // Mensagem pré-preenchida para o WhatsApp
                                        $mensagem_whatsapp = urlencode("Olá, {$nome_interessado_display}! Vi seu interesse no meu pet {$nome_pet_display}. Podemos conversar sobre ele?");
                                        $link_whatsapp = "https://wa.me/55" . $telefone_limpo . "?text=" . $mensagem_whatsapp;
                                        ?>
                                        <a href="<?php echo $link_whatsapp; ?>" target="_blank" class="notificacao-whatsapp-link">
                                            <i class="fab fa-whatsapp"></i> Contatar <?php echo $nome_interessado_display; ?>
                                        </a>
                                        <?php
                                    }
                                    // --- FIM DO BLOCO ---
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
                <a href="painel.php" class="item-navegacao ativo"><i class="fas fa-paw"></i> Pets Adotar</a>
                <a href="perfil.php" class="item-navegacao"><i class="fas fa-user"></i> Meu perfil</a>
                <a href="encontrar_amigos.php" class="item-navegacao"><i class="fas fa-users"></i> Encontrar Amigos</a>
                <a href="pedidos_amizade.php" class="item-navegacao"><i class="fas fa-handshake"></i> Pedidos de Amizade</a>
                <a href="meus_amigos.php" class="item-navegacao"><i class="fas fa-user-friends"></i> Meus Amigos</a>
                <a href="noticias.php" class="item-navegacao"><i class="fas fa-newspaper"></i> Notícias</a>
                <?php if ($usuario_logado_tipo == 'admin'): ?>
                    <a href="criar_postagem.php" class="item-navegacao"><i class="fas fa-plus-circle"></i> Criar Postagem</a>
                    <a href="admin_postagens.php" class="item-navegacao"><i class="fas fa-newspaper"></i> Gerenciar Postagens</a>
                <?php endif; ?>
                <a href="logout.php" class="item-navegacao item-sair"><i class="fas fa-sign-out-alt"></i> Sair</a>
            </nav>
        </aside>

        <main class="conteudo-feed pets-para-adotar">
            <h2 class="titulo-secao">Pets para Adoção</h2>

            <form class="busca" method="GET" action="painel.php">
                <input type="text" name="raca" placeholder="Filtrar por raça..." value="<?php echo htmlspecialchars($raca); ?>">
                <select name="tipo">
                    <option value="">Todos os tipos</option>
                    <option value="Cachorro" <?php if ($tipo == "Cachorro") echo "selected"; ?>>Cachorro</option>
                    <option value="Gato" <?php if ($tipo == "Gato") echo "selected"; ?>>Gato</option>
                    <option value="Passaro" <?php if ($tipo == "Passaro") echo "selected"; ?>>Pássaro</option>
                    <option value="Outro" <?php if ($tipo == "Outro") echo "selected"; ?>>Outro</option>
                </select>
                <button type="submit"><i class="fas fa-filter"></i> Filtrar</button>
                <a href="painel.php" class="btn-limpar"><i class="fas fa-broom"></i> Limpar filtros</a>
                <a href="cadastrar_pet.php" class="botao-cadastrar-pet"><i class="fas fa-plus"></i> Cadastrar Pet</a>
            </form>

            <p class="contador"><?php echo $total_pets; ?> pet(s) encontrado(s).</p>

            <div class="lista-pets">
                <?php if ($total_pets > 0): ?>
                    <?php while ($pet = $resultado_pets->fetch_assoc()): ?>
                        <div class="card-pet" data-aos="fade-up">
                            <img src="<?php echo htmlspecialchars($pet['imagem']); ?>" alt="Imagem do pet">
                            <h3><?php echo htmlspecialchars($pet['nome']); ?> - <?php echo htmlspecialchars($pet['tipo']); ?></h3>
                            <p><strong>Raça:</strong> <?php echo htmlspecialchars($pet['raca']); ?></p>
                            <p><strong>Idade:</strong> <?php echo htmlspecialchars($pet['idade']); ?></p>
                            <p><strong>Cidade:</strong> <?php echo htmlspecialchars($pet['cidade']); ?></p>
                            <a href="detalhes_pet.php?id=<?php echo $pet['id']; ?>" class="botao-detalhes">Ver detalhes</a>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="text-align: center; grid-column: 1 / -1; color: #888; padding: 20px;">Nenhum pet encontrado com os filtros selecionados.</p>
                <?php endif; ?>
            </div>
        </main>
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
            // --- Lógica das Notificações (existente) ---
            var notificacaoBell = $('#notificacao-bell');
            var notificacoesPopup = $('#notificacoes-popup');

            notificacaoBell.on('click', function(event) {
    event.stopPropagation();
    notificacoesPopup.toggleClass('show');

    if (notificacoesPopup.hasClass('show') && $('.notificacao-contador').length > 0) {
        // Mantenha essa parte: Chamar o AJAX para marcar como lida no banco de dados
        $.ajax({
            url: 'marcar_notificacoes_lidas.php',
            type: 'POST',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    // REMOVA ESTA LINHA DAQUI:
                    // $('.notificacao-contador').remove();
                    $('.notificacoes-lista li').removeClass('nao-lida');
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error("Erro ao marcar notificações como lidas: " + textStatus + ' : ' + errorThrown);
            }
        });

        // ADICIONE ESTA LINHA AQUI, FORA DO AJAX:
        $('.notificacao-contador').remove(); // Remove o contador visualmente imediatamente
    }
});

            // Fecha o popup de notificações ao clicar fora
            $(document).on('click', function(event) {
                if (!notificacaoBell.is(event.target) && notificacaoBell.has(event.target).length === 0 &&
                    !notificacoesPopup.is(event.target) && notificacoesPopup.has(event.target).length === 0) {
                    notificacoesPopup.removeClass('show');
                }
            });

            // Marca uma notificação individual como lida ao clicar nela (exceto no link do WhatsApp)
            $(document).on('click', '.notificacoes-lista li.nao-lida', function(event) {
                // Impede que o clique no link do WhatsApp também marque a notificação como lida
                if ($(event.target).closest('.notificacao-whatsapp-link').length) {
                    return;
                }

                var notificacaoId = $(this).data('id');
                var listItem = $(this);

                $.ajax({
                    url: 'marcar_notificacao_lida_individual.php', // Certifique-se que este arquivo existe e funciona
                    type: 'POST',
                    data: { id: notificacaoId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            listItem.removeClass('nao-lida'); // Remove o destaque de não lida
                            var $contador = $('.notificacao-contador');
                            
                            // Decrementa o contador visualmente
                            if ($contador.length > 0) {
                                var currentCount = parseInt($contador.text());
                                if (currentCount > 1) {
                                    $contador.text(currentCount - 1);
                                } else {
                                    $contador.remove(); // Se for a última, remove o contador
                                }
                            }
                        }
                    },
                    error: function(jqXHR, textStatus, errorThrown) {
                        console.error("Erro ao marcar notificação individual como lida: " + textStatus + ' : ' + errorThrown);
                    }
                });
            });

            // --- Lógica do Menu Hambúrguer (Nova) ---
            const hamburgerIcon = $('#hamburger-icon');
            const sidebarMenu = $('#sidebar-menu');

            hamburgerIcon.on('click', function() {
                sidebarMenu.toggleClass('active');
                hamburgerIcon.toggleClass('open');
            });

            // Fecha o menu hambúrguer ao clicar em um link
            $('.menu-navegacao .item-navegacao').on('click', function() {
                if (sidebarMenu.hasClass('active')) {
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
                if (window.innerWidth > 1024) {
                    sidebarMenu.removeClass('active');
                    hamburgerIcon.removeClass('open');
                }
            });
        });
    </script>
</body>
</html>