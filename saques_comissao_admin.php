<?php
session_start();
require 'db.php';

// Verifica se o admin está logado usando a nova variável de sessão 'admin_id'
if (!isset($_SESSION['admin_id'])) {
    header('Location: login_admin.php');
    exit;
}

$stmt = $pdo->query("
    SELECT saques.*, usuarios.email 
    FROM saques 
    JOIN usuarios ON usuarios.id = saques.usuario_id 
    WHERE saques.tipo = 'comissao'
    ORDER BY saques.data DESC
");

$saques = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Carrega a logo do banco de dados para o menu lateral
$stmt_logo = $pdo->query("SELECT caminho_imagem FROM admin_imagens WHERE nome = 'logo'");
$logo = $stmt_logo->fetchColumn() ?? 'logo.png';
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Admin - Saques de Comissão</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2ecc71;
            --primary-hover: #27ae60;
            --secondary-color: #3498db;
            --light-color: #ecf0f1;
            --dark-color: #2c3e50;
            --danger-color: #e74c3c;
            --warning-color: #f39c12;
            --background-color: #f8f9fa;
            --card-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--background-color);
            color: #34495e;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
            line-height: 1.6;
        }

        /* Sidebar Styles - Mobile First */
        .sidebar {
            position: fixed;
            top: 0;
            left: -100%;
            width: 80%;
            height: 100%;
            background-color: var(--dark-color);
            transition: var(--transition);
            z-index: 1000;
            padding-top: 20px;
            box-shadow: 2px 0 15px rgba(0, 0, 0, 0.2);
            overflow-y: auto;
        }

        .sidebar.active {
            left: 0;
        }

        .sidebar h4 {
            color: #ffffff;
            font-weight: 600;
            margin-bottom: 30px;
            text-align: center;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            font-size: 1.2rem;
        }
        
        .sidebar-logo {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .sidebar-logo img {
            height: 40px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            color: #ffffff;
            padding: 12px 15px;
            margin: 5px 10px;
            border-radius: 8px;
            text-decoration: none;
            transition: var(--transition);
            font-weight: 500;
            font-size: 0.9rem;
        }

        .sidebar a i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
            font-size: 1rem;
        }

        .sidebar a:hover, .sidebar a.active {
            background-color: var(--primary-color);
            transform: translateX(5px);
        }

        /* Content Styles */
        .content {
            padding: 15px;
            transition: var(--transition);
            width: 100%;
        }

        .content.active {
            transform: translateX(80%);
            width: 100%;
        }

        /* Toggle Button */
        .toggle-btn {
            position: fixed;
            top: 15px;
            left: 15px;
            z-index: 1001;
            background-color: var(--primary-color);
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
            transition: var(--transition);
        }

        .toggle-btn:hover {
            background-color: var(--primary-hover);
            transform: scale(1.1);
        }

        /* Backdrop for sidebar */
        .sidebar-backdrop {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            z-index: 999;
            display: none;
        }

        .sidebar-backdrop.active {
            display: block;
        }

        /* Header Styles */
        .header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: #ffffff;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: var(--card-shadow);
        }

        .header h1 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 700;
        }

        .header p {
            margin: 5px 0 0;
            font-size: 0.8rem;
            opacity: 0.9;
        }

        .card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: var(--card-shadow);
            margin-bottom: 20px;
        }

        .card h2 {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 15px;
        }
        
        .table-responsive {
            overflow-x: auto;
            border-radius: 10px;
            box-shadow: var(--card-shadow);
        }
        
        .table {
            background-color: white;
            font-size: 0.9rem;
        }

        .table th, .table td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            white-space: nowrap;
        }

        .table th {
            background-color: var(--dark-color);
            color: white;
            font-weight: 600;
        }
        
        .status-aprovado { color: var(--primary-color); }
        .status-rejeitado, .status-estornado, .status-falha_api { color: var(--danger-color); }
        .status-pendente { color: var(--warning-color); }

        .btn-sm {
            padding: 6px 10px;
            font-size: 0.8rem;
        }
        
        .modal .modal-content {
            background-color: #fff;
            color: #34495e;
        }
        
        .modal-header {
            background-color: var(--primary-color);
            color: white;
        }
        
        .modal-footer {
            justify-content: space-between;
        }

        .form-group label { color: #555; font-weight: 600; }
        .form-group input { background-color: #f8f9fa; }

        .toast-container {
            z-index: 1050;
        }
        
        .action-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
        }

        /* Estilos dos botões de ação */
        .btn-aprovar-api {
            background-color: var(--secondary-color);
            color: white;
            transition: opacity 0.3s ease;
        }
        .btn-aprovar-api:hover { opacity: 0.8; }
        
        .btn-aprovar {
            background-color: var(--primary-color);
            color: white;
            transition: opacity 0.3s ease;
        }
        .btn-aprovar:hover { opacity: 0.8; }

        .btn-estornar {
            background-color: var(--warning-color);
            color: var(--dark-color);
            transition: opacity 0.3s ease;
        }
        .btn-estornar:hover { opacity: 0.8; }
        
        .btn-excluir {
            background-color: var(--danger-color);
            color: white;
            transition: opacity 0.3s ease;
        }
        .btn-excluir:hover { opacity: 0.8; }
        
        .btn-cancelar {
            background-color: #6c757d;
            color: white;
            transition: opacity 0.3s ease;
        }
        .btn-cancelar:hover { opacity: 0.8; }

        @media (min-width: 768px) {
            .sidebar {
                width: 250px;
                left: 0;
                position: fixed;
                padding-top: 50px;
            }
            
            .content {
                margin-left: 250px;
                padding-top: 50px;
            }

            .toggle-btn {
                display: none;
            }

            .sidebar-backdrop {
                display: none;
            }
        }
    </style>
</head>
<body>

<button class="btn btn-primary toggle-btn" id="toggleSidebar">
    <i class="fas fa-bars"></i>
</button>

<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
<div class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <img src="images/<?= htmlspecialchars($logo) ?>?v=<?= time() ?>" alt="Logo">
    </div>
    <h4>Painel Administrativo</h4>
    <a href="painel_admin.php"><i class="fas fa-chart-line"></i> Painel</a>
    <a href="config_site.php"><i class="fas fa-cogs"></i> Config. Site</a>
    <a href="raspadinhas_crud.php"><i class="fas fa-dice"></i> Raspadinhas</a>
    <a href="usuarios_admin.php"><i class="fas fa-users"></i> Usuários</a>
    <a href="saques_admin.php"><i class="fas fa-money-bill-wave"></i> Saques</a>
    <a href="saques_comissao_admin.php" class="active"><i class="fas fa-handshake"></i> Afiliado</a>
    <a href="configuracoes_admin.php"><i class="fas fa-wrench"></i> Config. Ambiente</a>
    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a>
</div>

<div class="content" id="content">
    <div class="header">
        <h1>Saques de Comissão</h1>
        <p>Gerencie os saques de comissão de afiliados.</p>
    </div>

    <div class="card">
        <h2>Saques de Comissão Pendentes</h2>

        <?php if (empty($saques)): ?>
            <p>Nenhum saque de comissão registrado.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Usuário</th>
                            <th>Valor</th>
                            <th>Chave Pix</th>
                            <th>Data</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($saques as $saque): ?>
                            <tr id="saque-<?= $saque['id'] ?>">
                                <td><?= $saque['id'] ?></td>
                                <td><?= htmlspecialchars($saque['email']) ?></td>
                                <td>R$ <?= number_format($saque['valor'], 2, ',', '.') ?></td>
                                <td><?= htmlspecialchars($saque['chave_pix']) ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($saque['data'])) ?></td>
                                <td>
                                    <span id="status-<?= $saque['id'] ?>" class="status-<?= $saque['status'] ?>">
                                        <?= ucfirst(str_replace('_', ' ', $saque['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                    <?php if ($saque['status'] === 'pendente' || $saque['status'] === 'falha_api'): ?>
                                        <button type="button" class="btn btn-aprovar-api btn-sm" onclick="showModal(<?= $saque['id'] ?>, 'aprovar_api', 'pagar via API')">
                                            <i class="fas fa-check-double"></i> Pagar c/ API
                                        </button>
                                        <button type="button" class="btn btn-aprovar btn-sm" onclick="showModal(<?= $saque['id'] ?>, 'aprovar_manual', 'aprovar manualmente')">
                                            <i class="fas fa-check"></i> Manual
                                        </button>
                                        <button type="button" class="btn btn-estornar btn-sm" onclick="showModal(<?= $saque['id'] ?>, 'estornar', 'estornar o valor')">
                                            <i class="fas fa-undo"></i> Estornar
                                        </button>
                                        <button type="button" class="btn btn-excluir btn-sm" onclick="showModal(<?= $saque['id'] ?>, 'excluir', 'excluir o registro e estornar o valor')">
                                            <i class="fas fa-trash-alt"></i> Excluir
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($saque['status'] !== 'pendente' && $saque['status'] !== 'falha_api'): ?>
                                        <button type="button" class="btn btn-excluir btn-sm" onclick="showModal(<?= $saque['id'] ?>, 'excluir', 'excluir o registro')">
                                            <i class="fas fa-trash-alt"></i> Excluir
                                        </button>
                                    <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">Confirmar Ação</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <p id="modal-message">Tem certeza que deseja continuar?</p>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="confirmActionBtn">Confirmar</button>
            </div>
        </div>
    </div>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3">
    <div id="liveToast" class="toast align-items-center text-white border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body"></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    let saqueIdParaProcessar = null;
    let acaoParaProcessar = null;

    const toggleSidebar = document.getElementById('toggleSidebar');
    const sidebar = document.getElementById('sidebar');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');
    
    if (toggleSidebar) {
        toggleSidebar.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            sidebarBackdrop.classList.toggle('active');
        });
    }

    if (sidebarBackdrop) {
        sidebarBackdrop.addEventListener('click', function() {
            sidebar.classList.remove('active');
            this.classList.remove('active');
        });
    }

    document.querySelectorAll('.sidebar a').forEach(link => {
        link.addEventListener('click', function() {
            if (window.innerWidth < 768) {
                sidebar.classList.remove('active');
                sidebarBackdrop.classList.remove('active');
            }
        });
    });

    function showToast(message, isSuccess = true) {
        const toastElement = document.getElementById('liveToast');
        const toastBody = toastElement.querySelector('.toast-body');
        toastBody.textContent = message;
        
        toastElement.classList.remove('bg-success', 'bg-danger');
        if (isSuccess) {
            toastElement.classList.add('bg-success');
        } else {
            toastElement.classList.add('bg-danger');
        }

        const toast = new bootstrap.Toast(toastElement);
        toast.show();
    }
    
    function showModal(saqueId, acao, mensagem) {
        saqueIdParaProcessar = saqueId;
        acaoParaProcessar = acao;
        const confirmBtn = document.getElementById('confirmActionBtn');
        const modalMessage = document.getElementById('modal-message');
        
        modalMessage.textContent = `Tem certeza que deseja ${mensagem}?`;
        
        confirmBtn.classList.remove('btn-success', 'btn-warning', 'btn-danger', 'btn-info', 'text-dark');
        if (acao === 'aprovar_api') {
            confirmBtn.classList.add('btn-info');
        } else if (acao === 'aprovar_manual') {
            confirmBtn.classList.add('btn-success');
        } else if (acao === 'estornar') {
            confirmBtn.classList.add('btn-warning', 'text-dark');
        } else if (acao === 'excluir') {
            confirmBtn.classList.add('btn-danger');
        }
        
        const confirmModal = new bootstrap.Modal(document.getElementById('confirmModal'));
        confirmModal.show();
    }

    document.getElementById('confirmActionBtn').addEventListener('click', () => {
        if (saqueIdParaProcessar && acaoParaProcessar) {
            processarSaque(saqueIdParaProcessar, acaoParaProcessar);
            const confirmModal = bootstrap.Modal.getInstance(document.getElementById('confirmModal'));
            confirmModal.hide();
        }
    });

    function processarSaque(saqueId, acao) {
        const formData = new FormData();
        formData.append('saque_id', saqueId);
        formData.append('acao', acao);

        const row = document.getElementById(`saque-${saqueId}`);
        const actionButtonsDiv = row.querySelector('.action-buttons');
        const originalButtons = actionButtonsDiv.innerHTML;

        actionButtonsDiv.innerHTML = '<button class="btn btn-secondary btn-sm"><i class="fas fa-spinner fa-spin"></i> Processando...</button>';

        fetch('process_saque_comiss.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            showToast(data.mensagem, data.status === 'sucesso');
            if (data.status === 'sucesso') {
                setTimeout(() => {
                    window.location.reload(); 
                }, 1500);
            } else {
                actionButtonsDiv.innerHTML = originalButtons;
            }
        })
        .catch(error => {
            console.error('Erro na requisição:', error);
            showToast('Erro interno. Tente novamente.', false);
            actionButtonsDiv.innerHTML = originalButtons;
        });
    }

</script>

</body>
</html>