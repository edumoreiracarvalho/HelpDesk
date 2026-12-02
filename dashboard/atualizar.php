<?php

require_once __DIR__ . '/../config/protecao.php';
require_once __DIR__ . '/../config/conexao.php';

protegerPagina(2);

header(
    'Content-Type: application/json; charset=utf-8'
);


/*
|--------------------------------------------------------------------------
| FILTROS
|--------------------------------------------------------------------------
*/

$id =
    (int) ($_GET['id'] ?? 0);


$titulo =
    trim(
        $_GET['titulo'] ?? ''
    );


$funcionario =
    trim(
        $_GET['funcionario'] ?? ''
    );


$setor =
    trim(
        $_GET['setor'] ?? ''
    );


$categoria =
    trim(
        $_GET['categoria'] ?? ''
    );


$prioridade =
    trim(
        $_GET['prioridade'] ?? ''
    );


$status =
    trim(
        $_GET['status'] ?? ''
    );


$responsavel =
    trim(
        $_GET['responsavel'] ?? ''
    );


/*
|--------------------------------------------------------------------------
| CONTADORES
|--------------------------------------------------------------------------
*/

$sqlContadores = "

    SELECT

        COUNT(*) AS total,

        COALESCE(
            SUM(status = 'Aberto'),
            0
        ) AS abertos,

        COALESCE(
            SUM(status = 'Em andamento'),
            0
        ) AS em_andamento,

        COALESCE(
            SUM(status = 'Esperando confirmação'),
            0
        ) AS esperando_confirmacao,

        COALESCE(
            SUM(status = 'Finalizado'),
            0
        ) AS finalizados,

        COALESCE(
            SUM(status = 'Cancelado'),
            0
        ) AS cancelados

    FROM chamados

";


$resultadoContadores =
    $conexao->query(
        $sqlContadores
    );


if (
    !$resultadoContadores
) {

    http_response_code(500);

    echo json_encode([

        'sucesso' => false,

        'mensagem' =>
            'Erro ao consultar os contadores.'

    ]);

    exit;

}


$contadores =
    $resultadoContadores
        ->fetch_assoc();


/*
|--------------------------------------------------------------------------
| CONSULTA DOS CHAMADOS
|--------------------------------------------------------------------------
*/

$sql = "

    SELECT

        c.id,

        c.titulo,

        c.categoria,

        c.prioridade,

        c.status,

        c.criado_em,

        u.nome AS funcionario_nome,

        s.nome AS setor_nome,

        r.nome AS responsavel_nome

    FROM chamados c

    INNER JOIN usuarios u
        ON u.id = c.funcionario_id

    INNER JOIN setores s
        ON s.id = c.setor_id

    LEFT JOIN usuarios r
        ON r.id = c.responsavel_id

";


$where = [];

$parametros = [];

$tipos = '';


/*
|--------------------------------------------------------------------------
| ID
|--------------------------------------------------------------------------
*/

if (
    $id > 0
) {

    $where[] =
        "c.id = ?";

    $parametros[] =
        $id;

    $tipos .= 'i';

}


/*
|--------------------------------------------------------------------------
| TÍTULO
|--------------------------------------------------------------------------
*/

if (
    $titulo !== ''
) {

    $where[] =
        "c.titulo LIKE ?";

    $parametros[] =
        '%' .
        $titulo .
        '%';

    $tipos .= 's';

}


/*
|--------------------------------------------------------------------------
| FUNCIONÁRIO
|--------------------------------------------------------------------------
*/

if (
    $funcionario !== ''
) {

    $where[] =
        "u.nome LIKE ?";

    $parametros[] =
        '%' .
        $funcionario .
        '%';

    $tipos .= 's';

}


/*
|--------------------------------------------------------------------------
| SETOR
|--------------------------------------------------------------------------
*/

