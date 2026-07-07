<?php
session_start();
include("conexao.php"); // Certifique-se de que este arquivo define a variável $conexao

// Verifica se o usuário está logado
if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

$usuario_id = $_SESSION['id']; // Variável do ID do usuário logado

// --- INICIALIZAÇÃO DA VARIÁVEL PARA O HEADER ---
$nome_usuario_logado = 'Usuário'; // Inicializa com um valor padrão para evitar Undefined variable
// --- FIM DA INICIALIZAÇÃO ---

// Busca os dados do usuário (incluindo 'tipo' para o menu de admin)
$consulta_usuario = $conexao->prepare("SELECT nome, email, cidade, foto, descricao, tipo FROM usuarios WHERE id = ?"); // Adicionado 'tipo'
if ($consulta_usuario === false) {
    die('Erro na preparação da consulta de usuário: ' . $conexao->error);
}
$consulta_usuario->bind_param("i", $usuario_id);
$consulta_usuario->execute();
$resultado_usuario = $consulta_usuario->get_result();
$usuario = $resultado_usuario->fetch_assoc();
$consulta_usuario->close();

// Se os dados do usuário não forem encontrados, redireciona ou mostra erro
if (!$usuario) {
    echo "Erro: Dados do usuário não encontrados.";
    exit();
}

// Define o caminho para a foto do perfil.
// Se $usuario['foto'] estiver vazio ou não for um caminho válido, usa um placeholder.
$caminho_foto_exibicao = !empty($usuario['foto']) && file_exists($usuario['foto'])
    ? htmlspecialchars($usuario['foto'])
    : 'https://via.placeholder.com/150/8E44AD/FFFFFF?text=Avatar';

// O nome do usuário logado e o tipo já estão disponíveis em $usuario
$nome_usuario_logado = $usuario['nome'] ?? 'Usuário'; 
$usuario_logado_tipo = $usuario['tipo'] ?? 'padrao';

// ----------------------------------------------------
// Lógica para Contar e Buscar Notificações (para o header)
// --- ATUALIZADO PARA INCLUIR DADOS DO REMETENTE E PET PARA O WHATSAPP ---
// ----------------------------------------------------
$num_notificacoes_nao_lidas = 0;
$notificacoes_recentes = [];

$query_notif = "
    SELECT
        n.id,
        n.mensagem,
        n.lida,
        DATE_FORMAT(n.data_criacao, '%d/%m/%Y %H:%i') as data_formatada,
        u.nome as remetente_nome,       -- Nome do usuário que enviou a notificação
        u.telefone as remetente_telefone,   -- Telefone do usuário que enviou a notificação
        p.nome as pet_nome              -- Nome do pet (se a notificação for sobre um pet)
    FROM
        notificacoes n
    LEFT JOIN usuarios u ON n.id_remetente = u.id -- Conecta com usuários para pegar nome e telefone do remetente
    LEFT JOIN pets p ON n.id_pet = p.id           -- Conecta com pets para pegar o nome do pet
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
$stmt_notif->bind_param("i", $usuario_id); // Usa $usuario_id
$stmt_notif->execute();
$result_notif = $stmt_notif->get_result();

while ($notif = $result_notif->fetch_assoc()) {
    $notificacoes_recentes[] = $notif;
    if (!$notif['lida']) {
        $num_notificacoes_nao_lidas++;
    }
}
$stmt_notif->close();

// --- Busca os pets cadastrados por este usuário ---
$consulta_pets = $conexao->prepare("SELECT id, imagem, nome, raca, idade FROM pets WHERE usuario_id = ? ORDER BY id DESC");
if ($consulta_pets === false) {
    die('Erro na preparação da consulta de pets do usuário: ' . $conexao->error);
}
$consulta_pets->bind_param("i", $usuario_id);
$consulta_pets->execute();
$resultado_pets_usuario = $consulta_pets->get_result();

