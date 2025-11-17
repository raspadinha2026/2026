<?php
header('Content-Type: application/json');
session_start();
require 'db.php';

$secrets = require 'secrets.php';

function logToFile($message) {
    $file = 'saque_comissao.log';
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($file, "[$timestamp] $message\n", FILE_APPEND);
}

if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    logToFile("Tentativa de processar saque sem permissão de administrador. IP: " . $_SERVER['REMOTE_ADDR']);
    echo json_encode(['status' => 'erro', 'mensagem' => 'Acesso negado.']);
    exit;
}

$saqueId = intval($_POST['saque_id'] ?? 0);
$acao = $_POST['acao'] ?? '';

if ($saqueId <= 0 || !in_array($acao, ['aprovar_api', 'aprovar_manual', 'estornar', 'excluir'])) {
    logToFile("Ação inválida ou ID de saque incorreto. ID: $saqueId, Ação: $acao");
    echo json_encode(['status' => 'erro', 'mensagem' => 'Ação ou ID de saque inválido.']);
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM saques WHERE id = ?");
$stmt->execute([$saqueId]);
$saque = $stmt->fetch();

if (!$saque) {
    logToFile("Saque ID $saqueId não encontrado.");
    echo json_encode(['status' => 'erro', 'mensagem' => 'Saque não encontrado.']);
    exit;
}

// Buscar dados do usuário para a API
$stmt_usuario = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt_usuario->execute([$saque['usuario_id']]);
$usuario = $stmt_usuario->fetch();

if (!$usuario) {
    logToFile("Usuário ID {$saque['usuario_id']} não encontrado para saque ID $saqueId.");
    echo json_encode(['status' => 'erro', 'mensagem' => 'Usuário não encontrado.']);
    exit;
}

// Lógica de ações para saques pendentes ou com falha na API
if ($saque['status'] === 'pendente' || $saque['status'] === 'falha_api') {
    try {
        $pdo->beginTransaction();

        if ($acao === 'aprovar_manual') {
            $stmt = $pdo->prepare("UPDATE saques SET status = 'aprovado' WHERE id = ?");
            $stmt->execute([$saqueId]);
            $pdo->commit();
            logToFile("Saque ID $saqueId foi aprovado manualmente pelo administrador.");
            echo json_encode(['status' => 'sucesso', 'mensagem' => '✅ Saque aprovado manualmente.']);
            exit;
        }

        if ($acao === 'estornar') {
            $stmt = $pdo->prepare("UPDATE saques SET status = 'estornado' WHERE id = ?");
            $stmt->execute([$saqueId]);
            $stmt = $pdo->prepare("UPDATE usuarios SET comissao = comissao + ? WHERE id = ?");
            $stmt->execute([$saque['valor'], $saque['usuario_id']]);
            $pdo->commit();
            logToFile("Saque ID $saqueId foi estornado pelo administrador. Valor devolvido ao usuário.");
            echo json_encode(['status' => 'sucesso', 'mensagem' => '✅ Saque estornado e valor devolvido.']);
            exit;
        }
        
        if ($acao === 'excluir') {
            // Estorna o valor antes de excluir para evitar perda de saldo
            $stmt = $pdo->prepare("UPDATE usuarios SET comissao = comissao + ? WHERE id = ?");
            $stmt->execute([$saque['valor'], $saque['usuario_id']]);

            $stmt = $pdo->prepare("DELETE FROM saques WHERE id = ?");
            $stmt->execute([$saqueId]);
            $pdo->commit();
            logToFile("Saque ID $saqueId foi excluído e valor estornado.");
            echo json_encode(['status' => 'sucesso', 'mensagem' => '✅ Saque excluído e valor estornado.']);
            exit;
        }

        if ($acao === 'aprovar_api') {
            $CLIENT_ID = $secrets['SILVERPAY_CLIENT_ID'];
            $CLIENT_SECRET = $secrets['SILVERPAY_CLIENT_SECRET'];
            $POSTBACK_URL = $secrets['SILVERPAY_POSTBACK_URL'];

            function enviarSaqueSilverpay($clientId, $clientSecret, $saque, $usuario, $postbackUrl) {
                $apiUrl = 'https://silverpay.io/v3/pix/payment';
                $postData = [
                    'client_id'     => $clientId,
                    'client_secret' => $clientSecret,
                    'nome'          => $usuario['nome'] ?? 'Cliente Raspadinha',
                    'cpf'           => preg_replace('/[^0-9]/', '', $usuario['cpf'] ?? '00000000000'),
                    'valor'         => (float)$saque['valor'],
                    'chave_pix'     => $saque['chave_pix'],
                    'urlnoty'       => $postbackUrl
                ];

                logToFile("Enviando para API SilverPay - Saque ID {$saque['id']}: " . json_encode($postData));

                $ch = curl_init($apiUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curlError = curl_error($ch);
                curl_close($ch);

                logToFile("Resposta API SilverPay - Saque ID {$saque['id']} | HTTP $httpCode | ErroCurl=$curlError | Resposta=$response");

                return ["http_code" => $httpCode, "response" => json_decode($response, true), "curl_error" => $curlError];
            }
            
            $resultado_api = enviarSaqueSilverpay($CLIENT_ID, $CLIENT_SECRET, $saque, $usuario, $POSTBACK_URL);

            // 🔧 CORREÇÃO AQUI: Removido [0] da validação
            if ($resultado_api['http_code'] === 200 && 
                isset($resultado_api['response']['statusCode']) && 
                $resultado_api['response']['statusCode'] == 200) {
                
                $stmt = $pdo->prepare("UPDATE saques SET status = 'aprovado' WHERE id = ?");
                $stmt->execute([$saqueId]);
                $pdo->commit();
                logToFile("Saque ID $saqueId aprovado e enviado para a API SilverPay com sucesso.");
                echo json_encode(['status' => 'sucesso', 'mensagem' => '✅ Saque aprovado e enviado para o cliente.']);
            } else {
                $errorMessage = $resultado_api['response']['message'] ?? 'Erro desconhecido na API';
                $stmt = $pdo->prepare("UPDATE saques SET status = 'falha_api', observacao = ? WHERE id = ?");
                $stmt->execute(["API SilverPay: $errorMessage", $saqueId]);
                $pdo->commit();
                logToFile("Saque ID $saqueId falhou na API SilverPay. Status atualizado para 'falha_api'. Erro: $errorMessage");
                echo json_encode(['status' => 'erro', 'mensagem' => "❌ Falha ao pagar via API: $errorMessage"]);
            }
        }

    } catch (Exception $e) {
        $pdo->rollBack();
        logToFile("Erro de banco de dados ao processar saque ID $saqueId: " . $e->getMessage());
        echo json_encode(['status' => 'erro', 'mensagem' => '❌ Erro interno no banco de dados.']);
    }
} else {
    // Lógica para excluir saques já finalizados (aprovado, estornado, rejeitado)
    if ($acao === 'excluir') {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("DELETE FROM saques WHERE id = ?");
            $stmt->execute([$saqueId]);
            $pdo->commit();
            logToFile("Saque ID $saqueId foi excluído pelo administrador.");
            echo json_encode(['status' => 'sucesso', 'mensagem' => '✅ Saque excluído com sucesso.']);
        } catch (Exception $e) {
            $pdo->rollBack();
            logToFile("Erro ao excluir saque ID $saqueId: " . $e->getMessage());
            echo json_encode(['status' => 'erro', 'mensagem' => '❌ Erro ao excluir o saque.']);
        }
    } else {
        echo json_encode(['status' => 'erro', 'mensagem' => 'Ação não permitida para este status de saque.']);
    }
}
exit;