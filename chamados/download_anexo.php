<?php

require_once "../config/conexao.php";
require_once "../config/protecao.php";

if (
    !isset($_SESSION['usuario_id']) ||
    !isset($_SESSION['perfil_id'])
) {
    header("Location: ../login.php");
    exit;
}

$usuarioId = (int) $_SESSION['usuario_id'];
$perfilId = (int) $_SESSION['perfil_id'];

$anexoId = (int) ($_GET['id'] ?? 0);

if ($anexoId <= 0) {
    http_response_code(400);
    die("Anexo inválido.");
}


/*
 * BUSCAR ANEXO
 */

$sql = "
    SELECT
        a.id,
        a.chamado_id,
        a.nome_original,
        a.nome_arquivo,
        a.caminho,
        a.tamanho_bytes,
        a.enviado_em,
        c.funcionario_id
    FROM anexos a
    INNER JOIN chamados c
        ON c.id = a.chamado_id
    WHERE a.id = ?
    LIMIT 1
";

$stmt = $conexao->prepare($sql);

if (!$stmt) {
    http_response_code(500);
    die("Erro ao consultar o anexo.");
}

$stmt->bind_param(
    "i",
    $anexoId
);

$stmt->execute();

$resultado = $stmt->get_result();

$anexo = $resultado->fetch_assoc();

$stmt->close();


if (!$anexo) {

    http_response_code(404);

    die("Anexo não encontrado.");
}


/*
 * VERIFICAR PERMISSÃO
 *
 * Funcionário:
 * somente seus próprios chamados.
 *
 * Equipe de TI:
 * pode acessar os chamados.
 */

if (
    $perfilId === 1 &&
    (int) $anexo['funcionario_id'] !== $usuarioId
) {

    http_response_code(403);

    die(
        "Você não tem permissão para acessar este anexo."
    );
}


/*
 * CAMINHO FÍSICO
 */

$caminhoRelativo = $anexo['caminho'];

$caminhoFisico =
    realpath(
        __DIR__ . '/../' . $caminhoRelativo
    );

$pastaUploads =
    realpath(
        __DIR__ . '/../uploads'
    );


/*
 * VERIFICAR SE O ARQUIVO REALMENTE
 * ESTÁ DENTRO DA PASTA uploads
 */

if (
    !$caminhoFisico ||
    !$pastaUploads ||
    strpos(
        $caminhoFisico,
        $pastaUploads . DIRECTORY_SEPARATOR
    ) !== 0
) {

    http_response_code(404);

    die("Arquivo não encontrado.");
}


/*
 * VERIFICAR ARQUIVO
 */

if (!is_file($caminhoFisico)) {

    http_response_code(404);

    die("Arquivo não encontrado.");
}


/*
 * DETECTAR TIPO DO ARQUIVO
 */

$finfo = new finfo(
    FILEINFO_MIME_TYPE
);

$mime = $finfo->file(
    $caminhoFisico
);

if (!$mime) {
    $mime = 'application/octet-stream';
}


/*
 * LIMPAR NOME DO ARQUIVO
 */

$nomeDownload =
    basename(
        $anexo['nome_original']
    );


/*
 * ENVIAR ARQUIVO
 */

header(
    'Content-Type: ' . $mime
);

header(
    'Content-Length: ' .
    filesize($caminhoFisico)
);

header(
    'Content-Disposition: attachment; filename="' .
    addslashes($nomeDownload) .
    '"; filename*=UTF-8\'\'' .
    rawurlencode($nomeDownload)
);

header(
    'X-Content-Type-Options: nosniff'
);

readfile($caminhoFisico);

exit;