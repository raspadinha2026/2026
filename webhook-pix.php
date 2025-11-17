<?php
require 'db.php';

// Log método e headers para diagnóstico
file_put_contents("log_webhook_bspay.txt", date('[Y-m-d H:i:s] ') . "Método: " . $_SERVER['REQUEST_METHOD'] . PHP_EOL, FILE_APPEND);
file_put_contents("log_webhook_bspay.txt", date('[Y-m-d H:i:s] ') . "Headers: " . print_r(getallheaders(), true) . PHP_EOL, FILE_APPEND);

// Captura o corpo da requisição
$payload = file_get_contents('php://input');
file_put_contents("log_webhook_bspay.txt", date('[Y-m-d H:i:s] ') . "Recebido (php://input): " . $payload . PHP_EOL, FILE_APPEND);

// Tenta decodificar JSON do corpo
$data = json_decode($payload, true);

// Fallback para $_POST caso o JSON não venha no corpo
if (!$data && !empty($_POST)) {
    $data = $_POST;
    file_put_contents("log_webhook_bspay.txt", date('[Y-m-d H:i:s] ') . "Fallback \$_POST: " . print_r($_POST, true) . PHP_EOL, FILE_APPEND);
}

// Se não conseguir pegar dados estruturados, retorna erro
if (!$data) {
    http_response_code(400);
    echo json_encode(['error' => 'Dados inválidos ou vazios']);
    exit;
}

$request = $data['requestBody'] ?? null;

if (!$request || !isset($request['transactionId'], $request['external_id'], $request['status'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Dados incompletos']);
    exit;
}

$transaction_id = $request['transactionId'];
$external_id_webhook = trim($request['external_id']);
$status_webhook = strtoupper($request['status']);
$valor_pago = floatval($request['amount'] ?? 0);
$data_aprovado = $request['dateApproval'] ?? date('Y-m-d H:i:s');

if ($status_webhook === 'PAID') {
    // Busca transação com status pendente ignorando case
    $stmt = $pdo->prepare("SELECT * FROM transacoes_pix WHERE external_id = ? AND LOWER(status) = 'pendente'");
    $stmt->execute([$external_id_webhook]);
    $transacao = $stmt->fetch();

    if ($transacao) {
        file_put_contents("log_webhook_bspay.txt", date('[Y-m-d H:i:s] ') . "Transação encontrada: ID {$transacao['id']}, status atual: {$transacao['status']}" . PHP_EOL, FILE_APPEND);

$stmt = $pdo->prepare("UPDATE transacoes_pix SET status = 'aprovado', valor = ?, transaction_id = ? WHERE id = ?");
$stmt->execute([$valor_pago, $transaction_id, $transacao['id']]);


        if ($stmt->rowCount() > 0) {
            file_put_contents("log_webhook_bspay.txt", date('[Y-m-d H:i:s] ') . "Status da transação atualizado para aprovado." . PHP_EOL, FILE_APPEND);
        } else {
            file_put_contents("log_webhook_bspay.txt", date('[Y-m-d H:i:s] ') . "Falha ao atualizar status da transação." . PHP_EOL, FILE_APPEND);
        }

        // Busca configurações e calcula o bônus
        $config = $pdo->query("SELECT bonus_deposito, valor_comissao, rollover_multiplicador FROM configuracoes LIMIT 1")->fetch();
        $bonusPercent = floatval($config['bonus_deposito']) / 100;
        $percentualComissao = floatval($config['valor_comissao']) / 100;
        $rolloverMultiplicador = floatval($config['rollover_multiplicador']) ?: 2;

        $bonusValor = $valor_pago * $bonusPercent;
        $valorFinal = $valor_pago + $bonusValor;

        // Atualiza saldo do usuário
        $stmt = $pdo->prepare("UPDATE usuarios SET saldo = saldo + ? WHERE id = ?");
        $stmt->execute([$valorFinal, $transacao['usuario_id']]);

        if ($stmt->rowCount() > 0) {
            file_put_contents("log_webhook_bspay.txt", date('[Y-m-d H:i:s] ') . "Saldo atualizado para usuário ID {$transacao['usuario_id']}." . PHP_EOL, FILE_APPEND);
        } else {
            file_put_contents("log_webhook_bspay.txt", date('[Y-m-d H:i:s] ') . "Falha ao atualizar saldo para usuário ID {$transacao['usuario_id']}." . PHP_EOL, FILE_APPEND);
        }

        // Cria rollover se não existir ativo
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM rollover WHERE usuario_id = ? AND valor_deposito = ? AND finalizado = 0");
        $stmt->execute([$transacao['usuario_id'], $valor_pago]);
        $existeRollover = $stmt->fetchColumn();

        if (!$existeRollover) {
            $valorRollover = $valor_pago * $rolloverMultiplicador;
            $stmt = $pdo->prepare("INSERT INTO rollover (usuario_id, valor_deposito, valor_necessario, valor_acumulado, finalizado, criado_em) VALUES (?, ?, ?, 0, 0, NOW())");
            $stmt->execute([$transacao['usuario_id'], $valor_pago, $valorRollover]);
            file_put_contents("log_webhook_bspay.txt", date('[Y-m-d H:i:s] ') . "Rollover criado para usuário ID {$transacao['usuario_id']}." . PHP_EOL, FILE_APPEND);
        }

        // Processa comissão do indicador
        $stmt = $pdo->prepare("SELECT indicado_por FROM usuarios WHERE id = ?");
        $stmt->execute([$transacao['usuario_id']]);
        $indicador = $stmt->fetchColumn();

        if ($indicador) {
            $valorComissao = $valor_pago * $percentualComissao;

            $stmt = $pdo->prepare("UPDATE usuarios SET comissao = comissao + ? WHERE id = ?");
            $stmt->execute([$valorComissao, $indicador]);

            $stmt = $pdo->prepare("INSERT INTO comissoes (usuario_id, indicado_id, transacao_id, valor) VALUES (?, ?, ?, ?)");
            $stmt->execute([$indicador, $transacao['usuario_id'], $transacao['id'], $valorComissao]);

            file_put_contents("log_webhook_bspay.txt", date('[Y-m-d H:i:s] ') . "Comissão processada para indicador ID {$indicador}." . PHP_EOL, FILE_APPEND);
        }

        // Responde com sucesso
        http_response_code(200);
        echo json_encode(['message' => 'Depósito aprovado e processado']);
        exit;
    } else {
        file_put_contents("log_webhook_bspay.txt", date('[Y-m-d H:i:s] ') . "Erro: Transação não encontrada ou já processada: " . $external_id_webhook . PHP_EOL, FILE_APPEND);
        http_response_code(404);
        echo json_encode(['error' => 'Transação não encontrada ou já processada']);
        exit;
    }
}

http_response_code(200);
echo json_encode(['message' => 'Status não é PAID, ignorado']);
exit;
