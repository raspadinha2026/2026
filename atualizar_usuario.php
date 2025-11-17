<?php
session_start();
require 'db.php';

if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    echo json_encode(['status' => 'error', 'message' => 'Acesso negado.']);
    exit;
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $id = $_POST['id'];
        $nome = $_POST['nome'];
        $email = $_POST['email'];
        $saldo = $_POST['saldo'];
        $saldo_comissao = $_POST['saldo_comissao'];
        $indicado_por = !empty($_POST['indicado_por']) ? $_POST['indicado_por'] : null;
        $rollover_ativo = $_POST['rollover_ativo'];
        $rollover_valor = $_POST['rollover_valor'];
        $rollover_atingido = $_POST['rollover_atingido'];
        
        // Trata o campo percentual_ganho
        $percentual_ganho = null;
        if (!isset($_POST['usar_global'])) {
            $percentual_ganho = !empty($_POST['percentual_ganho']) ? $_POST['percentual_ganho'] : null;
        }

        $sql = "UPDATE usuarios SET nome = ?, email = ?, saldo = ?, comissao = ?, indicado_por = ?, rollover_ativo = ?, rollover_valor = ?, rollover_atingido = ?, percentual_ganho = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$nome, $email, $saldo, $saldo_comissao, $indicado_por, $rollover_ativo, $rollover_valor, $rollover_atingido, $percentual_ganho, $id]);

        echo json_encode(['status' => 'success', 'message' => 'Usuário atualizado com sucesso!']);
    } catch (PDOException $e) {
        error_log('Database Error: ' . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Erro ao atualizar usuário. Tente novamente.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Método de requisição inválido.']);
}
?>