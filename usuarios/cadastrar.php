<?php

require_once "../config/protecao.php";
protegerPagina(2);

require_once "../config/conexao.php";

$mensagem = "";
$nome = "";
$email = "";
$perfilSelecionado = "";
$setorSelecionado = "";

$csrfToken = gerarTokenCsrf();

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $tokenRecebido =
        $_POST["csrf_token"] ?? "";

    if (
        !validarTokenCsrf($tokenRecebido)
    ) {

        $mensagem =
            "Sessão de segurança inválida. Recarregue a página e tente novamente.";

    } else {

        $nome =
            trim(
                $_POST["nome"] ?? ""
            );

        $email =
            strtolower(
                trim(
                    $_POST["email"] ?? ""
                )
            );

        $senha =
            $_POST["senha"] ?? "";

        $perfilSelecionado =
            $_POST["perfil_id"] ?? "";

        $setorSelecionado =
            $_POST["setor_id"] ?? "";

        if (
            $nome === "" ||
            !filter_var(
                $email,
                FILTER_VALIDATE_EMAIL
            ) ||
            $senha === "" ||
            !ctype_digit(
                (string) $perfilSelecionado
            )
        ) {

            $mensagem =
                "Preencha os campos obrigatórios corretamente.";

        } elseif (
            strlen($senha) < 8
        ) {

            $mensagem =
                "A senha deve ter pelo menos 8 caracteres.";

        } else {

            $perfilId =
                (int) $perfilSelecionado;

            $stmt =
                $conexao->prepare(
                    "SELECT nome FROM perfis WHERE id = ?"
                );

            $stmt->bind_param(
                "i",
                $perfilId
            );

            $stmt->execute();

            $perfil =
                $stmt
                    ->get_result()
                    ->fetch_assoc();

            $stmt->close();

            if (!$perfil) {

                $mensagem =
                    "Perfil inválido.";

            } else {

                $setorId = null;

                if (
                    $perfil["nome"] === "Funcionário"
                ) {

                    if (
                        $setorSelecionado === "" ||
                        !ctype_digit(
                            (string) $setorSelecionado
                        )
                    ) {

                        $mensagem =
                            "Selecione um setor para o funcionário.";

                    } else {

                        $setorId =
                            (int) $setorSelecionado;

                        $stmt =
                            $conexao->prepare(
                                "SELECT id FROM setores WHERE id = ?"
                            );

                        $stmt->bind_param(
                            "i",
                            $setorId
                        );

                        $stmt->execute();

                        $setorExiste =
                            $stmt
                                ->get_result()
                                ->num_rows === 1;

                        $stmt->close();

                        if (!$setorExiste) {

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

                if (
                    $mensagem === ""
                ) {

                    $stmt =
                        $conexao->prepare(
                            "SELECT id FROM usuarios WHERE email = ?"
                        );

                    $stmt->bind_param(
                        "s",
                        $email
                    );

                    $stmt->execute();

                    $emailExiste =
                        $stmt
                            ->get_result()
                            ->num_rows > 0;

                    $stmt->close();

                    if ($emailExiste) {

                        $mensagem =
                            "Este e-mail já está cadastrado.";

                    } else {

                        $hash =
                            password_hash(
                                $senha,
                                PASSWORD_DEFAULT
                            );

                        $stmt =
                            $conexao->prepare(
                                "INSERT INTO usuarios
                                (
                                    nome,
                                    email,
                                    senha,
                                    perfil_id,
                                    setor_id,
                                    ativo
                                )
                                VALUES (?, ?, ?, ?, ?, 1)"
                            );

                        $stmt->bind_param(
                            "sssii",
                            $nome,
                            $email,
                            $hash,
                            $perfilId,
                            $setorId
                        );

                        if (
                            $stmt->execute()
                        ) {

                            $mensagem =
                                "Usuário cadastrado com sucesso!";

                            $nome = "";
                            $email = "";
                            $perfilSelecionado = "";
                            $setorSelecionado = "";

                        } else {

                            $mensagem =
                                "Erro ao cadastrar usuário.";
                        }

                        $stmt->close();
                    }
                }
            }
        }
    }
}

$perfis =
    $conexao->query(
        "SELECT id, nome FROM perfis ORDER BY id"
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
        Cadastrar usuário | HelpDesk
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="../css/usuario-cadastrar.css"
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
                class="logo-usuario"
            >

        </a>

        <a
            href="../usuarios/listar.php"
            class="btn btn-outline-light btn-sm"
        >
            ← Voltar
        </a>

    </div>

</nav>

<main class="container cadastro-container">

    <div class="cabecalho-pagina">

        <div>

            <h1>
                Cadastrar usuário
            </h1>

            <p>
                Cadastre um novo funcionário ou integrante da Equipe de TI.
            </p>

        </div>

    </div>

    <?php if ($mensagem !== ""): ?>

        <div
            class="alert
            <?= str_contains(
                $mensagem,
                "sucesso"
            )
                ? "alert-success"
                : "alert-danger" ?>"
        >

            <?= htmlspecialchars(
                $mensagem,
                ENT_QUOTES,
                "UTF-8"
            ) ?>

        </div>

    <?php endif; ?>

    <div class="card cadastro-card">

        <div class="card-body">

            <form
                method="POST"
                action="cadastrar.php"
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
                            Nome completo
                        </label>

                        <input
                            type="text"
                            id="nome"
                            name="nome"
                            class="form-control"
                            maxlength="150"
                            value="<?= htmlspecialchars(
                                $nome,
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                            required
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
                            id="email"
                            name="email"
                            class="form-control"
                            maxlength="150"
                            value="<?= htmlspecialchars(
                                $email,
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                            required
                        >

                    </div>

                    <div class="col-md-6">

                        <label
                            for="perfil"
                            class="form-label"
                        >
                            Perfil
                        </label>

                        <select
                            id="perfil"
                            name="perfil_id"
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
                                    value="<?= $perfil["id"] ?>"
                                    <?= (
                                        (string) $perfilSelecionado ===
                                        (string) $perfil["id"]
                                    )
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
                        id="campoSetor"
                    >

                        <label
                            for="setor"
                            class="form-label"
                        >
                            Setor
                        </label>

                        <select
                            id="setor"
                            name="setor_id"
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
                                    value="<?= $setor["id"] ?>"
                                    <?= (
                                        (string) $setorSelecionado ===
                                        (string) $setor["id"]
                                    )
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

                    </div>

                    <div class="col-md-6">

                        <label
                            for="senha"
                            class="form-label"
                        >
                            Senha provisória
                        </label>

                        <div class="campo-senha">

                            <input
                                type="password"
                                id="senha"
                                name="senha"
                                class="form-control"
                                minlength="8"
                                required
                            >

                            <button
                                type="button"
                                id="alternarSenha"
                                class="btn btn-outline-secondary"
                            >
                                Mostrar
                            </button>

                        </div>

                        <div class="form-text">
                            A senha deve possuir pelo menos 8 caracteres.
                        </div>

                    </div>

                </div>

                <div class="acoes-formulario">

                    <a
                        href="../usuarios/listar.php"
                        class="btn btn-outline-secondary"
                    >
                        Cancelar
                    </a>

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Cadastrar usuário
                    </button>

                </div>

            </form>

        </div>

    </div>

</main>

<script src="../js/usuario-cadastrar.js"></script>

</body>

</html>