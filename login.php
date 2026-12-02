<?php

session_start();

require_once "config/conexao.php";

$erro = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email =
        strtolower(
            trim($_POST["email"] ?? "")
        );

    $senha =
        $_POST["senha"] ?? "";

    $sql = "
        SELECT
            id,
            nome,
            email,
            senha,
            perfil_id,
            setor_id
        FROM usuarios
        WHERE email = ?
          AND ativo = 1
        LIMIT 1
    ";

    $stmt =
        $conexao->prepare($sql);

    $stmt->bind_param(
        "s",
        $email
    );

    $stmt->execute();

    $resultado =
        $stmt->get_result();

    if ($resultado->num_rows === 1) {

        $usuario =
            $resultado->fetch_assoc();

        if (
            password_verify(
                $senha,
                $usuario["senha"]
            )
        ) {

            session_regenerate_id(true);

            $_SESSION["usuario_id"] =
                $usuario["id"];

            $_SESSION["nome"] =
                $usuario["nome"];

            $_SESSION["perfil_id"] =
                $usuario["perfil_id"];

            $_SESSION["setor_id"] =
                $usuario["setor_id"];

            if (
                $usuario["perfil_id"] == 1
            ) {

                header(
                    "Location: dashboard/funcionario.php"
                );

                exit;
            }

            if (
                $usuario["perfil_id"] == 2
            ) {

                header(
                    "Location: dashboard/ti.php"
                );

                exit;
            }

            $erro =
                "Perfil de usuário inválido.";

        } else {

            $erro =
                "E-mail ou senha incorretos.";
        }

    } else {

        $erro =
            "E-mail ou senha incorretos.";
    }

    $stmt->close();
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        HelpDesk | Login
    </title>

    <link
        rel="stylesheet"
        href="css/login.css"
    >

</head>

<body>

<main class="login-container">

    <section class="login-card">

        <div class="login-logo">

            <img
                src="assets/img/logo-helpdesk.jpg"
                alt="Chamados TI - Suporte Técnico"
                class="logo-login"
            >

        </div>

        <div class="login-header">

            <h1>
                HelpDesk
            </h1>

            <p class="subtitulo">
                Acesse sua conta
            </p>

        </div>

        <?php if ($erro !== ""): ?>

            <div class="erro">

                <?= htmlspecialchars(
                    $erro,
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>

            </div>

        <?php endif; ?>

        <form
            action="login.php"
            method="POST"
        >

            <div class="campo-login">

                <label
                    for="email"
                >
                    E-mail
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Digite seu e-mail"
                    autocomplete="username"
                    required
                >

            </div>

            <div class="campo-login">

                <label
                    for="senha"
                >
                    Senha
                </label>

                <input
                    type="password"
                    id="senha"
                    name="senha"
                    placeholder="Digite sua senha"
                    autocomplete="current-password"
                    required
                >

            </div>

            <button
                type="submit"
                name="entrar"
            >
                Entrar
            </button>

        </form>

    </section>

</main>

</body>
</html>