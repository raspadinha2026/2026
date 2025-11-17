<?php
// silverpay_webhook.php

// Carrega a conexão com o banco de dados
require 'db.php';

// Inicia um log para registrar as notificações recebidas
file_put_contents('silverpay_webhook.log', date('[Y-m-d H:i:s] ') . "Webhook recebido. " . file_get_contents('php://input') . PHP_EOL, FILE_APPEND);

// Recebe o payload JSON da requisição
$json_data = file_get_contents('php://input');
$data = json_decode($json_data, true);

// Verifica se os dados necessários estão presentes
if (!isset($data['transactionType']) || !isset($data['transactionId']) || !isset($data['status'])) {
    http_response_code(400); // Bad Request
    echo "Payload inválido.";
    file_put_contents('silverpay_webhook.log', date('[Y-m-d H:i:s] ') . "Erro: Payload inválido." . PHP_EOL, FILE_APPEND);
    exit;
}

$transactionType = $data['transactionType'];
$transactionId = $data['transactionId'];
$status = $data['status'];
$amount = $data['amount'] ?? 0;

// A SilverPay.io envia o tipo de transação "RECEIVEPIX" para pagamentos recebidos
if ($transactionType === 'RECEIVEPIX' && $status === 'PAID') {
    try {
        // Inicia uma transação no banco de dados para garantir a integridade
        $pdo->beginTransaction();

        // 1. Busca a transação pendente usando o transactionId
        $stmt_transacao = $pdo->prepare("SELECT * FROM transacoes_pix WHERE transaction_id = ? AND status = 'pendente'");
        $stmt_transacao->execute([$transactionId]);
        $transacao = $stmt_transacao->fetch(PDO::FETCH_ASSOC);

        if ($transacao) {
            // Verifica se o valor recebido é o mesmo do depósito
            if ($amount != $transacao['valor']) {
                file_put_contents('silverpay_webhook.log', date('[Y-m-d H:i:s] ') . "Aviso: Valor da transação ($amount) não corresponde ao valor do banco de dados ({$transacao['valor']}) para o ID {$transactionId}." . PHP_EOL, FILE_APPEND);
            }

            // 2. Atualiza o status da transação para 'aprovado'
            $stmt_update_transacao = $pdo->prepare("UPDATE transacoes_pix SET status = 'aprovado' WHERE id = ?");
            $stmt_update_transacao->execute([$transacao['id']]);

            // 3. Adiciona o valor ao saldo do usuário
            $stmt_update_saldo = $pdo->prepare("UPDATE usuarios SET saldo = saldo + ? WHERE id = ?");
            $stmt_update_saldo->execute([$amount, $transacao['usuario_id']]);

            $pdo->commit();
            
            http_response_code(200);
            echo "OK";
            file_put_contents('silverpay_webhook.log', date('[Y-m-d H:i:s] ') . "Sucesso: Depósito de R$ {$amount} confirmado para o usuário {$transacao['usuario_id']}." . PHP_EOL, FILE_APPEND);

        } else {
            // Se a transação não for encontrada ou já tiver sido processada
            file_put_contents('silverpay_webhook.log', date('[Y-m-d H:i:s] ') . "Erro: Transação com ID {$transactionId} não encontrada ou já processada." . PHP_EOL, FILE_APPEND);
            http_response_code(404);
            echo "Transação não encontrada.";
        }

    } catch (PDOException $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo "Erro interno do servidor.";
        file_put_contents('silverpay_webhook.log', date('[Y-m-d H:i:s] ') . "Erro de banco de dados: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
    }
} else {
    // Se a notificação não for de pagamento recebido ou não estiver com status PAID
    http_response_code(200);
    echo "OK"; // Responda com OK para evitar novas tentativas
    file_put_contents('silverpay_webhook.log', date('[Y-m-d H:i:s] ') . "Ignorado: Tipo de transação '{$transactionType}' ou status '{$status}'." . PHP_EOL, FILE_APPEND);
}
?>