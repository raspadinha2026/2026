<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login_admin.php");
    exit;
}
require 'db.php';

$diretorio_site_images = __DIR__ . '/images';
$formatosPermitidos = ['png', 'jpg', 'jpeg', 'webp', 'gif'];
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['form_imagens'])) {
        $nome_imagem = $_POST['nome_imagem'];
        if (isset($_FILES['nova_imagem']) && $_FILES['nova_imagem']['error'] === UPLOAD_ERR_OK) {
            $extensao = strtolower(pathinfo($_FILES['nova_imagem']['name'], PATHINFO_EXTENSION));
            if (in_array($extensao, $formatosPermitidos)) {
                $caminho_imagem = uniqid() . '.' . $extensao;
                $destino = "$diretorio_site_images/$caminho_imagem";
                if (move_uploaded_file($_FILES['nova_imagem']['tmp_name'], $destino)) {
                    $stmt_old = $pdo->prepare("SELECT caminho_imagem FROM admin_imagens WHERE nome=?");
                    $stmt_old->execute([$nome_imagem]);
                    $old_image = $stmt_old->fetchColumn();
                    if ($old_image && file_exists("$diretorio_site_images/$old_image")) {
                        unlink("$diretorio_site_images/$old_image");
                    }
                    $stmt = $pdo->prepare("UPDATE admin_imagens SET caminho_imagem=? WHERE nome=?");
                    $stmt->execute([$caminho_imagem, $nome_imagem]);
                    $msg = "✅ Imagem atualizada com sucesso!";
                } else {
                    $msg = "❌ Erro ao mover a imagem.";
                }
            } else {
                $msg = "❌ Formato de imagem não permitido.";
            }
        }
    } elseif (isset($_POST['form_textos'])) {
        $chave = $_POST['chave_texto'];
        $conteudo = $_POST['novo_conteudo'];
        $stmt = $pdo->prepare("UPDATE admin_textos SET conteudo=? WHERE chave=?");
        $stmt->execute([$conteudo, $chave]);
        $msg = "✅ Texto atualizado com sucesso!";
    }
}

$stmt_imgs = $pdo->query("SELECT nome, caminho_imagem FROM admin_imagens");
$admin_imagens = $stmt_imgs->fetchAll(PDO::FETCH_KEY_PAIR);

$stmt_textos = $pdo->query("SELECT chave, conteudo FROM admin_textos");
$admin_textos = $stmt_textos->fetchAll(PDO::FETCH_KEY_PAIR);

