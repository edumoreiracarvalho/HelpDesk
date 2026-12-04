<?php

require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../config/protecao.php';

protegerPagina(1);

$usuarioId = (int) $_SESSION['usuario_id'];
$nome = $_SESSION['nome'] ?? 'Funcionário';

$sql = "
    SELECT
        c.id,
        c.titulo,
        c.categoria,
        c.prioridade,
        c.status,
        c.criado_em,
        c.atualizado_em,
        r.nome AS responsavel_nome
    FROM chamados c
    LEFT JOIN usuarios r
        ON r.id = c.responsavel_id
    WHERE c.funcionario_id = ?
    ORDER BY
        c.criado_em DESC,
        c.id DESC
";

$stmt = $conexao->prepare($sql);

$stmt->bind_param(
    "i",
    $usuarioId
);

$stmt->execute();

$resultado = $stmt->get_result();

$chamados = [];

while ($chamado = $resultado->fetch_assoc()) {
    $chamados[] = $chamado;
}

$stmt->close();

$totalChamados = count($chamados);

$abertos = 0;
$emAndamento = 0;
$esperandoConfirmacao = 0;
$finalizados = 0;
$cancelados = 0;

foreach ($chamados as $chamado) {

    switch ($chamado['status']) {

        case 'Aberto':
            $abertos++;
            break;

        case 'Em andamento':
            $emAndamento++;
            break;

        case 'Esperando confirmação':
            $esperandoConfirmacao++;
            break;

        case 'Finalizado':
            $finalizados++;
            break;

        case 'Cancelado':
            $cancelados++;
            break;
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
        Painel do Funcionário | HelpDesk
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="../css/dashboard-funcionario.css"
    >

</head>

<body>

<nav class="navbar navbar-dark">

    <div class="container">

        <a
            href="funcionario.php"
            class="navbar-brand"
        >
            <img
                src="../assets/img/logo-helpdesk.jpg"
                alt="Chamados TI - Suporte Técnico"
                class="logo-funcionario"
            >
        </a>

        <div class="d-flex align-items-center gap-3">

            <span class="text-white">

                <?= htmlspecialchars($nome) ?>

            </span>

            <a
                href="../sair.php"
                class="btn btn-outline-light btn-sm"
            >
                Sair
            </a>

        </div>

    </div>

</nav>

<main class="container py-5">

    <div class="cabecalho-funcionario">

        <div>

            <h1>

                Olá, <?= htmlspecialchars($nome) ?>!

            </h1>

            <p>

                Acompanhe suas solicitações de suporte.

            </p>

        </div>

        <a
            href="../chamados/novo.php"
            class="btn btn-primary"
        >
            + Abrir chamado
        </a>

    </div>

    <div class="row g-3 mb-4">

        <div class="col-md-6 col-xl">

            <div class="card-funcionario">

                <div class="card-body">

                    <p class="titulo-card">

                        Total de chamados

                    </p>

                    <h2>

                        <?= $totalChamados ?>

                    </h2>

                </div>

            </div>

        </div>

        <div class="col-md-6 col-xl">

            <div class="card-funcionario card-aberto">

                <div class="card-body">

                    <p class="titulo-card">

                        Abertos

                    </p>

                    <h2>

                        <?= $abertos ?>

                    </h2>

                </div>

            </div>

        </div>

        <div class="col-md-6 col-xl">

            <div class="card-funcionario card-andamento">

                <div class="card-body">

                    <p class="titulo-card">

                        Em andamento

                    </p>

                    <h2>

                        <?= $emAndamento ?>

                    </h2>

                </div>

            </div>

        </div>
        
<div class="col-md-6 col-xl">

    <div class="card-funcionario card-confirmacao">

        <div class="card-body">

            <p class="titulo-card">
                Esperando confirmação
            </p>

            <h2>
                <?= $esperandoConfirmacao ?>
            </h2>

        </div>

    </div>

</div>
        <div class="col-md-6 col-xl">

            <div class="card-funcionario card-finalizado">

                <div class="card-body">

                    <p class="titulo-card">

                        Finalizados

                    </p>

                    <h2>

                        <?= $finalizados ?>

                    </h2>

                </div>

            </div>

        </div>

    </div>

    <div class="card-lista">

        <div class="card-body">

            <div class="cabecalho-lista">

                <div>

                    <h2>

                        Meus chamados

                    </h2>

                    <p>

                        Solicitações abertas por você.

                    </p>

                </div>

            </div>

            <?php if (empty($chamados)): ?>

                <div class="estado-vazio">

                    <h3>

                        Você ainda não possui chamados.

                    </h3>

                    <p>

                        Quando precisar de suporte, abra um novo chamado.

                    </p>

                    <a
                        href="../chamados/novo.php"
                        class="btn btn-primary"
                    >
                        Abrir primeiro chamado
                    </a>

                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>

                                <th>
                                    #
                                </th>

                                <th>
                                    Título
                                </th>

                                <th>
                                    Categoria
                                </th>

                                <th>
                                    Prioridade
                                </th>

                                <th>
                                    Status
                                </th>

                                <th>
                                    Responsável
                                </th>

                                <th>
                                    Criado em
                                </th>

                                <th>
                                    Ação
                                </th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($chamados as $chamado): ?>

                                <tr>

                                    <td>

                                        <strong>

                                            #<?= $chamado['id'] ?>

                                        </strong>

                                    </td>

                                    <td>

                                        <a
                                            href="../chamados/ver.php?id=<?= $chamado['id'] ?>"
                                            class="link-chamado"
                                        >

                                            <?= htmlspecialchars(
                                                $chamado['titulo']
                                            ) ?>

                                        </a>

                                    </td>

                                    <td>

                                        <?= htmlspecialchars(
                                            $chamado['categoria']
                                        ) ?>

                                    </td>

                                    <td>

                                        <?php

                                        $classePrioridade =
                                            'badge-prioridade';

                                        if (
                                            $chamado['prioridade']
                                            === 'Urgente'
                                        ) {

                                            $classePrioridade .=
                                                ' prioridade-urgente';

                                        } elseif (
                                            $chamado['prioridade']
                                            === 'Alta'
                                        ) {

                                            $classePrioridade .=
                                                ' prioridade-alta';

                                        } elseif (
                                            $chamado['prioridade']
                                            === 'Média'
                                        ) {

                                            $classePrioridade .=
                                                ' prioridade-media';
                                        }

                                        ?>

                                        <span
                                            class="<?= $classePrioridade ?>"
                                        >

                                            <?= htmlspecialchars(
                                                $chamado['prioridade']
                                            ) ?>

                                        </span>

                                    </td>

                                    <td>

                                        <?php

                                        $classeStatus =
                                            'badge-status';

                                        if (
                                            $chamado['status']
                                            === 'Aberto'
                                        ) {

                                            $classeStatus .=
                                                ' status-aberto';

                                        } elseif (
                                            $chamado['status']
                                            === 'Em andamento'
                                        ) {

                                            $classeStatus .=
                                                ' status-andamento';

                                        } elseif (
                                            $chamado['status']
                                            === 'Esperando confirmação'
                                        ) {

                                            $classeStatus .=
                                                ' status-confirmacao';

                                        } elseif (
                                            $chamado['status']
                                            === 'Finalizado'
                                        ) {

                                            $classeStatus .=
                                                ' status-finalizado';

                                        } elseif (
                                            $chamado['status']
                                            === 'Cancelado'
                                        ) {

                                            $classeStatus .=
                                                ' status-cancelado';

                                        }

                                        ?>

                                        <span
                                            class="<?= $classeStatus ?>"
                                        >

                                            <?= htmlspecialchars(
                                                $chamado['status']
                                            ) ?>

                                        </span>

                                    </td>

                                    <td>

                                        <?php if (
                                            $chamado['responsavel_nome']
                                        ): ?>

                                            <?= htmlspecialchars(
                                                $chamado['responsavel_nome']
                                            ) ?>

                                        <?php else: ?>

                                            <span class="text-muted">

                                                Aguardando atendimento

                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <?= date(
                                            'd/m/Y H:i',
                                            strtotime(
                                                $chamado['criado_em']
                                            )
                                        ) ?>

                                    </td>

                                    <td>

                                        <a
                                            href="../chamados/ver.php?id=<?= $chamado['id'] ?>"
                                            class="btn btn-sm btn-outline-primary"
                                        >
                                            Ver
                                        </a>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>

    </div>

</main>

<script src="../js/dashboard-funcionario.js"></script>

</body>

</html>