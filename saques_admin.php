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
    <title>Admin - Saques</title>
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
        
        .status { font-weight: 600; }
        .status.pendente { color: var(--warning-color); }
        .status.aprovado { color: var(--primary-color); }
        .status.recusado { color: var(--danger-color); }
        .status.erro_api { color: #e67e22; }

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

            .btn-group {
                display: flex;
                flex-direction: column;
                gap: 5px;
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
    <a href="saques_admin.php" class="active"><i class="fas fa-money-bill-wave"></i> Saques</a>
    <a href="saques_comissao_admin.php"><i class="fas fa-handshake"></i> Afiliado</a>
    <a href="configuracoes_admin.php"><i class="fas fa-wrench"></i> Config. Ambiente</a>
    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a>
</div>

<div class="content" id="content">
    <div class="header">
        <h1>Gerenciar Saques</h1>
        <p>Aprove, recuse ou gerencie os saques pendentes dos usuários.</p>
    </div>

    <div class="card">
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
                    <?php if (empty($saques)): ?>
                        <tr>
                            <td colspan="7" class="text-center">Nenhum saque registrado.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($saques as $saque): ?>
                            <tr>
                                <td data-label="ID"><?= htmlspecialchars($saque['id']) ?></td>
                                <td data-label="Usuário"><?= htmlspecialchars($saque['email']) ?></td>
                                <td data-label="Valor">R$ <?= number_format($saque['valor'], 2, ',', '.') ?></td>
                                <td data-label="Chave Pix"><?= htmlspecialchars($saque['chave_pix']) ?></td>
                                <td data-label="Data"><?= date('d/m/Y H:i', strtotime($saque['data'])) ?></td>
                                <td data-label="Status" class="status <?= strtolower($saque['status']) ?>"><?= ucfirst($saque['status']) ?></td>
                                <td data-label="Ações">
                                    <?php if (in_array($saque['status'], ['pendente', 'erro_api'])): ?>
                                        <div class="btn-group">
                                            <button onclick="openEditModal(<?= htmlspecialchars($saque['id']) ?>, '<?= htmlspecialchars($saque['chave_pix']) ?>')" class="btn btn-info btn-sm">
                                                <i class="fas fa-edit"></i> Editar
                                            </button>
                                            <button onclick="openConfirmModal(<?= htmlspecialchars($saque['id']) ?>, 'manual')" class="btn btn-warning btn-sm text-dark">
                                                <i class="fas fa-check-double"></i> Pagar Manualmente
                                            </button>
                                            <button onclick="openConfirmModal(<?= htmlspecialchars($saque['id']) ?>, 'aprovar')" class="btn btn-success btn-sm">
                                                <i class="fas fa-check"></i> Aprovar com API
                                            </button>
                                            <button onclick="openConfirmModal(<?= htmlspecialchars($saque['id']) ?>, 'recusar')" class="btn btn-danger btn-sm">
                                                <i class="fas fa-times"></i> Recusar
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <em class="status <?= strtolower($saque['status']) ?>"><?= ucfirst($saque['status']) ?></em>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="modalTitle">Confirmar Ação</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <p id="modalMessage"></p>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <form id="actionForm" method="POST" action="processar_aprovacao_saque.php" class="d-inline">
                    <input type="hidden" name="id" id="saqueIdInput">
                    <input type="hidden" name="acao" id="acaoInput">
                    <button type="submit" class="btn" id="confirmActionBtn"></button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">Editar Saque</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editForm" method="POST" action="processar_edicao_saque.php">
                <div class="modal-body">
                    <p>Apenas edite as informações se tiver certeza. Esta ação não pode ser desfeita.</p>
                    <input type="hidden" name="id" id="editSaqueId">
                    <div class="form-group mb-3">
                        <label for="editChavePix">Chave Pix</label>
                        <input type="text" name="chave_pix" id="editChavePix" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">Salvar Alterações</button>
                </div>
            </form>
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
        
        toastElement.classList.remove('bg-success', 'bg-danger', 'bg-info', 'text-dark');
        if (isSuccess) {
            toastElement.classList.add('bg-success');
        } else {
            toastElement.classList.add('bg-danger');
        }

        const toast = new bootstrap.Toast(toastElement);
        toast.show();
    }
    
    document.addEventListener('DOMContentLoaded', () => {
        <?php if (isset($_SESSION['toast_message'])): ?>
            showToast('<?= addslashes($_SESSION['toast_message']) ?>', <?= json_encode($_SESSION['toast_success']) ?>);
            <?php unset($_SESSION['toast_message']); unset($_SESSION['toast_success']); ?>
        <?php endif; ?>
    });

    function openConfirmModal(saqueId, acao) {
        const confirmModal = new bootstrap.Modal(document.getElementById('confirmModal'));
        const title = document.getElementById('modalTitle');
        const message = document.getElementById('modalMessage');
        const confirmBtn = document.getElementById('confirmActionBtn');
        const saqueIdInput = document.getElementById('saqueIdInput');
        const acaoInput = document.getElementById('acaoInput');
        
        let confirmText, btnClass;

        if (acao === 'aprovar') {
            title.textContent = 'Aprovar Saque via API';
            message.textContent = `Tem certeza que deseja enviar o saque #${saqueId} para a API?`;
            confirmText = 'Aprovar com API';
            btnClass = 'btn-success';
        } else if (acao === 'manual') {
            title.textContent = 'Pagar Saque Manualmente';
            message.textContent = `Tem certeza que deseja marcar o saque #${saqueId} como pago manualmente?`;
            confirmText = 'Pagar Manualmente';
            btnClass = 'btn-warning text-dark';
        } else if (acao === 'recusar') {
            title.textContent = 'Recusar Saque';
            message.textContent = `Tem certeza que deseja recusar o saque #${saqueId}? O valor será estornado ao usuário.`;
            confirmText = 'Recusar e Estornar';
            btnClass = 'btn-danger';
        }

        saqueIdInput.value = saqueId;
        acaoInput.value = acao;
        confirmBtn.textContent = confirmText;
        confirmBtn.className = `btn ${btnClass}`;
        confirmModal.show();
    }

    function openEditModal(saqueId, chavePix) {
        const editModal = new bootstrap.Modal(document.getElementById('editModal'));
        document.getElementById('editSaqueId').value = saqueId;
        document.getElementById('editChavePix').value = chavePix;
        editModal.show();
    }

    function closeModal(modalId) {
        const modal = bootstrap.Modal.getInstance(document.getElementById(modalId));
        if (modal) {
            modal.hide();
        }
    }
</script>

</body>
</html>