<?php
session_start();
// Habilita a exibição de erros para depuração. REMOVA EM PRODUÇÃO!
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}

require 'conexao.php'; // Inclui sua conexão com o banco de dados ($conexao)

$user_id = $_SESSION['id'];

// Pega os dados do formulário (usando o operador de coalescência null ?? para evitar avisos)
$nome = $_POST['nome'] ?? '';
$email = $_POST['email'] ?? '';
$cidade = $_POST['cidade'] ?? '';
$senha = $_POST['senha'] ?? '';
$descricao = $_POST['descricao'] ?? ''; // Adicionado: para receber o campo de descrição

// Validação básica
if (empty($nome) || empty($email) || empty($cidade)) {
    $_SESSION['erro'] = 'Nome, e-mail e cidade são obrigatórios.';
    header("Location: editar_perfil.php");
    exit();
}

// Prepara para buscar a foto atual para o caso de precisar apagar a antiga
$sql_get_current_foto = "SELECT foto FROM usuarios WHERE id = ?";
$stmt_get_foto = $conexao->prepare($sql_get_current_foto);
$stmt_get_foto->bind_param("i", $user_id);
$stmt_get_foto->execute();
$result_get_foto = $stmt_get_foto->get_result();
$current_foto_row = $result_get_foto->fetch_assoc();
$current_foto_path = $current_foto_row['foto'] ?? ''; // Caminho da foto atual no DB

// Tratar upload da foto/avatar
$foto_path_to_save = $current_foto_path; // Mantém o caminho atual por padrão

if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
    $arquivo_tmp = $_FILES['avatar']['tmp_name'];
    $arquivo_nome = $_FILES['avatar']['name'];
    $extensao = strtolower(pathinfo($arquivo_nome, PATHINFO_EXTENSION));
    $extensoes_validas = ['jpg', 'jpeg', 'png', 'gif'];

    // Define o diretório de uploads
    $diretorio_uploads = "uploads/";
    // Cria a pasta se não existir
    if (!is_dir($diretorio_uploads)) {
        mkdir($diretorio_uploads, 0777, true); // Permissões 0777 podem ser um risco de segurança em produção
    }

    if (!in_array($extensao, $extensoes_validas)) {
        $_SESSION['erro'] = "Formato de imagem inválido. Use jpg, jpeg, png ou gif.";
        header("Location: editar_perfil.php");
        exit();
    } else {
        // Gera um nome único para o arquivo, combinando o ID do usuário e um hash para evitar cache
        $novo_nome_arquivo = "perfil_{$user_id}_" . uniqid() . "." . $extensao;
        $destino = $diretorio_uploads . $novo_nome_arquivo; // Ex: "uploads/perfil_1_66580f1b3e8e2.png"

        if (move_uploaded_file($arquivo_tmp, $destino)) {
            // Apaga a foto antiga se existir e não for a padrão (se você tiver uma foto padrão)
            if (!empty($current_foto_path) && file_exists($current_foto_path) && strpos($current_foto_path, 'placeholder') === false) {
                 // Verifique se o caminho da foto antiga não é o placeholder antes de tentar excluir
                unlink($current_foto_path);
            }
            $foto_path_to_save = $destino; // Este é o caminho completo a ser salvo no DB
        } else {
            $_SESSION['erro'] = "Erro ao enviar a imagem.";
            header("Location: editar_perfil.php");
            exit();
        }
    }
}

// Prepara a query para atualizar os dados básicos e o caminho da foto
$sql_update = "UPDATE usuarios SET nome = ?, email = ?, cidade = ?, descricao = ?, foto = ? WHERE id = ?";
$stmt_update = $conexao->prepare($sql_update);
// Bind os parâmetros (nome, email, cidade, descricao, foto_path_to_save, user_id)
$stmt_update->bind_param("sssssi", $nome, $email, $cidade, $descricao, $foto_path_to_save, $user_id);

if (!$stmt_update->execute()) {
    $_SESSION['erro'] = "Erro ao atualizar perfil: " . $stmt_update->error;
    header("Location: editar_perfil.php");
    exit();
}

// Se enviou senha nova, atualiza também (com hash)
if (!empty($senha)) {
    $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
    $sql_senha = "UPDATE usuarios SET senha = ? WHERE id = ?";
    $stmt_senha = $conexao->prepare($sql_senha); // Use $conexao
    $stmt_senha->bind_param("si", $senha_hash, $user_id);
    if (!$stmt_senha->execute()) {
        $_SESSION['erro'] = "Erro ao atualizar senha: " . $stmt_senha->error;
        header("Location: editar_perfil.php");
        exit();
    }
}

// Se tudo deu certo
$_SESSION['sucesso'] = "Perfil atualizado com sucesso!";
header("Location: perfil.php"); // Redireciona para a página de perfil após a atualização
exit;
?>