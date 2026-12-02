<?php

require_once "../config/protecao.php";
require_once "../config/conexao.php";

protegerPagina(2);

$nome = $_SESSION['nome'] ?? 'Usuário';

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
        Painel da TI | HelpDesk
    </title>


    <!-- Bootstrap -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <link
        rel="stylesheet"
        href="../css/dashboard-ti.css"
    >

</head>


<body class="bg-light">


<!-- ========================================================= -->
<!-- NAVBAR -->
<!-- ========================================================= -->

<nav class="navbar navbar-dark bg-primary">

    <div class="container">

        <a
            href="ti.php"
            class="navbar-brand"
        >
            <img
                src="../assets/img/logo-helpdesk.jpg"
                alt="Chamados TI - Suporte Técnico"
                class="logo-helpdesk"
            >
        </a>


        <div class="d-flex align-items-center gap-3">

            <span class="text-white">

                <?= htmlspecialchars($nome) ?>

            </span>


            <a
                href="../relatorios/index.php"
                class="btn btn-outline-light btn-sm"
            >
                Relatórios
            </a>


            <a
                href="../usuarios/listar.php"
                class="btn btn-outline-light btn-sm"
            >
                Usuários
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


<!-- ========================================================= -->
<!-- CONTEÚDO -->
<!-- ========================================================= -->