// Fechar a conexão no final do arquivo, se não for mais usá-la.
$conexao->close();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil - PetConnect</title>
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
        
        .barra-pesquisa {
            display: flex;
            align-items: center;
            flex-grow: 1; /* Ocupa o máximo de espaço disponível */
            max-width: 600px; /* Largura máxima da barra de pesquisa */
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

        /* --- Notificação Bell Icon --- */
        .notificacao-bell {
            position: relative;
            cursor: pointer;
        }

        .notificacao-contador {
            position: absolute;
            top: -5px;
            right: -10px;
            background-color: #E74C3C;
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
            top: 40px; /* Ajuste para aparecer abaixo do sino */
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
            flex-direction: column;
            gap: 5px; /* Adicionado para espaçamento interno */
        }

        .notificacoes-lista li:last-child {
            border-bottom: none;
        }

        .notificacoes-lista li:hover {
            background-color: #f5f5f5;
        }

        .notificacoes-lista li.nao-lida {
            background-color: #E1CFE9; /* Cor de destaque para não lidas */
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

        /* --- Hamburger Menu Styles --- */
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

        /* --- Layout Principal --- */
        .conteudo-layout-principal {
            display: flex;
            gap: 20px;
            padding: 20px;
            flex: 1; /* Permite que o container cresça para ocupar espaço */
            margin-top: -50px;
        }

        /* --- Barra lateral esquerda (Menu de Navegação Principal) --- */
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
        
        /* Remove o estilo inline do item-sair no PHP, e lida com isso aqui */
        .menu-navegacao .item-sair {
            margin-top: auto; /* Empurra para o final em um flex column */
            color: #8B0000;
            /* Removido `position: relative; top: 150px;` que pode causar layout inesperado */
        }

        .menu-navegacao .item-sair:hover {
            background-color: #9E50B1;
            color: white;
        }


        /* --- Conteúdo principal do perfil --- */
        .conteudo-feed.meu-perfil {
            flex: 1;
            background-color: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 15px #C9A6D5;
            min-height: calc(100vh - 100px); /* Ajustado para altura mínima adequada */
            display: flex;
            flex-direction: column;
        }

        .titulo-secao {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 20px;
            color: #6F3880;
        }

        .perfil-info {
            display: flex;
            gap: 30px;
            margin-bottom: 30px;
            align-items: flex-start; /* Alinha o avatar e os detalhes no topo */
        }

        .perfil-avatar {
            position: relative;
            flex-shrink: 0; /* Impede que o avatar encolha */
        }

        .perfil-avatar img {
            border-radius: 50%;
            width: 150px;
            height: 150px;
            object-fit: cover;
            border: 3px solid #9E50B1; /* Adicionado borda ao avatar */
        }

        .botao-editar-avatar {
            position: absolute;
            bottom: 5px;
            right: 5px;
            background-color: #9E50B1;
            border: none;
            color: white;
            border-radius: 50%;
            padding: 8px;
            cursor: pointer;
            display: flex; /* Para centralizar o ícone */
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            transition: background-color 0.3s ease;
        }
        .botao-editar-avatar:hover {
            background-color: #B469C6;
        }

        .perfil-detalhes {
            flex-grow: 1; /* Permite que os detalhes do perfil ocupem o espaço restante */
        }

        .perfil-detalhes h3 {
            font-size: 24px;
            color: #8E44AD; 
            margin-bottom: 10px;
        }

        .perfil-detalhes p {
            font-size: 16px;
            color: #333;
            margin-bottom: 8px;
            line-height: 1.5;
        }

        .perfil-detalhes p strong {
            color: #8E44AD; 
        }

        .perfil-acoes {
            margin-top: 15px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap; /* Permite que os botões quebrem linha */
        }

        .botao-editar-perfil,
        .botao-historico {
            background-color: #9E50B1;
            color: white;
            padding: 10px 16px;
            border-radius: 20px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background-color 0.3s ease;
        }

        .botao-editar-perfil:hover,
        .botao-historico:hover {
            background-color: #B469C6;
        }

        /* --- Meus pets --- */
        .secao-meus-pets {
            margin-top: 40px; /* Espaçamento entre informações do perfil e pets */
            padding-top: 20px;
            border-top: 1px solid #eee; /* Linha divisória */
        }
        .secao-meus-pets h3 {
            color: #6F3880; /* Cor igual ao título da seção */
            font-size: 20px;
            margin-bottom: 20px;
        }

        .lista-meus-pets {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 20px;
        }

        .card-meu-pet {
            background-color: #F4F0F8;
            border-radius: 12px;
            box-shadow: 0 0 10px rgba(0,0,0,0.08); /* Sombra mais suave */
            overflow: hidden; /* Garante que a imagem respeite o radius */
            display: flex;
            flex-direction: column;
            align-items: center;
            padding-bottom: 15px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .card-meu-pet:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0,0,0,0.12);
        }

        .card-meu-pet img {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-bottom: 3px solid #9E50B1;
            margin-bottom: 10px;
        }

        .card-meu-pet h4 {
            font-size: 18px;
            color: #6F3880;
            margin: 5px 0;
        }

        .card-meu-pet p {
            font-size: 14px;
            color: #5D4C64;
            margin-bottom: 10px;
            text-align: center;
            padding: 0 10px;
        }

        .acoes-meu-pet {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: auto; /* Empurra as ações para baixo se o card crescer */
        }

        .botao-acao-pet {
            background-color: #9E50B1;
            color: white;
            padding: 6px 10px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            transition: background-color 0.3s ease;
            display: inline-flex; /* Para alinhar o ícone */
            align-items: center;
            gap: 5px;
        }

        .botao-acao-pet:hover {
            background-color: #B469C6;
        }

        .botao-acao-pet.excluir {
            background-color: #E74C3C; /* Cor mais forte para exclusão */
        }

        .botao-acao-pet.excluir:hover {
            background-color: #C0392B;
        }

        /* --- Barra lateral direita (Removida da estrutura principal, se era para um "adotar" aleatório) --- */
        /* A seção de "adotar" não faz sentido no perfil. Se quiser manter em alguma outra página, use o CSS dela lá. */
        /* Não vou incluir o CSS para .barra-lateral-direita, .card-adotar, .acoes-adotar, .botao-seta, .botao-saiba-mais aqui,
           pois eles parecem pertencer a um contexto de 'painel' e não 'perfil'. */
        
        /* --- Estilos para o Modal de Confirmação --- */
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
            align-items: center;   /* Centraliza verticalmente (quando display: flex) */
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
        
        /* --- Media Queries Responsivas (Ajustadas para o Menu Hambúrguer no Perfil) --- */
        @media (max-width: 1024px) {
            .barra-superior {
                flex-direction: row; /* Mantém a direção da linha principal */
                flex-wrap: wrap; /* Permite quebras de linha para os itens */
                justify-content: space-between; /* Alinha bem os itens */
                padding: 10px 15px; /* Reduz o padding */
            }
            .logo {
                order: 2; /* Move o logo para o meio do header, após o hambúrguer */
                max-width: 120px;
                margin-right: auto; /* Empurra os próximos itens para a direita */
                margin-bottom: 0; /* Remove a margem extra do mobile anterior */
            }
            .barra-pesquisa {
                display: none; /* Oculta a barra de pesquisa no header do perfil em mobile, se não for necessária */
                                /* Se precisar dela, reavalie a ordem e largura */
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
                padding: 10px;
                position: static; /* Remove a posição relativa e bottom */
                bottom: auto; /* Remove a posição relativa e bottom */
                margin-top: -30px;
            }
            .barra-lateral-esquerda {
                display: none; /* **Oculta a barra lateral original por padrão em mobile** */
                width: 100%;
                height: auto;
                position: absolute; /* Posição absoluta para cobrir o conteúdo */
                top: 70px; /* Altura do header (ajuste se seu header mudar de altura) */
                left: 0;
                padding: 0; /* Remove padding original */
                margin-bottom: 0; /* Remove margin-bottom */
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
            
            .conteudo-feed.meu-perfil {
                min-height: auto;
                padding: 15px;
            }
            .perfil-info {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }
            .perfil-detalhes {
                text-align: center;
            }
            .perfil-acoes {
                justify-content: center;
            }
            .lista-meus-pets {
                grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); /* Ajuste para telas menores */
            }
            /* Remova este bloco se não há .barra-lateral-direita nesta página */
            /* .barra-lateral-direita {
                display: none; 
            } */
        }

        @media (max-width: 480px) {
            .barra-superior {
                padding: 10px;
            }
            /* Barra de pesquisa no header já foi hidden em 1024px */
            /* .barra-pesquisa input[type="text"] {
                font-size: 12px;
            }
            .barra-pesquisa button {
                font-size: 12px;
                padding: 8px 10px;
            } */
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
            .card-meu-pet {
                width: 100%; /* Em telas muito pequenas, 100% da largura */
                max-width: none; /* Garante que o max-width não limite */
            }
            .lista-meus-pets {
                grid-template-columns: 1fr; /* Uma única coluna */
            }
        }
    </style>
</head>
<body>
<?php
// No topo do perfil.php
if (isset($_GET['sucesso_delete']) && $_GET['sucesso_delete'] == 1) {
    echo '<p style="color: green; font-weight: bold; text-align: center; padding: 10px;">Pet deletado com sucesso!</p>';
}
if (isset($_GET['erro']) && $_GET['erro'] == 'id_pet_invalido') {
    echo '<p style="color: red; font-weight: bold; text-align: center; padding: 10px;">Erro: ID do pet inválido ou não fornecido.</p>';
}
?>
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
                            // Este bloco PHP só funcionará se as variáveis 'remetente_telefone',
                            // 'remetente_nome' e 'pet_nome' estiverem disponíveis no array $notif.
                            // Isso significa que sua consulta PHP que preenche $notificacoes_recentes
                            // precisa incluir LEFT JOINs para as tabelas 'usuarios' e 'pets'
                            // e selecionar essas colunas.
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
                <a href="perfil.php" class="item-navegacao activo"><i class="fas fa-user"></i> Meu perfil</a> 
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

        <main class="conteudo-feed meu-perfil">
            <h2 class="titulo-secao">Meu Perfil</h2>
            <div class="perfil-info">
                <div class="perfil-avatar">
                    <img src="<?php echo $caminho_foto_exibicao; ?>" alt="Avatar do Usuário">
                    <a href="editar_perfil.php" class="botao-editar-avatar"><i class="fas fa-camera"></i></a>
                </div>
                <div class="perfil-detalhes">
                    <h3>Nome do Usuário: <?php echo htmlspecialchars($usuario['nome']); ?></h3>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($usuario['email']); ?></p>
                    <p><strong>Localização:</strong> <?php echo !empty($usuario['cidade']) ? htmlspecialchars($usuario['cidade']) : 'Não informado'; ?></p>
                    <p><strong>Sobre mim:</strong> <?php echo !empty($usuario['descricao']) ? htmlspecialchars($usuario['descricao']) : 'Sem descrição disponível.'; ?></p>
                    <div class="perfil-acoes">
                        <a href="editar_perfil.php" class="botao-editar-perfil"><i class="fas fa-edit"></i> Editar Perfil</a>
                        </div>
                </div>
            </div>

            <div class="secao-meus-pets">
                <h3>Meus Pets (Atualmente)</h3>
                <div class="lista-meus-pets">
                    <?php if ($resultado_pets_usuario->num_rows > 0): ?>
                        <?php while ($pet = $resultado_pets_usuario->fetch_assoc()): ?>
                            <div class="card-meu-pet" data-aos="fade-up"> 
                                <img src="<?php echo htmlspecialchars($pet['imagem']); ?>" alt="<?php echo htmlspecialchars($pet['nome']); ?>">
                                <h4><?php echo htmlspecialchars($pet['nome']); ?></h4>
                                <p><?php echo htmlspecialchars($pet['raca']); ?>, <?php echo htmlspecialchars($pet['idade']); ?> anos</p>
                                <div class="acoes-meu-pet">
                                    <a href="editar_pet.php?id=<?php echo $pet['id']; ?>" class="botao-acao-pet"><i class="fas fa-edit"></i> Editar</a>
                                    <a href="deletar_pet.php?id=<?php echo $pet['id']; ?>"
                                        class="botao-acao-pet excluir">
                                        <i class="fas fa-trash-alt"></i> Excluir
                                    </a>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p style="grid-column: 1 / -1; text-align: center; color: #888; padding: 20px;">Você ainda não cadastrou nenhum pet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <div id="confirmacaoModal" class="modal-personalizado">
        <div class="modal-conteudo">
            <span class="fechar-modal">&times;</span>
            <h2>Confirmar Exclusão</h2>
            <p>Tem certeza que deseja excluir este pet? Esta ação não pode ser desfeita.</p>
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
            // --- Lógica do Modal de Confirmação (existente) ---
            const modal = document.getElementById('confirmacaoModal');
            const fecharBtn = document.querySelector('.fechar-modal');
            const cancelarBtn = document.getElementById('cancelarExclusao');
            const confirmarBtn = document.getElementById('confirmarExclusao');
            const botoesExcluirPet = document.querySelectorAll('.botao-acao-pet.excluir'); // Seleciona todos os seus botões de excluir

            let petIdParaDeletar = null; // Variável para armazenar o ID do pet que será deletado

            // Quando qualquer botão de exclusão de pet é clicado
            botoesExcluirPet.forEach(button => {
                button.addEventListener('click', function(event) {
                    event.preventDefault(); // Impede a ação padrão do link (ir para deletar_pet.php imediatamente)

                    // Obtém o ID do pet do atributo href do botão clicado
                    const href = this.getAttribute('href');
                    const urlParams = new URLSearchParams(href.split('?')[1]);
                    petIdParaDeletar = urlParams.get('id');

                    // Atualiza o link do botão de confirmação dentro do modal
                    confirmarBtn.href = 'deletar_pet.php?id=' + petIdParaDeletar;

                    modal.style.display = 'flex'; // Mostra o modal (usando flex para centralização)
                });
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

            // Fecha o pop-up ao clicar em qualquer lugar fora dele
            $(document).on('click', function(event) {
                if (!notificacaoBell.is(event.target) && notificacaoBell.has(event.target).length === 0 &&
                    !notificacoesPopup.is(event.target) && notificacoesPopup.has(event.target).length === 0) {
                    notificacoesPopup.removeClass('show');
                }
            });

            // Marca uma notificação individual como lida ao clicar nela
            $(document).on('click', '.notificacoes-lista li.nao-lida', function(event) {
                // Previne que o clique no link do WhatsApp também marque como lida imediatamente
                if ($(event.target).closest('.notificacao-whatsapp-link').length) {
                    return; 
                }

                var notificacaoId = $(this).data('id');
                var listItem = $(this);

                $.ajax({
                    url: 'marcar_notificacao_lida_individual.php', // Endpoint para marcar individualmente
                    type: 'POST',
                    data: { id: notificacaoId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            listItem.removeClass('nao-lida'); // Remove o destaque
                            var $contador = $('.notificacao-contador');
                            if ($contador.length > 0) {
                                var currentCount = parseInt($contador.text());
                                if (currentCount > 1) {
                                    $contador.text(currentCount - 1);
                                } else {
                                    $contador.remove(); // Remove o contador se for a última
                                }
                            }
                        }
                    },
                    error: function(jqXHR, textStatus, errorThrown) {
                        console.error("Erro ao marcar notificação individualmente: " + textStatus + ' : ' + errorThrown);
                    }
                });
            });

            // --- Lógica do Menu Hambúrguer (Nova) ---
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
                // Verifica se o clique não foi no menu lateral, nem no ícone do hambúrguer, e se o menu está aberto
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