if (
    $setor !== ''
) {

    $where[] =
        "s.nome LIKE ?";

    $parametros[] =
        '%' .
        $setor .
        '%';

    $tipos .= 's';

}


/*
|--------------------------------------------------------------------------
| CATEGORIA
|--------------------------------------------------------------------------
*/

if (
    $categoria !== ''
) {

    $where[] =
        "c.categoria = ?";

    $parametros[] =
        $categoria;

    $tipos .= 's';

}


/*
|--------------------------------------------------------------------------
| PRIORIDADE
|--------------------------------------------------------------------------
*/

if (
    $prioridade !== ''
) {

    $where[] =
        "c.prioridade = ?";

    $parametros[] =
        $prioridade;

    $tipos .= 's';

}


/*
|--------------------------------------------------------------------------
| STATUS
|--------------------------------------------------------------------------
*/

if (
    $status !== ''
) {

    $where[] =
        "c.status = ?";

    $parametros[] =
        $status;

    $tipos .= 's';

}


/*
|--------------------------------------------------------------------------
| RESPONSÁVEL
|--------------------------------------------------------------------------
*/

if (
    $responsavel !== ''
) {

    $where[] =
        "r.nome LIKE ?";

    $parametros[] =
        '%' .
        $responsavel .
        '%';

    $tipos .= 's';

}


/*
|--------------------------------------------------------------------------
| WHERE
|--------------------------------------------------------------------------
*/

if (
    !empty($where)
) {

    $sql .=
        " WHERE " .
        implode(
            " AND ",
            $where
        );

}


/*
|--------------------------------------------------------------------------
| ORDENAÇÃO
|--------------------------------------------------------------------------
*/

$sql .= "

    ORDER BY
        c.id DESC

";


/*
|--------------------------------------------------------------------------
| SEM FILTRO
|--------------------------------------------------------------------------
*/

if (
    empty($where)
) {

    $sql .= "
        LIMIT 20
    ";

}


/*
|--------------------------------------------------------------------------
| PREPARA
|--------------------------------------------------------------------------
*/

$stmt =
    $conexao->prepare(
        $sql
    );


if (
    !$stmt
) {

    http_response_code(500);

    echo json_encode([

        'sucesso' => false,

        'mensagem' =>
            'Erro ao preparar consulta.'

    ]);

    exit;

}


/*
|--------------------------------------------------------------------------
| BIND
|--------------------------------------------------------------------------
*/

if (
    !empty($parametros)
) {

    $bind = [];

    $bind[] =
        $tipos;


    foreach (
        $parametros
        as $indice => $valor
    ) {

        $bind[] =
            &$parametros[$indice];

    }


    call_user_func_array(
        [
            $stmt,
            'bind_param'
        ],
        $bind
    );

}


/*
|--------------------------------------------------------------------------
| EXECUTA
|--------------------------------------------------------------------------
*/

$stmt->execute();


$resultadoChamados =
    $stmt->get_result();


/*
|--------------------------------------------------------------------------
| RESULTADOS
|--------------------------------------------------------------------------
*/

$chamados = [];


while (
    $chamado =
    $resultadoChamados
        ->fetch_assoc()
) {

    $chamados[] =
        $chamado;

}


$stmt->close();


/*
|--------------------------------------------------------------------------
| RETORNO
|--------------------------------------------------------------------------
*/

echo json_encode(

    [

        'sucesso' => true,

        'contadores' => [

            'total' =>
                (int)
                $contadores['total'],

            'abertos' =>
                (int)
                $contadores['abertos'],

            'em_andamento' =>
                (int)
                $contadores['em_andamento'],

            'esperando_confirmacao' =>
                (int)
                $contadores[
                    'esperando_confirmacao'
                ],

            'finalizados' =>
                (int)
                $contadores['finalizados'],

            'cancelados' =>
                (int)
                $contadores['cancelados']

        ],

        'chamados' =>
            $chamados

    ],

    JSON_UNESCAPED_UNICODE

);