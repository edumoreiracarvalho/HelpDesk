<?php

require_once '../config/conexao.php';
require_once '../config/protecao.php';

if (!isset($_SESSION['usuario_id'], $_SESSION['perfil_id'])) {
    header('Location: ../login.php');
    exit;
}

if ((int) $_SESSION['perfil_id'] !== 2) {
    header('Location: ../login.php');
    exit;
}

$nome = $_SESSION['nome'] ?? 'Usuário';

$dataInicial = $_GET['data_inicial'] ?? date('Y-m-01');
$dataFinal = $_GET['data_final'] ?? date('Y-m-t');

$setorId = isset($_GET['setor_id']) && $_GET['setor_id'] !== ''
    ? (int) $_GET['setor_id']
    : null;

$categoria = $_GET['categoria'] ?? '';
$prioridade = $_GET['prioridade'] ?? '';
$status = $_GET['status'] ?? '';

$responsavelId = isset($_GET['responsavel_id']) && $_GET['responsavel_id'] !== ''
    ? (int) $_GET['responsavel_id']
    : null;


$setores = [];

$resultadoSetores = $conexao->query("
    SELECT id, nome
    FROM setores
    ORDER BY nome
");

if ($resultadoSetores) {
    while ($linha = $resultadoSetores->fetch_assoc()) {
        $setores[] = $linha;
    }
}


$responsaveis = [];

$resultadoResponsaveis = $conexao->query("
    SELECT id, nome
    FROM usuarios
    WHERE perfil_id = 2
      AND ativo = 1
    ORDER BY nome
");

if ($resultadoResponsaveis) {
    while ($linha = $resultadoResponsaveis->fetch_assoc()) {
        $responsaveis[] = $linha;
    }
}


$categorias = [
    'Hardware',
    'Software',
    'Rede/Internet',
    'Sistema',
    'Impressora',
    'Acesso',
    'Outros'
];


$prioridades = [
    'Baixa',
    'Média',
    'Alta',
    'Urgente'
];


$statusDisponiveis = [
    'Aberto',
    'Em andamento',
    'Esperando confirmação',
    'Finalizado',
    'Cancelado'
];


$where = [
    "c.criado_em >= ?",
    "c.criado_em < DATE_ADD(?, INTERVAL 1 DAY)"
];

$tipos = 'ss';

$parametros = [
    $dataInicial,
    $dataFinal
];


if ($setorId !== null) {

    $where[] = "c.setor_id = ?";

    $tipos .= 'i';

    $parametros[] = $setorId;
}


if ($categoria !== '') {

    $where[] = "c.categoria = ?";

    $tipos .= 's';

    $parametros[] = $categoria;
}


if ($prioridade !== '') {

    $where[] = "c.prioridade = ?";

    $tipos .= 's';

    $parametros[] = $prioridade;
}


if ($status !== '') {

    $where[] = "c.status = ?";

    $tipos .= 's';

    $parametros[] = $status;
}


if ($responsavelId !== null) {

    $where[] = "c.responsavel_id = ?";

    $tipos .= 'i';

    $parametros[] = $responsavelId;
}


$whereSql = implode(' AND ', $where);


$sqlIndicadores = "
    SELECT
        COUNT(*) AS total,
        SUM(c.status = 'Aberto') AS abertos,
        SUM(c.status = 'Em andamento') AS em_andamento,
        SUM(c.status = 'Esperando confirmação') AS esperando_confirmacao,
        SUM(c.status = 'Finalizado') AS finalizados,
        SUM(c.status = 'Cancelado') AS cancelados
    FROM chamados c
    WHERE $whereSql
";


$stmtIndicadores = $conexao->prepare($sqlIndicadores);

if (!$stmtIndicadores) {
    die('Erro ao preparar relatório.');
}


$stmtIndicadores->bind_param(
    $tipos,
    ...$parametros
);


$stmtIndicadores->execute();


$resultadoIndicadores =
    $stmtIndicadores->get_result();


$indicadores =
    $resultadoIndicadores->fetch_assoc();


$stmtIndicadores->close();


$total =
    (int) ($indicadores['total'] ?? 0);

$abertos =
    (int) ($indicadores['abertos'] ?? 0);

$emAndamento =
    (int) ($indicadores['em_andamento'] ?? 0);

$esperandoConfirmacao =
    (int) ($indicadores['esperando_confirmacao'] ?? 0);

$finalizados =
    (int) ($indicadores['finalizados'] ?? 0);

$cancelados =
    (int) ($indicadores['cancelados'] ?? 0);


$sqlPorSetor = "
    SELECT
        s.nome AS setor,
        COUNT(c.id) AS quantidade
    FROM chamados c
    INNER JOIN setores s
        ON s.id = c.setor_id
    WHERE $whereSql
    GROUP BY s.id, s.nome
    ORDER BY quantidade DESC
";


$stmtPorSetor =
    $conexao->prepare($sqlPorSetor);


if (!$stmtPorSetor) {
    die('Erro ao preparar relatório por setor.');
}


$stmtPorSetor->bind_param(
    $tipos,
    ...$parametros
);


$stmtPorSetor->execute();


$resultadoPorSetor =
    $stmtPorSetor->get_result();


$chamadosPorSetor = [];


while ($linha = $resultadoPorSetor->fetch_assoc()) {

    $chamadosPorSetor[] = $linha;
}


$stmtPorSetor->close();


$sqlPorCategoria = "
    SELECT
        c.categoria,
        COUNT(c.id) AS quantidade
    FROM chamados c
    WHERE $whereSql
    GROUP BY c.categoria
    ORDER BY quantidade DESC
";


$stmtPorCategoria =
    $conexao->prepare($sqlPorCategoria);


if (!$stmtPorCategoria) {
    die('Erro ao preparar relatório por categoria.');
}


$stmtPorCategoria->bind_param(
    $tipos,
    ...$parametros
);


$stmtPorCategoria->execute();


$resultadoPorCategoria =
    $stmtPorCategoria->get_result();


$chamadosPorCategoria = [];


while ($linha = $resultadoPorCategoria->fetch_assoc()) {

    $chamadosPorCategoria[] = $linha;
}


$stmtPorCategoria->close();


$sqlChamadosPorPrioridade = "
    SELECT
        c.prioridade,
        COUNT(c.id) AS quantidade
    FROM chamados c
    WHERE $whereSql
    GROUP BY c.prioridade
    ORDER BY quantidade DESC
";


$stmtPrioridade =
    $conexao->prepare($sqlChamadosPorPrioridade);


if (!$stmtPrioridade) {
    die('Erro ao preparar relatório por prioridade.');
}


$stmtPrioridade->bind_param(
    $tipos,
    ...$parametros
);


$stmtPrioridade->execute();


$resultadoPrioridade =
    $stmtPrioridade->get_result();


$chamadosPorPrioridade = [];


while ($linha = $resultadoPrioridade->fetch_assoc()) {

    $chamadosPorPrioridade[] = $linha;
}


$stmtPrioridade->close();


$sqlChamadosPorStatus = "
    SELECT
        c.status,
        COUNT(c.id) AS quantidade
    FROM chamados c
    WHERE $whereSql
    GROUP BY c.status
    ORDER BY quantidade DESC
";


$stmtStatus =
    $conexao->prepare($sqlChamadosPorStatus);


if (!$stmtStatus) {
    die('Erro ao preparar relatório por status.');
}


$stmtStatus->bind_param(
    $tipos,
    ...$parametros
);


$stmtStatus->execute();


$resultadoStatus =
    $stmtStatus->get_result();


$chamadosPorStatus = [];


while ($linha = $resultadoStatus->fetch_assoc()) {

    $chamadosPorStatus[] = $linha;
}


$stmtStatus->close();


$sqlChamadosPorResponsavel = "
    SELECT
        COALESCE(u.nome, 'Não atribuído') AS responsavel,
        COUNT(c.id) AS quantidade
    FROM chamados c
    LEFT JOIN usuarios u
        ON u.id = c.responsavel_id
    WHERE $whereSql
    GROUP BY u.id, u.nome
    ORDER BY quantidade DESC, responsavel ASC
";


$stmtResponsavel =
    $conexao->prepare($sqlChamadosPorResponsavel);


if (!$stmtResponsavel) {
    die('Erro ao preparar relatório por responsável.');
}


$stmtResponsavel->bind_param(
    $tipos,
    ...$parametros
);


$stmtResponsavel->execute();


$resultadoResponsavel =
    $stmtResponsavel->get_result();


$chamadosPorResponsavel = [];


while ($linha = $resultadoResponsavel->fetch_assoc()) {

    $chamadosPorResponsavel[] = $linha;
}


$stmtResponsavel->close();


$sqlChamadosCanceladosPorMotivo = "
    SELECT
        COALESCE(
            NULLIF(TRIM(c.motivo_cancelamento), ''),
            'Não informado'
        ) AS motivo,
        COUNT(c.id) AS quantidade
    FROM chamados c
    WHERE $whereSql
        AND c.status = 'Cancelado'
    GROUP BY
        COALESCE(
            NULLIF(TRIM(c.motivo_cancelamento), ''),
            'Não informado'
        )
    ORDER BY quantidade DESC, motivo ASC
";


$stmtCancelamentos =
    $conexao->prepare($sqlChamadosCanceladosPorMotivo);


if (!$stmtCancelamentos) {
    die('Erro ao preparar relatório de cancelamentos.');
}


$stmtCancelamentos->bind_param(
    $tipos,
    ...$parametros
);


$stmtCancelamentos->execute();


$resultadoCancelamentos =
    $stmtCancelamentos->get_result();


$chamadosCanceladosPorMotivo = [];


while ($linha = $resultadoCancelamentos->fetch_assoc()) {

    $chamadosCanceladosPorMotivo[] = $linha;
}


$stmtCancelamentos->close();


function valorSelecionado($valorAtual, $valorOpcao)
{
    return $valorAtual === $valorOpcao
        ? 'selected'
        : '';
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

    <title>Relatórios - HelpDesk</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="../css/relatorios.css"
    >

    <script
        src="https://cdn.jsdelivr.net/npm/chart.js"
    ></script>

</head>


<body>

    <nav class="navbar navbar-dark bg-primary">

        <div class="container">

            <a
                href="../dashboard/ti.php"
                class="navbar-brand"
            >
                <img
                    src="../assets/img/logo-helpdesk.jpg"
                    alt="Chamados TI - Suporte Técnico"
                    class="logo-relatorios"
                >
            </a>


            <div class="d-flex align-items-center gap-3">

                <span class="text-white">
                    <?= htmlspecialchars($nome) ?>
                </span>


                <a
                    href="../dashboard/ti.php"
                    class="btn btn-outline-light btn-sm"
                >
                    Painel TI
                </a>


                <a
                    href="../sair.php"
                    class="btn btn-outline-light btn-sm"
                >
                    Sair
                </a>

            </div>

        </div>

    </nav>


    <main class="container py-4">


        <div class="cabecalho-relatorio">

            <div>

                <h1>
                    Relatórios
                </h1>

                <p>
                    Consulte os chamados utilizando os filtros abaixo.
                </p>

            </div>


        </div>


        <section class="card-relatorio">


            <form
                method="GET"
                id="form-relatorio"
            >


                <div class="row g-3">


                    <div class="col-md-6">

                        <label
                            for="data_inicial"
                            class="form-label"
                        >
                            Data inicial
                        </label>


                        <input
                            type="date"
                            class="form-control"
                            id="data_inicial"
                            name="data_inicial"
                            value="<?= htmlspecialchars($dataInicial) ?>"
                        >

                    </div>


                    <div class="col-md-6">

                        <label
                            for="data_final"
                            class="form-label"
                        >
                            Data final
                        </label>


                        <input
                            type="date"
                            class="form-control"
                            id="data_final"
                            name="data_final"
                            value="<?= htmlspecialchars($dataFinal) ?>"
                        >

                    </div>


                    <div class="col-md-6">

                        <label
                            for="setor_id"
                            class="form-label"
                        >
                            Setor
                        </label>


                        <select
                            class="form-select"
                            id="setor_id"
                            name="setor_id"
                        >

                            <option value="">
                                Todos
                            </option>


                            <?php foreach ($setores as $setor): ?>

                                <option
                                    value="<?= (int) $setor['id'] ?>"
                                    <?= $setorId === (int) $setor['id'] ? 'selected' : '' ?>
                                >

                                    <?= htmlspecialchars($setor['nome']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="col-md-6">

                        <label
                            for="categoria"
                            class="form-label"
                        >
                            Categoria
                        </label>


                        <select
                            class="form-select"
                            id="categoria"
                            name="categoria"
                        >

                            <option value="">
                                Todas
                            </option>


                            <?php foreach ($categorias as $item): ?>

                                <option
                                    value="<?= htmlspecialchars($item) ?>"
                                    <?= valorSelecionado($categoria, $item) ?>
                                >

                                    <?= htmlspecialchars($item) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="col-md-6">

                        <label
                            for="prioridade"
                            class="form-label"
                        >
                            Prioridade
                        </label>


                        <select
                            class="form-select"
                            id="prioridade"
                            name="prioridade"
                        >

                            <option value="">
                                Todas
                            </option>


                            <?php foreach ($prioridades as $item): ?>

                                <option
                                    value="<?= htmlspecialchars($item) ?>"
                                    <?= valorSelecionado($prioridade, $item) ?>
                                >

                                    <?= htmlspecialchars($item) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="col-md-6">

                        <label
                            for="status"
                            class="form-label"
                        >
                            Status
                        </label>


                        <select
                            class="form-select"
                            id="status"
                            name="status"
                        >

                            <option value="">
                                Todos
                            </option>


                            <?php foreach ($statusDisponiveis as $item): ?>

                                <option
                                    value="<?= htmlspecialchars($item) ?>"
                                    <?= valorSelecionado($status, $item) ?>
                                >

                                    <?= htmlspecialchars($item) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="col-md-6">

                        <label
                            for="responsavel_id"
                            class="form-label"
                        >
                            Responsável
                        </label>


                        <select
                            class="form-select"
                            id="responsavel_id"
                            name="responsavel_id"
                        >

                            <option value="">
                                Todos
                            </option>


                            <?php foreach ($responsaveis as $responsavel): ?>

                                <option
                                    value="<?= (int) $responsavel['id'] ?>"
                                    <?= $responsavelId === (int) $responsavel['id'] ? 'selected' : '' ?>
                                >

                                    <?= htmlspecialchars($responsavel['nome']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                </div>


                <div class="acoes-filtros">

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        🔎 Gerar relatório
                    </button>


                    <button
                        type="button"
                        class="btn btn-outline-secondary"
                        id="btn-limpar"
                    >
                        Limpar filtros
                    </button>

                </div>


            </form>

        </section>


        <section class="indicadores-grid">


            <div class="indicador-card">

                <span class="indicador-titulo">
                    Total
                </span>

                <strong>
                    <?= $total ?>
                </strong>

            </div>


            <div class="indicador-card">

                <span class="indicador-titulo">
                    Abertos
                </span>

                <strong>
                    <?= $abertos ?>
                </strong>

            </div>


            <div class="indicador-card">

                <span class="indicador-titulo">
                    Em andamento
                </span>

                <strong>
                    <?= $emAndamento ?>
                </strong>

            </div>


            <div class="indicador-card">

                <span class="indicador-titulo">
                    Esperando confirmação
                </span>

                <strong>
                    <?= $esperandoConfirmacao ?>
                </strong>

            </div>


            <div class="indicador-card">

                <span class="indicador-titulo">
                    Finalizados
                </span>

                <strong>
                    <?= $finalizados ?>
                </strong>

            </div>


            <div class="indicador-card">

                <span class="indicador-titulo">
                    Cancelados
                </span>

                <strong>
                    <?= $cancelados ?>
                </strong>

            </div>

        </section>


        <section class="card-relatorio">

            <h2 class="titulo-relatorio">
                Chamados por setor
            </h2>


            <div class="grafico-relatorio">

                <canvas id="graficoPorSetor"></canvas>

            </div>


            <div class="tabela-relatorio">

                <table>

                    <thead>

                        <tr>

                            <th>
                                Setor
                            </th>

                            <th>
                                Quantidade
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php if (empty($chamadosPorSetor)): ?>

                            <tr>

                                <td colspan="2">

                                    Nenhum chamado encontrado
                                    para os filtros selecionados.

                                </td>

                            </tr>

                        <?php else: ?>


                            <?php foreach ($chamadosPorSetor as $linha): ?>

                                <tr>

                                    <td>
                                        <?= htmlspecialchars($linha['setor']) ?>
                                    </td>

                                    <td>
                                        <?= (int) $linha['quantidade'] ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>


                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>


        <section class="card-relatorio">

            <h2 class="titulo-relatorio">
                Chamados por categoria
            </h2>


            <div class="grafico-relatorio">

                <canvas id="graficoPorCategoria"></canvas>

            </div>


            <div class="tabela-relatorio">

                <table>

                    <thead>

                        <tr>
                            <th>Categoria</th>
                            <th>Quantidade</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if (empty($chamadosPorCategoria)): ?>

                            <tr>
                                <td colspan="2">
                                    Nenhum chamado encontrado
                                    para os filtros selecionados.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($chamadosPorCategoria as $linha): ?>

                                <tr>
                                    <td>
                                        <?= htmlspecialchars($linha['categoria']) ?>
                                    </td>
                                    <td>
                                        <?= (int) $linha['quantidade'] ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <section class="card-relatorio">

            <h2 class="titulo-relatorio">
                Chamados por prioridade
            </h2>


            <div class="grafico-relatorio">

                <canvas id="graficoPorPrioridade"></canvas>

            </div>


            <div class="tabela-relatorio">

                <table>

                    <thead>

                        <tr>
                            <th>Prioridade</th>
                            <th>Quantidade</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if (empty($chamadosPorPrioridade)): ?>

                            <tr>
                                <td colspan="2">
                                    Nenhum chamado encontrado
                                    para os filtros selecionados.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($chamadosPorPrioridade as $linha): ?>

                                <tr>
                                    <td>
                                        <?= htmlspecialchars($linha['prioridade']) ?>
                                    </td>
                                    <td>
                                        <?= (int) $linha['quantidade'] ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>


        <section class="card-relatorio">

            <h2 class="titulo-relatorio">
                Chamados por status
            </h2>


            <div class="grafico-relatorio">

                <canvas id="graficoPorStatus"></canvas>

            </div>


            <div class="tabela-relatorio">

                <table>

                    <thead>

                        <tr>

                            <th>
                                Status
                            </th>

                            <th>
                                Quantidade
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php if (empty($chamadosPorStatus)): ?>

                            <tr>

                                <td colspan="2">

                                    Nenhum chamado encontrado
                                    para os filtros selecionados.

                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach ($chamadosPorStatus as $linha): ?>

                                <tr>

                                    <td>
                                        <?= htmlspecialchars($linha['status']) ?>
                                    </td>

                                    <td>
                                        <?= (int) $linha['quantidade'] ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <section class="card-relatorio">

            <h2 class="titulo-relatorio">
                Chamados por responsável
            </h2>


            <div class="grafico-relatorio">

                <canvas id="graficoPorResponsavel"></canvas>

            </div>


            <div class="tabela-relatorio">

                <table>

                    <thead>

                        <tr>

                            <th>
                                Responsável
                            </th>

                            <th>
                                Quantidade
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php if (empty($chamadosPorResponsavel)): ?>

                            <tr>

                                <td colspan="2">

                                    Nenhum chamado encontrado
                                    para os filtros selecionados.

                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach ($chamadosPorResponsavel as $linha): ?>

                                <tr>

                                    <td>
                                        <?= htmlspecialchars($linha['responsavel']) ?>
                                    </td>

                                    <td>
                                        <?= (int) $linha['quantidade'] ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>


        <section class="card-relatorio">

            <h2 class="titulo-relatorio">
                Chamados cancelados por motivo
            </h2>


            <div class="grafico-relatorio">

                <canvas id="graficoPorMotivoCancelamento"></canvas>

            </div>


            <div class="tabela-relatorio">

                <table>

                    <thead>

                        <tr>

                            <th>
                                Motivo do cancelamento
                            </th>

                            <th>
                                Quantidade
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php if (empty($chamadosCanceladosPorMotivo)): ?>

                            <tr>

                                <td colspan="2">

                                    Nenhum chamado cancelado encontrado
                                    para os filtros selecionados.

                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach ($chamadosCanceladosPorMotivo as $linha): ?>

                                <tr>

                                    <td>
                                        <?= htmlspecialchars($linha['motivo']) ?>
                                    </td>

                                    <td>
                                        <?= (int) $linha['quantidade'] ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>


    </main>

    <script>
        const dadosPorSetor = <?= json_encode($chamadosPorSetor, JSON_UNESCAPED_UNICODE) ?>;
        const dadosPorCategoria = <?= json_encode($chamadosPorCategoria, JSON_UNESCAPED_UNICODE) ?>;
        const dadosPorPrioridade = <?= json_encode($chamadosPorPrioridade, JSON_UNESCAPED_UNICODE) ?>;
        const dadosPorStatus = <?= json_encode($chamadosPorStatus, JSON_UNESCAPED_UNICODE) ?>;
        const dadosPorResponsavel = <?= json_encode($chamadosPorResponsavel, JSON_UNESCAPED_UNICODE) ?>;
        const dadosPorMotivoCancelamento = <?= json_encode($chamadosCanceladosPorMotivo, JSON_UNESCAPED_UNICODE) ?>;
    </script>


    <script src="../js/relatorios.js"></script>


</body>

</html>