$logo = $admin_imagens['logo'] ?? 'logo.png';
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Configurações do Site</title>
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
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            font-weight: 500;
            margin-bottom: 5px;
            display: block;
            color: #555;
        }
        
        input,
        textarea,
        input::file-selector-button {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        input::file-selector-button {
            background-color: #eee;
            color: #555;
            border: none;
            border-right: 1px solid #ddd;
            padding: 8px 12px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        input::file-selector-button:hover {
            background-color: #ddd;
        }
        
        .btn-atualizar {
            width: 100%;
            padding: 10px;
            border: none;
            background-color: var(--primary-color);
            color: white;
            font-weight: 600;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
            font-family: 'Poppins', sans-serif;
        }
        
        .btn-atualizar:hover {
            background-color: var(--primary-hover);
        }

        .preview-image {
            max-width: 100%;
            max-height: 150px;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin-top: 10px;
            display: block;
        }
        
        .modal-content {
            background-color: white;
            border-radius: 10px;
            padding: 30px;
            max-width: 400px;
            margin: auto;
            text-align: center;
        }
        
        .modal-content h3 {
            color: var(--dark-color);
            margin-top: 0;
            margin-bottom: 10px;
        }

        .toast {
            visibility: hidden;
            min-width: 250px;
            background-color: var(--primary-color);
            color: var(--dark-color);
            text-align: center;
            border-radius: 8px;
            padding: 16px;
            position: fixed;
            z-index: 10001;
            left: 50%;
            bottom: 30px;
            transform: translateX(-50%);
            font-size: 16px;
            font-weight: 600;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.2);
        }
        .toast.show {
            visibility: visible;
            animation: fadein 0.5s, fadeout 0.5s 2.5s;
        }
        .toast.error {
            background-color: var(--danger-color);
            color: white;
        }
        @keyframes fadein { from { bottom: 0; opacity: 0; } to { bottom: 30px; opacity: 1; } }
        @keyframes fadeout { from { bottom: 30px; opacity: 1; } to { bottom: 0; opacity: 0; } }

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
        <a href="painel_admin.php"><i class="fas fa-chart-line"></i> Painel</a>
        <a href="config_site.php" class="active"><i class="fas fa-cogs"></i> Config. Site</a>
        <a href="raspadinhas_crud.php"><i class="fas fa-dice"></i> Raspadinhas</a>
        <a href="usuarios_admin.php"><i class="fas fa-users"></i> Usuários</a>
        <a href="saques_admin.php"><i class="fas fa-money-bill-wave"></i> Saques</a>
        <a href="saques_comissao_admin.php"><i class="fas fa-handshake"></i> Afiliado</a>
        <a href="configuracoes_admin.php"><i class="fas fa-wrench"></i> Config. Ambiente</a>
        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a>
    </div>

    <div class="content" id="content">
        <div class="header">
            <h1>Configurações do Site</h1>
            <p>Gerencie as imagens e textos da página inicial do seu site.</p>
        </div>

        <div class="card">
            <h2>Gerenciar Imagens</h2>
            <div class="row">
                <div class="col-md-6 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <h3 class="card-title">Logo do Site</h3>
                            <form id="form-logo" method="POST" enctype="multipart/form-data" class="d-flex flex-column h-100">
                                <input type="hidden" name="form_imagens" value="1">
                                <input type="hidden" name="nome_imagem" value="logo">
                                <div class="form-group mb-3">
                                    <label>Logo Atual:</label>
                                    <img src="images/<?= $admin_imagens['logo'] ?? 'logo.png' ?>" class="preview-image" style="max-width: 150px;">
                                </div>
                                <div class="form-group mb-3">
                                    <label>Nova Imagem:</label>
                                    <input type="file" name="nova_imagem" class="form-control" required>
                                </div>
                                <button type="button" class="btn btn-atualizar mt-auto" onclick="openConfirmModal('form-logo')">Atualizar</button>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <h3 class="card-title">Banner Principal</h3>
                            <form id="form-banner1" method="POST" enctype="multipart/form-data" class="d-flex flex-column h-100">
                                <input type="hidden" name="form_imagens" value="1">
                                <input type="hidden" name="nome_imagem" value="banner1">
                                <div class="form-group mb-3">
                                    <label>Banner Atual:</label>
                                    <img src="images/<?= $admin_imagens['banner1'] ?? 'banner.webp' ?>" class="preview-image">
                                </div>
                                <div class="form-group mb-3">
                                    <label>Nova Imagem:</label>
                                    <input type="file" name="nova_imagem" class="form-control" required>
                                </div>
                                <button type="button" class="btn btn-atualizar mt-auto" onclick="openConfirmModal('form-banner1')">Atualizar</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <h2>Gerenciar Textos</h2>
            <div class="row">
                <div class="col-md-6 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <h3 class="card-title">Título da Chamada (CTA)</h3>
                            <form id="form-cta-titulo" method="POST" class="d-flex flex-column h-100">
                                <input type="hidden" name="form_textos" value="1">
                                <input type="hidden" name="chave_texto" value="cta_titulo">
                                <div class="form-group mb-3">
                                    <label>Conteúdo Atual:</label>
                                    <input type="text" name="novo_conteudo" value="<?= htmlspecialchars($admin_textos['cta_titulo'] ?? '') ?>" class="form-control">
                                </div>
                                <button type="button" class="btn btn-atualizar mt-auto" onclick="openConfirmModal('form-cta-titulo')">Atualizar</button>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <h3 class="card-title">Descrição da Chamada (CTA)</h3>
                            <form id="form-cta-descricao" method="POST" class="d-flex flex-column h-100">
                                <input type="hidden" name="form_textos" value="1">
                                <input type="hidden" name="chave_texto" value="cta_descricao">
                                <div class="form-group mb-3">
                                    <label>Conteúdo Atual:</label>
                                    <textarea name="novo_conteudo" rows="3" class="form-control"><?= htmlspecialchars($admin_textos['cta_descricao'] ?? '') ?></textarea>
                                </div>
                                <button type="button" class="btn btn-atualizar mt-auto" onclick="openConfirmModal('form-cta-descricao')">Atualizar</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="confirmModal" class="modal fade" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">Confirmar Alterações</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <p>Tem certeza que deseja salvar as alterações?</p>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-success" id="confirmButton">Confirmar</button>
            </div>
        </div>
    </div>
</div>

<div id="toast" class="toast-container position-fixed bottom-0 end-0 p-3">
    <div id="liveToast" class="toast align-items-center text-white border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body"></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    let formIdToSubmit = '';

    const toggleSidebar = document.getElementById('toggleSidebar');
    const sidebar = document.getElementById('sidebar');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');
    const content = document.getElementById('content');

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
    
    document.addEventListener('DOMContentLoaded', () => {
        const msg = '<?= addslashes($msg) ?>';
        if (msg) {
            showToast(msg, msg.includes('✅'));
        }
    });

    function openConfirmModal(formId) {
        formIdToSubmit = formId;
        const confirmModal = new bootstrap.Modal(document.getElementById('confirmModal'));
        confirmModal.show();
    }
    
    document.getElementById('confirmButton').addEventListener('click', () => {
        if (formIdToSubmit) {
            document.getElementById(formIdToSubmit).submit();
        }
        const confirmModal = bootstrap.Modal.getInstance(document.getElementById('confirmModal'));
        confirmModal.hide();
    });
</script>

</body>
</html>