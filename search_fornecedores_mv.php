<?php
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/php-error.log');
error_reporting(E_ALL);

$sessionDir = __DIR__ . '/session';
if (!is_dir($sessionDir)) { @mkdir($sessionDir, 0777, true); }
session_save_path($sessionDir);
session_start();
header('Content-Type: application/json; charset=utf-8');

try {
    // Protege o endpoint para uso somente por usuário logado no sistema.
    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'Sessão expirada. Faça login novamente.']);
        exit;
    }

    if (!function_exists('oci_connect')) {
        throw new RuntimeException('Extensão OCI8 não habilitada no PHP.');
    }

    $busca = trim($_GET['q'] ?? '');
    if ($busca === '') {
        echo json_encode(['ok' => true, 'items' => []], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Evita busca muito ampla logo no primeiro caractere.
    if (mb_strlen($busca) < 2) {
        echo json_encode(['ok' => true, 'items' => []], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // CONFIGURAÇÃO ORACLE / MV
    // Ideal: mover para arquivo config.php ou variáveis de ambiente.
    $oracleHost = '172.16.8.12';
    $oracleService = 'prdmv';
    $oracleUser = 'dbamv';
    $oraclePass = 'sistema2002';

    $conn = @oci_connect(
        $oracleUser,
        $oraclePass,
        "//{$oracleHost}/{$oracleService}",
        'AL32UTF8'
    );

    if (!$conn) {
        $e = oci_error();
        throw new RuntimeException('Falha ao conectar no Oracle/MV: ' . ($e['message'] ?? 'sem detalhe'));
    }

    // Ajuste aqui o nome da tabela se no seu ambiente não for FORNECEDOR.
    $sql = "
        SELECT *
        FROM (
            SELECT
                f.cd_fornecedor,
                TRIM(f.nm_fornecedor) AS nm_fornecedor,
                TRIM(f.nm_fantasia) AS nm_fantasia,
                TO_CHAR(f.nr_cgc_cpf) AS nr_cgc_cpf,
                TRIM(f.nm_contato) AS nm_contato,
                TRIM(f.ds_endereco_email) AS ds_endereco_email,
                f.sn_ativo,
                f.status_fornecedor
            FROM fornecedor f
            WHERE f.sn_ativo = 'S'
              AND NVL(f.status_fornecedor, 'A') = 'A'
              AND (
                    UPPER(TRIM(f.nm_fornecedor)) LIKE UPPER('%' || :p_busca || '%')
                 OR UPPER(TRIM(f.nm_fantasia))   LIKE UPPER('%' || :p_busca || '%')
                 OR TO_CHAR(f.nr_cgc_cpf)        LIKE '%' || REGEXP_REPLACE(:p_busca, '[^0-9]', '') || '%'
              )
            ORDER BY
                CASE
                    WHEN UPPER(TRIM(f.nm_fornecedor)) LIKE UPPER(:p_busca || '%') THEN 1
                    WHEN UPPER(TRIM(f.nm_fantasia))   LIKE UPPER(:p_busca || '%') THEN 2
                    ELSE 3
                END,
                TRIM(f.nm_fornecedor)
        )
        WHERE ROWNUM <= 20
    ";

    $stid = oci_parse($conn, $sql);
    if (!$stid) {
        $e = oci_error($conn);
        throw new RuntimeException('Falha ao preparar query Oracle: ' . ($e['message'] ?? 'sem detalhe'));
    }

    oci_bind_by_name($stid, ':p_busca', $busca);

    if (!oci_execute($stid)) {
        $e = oci_error($stid);
        throw new RuntimeException('Falha ao executar query Oracle: ' . ($e['message'] ?? 'sem detalhe'));
    }

    $items = [];
    while (($row = oci_fetch_assoc($stid)) !== false) {
        $items[] = [
            'cd_fornecedor'    => $row['CD_FORNECEDOR'] ?? null,
            'nm_fornecedor'    => $row['NM_FORNECEDOR'] ?? '',
            'nm_fantasia'      => $row['NM_FANTASIA'] ?? '',
            'nr_cgc_cpf'       => $row['NR_CGC_CPF'] ?? '',
            'nm_contato'       => $row['NM_CONTATO'] ?? '',
            'ds_endereco_email'=> $row['DS_ENDERECO_EMAIL'] ?? '',
            'sn_ativo'         => $row['SN_ATIVO'] ?? '',
            'status_fornecedor'=> $row['STATUS_FORNECEDOR'] ?? '',
            'ds_exibicao'      => trim(($row['NM_FORNECEDOR'] ?? ''))
                . ' | Fantasia: ' . trim(($row['NM_FANTASIA'] ?? ''))
                . ' | CNPJ/CPF: ' . trim(($row['NR_CGC_CPF'] ?? '')),
        ];
    }

    oci_free_statement($stid);
    oci_close($conn);

    echo json_encode([
        'ok' => true,
        'count' => count($items),
        'items' => $items,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    error_log('[FORNECEDOR_MV] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'message' => 'Erro ao buscar fornecedores no MV.',
        'detail' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
