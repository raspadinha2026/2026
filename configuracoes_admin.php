<?php
session_start();
require 'db.php';

// Verifica se o admin está logado, caso contrário, redireciona
if (!isset($_SESSION['admin_id'])) {
    header('Location: login_admin.php');
    exit;
}

// Carrega as configurações globais do banco de dados
$config = $pdo->query("SELECT * FROM configuracoes LIMIT 1")->fetch(PDO::FETCH_ASSOC);

// Carrega a logo do banco de dados para o menu lateral
$stmt_logo = $pdo->query("SELECT caminho_imagem FROM admin_imagens WHERE nome = 'logo'");
$logo = $stmt_logo->fetchColumn() ?? 'logo.png';
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Configurações da Plataforma</title>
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
        
        .raspadinha-bloco {
            background-color: #f1f1f1;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
        }

        .raspadinha-titulo {
            font-size: 1rem;
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 10px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }

        label {
            font-weight: 500;
            margin-bottom: 5px;
            display: block;
            color: #555;
        }
        
        input, select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
        }
        
        .btn-salvar-config {
            width: 100%;
            padding: 10px;
            border: none;
            background-color: var(--primary-color);
            color: white;
            font-weight: 600;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        .btn-salvar-config:hover { background-color: var(--primary-hover); }

        .modal-content {
            background-color: #fff;
            color: #34495e;
            border-radius: 10px;
        }
        .modal-header {
            background-color: var(--primary-color);
            color: white;
        }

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
            .toggle-btn { display: none; }
            .sidebar-backdrop { display: none; }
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
    <a href="saques_comissao_admin.php"><i class="fas fa-handshake"></i> Afiliado</a>
    <a href="configuracoes_admin.php" class="active"><i class="fas fa-wrench"></i> Config. Ambiente</a>
    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a>
</div>

<div class="content" id="content">
    <div class="header">
        <h1>Configurações da Plataforma</h1>
        <p>Gerencie as configurações gerais da sua plataforma.</p>
    </div>

    <div class="card">
        <form id="configForm" action="salvar_configuracoes.php" method="POST">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Mínimo Depósito</label>
                        <input type="number" name="min_deposito" step="0.01" value="<?= htmlspecialchars($config['min_deposito']) ?>" class="form-control" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Máximo Depósito</label>
                        <input type="number" name="max_deposito" step="0.01" value="<?= htmlspecialchars($config['max_deposito']) ?>" class="form-control" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Mínimo Saque</label>
                        <input type="number" name="min_saque" step="0.01" value="<?= htmlspecialchars($config['min_saque']) ?>" class="form-control" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Máximo Saque</label>
                        <input type="number" name="max_saque" step="0.01" value="<?= htmlspecialchars($config['max_saque']) ?>" class="form-control" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Bônus de Depósito (%)</label>
                        <input type="number" name="bonus_deposito" step="0.01" class="form-control" value="<?= htmlspecialchars($config['bonus_deposito']) ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Tipo de Comissão</label>
                        <select name="tipo_comissao" class="form-control">
                            <option value="revshare" <?= $config['tipo_comissao'] == 'revshare' ? 'selected' : '' ?>>RevShare</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Comissão Afiliados (%)</label>
                        <input type="number" name="valor_comissao" step="0.01" class="form-control" value="<?= htmlspecialchars($config['valor_comissao']) ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Mínimo Saque Comissão</label>
                        <input type="number" step="0.01" name="min_saque_comissao" value="<?= htmlspecialchars($config['min_saque_comissao']) ?>" class="form-control" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Máximo Saque Comissão</label>
                        <input type="number" step="0.01" name="max_saque_comissao" value="<?= htmlspecialchars($config['max_saque_comissao']) ?>" class="form-control" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Rollover (multiplicador X o valor depositado)</label>
                        <input type="number" step="0.1" name="rollover_multiplicador" value="<?= htmlspecialchars($config['rollover_multiplicador']) ?>" class="form-control" required>
                    </div>
                </div>
                
                <div class="col-12">
                    <button type="button" id="openModalButton" class="btn btn-salvar-config mt-3">Salvar Configurações</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">Confirmar Alterações</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <p>Tem certeza que deseja salvar as novas configurações da plataforma?</p>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-success" id="confirmSaveButton">Confirmar</button>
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
    
    const confirmModal = new bootstrap.Modal(document.getElementById('confirmModal'));
    const openModalButton = document.getElementById('openModalButton');
    const confirmSaveButton = document.getElementById('confirmSaveButton');
    const configForm = document.getElementById('configForm');

    openModalButton.addEventListener('click', () => {
        if (configForm.checkValidity()) {
            confirmModal.show();
        } else {
            configForm.reportValidity();
        }
    });

    confirmSaveButton.addEventListener('click', () => {
        confirmModal.hide();
        configForm.submit();
    });

    document.addEventListener('DOMContentLoaded', () => {
        <?php if (isset($_SESSION['toast_message'])): ?>
            showToast('<?= addslashes($_SESSION['toast_message']) ?>', <?= json_encode($_SESSION['toast_success']) ?>);
            <?php unset($_SESSION['toast_message']); unset($_SESSION['toast_success']); ?>
        <?php endif; ?>
    });
</script>

</body>
</html>