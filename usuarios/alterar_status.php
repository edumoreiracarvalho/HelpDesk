<?php

require_once "../config/protecao.php";
protegerPagina(2);

require_once "../config/conexao.php";

function escapar($valor): string
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        "UTF-8"
    );
}

$id = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

if (!$id || $id <= 0) {
    header("Location: listar.php");
    exit;
}

if (
    (int) $id ===
    (int) $_SESSION["usuario_id"]
) {
    header(
        "Location: listar.php?erro=proprio_usuario"
    );
    exit;
}

$stmt = $conexao->prepare("
    SELECT
        u.id,
        u.nome,
        u.ativo,
        u.perfil_id,
        p.nome AS perfil
    FROM usuarios u
    INNER JOIN perfis p
        ON p.id = u.perfil_id
    WHERE u.id = ?
");

$stmt->bind_param(
    "i",
    $id
);

$stmt->execute();

$usuario =
    $stmt->get_result()->fetch_assoc();

$stmt->close();

if (!$usuario) {
    header("Location: listar.php");
    exit;
}

$csrfToken = gerarTokenCsrf();

$erro = "";

$tecnicos = [];

$chamadosAtivos = 0;

if (
    (int) $usuario["ativo"] === 1 &&
    (int) $usuario["perfil_id"] === 2
) {

    $stmt = $conexao->prepare("
        SELECT COUNT(*) AS total
        FROM chamados
        WHERE responsavel_id = ?
          AND status IN (
              'Em andamento',
              'Esperando confirmação'
          )
    ");

    $stmt->bind_param(
        "i",
        $id
    );

    $stmt->execute();

    $chamadosAtivos =
        (int) $stmt
            ->get_result()
            ->fetch_assoc()["total"];

    $stmt->close();

    $stmt = $conexao->prepare("
        SELECT
            id,
            nome
        FROM usuarios
        WHERE perfil_id = 2
          AND ativo = 1
          AND id <> ?
        ORDER BY nome
    ");

    $stmt->bind_param(
        "i",
        $id
    );

    $stmt->execute();

    $resultadoTecnicos =
        $stmt->get_result();

    while (
        $tecnico =
            $resultadoTecnicos->fetch_assoc()
    ) {

        $tecnicos[] =
            $tecnico;
    }

    $stmt->close();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $tokenRecebido =
        $_POST["csrf_token"] ?? "";

    if (!validarTokenCsrf($tokenRecebido)) {

        $erro =
            "Sessão de segurança inválida. Recarregue a página e tente novamente.";

    } elseif (
        (int) $usuario["ativo"] === 0
    ) {

        $stmt = $conexao->prepare("
            UPDATE usuarios
            SET ativo = 1
            WHERE id = ?
              AND ativo = 0
        ");

        $stmt->bind_param(
            "i",
            $id
        );

        $stmt->execute();

        if (
            $stmt->affected_rows === 1
        ) {
            header(
                "Location: listar.php?sucesso=ativado"
            );
            exit;
        }

        $erro =
            "Não foi possível reativar a conta. Atualize a página.";

        $stmt->close();

    } else {

        $destinoId =
            filter_input(
                INPUT_POST,
                "tecnico_destino",
                FILTER_VALIDATE_INT
            );

        try {

            $conexao->begin_transaction();

            $stmt = $conexao->prepare("
                SELECT
                    ativo,
                    perfil_id
                FROM usuarios
                WHERE id = ?
                FOR UPDATE
            ");

            $stmt->bind_param(
                "i",
                $id
            );

            $stmt->execute();

            $usuarioAtual =
                $stmt
                    ->get_result()
                    ->fetch_assoc();

            $stmt->close();

            if (
                !$usuarioAtual ||
                (int) $usuarioAtual["ativo"] !== 1
            ) {

                throw new Exception(
                    "A conta já foi alterada. Atualize a página."
                );
            }

            $idsChamados = [];

            if (
                (int) $usuarioAtual["perfil_id"] === 2
            ) {

                $stmt = $conexao->prepare("
                    SELECT
                        id
                    FROM chamados
                    WHERE responsavel_id = ?
                      AND status IN (
                          'Em andamento',
                          'Esperando confirmação'
                      )
                    FOR UPDATE
                ");

                $stmt->bind_param(
                    "i",
                    $id
                );

                $stmt->execute();

                $resultadoChamados =
                    $stmt->get_result();

                while (
                    $chamado =
                        $resultadoChamados->fetch_assoc()
                ) {

                    $idsChamados[] =
                        (int) $chamado["id"];
                }

                $stmt->close();
            }

            if (
                count($idsChamados) > 0
            ) {

                if (
                    !$destinoId ||
                    (int) $destinoId === (int) $id
                ) {

                    throw new Exception(
                        "Selecione um técnico válido para receber os chamados."
                    );
                }

                $stmt = $conexao->prepare("
                    SELECT
                        id
                    FROM usuarios
                    WHERE id = ?
                      AND perfil_id = 2
                      AND ativo = 1
                    FOR UPDATE
                ");

                $stmt->bind_param(
                    "i",
                    $destinoId
                );

                $stmt->execute();

                if (
                    !$stmt
                        ->get_result()
                        ->fetch_assoc()
                ) {

                    throw new Exception(
                        "O técnico escolhido não está mais disponível."
                    );
                }

                $stmt->close();

                foreach (
                    $idsChamados as $chamadoId
                ) {

                    $stmt = $conexao->prepare("
                        UPDATE chamados
                        SET responsavel_id = ?
                        WHERE id = ?
                          AND responsavel_id = ?
                    ");

                    $stmt->bind_param(
                        "iii",
                        $destinoId,
                        $chamadoId,
                        $id
                    );

                    $stmt->execute();

                    if (
                        $stmt->affected_rows !== 1
                    ) {

                        throw new Exception(
                            "Um chamado mudou durante a operação. Nenhuma alteração foi aplicada."
                        );
                    }

                    $stmt->close();

                    $stmt = $conexao->prepare("
                        DELETE FROM chamados_tecnicos
                        WHERE chamado_id = ?
                          AND tecnico_id = ?
                          AND funcao = 'Responsável'
                    ");

                    $stmt->bind_param(
                        "ii",
                        $chamadoId,
                        $id
                    );

                    $stmt->execute();

                    $stmt->close();

                    $stmt = $conexao->prepare("
                        SELECT
                            id
                        FROM chamados_tecnicos
                        WHERE chamado_id = ?
                          AND tecnico_id = ?
                    ");

                    $stmt->bind_param(
                        "ii",
                        $chamadoId,
                        $destinoId
                    );

                    $stmt->execute();

                    $vinculo =
                        $stmt
                            ->get_result()
                            ->fetch_assoc();

                    $stmt->close();

                    if ($vinculo) {

                        $stmt = $conexao->prepare("
                            UPDATE chamados_tecnicos
                            SET funcao = 'Responsável'
                            WHERE chamado_id = ?
                              AND tecnico_id = ?
                        ");

                        $stmt->bind_param(
                            "ii",
                            $chamadoId,
                            $destinoId
                        );

                        $stmt->execute();

                        $stmt->close();

                    } else {

                        $stmt = $conexao->prepare("
                            INSERT INTO chamados_tecnicos
                            (
                                chamado_id,
                                tecnico_id,
                                funcao
                            )
                            VALUES (
                                ?,
                                ?,
                                'Responsável'
                            )
                        ");

                        $stmt->bind_param(
                            "ii",
                            $chamadoId,
                            $destinoId
                        );

                        $stmt->execute();

                        $stmt->close();
                    }

                    $atorId =
                        (int) $_SESSION["usuario_id"];

                    $detalhes =
                        "Transferência por desativação de usuário. " .
                        "Responsável anterior ID: " .
                        $id .
                        ". Novo responsável ID: " .
                        $destinoId .
                        ".";

                    $stmt = $conexao->prepare("
                        INSERT INTO historico_chamados
                        (
                            chamado_id,
                            usuario_id,
                            acao,
                            detalhes
                        )
                        VALUES (
                            ?,
                            ?,
                            'Transferência de responsável',
                            ?
                        )
                    ");

                    $stmt->bind_param(
                        "iis",
                        $chamadoId,
                        $atorId,
                        $detalhes
                    );

                    $stmt->execute();

                    $stmt->close();
                }
            }

            $stmt = $conexao->prepare("
                UPDATE usuarios
                SET ativo = 0
                WHERE id = ?
                  AND ativo = 1
            ");

            $stmt->bind_param(
                "i",
                $id
            );

            $stmt->execute();

            if (
                $stmt->affected_rows !== 1
            ) {

                throw new Exception(
                    "Não foi possível desativar a conta."
                );
            }

            $stmt->close();

            $conexao->commit();

            header(
                "Location: listar.php?sucesso=desativado"
            );

            exit;

        } catch (Throwable $e) {

            $conexao->rollback();

            $erro =
                "Não foi possível concluir a operação: " .
                $e->getMessage();
        }
    }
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
        Alterar status do usuário - HelpDesk
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="../css/usuario-status.css"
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
                class="logo-usuario-status"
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

<main class="container status-container">

    <div class="cabecalho-pagina">

        <h1>
            Alterar status do usuário
        </h1>

        <p>
            Gerencie a ativação ou desativação da conta selecionada.
        </p>

    </div>

    <div class="card status-card">

        <div class="card-body">

            <div class="usuario-detalhes">

                <span class="detalhes-label">
                    Usuário
                </span>

                <strong>
                    <?= escapar(
                        $usuario["nome"]
                    ) ?>
                </strong>

                <span class="perfil-info">
                    <?= escapar(
                        $usuario["perfil"]
                    ) ?>
                </span>

            </div>

            <?php if ($erro !== ""): ?>

                <div class="alert alert-danger">

                    <?= escapar($erro) ?>

                </div>

            <?php endif; ?>

            <?php if (
                (int) $usuario["ativo"] === 0
            ): ?>

                <div class="status-info inativo">

                    <span class="status-badge">
                        Inativo
                    </span>

                    <p>
                        Esta conta está inativa.
                        Deseja reativá-la?
                    </p>

                </div>

                <form method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(
                            $csrfToken,
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>"
                    >

                    <div class="acoes-formulario">

                        <button
                            class="btn btn-success"
                            type="submit"
                        >
                            Reativar usuário
                        </button>

                        <a
                            href="listar.php"
                            class="btn btn-outline-secondary"
                        >
                            Cancelar
                        </a>

                    </div>

                </form>

            <?php else: ?>

                <?php if (
                    (int) $usuario["perfil_id"] === 2 &&
                    $chamadosAtivos > 0
                ): ?>

                    <div class="status-info alerta">

                        <span class="status-badge">
                            Atenção
                        </span>

                        <p>

                            Este técnico possui
                            <strong>
                                <?= $chamadosAtivos ?>
                            </strong>
                            chamado(s) ativo(s) como responsável principal.

                        </p>

                        <p>
                            Escolha outro técnico para receber esses chamados.
                        </p>

                    </div>

                <?php else: ?>

                    <div class="status-info ativo">

                        <span class="status-badge">
                            Ativo
                        </span>

                        <p>
                            Deseja desativar esta conta?
                        </p>

                    </div>

                <?php endif; ?>

                <form method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(
                            $csrfToken,
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>"
                    >

                    <?php if (
                        (int) $usuario["perfil_id"] === 2 &&
                        $chamadosAtivos > 0
                    ): ?>

                        <div class="campo-destino">

                            <label
                                for="tecnico_destino"
                                class="form-label"
                            >
                                Técnico que receberá os chamados
                            </label>

                            <select
                                name="tecnico_destino"
                                id="tecnico_destino"
                                class="form-select"
                                required
                            >

                                <option value="">
                                    Selecione um técnico
                                </option>

                                <?php foreach (
                                    $tecnicos
                                    as $tecnico
                                ): ?>

                                    <option
                                        value="<?= (int) $tecnico["id"] ?>"
                                    >
                                        <?= escapar(
                                            $tecnico["nome"]
                                        ) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <?php if (
                            count($tecnicos) === 0
                        ): ?>

                            <div class="alert alert-danger">

                                Não há outro técnico ativo disponível
                                para receber os chamados.

                            </div>

                        <?php endif; ?>

                    <?php endif; ?>

                    <div class="acoes-formulario">

                        <button
                            class="btn btn-danger"
                            type="submit"
                            <?= (
                                (int) $usuario["perfil_id"] === 2 &&
                                $chamadosAtivos > 0 &&
                                count($tecnicos) === 0
                            ) ? "disabled" : "" ?>
                        >
                            Desativar usuário
                        </button>

                        <a
                            href="listar.php"
                            class="btn btn-outline-secondary"
                        >
                            Cancelar
                        </a>

                    </div>

                </form>

            <?php endif; ?>

        </div>

    </div>

</main>

<script src="../js/usuario-status.js"></script>

</body>
</html>