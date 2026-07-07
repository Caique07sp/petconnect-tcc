<?php
session_start();
include 'conexao.php'; // Certifique-se de que este caminho está correto

// Redireciona se o usuário não estiver logado
if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

$usuario_logado_id = $_SESSION['id'];

// --- Busca os dados do usuário logado para o header ---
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

// Lógica para Contar e Buscar Notificações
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

// Marca notificações como lidas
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
            $num_notificacoes_nao_lidas = 0; // Resetar a contagem após marcar
        }
    }
}


$id_pet = $_GET['id'] ?? null; // Pega o ID do pet da URL

if (!$id_pet) {
    $_SESSION['mensagem_erro'] = "ID do pet não fornecido."; // Usar 'mensagem_erro'
    header("Location: painel.php"); // Redireciona de volta ao painel se não houver ID
    exit();
}

$pet_dados = null;

// 1. Buscar os dados atuais do pet no banco de dados
$stmt_buscar = $conexao->prepare("SELECT id, nome, tipo, raca, idade, porte, sexo, saude, status, descricao, cidade, imagem, telefone FROM pets WHERE id = ? AND usuario_id = ?");
$stmt_buscar->bind_param("ii", $id_pet, $_SESSION['id']);
$stmt_buscar->execute();
$resultado_pet = $stmt_buscar->get_result();

if ($resultado_pet->num_rows === 1) {
    $pet_dados = $resultado_pet->fetch_assoc();
} else {
    // Pet não encontrado ou não pertence ao usuário logado
    $_SESSION['mensagem_erro'] = "Pet não encontrado ou você não tem permissão para editá-lo.";
    header("Location: painel.php");
    exit();
}
$stmt_buscar->close(); // Fechar o statement de busca

// 2. Processar o formulário de edição (quando enviado via POST)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome = $_POST['nome']; // Não use mysqli_real_escape_string com prepared statements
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

    $caminho_imagem = $pet_dados['imagem']; // Mantém a imagem existente por padrão

    // Lógica para upload de nova imagem (se uma nova foi selecionada)
    if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] == UPLOAD_ERR_OK) {
        $imagem_nome = uniqid() . '_' . $_FILES['imagem']['name']; // Gera nome único para evitar conflitos
        $imagem_tmp = $_FILES['imagem']['tmp_name'];
        $novo_caminho_imagem = "uploads/" . $imagem_nome;

        if (!is_dir("uploads")) {
            mkdir("uploads", 0777, true); // Cria a pasta 'uploads' se não existir
        }

        if (move_uploaded_file($imagem_tmp, $novo_caminho_imagem)) {
            // Opcional: Remover a imagem antiga se uma nova for enviada e a antiga existir
            if ($pet_dados['imagem'] && file_exists($pet_dados['imagem'])) {
                unlink($pet_dados['imagem']); // Exclui o arquivo da imagem antiga
            }
            $caminho_imagem = $novo_caminho_imagem;
        } else {
            $_SESSION['mensagem_erro'] = "Erro ao fazer upload da nova imagem.";
            // Continua com a imagem antiga se o upload falhar
        }
    }

    $usuario_id = $_SESSION['id'];

    // 3. Atualizar o pet no banco de dados
    $query_update = "UPDATE pets SET
                        nome = ?,
                        tipo = ?,
                        raca = ?,
                        idade = ?,
                        porte = ?,
                        sexo = ?,
                        saude = ?,
                        status = ?,
                        descricao = ?,
                        cidade = ?,
                        imagem = ?,
                        telefone = ?
                     WHERE id = ? AND usuario_id = ?";

    $stmt_update = $conexao->prepare($query_update);
    // Bind parameters: s=string, i=integer
    // Corrigido para "sssssssssssisi" (11 strings, 1 int para ID do pet, 1 string para telefone, 1 int para usuario_id)
    // O tipo de 'idade' deve ser 's' se for VARCHAR, 'i' se for INT. No seu HTML está como text, então 's' é provável.
    // O tipo de 'telefone' deve ser 's' se for VARCHAR, 'i'/'d' se for numérico. Comum ser 's'.
    $stmt_update->bind_param(
        "ssssssssssssii", // Corrigido para 12 strings, 2 inteiros (telefone agora é string, id_pet e usuario_id são int)
        $nome, $tipo, $raca, $idade, $porte, $sexo, $saude, $status, $descricao, $cidade, $caminho_imagem, $telefone,
        $id_pet, $usuario_id
    );

    if ($stmt_update->execute()) {
        $_SESSION['mensagem_sucesso'] = "Pet atualizado com sucesso!";
        header("Location: painel.php"); // Redireciona para o painel com sucesso
        exit();
    } else {
        $_SESSION['mensagem_erro'] = "Erro ao atualizar pet: " . $stmt_update->error;
        // Opcional: Logar erro detalhado para depuração
    }
    $stmt_update->close(); // Fechar o statement de update
}

