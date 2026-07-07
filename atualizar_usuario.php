<?php
session_start();
include("conexao.php");

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

$id = $_SESSION['usuario_id'];
$nome = $_POST['nome'];
$email = $_POST['email'];
$senha = $_POST['senha'];

if (!empty($senha)) {
    $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
    $sql = "UPDATE usuarios SET nome = '$nome', email = '$email', senha = '$senha_hash' WHERE id = $id";
} else {
    $sql = "UPDATE usuarios SET nome = '$nome', email = '$email' WHERE id = $id";
}

if (mysqli_query($conexao, $sql)) {
    header("Location: perfil.php");
    exit();
} else {
    echo "Erro ao atualizar: " . mysqli_error($conexao);
}
?>
