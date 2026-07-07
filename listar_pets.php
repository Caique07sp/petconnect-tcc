<?php
include 'conexao.php';

$cidade = "";

if (isset($_GET['cidade'])) {
    $cidade = mysqli_real_escape_string($conexao, $_GET['cidade']);
    $query = "SELECT * FROM pets WHERE cidade LIKE '%$cidade%'";
} else {
    $query = "SELECT * FROM pets";
}

$resultado = mysqli_query($conexao, $query);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Pets para Adoção</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h2>Buscar Pets</h2>
    <form method="GET" action="listar_pets.php">
        <input type="text" name="cidade" placeholder="Digite a cidade">
        <button type="submit">Buscar</button>
    </form>

    <h2>Lista de Pets</h2>
    <?php while ($pet = mysqli_fetch_assoc($resultado)) { ?>
        <div>
            <h3><?php echo $pet['nome']; ?> - <?php echo $pet['tipo']; ?></h3>
            <img src="<?php echo $pet['imagem']; ?>" width="200"><br>
            <p><?php echo $pet['descricao']; ?></p>
            <p>Cidade: <?php echo $pet['cidade']; ?></p>
            <p>Status: <?php echo $pet['status']; ?></p>
        </div>
        <hr>
    <?php } ?>
</body>
</html>
