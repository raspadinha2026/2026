<?php
session_start();
require 'db.php';

// Corrigido: secrets.php retorna array
$secrets = require 'secrets.php';

$logFile = __DIR__ . '/log_saque.log';

// Função de log
function logMsg($msg, $file) {
    $data = date("Y-m-d H:i:s");
    file_put_contents($file, "[$data] $msg" . PHP_EOL, FILE_APPEND);
}

// 🔒 Validação inicial das chaves
$requiredKeys = ['SILVERPAY_CLIENT_ID', 'SILVERPAY_CLIENT_SECRET', 'SILVERPAY_POSTBACK_URL'];
foreach ($requiredKeys as $key) {
    if (empty($secrets[$key])) {
        logMsg("ERRO FATAL: '$key' não está configurado em secrets.php", $logFile);
        die("Configuração inválida. Verifique o arquivo secrets.php. Falta: $key");
    }
}

// Verifica se o admin está logado
if (!isset($_SESSION['admin_id'])) {
    logMsg("Acesso negado: admin não logado.", $logFile);
    header('Location: login_admin.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $saqueId = $_POST['id'] ?? null;
    $acao = $_POST['acao'] ?? null;

    if (!$saqueId || !$acao) {
        logMsg("Erro: ID ou ação não especificada. POST=" . json_encode($_POST), $logFile);
        $_SESSION['toast_message'] = 'ID do saque ou ação não especificada.';
        $_SESSION['toast_success'] = false;
        header('Location: saques_admin.php');
        exit;
    }

    logMsg("Iniciando processamento | SaqueID=$saqueId | Ação=$acao", $logFile);

    $pdo->beginTransaction();

    try {
        $stmt_saque = $pdo->prepare("SELECT * FROM saques WHERE id = ?");
        $stmt_saque->execute([$saqueId]);
        $saque = $stmt_saque->fetch(PDO::FETCH_ASSOC);

        if (!$saque) {
            throw new Exception("Saque não encontrado (ID=$saqueId)");
        }
        logMsg("Saque encontrado: " . json_encode($saque), $logFile);

        $stmt_usuario = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
        $stmt_usuario->execute([$saque['usuario_id']]);
        $usuario = $stmt_usuario->fetch(PDO::FETCH_ASSOC);

        if (!$usuario) {
            throw new Exception("Usuário não encontrado (ID={$saque['usuario_id']})");
        }
        logMsg("Usuário encontrado: " . json_encode($usuario), $logFile);

        switch ($acao) {
            case 'aprovar':
                logMsg("Ação: Aprovar via API SilverPay", $logFile);

                $apiUrl = 'https://silverpay.io/v3/pix/payment';
                $postData = [
                    'client_id'     => $secrets['SILVERPAY_CLIENT_ID'],
                    'client_secret' => $secrets['SILVERPAY_CLIENT_SECRET'],
                    'nome'          => $usuario['nome'] ?? 'Cliente Raspadinha',
                    'cpf'           => preg_replace('/[^0-9]/', '', $usuario['cpf'] ?? '00000000000'),
                    'valor'         => (float)$saque['valor'],
                    'chave_pix'     => $saque['chave_pix'],
                    'urlnoty'       => $secrets['SILVERPAY_POSTBACK_URL']
                ];

                logMsg("Enviando para API: " . json_encode($postData), $logFile);

                $ch = curl_init($apiUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curlError = curl_error($ch);
                curl_close($ch);

                logMsg("Resposta API (HTTP $httpCode) | ErroCurl=$curlError | Resposta=$response", $logFile);

                $data = json_decode($response, true);

                // 🔧 CORREÇÃO AQUI: Removido [0] da validação
                if ($httpCode === 200 && isset($data['statusCode']) && $data['statusCode'] == 200) {
                    $pdo->prepare("UPDATE saques SET status = 'aprovado' WHERE id = ?")->execute([$saqueId]);
                    logMsg("Saque $saqueId aprovado via API", $logFile);
                    $_SESSION['toast_message'] = 'Saque enviado para processamento via SilverPay.';
                    $_SESSION['toast_success'] = true;
                } else {
                    $errorMessage = $data['message'] ?? 'Erro desconhecido na API';
                    $pdo->prepare("UPDATE saques SET status = 'erro_api', observacao = ? WHERE id = ?")
                        ->execute(["API SilverPay: $errorMessage", $saqueId]);
                    logMsg("Falha na API: $errorMessage", $logFile);
                    $_SESSION['toast_message'] = "Erro ao processar saque via API: $errorMessage";
                    $_SESSION['toast_success'] = false;
                }
                break;

            case 'manual':
                logMsg("Ação: Marcar manual", $logFile);
                if ($saque['status'] == 'pendente' || $saque['status'] == 'erro_api') {
                    $pdo->prepare("UPDATE saques SET status = 'aprovado' WHERE id = ?")->execute([$saqueId]);
                    logMsg("Saque $saqueId marcado manualmente como pago", $logFile);
                    $_SESSION['toast_message'] = 'Saque marcado como pago manualmente.';
                    $_SESSION['toast_success'] = true;
                } else {
                    throw new Exception("O saque já foi processado");
                }
                break;

            case 'recusar':
                logMsg("Ação: Recusar saque", $logFile);
                if ($saque['status'] == 'pendente' || $saque['status'] == 'erro_api') {
                    $novo_saldo = $usuario['saldo'] + $saque['valor'];
                    $pdo->prepare("UPDATE usuarios SET saldo = ? WHERE id = ?")
                        ->execute([$novo_saldo, $usuario['id']]);
                    $pdo->prepare("UPDATE saques SET status = 'recusado' WHERE id = ?")
                        ->execute([$saqueId]);
                    logMsg("Saque $saqueId recusado, valor estornado para usuário {$usuario['id']}", $logFile);
                    $_SESSION['toast_message'] = 'Saque recusado e valor estornado.';
                    $_SESSION['toast_success'] = true;
                } else {
                    throw new Exception("O saque já foi processado");
                }
                break;

            default:
                throw new Exception("Ação inválida");
        }

        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        logMsg("Erro: " . $e->getMessage(), $logFile);
        $_SESSION['toast_message'] = 'Erro: ' . $e->getMessage();
        $_SESSION['toast_success'] = false;
    }

    header('Location: saques_admin.php');
    exit;
} else {
    logMsg("Acesso bloqueado via GET", $logFile);
    header('Location: saques_admin.php');
    exit;
}
?>