<?php
session_start();

// Função para registrar mensagens no arquivo de log
function log_message($message) {
    $timestamp = date('[Y-m-d H:i:s]');
    file_put_contents('users.log', "$timestamp $message\n", FILE_APPEND);
}

log_message("Início da requisição para usuarios_admin.php");

require 'db.php'; // Inclui a conexão com o banco de dados

if (!isset($pdo)) {
    log_message("ERRO: A conexão com o banco de dados não foi estabelecida em db.php.");
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        echo '<tr><td colspan="8" style="text-align: center;">Erro ao conectar com o banco de dados.</td></tr>';
        exit;
    }
} else {
    log_message("Conexão com o banco de dados bem-sucedida.");
}

if (!isset($_SESSION['admin_id'])) {
    log_message("Usuário não é um administrador. Redirecionando.");
    header('Location: login_admin.php');
    exit;
}

$busca = trim($_GET['busca'] ?? '');
$is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

log_message("Termo de busca recebido: '" . ($busca !== '' ? $busca : 'vazio') . "'");

$usuarios = [];
try {
    if ($busca !== '') {
        $sql = "SELECT * FROM usuarios WHERE email LIKE :email_busca OR telefone LIKE :telefone_busca OR nome LIKE :nome_busca";
        log_message("Executando query de busca: " . $sql . " com termo '" . $busca . "'");
        $stmt = $pdo->prepare($sql);
        
        $searchTerm = '%' . $busca . '%';
        $stmt->execute([
            ':email_busca' => $searchTerm,
            ':telefone_busca' => $searchTerm,
            ':nome_busca' => $searchTerm
        ]);
        
        $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $sql = "SELECT * FROM usuarios";
        log_message("Nenhum termo de busca. Executando query: " . $sql);
        $usuarios = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
    log_message(count($usuarios) . " usuário(s) encontrado(s) na busca principal.");

    foreach ($usuarios as &$u) {
        log_message("Processando dados adicionais para o usuário ID: " . $u['id']);
        
        $indicacoes = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE indicado_por = ?");
        $indicacoes->execute([$u['id']]);
        $u['indicados'] = $indicacoes->fetchColumn();

        $depositos = $pdo->prepare("SELECT SUM(valor) FROM transacoes_pix WHERE usuario_id = ? AND status = 'aprovado'");
        $depositos->execute([$u['id']]);
        $u['total_depositos'] = $depositos->fetchColumn() ?? 0;
        
        $saques = $pdo->prepare("SELECT SUM(valor) FROM saques WHERE usuario_id = ? AND status = 'aprovado'");
        $saques->execute([$u['id']]);
        $u['total_saques'] = $saques->fetchColumn() ?? 0;
    }
    unset($u);

} catch (PDOException $e) {
    log_message("ERRO PDO: " . $e->getMessage());
    $usuarios = [];
    if ($is_ajax) {
        echo '<tr><td colspan="8" style="text-align: center;">Erro ao carregar dados. Verifique os logs.</td></tr>';
        exit;
    }
}

// Carrega a logo do banco de dados para o menu lateral
$stmt_logo = $pdo->query("SELECT caminho_imagem FROM admin_imagens WHERE nome = 'logo'");
$logo = $stmt_logo->fetchColumn() ?? 'logo.png';

// Se for uma requisição AJAX, retorna apenas o corpo da tabela
if ($is_ajax) {
    log_message("Requisição AJAX detectada. Retornando apenas o corpo da tabela.");
    ob_start();
    if (empty($usuarios)) {
?>
        <tr>
            <td colspan="8" style="text-align: center;">Nenhum usuário encontrado.</td>
        </tr>
<?php
    } else {
        foreach ($usuarios as $u):
?>
        <tr>
            <td data-label="ID"><?= $u['id'] ?></td>
            <td data-label="Usuário">
                <strong><?= htmlspecialchars(!empty($u['nome']) ? $u['nome'] : $u['email']) ?></strong><br>
                <small><?= htmlspecialchars($u['telefone']) ?></small>
            </td>
            <td data-label="Saldo">R$ <?= number_format($u['saldo'], 2, ',', '.') ?></td>
            <td data-label="Comissão">R$ <?= number_format($u['comissao'], 2, ',', '.') ?></td>
            <td data-label="Indicados"><?= $u['indicados'] ?></td>
            <td data-label="Depósitos">R$ <?= number_format($u['total_depositos'], 2, ',', '.') ?></td>
            <td data-label="Saques">R$ <?= number_format($u['total_saques'], 2, ',', '.') ?></td>
            <td>
                <div class="d-flex flex-column flex-md-row gap-2">
                    <button class="btn btn-primary btn-sm" onclick="openModal(<?= htmlspecialchars(json_encode($u)) ?>)">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-info btn-sm" onclick="copyToClipboard('<?= htmlspecialchars($u['codigo_convite']) ?>')">
                        <i class="fas fa-copy"></i>
                    </button>
                    <button class="btn btn-danger btn-sm" onclick="confirmDelete(<?= $u['id'] ?>)">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </div>
            </td>
        </tr>
<?php
        endforeach;
    }
    echo ob_get_clean();
    exit;
}
log_message("Requisição completa. Retornando página HTML completa.");
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Gerenciar Usuários</title>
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

        /* Stats Cards */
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
        
        .search-form {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .search-form .form-control {
            flex-grow: 1;
            padding: 10px;
            border-radius: 8px;
            border: 1px solid #ddd;
            background: #fff;
            color: #34495e;
        }

        .search-form .btn {
            padding: 10px 16px;
            border-radius: 8px;
            background: var(--primary-color);
            color: white;
            border: none;
            cursor: pointer;
            transition: var(--transition);
        }

        .search-form .btn:hover {
            background-color: var(--primary-hover);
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
        
        .modal-body .form-control {
            background-color: #f8f9fa;
            border: 1px solid #ddd;
        }
        
        .toast-container {
            z-index: 1050;
        }
        
        .spinner {
            border: 4px solid rgba(0, 0, 0, 0.1);
            border-top: 4px solid var(--primary-color);
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            display: none;
            margin: 20px auto;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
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
    <a href="usuarios_admin.php" class="active"><i class="fas fa-users"></i> Usuários</a>
    <a href="saques_admin.php"><i class="fas fa-money-bill-wave"></i> Saques</a>
    <a href="saques_comissao_admin.php"><i class="fas fa-handshake"></i> Afiliado</a>
    <a href="configuracoes_admin.php"><i class="fas fa-wrench"></i> Config. Ambiente</a>
    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a>
</div>

<div class="content" id="content">
    <div class="header">
        <h1>Gerenciar Usuários</h1>
        <p>Busque, visualize e edite as informações dos usuários do sistema.</p>
    </div>

    <div class="card">
        <div class="search-form">
            <input type="text" id="searchInput" class="form-control" placeholder="Buscar por nome, email ou telefone" value="<?= htmlspecialchars($busca) ?>">
            <button id="searchButton" type="button" class="btn btn-primary">
                <i class="fas fa-search"></i> Buscar
            </button>
        </div>

        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nome/Email</th>
                        <th>Saldo</th>
                        <th>Comissão</th>
                        <th>Indicações</th>
                        <th>Depósitos</th>
                        <th>Saques</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody id="usersTableBody">
                    <?php if (empty($usuarios)): ?>
                        <tr>
                            <td colspan="8" class="text-center">Nenhum usuário encontrado.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($usuarios as $u): ?>
                            <tr>
                                <td data-label="ID"><?= $u['id'] ?></td>
                                <td data-label="Usuário">
                                    <strong><?= htmlspecialchars(!empty($u['nome']) ? $u['nome'] : $u['email']) ?></strong><br>
                                    <small><?= htmlspecialchars($u['telefone']) ?></small>
                                </td>
                                <td data-label="Saldo">R$ <?= number_format($u['saldo'], 2, ',', '.') ?></td>
                                <td data-label="Comissão">R$ <?= number_format($u['comissao'], 2, ',', '.') ?></td>
                                <td data-label="Indicados"><?= $u['indicados'] ?></td>
                                <td data-label="Depósitos">R$ <?= number_format($u['total_depositos'], 2, ',', '.') ?></td>
                                <td data-label="Saques">R$ <?= number_format($u['total_saques'], 2, ',', '.') ?></td>
                                <td>
                                    <div class="d-flex flex-column flex-md-row gap-2">
                                        <button class="btn btn-primary btn-sm" onclick="openModal(<?= htmlspecialchars(json_encode($u)) ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-info btn-sm" onclick="copyToClipboard('<?= htmlspecialchars($u['codigo_convite']) ?>')">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                        <button class="btn btn-danger btn-sm" onclick="confirmDelete(<?= $u['id'] ?>)">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            <div class="spinner" id="loadingSpinner"></div>
        </div>
    </div>
</div>

<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="editModalLabel">Editar Usuário</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editForm" action="atualizar_usuario.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id" id="modal-user-id">
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="modal-nome" class="form-label">Nome</label>
                            <input type="text" name="nome" id="modal-nome" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label for="modal-email" class="form-label">Email</label>
                            <input type="email" name="email" id="modal-email" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label for="modal-saldo" class="form-label">Saldo</label>
                            <input type="number" name="saldo" id="modal-saldo" class="form-control" step="0.01">
                        </div>
                        <div class="col-md-6">
                            <label for="modal-saldo-comissao" class="form-label">Saldo Comissão</label>
                            <input type="number" name="saldo_comissao" id="modal-saldo-comissao" class="form-control" step="0.01">
                        </div>
                        <div class="col-12">
                            <label for="modal-percentual" class="form-label">Percentual de Ganho</label>
                            <div class="input-group">
                                <input type="number" name="percentual_ganho" id="modal-percentual" class="form-control" step="0.1" placeholder="Vazio para usar o padrão">
                                <div class="input-group-text">
                                    <input type="checkbox" name="is_influenciador" id="modal-influenciador" value="1" class="form-check-input mt-0">
                                    <label for="modal-influenciador" class="form-check-label ms-2">Ativar como Influenciador</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label for="modal-indicado-por" class="form-label">Indicado por (ID)</label>
                            <input type="number" name="indicado_por" id="modal-indicado-por" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label for="modal-rollover-ativo" class="form-label">Rollover Ativo?</label>
                            <select name="rollover_ativo" id="modal-rollover-ativo" class="form-select">
                                <option value="0">Não</option>
                                <option value="1">Sim</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="modal-rollover-valor" class="form-label">Valor Rollover</label>
                            <input type="number" name="rollover_valor" id="modal-rollover-valor" class="form-control" step="0.01">
                        </div>
                        <div class="col-md-6">
                            <label for="modal-rollover-atingido" class="form-label">Rollover Atingido</label>
                            <input type="number" name="rollover_atingido" id="modal-rollover-atingido" class="form-control" step="0.01">
                        </div>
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

<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="deleteModalLabel">Confirmar Exclusão</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <p>Tem certeza que deseja excluir este usuário? Esta ação é irreversível.</p>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <a href="#" id="confirmDeleteLink" class="btn btn-danger">Excluir</a>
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
        
        toastElement.classList.remove('bg-success', 'bg-danger', 'bg-info');
        if (isSuccess) {
            toastElement.classList.add('bg-success');
        } else {
            toastElement.classList.add('bg-danger');
        }

        const toast = new bootstrap.Toast(toastElement);
        toast.show();
    }
    
    function openModal(userData) {
        document.getElementById('modal-user-id').value = userData.id;
        document.getElementById('modal-nome').value = userData.nome || '';
        document.getElementById('modal-email').value = userData.email;
        document.getElementById('modal-saldo').value = userData.saldo;
        document.getElementById('modal-saldo-comissao').value = userData.comissao || 0;
        document.getElementById('modal-indicado-por').value = userData.indicado_por || '';
        document.getElementById('modal-rollover-ativo').value = userData.rollover_ativo;
        document.getElementById('modal-rollover-valor').value = userData.rollover_valor;
        document.getElementById('modal-rollover-atingido').value = userData.rollover_atingido;
        
        const percentualInput = document.getElementById('modal-percentual');
        const influenciadorCheckbox = document.getElementById('modal-influenciador');
        
        // Define o estado do checkbox e do input de percentual
        if (userData.percentual_ganho !== null) {
            percentualInput.value = userData.percentual_ganho;
            influenciadorCheckbox.checked = true;
            percentualInput.disabled = false;
        } else {
            percentualInput.value = '';
            influenciadorCheckbox.checked = false;
            percentualInput.disabled = true;
        }
        
        const editModal = new bootstrap.Modal(document.getElementById('editModal'));
        editModal.show();
    }
    
    function confirmDelete(userId) {
        const link = document.getElementById('confirmDeleteLink');
        link.href = `excluir_usuario.php?id=${userId}`;
        const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
        deleteModal.show();
    }

    function copyToClipboard(text) {
        const tempInput = document.createElement('input');
        tempInput.value = text;
        document.body.appendChild(tempInput);
        tempInput.select();
        document.execCommand('copy');
        document.body.removeChild(tempInput);
        showToast('Código de convite copiado!', true);
    }

    document.getElementById('modal-influenciador').addEventListener('change', (e) => {
        document.getElementById('modal-percentual').disabled = !e.target.checked;
        if (!e.target.checked) {
            document.getElementById('modal-percentual').value = '';
        }
    });
    
    document.getElementById('editForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        
        fetch('atualizar_usuario.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.text())
        .then(text => {
            if (text.includes('sucesso')) {
                showToast(text, true);
                const editModal = bootstrap.Modal.getInstance(document.getElementById('editModal'));
                editModal.hide();
                setTimeout(() => {
                    location.reload();
                }, 1500);
            } else {
                showToast(text, false);
            }
        })
        .catch(error => {
            showToast('Erro ao salvar usuário.', false);
        });
    });

    const searchInput = document.getElementById('searchInput');
    const usersTableBody = document.getElementById('usersTableBody');
    const loadingSpinner = document.getElementById('loadingSpinner');

    let searchTimer;

    function performSearch() {
        const query = searchInput.value;
        const url = `usuarios_admin.php?busca=${encodeURIComponent(query)}`;

        loadingSpinner.style.display = 'block';
        usersTableBody.innerHTML = '';

        fetch(url, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Erro na requisição');
            }
            return response.text();
        })
        .then(html => {
            usersTableBody.innerHTML = html;
        })
        .catch(error => {
            console.error('Erro na busca:', error);
            usersTableBody.innerHTML = '<tr><td colspan="8" class="text-center">Erro ao carregar dados.</td></tr>';
        })
        .finally(() => {
            loadingSpinner.style.display = 'none';
        });
    }

    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(performSearch, 500);
    });

    document.getElementById('searchButton').addEventListener('click', performSearch);
</script>

</body>
</html>