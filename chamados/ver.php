<?php

require_once '../config/conexao.php';
require_once '../config/protecao.php';

if (!isset($_SESSION['usuario_id'], $_SESSION['perfil_id'])) {
    header('Location: ../login.php');
    exit;
}

$usuarioId = (int) $_SESSION['usuario_id'];
$perfilId  = (int) $_SESSION['perfil_id'];

$csrfToken = gerarTokenCsrf();

$chamadoId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($chamadoId <= 0) {
    header('Location: ../dashboard/ti.php');
    exit;
}

function buscarChamado(mysqli $conexao, int $chamadoId): ?array
{
    $sql = "
        SELECT
            c.*,
            f.nome AS funcionario_nome,
            f.email AS funcionario_email,
            s.nome AS setor_nome,
            r.nome AS responsavel_nome,
            r.email AS responsavel_email
        FROM chamados c
        INNER JOIN usuarios f
            ON f.id = c.funcionario_id
        INNER JOIN setores s
            ON s.id = c.setor_id
        LEFT JOIN usuarios r
            ON r.id = c.responsavel_id
        WHERE c.id = ?
        LIMIT 1
    ";

    $stmt = $conexao->prepare($sql);

    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('i', $chamadoId);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $chamado = $resultado->fetch_assoc();

    $stmt->close();

    return $chamado ?: null;
}

function formatarTamanho(int $bytes): string
{
    if ($bytes <= 0) {
        return '0 B';
    }

    $unidades = ['B', 'KB', 'MB', 'GB'];

    $indice = 0;
    $tamanho = $bytes;

    while ($tamanho >= 1024 && $indice < count($unidades) - 1) {
        $tamanho /= 1024;
        $indice++;
    }

    return number_format(
        $tamanho,
        $indice === 0 ? 0 : 2,
        ',',
        '.'
    ) . ' ' . $unidades[$indice];
}

function iconeArquivo(string $extensao): string
{
    $extensao = strtolower($extensao);

    if ($extensao === 'pdf') {
        return '📕';
    }

    if (in_array($extensao, ['doc', 'docx'])) {
        return '📘';
    }

    if (in_array($extensao, ['xls', 'xlsx'])) {
        return '📗';
    }

    if (in_array($extensao, ['jpg', 'jpeg'])) {
        return '🖼️';
    }

    return '📎';
}

function urlAnexo(string $caminho): string
{
    return '../' . ltrim($caminho, '/');
}

function validarArquivoUpload(array $arquivo): ?string
{
    $permitidos = [
        'xls',
        'xlsx',
        'doc',
        'docx',
        'pdf',
        'jpg',
        'jpeg'
    ];

    $tamanhoMaximo = 10 * 1024 * 1024;

    if ($arquivo['error'] !== UPLOAD_ERR_OK) {
        return 'Erro ao enviar o arquivo.';
    }

    if ($arquivo['size'] <= 0) {
        return 'O arquivo enviado está vazio.';
    }

    if ($arquivo['size'] > $tamanhoMaximo) {
        return 'O arquivo "' . $arquivo['name'] . '" ultrapassa o limite de 10 MB.';
    }

    $nome = $arquivo['name'];

    $extensao = strtolower(
        pathinfo($nome, PATHINFO_EXTENSION)
    );

    if (!in_array($extensao, $permitidos, true)) {
        return 'O arquivo "' . $nome . '" possui um formato não permitido.';
    }

    if (!is_uploaded_file($arquivo['tmp_name'])) {
        return 'Arquivo enviado de forma inválida.';
    }

    return null;
}

