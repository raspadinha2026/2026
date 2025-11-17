<?php
session_start();
header('Content-Type: application/json');
require 'db.php';

if (!isset($_SESSION['usuario_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Acesso negado.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$ganhou = $data['ganhou'] ?? false;
$premio = floatval($data['premio'] ?? 0.00);
$custo = floatval($data['custo'] ?? 0.00);
$idRaspadinha = intval($data['idRaspadinha'] ?? 0);

// Buscar saldo atual do usuário
$stmt = $pdo->prepare("SELECT saldo FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['usuario_id']]);
$usuario = $stmt->fetch();

if (!$usuario) {
    echo json_encode(['success' => false, 'error' => 'Usuário não encontrado.']);
    exit;
}

$saldo_atual = floatval($usuario['saldo']);

// Calcular novo saldo
// A dedução do custo já foi feita em raspadinhas.php.
// Agora, apenas adicionamos o prêmio se houver.
$novo_saldo = $saldo_atual;
if ($ganhou) {
    $novo_saldo += $premio;
}

// Atualizar saldo no banco de dados
$stmt = $pdo->prepare("UPDATE usuarios SET saldo = ? WHERE id = ?");
$stmt->execute([$novo_saldo, $_SESSION['usuario_id']]);

// Registrar o jogo no histórico
$stmt = $pdo->prepare("INSERT INTO historico_jogos (usuario_id, raspadinha_id, valor_apostado, valor_premiado) VALUES (?, ?, ?, ?)");
$stmt->execute([
    $_SESSION['usuario_id'],
    $idRaspadinha,
    $custo,
    $premio
]);

// Retornar o novo saldo para o front-end
echo json_encode(['success' => true, 'novo_saldo' => number_format($novo_saldo, 2, '.', '')]);

?>