<?php

header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");

include $_SERVER['DOCUMENT_ROOT'].'/fnc/connPRDMV.php';
include $_SERVER['DOCUMENT_ROOT'].'/conn/conn.php';

$cd_ord_com = isset($_GET['cd_ord_com']) ? (int)$_GET['cd_ord_com'] : 0;

if ($cd_ord_com <= 0) {
    echo json_encode([
        'ok' => false,
        'msg' => 'Código da ordem de compra inválido.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$sql = "
    SELECT
        oc.cd_ord_com,
        oc.cd_sol_com,
        TO_CHAR(oc.dt_ord_com, 'DD/MM/YYYY HH24:MI') dt_ord_com,
        DECODE(oc.tp_situacao,
            'U','Autorizada',
            'T','Atendida',
            'C','Cancelada',
            'A','Aberta',
            'N','Não Autorizada',
            'L','Parcialmente Atendida',
            'Outros'
        ) tp_situacao,
        sc.nm_solicitante,
        s.nm_setor,
        me.cd_multi_empresa,
        me.ds_multi_empresa,
        ct.ds_cotador,
        oc.vl_total,
        sc.sn_urgente
    FROM ord_com oc
    JOIN sol_com sc
        ON sc.cd_sol_com = oc.cd_sol_com
    JOIN setor s
        ON s.cd_setor = sc.cd_setor
    JOIN multi_empresas me
        ON me.cd_multi_empresa = s.cd_multi_empresa
    LEFT JOIN cotador ct
        ON ct.cd_cotador = sc.cd_cotador
    WHERE oc.cd_ord_com = :cd_ord_com
      AND oc.dt_cancelamento IS NULL
";

$stid = oci_parse($connOracle, $sql);
oci_bind_by_name($stid, ':cd_ord_com', $cd_ord_com);
oci_execute($stid);

$row = oci_fetch_array($stid, OCI_ASSOC);

if ($row) {
    echo json_encode([
        'ok' => true,
        'item' => $row
    ], JSON_UNESCAPED_UNICODE);
} else {
    echo json_encode([
        'ok' => false,
        'msg' => 'Ordem de compra não encontrada no MV.'
    ], JSON_UNESCAPED_UNICODE);
}

if (isset($stid)) {
    oci_free_statement($stid);
}
if (isset($connOracle)) {
    oci_close($connOracle);
}
if (isset($conn)) {
    mysqli_close($conn);
}
?>