<main class="container py-5">


    <!-- ===================================================== -->
    <!-- CABEÇALHO -->
    <!-- ===================================================== -->

    <div class="mb-4">

        <h1 class="h3 mb-1">
            Painel da Equipe de TI
        </h1>

        <p class="text-muted mb-0">
            Acompanhamento dos chamados em tempo real.
        </p>

    </div>


    <!-- ===================================================== -->
    <!-- CARDS DE STATUS -->
    <!-- ===================================================== -->

    <div class="row g-3 mb-4">


        <!-- TOTAL -->

        <div class="col-md-6 col-lg-2">

            <div
                class="card card-filtro border-0 shadow-sm h-100"
                id="cardTotal"
                onclick="filtrarPorStatus('')"
            >

                <div class="card-body">

                    <small class="text-muted">
                        Total
                    </small>

                    <h2
                        class="mb-0"
                        id="totalChamados"
                    >
                        0
                    </h2>

                </div>

            </div>

        </div>


        <!-- ABERTOS -->

        <div class="col-md-6 col-lg-2">

            <div
                class="card card-filtro border-0 shadow-sm h-100"
                id="cardAberto"
                onclick="filtrarPorStatus('Aberto')"
            >

                <div class="card-body">

                    <small class="text-muted">
                        Abertos
                    </small>

                    <h2
                        class="mb-0"
                        id="chamadosAbertos"
                    >
                        0
                    </h2>

                </div>

            </div>

        </div>


        <!-- EM ANDAMENTO -->

        <div class="col-md-6 col-lg-2">

            <div
                class="card card-filtro border-0 shadow-sm h-100"
                id="cardAndamento"
                onclick="filtrarPorStatus('Em andamento')"
            >

                <div class="card-body">

                    <small class="text-muted">
                        Em andamento
                    </small>

                    <h2
                        class="mb-0"
                        id="chamadosAndamento"
                    >
                        0
                    </h2>

                </div>

            </div>

        </div>


        <!-- ESPERANDO CONFIRMAÇÃO -->

        <div class="col-md-6 col-lg-2">

            <div
                class="card card-filtro border-0 shadow-sm h-100"
                id="cardConfirmacao"
                onclick="filtrarPorStatus('Esperando confirmação')"
            >

                <div class="card-body">

                    <small class="text-muted">
                        Esperando confirmação
                    </small>

                    <h2
                        class="mb-0"
                        id="chamadosConfirmacao"
                    >
                        0
                    </h2>

                </div>

            </div>

        </div>


        <!-- FINALIZADOS -->

        <div class="col-md-6 col-lg-2">

            <div
                class="card card-filtro border-0 shadow-sm h-100"
                id="cardFinalizado"
                onclick="filtrarPorStatus('Finalizado')"
            >

                <div class="card-body">

                    <small class="text-muted">
                        Finalizados
                    </small>

                    <h2
                        class="mb-0"
                        id="chamadosFinalizados"
                    >
                        0
                    </h2>

                </div>

            </div>

        </div>


        <!-- CANCELADOS -->

        <div class="col-md-6 col-lg-2">

            <div
                class="card card-filtro border-0 shadow-sm h-100"
                id="cardCancelado"
                onclick="filtrarPorStatus('Cancelado')"
            >

                <div class="card-body">

                    <small class="text-muted">
                        Cancelados
                    </small>

                    <h2
                        class="mb-0"
                        id="chamadosCancelados"
                    >
                        0
                    </h2>

                </div>

            </div>

        </div>


    </div>


    <!-- ===================================================== -->
    <!-- BOTÃO FILTROS -->
    <!-- ===================================================== -->

    <div class="d-flex justify-content-end mb-3">

        <button
            type="button"
            class="btn btn-outline-primary"
            onclick="alternarFiltros()"
            id="botaoFiltros"
        >
            🔎 Filtros
        </button>

    </div>


    <!-- ===================================================== -->
    <!-- PAINEL DE FILTROS -->
    <!-- ===================================================== -->

    <div
        class="card border-0 shadow-sm mb-4"
        id="painelFiltros"
        style="display: none;"
    >

        <div class="card-body p-4">


            <div class="mb-4">

                <h2 class="h5 mb-1">
                    Filtros
                </h2>

                <p class="text-muted mb-0">
                    Refine a busca dos chamados.
                </p>

            </div>


            <div class="row g-3">


                <!-- ================================================= -->
                <!-- ID -->
                <!-- ================================================= -->

                <div class="col-md-6 col-lg-2">

                    <label
                        for="filtroId"
                        class="form-label"
                    >
                        Nº do chamado
                    </label>

                    <input
                        type="number"
                        id="filtroId"
                        class="form-control"
                        placeholder="Ex.: 1"
                        min="1"
                    >

                </div>


                <!-- ================================================= -->
                <!-- TÍTULO -->
                <!-- ================================================= -->

                <div class="col-md-6 col-lg-4">

                    <label
                        for="filtroTitulo"
                        class="form-label"
                    >
                        Título
                    </label>

                    <input
                        type="text"
                        id="filtroTitulo"
                        class="form-control"
                        placeholder="Digite o título..."
                    >

                </div>


                <!-- ================================================= -->
                <!-- FUNCIONÁRIO -->
                <!-- ================================================= -->

                <div class="col-md-6 col-lg-3">

                    <label
                        for="filtroFuncionario"
                        class="form-label"
                    >
                        Funcionário
                    </label>

                    <input
                        type="text"
                        id="filtroFuncionario"
                        class="form-control"
                        placeholder="Digite o nome..."
                    >

                </div>


                <!-- ================================================= -->
                <!-- SETOR -->
                <!-- ================================================= -->

                <div class="col-md-6 col-lg-3">

                    <label
                        for="filtroSetor"
                        class="form-label"
                    >
                        Setor
                    </label>

                    <input
                        type="text"
                        id="filtroSetor"
                        class="form-control"
                        placeholder="Digite o setor..."
                    >

                </div>


                <!-- ================================================= -->
                <!-- CATEGORIA -->
                <!-- ================================================= -->

                <div class="col-md-6 col-lg-3">

                    <label
                        for="filtroCategoria"
                        class="form-label"
                    >
                        Categoria
                    </label>

                    <select
                        id="filtroCategoria"
                        class="form-select"
                    >

                        <option value="">
                            Todas
                        </option>

                        <option value="Hardware">
                            Hardware
                        </option>

                        <option value="Software">
                            Software
                        </option>

                        <option value="Rede/Internet">
                            Rede/Internet
                        </option>

                        <option value="Sistema">
                            Sistema
                        </option>

                        <option value="Impressora">
                            Impressora
                        </option>

                        <option value="Acesso">
                            Acesso
                        </option>

                        <option value="Outros">
                            Outros
                        </option>

                    </select>

                </div>


                <!-- ================================================= -->
                <!-- PRIORIDADE -->
                <!-- ================================================= -->

                <div class="col-md-6 col-lg-3">

                    <label
                        for="filtroPrioridade"
                        class="form-label"
                    >
                        Prioridade
                    </label>

                    <select
                        id="filtroPrioridade"
                        class="form-select"
                    >

                        <option value="">
                            Todas
                        </option>

                        <option value="Baixa">
                            Baixa
                        </option>

                        <option value="Média">
                            Média
                        </option>

                        <option value="Alta">
                            Alta
                        </option>

                        <option value="Urgente">
                            Urgente
                        </option>

                    </select>

                </div>


                <!-- ================================================= -->
                <!-- STATUS -->
                <!-- ================================================= -->

                <div class="col-md-6 col-lg-3">

                    <label
                        for="filtroStatus"
                        class="form-label"
                    >
                        Status
                    </label>

                    <select
                        id="filtroStatus"
                        class="form-select"
                    >

                        <option value="">
                            Todos
                        </option>

                        <option value="Aberto">
                            Aberto
                        </option>

                        <option value="Em andamento">
                            Em andamento
                        </option>

                        <option value="Esperando confirmação">
                            Esperando confirmação
                        </option>

                        <option value="Finalizado">
                            Finalizado
                        </option>

                        <option value="Cancelado">
                            Cancelado
                        </option>

                    </select>

                </div>


                <!-- ================================================= -->
                <!-- RESPONSÁVEL -->
                <!-- ================================================= -->

                <div class="col-md-6 col-lg-3">

                    <label
                        for="filtroResponsavel"
                        class="form-label"
                    >
                        Responsável
                    </label>

                    <input
                        type="text"
                        id="filtroResponsavel"
                        class="form-control"
                        placeholder="Digite o técnico..."
                    >

                </div>


            </div>


            <!-- ================================================= -->
            <!-- BOTÕES -->
            <!-- ================================================= -->

            <div class="d-flex gap-2 mt-4">

                <button
                    type="button"
                    class="btn btn-primary"
                    onclick="aplicarFiltros()"
                >
                    🔎 Buscar
                </button>


                <button
                    type="button"
                    class="btn btn-outline-secondary"
                    onclick="limparFiltros()"
                >
                    Limpar filtros
                </button>

            </div>

        </div>

    </div>


    <!-- ===================================================== -->
    <!-- LISTA DE CHAMADOS -->
    <!-- ===================================================== -->

    <div class="card border-0 shadow-sm">

        <div class="card-body p-0">


            <!-- CABEÇALHO DA TABELA -->

            <div class="p-4 border-bottom">

                <div
                    class="d-flex justify-content-between align-items-center gap-3"
                >

                    <div>

                        <h2 class="h5 mb-1">
                            Chamados
                        </h2>

                        <p
                            class="text-muted mb-0"
                            id="informacaoLista"
                        >
                            Exibindo os 20 chamados mais recentes.
                        </p>

                    </div>


                    <span
                        class="badge bg-success"
                        id="statusAtualizacao"
                    >
                        ● Atualizando automaticamente
                    </span>

                </div>

            </div>


            <!-- TABELA -->

            <div class="table-responsive">

                <table
                    class="table table-hover align-middle mb-0"
                >

                    <thead class="table-light">

                        <tr>

                            <th>
                                #
                            </th>

                            <th>
                                Título
                            </th>

                            <th>
                                Funcionário
                            </th>

                            <th>
                                Setor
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

                        </tr>

                    </thead>


                    <tbody id="listaChamados">

                        <tr>

                            <td
                                colspan="8"
                                class="text-center py-4"
                            >
                                Carregando chamados...
                            </td>

                        </tr>

                    </tbody>

                </table>

            </div>

        </div>

    </div>


</main>


<!-- ========================================================= -->
<!-- JAVASCRIPT -->
<!-- ========================================================= -->

<script src="../js/dashboard-ti.js"></script>


</body>

</html>