<?php

require_once "../config/protecao.php";
protegerPagina(2);

require_once "../config/conexao.php";

$mensagem = "";
$tipoMensagem = "danger";

$csrfToken = gerarTokenCsrf();

$id = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

if (!$id) {
    header("Location: listar.php");
    exit;
}

$stmt = $conexao->prepare("
    SELECT
        id,
        nome,
        email,
        perfil_id,
        setor_id
    FROM usuarios
    WHERE id = ?
");

$stmt->bind_param(
    "i",
    $id
);

$stmt->execute();

$usuario =
    $stmt->get_result()->fetch_assoc();

if (!$usuario) {
    header("Location: listar.php");
    exit;
}

$nome =
    $usuario["nome"];

$email =
    $usuario["email"];

$perfilId =
    $usuario["perfil_id"];

$setorInformado =
    $usuario["setor_id"] ?? "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $tokenRecebido =
        $_POST["csrf_token"] ?? "";

    if (!validarTokenCsrf($tokenRecebido)) {

        $mensagem =
            "Sessão de segurança inválida. Recarregue a página e tente novamente.";

    } else {

        $nome =
            trim($_POST["nome"] ?? "");

        $email =
            strtolower(
                trim($_POST["email"] ?? "")
            );

        $perfilId =
            filter_input(
                INPUT_POST,
                "perfil_id",
                FILTER_VALIDATE_INT
            );

        $setorInformado =
            trim($_POST["setor_id"] ?? "");

        $novaSenha =
            $_POST["nova_senha"] ?? "";

        if (
            $nome === "" ||
            $email === "" ||
            !$perfilId
        ) {

            $mensagem =
                "Preencha todos os campos obrigatórios.";

        } elseif (
            !filter_var(
                $email,
                FILTER_VALIDATE_EMAIL
            )
        ) {

            $mensagem =
                "Informe um e-mail válido.";

        } elseif (
            $novaSenha !== "" &&
            strlen($novaSenha) < 8
        ) {

            $mensagem =
                "A nova senha deve ter pelo menos 8 caracteres.";

        } else {

            $stmtPerfil =
                $conexao->prepare(
                    "SELECT nome FROM perfis WHERE id = ?"
                );

            $stmtPerfil->bind_param(
                "i",
                $perfilId
            );

            $stmtPerfil->execute();

            $perfil =
                $stmtPerfil
                    ->get_result()
                    ->fetch_assoc();

            if (!$perfil) {

                $mensagem =
                    "Perfil inválido.";

            } else {

                $setorId = null;

                if (
                    $perfil["nome"] === "Funcionário"
                ) {

                    if (
                        $setorInformado === "" ||
                        !ctype_digit($setorInformado)
                    ) {

                        $mensagem =
                            "Funcionários precisam ter um setor.";

                    } else {

                        $setorId =
                            (int) $setorInformado;

                        $stmtSetor =
                            $conexao->prepare(
                                "SELECT id FROM setores WHERE id = ?"
                            );

                        $stmtSetor->bind_param(
                            "i",
                            $setorId
                        );

                        $stmtSetor->execute();

                        if (
                            !$stmtSetor
                                ->get_result()
                                ->fetch_assoc()
                        ) {

                            $mensagem =
                                "Setor inválido.";
                        }
                    }

                } elseif (
                    $perfil["nome"] !== "Equipe de TI"
                ) {

                    $mensagem =
                        "Perfil não permitido.";
                }

                if ($mensagem === "") {

                    $stmtEmail =
                        $conexao->prepare(
                            "SELECT id FROM usuarios WHERE email = ? AND id <> ?"
                        );

                    $stmtEmail->bind_param(
                        "si",
                        $email,
                        $id
                    );

                    $stmtEmail->execute();

                    if (
                        $stmtEmail
                            ->get_result()
                            ->fetch_assoc()
                    ) {

                        $mensagem =
                            "Esse e-mail já está cadastrado.";

                    } else {

                        if ($novaSenha !== "") {

                            $senhaHash =
                                password_hash(
                                    $novaSenha,
                                    PASSWORD_DEFAULT
                                );

                            $stmtUpdate =
                                $conexao->prepare("
                                    UPDATE usuarios
                                    SET
                                        nome = ?,
                                        email = ?,
                                        perfil_id = ?,
                                        setor_id = ?,
                                        senha = ?
                                    WHERE id = ?
                                ");

                            $stmtUpdate->bind_param(
                                "ssiisi",
                                $nome,
                                $email,
                                $perfilId,
                                $setorId,
                                $senhaHash,
                                $id
                            );

                        } else {

                            $stmtUpdate =
                                $conexao->prepare("
                                    UPDATE usuarios
                                    SET
                                        nome = ?,
                                        email = ?,
                                        perfil_id = ?,
                                        setor_id = ?
                                    WHERE id = ?
                                ");

                            $stmtUpdate->bind_param(
                                "ssiii",
                                $nome,
                                $email,
                                $perfilId,
                                $setorId,
                                $id
                            );
                        }

                        if ($stmtUpdate->execute()) {

                            header(
                                "Location: listar.php?sucesso=editado"
                            );

                            exit;

                        } else {

                            $mensagem =
                                "Não foi possível atualizar o usuário.";
                        }
                    }
                }
            }
        }
    }

    $usuario["nome"] =
        $nome;

    $usuario["email"] =
        $email;

    $usuario["perfil_id"] =
        $perfilId;

    $usuario["setor_id"] =
        $setorInformado;
}

$perfis =
    $conexao->query(
        "SELECT id, nome FROM perfis ORDER BY nome"
    );

$setores =
    $conexao->query(
        "SELECT id, nome FROM setores ORDER BY nome"
    );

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
        Editar usuário - HelpDesk
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="../css/usuario-editar.css"
    >

</head>

<body>

<nav class="navbar navbar-dark">

    <div class="container">

        <a
            href="../dashboard/ti.php"
            class="navbar-brand"
        >

            <img
                src="../assets/img/logo-helpdesk.jpg"
                alt="Chamados TI - Suporte Técnico"
                class="logo-usuario-editar"
            >

        </a>

        <a
            href="listar.php"
            class="btn btn-outline-light btn-sm"
        >
            ← Voltar
        </a>

    </div>

</nav>

<main class="container editar-container">

    <div class="cabecalho-pagina">

        <div>

            <h1>
                Editar usuário
            </h1>

            <p>
                Altere os dados da conta selecionada.
            </p>

        </div>

    </div>

    <?php if ($mensagem !== ""): ?>

        <div
            class="alert alert-<?= htmlspecialchars(
                $tipoMensagem,
                ENT_QUOTES,
                "UTF-8"
            ) ?>"
            role="alert"
        >

            <?= htmlspecialchars(
                $mensagem,
                ENT_QUOTES,
                "UTF-8"
            ) ?>

        </div>

    <?php endif; ?>

    <div class="card editar-card">

        <div class="card-body">

            <form
                method="POST"
                action="editar.php?id=<?= (int) $id ?>"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(
                        $csrfToken,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>"
                >

                <div class="row g-4">

                    <div class="col-md-6">

                        <label
                            for="nome"
                            class="form-label"
                        >
                            Nome
                        </label>

                        <input
                            type="text"
                            name="nome"
                            id="nome"
                            class="form-control"
                            required
                            value="<?= htmlspecialchars(
                                $usuario["nome"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                        >

                    </div>

                    <div class="col-md-6">

                        <label
                            for="email"
                            class="form-label"
                        >
                            E-mail
                        </label>

                        <input
                            type="email"
                            name="email"
                            id="email"
                            class="form-control"
                            required
                            value="<?= htmlspecialchars(
                                $usuario["email"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                        >

                    </div>

                    <div class="col-md-6">

                        <label
                            for="perfil_id"
                            class="form-label"
                        >
                            Perfil
                        </label>

                        <select
                            name="perfil_id"
                            id="perfil_id"
                            class="form-select"
                            required
                        >

                            <option value="">
                                Selecione o perfil
                            </option>

                            <?php while (
                                $perfil =
                                    $perfis->fetch_assoc()
                            ): ?>

                                <option
                                    value="<?= (int) $perfil["id"] ?>"
                                    <?= (string) $usuario["perfil_id"] ===
                                        (string) $perfil["id"]
                                        ? "selected"
                                        : "" ?>
                                >

                                    <?= htmlspecialchars(
                                        $perfil["nome"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>

                                </option>

                            <?php endwhile; ?>

                        </select>

                    </div>

                    <div
                        class="col-md-6"
                        id="campo-setor"
                    >

                        <label
                            for="setor_id"
                            class="form-label"
                        >
                            Setor
                        </label>

                        <select
                            name="setor_id"
                            id="setor_id"
                            class="form-select"
                        >

                            <option value="">
                                Selecione o setor
                            </option>

                            <?php while (
                                $setor =
                                    $setores->fetch_assoc()
                            ): ?>

                                <option
                                    value="<?= (int) $setor["id"] ?>"
                                    <?= (string) $usuario["setor_id"] ===
                                        (string) $setor["id"]
                                        ? "selected"
                                        : "" ?>
                                >

                                    <?= htmlspecialchars(
                                        $setor["nome"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>

                                </option>

                            <?php endwhile; ?>

                        </select>

                        <div class="form-text">
                            Obrigatório para Funcionários e opcional para Equipe de TI.
                        </div>

                    </div>

                    <div class="col-md-6">

                        <label
                            for="nova_senha"
                            class="form-label"
                        >
                            Redefinir senha
                        </label>

                        <input
                            type="password"
                            name="nova_senha"
                            id="nova_senha"
                            class="form-control"
                            minlength="8"
                            autocomplete="new-password"
                            placeholder="Deixe em branco para manter a senha atual"
                        >

                        <div class="form-text">
                            A nova senha deve ter pelo menos 8 caracteres.
                        </div>

                    </div>

                </div>

                <div class="acoes-formulario">

                    <a
                        href="listar.php"
                        class="btn btn-outline-secondary"
                    >
                        Cancelar
                    </a>

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Salvar alterações
                    </button>

                </div>

            </form>

        </div>

    </div>

</main>

<script src="../js/usuario-editar.js"></script>

</body>

</html>