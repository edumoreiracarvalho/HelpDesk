
<?php

$host = "localhost";
$usuario = "seu_usuario";
$senha = "sua_senha";
$banco = "empresa_alfa_chamados";

$conexao = new mysqli($host, $usuario, $senha, $banco);

if ($conexao->connect_error) {
    die("Erro ao conectar ao banco de dados.");
}

$conexao->set_charset("utf8mb4");
