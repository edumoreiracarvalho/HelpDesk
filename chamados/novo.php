<?php

require_once __DIR__ . '/../config/protecao.php';
require_once __DIR__ . '/../config/conexao.php';

protegerPagina(1);

$usuario_id = $_SESSION['usuario_id'] ?? null;
$nome = $_SESSION['nome'] ?? 'Funcionário';
$setor_id = $_SESSION['setor_id'] ?? null;

$erro = '';
$sucesso = '';
$chamado_id = null;

$csrfToken = gerarTokenCsrf();

$extensoesPermitidas = [
    'xls',
    'xlsx',
    'doc',
    'docx',
    'pdf',
    'jpg',
    'jpeg'
];

$tamanhoMaximo = 10 * 1024 * 1024;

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $tokenRecebido =
        $_POST['csrf_token'] ?? '';

    $titulo =
        trim($_POST['titulo'] ?? '');

    $descricao =
        trim($_POST['descricao'] ?? '');

    $categoria =
        $_POST['categoria'] ?? '';

    $prioridade =
        $_POST['prioridade'] ?? '';

    $justificativa_urgente =
        trim(
            $_POST['justificativa_urgente'] ?? ''
        );

    if (
        !validarTokenCsrf($tokenRecebido)
    ) {

        $erro =
            'Sessão de segurança inválida. Recarregue a página e tente novamente.';

    } elseif (!$usuario_id) {

        $erro =
            'Usuário não identificado.';

    } elseif (!$setor_id) {

        $erro =
            'Seu usuário não possui um setor cadastrado.';

    } elseif ($titulo === '') {

        $erro =
            'Informe o título do problema.';

    } elseif ($descricao === '') {

        $erro =
            'Informe a descrição do problema.';

    } elseif (
        !in_array(
            $categoria,
            $categorias,
            true
        )
    ) {

        $erro =
            'Categoria inválida.';

    } elseif (
        !in_array(
            $prioridade,
            $prioridades,
            true
        )
    ) {

        $erro =
            'Prioridade inválida.';

    } elseif (
        $prioridade === 'Urgente' &&
        $justificativa_urgente === ''
    ) {

        $erro =
            'Para chamados urgentes, informe a justificativa.';
    }

    if (
        $erro === '' &&
        isset($_FILES['anexos'])
    ) {

        $arquivos =
            $_FILES['anexos'];

        $quantidadeArquivos =
            count($arquivos['name']);

        for (
            $i = 0;
            $i < $quantidadeArquivos;
            $i++
        ) {

            if (
                $arquivos['error'][$i] ===
                UPLOAD_ERR_NO_FILE
            ) {
                continue;
            }

            if (
                $arquivos['error'][$i] !==
                UPLOAD_ERR_OK
            ) {

                $erro =
                    'Ocorreu um erro ao enviar o arquivo "' .
                    htmlspecialchars(
                        $arquivos['name'][$i],
                        ENT_QUOTES,
                        'UTF-8'
                    ) .
                    '".';

                break;
            }

            $nomeOriginal =
                $arquivos['name'][$i];

            $extensao =
                strtolower(
                    pathinfo(
                        $nomeOriginal,
                        PATHINFO_EXTENSION
                    )
                );

            if (
                !in_array(
                    $extensao,
                    $extensoesPermitidas,
                    true
                )
            ) {

                $erro =
                    'O arquivo "' .
                    htmlspecialchars(
                        $nomeOriginal,
                        ENT_QUOTES,
                        'UTF-8'
                    ) .
                    '" possui um formato não permitido.';

                break;
            }

            $tamanho =
                $arquivos['size'][$i];

            if (
                $tamanho > $tamanhoMaximo
            ) {

                $erro =
                    'O arquivo "' .
                    htmlspecialchars(
                        $nomeOriginal,
                        ENT_QUOTES,
                        'UTF-8'
                    ) .
                    '" ultrapassa o limite de 10 MB.';

                break;
            }

            if (
                !isset(
                    $arquivos['tmp_name'][$i]
                ) ||
                !is_uploaded_file(
                    $arquivos['tmp_name'][$i]
                )
            ) {

                $erro =
                    'Não foi possível validar o arquivo "' .
                    htmlspecialchars(
                        $nomeOriginal,
                        ENT_QUOTES,
                        'UTF-8'
                    ) .
                    '".';

                break;
            }

            $finfo =
                new finfo(
                    FILEINFO_MIME_TYPE
                );

            $mime =
                $finfo->file(
                    $arquivos['tmp_name'][$i]
                );

            $mimesPermitidos = [
                'xls' => [
                    'application/vnd.ms-excel',
                    'application/octet-stream'
                ],
                'xlsx' => [
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'application/zip',
                    'application/octet-stream'
                ],
                'doc' => [
                    'application/msword',
                    'application/octet-stream'
                ],
                'docx' => [
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'application/zip',
                    'application/octet-stream'
                ],
                'pdf' => [
                    'application/pdf'
                ],
                'jpg' => [
                    'image/jpeg'
                ],
                'jpeg' => [
                    'image/jpeg'
                ]
            ];

            if (
                !isset(
                    $mimesPermitidos[$extensao]
                ) ||
                !in_array(
                    $mime,
                    $mimesPermitidos[$extensao],
                    true
                )
            ) {

                $erro =
                    'O arquivo "' .
                    htmlspecialchars(
                        $nomeOriginal,
                        ENT_QUOTES,
                        'UTF-8'
                    ) .
                    '" não corresponde ao formato informado.';

                break;
            }
        }
    }

    if ($erro === '') {

        $arquivosSalvos = [];
        $pastaChamado = null;

        $conexao->begin_transaction();

        try {

            $sql = "
                INSERT INTO chamados (
                    funcionario_id,
                    setor_id,
                    titulo,
                    descricao,
                    categoria,
                    prioridade,
                    justificativa_urgente,
                    status
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, 'Aberto')
            ";

            $stmt =
                $conexao->prepare($sql);

            if (!$stmt) {

                throw new Exception(
                    'Erro ao preparar o cadastro do chamado.'
                );
            }

            $stmt->bind_param(
                "iisssss",
                $usuario_id,
                $setor_id,
                $titulo,
                $descricao,
                $categoria,
                $prioridade,
                $justificativa_urgente
            );

            if (!$stmt->execute()) {

                throw new Exception(
                    'Erro ao cadastrar o chamado.'
                );
            }

            $chamado_id =
                $conexao->insert_id;

            $stmt->close();

            $acao =
                'Chamado aberto';

            $detalhes =
                'Chamado criado pelo funcionário.';

            $sqlHistorico = "
                INSERT INTO historico_chamados (
                    chamado_id,
                    usuario_id,
                    acao,
                    detalhes
                )
                VALUES (?, ?, ?, ?)
            ";

            $stmtHistorico =
                $conexao->prepare(
                    $sqlHistorico
                );

            if (!$stmtHistorico) {

                throw new Exception(
                    'Erro ao registrar o histórico do chamado.'
                );
            }

            $stmtHistorico->bind_param(
                "iiss",
                $chamado_id,
                $usuario_id,
                $acao,
                $detalhes
            );

            if (!$stmtHistorico->execute()) {

                throw new Exception(
                    'Erro ao registrar o histórico do chamado.'
                );
            }

            $stmtHistorico->close();

            if (
                isset($_FILES['anexos'])
            ) {

                $arquivos =
                    $_FILES['anexos'];

                $quantidadeArquivos =
                    count(
                        $arquivos['name']
                    );

                $pastaBase =
                    __DIR__ .
                    '/../uploads/chamados';

                $pastaChamado =
                    $pastaBase .
                    '/' .
                    $chamado_id;

                if (!is_dir($pastaBase)) {

                    if (
                        !mkdir(
                            $pastaBase,
                            0755,
                            true
                        )
                    ) {

                        throw new Exception(
                            'Não foi possível criar a pasta de anexos.'
                        );
                    }
                }

                if (!is_dir($pastaChamado)) {

                    if (
                        !mkdir(
                            $pastaChamado,
                            0755,
                            true
                        )
                    ) {

                        throw new Exception(
                            'Não foi possível criar a pasta do chamado.'
                        );
                    }
                }

                $sqlAnexo = "
                    INSERT INTO anexos (
                        chamado_id,
                        resposta_id,
                        enviado_por,
                        nome_original,
                        nome_arquivo,
                        caminho,
                        tamanho_bytes
                    )
                    VALUES (?, NULL, ?, ?, ?, ?, ?)
                ";

                $stmtAnexo =
                    $conexao->prepare(
                        $sqlAnexo
                    );

                if (!$stmtAnexo) {

                    throw new Exception(
                        'Erro ao preparar o cadastro do anexo.'
                    );
                }

                for (
                    $i = 0;
                    $i < $quantidadeArquivos;
                    $i++
                ) {

                    if (
                        $arquivos['error'][$i] ===
                        UPLOAD_ERR_NO_FILE
                    ) {
                        continue;
                    }

                    $nomeOriginal =
                        $arquivos['name'][$i];

                    $extensao =
                        strtolower(
                            pathinfo(
                                $nomeOriginal,
                                PATHINFO_EXTENSION
                            )
                        );

                    $tamanho =
                        $arquivos['size'][$i];

                    $arquivoTemporario =
                        $arquivos['tmp_name'][$i];

                    $nomeArquivo =
                        bin2hex(
                            random_bytes(16)
                        ) .
                        '.' .
                        $extensao;

                    $caminhoFisico =
                        $pastaChamado .
                        '/' .
                        $nomeArquivo;

                    $caminhoBanco =
                        'uploads/chamados/' .
                        $chamado_id .
                        '/' .
                        $nomeArquivo;

                    if (
                        !move_uploaded_file(
                            $arquivoTemporario,
                            $caminhoFisico
                        )
                    ) {

                        throw new Exception(
                            'Não foi possível salvar o arquivo "' .
                            $nomeOriginal .
                            '".'
                        );
                    }

                    $arquivosSalvos[] =
                        $caminhoFisico;

                    $stmtAnexo->bind_param(
                        "iisssi",
                        $chamado_id,
                        $usuario_id,
                        $nomeOriginal,
                        $nomeArquivo,
                        $caminhoBanco,
                        $tamanho
                    );

                    if (
                        !$stmtAnexo->execute()
                    ) {

                        throw new Exception(
                            'Erro ao registrar o arquivo "' .
                            $nomeOriginal .
                            '".'
                        );
                    }
                }

                $stmtAnexo->close();
            }

            $conexao->commit();

            $sucesso =
                "Chamado #{$chamado_id} aberto com sucesso!";

        } catch (Exception $e) {

            $conexao->rollback();

            foreach (
                $arquivosSalvos
                as $arquivo
            ) {

                if (
                    file_exists($arquivo)
                ) {

                    unlink($arquivo);
                }
            }

            if (
                $pastaChamado !== null &&
                is_dir($pastaChamado)
            ) {

                @rmdir(
                    $pastaChamado
                );
            }

            $erro =
                $e->getMessage();

            $chamado_id =
                null;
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
        Abrir chamado | HelpDesk
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="../css/chamado-novo.css"
    >

</head>

<body>

<nav class="navbar navbar-dark">

    <div class="container">

        <a
            href="../dashboard/funcionario.php"
            class="navbar-brand"
        >

            <img
                src="../assets/img/logo-helpdesk.jpg"
                alt="Chamados TI - Suporte Técnico"
                class="logo-chamado"
            >

        </a>

        <a
            href="../sair.php"
            class="btn btn-outline-light btn-sm"
        >
            Sair
        </a>

    </div>

</nav>

<main class="container py-5">

    <div class="mb-4">

        <h1 class="h3">
            Abrir chamado
        </h1>

        <p class="text-muted mb-0">
            Descreva o problema para que a equipe de TI possa realizar o atendimento.
        </p>

    </div>

    <?php if ($erro !== ''): ?>

        <div class="alert alert-danger">

            <?= htmlspecialchars(
                $erro,
                ENT_QUOTES,
                'UTF-8'
            ) ?>

        </div>

    <?php endif; ?>

    <?php if ($sucesso !== ''): ?>

        <div class="alert alert-success">

            <h5 class="alert-heading">
                Chamado aberto com sucesso!
            </h5>

            <p class="mb-2">

                Seu chamado foi registrado com o número:

                <strong>
                    #<?= htmlspecialchars(
                        $chamado_id,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </strong>

            </p>

            <hr>

            <a
                href="../dashboard/funcionario.php"
                class="btn btn-success"
            >
                Voltar para o painel
            </a>

        </div>

    <?php endif; ?>

    <?php if ($sucesso === ''): ?>

        <div class="card border-0 shadow-sm">

            <div class="card-body p-4">

                <form
                    method="POST"
                    action=""
                    enctype="multipart/form-data"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(
                            $csrfToken,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                    >

                    <div class="mb-3">

                        <label
                            for="titulo"
                            class="form-label fw-semibold"
                        >
                            Título do problema
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="titulo"
                            name="titulo"
                            maxlength="150"
                            placeholder="Ex.: Computador não liga"
                            value="<?= htmlspecialchars(
                                $_POST['titulo'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            required
                        >

                    </div>

                    <div class="mb-3">

                        <label
                            for="descricao"
                            class="form-label fw-semibold"
                        >
                            Descrição detalhada
                        </label>

                        <textarea
                            class="form-control"
                            id="descricao"
                            name="descricao"
                            rows="6"
                            placeholder="Descreva o problema com o máximo de detalhes possível..."
                            required
                        ><?= htmlspecialchars(
                            $_POST['descricao'] ?? '',
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?></textarea>

                    </div>

                    <div class="mb-3">

                        <label
                            for="categoria"
                            class="form-label fw-semibold"
                        >
                            Categoria
                        </label>

                        <select
                            class="form-select"
                            id="categoria"
                            name="categoria"
                            required
                        >

                            <option value="">
                                Selecione uma categoria
                            </option>

                            <?php foreach (
                                $categorias
                                as $item
                            ): ?>

                                <option
                                    value="<?= htmlspecialchars(
                                        $item,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>"
                                    <?= (
                                        (
                                            $_POST['categoria'] ?? ''
                                        ) === $item
                                    )
                                        ? 'selected'
                                        : '' ?>
                                >

                                    <?= htmlspecialchars(
                                        $item,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="mb-3">

                        <label
                            for="prioridade"
                            class="form-label fw-semibold"
                        >
                            Prioridade
                        </label>

                        <select
                            class="form-select"
                            id="prioridade"
                            name="prioridade"
                            required
                        >

                            <option value="">
                                Selecione a prioridade
                            </option>

                            <?php foreach (
                                $prioridades
                                as $item
                            ): ?>

                                <option
                                    value="<?= htmlspecialchars(
                                        $item,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>"
                                    <?= (
                                        (
                                            $_POST['prioridade'] ?? ''
                                        ) === $item
                                    )
                                        ? 'selected'
                                        : '' ?>
                                >

                                    <?= htmlspecialchars(
                                        $item,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div
                        class="mb-3"
                        id="campoUrgente"
                        style="display: none;"
                    >

                        <label
                            for="justificativa_urgente"
                            class="form-label fw-semibold"
                        >
                            Justificativa da urgência
                        </label>

                        <textarea
                            class="form-control"
                            id="justificativa_urgente"
                            name="justificativa_urgente"
                            rows="4"
                            placeholder="Explique por que este chamado precisa ser tratado como urgente."
                        ><?= htmlspecialchars(
                            $_POST['justificativa_urgente'] ?? '',
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?></textarea>

                        <div class="form-text">

                            A justificativa é obrigatória para chamados urgentes.

                        </div>

                    </div>

                    <div class="mb-4">

                        <label
                            for="anexos"
                            class="form-label fw-semibold"
                        >
                            Anexos
                        </label>

                        <input
                            type="file"
                            class="form-control"
                            id="anexos"
                            name="anexos[]"
                            multiple
                            accept=".xls,.xlsx,.doc,.docx,.pdf,.jpg,.jpeg"
                        >

                        <div class="form-text">

                            Formatos permitidos:
                            Excel, Word, PDF, JPG e JPEG.
                            Tamanho máximo: 10 MB por arquivo.

                        </div>

                    </div>

                    <div class="d-flex gap-2">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            Abrir chamado
                        </button>

                        <a
                            href="../dashboard/funcionario.php"
                            class="btn btn-outline-secondary"
                        >
                            Cancelar
                        </a>

                    </div>

                </form>

            </div>

        </div>

    <?php endif; ?>

</main>

<script src="../js/chamado-novo.js"></script>

</body>

</html>