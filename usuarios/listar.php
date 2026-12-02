<?php

require_once "../config/protecao.php";
protegerPagina(2);

require_once "../config/conexao.php";

$mensagem = "";
$tipoMensagem = "success";

if (isset($_GET["sucesso"])) {

    if ($_GET["sucesso"] === "editado") {
        $mensagem = "Usuário atualizado com sucesso!";
    } elseif ($_GET["sucesso"] === "desativado") {
        $mensagem = "Usuário desativado com sucesso!";
    } elseif ($_GET["sucesso"] === "ativado") {
        $mensagem = "Usuário reativado com sucesso!";
    }
}

if (
    isset($_GET["erro"]) &&
    $_GET["erro"] === "proprio_usuario"
) {

    $mensagem =
        "Você não pode alterar o status da sua própria conta.";

    $tipoMensagem = "warning";
}

$busca =
    trim($_GET["busca"] ?? "");

$perfilFiltro =
    $_GET["perfil"] ?? "";

$setorFiltro =
    $_GET["setor"] ?? "";

$sql = "
    SELECT
        u.id,
        u.nome,
        u.email,
        u.ativo,
        p.nome AS perfil,
        s.nome AS setor
    FROM usuarios u
    INNER JOIN perfis p
        ON p.id = u.perfil_id
    LEFT JOIN setores s
        ON s.id = u.setor_id
    WHERE 1 = 1
";

$params = [];
$tipos = "";

if ($busca !== "") {

    $sql .= "
        AND (
            u.nome LIKE ?
            OR u.email LIKE ?
        )
    ";

    $termo =
        "%" . $busca . "%";

    $params[] =
        $termo;

    $params[] =
        $termo;

    $tipos .=
        "ss";
}

if (
    $perfilFiltro !== "" &&
    ctype_digit($perfilFiltro)
) {

    $sql .=
        " AND u.perfil_id = ?";

    $params[] =
        (int) $perfilFiltro;

    $tipos .=
        "i";
}

if ($setorFiltro === "sem_setor") {

    $sql .=
        " AND u.setor_id IS NULL";

} elseif (
    $setorFiltro !== "" &&
    ctype_digit($setorFiltro)
) {

    $sql .=
        " AND u.setor_id = ?";

    $params[] =
        (int) $setorFiltro;

    $tipos .=
        "i";
}

$sql .=
    " ORDER BY u.nome ASC";

$stmt =
    $conexao->prepare($sql);

if (!empty($params)) {

    $stmt->bind_param(
        $tipos,
        ...$params
    );
}

$stmt->execute();

$resultado =
    $stmt->get_result();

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
        Usuários cadastrados - HelpDesk
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="../css/usuario-listar.css"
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
                class="logo-usuario-listar"
            >

        </a>

        <a
            href="../dashboard/ti.php"
            class="btn btn-outline-light btn-sm"
        >
            ← Painel TI
        </a>

    </div>

</nav>

