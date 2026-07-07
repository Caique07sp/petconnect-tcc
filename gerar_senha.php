<?php
$senha_texto_claro = "SenhaForte"; // Troque por uma senha forte
$senha_hash = password_hash($senha_texto_claro, PASSWORD_DEFAULT);
echo "Senha HASH para o banco: " . $senha_hash;
?>