<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['error' => 'Usuário não autenticado.']);
    exit;
}

$external_id = $_GET['external_id'] ?? '';

if (empty($external_id)) {
    echo json_encode(['error' => 'ID de transação não fornecido.']);
    exit;
}

$stmt = $pdo->prepare("SELECT status FROM transacoes_pix WHERE external_id = ? AND usuario_id = ?");
$stmt->execute([$external_id, $_SESSION['usuario_id']]);
$transacao = $stmt->fetch(PDO::FETCH_ASSOC);

if ($transacao) {
    echo json_encode(['status' => $transacao['status']]);
} else {
    echo json_encode(['error' => 'Transação não encontrada ou não pertence ao usuário.']);
}

?>