if (
    isset($_GET['ajax']) &&
    $_GET['ajax'] === 'conversa'
) {

    header('Content-Type: application/json; charset=utf-8');

    $chamado = buscarChamado(
        $conexao,
        $chamadoId
    );

    if (!$chamado) {
        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Chamado não encontrado.'
        ]);
        exit;
    }

    if (
        $perfilId === 1 &&
        (int) $chamado['funcionario_id'] !== $usuarioId
    ) {
        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Acesso negado.'
        ]);
        exit;
    }

    $sqlRespostas = "
        SELECT
            r.id,
            r.chamado_id,
            r.usuario_id,
            r.mensagem,
            r.enviado_em,
            u.nome
        FROM respostas r
        INNER JOIN usuarios u
            ON u.id = r.usuario_id
        WHERE r.chamado_id = ?
        ORDER BY r.id ASC
    ";

    $stmt = $conexao->prepare($sqlRespostas);
    $stmt->bind_param('i', $chamadoId);
    $stmt->execute();

    $resultado = $stmt->get_result();

    $respostas = [];

    while ($resposta = $resultado->fetch_assoc()) {
        $resposta['anexos'] = [];
        $respostas[$resposta['id']] = $resposta;
    }

    $stmt->close();

    $sqlAnexos = "
        SELECT
            a.id,
            a.resposta_id,
            a.nome_original,
            a.nome_arquivo,
            a.caminho,
            a.tamanho_bytes
        FROM anexos a
        WHERE a.chamado_id = ?
          AND a.resposta_id IS NOT NULL
        ORDER BY a.id ASC
    ";

    $stmt = $conexao->prepare($sqlAnexos);
    $stmt->bind_param('i', $chamadoId);
    $stmt->execute();

    $resultado = $stmt->get_result();

    while ($anexo = $resultado->fetch_assoc()) {

        $extensao = strtolower(
            pathinfo(
                $anexo['nome_original'],
                PATHINFO_EXTENSION
            )
        );

        $anexo['extensao'] = $extensao;

        $anexo['eh_imagem'] = in_array(
            $extensao,
            ['jpg', 'jpeg'],
            true
        );

        $respostaId = (int) $anexo['resposta_id'];

        if (isset($respostas[$respostaId])) {
            $respostas[$respostaId]['anexos'][] = $anexo;
        }
    }

    $stmt->close();

    $sqlAbertura = "
        SELECT
            a.id,
            a.nome_original,
            a.nome_arquivo,
            a.caminho,
            a.tamanho_bytes
        FROM anexos a
        WHERE a.chamado_id = ?
          AND a.resposta_id IS NULL
        ORDER BY a.id ASC
    ";

    $stmt = $conexao->prepare($sqlAbertura);
    $stmt->bind_param('i', $chamadoId);
    $stmt->execute();

    $resultado = $stmt->get_result();

    $anexosAbertura = [];

    while ($anexo = $resultado->fetch_assoc()) {

        $extensao = strtolower(
            pathinfo(
                $anexo['nome_original'],
                PATHINFO_EXTENSION
            )
        );

        $anexo['extensao'] = $extensao;

        $anexo['eh_imagem'] = in_array(
            $extensao,
            ['jpg', 'jpeg'],
            true
        );

        $anexosAbertura[] = $anexo;
    }

    $stmt->close();

    echo json_encode([
        'sucesso' => true,
        'respostas' => array_values($respostas),
        'anexos_abertura' => $anexosAbertura
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

$mensagemSucesso = '';
$mensagemErro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $tokenRecebido =
        $_POST['csrf_token'] ?? '';

    if (
        !validarTokenCsrf($tokenRecebido)
    ) {

        $mensagemErro =
            'Sessão de segurança inválida. Recarregue a página e tente novamente.';

        if (
            isset($_GET['ajax']) &&
            $_GET['ajax'] === 'responder'
        ) {

            header(
                'Content-Type: application/json; charset=utf-8'
            );

            echo json_encode([
                'sucesso' => false,
                'mensagem' => $mensagemErro
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

    } else {

        $acao = $_POST['acao'] ?? '';

        if ($acao === 'assumir') {

            if ($perfilId !== 2) {

                $mensagemErro = 'Você não possui permissão para assumir chamados.';

            } else {

                $conexao->begin_transaction();

                try {

                    $sql = "
                        UPDATE chamados
                        SET
                            responsavel_id = ?,
                            status = 'Em andamento',
                            atualizado_em = NOW()
                        WHERE id = ?
                          AND status = 'Aberto'
                          AND responsavel_id IS NULL
                    ";

                    $stmt = $conexao->prepare($sql);

                    $stmt->bind_param(
                        'ii',
                        $usuarioId,
                        $chamadoId
                    );

                    $stmt->execute();

                    if ($stmt->affected_rows !== 1) {
                        throw new Exception(
                            'Este chamado já foi assumido por outro técnico ou não está disponível.'
                        );
                    }

                    $stmt->close();

                    $acaoHistorico = 'Chamado assumido';

                    $stmt = $conexao->prepare("
                        INSERT INTO historico_chamados
                        (
                            chamado_id,
                            usuario_id,
                            acao,
                            detalhes
                        )
                        VALUES (?, ?, ?, ?)
                    ");

                    $detalhes = 'Chamado assumido pelo técnico.';

                    $stmt->bind_param(
                        'iiss',
                        $chamadoId,
                        $usuarioId,
                        $acaoHistorico,
                        $detalhes
                    );

                    $stmt->execute();
                    $stmt->close();

                    $conexao->commit();

                    header(
                        'Location: ver.php?id=' .
                        $chamadoId .
                        '&sucesso=assumido'
                    );

                    exit;

                } catch (Throwable $e) {

                    $conexao->rollback();

                    $mensagemErro = $e->getMessage();
                }
            }
        }

        elseif ($acao === 'transferir') {

            if ($perfilId !== 2) {

                $mensagemErro =
                    'Você não possui permissão para transferir chamados.';

            } else {

                $novoResponsavelId =
                    (int) ($_POST['novo_responsavel_id'] ?? 0);

                $motivo =
                    trim($_POST['motivo_transferencia'] ?? '');

                $chamadoAtual =
                    buscarChamado(
                        $conexao,
                        $chamadoId
                    );

                if (!$chamadoAtual) {

                    $mensagemErro =
                        'Chamado não encontrado.';

                } elseif (
                    (int) $chamadoAtual['responsavel_id'] !== $usuarioId
                ) {

                    $mensagemErro =
                        'Somente o responsável atual pode transferir este chamado.';

                } elseif ($novoResponsavelId <= 0) {

                    $mensagemErro =
                        'Selecione o novo responsável.';

                } elseif ($novoResponsavelId === $usuarioId) {

                    $mensagemErro =
                        'O chamado não pode ser transferido para você mesmo.';

                } elseif ($motivo === '') {

                    $mensagemErro =
                        'Informe o motivo da transferência.';

                } else {

                    $stmt = $conexao->prepare("
                        SELECT id, nome
                        FROM usuarios
                        WHERE id = ?
                          AND perfil_id = 2
                          AND ativo = 1
                        LIMIT 1
                    ");

                    $stmt->bind_param(
                        'i',
                        $novoResponsavelId
                    );

                    $stmt->execute();

                    $novoResponsavel =
                        $stmt->get_result()->fetch_assoc();

                    $stmt->close();

                    if (!$novoResponsavel) {

                        $mensagemErro =
                            'O técnico selecionado não está disponível.';

                    } else {

                        $conexao->begin_transaction();

                        try {

                            $stmt = $conexao->prepare("
                                UPDATE chamados
                                SET
                                    responsavel_id = ?,
                                    status = 'Em andamento',
                                    atualizado_em = NOW()
                                WHERE id = ?
                                  AND responsavel_id = ?
                                  AND status = 'Em andamento'
                            ");

                            $stmt->bind_param(
                                'iii',
                                $novoResponsavelId,
                                $chamadoId,
                                $usuarioId
                            );

                            $stmt->execute();

                            if ($stmt->affected_rows !== 1) {
                                throw new Exception(
                                    'Não foi possível transferir o chamado.'
                                );
                            }

                            $stmt->close();

                            $stmt = $conexao->prepare("
                                INSERT INTO historico_chamados
                                (
                                    chamado_id,
                                    usuario_id,
                                    acao,
                                    detalhes
                                )
                                VALUES (?, ?, ?, ?)
                            ");

                            $acaoHistorico =
                                'Chamado transferido';

                            $detalhes =
                                'Transferido para ' .
                                $novoResponsavel['nome'] .
                                '. Motivo: ' .
                                $motivo;

                            $stmt->bind_param(
                                'iiss',
                                $chamadoId,
                                $usuarioId,
                                $acaoHistorico,
                                $detalhes
                            );

                            $stmt->execute();
                            $stmt->close();

                            $conexao->commit();

                            header(
                                'Location: ver.php?id=' .
                                $chamadoId .
                                '&sucesso=transferido'
                            );

                            exit;

                        } catch (Throwable $e) {

                            $conexao->rollback();

                            $mensagemErro =
                                $e->getMessage();
                        }
                    }
                }
            }
        }

        elseif ($acao === 'resolver') {

            if ($perfilId !== 2) {

                $mensagemErro =
                    'Você não possui permissão para resolver chamados.';

            } else {

                $chamadoAtual =
                    buscarChamado(
                        $conexao,
                        $chamadoId
                    );

                if (!$chamadoAtual) {

                    $mensagemErro =
                        'Chamado não encontrado.';

                } elseif (
                    (int) $chamadoAtual['responsavel_id'] !== $usuarioId
                ) {

                    $mensagemErro =
                        'Somente o responsável atual pode resolver este chamado.';

                } elseif (
                    $chamadoAtual['status'] !== 'Em andamento'
                ) {

                    $mensagemErro =
                        'Este chamado não está em andamento.';

                } else {

                    $conexao->begin_transaction();

                    try {

                        $stmt = $conexao->prepare("
                            UPDATE chamados
                            SET
                                status = 'Esperando confirmação',
                                resolvido_em = NOW(),
                                prazo_confirmacao =
                                    DATE_ADD(NOW(), INTERVAL 24 HOUR),
                                atualizado_em = NOW()
                            WHERE id = ?
                              AND responsavel_id = ?
                              AND status = 'Em andamento'
                        ");

                        $stmt->bind_param(
                            'ii',
                            $chamadoId,
                            $usuarioId
                        );

                        $stmt->execute();

                        if ($stmt->affected_rows !== 1) {
                            throw new Exception(
                                'Não foi possível marcar o chamado como resolvido.'
                            );
                        }

                        $stmt->close();

                        $stmt = $conexao->prepare("
                            INSERT INTO historico_chamados
                            (
                                chamado_id,
                                usuario_id,
                                acao,
                                detalhes
                            )
                            VALUES (?, ?, ?, ?)
                        ");

                        $acaoHistorico =
                            'Chamado aguardando confirmação';

                        $detalhes =
                            'Técnico marcou o chamado como resolvido. Aguardando confirmação do funcionário por 24 horas.';

                        $stmt->bind_param(
                            'iiss',
                            $chamadoId,
                            $usuarioId,
                            $acaoHistorico,
                            $detalhes
                        );

                        $stmt->execute();
                        $stmt->close();

                        $conexao->commit();

                        header(
                            'Location: ver.php?id=' .
                            $chamadoId .
                            '&sucesso=resolvido'
                        );

                        exit;

                    } catch (Throwable $e) {

                        $conexao->rollback();

                        $mensagemErro =
                            $e->getMessage();
                    }
                }
            }
        }

        elseif ($acao === 'confirmar_resolucao') {

            if ($perfilId !== 1) {

                $mensagemErro =
                    'Apenas o funcionário pode confirmar a resolução.';

            } else {

                $chamadoAtual =
                    buscarChamado(
                        $conexao,
                        $chamadoId
                    );

                if (!$chamadoAtual) {

                    $mensagemErro =
                        'Chamado não encontrado.';

                } elseif (
                    (int) $chamadoAtual['funcionario_id'] !== $usuarioId
                ) {

                    $mensagemErro =
                        'Você não possui acesso a este chamado.';

                } elseif (
                    $chamadoAtual['status'] !== 'Esperando confirmação'
                ) {

                    $mensagemErro =
                        'Este chamado não está aguardando confirmação.';

                } else {

                    $conexao->begin_transaction();

                    try {

                        $stmt = $conexao->prepare("
                            UPDATE chamados
                            SET
                                status = 'Finalizado',
                                finalizado_em = NOW(),
                                atualizado_em = NOW()
                            WHERE id = ?
                              AND funcionario_id = ?
                              AND status = 'Esperando confirmação'
                        ");

                        $stmt->bind_param(
                            'ii',
                            $chamadoId,
                            $usuarioId
                        );

                        $stmt->execute();

                        if ($stmt->affected_rows !== 1) {
                            throw new Exception(
                                'Não foi possível finalizar o chamado.'
                            );
                        }

                        $stmt->close();

                        $stmt = $conexao->prepare("
                            INSERT INTO historico_chamados
                            (
                                chamado_id,
                                usuario_id,
                                acao,
                                detalhes
                            )
                            VALUES (?, ?, ?, ?)
                        ");

                        $acaoHistorico =
                            'Resolução confirmada';

                        $detalhes =
                            'Funcionário confirmou que o problema foi resolvido.';

                        $stmt->bind_param(
                            'iiss',
                            $chamadoId,
                            $usuarioId,
                            $acaoHistorico,
                            $detalhes
                        );

                        $stmt->execute();
                        $stmt->close();

                        $conexao->commit();

                        header(
                            'Location: ver.php?id=' .
                            $chamadoId .
                            '&sucesso=confirmado'
                        );

                        exit;

                    } catch (Throwable $e) {

                        $conexao->rollback();

                        $mensagemErro =
                            $e->getMessage();
                    }
                }
            }
        }

        elseif ($acao === 'problema_nao_resolvido') {

            if ($perfilId !== 1) {

                $mensagemErro =
                    'Apenas o funcionário pode informar que o problema não foi resolvido.';

            } else {

                $justificativa =
                    trim(
                        $_POST['justificativa'] ?? ''
                    );

                $chamadoAtual =
                    buscarChamado(
                        $conexao,
                        $chamadoId
                    );

                if (!$chamadoAtual) {

                    $mensagemErro =
                        'Chamado não encontrado.';

                } elseif (
                    (int) $chamadoAtual['funcionario_id'] !== $usuarioId
                ) {

                    $mensagemErro =
                        'Você não possui acesso a este chamado.';

                } elseif (
                    $chamadoAtual['status'] !== 'Esperando confirmação'
                ) {

                    $mensagemErro =
                        'Este chamado não está aguardando confirmação.';

                } elseif ($justificativa === '') {

                    $mensagemErro =
                        'Informe o motivo pelo qual o problema não foi resolvido.';

                } else {

                    $conexao->begin_transaction();

                    try {

                        $stmt = $conexao->prepare("
                            UPDATE chamados
                            SET
                                status = 'Em andamento',
                                prazo_confirmacao = NULL,
                                atualizado_em = NOW()
                            WHERE id = ?
                              AND funcionario_id = ?
                              AND status = 'Esperando confirmação'
                        ");

                        $stmt->bind_param(
                            'ii',
                            $chamadoId,
                            $usuarioId
                        );

                        $stmt->execute();

                        if ($stmt->affected_rows !== 1) {
                            throw new Exception(
                                'Não foi possível atualizar o chamado.'
                            );
                        }

                        $stmt->close();

                        $mensagem =
                            'O problema não foi resolvido. ' .
                            $justificativa;

                        $stmt = $conexao->prepare("
                            INSERT INTO respostas
                            (
                                chamado_id,
                                usuario_id,
                                mensagem
                            )
                            VALUES (?, ?, ?)
                        ");

                        $stmt->bind_param(
                            'iis',
                            $chamadoId,
                            $usuarioId,
                            $mensagem
                        );

                        $stmt->execute();
                        $stmt->close();

                        $stmt = $conexao->prepare("
                            INSERT INTO historico_chamados
                            (
                                chamado_id,
                                usuario_id,
                                acao,
                                detalhes
                            )
                            VALUES (?, ?, ?, ?)
                        ");

                        $acaoHistorico =
                            'Problema não resolvido';

                        $detalhes =
                            $justificativa;

                        $stmt->bind_param(
                            'iiss',
                            $chamadoId,
                            $usuarioId,
                            $acaoHistorico,
                            $detalhes
                        );

                        $stmt->execute();
                        $stmt->close();

                        $conexao->commit();

                        header(
                            'Location: ver.php?id=' .
                            $chamadoId .
                            '&aba=conversa&sucesso=nao_resolvido'
                        );

                        exit;

                    } catch (Throwable $e) {

                        $conexao->rollback();

                        $mensagemErro =
                            $e->getMessage();
                    }
                }
            }
        }

        elseif ($acao === 'responder') {

            $chamadoAtual =
                buscarChamado(
                    $conexao,
                    $chamadoId
                );

            if (!$chamadoAtual) {

                $mensagemErro =
                    'Chamado não encontrado.';

            } elseif (
                $chamadoAtual['status'] === 'Finalizado' ||
                $chamadoAtual['status'] === 'Cancelado'
            ) {

                $mensagemErro =
                    'Não é possível responder a este chamado.';

            } elseif (
                $perfilId === 1 &&
                (int) $chamadoAtual['funcionario_id'] !== $usuarioId
            ) {

                $mensagemErro =
                    'Você não possui acesso a este chamado.';

            } elseif (
                $perfilId === 2 &&
                (int) $chamadoAtual['responsavel_id'] !== $usuarioId
            ) {

                $mensagemErro =
                    'Somente o técnico responsável pode responder este chamado.';

            } else {

                $mensagem =
                    trim($_POST['mensagem'] ?? '');

                $arquivos =
                    $_FILES['anexos'] ?? null;

                $temMensagem =
                    $mensagem !== '';

                $temArquivo = false;

                if (
                    $arquivos &&
                    isset($arquivos['name']) &&
                    is_array($arquivos['name'])
                ) {

                    foreach ($arquivos['name'] as $nome) {

                        if ($nome !== '') {
                            $temArquivo = true;
                            break;
                        }
                    }
                }

                if (!$temMensagem && !$temArquivo) {

                    $mensagemErro =
                        'Digite uma mensagem ou selecione um arquivo.';

                } else {

                    $erroArquivo = null;

                    if ($temArquivo) {

                        for (
                            $i = 0;
                            $i < count($arquivos['name']);
                            $i++
                        ) {

                            if (
                                $arquivos['name'][$i] === ''
                            ) {
                                continue;
                            }

                            $arquivo = [
                                'name' =>
                                    $arquivos['name'][$i],
                                'type' =>
                                    $arquivos['type'][$i],
                                'tmp_name' =>
                                    $arquivos['tmp_name'][$i],
                                'error' =>
                                    $arquivos['error'][$i],
                                'size' =>
                                    $arquivos['size'][$i]
                            ];

                            $erroArquivo =
                                validarArquivoUpload(
                                    $arquivo
                                );

                            if ($erroArquivo) {
                                break;
                            }
                        }
                    }

                    if ($erroArquivo) {

                        $mensagemErro =
                            $erroArquivo;

                    } else {

                        $conexao->begin_transaction();

                        $arquivosSalvos = [];

                        try {

                            $stmt = $conexao->prepare("
                                INSERT INTO respostas
                                (
                                    chamado_id,
                                    usuario_id,
                                    mensagem
                                )
                                VALUES (?, ?, ?)
                            ");

                            $stmt->bind_param(
                                'iis',
                                $chamadoId,
                                $usuarioId,
                                $mensagem
                            );

                            $stmt->execute();

                            $respostaId =
                                $conexao->insert_id;

                            $stmt->close();

                            if ($temArquivo) {

                                $pastaRelativa =
                                    'uploads/chamados/' .
                                    $chamadoId;

                                $pastaFisica =
                                    __DIR__ .
                                    '/../' .
                                    $pastaRelativa;

                                if (
                                    !is_dir($pastaFisica) &&
                                    !mkdir(
                                        $pastaFisica,
                                        0755,
                                        true
                                    )
                                ) {

                                    throw new Exception(
                                        'Não foi possível criar a pasta de uploads.'
                                    );
                                }

                                for (
                                    $i = 0;
                                    $i < count($arquivos['name']);
                                    $i++
                                ) {

                                    if (
                                        $arquivos['name'][$i] === ''
                                    ) {
                                        continue;
                                    }

                                    $arquivo = [
                                        'name' =>
                                            $arquivos['name'][$i],
                                        'type' =>
                                            $arquivos['type'][$i],
                                        'tmp_name' =>
                                            $arquivos['tmp_name'][$i],
                                        'error' =>
                                            $arquivos['error'][$i],
                                        'size' =>
                                            $arquivos['size'][$i]
                                    ];

                                    $extensao =
                                        strtolower(
                                            pathinfo(
                                                $arquivo['name'],
                                                PATHINFO_EXTENSION
                                            )
                                        );

                                    $nomeArquivo =
                                        bin2hex(
                                            random_bytes(16)
                                        ) .
                                        '.' .
                                        $extensao;

                                    $caminhoFisico =
                                        $pastaFisica .
                                        '/' .
                                        $nomeArquivo;

                                    $caminhoBanco =
                                        $pastaRelativa .
                                        '/' .
                                        $nomeArquivo;

                                    if (
                                        !move_uploaded_file(
                                            $arquivo['tmp_name'],
                                            $caminhoFisico
                                        )
                                    ) {

                                        throw new Exception(
                                            'Não foi possível salvar o arquivo "' .
                                            $arquivo['name'] .
                                            '".'
                                        );
                                    }

                                    $arquivosSalvos[] =
                                        $caminhoFisico;

                                    $stmt = $conexao->prepare("
                                        INSERT INTO anexos
                                        (
                                            chamado_id,
                                            resposta_id,
                                            enviado_por,
                                            nome_original,
                                            nome_arquivo,
                                            caminho,
                                            tamanho_bytes
                                        )
                                        VALUES (?, ?, ?, ?, ?, ?, ?)
                                    ");

                                    $tamanho =
                                        (int) $arquivo['size'];

                                    $stmt->bind_param(
                                        'iiisssi',
                                        $chamadoId,
                                        $respostaId,
                                        $usuarioId,
                                        $arquivo['name'],
                                        $nomeArquivo,
                                        $caminhoBanco,
                                        $tamanho
                                    );

                                    $stmt->execute();
                                    $stmt->close();
                                }
                            }

                            $stmt = $conexao->prepare("
                                UPDATE chamados
                                SET atualizado_em = NOW()
                                WHERE id = ?
                            ");

                            $stmt->bind_param(
                                'i',
                                $chamadoId
                            );

                            $stmt->execute();
                            $stmt->close();

                            $stmt = $conexao->prepare("
                                INSERT INTO historico_chamados
                                (
                                    chamado_id,
                                    usuario_id,
                                    acao,
                                    detalhes
                                )
                                VALUES (?, ?, ?, ?)
                            ");

                            $acaoHistorico =
                                'Resposta adicionada';

                            $detalhes =
                                'Nova mensagem adicionada à conversa.';

                            $stmt->bind_param(
                                'iiss',
                                $chamadoId,
                                $usuarioId,
                                $acaoHistorico,
                                $detalhes
                            );

                            $stmt->execute();
                            $stmt->close();

                            $conexao->commit();

                            if (
                                isset($_GET['ajax']) &&
                                $_GET['ajax'] === 'responder'
                            ) {

                                header(
                                    'Content-Type: application/json; charset=utf-8'
                                );

                                echo json_encode([
                                    'sucesso' => true,
                                    'mensagem' =>
                                        'Resposta enviada com sucesso.'
                                ], JSON_UNESCAPED_UNICODE);

                                exit;
                            }

                            header(
                                'Location: ver.php?id=' .
                                $chamadoId .
                                '&aba=conversa&sucesso=resposta'
                            );

                            exit;

                        } catch (Throwable $e) {

                            $conexao->rollback();

                            foreach (
                                $arquivosSalvos
                                as $arquivoSalvo
                            ) {

                                if (
                                    is_file($arquivoSalvo)
                                ) {
                                    @unlink(
                                        $arquivoSalvo
                                    );
                                }
                            }

                            $mensagemErro =
                                $e->getMessage();
                        }
                    }
                }
            }

            if (
                isset($_GET['ajax']) &&
                $_GET['ajax'] === 'responder'
            ) {

                header(
                    'Content-Type: application/json; charset=utf-8'
                );

                echo json_encode([
                    'sucesso' => false,
                    'mensagem' =>
                        $mensagemErro ?: 'Não foi possível enviar a resposta.'
                ], JSON_UNESCAPED_UNICODE);

                exit;
            }
        }
    }
}

if (isset($_GET['sucesso'])) {

    switch ($_GET['sucesso']) {

        case 'assumido':
            $mensagemSucesso =
                'Chamado assumido com sucesso.';
            break;

        case 'transferido':
            $mensagemSucesso =
                'Chamado transferido com sucesso.';
            break;

        case 'resolvido':
            $mensagemSucesso =
                'Chamado marcado como resolvido. Aguardando confirmação do funcionário.';
            break;

        case 'confirmado':
            $mensagemSucesso =
                'Resolução confirmada. Chamado finalizado.';
            break;

        case 'nao_resolvido':
            $mensagemSucesso =
                'Chamado voltou para Em andamento.';
            break;

        case 'resposta':
            $mensagemSucesso =
                'Resposta enviada com sucesso.';
            break;
    }
}

$chamado = buscarChamado(
    $conexao,
    $chamadoId
);

if (!$chamado) {
    header('Location: ../dashboard/ti.php');
    exit;
}

if (
    $perfilId === 1 &&
    (int) $chamado['funcionario_id'] !== $usuarioId
) {
    header('Location: ../dashboard/funcionario.php');
    exit;
}

$tecnicos = [];

if ($perfilId === 2) {

    $resultadoTecnicos =
        $conexao->query("
            SELECT
                id,
                nome
            FROM usuarios
            WHERE perfil_id = 2
              AND ativo = 1
            ORDER BY nome ASC
        ");

    if ($resultadoTecnicos) {

        while (
            $tecnico =
                $resultadoTecnicos->fetch_assoc()
        ) {

            $tecnicos[] =
                $tecnico;
        }
    }
}

$respostas = [];

$stmt = $conexao->prepare("
    SELECT
        r.id,
        r.chamado_id,
        r.usuario_id,
        r.mensagem,
        r.enviado_em,
        u.nome
    FROM respostas r
    INNER JOIN usuarios u
        ON u.id = r.usuario_id
    WHERE r.chamado_id = ?
    ORDER BY r.id ASC
");

$stmt->bind_param(
    'i',
    $chamadoId
);

$stmt->execute();

$resultado =
    $stmt->get_result();

while (
    $resposta =
        $resultado->fetch_assoc()
) {

    $resposta['anexos'] = [];

    $respostas[] =
        $resposta;
}

$stmt->close();

$anexosPorResposta = [];

$stmt = $conexao->prepare("
    SELECT
        id,
        resposta_id,
        nome_original,
        nome_arquivo,
        caminho,
        tamanho_bytes
    FROM anexos
    WHERE chamado_id = ?
      AND resposta_id IS NOT NULL
    ORDER BY id ASC
");

$stmt->bind_param(
    'i',
    $chamadoId
);

$stmt->execute();

$resultado =
    $stmt->get_result();

while (
    $anexo =
        $resultado->fetch_assoc()
) {

    $extensao =
        strtolower(
            pathinfo(
                $anexo['nome_original'],
                PATHINFO_EXTENSION
            )
        );

    $anexo['extensao'] =
        $extensao;

    $anexo['eh_imagem'] =
        in_array(
            $extensao,
            ['jpg', 'jpeg'],
            true
        );

    $anexosPorResposta[
        (int) $anexo['resposta_id']
    ][] = $anexo;
}

$stmt->close();

foreach ($respostas as &$resposta) {

    $idResposta =
        (int) $resposta['id'];

    $resposta['anexos'] =
        $anexosPorResposta[
            $idResposta
        ] ?? [];
}

unset($resposta);

$anexosAbertura = [];

$stmt = $conexao->prepare("
    SELECT
        id,
        nome_original,
        nome_arquivo,
        caminho,
        tamanho_bytes
    FROM anexos
    WHERE chamado_id = ?
      AND resposta_id IS NULL
    ORDER BY id ASC
");

$stmt->bind_param(
    'i',
    $chamadoId
);

$stmt->execute();

$resultado =
    $stmt->get_result();

while (
    $anexo =
        $resultado->fetch_assoc()
) {

    $extensao =
        strtolower(
            pathinfo(
                $anexo['nome_original'],
                PATHINFO_EXTENSION
            )
        );

    $anexo['extensao'] =
        $extensao;

    $anexo['eh_imagem'] =
        in_array(
            $extensao,
            ['jpg', 'jpeg'],
            true
        );

    $anexosAbertura[] =
        $anexo;
}

$stmt->close();

$historico = [];

$stmt = $conexao->prepare("
    SELECT
        h.id,
        h.acao,
        h.detalhes,
        h.criado_em,
        u.nome AS usuario_nome
    FROM historico_chamados h
    LEFT JOIN usuarios u
        ON u.id = h.usuario_id
    WHERE h.chamado_id = ?
    ORDER BY h.id DESC
");

$stmt->bind_param(
    'i',
    $chamadoId
);

$stmt->execute();

$resultado =
    $stmt->get_result();

while (
    $item =
        $resultado->fetch_assoc()
) {

    $historico[] =
        $item;
}

$stmt->close();

$abaInicial =
    $_GET['aba'] ?? 'informacoes';

if (
    !in_array(
        $abaInicial,
        ['informacoes', 'conversa', 'historico'],
        true
    )
) {
    $abaInicial = 'informacoes';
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
        Chamado #<?= (int) $chamadoId ?> - HelpDesk
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="../css/chamado.ver.css"
    >

</head>

<body>

<nav class="navbar navbar-dark">

    <div class="container">

        <a
            href="<?= $perfilId === 2
                ? '../dashboard/ti.php'
                : '../dashboard/funcionario.php' ?>"
            class="navbar-brand"
        >

            <img
                src="../assets/img/logo-helpdesk.jpg"
                alt="Chamados TI - Suporte Técnico"
                class="logo-chamado-ver"
            >

        </a>

        <a
            href="<?= $perfilId === 2
                ? '../dashboard/ti.php'
                : '../dashboard/funcionario.php' ?>"
            class="btn btn-outline-light btn-sm"
        >
            ← Voltar
        </a>

    </div>

</nav>

<div class="container-chamado">

    <div class="cabecalho-chamado">

        <div>

            <h2 class="mb-1">
                Chamado #<?= (int) $chamado['id'] ?>
            </h2>

            <span class="text-muted">
                <?= htmlspecialchars(
                    $chamado['titulo']
                ) ?>
            </span>

        </div>

    </div>

    <?php if ($mensagemSucesso): ?>

        <div class="alert alert-success">

            <?= htmlspecialchars(
                $mensagemSucesso
            ) ?>

        </div>

    <?php endif; ?>

    <?php if ($mensagemErro): ?>

        <div class="alert alert-danger">

            <?= htmlspecialchars(
                $mensagemErro
            ) ?>

        </div>

    <?php endif; ?>

    <div class="acoes-chamado">

        <?php if ($perfilId === 2): ?>

            <?php if (
                $chamado['status'] === 'Aberto' &&
                empty($chamado['responsavel_id'])
            ): ?>

                <div class="acao-principal">

                    <div>

                        <strong>
                            Chamado aguardando atendimento
                        </strong>

                        <p>
                            Este chamado ainda não possui
                            um técnico responsável.
                        </p>

                    </div>

                    <form
                        method="POST"
                        onsubmit="return confirm('Tem certeza que deseja assumir este chamado?');"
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

                        <input
                            type="hidden"
                            name="acao"
                            value="assumir"
                        >

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            👤 Assumir chamado
                        </button>

                    </form>

                </div>

            <?php endif; ?>

            <?php if (
                $chamado['status'] === 'Em andamento' &&
                (int) $chamado['responsavel_id'] === $usuarioId
            ): ?>

                <div class="acao-principal">

                    <div>

                        <strong>
                            Você é o responsável por este chamado
                        </strong>

                        <p>
                            O atendimento está em andamento.
                        </p>

                    </div>

                    <form
                        method="POST"
                        onsubmit="return confirm('Tem certeza que deseja marcar este chamado como resolvido?');"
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

                        <input
                            type="hidden"
                            name="acao"
                            value="resolver"
                        >

                        <button
                            type="submit"
                            class="btn btn-success"
                        >
                            ✓ Marcar como resolvido
                        </button>

                    </form>

                </div>

                <div class="transferencia-box">

                    <h6>
                        Transferir chamado
                    </h6>

                    <form method="POST">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars(
                                $csrfToken,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                        >

                        <input
                            type="hidden"
                            name="acao"
                            value="transferir"
                        >

                        <div class="row g-3">

                            <div class="col-md-5">

                                <label class="form-label">
                                    Novo responsável
                                </label>

                                <select
                                    name="novo_responsavel_id"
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

                                        <?php if (
                                            (int) $tecnico['id'] !==
                                            $usuarioId
                                        ): ?>

                                            <option
                                                value="<?= (int) $tecnico['id'] ?>"
                                            >
                                                <?= htmlspecialchars(
                                                    $tecnico['nome']
                                                ) ?>
                                            </option>

                                        <?php endif; ?>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                            <div class="col-md-5">

                                <label class="form-label">
                                    Motivo da transferência
                                </label>

                                <input
                                    type="text"
                                    name="motivo_transferencia"
                                    class="form-control"
                                    placeholder="Informe o motivo"
                                    required
                                >

                            </div>

                            <div class="col-md-2 d-flex align-items-end">

                                <button
                                    type="submit"
                                    class="btn btn-outline-primary w-100"
                                >
                                    Transferir
                                </button>

                            </div>

                        </div>

                    </form>

                </div>

            <?php endif; ?>

        <?php endif; ?>

        <?php if (
            $perfilId === 1 &&
            $chamado['status'] === 'Esperando confirmação'
        ): ?>

            <div class="acao-principal">

                <div>

                    <strong>
                        O técnico informou que o problema foi resolvido.
                    </strong>

                    <p>
                        Confirme a resolução ou informe que
                        o problema continua.
                    </p>

                </div>

            </div>

            <div class="row g-3">

                <div class="col-md-6">

                    <form
                        method="POST"
                        onsubmit="return confirm('Confirmar que o problema foi resolvido?');"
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

                        <input
                            type="hidden"
                            name="acao"
                            value="confirmar_resolucao"
                        >

                        <button
                            type="submit"
                            class="btn btn-success w-100"
                        >
                            ✓ Confirmar resolução
                        </button>

                    </form>

                </div>

                <div class="col-md-6">

                    <form method="POST">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars(
                                $csrfToken,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                        >

                        <input
                            type="hidden"
                            name="acao"
                            value="problema_nao_resolvido"
                        >

                        <textarea
                            name="justificativa"
                            class="form-control mb-2"
                            rows="2"
                            placeholder="Explique o que ainda não foi resolvido"
                            required
                        ></textarea>

                        <button
                            type="submit"
                            class="btn btn-outline-danger w-100"
                        >
                            Problema não resolvido
                        </button>

                    </form>

                </div>

            </div>

        <?php endif; ?>

    </div>

    <div class="card card-chamado">

        <div class="card-body">

            <ul
                class="nav nav-tabs mb-4"
                role="tablist"
            >

                <li class="nav-item">

                    <button
                        class="nav-link <?= $abaInicial === 'informacoes' ? 'active' : '' ?>"
                        data-bs-toggle="tab"
                        data-bs-target="#informacoes-pane"
                        type="button"
                    >
                        Informações
                    </button>

                </li>

                <li class="nav-item">

                    <button
                        class="nav-link <?= $abaInicial === 'conversa' ? 'active' : '' ?>"
                        data-bs-toggle="tab"
                        data-bs-target="#conversa-pane"
                        type="button"
                    >
                        Conversa
                    </button>

                </li>

                <li class="nav-item">

                    <button
                        class="nav-link <?= $abaInicial === 'historico' ? 'active' : '' ?>"
                        data-bs-toggle="tab"
                        data-bs-target="#historico-pane"
                        type="button"
                    >
                        Histórico
                    </button>

                </li>

            </ul>

            <div class="tab-content">

                <div
                    class="tab-pane fade <?= $abaInicial === 'informacoes' ? 'show active' : '' ?>"
                    id="informacoes-pane"
                >

                    <div class="row g-4">

                        <div class="col-md-6">

                            <strong>
                                Funcionário
                            </strong>

                            <p>
                                <?= htmlspecialchars(
                                    $chamado['funcionario_nome']
                                ) ?>
                            </p>

                        </div>

                        <div class="col-md-6">

                            <strong>
                                Setor
                            </strong>

                            <p>
                                <?= htmlspecialchars(
                                    $chamado['setor_nome']
                                ) ?>
                            </p>

                        </div>

                        <div class="col-md-4">

                            <strong>
                                Categoria
                            </strong>

                            <p>
                                <?= htmlspecialchars(
                                    $chamado['categoria']
                                ) ?>
                            </p>

                        </div>

                        <div class="col-md-4">

                            <strong>
                                Prioridade
                            </strong>

                            <p>
                                <?= htmlspecialchars(
                                    $chamado['prioridade']
                                ) ?>
                            </p>

                        </div>

                        <div class="col-md-4">

                            <strong>
                                Status
                            </strong>

                            <p>

                                <span class="status-badge">

                                    <?= htmlspecialchars(
                                        $chamado['status']
                                    ) ?>

                                </span>

                            </p>

                        </div>

                        <div class="col-md-6">

                            <strong>
                                Responsável
                            </strong>

                            <p>

                                <?php if (
                                    !empty(
                                        $chamado['responsavel_nome']
                                    )
                                ): ?>

                                    <?= htmlspecialchars(
                                        $chamado['responsavel_nome']
                                    ) ?>

                                <?php else: ?>

                                    <span class="text-muted">
                                        Não atribuído
                                    </span>

                                <?php endif; ?>

                            </p>

                        </div>

                        <div class="col-md-6">

                            <strong>
                                Criado em
                            </strong>

                            <p>
                                <?= htmlspecialchars(
                                    $chamado['criado_em']
                                ) ?>
                            </p>

                        </div>

                        <div class="col-12">

                            <strong>
                                Título
                            </strong>

                            <p>
                                <?= htmlspecialchars(
                                    $chamado['titulo']
                                ) ?>
                            </p>

                        </div>

                        <div class="col-12">

                            <strong>
                                Descrição
                            </strong>

                            <div class="mt-2">

                                <?= nl2br(
                                    htmlspecialchars(
                                        $chamado['descricao']
                                    )
                                ) ?>

                            </div>

                        </div>

                        <?php if (
                            !empty(
                                $chamado['justificativa_urgente']
                            )
                        ): ?>

                            <div class="col-12">

                                <strong>
                                    Justificativa da prioridade urgente
                                </strong>

                                <p class="mt-2">

                                    <?= nl2br(
                                        htmlspecialchars(
                                            $chamado['justificativa_urgente']
                                        )
                                    ) ?>

                                </p>

                            </div>

                        <?php endif; ?>

                        <?php if (
                            !empty(
                                $chamado['motivo_cancelamento']
                            )
                        ): ?>

                            <div class="col-12">

                                <strong>
                                    Motivo do cancelamento
                                </strong>

                                <p class="mt-2 text-danger">

                                    <?= nl2br(
                                        htmlspecialchars(
                                            $chamado['motivo_cancelamento']
                                        )
                                    ) ?>

                                </p>

                            </div>

                        <?php endif; ?>

                    </div>

                </div>

                <div
                    class="tab-pane fade <?= $abaInicial === 'conversa' ? 'show active' : '' ?>"
                    id="conversa-pane"
                >

                    <div
                        id="conversa"
                        class="conversa-box"
                    >

                        <?php if (
                            count($anexosAbertura) > 0
                        ): ?>

                            <div class="mensagem-card">

                                <div class="mb-2">

                                    <strong>
                                        Anexos da abertura
                                    </strong>

                                </div>

                                <?php foreach (
                                    $anexosAbertura
                                    as $anexo
                                ): ?>

                                    <?php if (
                                        $anexo['eh_imagem']
                                    ): ?>

                                        <a
                                            href="<?= htmlspecialchars(
                                                urlAnexo(
                                                    $anexo['caminho']
                                                )
                                            ) ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >

                                            <img
                                                src="<?= htmlspecialchars(
                                                    urlAnexo(
                                                        $anexo['caminho']
                                                    )
                                                ) ?>"
                                                alt="<?= htmlspecialchars(
                                                    $anexo['nome_original']
                                                ) ?>"
                                                class="anexo-imagem"
                                            >

                                        </a>

                                    <?php else: ?>

                                        <a
                                            href="<?= htmlspecialchars(
                                                urlAnexo(
                                                    $anexo['caminho']
                                                )
                                            ) ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="arquivo-card"
                                            download
                                        >

                                            <div class="arquivo-icone">

                                                <?= iconeArquivo(
                                                    $anexo['extensao']
                                                ) ?>

                                            </div>

                                            <div class="arquivo-info">

                                                <div class="arquivo-nome">

                                                    <?= htmlspecialchars(
                                                        $anexo['nome_original']
                                                    ) ?>

                                                </div>

                                                <div class="arquivo-tamanho">

                                                    <?= formatarTamanho(
                                                        (int) $anexo['tamanho_bytes']
                                                    ) ?>

                                                </div>

                                            </div>

                                        </a>

                                    <?php endif; ?>

                                <?php endforeach; ?>

                            </div>

                        <?php endif; ?>

                        <?php foreach (
                            $respostas
                            as $resposta
                        ): ?>

                            <div class="mensagem-card">

                                <div class="d-flex justify-content-between mb-2">

                                    <strong>

                                        <?= htmlspecialchars(
                                            $resposta['nome']
                                        ) ?>

                                    </strong>

                                    <small class="text-muted">

                                        <?= htmlspecialchars(
                                            $resposta['enviado_em']
                                        ) ?>

                                    </small>

                                </div>

                                <?php if (
                                    $resposta['mensagem'] !== ''
                                ): ?>

                                    <div class="mensagem-texto">

                                        <?= nl2br(
                                            htmlspecialchars(
                                                $resposta['mensagem']
                                            )
                                        ) ?>

                                    </div>

                                <?php endif; ?>

                                <?php foreach (
                                    $resposta['anexos']
                                    as $anexo
                                ): ?>

                                    <?php if (
                                        $anexo['eh_imagem']
                                    ): ?>

                                        <a
                                            href="<?= htmlspecialchars(
                                                urlAnexo(
                                                    $anexo['caminho']
                                                )
                                            ) ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >

                                            <img
                                                src="<?= htmlspecialchars(
                                                    urlAnexo(
                                                        $anexo['caminho']
                                                    )
                                                ) ?>"
                                                alt="<?= htmlspecialchars(
                                                    $anexo['nome_original']
                                                ) ?>"
                                                class="anexo-imagem"
                                            >

                                        </a>

                                    <?php else: ?>

                                        <a
                                            href="<?= htmlspecialchars(
                                                urlAnexo(
                                                    $anexo['caminho']
                                                )
                                            ) ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="arquivo-card"
                                            download
                                        >

                                            <div class="arquivo-icone">

                                                <?= iconeArquivo(
                                                    $anexo['extensao']
                                                ) ?>

                                            </div>

                                            <div class="arquivo-info">

                                                <div class="arquivo-nome">

                                                    <?= htmlspecialchars(
                                                        $anexo['nome_original']
                                                    ) ?>

                                                </div>

                                                <div class="arquivo-tamanho">

                                                    <?= formatarTamanho(
                                                        (int) $anexo['tamanho_bytes']
                                                    ) ?>

                                                </div>

                                            </div>

                                        </a>

                                    <?php endif; ?>

                                <?php endforeach; ?>

                            </div>

                        <?php endforeach; ?>

                        <?php if (
                            count($respostas) === 0 &&
                            count($anexosAbertura) === 0
                        ): ?>

                            <div class="text-center text-muted py-5">

                                Nenhuma mensagem ainda.

                            </div>

                        <?php endif; ?>

                    </div>

                    <?php if (
                        $chamado['status'] !== 'Finalizado' &&
                        $chamado['status'] !== 'Cancelado'
                    ): ?>

                        <form
                            method="POST"
                            enctype="multipart/form-data"
                            id="form-resposta"
                            class="mt-4"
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

                            <input
                                type="hidden"
                                name="acao"
                                value="responder"
                            >

                            <div class="mb-3">

                                <label
                                    for="mensagem"
                                    class="form-label"
                                >
                                    Mensagem
                                </label>

                                <textarea
                                    name="mensagem"
                                    id="mensagem"
                                    class="form-control"
                                    rows="4"
                                    placeholder="Digite sua mensagem..."
                                ></textarea>

                            </div>

                            <div class="mb-3">

                                <label
                                    for="anexos"
                                    class="form-label"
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

                                    Excel, Word, PDF, JPG ou JPEG.
                                    Máximo de 10 MB por arquivo.

                                </div>

                            </div>

                            <div
                                id="arquivos-selecionados"
                                class="arquivos-selecionados"
                            ></div>

                            <button
                                type="submit"
                                class="btn btn-primary mt-3"
                            >
                                Enviar resposta
                            </button>

                        </form>

                    <?php else: ?>

                        <div class="alert alert-secondary mt-4 mb-0">

                            Este chamado não aceita novas respostas.

                        </div>

                    <?php endif; ?>

                </div>

                <div
                    class="tab-pane fade <?= $abaInicial === 'historico' ? 'show active' : '' ?>"
                    id="historico-pane"
                >

                    <?php if (
                        count($historico) > 0
                    ): ?>

                        <?php foreach (
                            $historico
                            as $item
                        ): ?>

                            <div class="historico-item">

                                <strong>

                                    <?= htmlspecialchars(
                                        $item['acao']
                                    ) ?>

                                </strong>

                                <?php if (
                                    !empty(
                                        $item['detalhes']
                                    )
                                ): ?>

                                    <div class="mt-1">

                                        <?= nl2br(
                                            htmlspecialchars(
                                                $item['detalhes']
                                            )
                                        ) ?>

                                    </div>

                                <?php endif; ?>

                                <div class="historico-data mt-1">

                                    <?= htmlspecialchars(
                                        $item['usuario_nome']
                                        ?? 'Sistema'
                                    ) ?>

                                    ·

                                    <?= htmlspecialchars(
                                        $item['criado_em']
                                    ) ?>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <div class="text-center text-muted py-5">

                            Nenhum registro no histórico.

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

</div>

<script>

window.verChamadoConfig = {
    chamadoId:
        <?= (int) $chamadoId ?>,
    abaInicial:
        <?= json_encode(
            $abaInicial,
            JSON_UNESCAPED_UNICODE
        ) ?>,
    ultimaRespostaId:
        <?= !empty($respostas)
            ? (int) $respostas[count($respostas) - 1]['id']
            : 0 ?>
};

</script>

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"
></script>

<script src="../js/chamado.ver.js"></script>

</body>
</html>