<main class="container usuarios-container">

    <div class="cabecalho-pagina">

        <div>

            <h1>
                Usuários cadastrados
            </h1>

            <p>
                Consulte, filtre, edite e gerencie os usuários do sistema.
            </p>

        </div>

        <a
            href="cadastrar.php"
            class="btn btn-primary"
        >
            + Cadastrar usuário
        </a>

    </div>

    <?php if ($mensagem !== ""): ?>

        <div
            class="alert alert-<?= htmlspecialchars(
                $tipoMensagem,
                ENT_QUOTES,
                "UTF-8"
            ) ?> alert-dismissible fade show"
            role="alert"
        >

            <?= htmlspecialchars(
                $mensagem,
                ENT_QUOTES,
                "UTF-8"
            ) ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Fechar"
            ></button>

        </div>

    <?php endif; ?>

    <form
        method="GET"
        action="listar.php"
        class="card filtros-card"
    >

        <div class="card-body">

            <div class="row g-3">

                <div class="col-md-4">

                    <label
                        for="busca"
                        class="form-label"
                    >
                        Nome ou e-mail
                    </label>

                    <input
                        type="text"
                        name="busca"
                        id="busca"
                        class="form-control"
                        placeholder="Digite para pesquisar..."
                        value="<?= htmlspecialchars(
                            $busca,
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>"
                    >

                </div>

                <div class="col-md-3">

                    <label
                        for="perfil"
                        class="form-label"
                    >
                        Perfil
                    </label>

                    <select
                        name="perfil"
                        id="perfil"
                        class="form-select"
                    >

                        <option value="">
                            Todos os perfis
                        </option>

                        <?php while (
                            $perfil =
                                $perfis->fetch_assoc()
                        ): ?>

                            <option
                                value="<?= (int) $perfil["id"] ?>"
                                <?= $perfilFiltro ==
                                    $perfil["id"]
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

                <div class="col-md-3">

                    <label
                        for="setor"
                        class="form-label"
                    >
                        Setor
                    </label>

                    <select
                        name="setor"
                        id="setor"
                        class="form-select"
                    >

                        <option value="">
                            Todos os setores
                        </option>

                        <option
                            value="sem_setor"
                            <?= $setorFiltro === "sem_setor"
                                ? "selected"
                                : "" ?>
                        >
                            Sem setor
                        </option>

                        <?php while (
                            $setor =
                                $setores->fetch_assoc()
                        ): ?>

                            <option
                                value="<?= (int) $setor["id"] ?>"
                                <?= $setorFiltro ==
                                    $setor["id"]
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

                <div class="col-md-2 d-flex align-items-end">

                    <button
                        type="submit"
                        class="btn btn-primary w-100"
                    >
                        Filtrar
                    </button>

                </div>

            </div>

            <div class="filtros-acoes">

                <a
                    href="listar.php"
                    class="btn btn-outline-secondary btn-sm"
                >
                    Limpar filtros
                </a>

            </div>

        </div>

    </form>

    <div class="card tabela-card">

        <div class="tabela-topo">

            <div>

                <strong>
                    Usuários
                </strong>

                <span>
                    <?= $resultado->num_rows ?>
                    encontrados
                </span>

            </div>

        </div>

        <div class="table-responsive">

            <table class="table align-middle mb-0">

                <thead>

                    <tr>

                        <th>
                            ID
                        </th>

                        <th>
                            Nome
                        </th>

                        <th>
                            E-mail
                        </th>

                        <th>
                            Perfil
                        </th>

                        <th>
                            Setor
                        </th>

                        <th>
                            Status
                        </th>

                        <th>
                            Ações
                        </th>

                    </tr>

                </thead>

                <tbody>

                    <?php if (
                        $resultado->num_rows > 0
                    ): ?>

                        <?php while (
                            $usuario =
                                $resultado->fetch_assoc()
                        ): ?>

                            <tr>

                                <td>
                                    #<?= (int) $usuario["id"] ?>
                                </td>

                                <td>

                                    <div class="usuario-nome">

                                        <?= htmlspecialchars(
                                            $usuario["nome"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>

                                    </div>

                                </td>

                                <td>

                                    <span class="usuario-email">

                                        <?= htmlspecialchars(
                                            $usuario["email"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>

                                    </span>

                                </td>

                                <td>

                                    <span class="perfil-badge">

                                        <?= htmlspecialchars(
                                            $usuario["perfil"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>

                                    </span>

                                </td>

                                <td>

                                    <?= htmlspecialchars(
                                        $usuario["setor"] ??
                                        "Sem setor",
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>

                                </td>

                                <td>

                                    <?php if (
                                        (int) $usuario["ativo"] === 1
                                    ): ?>

                                        <span class="status-badge ativo">
                                            Ativo
                                        </span>

                                    <?php else: ?>

                                        <span class="status-badge inativo">
                                            Inativo
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <div class="acoes-usuario">

                                        <a
                                            href="editar.php?id=<?= (int) $usuario["id"] ?>"
                                            class="btn btn-sm btn-outline-primary"
                                        >
                                            Editar
                                        </a>

                                        <a
                                            href="alterar_status.php?id=<?= (int) $usuario["id"] ?>"
                                            class="btn btn-sm <?= (int) $usuario["ativo"] === 1
                                                ? "btn-outline-danger"
                                                : "btn-outline-success" ?>"
                                        >

                                            <?= (int) $usuario["ativo"] === 1
                                                ? "Desativar"
                                                : "Ativar" ?>

                                        </a>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td
                                colspan="7"
                                class="sem-resultados"
                            >
                                Nenhum usuário encontrado.
                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</main>

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"
></script>

<script src="../js/usuario-listar.js"></script>

</body>
</html>