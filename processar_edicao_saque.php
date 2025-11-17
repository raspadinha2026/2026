<?php
session_start();
require 'db.php';

if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header('Location: login.php');
    exit("Acesso negado.");
}

$id = intval($_POST['id'] ?? 0);
$chave_pix = trim($_POST['chave_pix'] ?? '');

if ($id <= 0 || empty($chave_pix)) {
    $_SESSION['toast_message'] = "Dados de edição inválidos.";
    $_SESSION['toast_success'] = false;
    header('Location: saques_admin.php');
    exit();
}

try {
    $stmt = $pdo->prepare("UPDATE saques SET chave_pix = ? WHERE id = ? AND status = 'pendente'");
    $stmt->execute([$chave_pix, $id]);
    
    if ($stmt->rowCount() > 0) {
        $_SESSION['toast_message'] = "Saque editado com sucesso!";
        $_SESSION['toast_success'] = true;
    } else {
        $_SESSION['toast_message'] = "Erro: Saque não pode ser editado (não está pendente).";
        $_SESSION['toast_success'] = false;
    }
} catch (PDOException $e) {
    $_SESSION['toast_message'] = "Erro ao salvar edição: " . $e->getMessage();
    $_SESSION['toast_success'] = false;
}

header('Location: saques_admin.php');
exit();
?>