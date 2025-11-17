<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login_admin.php");
    exit;
}
require 'db.php';

// Contadores e somas
$usuarios = $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
$total_pix_pendente_raw = $pdo->query("SELECT SUM(valor) FROM transacoes_pix WHERE status = 'pendente'")->fetchColumn() ?? 0;
$total_depositos_pagos_raw = $pdo->query("SELECT SUM(valor) FROM transacoes_pix WHERE status = 'aprovado'")->fetchColumn() ?? 0;
$total_depositos_gerados_raw = $total_pix_pendente_raw + $total_depositos_pagos_raw;

// Formatação dos valores
$total_pix_pendente = number_format($total_pix_pendente_raw, 2, ',', '.');
$total_depositos_pagos = number_format($total_depositos_pagos_raw, 2, ',', '.');
$total_depositos_gerados = number_format($total_depositos_gerados_raw, 2, ',', '.');

$total_saques_recusados_raw = $pdo->query("SELECT SUM(valor) FROM saques WHERE status IN ('recusado', 'pendente')")->fetchColumn() ?? 0;
$total_saques_pagos_raw = $pdo->query("SELECT SUM(valor) FROM saques WHERE status = 'aprovado'")->fetchColumn() ?? 0;

$total_saques_recusados = number_format($total_saques_recusados_raw, 2, ',', '.');
$total_saques_pagos = number_format($total_saques_pagos_raw, 2, ',', '.');

$total_apostado_raw = $pdo->query("SELECT SUM(valor_apostado) FROM historico_jogos")->fetchColumn() ?? 0;
$total_ganho_raw = $pdo->query("SELECT SUM(valor_premiado) FROM historico_jogos")->fetchColumn() ?? 0;
$total_perdido_raw = $total_apostado_raw - $total_ganho_raw;

$total_apostado = number_format($total_apostado_raw, 2, ',', '.');
$total_ganho = number_format($total_ganho_raw, 2, ',', '.');
$total_perdido = number_format($total_perdido_raw, 2, ',', '.');
$lucro_bruto = number_format($total_perdido_raw, 2, ',', '.');

// Carrega a logo do banco de dados para o menu lateral
$stmt_logo = $pdo->query("SELECT caminho_imagem FROM admin_imagens WHERE nome = 'logo'");
$logo = $stmt_logo->fetchColumn() ?? 'logo.png';
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Painel de Controle - Admin</title>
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

        .sidebar .badge {
            margin-left: auto;
            background-color: var(--danger-color);
            font-size: 0.7rem;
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

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            box-shadow: var(--card-shadow);
            border-left: 4px solid var(--primary-color);
        }

        .stat-card h5 {
            font-size: 0.8rem;
            color: #7f8c8d;
            margin-bottom: 5px;
            font-weight: 600;
        }

        .stat-card p {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--dark-color);
            margin: 0;
        }

        /* Media Queries for larger screens */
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
        <a href="painel_admin.php" class="active"><i class="fas fa-chart-line"></i> Painel</a>
        <a href="config_site.php"><i class="fas fa-cogs"></i> Config. Site</a>
        <a href="raspadinhas_crud.php"><i class="fas fa-dice"></i> Raspadinhas</a>
        <a href="usuarios_admin.php"><i class="fas fa-users"></i> Usuários</a>
        <a href="saques_admin.php"><i class="fas fa-money-bill-wave"></i> Saques</a>
        <a href="saques_comissao_admin.php"><i class="fas fa-handshake"></i> Afiliado</a>
        <a href="configuracoes_admin.php"><i class="fas fa-wrench"></i> Config. Ambiente</a>
        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a>
    </div>

    <div class="content" id="content">
        <div class="header">
            <h1>Painel de Controle</h1>
            <p>Bem-vindo ao painel de administração</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <h5>Total de Usuários</h5>
                <p><?php echo $usuarios; ?></p>
            </div>
            <div class="stat-card">
                <h5>Total Apostado</h5>
                <p>R$ <?= $total_apostado ?></p>
            </div>
            <div class="stat-card">
                <h5>Total Ganho</h5>
                <p>R$ <?= $total_ganho ?></p>
            </div>
            <div class="stat-card">
                <h5>Total Perdas</h5>
                <p>R$ <?= $total_perdido ?></p>
            </div>
            <div class="stat-card">
                <h5>Lucro Bruto</h5>
                <p>R$ <?= $lucro_bruto ?></p>
            </div>
            <div class="stat-card">
                <h5>Depósitos Gerados</h5>
                <p>R$ <?= $total_depositos_gerados ?></p>
            </div>
            <div class="stat-card">
                <h5>Depósitos Pagos</h5>
                <p>R$ <?= $total_depositos_pagos ?></p>
            </div>
            <div class="stat-card">
                <h5>Saques Pagos</h5>
                <p>R$ <?= $total_saques_pagos ?></p>
            </div>
            <div class="stat-card">
                <h5>Saques Não Pagos</h5>
                <p>R$ <?= $total_saques_recusados ?></p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle sidebar
        document.getElementById('toggleSidebar').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('active');
            document.getElementById('sidebarBackdrop').classList.toggle('active');
        });

        // Close sidebar when clicking on backdrop
        document.getElementById('sidebarBackdrop').addEventListener('click', function() {
            document.getElementById('sidebar').classList.remove('active');
            this.classList.remove('active');
        });

        // Close sidebar when clicking on a link (for mobile)
        document.querySelectorAll('.sidebar a').forEach(link => {
            link.addEventListener('click', function() {
                document.getElementById('sidebar').classList.remove('active');
                document.getElementById('sidebarBackdrop').classList.remove('active');
            });
        });
    </script>
</body>
</html>