<?php
ob_start();
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/php-error.log');
error_reporting(E_ALL);

set_exception_handler(function (Throwable $e) {
    $msg = $e->getMessage();
    $line = $e->getLine();
    $file = basename($e->getFile());
    error_log('[APP_FATAL] ' . $msg . ' in ' . $file . ':' . $line);

    if (ob_get_length()) { @ob_clean(); }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }

    echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><title>Erro do Sistema</title><style>body{font-family:Segoe UI,Arial,sans-serif;background:#f5f7fa;padding:40px;color:#1f2937}.box{max-width:900px;margin:0 auto;background:#fff;border-radius:16px;padding:24px;box-shadow:0 12px 30px rgba(0,0,0,.08)}h1{margin-top:0;color:#b91c1c}</style></head><body><div class="box"><h1>Erro interno do sistema</h1><p>O incidente foi registrado em <strong>php-error.log</strong>. Contate o administrador.</p></div></body></html>';
    exit;
});

set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) return false;
    throw new ErrorException($message, 0, $severity, $file, $line);
});

register_shutdown_function(function () {
    $e = error_get_last();
    if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        error_log('[APP_SHUTDOWN] ' . $e['message'] . ' in ' . basename($e['file']) . ':' . $e['line']);
        if (ob_get_length()) { @ob_clean(); }
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=UTF-8');
        }
        echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><title>Erro do Sistema</title></head><body style="font-family:Segoe UI,Arial,sans-serif;background:#f5f7fa;padding:40px"><div style="max-width:900px;margin:0 auto;background:#fff;border-radius:16px;padding:24px;box-shadow:0 12px 30px rgba(0,0,0,.08)"><h1 style="margin-top:0;color:#b91c1c">Erro interno do sistema</h1><p>O incidente foi registrado em <strong>php-error.log</strong>. Contate o administrador.</p></div></body></html>';
    }
});

$sessionDir = __DIR__ . DIRECTORY_SEPARATOR . 'session';
if (!is_dir($sessionDir) && !@mkdir($sessionDir, 0777, true)) {
    throw new RuntimeException('Não foi possível criar a pasta de sessão do sistema.');
}
if (!is_writable($sessionDir)) {
    throw new RuntimeException('A pasta de sessão do sistema não tem permissão de escrita: ' . $sessionDir);
}
if (session_save_path($sessionDir) === false) {
    throw new RuntimeException('Não foi possível configurar a pasta de sessão do sistema.');
}
session_start();

$dbPath = __DIR__ . '/db.sqlite3';
$uploadsDir = __DIR__ . '/uploads';
if (!is_dir($uploadsDir)) { @mkdir($uploadsDir, 0777, true); }
if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) { throw new RuntimeException('Driver PDO SQLite não está habilitado no PHP. Ative pdo_sqlite e sqlite3 no servidor.'); }

function h(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function now(): string {
    return date('Y-m-d H:i:s');
}
function randomTempPassword(int $length = 10): string {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789@#$%';
    $pass = '';
    for ($i = 0; $i < $length; $i++) {
        $pass .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $pass;
}
function initials(?string $name): string {
    $name = trim((string)$name);
    if ($name === '') return 'U';
    $parts = preg_split('/\s+/', $name);
    $letters = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $letters .= strtoupper(substr($part, 0, 1));
    }
    return $letters ?: 'U';
}
function moneyBr(?float $value): string {
    return 'R$ ' . number_format((float)$value, 2, ',', '.');
}
function normalizeFileName(string $name): string {
    $name = preg_replace('/[^A-Za-z0-9._-]/', '_', $name);
    return $name ?: 'arquivo';
}

function convenioOptions(): array {
    return [
        '01 - HOSPITAL CARIDADE SAO V. DE PAULO' => '01 - HOSPITAL CARIDADE SAO V. DE PAULO',
        '02 - PRONTO ATENDIMENTO RETIRO' => '02 - PRONTO ATENDIMENTO RETIRO',
        '03 - PRONTO ATENDIMENTO CENTRAL' => '03 - PRONTO ATENDIMENTO CENTRAL',
        '04 - POLICLINICA VILA HORTOLANDIA' => '04 - POLICLINICA VILA HORTOLANDIA',
        '05 - RADIOTERAPIA' => '05 - RADIOTERAPIA',
        '06 - ESF (ESTRATEGIA SAUDE DA FAMILIA)' => '06 - ESF (ESTRATEGIA SAUDE DA FAMILIA)',
        '07 - PRONTO ATENDIMENTO PONTE SAO JOAO' => '07 - PRONTO ATENDIMENTO PONTE SAO JOAO',
        '08 - S.A.E.C. / SAMU' => '08 - S.A.E.C. / SAMU',
        '10 - COMPLEXO DE SAUDE PROGRESSO PA' => '10 - COMPLEXO DE SAUDE PROGRESSO PA',
    ];
}
function priorityOptions(): array {
    return ['Baixa' => 'Baixa', 'Média' => 'Média', 'Alta' => 'Alta', 'Crítica' => 'Crítica'];
}
function materialTypeOptions(): array {
    return [
        'Material de consumo / estoque' => 'Material de consumo / estoque',
        'Serviço' => 'Serviço',
        'Equipamento / investimento' => 'Equipamento / investimento',
        'Manutenção' => 'Manutenção',
        'TI / informática' => 'TI / informática',
        'Engenharia / infraestrutura' => 'Engenharia / infraestrutura',
        'Outro' => 'Outro',
    ];
}
function categoryOptions(): array {
    return [
        'Assistencial' => 'Assistencial',
        'Administrativo' => 'Administrativo',
        'Infraestrutura' => 'Infraestrutura',
        'Tecnologia' => 'Tecnologia',
        'Serviço terceirizado' => 'Serviço terceirizado',
        'Não padrão assistencial' => 'Não padrão assistencial',
        'OPME / especiais' => 'OPME / especiais',
        'Outro' => 'Outro',
    ];
}
function expenseGroupOptions(): array {
    return [
        'ESTOQUE' => 'Estoque',
        'SERVICO' => 'Serviço',
        'ESPECIAIS' => 'Especiais',
        'INVESTIMENTO' => 'Investimento',
    ];
}
function scopeOptions(): array {
    return [
        'setor' => 'Por setor / convênio',
        'hospital' => 'Somente hospital',
    ];
}
function optionList(array $options, ?string $selected = null, bool $includeBlank = true, string $blankLabel = '-- Selecione --'): string {
    $html = '';
    if ($includeBlank) {
        $html .= "<option value=''>" . h($blankLabel) . "</option>";
    }
    foreach ($options as $value => $label) {
        $sel = ((string)$selected === (string)$value) ? ' selected' : '';
        $html .= "<option value='" . h((string)$value) . "'" . $sel . ">" . h((string)$label) . "</option>";
    }
    return $html;
}
function normalizeMonthRef(string $value): string {
    $value = trim($value);
    if ($value === '') return date('Y-m');
    if (preg_match('/^\d{4}-\d{2}$/', $value)) return $value;
    if (preg_match('/^(\d{4})-(\d{2})-\d{2}$/', $value, $m)) return $m[1] . '-' . $m[2];
    return date('Y-m');
}
function requestReferenceMonthExpression(): string {
    return "substr(CASE WHEN COALESCE(data_desejada,'') GLOB '____-__-*' THEN data_desejada ELSE created_at END, 1, 7)";
}
function requestCommittedValueExpression(): string {
    return "CASE WHEN COALESCE(valor_final_aprovado,0) > 0 THEN valor_final_aprovado ELSE COALESCE(valor_estimado,0) END";
}
function dashboardApprovedStatuses(): array {
    return [
        'Em Análise - Patrimônio',
        'Atendido por Estoque',
        'Encaminhado para Compras',
        'Em Cotação',
        'Em Aprovação de Cotação - Solicitante',
        'Em Aprovação de Cotação - Gerente de Suprimentos',
        'Em Aprovação de Cotação - Diretoria',
        'Em Aprovação de Cotação - Superintendente',
        'Reprovado - Retornar a Compras',
        'Cotação Aprovada - Compras Finalizar',
        'Compra Finalizada',
    ];
}
function approvedStatusesSql(): string {
    return "'" . implode("','", array_map(static fn($s) => str_replace("'", "''", $s), dashboardApprovedStatuses())) . "'";
}
function lowerSafe(?string $value): string {
    $value = trim((string)$value);
    if (function_exists('mb_strtolower')) {
        return mb_strtolower($value, 'UTF-8');
    }
    return strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value);
}
function inferExpenseGroup(?string $tipoMaterial, ?string $categoria = null): string {
    $base = lowerSafe((string)$tipoMaterial . ' ' . (string)$categoria);
    if (str_contains($base, 'servi') || str_contains($base, 'manuten')) return 'SERVICO';
    if (str_contains($base, 'invest') || str_contains($base, 'equip') || str_contains($base, 'infraestrutura') || str_contains($base, 'engenharia')) return 'INVESTIMENTO';
    if (str_contains($base, 'opme') || str_contains($base, 'especial') || str_contains($base, 'nao padrao')) return 'ESPECIAIS';
    return 'ESTOQUE';
}
function formatScopeLabel(?string $scope): string {
    $scope = (string)$scope;
    return scopeOptions()[$scope] ?? ($scope !== '' ? $scope : 'Por setor / convênio');
}
function explainCentroCusto(): string {
    return 'Informe o centro de custo que receberá a despesa. Em geral é o código ou identificação do setor/unidade responsável pelo gasto.';
}
function explainTimeline(): string {
    return 'O histórico registra quem criou, aprovou, devolveu, anexou arquivos, atendeu por estoque, enviou para cotação e finalizou a compra, sempre com data, hora e observação.';
}


