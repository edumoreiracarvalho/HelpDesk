<?php

require_once "../config/conexao.php";
require_once "../config/protecao.php";

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario_id'], $_SESSION['perfil_id'])) {
    http_response_code(401);

    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Usuário não autenticado.'
    ]);

    exit;
}

$usuarioId = (int) $_SESSION['usuario_id'];
$perfilId = (int) $_SESSION['perfil_id'];
$chamadoId = (int) ($_GET['id'] ?? 0);

if ($chamadoId <= 0) {
    http_response_code(400);

    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Chamado inválido.'
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| VERIFICA SE O CHAMADO EXISTE
|--------------------------------------------------------------------------
*/

$sqlChamado = "
    SELECT
        id,
        funcionario_id
    FROM chamados
    WHERE id = ?
    LIMIT 1
";

$stmtChamado = $conexao->prepare($sqlChamado);

if (!$stmtChamado) {
    http_response_code(500);

    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Erro ao consultar o chamado.'
    ]);

    exit;
}

$stmtChamado->bind_param("i", $chamadoId);
$stmtChamado->execute();

$resultadoChamado = $stmtChamado->get_result();
$chamado = $resultadoChamado->fetch_assoc();

$stmtChamado->close();


if (!$chamado) {
    http_response_code(404);

    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Chamado não encontrado.'
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| FUNCIONÁRIO SÓ PODE VISUALIZAR O PRÓPRIO CHAMADO
|--------------------------------------------------------------------------
*/

if (
    $perfilId === 1 &&
    (int) $chamado['funcionario_id'] !== $usuarioId
) {
    http_response_code(403);

    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Acesso não autorizado.'
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| BUSCAR RESPOSTAS
|--------------------------------------------------------------------------
*/

$sqlRespostas = "
    SELECT
        r.id,
        r.mensagem,
        r.enviado_em,
        r.usuario_id,
        u.nome AS usuario_nome
    FROM respostas r
    INNER JOIN usuarios u
        ON u.id = r.usuario_id
    WHERE r.chamado_id = ?
    ORDER BY r.enviado_em ASC, r.id ASC
";

$stmtRespostas = $conexao->prepare($sqlRespostas);

if (!$stmtRespostas) {
    http_response_code(500);

    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Erro ao consultar as respostas.'
    ]);

    exit;
}

$stmtRespostas->bind_param("i", $chamadoId);
$stmtRespostas->execute();

$resultadoRespostas = $stmtRespostas->get_result();

$respostas = [];


/*
|--------------------------------------------------------------------------
| BUSCAR RESPOSTAS E SEUS ANEXOS
|--------------------------------------------------------------------------
*/

while ($resposta = $resultadoRespostas->fetch_assoc()) {

    $respostaId = (int) $resposta['id'];

    $respostaAtual = [
        'id' => $respostaId,
        'mensagem' => $resposta['mensagem'],
        'enviado_em' => $resposta['enviado_em'],
        'usuario_id' => (int) $resposta['usuario_id'],
        'usuario_nome' => $resposta['usuario_nome'],
        'anexos' => []
    ];


    /*
     * Buscar anexos dessa resposta
     */

    $sqlAnexos = "
        SELECT
            id,
            nome_original,
            nome_arquivo,
            caminho,
            tamanho_bytes
        FROM anexos
        WHERE resposta_id = ?
        ORDER BY id ASC
    ";

    $stmtAnexos = $conexao->prepare($sqlAnexos);

    if ($stmtAnexos) {

        $stmtAnexos->bind_param(
            "i",
            $respostaId
        );

        $stmtAnexos->execute();

        $resultadoAnexos = $stmtAnexos->get_result();


        while ($anexo = $resultadoAnexos->fetch_assoc()) {

            $nomeOriginal = $anexo['nome_original'];

            $extensao = strtolower(
                pathinfo(
                    $nomeOriginal,
                    PATHINFO_EXTENSION
                )
            );


            /*
             * Identificar se é imagem
             */

            $ehImagem = in_array(
                $extensao,
                [
                    'jpg',
                    'jpeg'
                ],
                true
            );


            $respostaAtual['anexos'][] = [

                'id' => (int) $anexo['id'],

                'nome_original' =>
                    $anexo['nome_original'],

                'nome_arquivo' =>
                    $anexo['nome_arquivo'],

                'caminho' =>
                    $anexo['caminho'],

                'tamanho_bytes' =>
                    (int) $anexo['tamanho_bytes'],

                'extensao' =>
                    $extensao,

                'eh_imagem' =>
                    $ehImagem
            ];
        }

        $stmtAnexos->close();
    }


    $respostas[] = $respostaAtual;
}

$stmtRespostas->close();


/*
|--------------------------------------------------------------------------
| RETORNO
|--------------------------------------------------------------------------
*/

echo json_encode(
    [
        'sucesso' => true,
        'respostas' => $respostas
    ],
    JSON_UNESCAPED_UNICODE
);