$conexao->close(); // Fechar a conexão após todas as consultas
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Pet - PetConecta</title>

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

        /* Conteúdo principal - Formulário de Edição de Pet */
        main.conteudo-feed.editar-pet-form { /* Adicionei uma classe mais específica */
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
        .formulario-editar-pet { /* Renomeado para mais clareza */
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
        .form-grupo input[type="number"], /* Adicionado para compatibilidade */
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
        .form-grupo input[type="number"]:focus, /* Adicionado para compatibilidade */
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

        /* Estilo para a imagem atual no formulário de edição */
        .imagem-atual-preview { /* Nova classe */
            max-width: 150px;
            height: auto;
            margin-top: 10px;
            margin-bottom: 10px;
            border-radius: 8px;
            border: 1px solid #ccc;
            display: block; /* Para que margin-bottom funcione */
        }

        /* Botões de Ação (Salvar e Cancelar) */
        .botoes-acao {
            display: flex;
            gap: 15px;
            margin-top: 20px;
            justify-content: flex-start; /* Alinha à esquerda */
            flex-wrap: wrap; /* Permite quebrar linha em mobile */
        }

        .btn-salvar, .btn-cancelar {
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 17px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        .btn-salvar {
            background-color: #9E50B1;
            color: white;
            border: none;
        }

        .btn-salvar:hover {
            background-color: #B469C6;
            transform: translateY(-2px);
        }

        .btn-cancelar {
            background-color: #6c757d;
            color: white;
            border: none;
        }

        .btn-cancelar:hover {
            background-color: #5a6268;
            transform: translateY(-2px);
        }

        /* Mensagens de feedback */
        .mensagem-feedback { /* Classe genérica para mensagens de erro/sucesso */
            padding: 10px 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 15px;
            text-align: center;
            opacity: 0; /* Escondido por padrão */
            transition: opacity 0.5s ease-in-out;
            position: fixed; /* Fixo na tela */
            top: 10px; /* No topo */
            left: 50%;
            transform: translateX(-50%);
            z-index: 1001; /* Acima de tudo */
            min-width: 280px;
        }

        .mensagem-feedback.show {
            opacity: 1; /* Mostra a mensagem */
        }

        .mensagem-feedback.sucesso {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .mensagem-feedback.erro {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Removida a barra lateral direita que não estava no HTML */
        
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
            
            main.conteudo-feed.editar-pet-form {
                padding: 20px; /* Ajustado padding */
                min-height: auto; /* Permite que o height se ajuste */
            }
            .formulario-editar-pet {
                gap: 15px; /* Reduz o espaçamento entre grupos de formulário */
            }
            .botao-upload-avatar {
                width: 100%; /* Ocupa a largura total */
                justify-content: center;
            }
            .botoes-acao {
                flex-direction: column; /* Empilha os botões */
                width: 100%;
            }
            .btn-salvar, .btn-cancelar {
                width: 100%; /* Ocupa a largura total */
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
            main.conteudo-feed.editar-pet-form {
                padding: 15px; /* Reduz ainda mais o padding */
            }
            .form-grupo label {
                font-size: 0.9rem;
            }
            .form-grupo input, .form-grupo select, .form-grupo textarea {
                font-size: 0.9rem;
                padding: 8px 10px;
            }
            .btn-salvar, .btn-cancelar {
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
                <a href="meus_amigos.php" class="item-navegacao"><i class="fas fa-user-friends"></i> Meus Amigos</a>
                <a href="noticias.php" class="item-navegacao"><i class="fas fa-newspaper"></i> Notícias</a>
                <?php if ($usuario_logado_tipo == 'admin'): ?>
                    <a href="criar_postagem.php" class="item-navegacao"><i class="fas fa-plus-circle"></i> Criar Notícia</a>
                    <a href="admin_postagens.php" class="item-navegacao"><i class="fas fa-cogs"></i> Gerenciar Notícias</a>
                <?php endif; ?>
                <a href="logout.php" class="item-navegacao item-sair"><i class="fas fa-sign-out-alt"></i> Sair</a>
            </nav>
        </aside>

        <main class="conteudo-feed editar-pet-form">
            <h2 class="titulo-secao">Editar Pet: <?php echo htmlspecialchars($pet_dados['nome'] ?? 'Pet'); ?></h2>

            <?php
            // Exibir mensagens de sucesso ou erro (com classe 'show' para JS)
            if (isset($_SESSION['mensagem_sucesso'])) {
                echo '<p class="mensagem-feedback sucesso">' . $_SESSION['mensagem_sucesso'] . '</p>';
                unset($_SESSION['mensagem_sucesso']);
            }
            if (isset($_SESSION['mensagem_erro'])) {
                echo '<p class="mensagem-feedback erro">' . $_SESSION['mensagem_erro'] . '</p>';
                unset($_SESSION['mensagem_erro']);
            }
            ?>

            <form action="editar_pet.php?id=<?php echo htmlspecialchars($id_pet); ?>" method="POST" enctype="multipart/form-data" class="formulario-editar-pet">
                <div class="form-grupo">
                    <label for="nome">Nome do Pet:</label>
                    <input type="text" id="nome" name="nome" value="<?php echo htmlspecialchars($pet_dados['nome'] ?? ''); ?>" required>
                </div>

                <div class="form-grupo">
                    <label for="tipo">Tipo:</label>
                    <select id="tipo" name="tipo" required>
                        <option value="">Selecione</option>
                        <option value="Cachorro" <?php echo ($pet_dados['tipo'] == 'Cachorro') ? 'selected' : ''; ?>>Cachorro</option>
                        <option value="Gato" <?php echo ($pet_dados['tipo'] == 'Gato') ? 'selected' : ''; ?>>Gato</option>
                        <option value="Passaro" <?php echo ($pet_dados['tipo'] == 'Passaro') ? 'selected' : ''; ?>>Pássaro</option>
                        <option value="Outro" <?php echo ($pet_dados['tipo'] == 'Outro') ? 'selected' : ''; ?>>Outro</option>
                    </select>
                </div>

                <div class="form-grupo">
                    <label for="raca">Raça:</label>
                    <input type="text" id="raca-pet" name="raca" placeholder="Ex: Golden Retriever, Siamês" value="<?php echo htmlspecialchars($pet_dados['raca'] ?? ''); ?>">
                </div>

                <div class="form-grupo">
                    <label for="idade">Idade (aprox.):</label>
                    <input type="text" id="idade-pet" name="idade" placeholder="Ex: 2 anos, 6 meses" value="<?php echo htmlspecialchars($pet_dados['idade'] ?? ''); ?>">
                </div>

                <div class="form-grupo">
                    <label for="porte">Porte:</label>
                    <select id="porte" name="porte" required>
                        <option value="">Selecione</option>
                        <option value="Pequeno" <?php echo ($pet_dados['porte'] == 'Pequeno') ? 'selected' : ''; ?>>Pequeno</option>
                        <option value="Médio" <?php echo ($pet_dados['porte'] == 'Médio') ? 'selected' : ''; ?>>Médio</option>
                        <option value="Grande" <?php echo ($pet_dados['porte'] == 'Grande') ? 'selected' : ''; ?>>Grande</option>
                    </select>
                </div>

                <div class="form-grupo">
                    <label for="sexo">Sexo:</label>
                    <select id="sexo" name="sexo" required>
                        <option value="">Selecione</option>
                        <option value="Macho" <?php echo ($pet_dados['sexo'] == 'Macho') ? 'selected' : ''; ?>>Macho</option>
                        <option value="Fêmea" <?php echo ($pet_dados['sexo'] == 'Fêmea') ? 'selected' : ''; ?>>Fêmea</option>
                    </select>
                </div>

                <div class="form-grupo">
                    <label for="saude">Saúde:</label>
                    <textarea id="saude-pet" name="saude" rows="4" placeholder="Descreva a saúde, comportamento, se é castrado, vacinado, etc."><?php echo htmlspecialchars($pet_dados['saude'] ?? ''); ?></textarea>
                </div>

                <div class="form-grupo">
                    <label for="status">Status:</label>
                    <select id="status" name="status" required>
                        <option value="Disponível" <?php echo ($pet_dados['status'] == 'Disponível') ? 'selected' : ''; ?>>Disponível</option>
                        <option value="Adotado" <?php echo ($pet_dados['status'] == 'Adotado') ? 'selected' : ''; ?>>Adotado</option>
                    </select>
                </div>

                <div class="form-grupo">
                    <label for="descricao">Descrição:</label>
                    <textarea id="descricao" name="descricao" rows="4" required><?php echo htmlspecialchars($pet_dados['descricao'] ?? ''); ?></textarea>
                </div>

                <div class="form-grupo">
                    <label for="cidade">Cidade:</label>
                    <input type="text" id="cidade" name="cidade" value="<?php echo htmlspecialchars($pet_dados['cidade'] ?? ''); ?>" required>
                </div>

                <div class="form-grupo">
                    <label for="telefone">Telefone:</label>
                    <input type="text" id="telefone" name="telefone" value="<?php echo htmlspecialchars($pet_dados['telefone'] ?? ''); ?>" required>
                </div>

                <div class="form-grupo">
                    <label>Imagem Atual:</label>
                    <?php if (!empty($pet_dados['imagem']) && file_exists($pet_dados['imagem'])): ?>
                        <img src="<?php echo htmlspecialchars($pet_dados['imagem']); ?>" alt="Imagem do Pet" class="imagem-atual-preview">
                    <?php else: ?>
                        <p>Nenhuma imagem atual disponível.</p>
                    <?php endif; ?>

                    <label for="imagem">Alterar Imagem do Pet (opcional):</label>
                    <input type="file" id="imagem" name="imagem" accept="image/*">
                    <p class="dica-upload">Envie uma nova imagem para substituir a atual.</p>
                </div>

                <div class="botoes-acao">
                    <button type="submit" class="btn-salvar"><i class="fas fa-save"></i> Salvar Alterações</button>
                    <a href="painel.php" class="btn-cancelar"><i class="fas fa-times-circle"></i> Cancelar</a>
                </div>
            </form>
        </main>
    </div>

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script>
        // AOS.init não é necessário se não houver elementos com data-aos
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
            // Adicionado um pequeno atraso para garantir que o CSS 'show' seja aplicado
            setTimeout(function() {
                var toastMessageContainer = $('.mensagem-feedback'); // Seleciona todas as mensagens de feedback
                if (toastMessageContainer.length > 0) {
                    // Adiciona a classe 'show' apenas para as mensagens que já têm conteúdo
                    toastMessageContainer.each(function() {
                        if ($(this).text().trim() !== '') {
                            $(this).addClass('show');
                        }
                    });
                    
                    // Esconde as mensagens após um tempo
                    setTimeout(function() {
                        toastMessageContainer.removeClass('show');
                    }, 4000); // Esconde a mensagem após 4 segundos
                }
            }, 100); // Pequeno atraso para o DOM carregar e CSS aplicar
        });
    </script>
</body>

</html>