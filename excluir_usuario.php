<?php
session_start();
require 'db.php';

if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header('Location: login.php');
    exit;
}

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int) $_GET['id'];

    try {
        // Inicia uma transação para garantir que tudo seja executado ou nada seja
        $pdo->beginTransaction();

        // 1. Excluir registros das tabelas filhas
        // Esta é a parte mais importante. A ordem importa!
        $stmt_saques = $pdo->prepare("DELETE FROM saques WHERE usuario_id = ?");
        $stmt_saques->execute([$id]);

        $stmt_transacoes = $pdo->prepare("DELETE FROM transacoes_pix WHERE usuario_id = ?");
        $stmt_transacoes->execute([$id]);

        $stmt_historico = $pdo->prepare("DELETE FROM historico_jogos WHERE usuario_id = ?");
        $stmt_historico->execute([$id]);

        $stmt_rollover = $pdo->prepare("DELETE FROM rollover WHERE usuario_id = ?");
        $stmt_rollover->execute([$id]);
        
        // ADICIONE AQUI MAIS LINHAS DELETE PARA OUTRAS TABELAS QUE TÊM O ID DO USUÁRIO
        // Exemplo: $stmt_outra_tabela = $pdo->prepare("DELETE FROM outra_tabela WHERE usuario_id = ?");
        // $stmt_outra_tabela->execute([$id]);

        // 2. Excluir o registro do usuário na tabela principal (usuarios)
        // Isso só funcionará após todas as referências nas tabelas filhas serem apagadas
        $stmt_usuario = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
        $stmt_usuario->execute([$id]);
        
        // Confirma a transação se todas as operações foram bem-sucedidas
        $pdo->commit();

        $_SESSION['toast_message'] = '✅ Usuário e dados relacionados excluídos com sucesso!';
        $_SESSION['toast_success'] = true;

    } catch (PDOException $e) {
        // Em caso de qualquer erro, desfaz todas as operações da transação
        $pdo->rollBack();

        // A mensagem de erro da exceção te dará a pista de qual tabela está impedindo a exclusão
        $_SESSION['toast_message'] = '❌ Erro ao excluir usuário: ' . $e->getMessage();
        $_SESSION['toast_success'] = false;
    }
}

header('Location: usuarios_admin.php');
exit;