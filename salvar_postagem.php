<?php
session_start(); // INICIE A SESSÃO PRIMEIRO QUE TUDO!
include 'conexao.php'; // Inclua sua conexão com o banco de dados

// --- SEGURANÇA: APENAS ADMIN PODE ACESSAR ESTA PÁGINA ---
// Verifica se o usuário está logado E se o tipo de usuário é 'admin'
// CORREÇÃO: Usando $_SESSION['tipo_usuario'] em vez de $_SESSION['tipo']
if (!isset($_SESSION['id']) || ($_SESSION['tipo_usuario'] ?? 'padrao') !== 'admin') {
    header("Location: login.php"); // Redireciona para login se não estiver logado ou não for admin
    exit();
}

// O ID do usuário logado (pode ser útil para logs ou se decidir vincular postagens ao admin criador no futuro)
$usuario_logado_id = $_SESSION['id'];

// Pegar o nome do usuário logado para a coluna 'autor' nas notícias
// Esta variável é usada para o INSERT de novas notícias
$nome_usuario_logado = $_SESSION['nome'] ?? 'Admin Desconhecido'; // Assumindo que você guarda o nome na sessão


$mensagem_erro = "";
$mensagem_sucesso = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $titulo = trim($_POST['titulo'] ?? '');
    $conteudo = trim($_POST['conteudo'] ?? '');
    // post_id virá do formulário de edição. Será nulo para novas postagens.
    $post_id = $_POST['post_id'] ?? null;

    // Validação básica dos campos obrigatórios
    if (empty($titulo) || empty($conteudo)) {
        $mensagem_erro = "Título e conteúdo são obrigatórios.";
        // Redireciona para a página correta com a mensagem de erro
        if ($post_id) {
            header("Location: editar_postagem.php?id=" . $post_id . "&erro=" . urlencode($mensagem_erro));
        } else {
            header("Location: criar_postagem.php?erro=" . urlencode($mensagem_erro));
        }
        exit();
    }

    $imagem_path = null; // Inicializa o caminho da imagem como nulo

    // --- Lidar com upload de imagem ---
    // Verifica se um arquivo foi enviado e se não houve erros de upload
    if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
        $target_dir = "uploads/noticias/"; // DIRETÓRIO para as imagens de notícias
        // Certifique-se de que este diretório existe e tem permissão de escrita
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true); // Cria o diretório se não existir
        }

        // Gera um nome de arquivo único para evitar colisões
        $file_extension = strtolower(pathinfo($_FILES["imagem"]["name"], PATHINFO_EXTENSION));
        $file_name = uniqid('post_') . '.' . $file_extension;
        $target_file = $target_dir . $file_name;

        // Verifica se é uma imagem real
        $check = getimagesize($_FILES["imagem"]["tmp_name"]);
        if ($check === false) {
            $mensagem_erro = "O arquivo enviado não é uma imagem válida.";
        } else {
            // Permite apenas certos formatos de arquivo
            $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
            if (!in_array($file_extension, $allowed_types)) {
                $mensagem_erro = "Apenas arquivos JPG, JPEG, PNG e GIF são permitidos.";
            } else {
                // Tenta mover o arquivo temporário para o destino final
                if (move_uploaded_file($_FILES["imagem"]["tmp_name"], $target_file)) {
                    $imagem_path = $target_file;

                    // --- Lógica para DELETAR a IMAGEM ANTIGA (APENAS NA EDIÇÃO) ---
                    if ($post_id) {
                        $stmt_old_image = $conexao->prepare("SELECT imagem FROM noticias WHERE id = ?");
                        $stmt_old_image->bind_param("i", $post_id);
                        $stmt_old_image->execute();
                        $result_old_image = $stmt_old_image->get_result();
                        $old_image_row = $result_old_image->fetch_assoc();

                        if ($old_image_row && !empty($old_image_row['imagem']) && file_exists($old_image_row['imagem'])) {
                            // Certifica-se de que a imagem antiga não é uma imagem padrão ou de fallback
                            // (se você tiver uma imagem padrão, não a delete!)
                            unlink($old_image_row['imagem']);
                        }
                        $stmt_old_image->close();
                    }
                } else {
                    $mensagem_erro = "Erro ao fazer upload da imagem.";
                }
            }
        }

        // Se houver erro de upload, redireciona e sai
        if ($mensagem_erro) {
            if ($post_id) {
                header("Location: editar_postagem.php?id=" . $post_id . "&erro=" . urlencode($mensagem_erro));
            } else {
                header("Location: criar_postagem.php?erro=" . urlencode($mensagem_erro));
            }
            exit();
        }
    }

    // --- Lógica de EDIÇÃO ou CRIAÇÃO ---
    if ($post_id) {
        // --- Lógica de EDIÇÃO ---
        // CORREÇÃO: Tabela 'noticias'
        if ($imagem_path) {
            // Se uma nova imagem foi enviada, atualiza o caminho da imagem e os outros campos
            // Removido 'usuario_id' da cláusula WHERE para permitir que qualquer admin edite
            $sql = "UPDATE noticias SET titulo = ?, conteudo = ?, imagem = ?, data_publicacao = NOW() WHERE id = ?";
            $stmt = $conexao->prepare($sql);
            if ($stmt === false) {
                die('Erro na preparação da consulta de atualização (com imagem): ' . $conexao->error);
            }
            $stmt->bind_param("sssi", $titulo, $conteudo, $imagem_path, $post_id);
        } else {
            // Se nenhuma nova imagem foi enviada, atualiza apenas título e conteúdo
            // Removido 'usuario_id' da cláusula WHERE para permitir que qualquer admin edite
            $sql = "UPDATE noticias SET titulo = ?, conteudo = ?, data_publicacao = NOW() WHERE id = ?";
            $stmt = $conexao->prepare($sql);
            if ($stmt === false) {
                die('Erro na preparação da consulta de atualização (sem imagem): ' . $conexao->error);
            }
            $stmt->bind_param("ssi", $titulo, $conteudo, $post_id);
        }

        if ($stmt->execute()) {
            header("Location: admin_postagens.php?status=editado"); // Redireciona com status de sucesso
            exit();
        } else {
            // Erro ao executar a atualização
            $mensagem_erro = "Erro ao atualizar postagem: " . $stmt->error;
            header("Location: editar_postagem.php?id=" . $post_id . "&erro=" . urlencode($mensagem_erro));
            exit();
        }
    } else {
        // --- Lógica de CRIAÇÃO ---
        // CORREÇÃO: Tabela 'noticias'
        // Incluindo 'autor' e 'data_publicacao'
        if ($imagem_path) {
            $sql = "INSERT INTO noticias (titulo, conteudo, imagem, autor, data_publicacao) VALUES (?, ?, ?, ?, NOW())";
            $stmt = $conexao->prepare($sql);
            if ($stmt === false) {
                die('Erro na preparação da consulta de criação (com imagem): ' . $conexao->error);
            }
            $stmt->bind_param("ssss", $titulo, $conteudo, $imagem_path, $nome_usuario_logado);
        } else {
            $sql = "INSERT INTO noticias (titulo, conteudo, autor, data_publicacao) VALUES (?, ?, ?, NOW())";
            $stmt = $conexao->prepare($sql);
            if ($stmt === false) {
                die('Erro na preparação da consulta de criação (sem imagem): ' . $conexao->error);
            }
            $stmt->bind_param("sss", $titulo, $conteudo, $nome_usuario_logado);
        }


        if ($stmt->execute()) {
            header("Location: admin_postagens.php?status=criado"); // Redireciona com status de sucesso
            exit();
        } else {
            // Erro ao executar a criação
            $mensagem_erro = "Erro ao criar postagem: " . $stmt->error;
            header("Location: criar_postagem.php?erro=" . urlencode($mensagem_erro));
            exit();
        }
    }

    $stmt->close(); // Fecha o statement após a execução
} else {
    // Se a requisição não foi POST, redireciona para a página de gerenciamento
    header("Location: admin_postagens.php?status=erro&mensagem_erro=" . urlencode("Requisição inválida."));
    exit();
}

// --- FINAL: Fecha a conexão com o banco de dados ---
// Esta deve ser a ÚNICA ocorrência de $conexao->close(); no arquivo salvar_postagem.php
if (isset($conexao) && $conexao) {
    $conexao->close();
}
?>