function tableExists(PDO $pdo, string $tableName): bool {
    $stmt = $pdo->prepare("SELECT name FROM sqlite_master WHERE type = 'table' AND name = :name");
    $stmt->execute([':name' => $tableName]);
    return (bool)$stmt->fetchColumn();
}
function ensureCriticalTables(PDO $pdo): void {
    if (!tableExists($pdo, 'request_quotes')) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS request_quotes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                request_id INTEGER NOT NULL,
                cd_fornecedor_mv TEXT,
                supplier_name TEXT NOT NULL,
                supplier_fantasy TEXT,
                supplier_cnpj TEXT,
                supplier_email TEXT,
                quote_value REAL,
                delivery_time TEXT,
                quote_note TEXT,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                created_by_user_id INTEGER,
                created_by_name TEXT,
                FOREIGN KEY(request_id) REFERENCES requests(id) ON DELETE CASCADE
            )
        ");
    }

    foreach ([
        "ALTER TABLE request_quotes ADD COLUMN cd_fornecedor_mv TEXT",
        "ALTER TABLE request_quotes ADD COLUMN supplier_fantasy TEXT",
        "ALTER TABLE request_quotes ADD COLUMN supplier_cnpj TEXT",
        "ALTER TABLE request_quotes ADD COLUMN supplier_email TEXT"
    ] as $alter) {
        try { $pdo->exec($alter); } catch (Throwable $e) {}
    }
}
function requestById(PDO $pdo, int $requestId): ?array {
    $stmt = $pdo->prepare("SELECT * FROM requests WHERE id = :id");
    $stmt->execute([':id' => $requestId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}
function stockFulfillmentByRequest(PDO $pdo, int $requestId): ?array {
    $stmt = $pdo->prepare("SELECT * FROM request_stock_fulfillments WHERE request_id = :request_id ORDER BY id DESC LIMIT 1");
    $stmt->execute([':request_id' => $requestId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}
function uploadAttachment(PDO $pdo, array $file, int $requestId, ?array $user, string $origin = 'Anexo'): ?string {
    global $uploadsDir;
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if (($file['error'] ?? 0) !== UPLOAD_ERR_OK) return 'Falha no upload do arquivo.';
    if (($file['size'] ?? 0) > 15 * 1024 * 1024) return 'Arquivo excede o limite de 15 MB.';
    $original = (string)($file['name'] ?? 'arquivo');
    $safeOriginal = normalizeFileName($original);
    $stored = date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '_' . $safeOriginal;
    $target = $uploadsDir . '/' . $stored;
    if (!move_uploaded_file($file['tmp_name'], $target)) return 'Não foi possível salvar o anexo.';
    $stmt = $pdo->prepare("
        INSERT INTO request_attachments (
            request_id, original_name, stored_name, file_path, mime_type, file_size,
            uploaded_by_user_id, uploaded_by_name, created_at
        ) VALUES (
            :request_id, :original_name, :stored_name, :file_path, :mime_type, :file_size,
            :uploaded_by_user_id, :uploaded_by_name, :created_at
        )
    ");
    $stmt->execute([
        ':request_id' => $requestId,
        ':original_name' => $original,
        ':stored_name' => $stored,
        ':file_path' => 'uploads/' . $stored,
        ':mime_type' => (string)($file['type'] ?? ''),
        ':file_size' => (int)($file['size'] ?? 0),
        ':uploaded_by_user_id' => $user['id'] ?? null,
        ':uploaded_by_name' => $user['full_name'] ?? ($user['username'] ?? 'Solicitante'),
        ':created_at' => now(),
    ]);
    logEvent($pdo, $requestId, $origin, 'Arquivo enviado: ' . $original, $user);
    return null;
}

function quoteApprovalFlow(): array {
    return [
        1 => ['role' => 'solicitante', 'status' => 'Em Aprovação de Cotação - Solicitante'],
        2 => ['role' => 'gerente_suprimentos', 'status' => 'Em Aprovação de Cotação - Gerente de Suprimentos'],
        3 => ['role' => 'diretoria', 'status' => 'Em Aprovação de Cotação - Diretoria'],
        4 => ['role' => 'superintendente', 'status' => 'Em Aprovação de Cotação - Superintendente'],
    ];
}
function createApprovalCycle(PDO $pdo, int $requestId): void {
    $cycle = (int)$pdo->query("SELECT COALESCE(MAX(cycle_no),0)+1 FROM request_approval_steps WHERE request_id = " . (int)$requestId)->fetchColumn();
    $stmt = $pdo->prepare("
        INSERT INTO request_approval_steps (request_id, cycle_no, step_order, approver_role, status, created_at)
        VALUES (:request_id, :cycle_no, :step_order, :approver_role, 'Pendente', :created_at)
    ");
    foreach (quoteApprovalFlow() as $order => $row) {
        $stmt->execute([
            ':request_id' => $requestId,
            ':cycle_no' => $cycle,
            ':step_order' => $order,
            ':approver_role' => $row['role'],
            ':created_at' => now(),
        ]);
    }
}
function currentApprovalStep(PDO $pdo, int $requestId): ?array {
    $stmt = $pdo->prepare("
        SELECT * FROM request_approval_steps
        WHERE request_id = :request_id AND status = 'Pendente'
        ORDER BY cycle_no DESC, step_order ASC
        LIMIT 1
    ");
    $stmt->execute([':request_id' => $requestId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}
function renderQuotes(PDO $pdo, int $requestId, ?array $user = null): void {
    ensureCriticalTables($pdo);
    $stmt = $pdo->prepare("SELECT * FROM request_quotes WHERE request_id = :request_id ORDER BY created_at DESC, id DESC");
    $stmt->execute([':request_id' => $requestId]);
    $quotes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<div><h3 style='margin:16px 0 10px'>Cotações</h3>";
    if ($user && in_array($user['role'], ['compras','admin'], true)) {
        echo "<form method='post' action='?action=add_quote' class='note-block'>";
        echo "<input type='hidden' name='request_id' value='" . (int)$requestId . "'>";
        echo "<input type='hidden' name='return_to' value='?action=quotation_workspace&id=" . (int)$requestId . "'>";
        echo "<input type='hidden' name='cd_fornecedor_mv' id='cd_fornecedor_mv_" . (int)$requestId . "'>";
        echo "<input type='hidden' name='supplier_name' id='supplier_name_" . (int)$requestId . "'>";
        echo "<input type='hidden' name='supplier_fantasy' id='supplier_fantasy_" . (int)$requestId . "'>";
        echo "<input type='hidden' name='supplier_cnpj' id='supplier_cnpj_" . (int)$requestId . "'>";
        echo "<input type='hidden' name='supplier_email' id='supplier_email_" . (int)$requestId . "'>";
        echo "<div class='grid'>";
        echo "<div class='full'><label>Fornecedor (buscar no MV)</label><input type='text' id='supplier_search_" . (int)$requestId . "' placeholder='Digite nome, fantasia ou CNPJ do fornecedor' autocomplete='off'><div id='supplier_results_" . (int)$requestId . "' style='margin-top:8px'></div><div id='supplier_selected_" . (int)$requestId . "' class='mini' style='margin-top:8px'></div></div>";
        echo "<div><label>Valor cotado</label><input type='number' step='0.01' name='quote_value' required></div><div><label>Prazo / entrega</label><input type='text' name='delivery_time'></div><div class='full'><label>Observações</label><textarea name='quote_note'></textarea></div></div>";
        echo "<div class='toolbar'><button class='btn btn-primary' type='submit'>Adicionar cotação</button></div></form>";
        echo "<script>
        (function(){
            const input = document.getElementById('supplier_search_" . (int)$requestId . "');
            const results = document.getElementById('supplier_results_" . (int)$requestId . "');
            const selected = document.getElementById('supplier_selected_" . (int)$requestId . "');
            const fId = document.getElementById('cd_fornecedor_mv_" . (int)$requestId . "');
            const fName = document.getElementById('supplier_name_" . (int)$requestId . "');
            const fFantasy = document.getElementById('supplier_fantasy_" . (int)$requestId . "');
            const fCnpj = document.getElementById('supplier_cnpj_" . (int)$requestId . "');
            const fEmail = document.getElementById('supplier_email_" . (int)$requestId . "');
            let timer = null;

            function esc(v){
                return String(v || '').replace(/[&<>\"']/g, function(c){
                    return {'&':'&amp;','<':'&lt;','>':'&gt;','\"':'&quot;'}[c] || c;
                });
            }

            function pick(item){
                fId.value = item.cd_fornecedor || '';
                fName.value = item.nm_fornecedor || '';
                fFantasy.value = item.nm_fantasia || '';
                fCnpj.value = item.nr_cgc_cpf || '';
                fEmail.value = item.ds_endereco_email || '';
                input.value = item.nm_fornecedor || '';
                selected.innerHTML = '<strong>Selecionado:</strong> ' + esc(item.ds_exibicao || item.nm_fornecedor || '');
                results.innerHTML = '';
            }

            input.addEventListener('keyup', function(){
                clearTimeout(timer);
                const q = this.value.trim();
                if(q.length < 2){ results.innerHTML = ''; return; }
                timer = setTimeout(function(){
                    fetch('search_fornecedores_mv.php?q=' + encodeURIComponent(q), {credentials: 'same-origin'})
                        .then(function(r){ return r.json(); })
                        .then(function(data){
                            if(!data.ok || !Array.isArray(data.items) || data.items.length === 0){
                                results.innerHTML = '<div class=\"mini\">Nenhum fornecedor encontrado.</div>';
                                return;
                            }
                            results.innerHTML = data.items.map(function(item, idx){
                                return '<div class=\"supplier-item\" data-idx=\"' + idx + '\" style=\"padding:10px;border:1px solid #d5e0ea;border-radius:10px;background:#fff;margin-bottom:6px;cursor:pointer\">' + esc(item.ds_exibicao || item.nm_fornecedor || '') + '</div>';
                            }).join('');
                            Array.from(results.querySelectorAll('.supplier-item')).forEach(function(el){
                                el.addEventListener('click', function(){
                                    pick(data.items[parseInt(el.getAttribute('data-idx'), 10)]);
                                });
                            });
                        })
                        .catch(function(){
                            results.innerHTML = '<div class=\"mini\">Erro ao buscar fornecedores.</div>';
                        });
                }, 350);
            });
        })();
        </script>";
    }
    if (!$quotes) {
        echo "<div class='empty'>Nenhuma cotação registrada.</div>";
    } else {
        echo "<table><tr><th>Fornecedor</th><th>Código MV</th><th>CNPJ/CPF</th><th>E-mail</th><th>Valor</th><th>Prazo</th><th>Observação</th><th>Criado por</th><th>Data</th></tr>";
        foreach ($quotes as $q) {
            echo "<tr><td>" . h($q['supplier_name']) . "</td><td>" . h($q['cd_fornecedor_mv']) . "</td><td>" . h($q['supplier_cnpj']) . "</td><td>" . h($q['supplier_email']) . "</td><td>" . h(moneyBr((float)$q['quote_value'])) . "</td><td>" . h($q['delivery_time']) . "</td><td>" . h($q['quote_note']) . "</td><td>" . h($q['created_by_name']) . "</td><td>" . h($q['created_at']) . "</td></tr>";
        }
        echo "</table>";
    }
    echo "</div>";
}

try {
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("PRAGMA foreign_keys = ON");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE NOT NULL,
            full_name TEXT,
            password_hash TEXT NOT NULL,
            role TEXT NOT NULL,
            active INTEGER NOT NULL DEFAULT 1,
            must_change_password INTEGER NOT NULL DEFAULT 0,
            last_login_at TEXT,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS requests (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            numero TEXT,
            solicitante TEXT,
            solicitante_user_id INTEGER,
            solicitante_email TEXT,
            convenio TEXT,
            unidade TEXT,
            setor TEXT,
            tipo_material TEXT,
            categoria TEXT,
            descricao TEXT,
            tipo_pedido TEXT,
            quantidade INTEGER,
            valor_estimado REAL,
            justificativa TEXT,
            centro_custo TEXT,
            data_desejada TEXT,
            urgencia TEXT,
            valor_final_aprovado REAL,
            mv_processo TEXT,
            status TEXT NOT NULL DEFAULT 'Em Aprovação - Diretoria',
            purchase_note TEXT,
            director_note TEXT,
            final_note TEXT,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT,
            approved_by_user_id INTEGER,
            finalized_by_user_id INTEGER
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS request_events (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            request_id INTEGER NOT NULL,
            event_type TEXT NOT NULL,
            event_note TEXT,
            actor_user_id INTEGER,
            actor_name TEXT,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY(request_id) REFERENCES requests(id) ON DELETE CASCADE
        )
    ");
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS request_attachments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            request_id INTEGER NOT NULL,
            original_name TEXT NOT NULL,
            stored_name TEXT NOT NULL,
            file_path TEXT NOT NULL,
            mime_type TEXT,
            file_size INTEGER,
            uploaded_by_user_id INTEGER,
            uploaded_by_name TEXT,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY(request_id) REFERENCES requests(id) ON DELETE CASCADE
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS request_quotes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            request_id INTEGER NOT NULL,
            cd_fornecedor_mv TEXT,
            supplier_name TEXT NOT NULL,
            supplier_fantasy TEXT,
            supplier_cnpj TEXT,
            supplier_email TEXT,
            quote_value REAL,
            delivery_time TEXT,
            quote_note TEXT,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            created_by_user_id INTEGER,
            created_by_name TEXT,
            FOREIGN KEY(request_id) REFERENCES requests(id) ON DELETE CASCADE
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS request_stock_fulfillments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            request_id INTEGER NOT NULL,
            cd_produto TEXT NOT NULL,
            ds_produto TEXT NOT NULL,
            qt_atendida REAL NOT NULL,
            ds_local_estoque TEXT,
            nm_responsavel TEXT,
            dh_baixa TEXT,
            nr_movimento_estoque TEXT,
            ds_observacao TEXT,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            created_by_user_id INTEGER,
            created_by_name TEXT,
            FOREIGN KEY(request_id) REFERENCES requests(id) ON DELETE CASCADE
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS request_approval_steps (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            request_id INTEGER NOT NULL,
            cycle_no INTEGER NOT NULL DEFAULT 1,
            step_order INTEGER NOT NULL,
            approver_role TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'Pendente',
            acted_by_user_id INTEGER,
            acted_by_name TEXT,
            action_note TEXT,
            acted_at TEXT,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY(request_id) REFERENCES requests(id) ON DELETE CASCADE
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS budget_targets (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            reference_month TEXT NOT NULL,
            convenio TEXT NOT NULL DEFAULT '',
            setor TEXT NOT NULL DEFAULT '',
            expense_group TEXT NOT NULL,
            scope_type TEXT NOT NULL DEFAULT 'setor',
            budget_value REAL NOT NULL DEFAULT 0,
            notes TEXT,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT,
            updated_by_user_id INTEGER,
            updated_by_name TEXT
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS budget_target_history (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            budget_target_id INTEGER,
            reference_month TEXT NOT NULL,
            convenio TEXT NOT NULL DEFAULT '',
            setor TEXT NOT NULL DEFAULT '',
            expense_group TEXT NOT NULL,
            scope_type TEXT NOT NULL DEFAULT 'setor',
            previous_value REAL,
            new_value REAL NOT NULL DEFAULT 0,
            notes TEXT,
            changed_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            changed_by_user_id INTEGER,
            changed_by_name TEXT
        )
    ");

    $checkAdmin = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = :username");
    $checkAdmin->execute([':username' => 'admin']);
    if ((int)$checkAdmin->fetchColumn() === 0) {
        $hash = password_hash('admin', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("
            INSERT INTO users (username, full_name, password_hash, role, active, must_change_password)
            VALUES ('admin', 'Administrador do Sistema', :hash, 'admin', 1, 1)
        ");
        $stmt->execute([':hash' => $hash]);
    }

    $columns = $pdo->query("PRAGMA table_info(users)")->fetchAll(PDO::FETCH_ASSOC);
    $existingCols = array_column($columns, 'name');
    foreach ([
        "ALTER TABLE users ADD COLUMN full_name TEXT",
        "ALTER TABLE users ADD COLUMN active INTEGER NOT NULL DEFAULT 1",
        "ALTER TABLE users ADD COLUMN must_change_password INTEGER NOT NULL DEFAULT 0",
        "ALTER TABLE users ADD COLUMN last_login_at TEXT"
    ] as $alter) {
        try { $pdo->exec($alter); } catch (Throwable $e) {}
    }
    foreach ([
        "ALTER TABLE requests ADD COLUMN solicitante_email TEXT",
        "ALTER TABLE requests ADD COLUMN solicitante_user_id INTEGER",
        "ALTER TABLE requests ADD COLUMN purchase_note TEXT",
        "ALTER TABLE requests ADD COLUMN director_note TEXT",
        "ALTER TABLE requests ADD COLUMN final_note TEXT",
        "ALTER TABLE requests ADD COLUMN updated_at TEXT",
        "ALTER TABLE requests ADD COLUMN approved_by_user_id INTEGER",
        "ALTER TABLE requests ADD COLUMN finalized_by_user_id INTEGER",
        "ALTER TABLE requests ADD COLUMN justificativa TEXT",
        "ALTER TABLE requests ADD COLUMN centro_custo TEXT",
        "ALTER TABLE requests ADD COLUMN data_desejada TEXT",
        "ALTER TABLE requests ADD COLUMN urgencia TEXT",
        "ALTER TABLE requests ADD COLUMN valor_final_aprovado REAL",
        "ALTER TABLE requests ADD COLUMN mv_processo TEXT",
        "ALTER TABLE requests ADD COLUMN expense_group TEXT",
        "ALTER TABLE requests ADD COLUMN dashboard_scope TEXT DEFAULT 'setor'"
    ] as $alter) {
        try { $pdo->exec($alter); } catch (Throwable $e) {}
    }

    foreach ([
        "ALTER TABLE request_quotes ADD COLUMN cd_fornecedor_mv TEXT",
        "ALTER TABLE request_quotes ADD COLUMN supplier_fantasy TEXT",
        "ALTER TABLE request_quotes ADD COLUMN supplier_cnpj TEXT",
        "ALTER TABLE request_quotes ADD COLUMN supplier_email TEXT"
    ] as $alter) {
        try { $pdo->exec($alter); } catch (Throwable $e) {}
    }

    $pdo->exec("UPDATE requests SET dashboard_scope = 'setor' WHERE COALESCE(TRIM(dashboard_scope),'') = ''");
    $pdo->exec("
        UPDATE requests
           SET expense_group = CASE
                WHEN LOWER(COALESCE(tipo_material,'')) LIKE '%servi%' OR LOWER(COALESCE(tipo_material,'')) LIKE '%manuten%' THEN 'SERVICO'
                WHEN LOWER(COALESCE(tipo_material,'')) LIKE '%invest%' OR LOWER(COALESCE(tipo_material,'')) LIKE '%equip%' OR LOWER(COALESCE(tipo_material,'')) LIKE '%infraestrutura%' THEN 'INVESTIMENTO'
                WHEN LOWER(COALESCE(categoria,'')) LIKE '%opme%' OR LOWER(COALESCE(categoria,'')) LIKE '%especial%' THEN 'ESPECIAIS'
                ELSE 'ESTOQUE'
               END
         WHERE COALESCE(TRIM(expense_group),'') = ''
    ");
} catch (Throwable $e) {
    die('Erro ao abrir o banco de dados: ' . h($e->getMessage()));
}

function currentUser(PDO $pdo): ?array {
    if (empty($_SESSION['user_id'])) return null;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute([':id' => (int)$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) return null;
    if (($user['role'] ?? '') === 'supervisora_compras') {
        $user['role_original'] = 'supervisora_compras';
        $user['role'] = 'compras';
    }
    return $user;
}
function requireLogin(PDO $pdo): array {
    $user = currentUser($pdo);
    if (!$user) {
        header('Location: ?action=login');
        exit;
    }
    if ((int)($user['active'] ?? 1) !== 1) {
        session_destroy();
        die('Usuário inativo. Procure o administrador.');
    }
    return $user;
}
function requireRole(PDO $pdo, array $roles): array {
    $user = requireLogin($pdo);
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        die('Acesso negado.');
    }
    return $user;
}
function logEvent(PDO $pdo, int $requestId, string $eventType, ?string $note, ?array $user): void {
    $stmt = $pdo->prepare("
        INSERT INTO request_events (request_id, event_type, event_note, actor_user_id, actor_name, created_at)
        VALUES (:request_id, :event_type, :event_note, :actor_user_id, :actor_name, :created_at)
    ");
    $stmt->execute([
        ':request_id' => $requestId,
        ':event_type' => $eventType,
        ':event_note' => $note,
        ':actor_user_id' => $user['id'] ?? null,
        ':actor_name' => $user['full_name'] ?? ($user['username'] ?? 'Solicitante'),
        ':created_at' => now(),
    ]);
}
function countWhere(PDO $pdo, string $sql, array $params = []): int {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM requests WHERE {$sql}");
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
}
function statusBadge(string $status): string {
    $classMap = [
        'Em Aprovação - Diretoria' => 'review',
        'Reprovado - Ajustes Solicitante' => 'warning',
        'Em Análise - Patrimônio' => 'info',
        'Atendido por Estoque' => 'success',
        'Encaminhado para Compras' => 'pending',
        'Em Cotação' => 'review',
        'Em Aprovação de Cotação - Solicitante' => 'warning',
        'Em Aprovação de Cotação - Gerente de Suprimentos' => 'warning',
        'Em Aprovação de Cotação - Diretoria' => 'warning',
        'Em Aprovação de Cotação - Superintendente' => 'warning',
        'Reprovado - Retornar a Compras' => 'danger',
        'Cotação Aprovada - Compras Finalizar' => 'success',
        'Compra Finalizada' => 'success',
        'Cancelado' => 'danger',
        'Finalizado' => 'success',
    ];
    $class = $classMap[$status] ?? 'default';
    return "<span class='badge {$class}'>" . h($status) . "</span>";
}
function renderHeader(string $title, ?array $user = null): void {
    $logoPath = 'hospital_logo.png';
    echo "<!DOCTYPE html><html lang='pt-BR'><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1.0'><title>" . h($title) . "</title>";
    echo "<style>
    *{box-sizing:border-box} body{margin:0;font-family:'Segoe UI',Arial,sans-serif;background:#eef3f8;color:#13263a}
    a{text-decoration:none;color:inherit}
    .topbar{height:78px;background:linear-gradient(90deg,#014f86,#1b7dc4);display:flex;align-items:center;justify-content:space-between;padding:0 24px;color:#fff;box-shadow:0 8px 24px rgba(1,79,134,.20)}
    .brand{display:flex;align-items:center;gap:14px}.brand img{height:54px;max-width:175px;object-fit:contain;background:#fff;padding:6px;border-radius:12px}
    .brand-title{font-size:26px;font-weight:900}.brand-sub{font-size:13px;opacity:.9;margin-top:4px}
    .top-user{display:flex;align-items:center;gap:12px}.avatar{width:42px;height:42px;border-radius:50%;background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;font-weight:900}
    .shell{display:flex;min-height:calc(100vh - 78px)} .sidebar{width:250px;background:#10253a;color:#dfe9f2;padding:20px 14px} .content{flex:1;padding:26px}
    .sidebar h3{margin:0 0 12px;font-size:13px;color:#9fb7cd;text-transform:uppercase;letter-spacing:.08em}
    .sidebar a{display:block;padding:12px 14px;border-radius:12px;font-weight:700;margin-bottom:8px;color:#edf4fa}.sidebar a:hover{background:#183650}
    .card{background:#fff;border-radius:22px;padding:24px;box-shadow:0 12px 30px rgba(16,33,51,.08)}
    .hero{display:grid;grid-template-columns:1.2fr .8fr;gap:22px}.pill{display:inline-block;background:#e9f4ff;color:#0d67a7;padding:8px 14px;border-radius:999px;font-size:13px;font-weight:900;margin-bottom:16px}
    .hero h1{margin:0 0 16px;font-size:40px;line-height:1.05}.hero p{font-size:18px;line-height:1.65;color:#536475}
    .cta-row,.toolbar{display:flex;gap:12px;flex-wrap:wrap;margin-top:18px}.btn{display:inline-flex;align-items:center;justify-content:center;padding:12px 18px;border:none;border-radius:14px;font-weight:900;cursor:pointer}
    .btn-primary{background:linear-gradient(90deg,#015ea3,#1b87cf);color:#fff}.btn-secondary{background:#edf5fb;color:#143a5b;border:1px solid #d7e4ef}
    .btn-success{background:#1f9d63;color:#fff}.btn-warning{background:#f59e0b;color:#fff}.btn-danger{background:#dc4b4b;color:#fff}.btn-muted{background:#66768b;color:#fff}
    .quick-item{background:#f7fafc;border:1px solid #e4ebf2;padding:14px 16px;border-radius:16px;margin-bottom:12px}.quick-item strong{display:block;margin-bottom:6px}
    .stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;margin:24px 0}.stat{padding:18px;border-radius:18px;color:#fff}.stat h4{margin:0 0 10px;font-size:14px}.stat .num{font-size:34px;font-weight:900}
    .blue{background:linear-gradient(135deg,#0b65a7,#1d8ad2)} .purple{background:linear-gradient(135deg,#6f51d6,#8b6cf0)} .orange{background:linear-gradient(135deg,#ef8c2d,#f2af4d)}
    .green{background:linear-gradient(135deg,#1e9c63,#34b678)} .red{background:linear-gradient(135deg,#d84b4b,#ed6a6a)}
    .section-title{display:flex;justify-content:space-between;align-items:center;margin:22px 0 12px}.section-title h2{margin:0;font-size:28px}
    table{width:100%;border-collapse:separate;border-spacing:0;background:#fff;border-radius:18px;overflow:hidden;box-shadow:0 12px 30px rgba(16,33,51,.08)}
    th{background:#143b5f;color:#fff;padding:14px 12px;text-align:left;font-size:14px} td{padding:13px 12px;border-bottom:1px solid #edf2f7;vertical-align:top} tr:last-child td{border-bottom:none}
    .badge{display:inline-flex;align-items:center;padding:7px 12px;border-radius:999px;font-size:12px;font-weight:900}.pending{background:#e6f0fb;color:#115c98}.review{background:#efe9ff;color:#6942d8}.warning{background:#fff2dd;color:#9a5b00}
    .danger{background:#fde5e5;color:#bd2323}.success{background:#def7ea;color:#0f7b4b}.info{background:#dff5fb;color:#0d6f88}.default{background:#eef2f5;color:#4d5b6a}
    .alert{padding:14px 16px;border-radius:14px;margin-bottom:18px;font-weight:800}.success-bg{background:#def7ea;color:#0b6c42}.error-bg{background:#fde5e5;color:#a32222}.info-bg{background:#e7f3ff;color:#0b5f9f}
    .grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.grid-3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}.full{grid-column:1/-1}
    label{display:block;font-weight:800;color:#17324a;margin-bottom:6px;font-size:14px}
    input[type=text],input[type=password],input[type=number],input[type=email],select,textarea{width:100%;padding:12px 13px;border:1px solid #d5e0ea;border-radius:12px;background:#fff;font-size:14px}
    textarea{min-height:110px;resize:vertical}.empty{background:#fff;border:1px dashed #cad5e0;border-radius:18px;padding:26px;text-align:center;color:#65758b}
    .timeline{display:grid;gap:12px;margin-top:16px}.timeline-item{padding:14px 16px;background:#fff;border-radius:16px;border:1px solid #e8eef4}.timeline-item strong{display:block;margin-bottom:6px}
    .detail-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}.detail-box{background:#f7fafc;border:1px solid #e5edf5;border-radius:16px;padding:14px}.detail-box strong{display:block;font-size:12px;color:#58708a;text-transform:uppercase;letter-spacing:.04em;margin-bottom:6px}.detail-box span{font-size:15px;font-weight:700;color:#14283d}
    .note-block{background:#f7fafc;border:1px solid #e5edf5;border-radius:16px;padding:16px;margin-top:14px}.attachment-item{display:flex;justify-content:space-between;gap:12px;align-items:center;background:#f7fafc;border:1px solid #e5edf5;border-radius:14px;padding:12px 14px;margin-bottom:10px}
    .mini{font-size:12px;color:#728396}.muted{color:#6a7a8a}.help{display:block;margin-top:6px;font-size:12px;color:#5f7388;line-height:1.5}
    @media (max-width:1100px){.shell{display:block}.sidebar{width:100%}.hero{grid-template-columns:1fr}.content{padding:18px}.grid,.grid-3,.detail-grid{grid-template-columns:1fr}.brand-title{font-size:22px}}
    </style></head><body>";
    echo "<div class='topbar'><div class='brand'><img src='" . h($logoPath) . "' alt='Logo Hospital'><div><div class='brand-title'>" . h($title) . "</div><div class='brand-sub'>Portal de Compras Não-Padrão • Novo Hospital São Vicente</div></div></div>";
    if ($user) {
        $display = $user['full_name'] ?: $user['username'];
        echo "<div class='top-user'><div style='text-align:right'><div style='font-weight:900'>" . h($display) . "</div><div style='font-size:12px;opacity:.9'>" . h(ucfirst($user['role'])) . "</div></div><div class='avatar'>" . h(initials($display)) . "</div></div>";
    }
    echo "</div>";
    if ($user) {
        echo "<div class='shell'><aside class='sidebar'><h3>Navegação</h3>";
        if ($user['role'] === 'solicitante') {
            echo "<a href='?action=submit'>Nova solicitação</a><a href='?action=my_requests'>Minhas solicitações</a><a href='?action=jogo_top'>Jogo top 🎮</a><a href='?action=change_password'>Trocar senha</a><a href='?action=logout'>Sair</a></aside><main class='content'>";
        } else {
            echo "<a href='?'>Painel</a>";
            if (in_array($user['role'], ['compras','admin'], true)) echo "<a href='?action=submit'>Nova solicitação</a><a href='?action=my_requests'>Minhas solicitações</a>";
            echo "<a href='?action=dashboard'>Dashboard</a>";
            if ($user['role'] === 'admin') echo "<a href='?action=create_user'>Criar usuário</a><a href='?action=manage_users'>Gerenciar usuários</a>";
            if (in_array($user['role'], ['compras','admin'], true)) echo "<a href='?action=queue_compras_v4'>Fila de Compras</a><a href='?action=budget_targets'>Orçado x Realizado</a>";
            if (in_array($user['role'], ['diretoria','admin'], true)) echo "<a href='?action=queue_diretoria_v4'>Fila Diretoria</a>";
            if (in_array($user['role'], ['patrimonio','admin'], true)) echo "<a href='?action=queue_patrimonio'>Fila Patrimônio</a>";
            if (in_array($user['role'], ['gerente_suprimentos','diretoria','superintendente','admin'], true)) echo "<a href='?action=queue_aprovacoes'>Aprovação de Cotações</a>";
            echo "<a href='?action=all_requests'>Acompanhamento geral</a><a href='?action=jogo_top'>Jogo top 🎮</a><a href='?action=change_password'>Trocar senha</a><a href='?action=logout'>Sair</a></aside><main class='content'>";
        }
    } else {
        echo "<main class='content'>";
    }
}
function renderFooter(?array $user = null): void {
    echo "</main>";
    if ($user) echo "</div>";
    echo "</body></html>";
}
function actionForm(int $requestId, string $do, string $label, string $buttonClass, string $returnTo, bool $needsNote = false): string {
    $html = "<form method='post' action='?action=request_action_v4' style='display:inline-block;margin-right:8px;margin-bottom:8px'>";
    $html .= "<input type='hidden' name='request_id' value='{$requestId}'><input type='hidden' name='do' value='" . h($do) . "'><input type='hidden' name='return_to' value='" . h($returnTo) . "'>";
    if ($needsNote) $html .= "<input type='text' name='note' placeholder='Observação / parecer' style='margin-bottom:8px;min-width:240px'>";
    $html .= "<button class='btn {$buttonClass}' type='submit'>{$label}</button></form>";
    return $html;
}
function renderTimeline(PDO $pdo, int $requestId): void {
    $stmt = $pdo->prepare("SELECT * FROM request_events WHERE request_id = :request_id ORDER BY created_at DESC, id DESC");
    $stmt->execute([':request_id' => $requestId]);
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<div><h3 style='margin:16px 0 10px'>Histórico / rastreabilidade</h3>";
    if (!$events) {
        echo "<div class='empty'>Sem eventos registrados.</div>";
    } else {
        echo "<div class='timeline'>";
        foreach ($events as $ev) {
            echo "<div class='timeline-item'><strong>" . h($ev['event_type']) . "</strong><div>" . h($ev['actor_name'] ?: 'Sistema') . " • " . h($ev['created_at']) . "</div>";
            if (!empty($ev['event_note'])) echo "<div class='muted' style='margin-top:6px'>" . nl2br(h($ev['event_note'])) . "</div>";
            echo "</div>";
        }
        echo "</div>";
    }
    echo "</div>";
}
function renderAttachments(PDO $pdo, int $requestId, ?array $user = null): void {
    $stmt = $pdo->prepare("SELECT * FROM request_attachments WHERE request_id = :request_id ORDER BY created_at DESC, id DESC");
    $stmt->execute([':request_id' => $requestId]);
    $files = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<div><h3 style='margin:16px 0 10px'>Anexos</h3>";
    if ($user) {
        echo "<form method='post' action='?action=upload_attachment' enctype='multipart/form-data' class='note-block'>";
        echo "<input type='hidden' name='request_id' value='" . (int)$requestId . "'>";
        echo "<input type='hidden' name='return_to' value='?action=request_view_v4&id=" . (int)$requestId . "'>";
        echo "<label>Enviar novo anexo</label><input type='file' name='attachment' required>";
        echo "<div class='toolbar'><button class='btn btn-primary' type='submit'>Enviar anexo</button></div></form>";
    }
    if (!$files) {
        echo "<div class='empty'>Nenhum anexo enviado.</div>";
    } else {
        foreach ($files as $f) {
            echo "<div class='attachment-item'><div><strong>" . h($f['original_name']) . "</strong><div class='mini'>Enviado por " . h($f['uploaded_by_name'] ?: 'Sistema') . " • " . h($f['created_at']) . " • " . number_format(((int)$f['file_size'])/1024, 1, ',', '.') . " KB</div></div>";
            echo "<div><a class='btn btn-secondary' target='_blank' href='?action=download_attachment&id=" . (int)$f['id'] . "'>Abrir</a></div></div>";
        }
    }
    echo "</div>";
}

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header('Location: ?action=login');
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'login') {
    if (currentUser($pdo)) { header('Location: ?'); exit; }
    $loginError = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user || (int)($user['active'] ?? 1) !== 1 || !password_verify($password, $user['password_hash'])) {
            $loginError = 'Usuário ou senha inválidos.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            $pdo->prepare("UPDATE users SET last_login_at = :dt WHERE id = :id")->execute([':dt' => now(), ':id' => $user['id']]);
            header('Location: ?');
            exit;
        }
    }
    echo "<!DOCTYPE html><html lang='pt-BR'><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1.0'><title>Login • Compras Não-Padrão</title><style>
    *{box-sizing:border-box} body{margin:0;font-family:'Segoe UI',Arial,sans-serif;background:linear-gradient(180deg,#edf5fb 0%,#e6f0f8 55%,#dbe9f6 100%);color:#17324a;min-height:100vh;overflow:hidden}
    .bg-wave{position:fixed;inset:auto -10% -18% -10%;height:60%;background:radial-gradient(ellipse at center, rgba(66,153,225,.14) 0%, rgba(66,153,225,.08) 35%, rgba(66,153,225,0) 72%);pointer-events:none}
    .bg-wave2{position:fixed;inset:10% -20% auto auto;width:60vw;height:60vw;border-radius:50%;background:radial-gradient(circle, rgba(96,165,250,.10) 0%, rgba(96,165,250,.04) 40%, rgba(96,165,250,0) 70%);pointer-events:none}
    .wrap{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:32px;position:relative;z-index:2}
    .panel{width:100%;max-width:980px;text-align:center}
    .logo{width:100%;max-width:360px;height:auto;margin:0 auto 22px;display:block}
    h1{margin:0 0 14px;font-size:52px;font-weight:900;color:#143b5f}
    .subtitle{max-width:760px;margin:0 auto 28px;font-size:17px;line-height:1.7;color:#5c7086}
    .card{width:100%;max-width:360px;margin:0 auto;background:rgba(255,255,255,.82);backdrop-filter:blur(8px);border:1px solid rgba(207,225,240,.9);border-radius:24px;padding:22px 22px 18px;box-shadow:0 24px 50px rgba(20,59,95,.12)}
    label{display:block;text-align:left;font-size:14px;font-weight:800;color:#17324a;margin:8px 0 6px}
    .field{position:relative}.field input{width:100%;height:48px;border:1px solid #d6e3ef;border-radius:14px;padding:0 14px 0 42px;font-size:15px;background:#fff;color:#17324a;outline:none}.field input:focus{border-color:#4b9fe3;box-shadow:0 0 0 3px rgba(75,159,227,.15)}
    .icon{position:absolute;left:14px;top:50%;transform:translateY(-50%);font-size:16px;opacity:.65}
    .btn{width:100%;height:50px;margin-top:16px;border:none;border-radius:16px;background:linear-gradient(90deg,#0b65a7,#2e92df);color:#fff;font-size:16px;font-weight:900;cursor:pointer;box-shadow:0 10px 20px rgba(11,101,167,.25)}
    .btn:hover{filter:brightness(1.03)} .hint{margin-top:14px;font-size:14px;color:#4b89c8}.alert{max-width:360px;margin:0 auto 16px;background:#fde5e5;color:#a32222;border-radius:14px;padding:13px 14px;font-weight:800;border:1px solid #f5c9c9}
    @media (max-width:700px){h1{font-size:36px}.subtitle{font-size:15px}.wrap{padding:20px}.card{max-width:100%}}
    </style></head><body><div class='bg-wave'></div><div class='bg-wave2'></div><div class='wrap'><div class='panel'><img src='hospital_logo.png' alt='Novo Hospital São Vicente' class='logo'><h1>Bom dia, seja bem-vindo! ☀️</h1><p class='subtitle'>Para realizar uma solicitação de Compras Não-Padrão, faça login no sistema e preencha o formulário. Depois acompanhe o fluxo completo com rastreabilidade, aprovações e retorno da sua solicitação.</p>";
    if ($loginError) echo "<div class='alert'>" . h($loginError) . "</div>";
    echo "<form method='post' class='card'><label>Usuário</label><div class='field'><span class='icon'>👤</span><input type='text' name='username' placeholder='Usuário' required></div><label>Senha</label><div class='field'><span class='icon'>🔒</span><input type='password' name='password' placeholder='Senha' required></div><button class='btn' type='submit'>Entrar</button><div class='hint'>Acesso interno • Sistema de Compras Não-Padrão</div></form></div></div></body></html>";
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'submit') {
    $current = requireRole($pdo, ['solicitante','compras','admin']);
    $errors = [];
    $today = date('Y-m-d');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $numero = trim($_POST['numero'] ?? '');
        $solicitante = trim($_POST['solicitante'] ?? '');
        $solicitanteUserId = (int)$current['id'];
        $solicitanteEmail = trim($_POST['solicitante_email'] ?? '');
        $convenio = trim($_POST['convenio'] ?? '');
        $unidade = trim($_POST['unidade'] ?? '');
        $setor = trim($_POST['setor'] ?? '');
        $justificativa = trim($_POST['justificativa'] ?? '');
        $centroCusto = trim($_POST['centro_custo'] ?? '');
        $dataDesejada = trim($_POST['data_desejada'] ?? $today);
        $urgencia = trim($_POST['urgencia'] ?? '');
        $tipoMaterial = trim($_POST['tipo_material'] ?? '');
        $categoria = trim($_POST['categoria'] ?? '');
        $descricao = trim($_POST['descricao'] ?? '');
        $tipoPedido = 'Produto Não Padrão';
        $quantidade = (int)($_POST['quantidade'] ?? 0);
        $valorEstimado = (float)($_POST['valor_estimado'] ?? 0);
        $expenseGroup = inferExpenseGroup($tipoMaterial, $categoria);
        $dashboardScope = 'setor';

        if ($solicitante === '' || $setor === '' || $descricao === '' || $quantidade <= 0 || $justificativa === '' || $centroCusto === '' || $convenio === '' || $tipoMaterial === '' || $categoria === '') {
            $errors[] = 'Preencha convênio, setor, tipo da solicitação, categoria, descrição, justificativa, centro de custo e quantidade.';
        }
        if (!$errors) {
            $stmt = $pdo->prepare("
                INSERT INTO requests (
                    numero, solicitante, solicitante_user_id, solicitante_email, convenio, unidade, setor, tipo_material,
                    categoria, descricao, tipo_pedido, quantidade, valor_estimado, justificativa, centro_custo, data_desejada, urgencia,
                    expense_group, dashboard_scope, status, updated_at
                ) VALUES (
                    :numero, :solicitante, :solicitante_user_id, :solicitante_email, :convenio, :unidade, :setor, :tipo_material,
                    :categoria, :descricao, :tipo_pedido, :quantidade, :valor_estimado, :justificativa, :centro_custo, :data_desejada, :urgencia,
                    :expense_group, :dashboard_scope, 'Em Aprovação - Diretoria', :updated_at
                )
            ");
            $stmt->execute([
                ':numero' => $numero,
                ':solicitante' => $solicitante,
                ':solicitante_user_id' => $solicitanteUserId,
                ':solicitante_email' => $solicitanteEmail,
                ':convenio' => $convenio,
                ':unidade' => $unidade,
                ':setor' => $setor,
                ':tipo_material' => $tipoMaterial,
                ':categoria' => $categoria,
                ':descricao' => $descricao,
                ':tipo_pedido' => $tipoPedido,
                ':quantidade' => $quantidade,
                ':valor_estimado' => $valorEstimado,
                ':justificativa' => $justificativa,
                ':centro_custo' => $centroCusto,
                ':data_desejada' => $dataDesejada,
                ':urgencia' => $urgencia,
                ':expense_group' => $expenseGroup,
                ':dashboard_scope' => $dashboardScope,
                ':updated_at' => now()
            ]);
            $requestId = (int)$pdo->lastInsertId();
            logEvent($pdo, $requestId, 'Solicitação criada', 'Pedido enviado e encaminhado para aprovação da Diretoria.', null);
            if (isset($_FILES['attachment'])) {
                uploadAttachment($pdo, $_FILES['attachment'], $requestId, null, 'Anexo inicial do solicitante');
            }
            header('Location: ?action=submit&success=1');
            exit;
        }
    }
    renderHeader('Nova Solicitação', $current);
    if (isset($_GET['success'])) echo "<div class='alert success-bg'>Solicitação enviada com sucesso. Ela já foi para aprovação da Diretoria.</div>";
    if ($errors) echo "<div class='alert error-bg'>" . implode('<br>', array_map('h', $errors)) . "</div>";
    echo "<div class='section-title'><h2>Nova solicitação de compra não-padrão</h2></div><form method='post' enctype='multipart/form-data' class='card'>
            <div class='grid-3'>
                <div><label>Número / protocolo</label><input type='text' name='numero'></div>
                <div><label>Solicitante</label><input type='text' name='solicitante' value='" . h($current['full_name'] ?: $current['username']) . "' required readonly></div>
                <div><label>E-mail do solicitante</label><input type='email' name='solicitante_email'></div>
                <div><label>Convênio</label><select name='convenio' required>" . optionList(convenioOptions(), null, true) . "</select><span class='help'>Selecione a unidade correta do convênio para evitar lançamento errado no painel.</span></div>
                <div><label>Unidade / Local</label><input type='text' name='unidade'></div>
                <div><label>Setor</label><input type='text' name='setor' required></div>
                <div><label>Centro de custo</label><input type='text' name='centro_custo' required><span class='help'>" . h(explainCentroCusto()) . "</span></div>
                <div><label>Data da Solicitação</label><input type='date' name='data_desejada' value='" . h($today) . "' required></div>
                <div><label>Prioridade</label><select name='urgencia'>" . optionList(priorityOptions(), null, true) . "</select></div>
                <div><label>Tipo da solicitação</label><select name='tipo_material' required>" . optionList(materialTypeOptions(), null, true) . "</select></div>
                <div><label>Categoria</label><select name='categoria' required>" . optionList(categoryOptions(), null, true) . "</select></div>
                <div><label>Tipo de pedido</label><input type='text' name='tipo_pedido_exibicao' value='Produto Não Padrão' readonly><input type='hidden' name='tipo_pedido' value='Produto Não Padrão'></div>
                <div><label>Quantidade</label><input type='number' name='quantidade' min='1' required></div>
                <div><label>Valor estimado</label><input type='number' step='0.01' name='valor_estimado'></div>
                <div class='full'><label>Descrição do item / pedido</label><textarea name='descricao' required></textarea></div>
                <div class='full'><label>Justificativa</label><textarea name='justificativa' required></textarea></div>
                <div class='full'><label>Anexo inicial</label><input type='file' name='attachment'><span class='help'>Pode anexar imagem, PDF, orçamento, print ou documento de apoio.</span></div>
            </div>
            <div class='toolbar'><button class='btn btn-primary' type='submit'>Enviar para Diretoria</button><a class='btn btn-secondary' href='?'>Voltar</a></div>
          </form>";
    renderFooter();
    exit;
}


$current = currentUser($pdo);
if (!$current) { header('Location: ?action=login'); exit; }

if ((int)($current['must_change_password'] ?? 0) === 1 && (!isset($_GET['action']) || $_GET['action'] !== 'change_password')) {
    header('Location: ?action=change_password');
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'change_password') {
    $user = requireLogin($pdo);
    $errors = [];
    $success = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        if (!password_verify($currentPassword, $user['password_hash'])) $errors[] = 'Senha atual inválida.';
        if (strlen($newPassword) < 6) $errors[] = 'A nova senha deve ter pelo menos 6 caracteres.';
        if ($newPassword !== $confirmPassword) $errors[] = 'A confirmação da nova senha não confere.';
        if (!$errors) {
            $stmt = $pdo->prepare("UPDATE users SET password_hash = :hash, must_change_password = 0 WHERE id = :id");
            $stmt->execute([':hash' => password_hash($newPassword, PASSWORD_DEFAULT), ':id' => $user['id']]);
            $success = 'Senha alterada com sucesso.';
            $current = currentUser($pdo);
        }
    }
    renderHeader('Trocar Senha', $current);
    if ($success) echo "<div class='alert success-bg'>" . h($success) . "</div>";
    if ($errors) echo "<div class='alert error-bg'>" . implode('<br>', array_map('h', $errors)) . "</div>";
    echo "<div class='section-title'><h2>Trocar senha</h2></div><form method='post' class='card'>
            <div class='grid'>
                <div><label>Senha atual</label><input type='password' name='current_password' required></div>
                <div><label>Nova senha</label><input type='password' name='new_password' required></div>
                <div><label>Confirmar nova senha</label><input type='password' name='confirm_password' required></div>
            </div>
            <div class='toolbar'><button class='btn btn-primary' type='submit'>Salvar nova senha</button></div></form>";
    renderFooter($current);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'create_user') {
    $current = requireRole($pdo, ['admin']);
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = trim($_POST['username'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $role = trim($_POST['role'] ?? '');
        $password = trim($_POST['password'] ?? '');
        if ($username === '' || $role === '' || $password === '') $errors[] = 'Usuário, função e senha são obrigatórios.';
        if (!$errors) {
            try {
                $stmt = $pdo->prepare("INSERT INTO users (username, full_name, password_hash, role, active, must_change_password) VALUES (:username, :full_name, :hash, :role, 1, 1)");
                $stmt->execute([':username' => $username, ':full_name' => $fullName, ':hash' => password_hash($password, PASSWORD_DEFAULT), ':role' => $role]);
                header('Location: ?action=manage_users&created=1');
                exit;
            } catch (Throwable $e) {
                $errors[] = 'Não foi possível criar o usuário.';
            }
        }
    }
    renderHeader('Criar Usuário', $current);
    if ($errors) echo "<div class='alert error-bg'>" . implode('<br>', array_map('h', $errors)) . "</div>";
    echo "<div class='section-title'><h2>Novo usuário</h2></div><form method='post' class='card'>
            <div class='grid'>
                <div><label>Usuário</label><input type='text' name='username' required></div>
                <div><label>Nome completo</label><input type='text' name='full_name'></div>
                <div><label>Função</label><select name='role' required><option value=''>-- Selecione --</option><option value='solicitante'>Solicitante</option><option value='patrimonio'>Patrimônio</option><option value='compras'>Compras</option><option value='supervisora_compras'>Supervisora de Compras</option><option value='gerente_suprimentos'>Gerente de Suprimentos</option><option value='diretoria'>Diretoria</option><option value='superintendente'>Superintendente</option><option value='admin'>Admin</option></select></div>
                <div><label>Senha inicial</label><input type='password' name='password' required></div>
            </div>
            <div class='toolbar'><button class='btn btn-primary' type='submit'>Criar usuário</button><a class='btn btn-secondary' href='?action=manage_users'>Voltar</a></div></form>";
    renderFooter($current);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'edit_user') {
    $current = requireRole($pdo, ['admin']);
    $userId = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute([':id' => $userId]);
    $editUser = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$editUser) { header('Location: ?action=manage_users'); exit; }

    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = trim($_POST['username'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $role = trim($_POST['role'] ?? '');
        $active = (int)($_POST['active'] ?? 1);
        if ($username === '' || $role === '') $errors[] = 'Usuário e função são obrigatórios.';
        if (!$errors) {
            try {
                $upd = $pdo->prepare("UPDATE users SET username = :username, full_name = :full_name, role = :role, active = :active WHERE id = :id");
                $upd->execute([':username' => $username, ':full_name' => $fullName, ':role' => $role, ':active' => $active, ':id' => $userId]);
                header('Location: ?action=manage_users&updated=1');
                exit;
            } catch (Throwable $e) {
                $errors[] = 'Não foi possível atualizar o usuário.';
            }
        }
        $stmt->execute([':id' => $userId]);
        $editUser = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    renderHeader('Editar Usuário', $current);
    if ($errors) echo "<div class='alert error-bg'>" . implode('<br>', array_map('h', $errors)) . "</div>";
    echo "<div class='section-title'><h2>Editar usuário</h2></div><form method='post' class='card'>
            <input type='hidden' name='id' value='" . (int)$editUser['id'] . "'>
            <div class='grid'>
                <div><label>Usuário</label><input type='text' name='username' value='" . h($editUser['username']) . "' required></div>
                <div><label>Nome completo</label><input type='text' name='full_name' value='" . h($editUser['full_name']) . "'></div>
                <div><label>Função</label><select name='role' required>
                    <option value='solicitante' " . ($editUser['role'] === 'solicitante' ? 'selected' : '') . ">Solicitante</option>
                    <option value='patrimonio' " . ($editUser['role'] === 'patrimonio' ? 'selected' : '') . ">Patrimônio</option>
                    <option value='compras' " . ($editUser['role'] === 'compras' ? 'selected' : '') . ">Compras</option>
                    <option value='supervisora_compras' " . ($editUser['role'] === 'supervisora_compras' ? 'selected' : '') . ">Supervisora de Compras</option>
                    <option value='gerente_suprimentos' " . ($editUser['role'] === 'gerente_suprimentos' ? 'selected' : '') . ">Gerente de Suprimentos</option>
                    <option value='diretoria' " . ($editUser['role'] === 'diretoria' ? 'selected' : '') . ">Diretoria</option>
                    <option value='superintendente' " . ($editUser['role'] === 'superintendente' ? 'selected' : '') . ">Superintendente</option>
                    <option value='admin' " . ($editUser['role'] === 'admin' ? 'selected' : '') . ">Admin</option>
                </select></div>
                <div><label>Status</label><select name='active'><option value='1' " . ((int)$editUser['active'] === 1 ? 'selected' : '') . ">Ativo</option><option value='0' " . ((int)$editUser['active'] !== 1 ? 'selected' : '') . ">Inativo</option></select></div>
            </div>
            <div class='toolbar'><button class='btn btn-primary' type='submit'>Salvar alterações</button><a class='btn btn-secondary' href='?action=manage_users'>Voltar</a></div></form>";
    renderFooter($current);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'manage_users') {
    $current = requireRole($pdo, ['admin']);
    $tempPasswordMessage = null;

    if (isset($_GET['toggle'])) {
        $targetId = (int)$_GET['toggle'];
        if ($targetId !== (int)$current['id']) {
            $pdo->prepare("UPDATE users SET active = CASE WHEN active = 1 THEN 0 ELSE 1 END WHERE id = :id")->execute([':id' => $targetId]);
        }
        header('Location: ?action=manage_users');
        exit;
    }

    if (isset($_GET['reset'])) {
        $targetId = (int)$_GET['reset'];
        $tempPassword = randomTempPassword();
        $pdo->prepare("UPDATE users SET password_hash = :hash, must_change_password = 1 WHERE id = :id")->execute([':hash' => password_hash($tempPassword, PASSWORD_DEFAULT), ':id' => $targetId]);
        $tempPasswordMessage = "Senha temporária gerada para o usuário: {$tempPassword}";
    }

    $users = $pdo->query("SELECT * FROM users ORDER BY role, username")->fetchAll(PDO::FETCH_ASSOC);
    renderHeader('Gerenciar Usuários', $current);
    if (isset($_GET['created'])) echo "<div class='alert success-bg'>Usuário criado com sucesso.</div>";
    if (isset($_GET['updated'])) echo "<div class='alert success-bg'>Usuário atualizado com sucesso.</div>";
    if ($tempPasswordMessage) echo "<div class='alert info-bg'>" . h($tempPasswordMessage) . " <span class='mini'>Passe essa senha ao usuário e peça troca no primeiro acesso.</span></div>";
    echo "<div class='section-title'><h2>Gerenciamento de usuários</h2><a class='btn btn-primary' href='?action=create_user'>Novo usuário</a></div><table><tr><th>ID</th><th>Usuário</th><th>Nome</th><th>Função</th><th>Status</th><th>Último acesso</th><th>Ações</th></tr>";
    foreach ($users as $u) {
        echo "<tr><td>" . (int)$u['id'] . "</td><td>" . h($u['username']) . "</td><td>" . h($u['full_name']) . "</td><td>" . h(ucfirst($u['role'])) . "</td><td>" . ((int)($u['active'] ?? 1) === 1 ? "<span class='badge success'>Ativo</span>" : "<span class='badge danger'>Inativo</span>") . "</td><td>" . h($u['last_login_at'] ?: 'Nunca acessou') . "</td><td>" . "<a class='btn btn-secondary' href='?action=edit_user&id=" . (int)$u['id'] . "'>Editar</a> <a class='btn btn-warning' href='?action=manage_users&reset=" . (int)$u['id'] . "'>Resetar senha</a> <a class='btn btn-muted' href='?action=manage_users&toggle=" . (int)$u['id'] . "'>" . ((int)($u['active'] ?? 1) === 1 ? 'Inativar' : 'Ativar') . "</a></td></tr>";
    }
    echo "</table>";
    renderFooter($current);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'download_attachment') {
    $current = requireLogin($pdo);
    $attachmentId = (int)($_GET['id'] ?? 0);
    $stmt = $pdo->prepare("SELECT * FROM request_attachments WHERE id = :id");
    $stmt->execute([':id' => $attachmentId]);
    $file = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$file) die('Anexo não encontrado.');

    $fullPath = __DIR__ . '/' . ltrim((string)$file['file_path'], '/');
    if (!is_file($fullPath)) die('Arquivo físico não encontrado.');

    if (!headers_sent()) {
        header('Content-Description: File Transfer');
        header('Content-Type: ' . ($file['mime_type'] ?: 'application/octet-stream'));
        header('Content-Disposition: inline; filename="' . rawurlencode((string)$file['original_name']) . '"');
        header('Content-Length: ' . filesize($fullPath));
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');
    }
    readfile($fullPath);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'upload_attachment') {
    $current = requireRole($pdo, ['admin', 'compras', 'diretoria']);
    $requestId = (int)($_POST['request_id'] ?? 0);
    $returnTo = $_POST['return_to'] ?? '?';
    $request = requestById($pdo, $requestId);
    if (!$request) { header('Location: ?'); exit; }
    if (isset($_FILES['attachment'])) {
        uploadAttachment($pdo, $_FILES['attachment'], $requestId, $current, 'Anexo complementar');
    }
    header('Location: ' . $returnTo);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'request_action') {
    $current = requireRole($pdo, ['admin', 'compras', 'diretoria']);
    $requestId = (int)($_POST['request_id'] ?? 0);
    $do = $_POST['do'] ?? '';
    $note = trim($_POST['note'] ?? '');

    $stmt = $pdo->prepare("SELECT * FROM requests WHERE id = :id");
    $stmt->execute([':id' => $requestId]);
    $request = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$request) { header('Location: ?'); exit; }

    $newStatus = null;
    $sql = "UPDATE requests SET updated_at = :updated_at";
    $params = [':updated_at' => now(), ':id' => $requestId];

    if (in_array($current['role'], ['compras', 'admin'], true)) {
        if ($do === 'triage') {
            $newStatus = 'Em Triagem - Compras';
            $sql .= ", status = :status";
        } elseif ($do === 'return_to_requester') {
            $newStatus = 'Devolvido para Ajuste';
            $sql .= ", status = :status, purchase_note = :note";
            $params[':note'] = $note;
        } elseif ($do === 'cancel_by_purchases') {
            $newStatus = 'Cancelado por Compras';
            $sql .= ", status = :status, purchase_note = :note";
            $params[':note'] = $note;
        } elseif ($do === 'send_to_board') {
            $newStatus = 'Em Aprovação - Diretoria';
            $sql .= ", status = :status, purchase_note = :note";
            $params[':note'] = $note;
        } elseif ($do === 'start_execution') {
            $newStatus = 'Em Execução - Compras';
            $sql .= ", status = :status, purchase_note = :note";
            $params[':note'] = $note;
        } elseif ($do === 'finalize') {
            $newStatus = 'Finalizado';
            $sql .= ", status = :status, final_note = :note, finalized_by_user_id = :finalized_by_user_id";
            $params[':note'] = $note;
            $params[':finalized_by_user_id'] = $current['id'];
        }
    }

    if (in_array($current['role'], ['diretoria', 'admin'], true)) {
        if ($do === 'approve') {
            $newStatus = 'Aprovado pela Diretoria';
            $sql .= ", status = :status, director_note = :note, approved_by_user_id = :approved_by_user_id";
            $params[':note'] = $note;
            $params[':approved_by_user_id'] = $current['id'];
        } elseif ($do === 'board_adjust') {
            $newStatus = 'Ajuste Solicitado pela Diretoria';
            $sql .= ", status = :status, director_note = :note";
            $params[':note'] = $note;
        } elseif ($do === 'reject') {
            $newStatus = 'Rejeitado pela Diretoria';
            $sql .= ", status = :status, director_note = :note";
            $params[':note'] = $note;
        }
    }

    if ($newStatus) {
        $params[':status'] = $newStatus;
        $sql .= " WHERE id = :id";
        $pdo->prepare($sql)->execute($params);
        logEvent($pdo, $requestId, $newStatus, $note, $current);
    }
    header('Location: ' . ($_POST['return_to'] ?? '?'));
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'request_view') {
    $current = requireLogin($pdo);
    $requestId = (int)($_GET['id'] ?? 0);
    $r = requestById($pdo, $requestId);
    if (!$r) { header('Location: ?action=all_requests'); exit; }

    renderHeader('Detalhe da Solicitação', $current);
    if (isset($_GET['error']) && $_GET['error'] !== '') echo "<div class='alert error-bg'>" . h($_GET['error']) . "</div>";
    echo "<div class='section-title'><h2>Solicitação #" . (int)$r['id'] . "</h2><div>" . statusBadge($r['status']) . "</div></div>";
    echo "<div class='card'>";
    echo "<div class='toolbar' style='margin-top:0;margin-bottom:18px'><a class='btn btn-secondary' href='?action=all_requests'>Voltar</a>";
    if (in_array($current['role'], ['compras','admin'], true)) echo "<a class='btn btn-primary' href='?action=queue_compras_v4'>Fila de Compras</a>";
    if (in_array($current['role'], ['diretoria','admin'], true)) echo "<a class='btn btn-primary' href='?action=queue_diretoria_v4'>Fila da Diretoria</a>";
    echo "</div>";

    echo "<div class='detail-grid'>";
    $fields = [
        'Número / protocolo' => $r['numero'] ?: '-',
        'Solicitante' => $r['solicitante'] ?: '-',
        'E-mail' => $r['solicitante_email'] ?: '-',
        'Convênio' => $r['convenio'] ?: '-',
        'Unidade' => $r['unidade'] ?: '-',
        'Setor' => $r['setor'] ?: '-',
        'Tipo material / serviço' => $r['tipo_material'] ?: '-',
        'Categoria' => $r['categoria'] ?: '-',
        'Tipo de pedido' => $r['tipo_pedido'] ?: '-',
        'Quantidade' => (string)(int)$r['quantidade'],
        'Valor estimado' => moneyBr((float)$r['valor_estimado']),
        'Criado em' => $r['created_at'],
        'Atualizado em' => $r['updated_at'] ?: $r['created_at'],
        'Status atual' => $r['status'],
    ];
    foreach ($fields as $label => $value) {
        echo "<div class='detail-box'><strong>" . h($label) . "</strong><span>" . nl2br(h($value)) . "</span></div>";
    }
    echo "<div class='detail-box' style='grid-column:1/-1'><strong>Descrição completa</strong><span>" . nl2br(h($r['descricao'] ?: '-')) . "</span></div>";
    echo "</div>";

    echo "<div class='grid' style='margin-top:18px'>";
    echo "<div class='note-block'><strong>Observações de Compras</strong><div style='margin-top:8px'>" . nl2br(h($r['purchase_note'] ?: 'Sem observação.')) . "</div></div>";
    echo "<div class='note-block'><strong>Parecer da Diretoria</strong><div style='margin-top:8px'>" . nl2br(h($r['director_note'] ?: 'Sem parecer.')) . "</div></div>";
    echo "<div class='note-block full'><strong>Observação Final</strong><div style='margin-top:8px'>" . nl2br(h($r['final_note'] ?: 'Sem observação final.')) . "</div></div>";
    echo "</div>";
    $stockInfo = stockFulfillmentByRequest($pdo, (int)$r['id']);
    if ($stockInfo) {
        echo "<div class='note-block'><strong>Atendimento por Estoque</strong><div class='detail-grid' style='margin-top:12px'>";
        $stockFields = [
            'Código do produto' => $stockInfo['cd_produto'] ?: '-',
            'Nome do produto' => $stockInfo['ds_produto'] ?: '-',
            'Quantidade atendida' => (string)$stockInfo['qt_atendida'],
            'Local / estoque' => $stockInfo['ds_local_estoque'] ?: '-',
            'Responsável' => $stockInfo['nm_responsavel'] ?: '-',
            'Data/hora da baixa' => $stockInfo['dh_baixa'] ?: '-',
            'Movimento estoque' => $stockInfo['nr_movimento_estoque'] ?: '-',
        ];
        foreach ($stockFields as $label => $value) echo "<div class='detail-box'><strong>" . h($label) . "</strong><span>" . nl2br(h($value)) . "</span></div>";
        echo "<div class='detail-box' style='grid-column:1/-1'><strong>Observação do patrimônio</strong><span>" . nl2br(h($stockInfo['ds_observacao'] ?: '-')) . "</span></div>";
        echo "</div></div>";
    }

    if (in_array($current['role'], ['compras','admin'], true)) {
        echo "<div class='note-block'><strong>Ações de Compras</strong><div class='toolbar'>";
        if (in_array($r['status'], ['Enviado pelo Solicitante','Devolvido para Ajuste'], true)) {
            echo actionForm((int)$r['id'], 'triage', 'Assumir triagem', 'btn-secondary', '?action=request_view_v4&id=' . (int)$r['id']);
            echo actionForm((int)$r['id'], 'return_to_requester', 'Devolver ao solicitante', 'btn-warning', '?action=request_view_v4&id=' . (int)$r['id'], true);
            echo actionForm((int)$r['id'], 'cancel_by_purchases', 'Cancelar', 'btn-danger', '?action=request_view_v4&id=' . (int)$r['id'], true);
            echo actionForm((int)$r['id'], 'send_to_board', 'Enviar para Diretoria', 'btn-primary', '?action=request_view_v4&id=' . (int)$r['id'], true);
        }
        if (in_array($r['status'], ['Aprovado pela Diretoria','Ajuste Solicitado pela Diretoria'], true)) {
            echo actionForm((int)$r['id'], 'start_execution', 'Assumir execução', 'btn-secondary', '?action=request_view_v4&id=' . (int)$r['id'], true);
            echo actionForm((int)$r['id'], 'finalize', 'Finalizar', 'btn-success', '?action=request_view_v4&id=' . (int)$r['id'], true);
        }
        if ($r['status'] === 'Em Execução - Compras') {
            echo actionForm((int)$r['id'], 'finalize', 'Finalizar', 'btn-success', '?action=request_view_v4&id=' . (int)$r['id'], true);
        }
        echo "</div></div>";
    }

    if (in_array($current['role'], ['diretoria','admin'], true) && $r['status'] === 'Em Aprovação - Diretoria') {
        echo "<div class='note-block'><strong>Ações da Diretoria</strong><div class='toolbar'>";
        echo actionForm((int)$r['id'], 'approve', 'Aprovar', 'btn-success', '?action=request_view_v4&id=' . (int)$r['id'], true);
        echo actionForm((int)$r['id'], 'board_adjust', 'Pedir ajuste', 'btn-warning', '?action=request_view_v4&id=' . (int)$r['id'], true);
        echo actionForm((int)$r['id'], 'reject', 'Rejeitar', 'btn-danger', '?action=request_view_v4&id=' . (int)$r['id'], true);
        echo "</div></div>";
    }

    if (in_array($current['role'], ['solicitante','admin'], true) && ((int)($r['solicitante_user_id'] ?? 0) === (int)$current['id'] || $current['role'] === 'admin') && in_array($r['status'], ['Reprovado - Ajustes Solicitante'], true)) {
        echo "<div class='note-block'><strong>Ação do Solicitante</strong><div class='toolbar'><a class='btn btn-primary' href='?action=edit_request&id=" . (int)$r['id'] . "'>Editar e reenviar</a></div></div>";
    }
    renderAttachments($pdo, (int)$r['id'], $current);
    renderTimeline($pdo, (int)$r['id']);
    echo "</div>";
    renderFooter($current);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'budget_targets') {
    $current = requireRole($pdo, ['compras','admin']);
    $currentMonth = normalizeMonthRef((string)($_GET['month'] ?? date('Y-m')));
    $errors = [];
    $success = null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $referenceMonth = normalizeMonthRef((string)($_POST['reference_month'] ?? $currentMonth));
        $convenio = trim((string)($_POST['convenio'] ?? ''));
        $setor = trim((string)($_POST['setor'] ?? ''));
        $expenseGroup = trim((string)($_POST['expense_group'] ?? ''));
        $scopeType = trim((string)($_POST['scope_type'] ?? 'setor'));
        $budgetValue = (float)($_POST['budget_value'] ?? 0);
        $notes = trim((string)($_POST['notes'] ?? ''));

        if ($expenseGroup === '') $errors[] = 'Selecione a natureza do gasto.';
        if (!in_array($scopeType, array_keys(scopeOptions()), true)) $scopeType = 'setor';
        if ($scopeType === 'hospital') {
            $convenio = '';
            $setor = '';
        }
        if (!$errors) {
            $find = $pdo->prepare("SELECT * FROM budget_targets WHERE reference_month = :reference_month AND convenio = :convenio AND setor = :setor AND expense_group = :expense_group AND scope_type = :scope_type LIMIT 1");
            $find->execute([
                ':reference_month' => $referenceMonth,
                ':convenio' => $convenio,
                ':setor' => $setor,
                ':expense_group' => $expenseGroup,
                ':scope_type' => $scopeType
            ]);
            $existing = $find->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $pdo->prepare("UPDATE budget_targets SET budget_value = :budget_value, notes = :notes, updated_at = :updated_at, updated_by_user_id = :updated_by_user_id, updated_by_name = :updated_by_name WHERE id = :id")->execute([
                    ':budget_value' => $budgetValue,
                    ':notes' => $notes,
                    ':updated_at' => now(),
                    ':updated_by_user_id' => $current['id'],
                    ':updated_by_name' => $current['full_name'] ?: $current['username'],
                    ':id' => $existing['id']
                ]);
                $budgetTargetId = (int)$existing['id'];
                $previousValue = (float)$existing['budget_value'];
            } else {
                $pdo->prepare("INSERT INTO budget_targets (reference_month, convenio, setor, expense_group, scope_type, budget_value, notes, created_at, updated_at, updated_by_user_id, updated_by_name) VALUES (:reference_month, :convenio, :setor, :expense_group, :scope_type, :budget_value, :notes, :created_at, :updated_at, :updated_by_user_id, :updated_by_name)")->execute([
                    ':reference_month' => $referenceMonth,
                    ':convenio' => $convenio,
                    ':setor' => $setor,
                    ':expense_group' => $expenseGroup,
                    ':scope_type' => $scopeType,
                    ':budget_value' => $budgetValue,
                    ':notes' => $notes,
                    ':created_at' => now(),
                    ':updated_at' => now(),
                    ':updated_by_user_id' => $current['id'],
                    ':updated_by_name' => $current['full_name'] ?: $current['username'],
                ]);
                $budgetTargetId = (int)$pdo->lastInsertId();
                $previousValue = null;
            }

            $pdo->prepare("INSERT INTO budget_target_history (budget_target_id, reference_month, convenio, setor, expense_group, scope_type, previous_value, new_value, notes, changed_at, changed_by_user_id, changed_by_name) VALUES (:budget_target_id, :reference_month, :convenio, :setor, :expense_group, :scope_type, :previous_value, :new_value, :notes, :changed_at, :changed_by_user_id, :changed_by_name)")->execute([
                ':budget_target_id' => $budgetTargetId,
                ':reference_month' => $referenceMonth,
                ':convenio' => $convenio,
                ':setor' => $setor,
                ':expense_group' => $expenseGroup,
                ':scope_type' => $scopeType,
                ':previous_value' => $previousValue,
                ':new_value' => $budgetValue,
                ':notes' => $notes,
                ':changed_at' => now(),
                ':changed_by_user_id' => $current['id'],
                ':changed_by_name' => $current['full_name'] ?: $current['username'],
            ]);

            $success = 'Meta orçamentária salva com sucesso.';
            $currentMonth = $referenceMonth;
        }
    }

    $stmtTargets = $pdo->prepare("SELECT * FROM budget_targets WHERE reference_month = :reference_month ORDER BY scope_type, convenio, setor, expense_group");
    $stmtTargets->execute([':reference_month' => $currentMonth]);
    $targets = $stmtTargets->fetchAll(PDO::FETCH_ASSOC);

    $historyStmt = $pdo->prepare("SELECT * FROM budget_target_history WHERE reference_month = :reference_month ORDER BY changed_at DESC, id DESC LIMIT 20");
    $historyStmt->execute([':reference_month' => $currentMonth]);
    $history = $historyStmt->fetchAll(PDO::FETCH_ASSOC);

    renderHeader('Orçado x Realizado', $current);
    if ($success) echo "<div class='alert success-bg'>" . h($success) . "</div>";
    if ($errors) echo "<div class='alert error-bg'>" . implode('<br>', array_map('h', $errors)) . "</div>";
    echo "<div class='section-title'><h2>Cadastro de metas orçamentárias</h2><form method='get' style='display:flex;gap:8px;align-items:center'><input type='hidden' name='action' value='budget_targets'><input type='month' name='month' value='" . h($currentMonth) . "'><button class='btn btn-secondary' type='submit'>Trocar mês</button></form></div>";
    echo "<div class='card' style='margin-bottom:18px'><div class='grid-3'><div><label>Competência</label><input type='month' form='budget_form' name='reference_month' value='" . h($currentMonth) . "' required></div><div><label>Abrangência</label><select form='budget_form' name='scope_type' id='scope_type_budget'>" . optionList(scopeOptions(), 'setor', false) . "</select></div><div><label>Natureza do gasto</label><select form='budget_form' name='expense_group' required>" . optionList(expenseGroupOptions(), null, true) . "</select></div><div><label>Convênio</label><select form='budget_form' name='convenio' id='convenio_budget'>" . optionList(convenioOptions(), null, true) . "</select></div><div><label>Setor</label><input form='budget_form' type='text' name='setor' id='setor_budget'></div><div><label>Valor orçado</label><input form='budget_form' type='number' step='0.01' name='budget_value' required></div><div class='full'><label>Observações</label><textarea form='budget_form' name='notes' placeholder='Ex.: renovação do convênio, ajuste mensal, observação da supervisora'></textarea></div></div><form id='budget_form' method='post'><div class='toolbar'><button class='btn btn-primary' type='submit'>Salvar meta</button></div></form><div class='help'>A supervisão pode alterar o valor mês a mês sem apagar o histórico anterior. Use “Somente hospital” para gastos que não devem aparecer em todas as visões por setor/convênio.</div></div>";
    echo "<script>(function(){const scope=document.getElementById('scope_type_budget');const convenio=document.getElementById('convenio_budget');const setor=document.getElementById('setor_budget');function sync(){const onlyHospital=scope.value==='hospital';convenio.disabled=onlyHospital;setor.disabled=onlyHospital;if(onlyHospital){convenio.value='';setor.value='';}}scope.addEventListener('change',sync);sync();})();</script>";

    echo "<div class='section-title'><h2>Metas do mês</h2></div>";
    if (!$targets) {
        echo "<div class='empty'>Nenhuma meta cadastrada para " . h($currentMonth) . ".</div>";
    } else {
        echo "<table><tr><th>Competência</th><th>Abrangência</th><th>Convênio</th><th>Setor</th><th>Natureza</th><th>Valor orçado</th><th>Atualizado por</th><th>Atualizado em</th></tr>";
        foreach ($targets as $row) {
            echo "<tr><td>" . h($row['reference_month']) . "</td><td>" . h(formatScopeLabel($row['scope_type'])) . "</td><td>" . h($row['convenio'] ?: 'Hospital') . "</td><td>" . h($row['setor'] ?: '-') . "</td><td>" . h(expenseGroupOptions()[$row['expense_group']] ?? $row['expense_group']) . "</td><td>" . h(moneyBr((float)$row['budget_value'])) . "</td><td>" . h($row['updated_by_name'] ?: '-') . "</td><td>" . h($row['updated_at'] ?: $row['created_at']) . "</td></tr>";
        }
        echo "</table>";
    }

    echo "<div class='section-title'><h2>Últimas alterações</h2></div>";
    if (!$history) {
        echo "<div class='empty'>Sem alterações registradas neste mês.</div>";
    } else {
        echo "<table><tr><th>Quando</th><th>Quem</th><th>Abrangência</th><th>Convênio</th><th>Setor</th><th>Natureza</th><th>De</th><th>Para</th></tr>";
        foreach ($history as $row) {
            echo "<tr><td>" . h($row['changed_at']) . "</td><td>" . h($row['changed_by_name'] ?: '-') . "</td><td>" . h(formatScopeLabel($row['scope_type'])) . "</td><td>" . h($row['convenio'] ?: 'Hospital') . "</td><td>" . h($row['setor'] ?: '-') . "</td><td>" . h(expenseGroupOptions()[$row['expense_group']] ?? $row['expense_group']) . "</td><td>" . h($row['previous_value'] === null ? '-' : moneyBr((float)$row['previous_value'])) . "</td><td>" . h(moneyBr((float)$row['new_value'])) . "</td></tr>";
        }
        echo "</table>";
    }
    renderFooter($current);
    exit;
}


if (isset($_GET['action']) && $_GET['action'] === 'jogo_top') {
    $current = requireLogin($pdo);
    renderHeader('Jogo Top • Compras Run', $current);
    echo <<<HTML
<style>
.game-hero{position:relative;overflow:hidden;background:linear-gradient(135deg,#061529,#0b4d7a 52%,#16a7c8);color:#fff;border-radius:28px;padding:28px;box-shadow:0 24px 50px rgba(4,29,55,.22)}
.game-hero:before,.game-hero:after{content:"";position:absolute;border-radius:50%;filter:blur(2px);opacity:.35}.game-hero:before{width:260px;height:260px;background:#8ef3ff;right:-80px;top:-70px}.game-hero:after{width:210px;height:210px;background:#7c3aed;left:-80px;bottom:-90px}
.game-hero-inner{position:relative;z-index:1;display:grid;grid-template-columns:1fr 340px;gap:22px;align-items:center}.game-hero h1{font-size:44px;line-height:1;margin:8px 0 12px}.game-hero p{font-size:17px;line-height:1.55;color:#e7f8ff;margin:0}.game-chip{display:inline-flex;align-items:center;gap:8px;background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.24);border-radius:999px;padding:8px 14px;font-weight:900}.game-rules{display:grid;gap:10px}.game-rule{background:rgba(255,255,255,.13);border:1px solid rgba(255,255,255,.2);border-radius:18px;padding:12px 14px;font-weight:800}
.game-shell{display:grid;grid-template-columns:minmax(0,1fr) 300px;gap:18px;margin-top:18px}.game-board-card{background:#071426;border-radius:26px;padding:16px;box-shadow:0 18px 45px rgba(7,20,38,.22)}#comprasGame{width:100%;height:520px;display:block;border-radius:20px;background:#09111f;touch-action:none}.game-panel{display:grid;gap:14px}.game-score{background:#fff;border-radius:22px;padding:18px;box-shadow:0 12px 30px rgba(16,33,51,.08)}.game-score strong{display:block;color:#5d6e81;text-transform:uppercase;letter-spacing:.06em;font-size:12px}.game-score span{display:block;font-size:34px;font-weight:1000;color:#0f2b46;margin-top:4px}.game-btn{width:100%;font-size:16px}.game-keys{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}.game-key{border:none;border-radius:16px;padding:15px 0;background:#edf5fb;color:#143a5b;font-weight:1000;font-size:20px;box-shadow:inset 0 -2px 0 rgba(20,58,91,.12)}.game-key:active{transform:translateY(1px)}.game-note{font-size:13px;line-height:1.55;color:#63758a}.game-status{font-weight:900;color:#0f2b46;line-height:1.45}
@media (max-width:1100px){.game-hero-inner,.game-shell{grid-template-columns:1fr}.game-hero h1{font-size:34px}#comprasGame{height:420px}}
</style>
<div class="game-hero">
  <div class="game-hero-inner">
    <div>
      <span class="game-chip">🎮 Modo descanso rápido</span>
      <h1>Compras Run</h1>
      <p>Desvie dos atrasos, colete pedidos aprovados e faça a pontuação subir antes que o tempo acabe. Funciona no teclado e no celular.</p>
      <div class="cta-row"><button class="btn btn-success" id="startGame" type="button">Iniciar partida</button><button class="btn btn-secondary" id="pauseGame" type="button">Pausar</button></div>
    </div>
    <div class="game-rules">
      <div class="game-rule">📦 Pedido aprovado vale +10 pontos</div>
      <div class="game-rule">⏱️ Relógio dá +5 segundos</div>
      <div class="game-rule">🔥 Atraso tira 1 vida</div>
    </div>
  </div>
</div>
<div class="game-shell">
  <div class="game-board-card"><canvas id="comprasGame" width="920" height="520" aria-label="Jogo Compras Run"></canvas></div>
  <aside class="game-panel">
    <div class="game-score"><strong>Pontos</strong><span id="gameScore">0</span></div>
    <div class="game-score"><strong>Vidas</strong><span id="gameLives">3</span></div>
    <div class="game-score"><strong>Tempo</strong><span id="gameTime">60</span></div>
    <div class="card"><div class="game-status" id="gameStatus">Clique em iniciar para jogar.</div><p class="game-note">Use ← →, A/D ou os botões abaixo. A dificuldade aumenta conforme a pontuação.</p><div class="game-keys"><button class="game-key" data-move="left" type="button">←</button><button class="game-key" data-move="stop" type="button">•</button><button class="game-key" data-move="right" type="button">→</button></div></div>
  </aside>
</div>
<script>
(function(){
  const canvas=document.getElementById('comprasGame');
  const ctx=canvas.getContext('2d');
  const scoreEl=document.getElementById('gameScore');
  const livesEl=document.getElementById('gameLives');
  const timeEl=document.getElementById('gameTime');
  const statusEl=document.getElementById('gameStatus');
  const startBtn=document.getElementById('startGame');
  const pauseBtn=document.getElementById('pauseGame');
  const keys=document.querySelectorAll('.game-key');
  const W=canvas.width,H=canvas.height;
  let running=false,paused=false,last=0,spawn=0,score=0,lives=3,time=60,items=[],speed=280,move=0,player={x:W/2-42,y:H-78,w:84,h:46};
  function reset(){running=true;paused=false;last=0;spawn=0;score=0;lives=3;time=60;items=[];speed=280;move=0;player.x=W/2-player.w/2;statusEl.textContent='Colete pedidos e fuja dos atrasos!';sync();requestAnimationFrame(loop)}
  function sync(){scoreEl.textContent=score;livesEl.textContent=lives;timeEl.textContent=Math.max(0,Math.ceil(time))}
  function drawBackground(){
    const g=ctx.createLinearGradient(0,0,0,H);g.addColorStop(0,'#0b1730');g.addColorStop(1,'#0d3152');ctx.fillStyle=g;ctx.fillRect(0,0,W,H);
    ctx.strokeStyle='rgba(91,216,255,.16)';ctx.lineWidth=2;for(let x=40;x<W;x+=80){ctx.beginPath();ctx.moveTo(x,0);ctx.lineTo(x-150,H);ctx.stroke()}for(let y=40;y<H;y+=72){ctx.beginPath();ctx.moveTo(0,y);ctx.lineTo(W,y);ctx.stroke()}
  }
  function drawPlayer(){
    ctx.fillStyle='#21c786';ctx.beginPath();ctx.roundRect(player.x,player.y,player.w,player.h,14);ctx.fill();ctx.fillStyle='#07311f';ctx.font='900 25px Segoe UI, Arial';ctx.textAlign='center';ctx.fillText('🛒',player.x+player.w/2,player.y+32)
  }
  function spawnItem(){
    const roll=Math.random();
    const type=roll>.82?'clock':(roll>.58?'danger':'order');
    items.push({type:type,x:24+Math.random()*(W-72),y:-52,r:type==='danger'?25:23,vy:speed+Math.random()*120});
  }
  function drawItem(it){
    ctx.save();ctx.translate(it.x,it.y);ctx.fillStyle=it.type==='danger'?'#ef4444':(it.type==='clock'?'#fbbf24':'#38bdf8');ctx.beginPath();ctx.arc(0,0,it.r,0,Math.PI*2);ctx.fill();ctx.font='900 24px Segoe UI Emoji, Arial';ctx.textAlign='center';ctx.textBaseline='middle';ctx.fillStyle='#071426';ctx.fillText(it.type==='danger'?'🔥':(it.type==='clock'?'⏱️':'📦'),0,1);ctx.restore();
  }
  function hit(it){return it.x+it.r>player.x&&it.x-it.r<player.x+player.w&&it.y+it.r>player.y&&it.y-it.r<player.y+player.h}
  function finish(text){running=false;paused=false;statusEl.textContent=text+' Pontuação final: '+score+'.';draw();}
  function loop(ts){
    if(!running)return;if(paused){last=ts;requestAnimationFrame(loop);return}if(!last)last=ts;const dt=Math.min(.035,(ts-last)/1000);last=ts;time-=dt;spawn-=dt;speed=280+score*2.2;
    player.x=Math.max(0,Math.min(W-player.w,player.x+move*430*dt));
    if(spawn<=0){spawnItem();spawn=Math.max(.28,.78-score/450)}
    items.forEach(function(it){it.y+=it.vy*dt});
    items=items.filter(function(it){
      if(hit(it)){if(it.type==='danger'){lives--;statusEl.textContent='Atraso no caminho! Vida perdida.'}else if(it.type==='clock'){time+=5;score+=3;statusEl.textContent='Tempo extra liberado!'}else{score+=10;statusEl.textContent='Pedido aprovado coletado!'}return false}
      return it.y-it.r<H+20;
    });
    if(lives<=0){sync();finish('Fim de jogo: os atrasos dominaram.');return}if(time<=0){time=0;sync();finish('Tempo encerrado!');return}
    sync();draw();requestAnimationFrame(loop);
  }
  function draw(){drawBackground();items.forEach(drawItem);drawPlayer();ctx.fillStyle='rgba(255,255,255,.88)';ctx.font='800 16px Segoe UI, Arial';ctx.textAlign='left';ctx.fillText('Compras Run • colete 📦 e ⏱️',20,30)}
  startBtn.addEventListener('click',reset);
  pauseBtn.addEventListener('click',function(){if(!running)return;paused=!paused;statusEl.textContent=paused?'Partida pausada.':'Partida retomada!';});
  document.addEventListener('keydown',function(e){if(e.key==='ArrowLeft'||e.key.toLowerCase()==='a')move=-1;if(e.key==='ArrowRight'||e.key.toLowerCase()==='d')move=1;if(e.key===' '){e.preventDefault();pauseBtn.click()}});
  document.addEventListener('keyup',function(e){if(['ArrowLeft','ArrowRight','a','d','A','D'].includes(e.key))move=0});
  keys.forEach(function(btn){btn.addEventListener('pointerdown',function(){const m=btn.dataset.move;move=m==='left'?-1:(m==='right'?1:0)});btn.addEventListener('pointerup',function(){move=0});btn.addEventListener('pointerleave',function(){move=0})});
  if(!ctx.roundRect){ctx.roundRect=function(x,y,w,h,r){this.moveTo(x+r,y);this.arcTo(x+w,y,x+w,y+h,r);this.arcTo(x+w,y+h,x,y+h,r);this.arcTo(x,y+h,x,y,r);this.arcTo(x,y,x+w,y,r);return this;};}
  draw();
})();
</script>
HTML;
    renderFooter($current);
    exit;
}


if (isset($_GET['action']) && $_GET['action'] === 'dashboard') {
    $current = requireLogin($pdo);
    if ($current['role'] === 'solicitante') { header('Location: ?action=my_requests'); exit; }

    $selectedMonth = normalizeMonthRef((string)($_GET['month'] ?? date('Y-m')));
    $monthExpr = requestReferenceMonthExpression();
    $valueExpr = requestCommittedValueExpression();
    $approvedSql = approvedStatusesSql();

    $total = (int)$pdo->query("SELECT COUNT(*) FROM requests")->fetchColumn();
    $approvedMonth = (int)$pdo->query("SELECT COUNT(*) FROM requests WHERE {$monthExpr} = " . $pdo->quote($selectedMonth) . " AND status IN ({$approvedSql})")->fetchColumn();
    $finalizedMonth = (int)$pdo->query("SELECT COUNT(*) FROM requests WHERE {$monthExpr} = " . $pdo->quote($selectedMonth) . " AND status IN ('Compra Finalizada','Atendido por Estoque')")->fetchColumn();

    $stmtCards = $pdo->query("
        SELECT
            COALESCE(SUM(CASE WHEN {$monthExpr} = " . $pdo->quote($selectedMonth) . " AND status IN ({$approvedSql}) THEN {$valueExpr} ELSE 0 END),0) AS total_hospital,
            COALESCE(SUM(CASE WHEN {$monthExpr} = " . $pdo->quote($selectedMonth) . " AND status IN ({$approvedSql}) AND COALESCE(expense_group,'') = 'SERVICO' THEN {$valueExpr} ELSE 0 END),0) AS total_servico,
            COALESCE(SUM(CASE WHEN {$monthExpr} = " . $pdo->quote($selectedMonth) . " AND status IN ({$approvedSql}) AND COALESCE(expense_group,'') = 'INVESTIMENTO' THEN {$valueExpr} ELSE 0 END),0) AS total_investimento,
            COALESCE(SUM(CASE WHEN {$monthExpr} = " . $pdo->quote($selectedMonth) . " AND status IN ('Compra Finalizada','Atendido por Estoque') THEN {$valueExpr} ELSE 0 END),0) AS total_finalizado
        FROM requests
    ");
    $cards = $stmtCards->fetch(PDO::FETCH_ASSOC) ?: ['total_hospital'=>0,'total_servico'=>0,'total_investimento'=>0,'total_finalizado'=>0];

    $bySetor = $pdo->query("
        SELECT COALESCE(NULLIF(TRIM(setor),''),'Não informado') setor,
               COUNT(*) total,
               COALESCE(SUM({$valueExpr}),0) valor_total
          FROM requests
         WHERE {$monthExpr} = " . $pdo->quote($selectedMonth) . "
           AND status IN ({$approvedSql})
           AND COALESCE(dashboard_scope,'setor') = 'setor'
         GROUP BY COALESCE(NULLIF(TRIM(setor),''),'Não informado')
         ORDER BY valor_total DESC, total DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    $byConvenio = $pdo->query("
        SELECT COALESCE(NULLIF(TRIM(convenio),''),'Não informado') convenio,
               COUNT(*) total,
               COALESCE(SUM({$valueExpr}),0) valor_total
          FROM requests
         WHERE {$monthExpr} = " . $pdo->quote($selectedMonth) . "
           AND status IN ({$approvedSql})
           AND COALESCE(dashboard_scope,'setor') = 'setor'
         GROUP BY COALESCE(NULLIF(TRIM(convenio),''),'Não informado')
         ORDER BY valor_total DESC, total DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    $byExpense = $pdo->query("
        SELECT COALESCE(NULLIF(TRIM(expense_group),''),'ESTOQUE') expense_group,
               COUNT(*) total,
               COALESCE(SUM({$valueExpr}),0) valor_total
          FROM requests
         WHERE {$monthExpr} = " . $pdo->quote($selectedMonth) . "
           AND status IN ({$approvedSql})
         GROUP BY COALESCE(NULLIF(TRIM(expense_group),''),'ESTOQUE')
         ORDER BY valor_total DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    $byStatus = $pdo->query("
        SELECT status, COUNT(*) total, COALESCE(SUM({$valueExpr}),0) valor_total
          FROM requests
         WHERE {$monthExpr} = " . $pdo->quote($selectedMonth) . "
         GROUP BY status
         ORDER BY total DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    $targets = $pdo->prepare("SELECT * FROM budget_targets WHERE reference_month = :reference_month ORDER BY scope_type, convenio, setor, expense_group");
    $targets->execute([':reference_month' => $selectedMonth]);
    $targets = $targets->fetchAll(PDO::FETCH_ASSOC);

    $realizedMap = [];
    $realizedRows = $pdo->query("
        SELECT {$monthExpr} ref_month,
               COALESCE(NULLIF(TRIM(convenio),''),'') convenio,
               COALESCE(NULLIF(TRIM(setor),''),'') setor,
               COALESCE(NULLIF(TRIM(expense_group),''),'ESTOQUE') expense_group,
               COALESCE(dashboard_scope,'setor') scope_type,
               COALESCE(SUM({$valueExpr}),0) realized_value
          FROM requests
         WHERE {$monthExpr} = " . $pdo->quote($selectedMonth) . "
           AND status IN ({$approvedSql})
         GROUP BY {$monthExpr}, COALESCE(NULLIF(TRIM(convenio),''),''), COALESCE(NULLIF(TRIM(setor),''),''), COALESCE(NULLIF(TRIM(expense_group),''),'ESTOQUE'), COALESCE(dashboard_scope,'setor')
    ")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($realizedRows as $row) {
        $key = implode('|', [$row['ref_month'], $row['scope_type'], $row['convenio'], $row['setor'], $row['expense_group']]);
        $realizedMap[$key] = (float)$row['realized_value'];
    }

    renderHeader('Dashboard Gerencial', $current);
    echo "<div class='section-title'><h2>Dashboard gerencial</h2><form method='get' style='display:flex;gap:8px;align-items:center'><input type='hidden' name='action' value='dashboard'><input type='month' name='month' value='" . h($selectedMonth) . "'><button class='btn btn-secondary' type='submit'>Trocar mês</button></form></div>";
    echo "<div class='stats'>
            <div class='stat blue'><h4>Total de solicitações</h4><div class='num'>{$total}</div></div>
            <div class='stat purple'><h4>Valor hospital (" . h($selectedMonth) . ")</h4><div class='num' style='font-size:22px'>" . h(moneyBr((float)$cards['total_hospital'])) . "</div></div>
            <div class='stat orange'><h4>Serviço aprovado</h4><div class='num' style='font-size:22px'>" . h(moneyBr((float)$cards['total_servico'])) . "</div></div>
            <div class='stat green'><h4>Investimento aprovado</h4><div class='num' style='font-size:22px'>" . h(moneyBr((float)$cards['total_investimento'])) . "</div></div>
            <div class='stat red'><h4>Finalizado no mês</h4><div class='num' style='font-size:22px'>" . h(moneyBr((float)$cards['total_finalizado'])) . "</div></div>
          </div>";
    echo "<div class='card' style='margin-bottom:18px'><strong>Leitura do painel</strong><div class='help'>Os blocos “Por setor” e “Por convênio” usam apenas lançamentos marcados como <strong>Por setor / convênio</strong>. Gastos exclusivos do hospital entram no valor geral e no orçamento hospitalar, mas não contaminam o detalhamento indevido.</div><div class='help'>Solicitações consideradas: {$approvedMonth} aprovadas/comprometidas no mês e {$finalizedMonth} finalizadas/atendidas por estoque.</div></div>";

    echo "<div class='section-title'><h2>Orçado x realizado</h2></div>";
    if (!$targets) {
        echo "<div class='empty'>Nenhuma meta cadastrada para " . h($selectedMonth) . ". Cadastre em <a href='?action=budget_targets'>Orçado x Realizado</a>.</div>";
    } else {
        echo "<table><tr><th>Abrangência</th><th>Convênio</th><th>Setor</th><th>Natureza</th><th>Orçado</th><th>Realizado</th><th>Saldo</th><th>% comprometido</th></tr>";
        foreach ($targets as $row) {
            $key = implode('|', [$row['reference_month'], $row['scope_type'], $row['convenio'], $row['setor'], $row['expense_group']]);
            $realizado = (float)($realizedMap[$key] ?? 0);
            $orcado = (float)$row['budget_value'];
            $saldo = $orcado - $realizado;
            $perc = $orcado > 0 ? (($realizado / $orcado) * 100) : 0;
            echo "<tr><td>" . h(formatScopeLabel($row['scope_type'])) . "</td><td>" . h($row['convenio'] ?: 'Hospital') . "</td><td>" . h($row['setor'] ?: '-') . "</td><td>" . h(expenseGroupOptions()[$row['expense_group']] ?? $row['expense_group']) . "</td><td>" . h(moneyBr($orcado)) . "</td><td>" . h(moneyBr($realizado)) . "</td><td>" . h(moneyBr($saldo)) . "</td><td>" . h(number_format($perc, 1, ',', '.')) . "%</td></tr>";
        }
        echo "</table>";
    }

    echo "<div class='section-title'><h2>Por setor</h2></div>";
    if (!$bySetor) echo "<div class='empty'>Sem lançamentos válidos por setor neste mês.</div>";
    else {
        echo "<table><tr><th>Setor</th><th>Total</th><th>Valor aprovado/comprometido</th></tr>";
        foreach ($bySetor as $row) {
            echo "<tr><td>" . h($row['setor']) . "</td><td>" . (int)$row['total'] . "</td><td>" . h(moneyBr((float)$row['valor_total'])) . "</td></tr>";
        }
        echo "</table>";
    }

    echo "<div class='section-title'><h2>Por convênio</h2></div>";
    if (!$byConvenio) echo "<div class='empty'>Sem lançamentos válidos por convênio neste mês.</div>";
    else {
        echo "<table><tr><th>Convênio</th><th>Total</th><th>Valor aprovado/comprometido</th></tr>";
        foreach ($byConvenio as $row) {
            echo "<tr><td>" . h($row['convenio']) . "</td><td>" . (int)$row['total'] . "</td><td>" . h(moneyBr((float)$row['valor_total'])) . "</td></tr>";
        }
        echo "</table>";
    }

    echo "<div class='section-title'><h2>Por natureza do gasto</h2></div><table><tr><th>Natureza</th><th>Total</th><th>Valor aprovado/comprometido</th></tr>";
    foreach ($byExpense as $row) {
        echo "<tr><td>" . h(expenseGroupOptions()[$row['expense_group']] ?? $row['expense_group']) . "</td><td>" . (int)$row['total'] . "</td><td>" . h(moneyBr((float)$row['valor_total'])) . "</td></tr>";
    }
    echo "</table>";

    echo "<div class='section-title'><h2>Distribuição por status</h2></div><table><tr><th>Status</th><th>Total</th><th>Valor estimado/aprovado</th></tr>";
    foreach ($byStatus as $row) {
        echo "<tr><td>" . statusBadge($row['status']) . "</td><td>" . (int)$row['total'] . "</td><td>" . h(moneyBr((float)$row['valor_total'])) . "</td></tr>";
    }
    echo "</table>";
    renderFooter($current);
    exit;
}


if (isset($_GET['action']) && $_GET['action'] === 'save_quotation_notes') {
    $current = requireRole($pdo, ['compras','admin']);
    $requestId = (int)($_POST['request_id'] ?? 0);
    $returnTo = $_POST['return_to'] ?? '?';
    $note = trim($_POST['purchase_note'] ?? '');
    $pdo->prepare("UPDATE requests SET purchase_note = :purchase_note, status = 'Em Cotação', updated_at = :updated_at WHERE id = :id")->execute([':purchase_note' => $note, ':updated_at' => now(), ':id' => $requestId]);
    logEvent($pdo, $requestId, 'Compras atualizou quadro comparativo/justificativa', $note, $current);
    header('Location: ' . $returnTo);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'quotation_workspace') {
    $current = requireRole($pdo, ['compras','admin']);
    $requestId = (int)($_GET['id'] ?? 0);
    $r = requestById($pdo, $requestId);
    if (!$r) { header('Location: ?action=queue_compras_v4'); exit; }
    renderHeader('Compras - Cotação', $current);
    echo "<div class='section-title'><h2>Cotação da solicitação #" . (int)$r['id'] . "</h2><div>" . statusBadge($r['status']) . "</div></div>";
    echo "<div class='card'>";
    echo "<div class='toolbar' style='margin-top:0'><a class='btn btn-secondary' href='?action=queue_compras_v4'>Voltar à fila</a><a class='btn btn-secondary' href='?action=request_view_v4&id=" . (int)$r['id'] . "'>Abrir solicitação</a></div>";
    echo "<div class='detail-grid' style='margin-top:16px'>";
    $fields = [
        'Solicitante' => $r['solicitante'] ?: '-',
        'Setor' => $r['setor'] ?: '-',
        'Centro de custo' => $r['centro_custo'] ?: '-',
        'Urgência' => $r['urgencia'] ?: '-',
        'Quantidade' => (string)(int)$r['quantidade'],
        'Valor estimado' => moneyBr((float)$r['valor_estimado']),
        'Status' => $r['status'],
    ];
    foreach ($fields as $label => $value) echo "<div class='detail-box'><strong>" . h($label) . "</strong><span>" . h($value) . "</span></div>";
    echo "<div class='detail-box' style='grid-column:1/-1'><strong>Descrição</strong><span>" . nl2br(h($r['descricao'] ?: '-')) . "</span></div>";
    echo "</div>";

    echo "<div class='note-block'><strong>Quadro comparativo / justificativa de escolha</strong><form method='post' action='?action=save_quotation_notes'><input type='hidden' name='request_id' value='" . (int)$r['id'] . "'><input type='hidden' name='return_to' value='?action=quotation_workspace&id=" . (int)$r['id'] . "'><textarea name='purchase_note' placeholder='Descreva fornecedores avaliados, comparativo e justificativa da escolha'>" . h($r['purchase_note']) . "</textarea><div class='toolbar'><button class='btn btn-secondary' type='submit'>Salvar análise de compras</button></div></form></div>";

    renderQuotes($pdo, (int)$r['id'], $current);
    renderAttachments($pdo, (int)$r['id'], $current);

    echo "<div class='note-block'><strong>Concluir etapa de cotação</strong><div class='toolbar'>";
    echo actionForm((int)$r['id'], 'start_quotation', 'Marcar como Em Cotação', 'btn-secondary', '?action=quotation_workspace&id=' . (int)$r['id'], true);
    echo actionForm((int)$r['id'], 'send_quote_for_approval', 'Enviar para aprovação sequencial', 'btn-primary', '?action=quotation_workspace&id=' . (int)$r['id'], true);
    echo "</div></div>";
    renderTimeline($pdo, (int)$r['id']);
    echo "</div>";
    renderFooter($current);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'add_quote') {
    $current = requireRole($pdo, ['compras','admin']);
    $requestId = (int)($_POST['request_id'] ?? 0);
    $returnTo = $_POST['return_to'] ?? '?';
    $supplier = trim($_POST['supplier_name'] ?? '');
    $cdFornecedorMv = trim($_POST['cd_fornecedor_mv'] ?? '');
    $supplierFantasy = trim($_POST['supplier_fantasy'] ?? '');
    $supplierCnpj = trim($_POST['supplier_cnpj'] ?? '');
    $supplierEmail = trim($_POST['supplier_email'] ?? '');
    $quoteValue = (float)($_POST['quote_value'] ?? 0);
    $delivery = trim($_POST['delivery_time'] ?? '');
    $quoteNote = trim($_POST['quote_note'] ?? '');
    if ($supplier !== '') {
        $stmt = $pdo->prepare("INSERT INTO request_quotes (request_id, cd_fornecedor_mv, supplier_name, supplier_fantasy, supplier_cnpj, supplier_email, quote_value, delivery_time, quote_note, created_at, created_by_user_id, created_by_name) VALUES (:request_id, :cd_fornecedor_mv, :supplier_name, :supplier_fantasy, :supplier_cnpj, :supplier_email, :quote_value, :delivery_time, :quote_note, :created_at, :created_by_user_id, :created_by_name)");
        $stmt->execute([
            ':request_id' => $requestId,
            ':cd_fornecedor_mv' => $cdFornecedorMv,
            ':supplier_name' => $supplier,
            ':supplier_fantasy' => $supplierFantasy,
            ':supplier_cnpj' => $supplierCnpj,
            ':supplier_email' => $supplierEmail,
            ':quote_value' => $quoteValue,
            ':delivery_time' => $delivery,
            ':quote_note' => $quoteNote,
            ':created_at' => now(),
            ':created_by_user_id' => $current['id'],
            ':created_by_name' => $current['full_name'] ?: $current['username'],
        ]);
        $pdo->prepare("UPDATE requests SET status = 'Em Cotação', updated_at = :updated_at WHERE id = :id")->execute([':updated_at' => now(), ':id' => $requestId]);
        logEvent($pdo, $requestId, 'Cotação registrada', 'Fornecedor: ' . $supplier . ' | Código MV: ' . $cdFornecedorMv . ' | Valor: ' . moneyBr($quoteValue), $current);
    }
    header('Location: ' . $returnTo);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'request_action_v4') {
    $current = requireRole($pdo, ['admin', 'compras', 'diretoria', 'patrimonio', 'solicitante', 'gerente_suprimentos', 'superintendente']);
    $requestId = (int)($_POST['request_id'] ?? 0);
    $do = $_POST['do'] ?? '';
    $note = trim($_POST['note'] ?? '');
    $returnTo = $_POST['return_to'] ?? '?';
    $valorFinal = (float)($_POST['valor_final_aprovado'] ?? 0);
    $mvProcesso = trim($_POST['mv_processo'] ?? '');
    $request = requestById($pdo, $requestId);
    $expenseGroupFinal = trim((string)($_POST['expense_group_final'] ?? ($request['expense_group'] ?? '')));
    $dashboardScopeFinal = trim((string)($_POST['dashboard_scope'] ?? ($request['dashboard_scope'] ?? 'setor')));
    if (!$request) { header('Location: ?'); exit; }

    if ($do === 'director_approve' && in_array($current['role'], ['diretoria','admin'], true)) {
        $pdo->prepare("UPDATE requests SET status = 'Em Análise - Patrimônio', director_note = :note, updated_at = :updated_at WHERE id = :id")->execute([':note' => $note, ':updated_at' => now(), ':id' => $requestId]);
        logEvent($pdo, $requestId, 'Diretoria aprovou solicitação', $note, $current);
    } elseif ($do === 'director_reject' && in_array($current['role'], ['diretoria','admin'], true)) {
        $pdo->prepare("UPDATE requests SET status = 'Reprovado - Ajustes Solicitante', director_note = :note, updated_at = :updated_at WHERE id = :id")->execute([':note' => $note, ':updated_at' => now(), ':id' => $requestId]);
        logEvent($pdo, $requestId, 'Diretoria reprovou solicitação', $note, $current);
    } elseif ($do === 'return_to_director' && in_array($current['role'], ['compras','admin'], true)) {
        $pdo->prepare("UPDATE requests SET status = 'Em Aprovação - Diretoria', purchase_note = :note, updated_at = :updated_at WHERE id = :id")->execute([':note' => $note, ':updated_at' => now(), ':id' => $requestId]);
        logEvent($pdo, $requestId, 'Solicitação ajustada e reenviada à Diretoria', $note, $current);
    } elseif ($do === 'stock_fulfill' && in_array($current['role'], ['patrimonio','admin'], true)) {
        $cdProduto = trim($_POST['cd_produto'] ?? '');
        $dsProduto = trim($_POST['ds_produto'] ?? '');
        $qtAtendida = (float)($_POST['qt_atendida'] ?? 0);
        $localEstoque = trim($_POST['ds_local_estoque'] ?? '');
        $responsavelPatrimonio = trim($_POST['nm_responsavel'] ?? ($current['full_name'] ?: $current['username']));
        $dhBaixa = trim($_POST['dh_baixa'] ?? now());
        $nrMovimento = trim($_POST['nr_movimento_estoque'] ?? '');
        if ($cdProduto === '' || $dsProduto === '' || $qtAtendida <= 0) {
            logEvent($pdo, $requestId, 'Tentativa de atendimento por estoque bloqueada', 'Preencha código do produto, nome do produto e quantidade atendida.', $current);
            header('Location: ' . $returnTo . (strpos($returnTo, '?') !== false ? '&' : '?') . 'error=' . urlencode('Preencha código do produto, nome do produto e quantidade atendida.'));
            exit;
        }
        $stmtStock = $pdo->prepare("INSERT INTO request_stock_fulfillments (request_id, cd_produto, ds_produto, qt_atendida, ds_local_estoque, nm_responsavel, dh_baixa, nr_movimento_estoque, ds_observacao, created_at, created_by_user_id, created_by_name) VALUES (:request_id, :cd_produto, :ds_produto, :qt_atendida, :ds_local_estoque, :nm_responsavel, :dh_baixa, :nr_movimento_estoque, :ds_observacao, :created_at, :created_by_user_id, :created_by_name)");
        $stmtStock->execute([
            ':request_id' => $requestId,
            ':cd_produto' => $cdProduto,
            ':ds_produto' => $dsProduto,
            ':qt_atendida' => $qtAtendida,
            ':ds_local_estoque' => $localEstoque,
            ':nm_responsavel' => $responsavelPatrimonio,
            ':dh_baixa' => $dhBaixa,
            ':nr_movimento_estoque' => $nrMovimento,
            ':ds_observacao' => $note,
            ':created_at' => now(),
            ':created_by_user_id' => $current['id'],
            ':created_by_name' => $current['full_name'] ?: $current['username'],
        ]);
        $pdo->prepare("UPDATE requests SET status = 'Atendido por Estoque', final_note = :note, expense_group = 'ESTOQUE', updated_at = :updated_at WHERE id = :id")->execute([':note' => $note, ':updated_at' => now(), ':id' => $requestId]);
        logEvent($pdo, $requestId, 'Patrimônio atendeu por estoque', 'Produto: ' . $cdProduto . ' - ' . $dsProduto . ' | Quantidade: ' . $qtAtendida . ($nrMovimento !== '' ? ' | Movimento: ' . $nrMovimento : '') . ($note !== '' ? ' | Obs: ' . $note : ''), $current);
    } elseif ($do === 'stock_forward' && in_array($current['role'], ['patrimonio','admin'], true)) {
        $pdo->prepare("UPDATE requests SET status = 'Encaminhado para Compras', updated_at = :updated_at WHERE id = :id")->execute([':updated_at' => now(), ':id' => $requestId]);
        logEvent($pdo, $requestId, 'Patrimônio encaminhou para Compras', $note, $current);
    } elseif ($do === 'start_quotation' && in_array($current['role'], ['compras','admin'], true)) {
        $pdo->prepare("UPDATE requests SET status = 'Em Cotação', purchase_note = :note, updated_at = :updated_at WHERE id = :id")->execute([':note' => $note, ':updated_at' => now(), ':id' => $requestId]);
        logEvent($pdo, $requestId, 'Compras iniciou cotação', $note, $current);
    } elseif ($do === 'send_quote_for_approval' && in_array($current['role'], ['compras','admin'], true)) {
        $qt = (int)$pdo->query("SELECT COUNT(*) FROM request_quotes WHERE request_id = " . (int)$requestId)->fetchColumn();
        $analiseCompras = trim((string)($request['purchase_note'] ?? ''));
        if ($qt < 3) {
            logEvent($pdo, $requestId, 'Tentativa de envio para aprovação bloqueada', 'É obrigatório registrar pelo menos 3 cotações antes de enviar para aprovação sequencial.', $current);
            header('Location: ' . $returnTo . (strpos($returnTo, '?') !== false ? '&' : '?') . 'error=' . urlencode('É obrigatório registrar pelo menos 3 cotações antes de enviar para aprovação sequencial.'));
            exit;
        }
        if ($analiseCompras === '') {
            logEvent($pdo, $requestId, 'Tentativa de envio para aprovação bloqueada', 'É obrigatório salvar o quadro comparativo / justificativa de escolha antes de enviar para aprovação sequencial.', $current);
            header('Location: ' . $returnTo . (strpos($returnTo, '?') !== false ? '&' : '?') . 'error=' . urlencode('Salve o quadro comparativo / justificativa de escolha antes de enviar para aprovação sequencial.'));
            exit;
        }
        createApprovalCycle($pdo, $requestId);
        $first = quoteApprovalFlow()[1]['status'];
        $pdo->prepare("UPDATE requests SET status = :status, purchase_note = :purchase_note, updated_at = :updated_at WHERE id = :id")->execute([':status' => $first, ':purchase_note' => $analiseCompras, ':updated_at' => now(), ':id' => $requestId]);
        logEvent($pdo, $requestId, 'Compras enviou cotação para aprovação sequencial', trim($note . ' | Cotações registradas: ' . $qt), $current);
    } elseif ($do === 'approve_quote' && in_array($current['role'], ['solicitante','gerente_suprimentos','diretoria','superintendente','admin'], true)) {
        $step = currentApprovalStep($pdo, $requestId);
        if ($step && ($step['approver_role'] === $current['role'] || $current['role'] === 'admin')) {
            $pdo->prepare("UPDATE request_approval_steps SET status = 'Aprovado', acted_by_user_id = :acted_by_user_id, acted_by_name = :acted_by_name, action_note = :action_note, acted_at = :acted_at WHERE id = :id")->execute([':acted_by_user_id' => $current['id'], ':acted_by_name' => $current['full_name'] ?: $current['username'], ':action_note' => $note, ':acted_at' => now(), ':id' => $step['id']]);
            $next = currentApprovalStep($pdo, $requestId);
            if ($next) {
                foreach (quoteApprovalFlow() as $flow) {
                    if ($flow['role'] === $next['approver_role']) {
                        $pdo->prepare("UPDATE requests SET status = :status, updated_at = :updated_at WHERE id = :id")->execute([':status' => $flow['status'], ':updated_at' => now(), ':id' => $requestId]);
                    }
                }
                logEvent($pdo, $requestId, 'Aprovação de cotação concluída', $note, $current);
            } else {
                $pdo->prepare("UPDATE requests SET status = 'Cotação Aprovada - Compras Finalizar', updated_at = :updated_at WHERE id = :id")->execute([':updated_at' => now(), ':id' => $requestId]);
                logEvent($pdo, $requestId, 'Fluxo de aprovação de cotação concluído', $note, $current);
            }
        }
    } elseif ($do === 'reject_quote' && in_array($current['role'], ['solicitante','gerente_suprimentos','diretoria','superintendente','admin'], true)) {
        $step = currentApprovalStep($pdo, $requestId);
        if ($step && ($step['approver_role'] === $current['role'] || $current['role'] === 'admin')) {
            $pdo->prepare("UPDATE request_approval_steps SET status = 'Reprovado', acted_by_user_id = :acted_by_user_id, acted_by_name = :acted_by_name, action_note = :action_note, acted_at = :acted_at WHERE id = :id")->execute([':acted_by_user_id' => $current['id'], ':acted_by_name' => $current['full_name'] ?: $current['username'], ':action_note' => $note, ':acted_at' => now(), ':id' => $step['id']]);
            $pdo->prepare("UPDATE requests SET status = 'Reprovado - Retornar a Compras', updated_at = :updated_at WHERE id = :id")->execute([':updated_at' => now(), ':id' => $requestId]);
            logEvent($pdo, $requestId, 'Cotação reprovada e retornada para Compras', $note, $current);
        }
    } elseif ($do === 'finalize_purchase' && in_array($current['role'], ['compras','admin'], true)) {
        if ($expenseGroupFinal === '') {
            $expenseGroupFinal = inferExpenseGroup((string)($request['tipo_material'] ?? ''), (string)($request['categoria'] ?? ''));
        }
        if (!in_array($dashboardScopeFinal, array_keys(scopeOptions()), true)) {
            $dashboardScopeFinal = 'setor';
        }
        $pdo->prepare("UPDATE requests SET status = 'Compra Finalizada', final_note = :note, valor_final_aprovado = :valor_final_aprovado, mv_processo = :mv_processo, expense_group = :expense_group, dashboard_scope = :dashboard_scope, finalized_by_user_id = :finalized_by_user_id, updated_at = :updated_at WHERE id = :id")->execute([':note' => $note, ':valor_final_aprovado' => $valorFinal, ':mv_processo' => $mvProcesso, ':expense_group' => $expenseGroupFinal, ':dashboard_scope' => $dashboardScopeFinal, ':finalized_by_user_id' => $current['id'], ':updated_at' => now(), ':id' => $requestId]);
        logEvent($pdo, $requestId, 'Compra finalizada', trim($note . ' | Valor final: ' . moneyBr($valorFinal) . ' | Processo MV: ' . $mvProcesso . ' | Natureza: ' . (expenseGroupOptions()[$expenseGroupFinal] ?? $expenseGroupFinal) . ' | Painel: ' . formatScopeLabel($dashboardScopeFinal)), $current);
    }

    header('Location: ' . $returnTo);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'request_view_v4') {
    $current = requireLogin($pdo);
    $requestId = (int)($_GET['id'] ?? 0);
    $r = requestById($pdo, $requestId);
    if (!$r) { header('Location: ?action=all_requests'); exit; }
    $step = currentApprovalStep($pdo, $requestId);
    renderHeader('Detalhe da Solicitação', $current);
    if (isset($_GET['error']) && $_GET['error'] !== '') echo "<div class='alert error-bg'>" . h($_GET['error']) . "</div>";
    echo "<div class='section-title'><h2>Solicitação #" . (int)$r['id'] . "</h2><div>" . statusBadge($r['status']) . "</div></div>";
    echo "<div class='card'>";
    echo "<div class='detail-grid'>";
    $fields = [
        'Número / protocolo' => $r['numero'] ?: '-', 'Solicitante' => $r['solicitante'] ?: '-', 'E-mail' => $r['solicitante_email'] ?: '-',
        'Convênio' => $r['convenio'] ?: '-', 'Unidade' => $r['unidade'] ?: '-', 'Setor' => $r['setor'] ?: '-', 'Centro de custo' => $r['centro_custo'] ?: '-',
        'Prioridade' => $r['urgencia'] ?: '-', 'Data da Solicitação' => $r['data_desejada'] ?: '-', 'Tipo da solicitação' => $r['tipo_material'] ?: '-', 'Categoria' => $r['categoria'] ?: '-',
        'Tipo de pedido' => $r['tipo_pedido'] ?: '-', 'Quantidade' => (string)(int)$r['quantidade'], 'Valor estimado' => moneyBr((float)$r['valor_estimado']),
        'Natureza do gasto' => expenseGroupOptions()[$r['expense_group']] ?? ($r['expense_group'] ?: '-'), 'Abrangência no painel' => formatScopeLabel($r['dashboard_scope'] ?? 'setor'),
        'Valor final aprovado' => moneyBr((float)$r['valor_final_aprovado']), 'Processo MV' => $r['mv_processo'] ?: '-', 'Criado em' => $r['created_at'], 'Atualizado em' => $r['updated_at'] ?: $r['created_at'],
        'Aprovação pendente com' => $step['approver_role'] ?? '-', 'Status atual' => $r['status'],
    ];
    foreach ($fields as $label => $value) echo "<div class='detail-box'><strong>" . h($label) . "</strong><span>" . nl2br(h($value)) . "</span></div>";
    echo "<div class='detail-box' style='grid-column:1/-1'><strong>Descrição completa</strong><span>" . nl2br(h($r['descricao'] ?: '-')) . "</span></div>";
    echo "<div class='detail-box' style='grid-column:1/-1'><strong>Justificativa</strong><span>" . nl2br(h($r['justificativa'] ?: '-')) . "</span></div>";
    echo "</div>";
    echo "<div class='note-block' style='margin-top:18px'><strong>Como funciona o histórico / rastreabilidade</strong><div class='help'>" . h(explainTimeline()) . "</div></div>";
    echo "<div class='grid' style='margin-top:18px'>";
    echo "<div class='note-block'><strong>Observações de Compras</strong><div style='margin-top:8px'>" . nl2br(h($r['purchase_note'] ?: 'Sem observação.')) . "</div></div>";
    echo "<div class='note-block'><strong>Parecer da Diretoria</strong><div style='margin-top:8px'>" . nl2br(h($r['director_note'] ?: 'Sem parecer.')) . "</div></div>";
    echo "<div class='note-block full'><strong>Observação Final</strong><div style='margin-top:8px'>" . nl2br(h($r['final_note'] ?: 'Sem observação final.')) . "</div></div>";
    echo "</div>";
    $stockInfo = stockFulfillmentByRequest($pdo, (int)$r['id']);
    if ($stockInfo) {
        echo "<div class='note-block'><strong>Atendimento por Estoque</strong><div class='detail-grid' style='margin-top:12px'>";
        $stockFields = [
            'Código do produto' => $stockInfo['cd_produto'] ?: '-',
            'Nome do produto' => $stockInfo['ds_produto'] ?: '-',
            'Quantidade atendida' => (string)$stockInfo['qt_atendida'],
            'Local / estoque' => $stockInfo['ds_local_estoque'] ?: '-',
            'Responsável' => $stockInfo['nm_responsavel'] ?: '-',
            'Data/hora da baixa' => $stockInfo['dh_baixa'] ?: '-',
            'Movimento estoque' => $stockInfo['nr_movimento_estoque'] ?: '-',
        ];
        foreach ($stockFields as $label => $value) echo "<div class='detail-box'><strong>" . h($label) . "</strong><span>" . nl2br(h($value)) . "</span></div>";
        echo "<div class='detail-box' style='grid-column:1/-1'><strong>Observação do patrimônio</strong><span>" . nl2br(h($stockInfo['ds_observacao'] ?: '-')) . "</span></div>";
        echo "</div></div>";
    }

    echo "<div class='toolbar'><a class='btn btn-secondary' href='?action=all_requests'>Voltar</a></div>";

    if (in_array($current['role'], ['diretoria','admin'], true) && $r['status'] === 'Em Aprovação - Diretoria') {
        echo "<div class='note-block'><strong>Ações da Diretoria</strong><div class='toolbar'>";
        echo actionForm((int)$r['id'], 'director_approve', 'Aprovar e enviar ao Patrimônio', 'btn-success', '?action=request_view_v4&id=' . (int)$r['id'], true);
        echo actionForm((int)$r['id'], 'director_reject', 'Reprovar / pedir ajuste', 'btn-danger', '?action=request_view_v4&id=' . (int)$r['id'], true);
        echo "</div></div>";
    }
    if (in_array($current['role'], ['patrimonio','admin'], true) && $r['status'] === 'Em Análise - Patrimônio') {
        echo "<div class='note-block'><strong>Ações do Patrimônio</strong>";
        echo "<form method='post' action='?action=request_action_v4' style='margin-top:14px'>";
        echo "<input type='hidden' name='request_id' value='" . (int)$r['id'] . "'><input type='hidden' name='do' value='stock_fulfill'><input type='hidden' name='return_to' value='?action=request_view_v4&id=" . (int)$r['id'] . "'>";
        echo "<div class='grid'><div><label>Código do produto</label><input type='text' name='cd_produto' required></div><div><label>Nome do produto</label><input type='text' name='ds_produto' required></div><div><label>Quantidade atendida</label><input type='number' step='0.01' name='qt_atendida' required></div><div><label>Local / estoque</label><input type='text' name='ds_local_estoque'></div><div><label>Responsável</label><input type='text' name='nm_responsavel' value='" . h($current['full_name'] ?: $current['username']) . "'></div><div><label>Data/hora da baixa</label><input type='text' name='dh_baixa' value='" . h(now()) . "'></div><div><label>Número do movimento</label><input type='text' name='nr_movimento_estoque'></div><div class='full'><label>Observação do patrimônio</label><textarea name='note'></textarea></div></div>";
        echo "<div class='toolbar'><button class='btn btn-success' type='submit'>Atender por estoque</button></div></form>";
        echo "<div class='toolbar'>";
        echo actionForm((int)$r['id'], 'stock_forward', 'Encaminhar para Compras', 'btn-primary', '?action=request_view_v4&id=' . (int)$r['id'], true);
        echo "</div></div>";
    }
    if (in_array($current['role'], ['compras','admin'], true) && in_array($r['status'], ['Encaminhado para Compras','Em Cotação','Reprovado - Retornar a Compras'], true)) {
        echo "<div class='note-block'><strong>Ações de Compras</strong><div class='toolbar'>";
        echo actionForm((int)$r['id'], 'start_quotation', 'Iniciar / manter cotação', 'btn-secondary', '?action=request_view_v4&id=' . (int)$r['id'], true);
        echo actionForm((int)$r['id'], 'send_quote_for_approval', 'Enviar cotação para aprovação sequencial', 'btn-primary', '?action=request_view_v4&id=' . (int)$r['id'], true);
        if ($r['status'] === 'Reprovado - Ajustes Solicitante') echo actionForm((int)$r['id'], 'return_to_director', 'Reenviar para Diretoria', 'btn-warning', '?action=request_view_v4&id=' . (int)$r['id'], true);
        echo "</div></div>";
    }
    if (in_array($current['role'], ['solicitante','gerente_suprimentos','diretoria','superintendente','admin'], true) && $step && ($step['approver_role'] === $current['role'] || $current['role'] === 'admin')) {
        echo "<div class='note-block'><strong>Aprovação sequencial de cotação</strong><div class='toolbar'>";
        echo actionForm((int)$r['id'], 'approve_quote', 'Aprovar cotação', 'btn-success', '?action=request_view_v4&id=' . (int)$r['id'], true);
        echo actionForm((int)$r['id'], 'reject_quote', 'Reprovar e retornar para Compras', 'btn-danger', '?action=request_view_v4&id=' . (int)$r['id'], true);
        echo "</div></div>";
    }
    if (in_array($current['role'], ['compras','admin'], true) && $r['status'] === 'Cotação Aprovada - Compras Finalizar') {
        echo "<div class='note-block'><strong>Finalização da Compra</strong><form method='post' action='?action=request_action_v4'><input type='hidden' name='request_id' value='" . (int)$r['id'] . "'><input type='hidden' name='do' value='finalize_purchase'><input type='hidden' name='return_to' value='?action=request_view_v4&id=" . (int)$r['id'] . "'><div class='grid'><div><label>Valor final aprovado</label><input type='number' step='0.01' name='valor_final_aprovado' value='" . h((string)$r['valor_final_aprovado']) . "'></div><div><label>Processo / MV</label><input type='text' name='mv_processo' value='" . h($r['mv_processo']) . "'></div><div><label>Natureza do gasto</label><select name='expense_group_final'>" . optionList(expenseGroupOptions(), (string)($r['expense_group'] ?: inferExpenseGroup((string)$r['tipo_material'], (string)$r['categoria'])), false) . "</select></div><div><label>Abrangência no painel</label><select name='dashboard_scope'>" . optionList(scopeOptions(), (string)($r['dashboard_scope'] ?: 'setor'), false) . "</select><span class='help'>Use “Somente hospital” quando esse gasto não deve entrar nas visões por setor e convênio.</span></div><div class='full'><label>Observação final</label><textarea name='note'></textarea></div></div><div class='toolbar'><button class='btn btn-success' type='submit'>Finalizar compra</button></div></form></div>";
    }
    renderQuotes($pdo, (int)$r['id'], $current);
    renderAttachments($pdo, (int)$r['id'], $current);
    renderTimeline($pdo, (int)$r['id']);
    echo "</div>";
    renderFooter($current);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'queue_diretoria_v4') {
    $current = requireRole($pdo, ['diretoria','admin']);
    $requests = $pdo->query("SELECT * FROM requests WHERE status = 'Em Aprovação - Diretoria' ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
    renderHeader('Fila Diretoria', $current);
    echo "<div class='section-title'><h2>Fila da Diretoria</h2></div>";
    if (!$requests) echo "<div class='empty'>Nenhuma solicitação aguardando Diretoria.</div>";
    foreach ($requests as $r) {
        echo "<div class='card' style='margin-bottom:16px'><div class='section-title'><h2>#".(int)$r['id']." • ".h($r['solicitante'])."</h2><div>" . statusBadge($r['status']) . "</div></div><p><strong>Setor:</strong> " . h($r['setor']) . " • <strong>Centro de custo:</strong> " . h($r['centro_custo']) . " • <strong>Prioridade:</strong> " . h($r['urgencia']) . "</p><p><strong>Descrição:</strong> " . h($r['descricao']) . "</p><div class='toolbar'><a class='btn btn-secondary' href='?action=request_view_v4&id=" . (int)$r['id'] . "'>Abrir solicitação</a>" . actionForm((int)$r['id'], 'director_approve', 'Aprovar', 'btn-success', '?action=queue_diretoria_v4', true) . actionForm((int)$r['id'], 'director_reject', 'Reprovar', 'btn-danger', '?action=queue_diretoria_v4', true) . "</div></div>";
    }
    renderFooter($current);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'queue_patrimonio') {
    $current = requireRole($pdo, ['patrimonio','admin']);
    $requests = $pdo->query("SELECT * FROM requests WHERE status = 'Em Análise - Patrimônio' ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
    renderHeader('Fila Patrimônio', $current);
    echo "<div class='section-title'><h2>Fila do Patrimônio</h2></div>";
    if (!$requests) echo "<div class='empty'>Nenhuma solicitação aguardando Patrimônio.</div>";
    foreach ($requests as $r) {
        echo "<div class='card' style='margin-bottom:16px'><div class='section-title'><h2>#".(int)$r['id']." • ".h($r['solicitante'])."</h2><div>" . statusBadge($r['status']) . "</div></div><p><strong>Descrição:</strong> " . h($r['descricao']) . "</p><div class='toolbar'><a class='btn btn-secondary' href='?action=request_view_v4&id=" . (int)$r['id'] . "'>Abrir solicitação</a>" . actionForm((int)$r['id'], 'stock_forward', 'Encaminhar para Compras', 'btn-primary', '?action=queue_patrimonio', true) . "</div><div class='mini' style='margin-top:10px'>Para atender por estoque, abra a solicitação e preencha os dados do produto, quantidade e baixa.</div></div>";
    }
    renderFooter($current);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'queue_compras_v4') {
    $current = requireRole($pdo, ['compras','admin']);
    $requests = $pdo->query("SELECT * FROM requests WHERE status IN ('Encaminhado para Compras','Em Cotação','Reprovado - Retornar a Compras','Cotação Aprovada - Compras Finalizar') ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
    renderHeader('Fila Compras', $current);
    echo "<div class='section-title'><h2>Fila de Compras</h2></div>";
    if (!$requests) echo "<div class='empty'>Nenhuma solicitação na fila de Compras.</div>";
    foreach ($requests as $r) {
        $qt = (int)$pdo->query("SELECT COUNT(*) FROM request_quotes WHERE request_id = " . (int)$r['id'])->fetchColumn();
        echo "<div class='card' style='margin-bottom:16px'><div class='section-title'><h2>#".(int)$r['id']." • ".h($r['solicitante'])."</h2><div>" . statusBadge($r['status']) . "</div></div><p><strong>Descrição:</strong> " . h($r['descricao']) . "</p><p><strong>Cotações registradas:</strong> " . $qt . "</p><div class='toolbar'><a class='btn btn-secondary' href='?action=request_view_v4&id=" . (int)$r['id'] . "'>Abrir solicitação</a>";
        if (in_array($r['status'], ['Encaminhado para Compras','Em Cotação','Reprovado - Retornar a Compras'], true)) echo "<a class='btn btn-secondary' href='?action=quotation_workspace&id=" . (int)$r['id'] . "'>Trabalhar cotação</a>";
        if ($r['status'] === 'Cotação Aprovada - Compras Finalizar') echo "<a class='btn btn-success' href='?action=request_view_v4&id=" . (int)$r['id'] . "'>Finalizar compra</a>";
        echo "</div></div>";
    }
    renderFooter($current);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'queue_aprovacoes') {
    $current = requireRole($pdo, ['solicitante','gerente_suprimentos','diretoria','superintendente','admin']);
    $role = $current['role'];
    $requests = [];
    if ($role === 'admin') {
        $requests = $pdo->query("SELECT r.* FROM requests r WHERE r.status LIKE 'Em Aprovação de Cotação%' ORDER BY r.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $stmt = $pdo->prepare("SELECT r.* FROM requests r JOIN request_approval_steps s ON s.request_id = r.id WHERE s.status = 'Pendente' AND s.approver_role = :approver_role AND r.status LIKE 'Em Aprovação de Cotação%' ORDER BY r.created_at DESC");
        $stmt->execute([':approver_role' => $role]);
        $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    renderHeader('Aprovação de Cotações', $current);
    echo "<div class='section-title'><h2>Aprovação Sequencial de Cotações</h2></div>";
    if (!$requests) echo "<div class='empty'>Nenhuma cotação aguardando sua aprovação.</div>";
    foreach ($requests as $r) {
        echo "<div class='card' style='margin-bottom:16px'><div class='section-title'><h2>#".(int)$r['id']." • ".h($r['solicitante'])."</h2><div>" . statusBadge($r['status']) . "</div></div><p><strong>Descrição:</strong> " . h($r['descricao']) . "</p><div class='toolbar'><a class='btn btn-secondary' href='?action=request_view_v4&id=" . (int)$r['id'] . "'>Abrir solicitação</a>" . actionForm((int)$r['id'], 'approve_quote', 'Aprovar', 'btn-success', '?action=queue_aprovacoes', true) . actionForm((int)$r['id'], 'reject_quote', 'Reprovar', 'btn-danger', '?action=queue_aprovacoes', true) . "</div></div>";
    }
    renderFooter($current);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'my_requests') {
    $current = requireRole($pdo, ['solicitante','compras','admin']);
    $stmt = $pdo->prepare("SELECT * FROM requests WHERE solicitante_user_id = :solicitante_user_id OR LOWER(TRIM(COALESCE(solicitante,''))) = LOWER(TRIM(:solicitante_nome)) OR LOWER(TRIM(COALESCE(solicitante,''))) = LOWER(TRIM(:solicitante_login)) ORDER BY created_at DESC");
    $stmt->execute([':solicitante_user_id' => (int)$current['id'], ':solicitante_nome' => (string)($current['full_name'] ?: ''), ':solicitante_login' => (string)$current['username']]);
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    renderHeader('Minhas Solicitações', $current);
    if (isset($_GET['resent'])) echo "<div class='alert success-bg'>Solicitação ajustada e reenviada para a Diretoria.</div>";
    echo "<div class='section-title'><h2>Minhas solicitações</h2><a class='btn btn-primary' href='?action=submit'>Nova solicitação</a></div>";
    if (!$requests) {
        echo "<div class='empty'>Você ainda não possui solicitações.</div>";
    } else {
        echo "<table><tr><th>ID</th><th>Número</th><th>Setor</th><th>Descrição</th><th>Status</th><th>Atualizado</th><th>Ação</th></tr>";
        foreach ($requests as $r) {
            echo "<tr><td>" . (int)$r['id'] . "</td><td>" . h($r['numero']) . "</td><td>" . h($r['setor']) . "</td><td>" . h($r['descricao']) . "</td><td>" . statusBadge($r['status']) . "</td><td>" . h($r['updated_at'] ?: $r['created_at']) . "</td><td><a class='btn btn-secondary' href='?action=request_view_v4&id=" . (int)$r['id'] . "'>Abrir</a></td></tr>";
        }
        echo "</table>";
    }
    renderFooter($current);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'edit_request') {
    $current = requireRole($pdo, ['solicitante','compras','admin']);
    $requestId = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
    $r = requestById($pdo, $requestId);
    if (!$r) { header('Location: ?action=my_requests'); exit; }
    if ($current['role'] !== 'admin' && (int)($r['solicitante_user_id'] ?? 0) !== (int)$current['id']) { die('Acesso negado.'); }
    if (!in_array($r['status'], ['Reprovado - Ajustes Solicitante'], true) && $current['role'] !== 'admin') { die('Solicitação não está disponível para edição.'); }
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $convenio = trim($_POST['convenio'] ?? '');
        $unidade = trim($_POST['unidade'] ?? '');
        $setor = trim($_POST['setor'] ?? '');
        $centroCusto = trim($_POST['centro_custo'] ?? '');
        $dataDesejada = trim($_POST['data_desejada'] ?? date('Y-m-d'));
        $urgencia = trim($_POST['urgencia'] ?? '');
        $tipoMaterial = trim($_POST['tipo_material'] ?? '');
        $categoria = trim($_POST['categoria'] ?? '');
        $descricao = trim($_POST['descricao'] ?? '');
        $tipoPedido = 'Produto Não Padrão';
        $quantidade = (int)($_POST['quantidade'] ?? 0);
        $valorEstimado = (float)($_POST['valor_estimado'] ?? 0);
        $justificativa = trim($_POST['justificativa'] ?? '');
        $expenseGroup = inferExpenseGroup($tipoMaterial, $categoria);
        if ($convenio === '' || $setor === '' || $descricao === '' || $quantidade <= 0 || $justificativa === '' || $centroCusto === '' || $tipoMaterial === '' || $categoria === '') {
            $errors[] = 'Preencha convênio, setor, descrição, justificativa, centro de custo, tipo da solicitação, categoria e quantidade.';
        }
        if (!$errors) {
            $upd = $pdo->prepare("UPDATE requests SET convenio=:convenio, unidade=:unidade, setor=:setor, centro_custo=:centro_custo, data_desejada=:data_desejada, urgencia=:urgencia, tipo_material=:tipo_material, categoria=:categoria, descricao=:descricao, tipo_pedido=:tipo_pedido, quantidade=:quantidade, valor_estimado=:valor_estimado, justificativa=:justificativa, expense_group=:expense_group, dashboard_scope='setor', status='Em Aprovação - Diretoria', updated_at=:updated_at WHERE id=:id");
            $upd->execute([
                ':convenio'=>$convenio,
                ':unidade'=>$unidade,
                ':setor'=>$setor,
                ':centro_custo'=>$centroCusto,
                ':data_desejada'=>$dataDesejada,
                ':urgencia'=>$urgencia,
                ':tipo_material'=>$tipoMaterial,
                ':categoria'=>$categoria,
                ':descricao'=>$descricao,
                ':tipo_pedido'=>$tipoPedido,
                ':quantidade'=>$quantidade,
                ':valor_estimado'=>$valorEstimado,
                ':justificativa'=>$justificativa,
                ':expense_group'=>$expenseGroup,
                ':updated_at'=>now(),
                ':id'=>$requestId
            ]);
            logEvent($pdo, $requestId, 'Solicitante reenviou solicitação', 'Solicitação ajustada e reenviada para Diretoria.', $current);
            header('Location: ?action=my_requests&resent=1');
            exit;
        }
    }
    renderHeader('Editar Solicitação', $current);
    if ($errors) echo "<div class='alert error-bg'>" . implode('<br>', array_map('h', $errors)) . "</div>";
    echo "<div class='section-title'><h2>Editar e reenviar solicitação</h2></div><form method='post' class='card'><input type='hidden' name='id' value='" . (int)$r['id'] . "'><div class='grid-3'><div><label>Solicitante</label><input type='text' value='" . h($r['solicitante']) . "' readonly></div><div><label>Convênio</label><select name='convenio' required>" . optionList(convenioOptions(), (string)$r['convenio'], true) . "</select></div><div><label>Unidade</label><input type='text' name='unidade' value='" . h($r['unidade']) . "'></div><div><label>Setor</label><input type='text' name='setor' value='" . h($r['setor']) . "' required></div><div><label>Centro de custo</label><input type='text' name='centro_custo' value='" . h($r['centro_custo']) . "' required><span class='help'>" . h(explainCentroCusto()) . "</span></div><div><label>Data da Solicitação</label><input type='date' name='data_desejada' value='" . h((preg_match('/^\d{4}-\d{2}-\d{2}/', (string)$r['data_desejada']) ? substr((string)$r['data_desejada'], 0, 10) : date('Y-m-d'))) . "' required></div><div><label>Prioridade</label><select name='urgencia'>" . optionList(priorityOptions(), (string)$r['urgencia'], true) . "</select></div><div><label>Tipo da solicitação</label><select name='tipo_material' required>" . optionList(materialTypeOptions(), (string)$r['tipo_material'], true) . "</select></div><div><label>Categoria</label><select name='categoria' required>" . optionList(categoryOptions(), (string)$r['categoria'], true) . "</select></div><div><label>Tipo de pedido</label><input type='text' value='Produto Não Padrão' readonly></div><div><label>Quantidade</label><input type='number' name='quantidade' min='1' value='" . (int)$r['quantidade'] . "' required></div><div><label>Valor estimado</label><input type='number' step='0.01' name='valor_estimado' value='" . h((string)$r['valor_estimado']) . "'></div><div class='full'><label>Descrição</label><textarea name='descricao' required>" . h($r['descricao']) . "</textarea></div><div class='full'><label>Justificativa</label><textarea name='justificativa' required>" . h($r['justificativa']) . "</textarea></div></div><div class='toolbar'><button class='btn btn-primary' type='submit'>Salvar e reenviar</button><a class='btn btn-secondary' href='?action=my_requests'>Voltar</a></div></form>";
    renderFooter($current);
    exit;
}


if (isset($_GET['action']) && $_GET['action'] === 'all_requests') {
    $current = requireLogin($pdo);
    if ($current['role'] === 'solicitante') { header('Location: ?action=my_requests'); exit; }
    if ($current['role'] === 'solicitante') {
        $stmt = $pdo->prepare("SELECT * FROM requests WHERE solicitante_user_id = :solicitante_user_id OR LOWER(TRIM(COALESCE(solicitante,''))) = LOWER(TRIM(:solicitante_nome)) OR LOWER(TRIM(COALESCE(solicitante,''))) = LOWER(TRIM(:solicitante_login)) ORDER BY created_at DESC");
        $stmt->execute([':solicitante_user_id' => (int)$current['id'], ':solicitante_nome' => (string)($current['full_name'] ?: ''), ':solicitante_login' => (string)$current['username']]);
        $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $requests = $pdo->query("SELECT * FROM requests ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
    }
    renderHeader('Todas as Solicitações', $current);
    echo "<div class='section-title'><h2>Todas as solicitações</h2></div>";
    if (!$requests) {
        echo "<div class='empty'>Nenhuma solicitação cadastrada.</div>";
    } else {
        echo "<table><tr><th>ID</th><th>Número</th><th>Solicitante</th><th>Setor</th><th>Descrição</th><th>Qtd.</th><th>Status</th><th>Atualizado</th><th>Ação</th></tr>";
        foreach ($requests as $r) {
            echo "<tr><td>" . (int)$r['id'] . "</td><td>" . h($r['numero']) . "</td><td>" . h($r['solicitante']) . "</td><td>" . h($r['setor']) . "</td><td>" . h($r['descricao']) . "</td><td>" . (int)$r['quantidade'] . "</td><td>" . statusBadge($r['status']) . "</td><td>" . h($r['updated_at'] ?: $r['created_at']) . "</td><td><a class='btn btn-secondary' href='?action=request_view_v4&id=" . (int)$r['id'] . "'>Abrir</a></td></tr>";
        }
        echo "</table>";
    }
    renderFooter($current);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'queue_compras') {
    $current = requireRole($pdo, ['compras', 'admin']);
    $requests = $pdo->query("
        SELECT * FROM requests
        WHERE status IN ('Enviado pelo Solicitante','Em Triagem - Compras','Devolvido para Ajuste','Aprovado pela Diretoria','Ajuste Solicitado pela Diretoria','Em Execução - Compras')
        ORDER BY created_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    renderHeader('Fila de Compras', $current);
    echo "<div class='section-title'><h2>Fila de Compras</h2></div>";
    if (!$requests) {
        echo "<div class='empty'>Nenhuma solicitação na fila de Compras.</div>";
    } else {
        foreach ($requests as $r) {
            echo "<div class='card' style='margin-bottom:16px'><div class='section-title'><h2>#".(int)$r['id']." • ".h($r['solicitante'])."</h2><div>" . statusBadge($r['status']) . "</div></div>";
            echo "<p><strong>Setor:</strong> " . h($r['setor']) . " • <strong>Quantidade:</strong> " . (int)$r['quantidade'] . " • <strong>Tipo:</strong> " . h($r['tipo_pedido']) . "</p>";
            echo "<p><strong>Descrição:</strong> " . h($r['descricao']) . "</p>";
            echo "<div class='toolbar'><a class='btn btn-secondary' href='?action=request_view_v4&id=" . (int)$r['id'] . "'>Abrir solicitação</a>";
            if (in_array($r['status'], ['Enviado pelo Solicitante','Devolvido para Ajuste'], true)) {
                echo actionForm((int)$r['id'], 'triage', 'Assumir triagem', 'btn-secondary', '?action=queue_compras_v4');
                echo actionForm((int)$r['id'], 'return_to_requester', 'Devolver ao solicitante', 'btn-warning', '?action=queue_compras_v4', true);
                echo actionForm((int)$r['id'], 'cancel_by_purchases', 'Cancelar', 'btn-danger', '?action=queue_compras_v4', true);
                echo actionForm((int)$r['id'], 'send_to_board', 'Enviar para Diretoria', 'btn-primary', '?action=queue_compras_v4', true);
            }
            if (in_array($r['status'], ['Aprovado pela Diretoria','Ajuste Solicitado pela Diretoria'], true)) {
                echo actionForm((int)$r['id'], 'start_execution', 'Assumir execução', 'btn-secondary', '?action=queue_compras_v4', true);
                echo actionForm((int)$r['id'], 'finalize', 'Finalizar', 'btn-success', '?action=queue_compras_v4', true);
            }
            if ($r['status'] === 'Em Execução - Compras') {
                echo actionForm((int)$r['id'], 'finalize', 'Finalizar', 'btn-success', '?action=queue_compras_v4', true);
            }
            echo "</div>";
            renderTimeline($pdo, (int)$r['id']);
            echo "</div>";
        }
    }
    renderFooter($current);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'queue_diretoria') {
    $current = requireRole($pdo, ['diretoria', 'admin']);
    $requests = $pdo->query("SELECT * FROM requests WHERE status = 'Em Aprovação - Diretoria' ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
    renderHeader('Fila da Diretoria', $current);
    echo "<div class='section-title'><h2>Fila da Diretoria</h2></div>";
    if (!$requests) {
        echo "<div class='empty'>Nenhuma solicitação aguardando diretoria.</div>";
    } else {
        foreach ($requests as $r) {
            echo "<div class='card' style='margin-bottom:16px'><div class='section-title'><h2>#".(int)$r['id']." • ".h($r['solicitante'])."</h2><div>" . statusBadge($r['status']) . "</div></div>";
            echo "<p><strong>Setor:</strong> " . h($r['setor']) . " • <strong>Quantidade:</strong> " . (int)$r['quantidade'] . " • <strong>Valor estimado:</strong> R$ " . number_format((float)$r['valor_estimado'], 2, ',', '.') . "</p>";
            echo "<p><strong>Descrição:</strong> " . h($r['descricao']) . "</p>";
            echo "<div class='toolbar'><a class='btn btn-secondary' href='?action=request_view_v4&id=" . (int)$r['id'] . "'>Abrir solicitação</a>";
            echo actionForm((int)$r['id'], 'approve', 'Aprovar', 'btn-success', '?action=queue_diretoria_v4', true);
            echo actionForm((int)$r['id'], 'board_adjust', 'Pedir ajuste', 'btn-warning', '?action=queue_diretoria_v4', true);
            echo actionForm((int)$r['id'], 'reject', 'Rejeitar', 'btn-danger', '?action=queue_diretoria_v4', true);
            echo "</div>";
            renderTimeline($pdo, (int)$r['id']);
            echo "</div>";
        }
    }
    renderFooter($current);
    exit;
}

$current = requireLogin($pdo);
if ($current['role'] === 'solicitante') { header('Location: ?action=my_requests'); exit; }
renderHeader('Portal de Compras Não-Padrão', $current);

$total = countWhere($pdo, "1=1");
$compras = countWhere($pdo, "status IN ('Encaminhado para Compras','Em Cotação','Reprovado - Retornar a Compras','Cotação Aprovada - Compras Finalizar')");
$diretoria = countWhere($pdo, "status = 'Em Aprovação - Diretoria'");
$finalizados = countWhere($pdo, "status IN ('Compra Finalizada','Atendido por Estoque','Finalizado')");
$rejeitados = countWhere($pdo, "status IN ('Reprovado - Retornar a Compras','Reprovado - Ajustes Solicitante','Cancelado')");

echo "<div class='section-title'><h2>Painel principal</h2></div>";
echo "<div class='stats'>
        <div class='stat blue'><h4>Total de solicitações</h4><div class='num'>{$total}</div></div>
        <div class='stat purple'><h4>Compras / Cotação</h4><div class='num'>{$compras}</div></div>
        <div class='stat orange'><h4>Aguardando Diretoria</h4><div class='num'>{$diretoria}</div></div>
        <div class='stat green'><h4>Finalizados</h4><div class='num'>{$finalizados}</div></div>
        <div class='stat red'><h4>Rejeitados / Cancelados</h4><div class='num'>{$rejeitados}</div></div>
      </div>";

echo "<div class='hero'><div class='card'><span class='pill'>Fluxo operacional</span><h1>Portal de solicitações e acompanhamento de compras.</h1><p>Cada solicitação segue o fluxo completo com histórico, status atualizado e rastreabilidade por etapa.</p><div class='cta-row'>";
if (in_array($current['role'], ['compras','admin'], true)) echo "<a class='btn btn-primary' href='?action=queue_compras_v4'>Abrir fila de Compras</a><a class='btn btn-secondary' href='?action=submit'>Nova solicitação</a>";
if (in_array($current['role'], ['diretoria','admin'], true)) echo "<a class='btn btn-secondary' href='?action=queue_diretoria_v4'>Abrir fila da Diretoria</a>";
echo "<a class='btn btn-secondary' href='?action=all_requests'>Ver todas</a></div></div><div class='card'><h2 style='margin-top:0'>Como o sistema opera</h2><div class='quick-item'><strong>Solicitante</strong><span>Abre o pedido e acompanha devoluções.</span></div><div class='quick-item'><strong>Compras</strong><span>Cotação, comparativo, envio para aprovação sequencial e fechamento.</span></div><div class='quick-item'><strong>Diretoria / Patrimônio / Suprimentos</strong><span>Fluxo por etapas, sem ticket, aderente ao hospital.</span></div></div></div>";

$recent = $pdo->query("SELECT * FROM requests ORDER BY created_at DESC LIMIT 12")->fetchAll(PDO::FETCH_ASSOC);
echo "<div class='section-title'><h2>Últimas solicitações</h2></div>";
if (!$recent) {
    echo "<div class='empty'>Nenhuma solicitação cadastrada ainda.</div>";
} else {
    echo "<table><tr><th>ID</th><th>Número</th><th>Solicitante</th><th>Setor</th><th>Tipo</th><th>Status</th><th>Atualizado</th><th>Ação</th></tr>";
    foreach ($recent as $r) {
        echo "<tr><td>" . (int)$r['id'] . "</td><td>" . h($r['numero']) . "</td><td>" . h($r['solicitante']) . "</td><td>" . h($r['setor']) . "</td><td>" . h($r['tipo_pedido']) . "</td><td>" . statusBadge($r['status']) . "</td><td>" . h($r['updated_at'] ?: $r['created_at']) . "</td><td><a class='btn btn-secondary' href='?action=request_view_v4&id=" . (int)$r['id'] . "'>Abrir</a></td></tr>";
    }
    echo "</table>";
}

renderFooter($current);
