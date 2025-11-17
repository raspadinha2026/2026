<?php
session_start();
require 'db.php';
// Carrega as configurações do arquivo secrets.php
$config = require 'secrets.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT nome, saldo, codigo_convite FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['usuario_id']]);
$usuario = $stmt->fetch();

// Define a URL base para o link de convite a partir do secrets.php
$BASE_URL = $config['BASE_URL'] ?? 'https://exemplo.com.br';
$link_afiliado = "{$BASE_URL}?ref=" . $usuario['codigo_convite'];

// Busca o nome da logo do banco de dados, igual ao raspadinhas.php
$stmt_imgs = $pdo->query("SELECT nome, caminho_imagem FROM admin_imagens");
$admin_imagens = $stmt_imgs->fetchAll(PDO::FETCH_KEY_PAIR);
$logo = $admin_imagens['logo'] ?? 'logo.png';

// Carrega os novos links do secrets.php
$ATENDIMENTO_ONLINE_URL = $config['ATENDIMENTO_ONLINE_URL'] ?? 'https://t.me/';
$CANAL_OFICIAL_URL = $config['CANAL_OFICIAL_URL'] ?? 'https://t.me/';

?>

<!doctype html>
<html lang=pt-BR>
<head>
<meta charset=UTF-8>
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel=stylesheet>
<title>Perfil</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    :root {
        --primary-color: #f28907;
        --secondary-color: #121419;
        --dark-background: #0e1015;
        --card-bg: #1a1a21;
        --text-color-light: #fff;
        --text-color-dark: #0e1015;
        --shadow: 0 8px 15px rgba(0, 0, 0, 0.4);
        --radius: 20px;
        --transition: 0.3s ease;
    }
    body {
        font-family: 'Poppins', sans-serif;
        background-color: var(--dark-background);
        color: var(--text-color-light);
        margin: 0;
        padding: 0;
    }

    /* ------------------- Animação de Carregamento ------------------- */
    .loader-container {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: #0e1015; /* Cor de fundo do seu site */
        display: flex;
        justify-content: center;
        align-items: center;
        z-index: 9999; /* Garante que o loader fique por cima de tudo */
        transition: opacity 0.5s ease-in-out;
    }
    .loader {
        border: 8px solid #333;
        border-top: 8px solid #f28907; /* Cor da animação */
        border-radius: 50%;
        width: 45px;
        height: 45px;
        animation: spin 1s linear infinite;
    }
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    .loader-hidden {
        opacity: 0;
        pointer-events: none; /* Impede cliques no elemento invisível */
    }
    /* ------------------- Fim Animação de Carregamento ------------------- */
    
    .main-content {
        padding: 20px;
        max-width: 800px;
        margin: auto;
    }
    .header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 20px;
        background: var(--secondary-color);
        box-shadow: var(--shadow);
    }
    .header .logo img {
        height: 40px;
    }
    .profile-info-container {
        display: flex;
        align-items: center;
        background: var(--card-bg);
        border-radius: var(--radius);
        padding: 20px;
        margin-top: 20px;
        box-shadow: var(--shadow);
        gap: 20px;
        border: 1px solid #333;
    }
    .profile-info-container img {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        border: 3px solid var(--primary-color);
        object-fit: cover;
    }
    .profile-text {
        flex: 1;
        line-height: 1.5;
    }
    .profile-text .name {
        font-size: 20px;
        font-weight: 700;
        color: var(--text-color-light);
    }
    .profile-text .id {
        font-size: 14px;
        color: #ccc;
    }
    .profile-balance-section {
        display: flex;
        flex-direction: column;
        gap: 15px;
        margin-top: 20px;
    }
    .balance-card {
        background: var(--card-bg);
        border: 1px solid #333;
        border-radius: var(--radius);
        padding: 20px;
        text-align: center;
        box-shadow: var(--shadow);
    }
    .balance-card .title {
        font-size: 16px;
        color: #ccc;
        margin: 0 0 5px 0;
    }
    .balance-card .value {
        font-size: 28px;
        font-weight: 700;
        color: var(--primary-color);
    }
    .action-buttons {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
        margin-top: 15px;
    }
    .btn {
        padding: 15px;
        font-weight: 600;
        border-radius: 10px;
        border: none;
        cursor: pointer;
        text-align: center;
        text-decoration: none;
        transition: opacity var(--transition);
        font-size: 16px;
    }
    .btn-deposit {
        background-color: var(--primary-color);
        color: var(--text-color-dark);
    }
    .btn-deposit:hover {
        opacity: 0.9;
    }
    .btn-withdraw {
        background-color: #ff9100;
        color: var(--text-color-light);
    }
    .btn-withdraw:hover {
        opacity: 0.9;
    }
    .nav-panel {
        display: grid;
        grid-template-columns: 1fr;
        gap: 10px;
        margin-top: 30px;
    }
    .panel-item {
        background: var(--card-bg);
        border: 1px solid #333;
        border-radius: 10px;
        padding: 15px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        text-decoration: none;
        color: var(--text-color-light);
        transition: background-color var(--transition);
    }
    .panel-item:hover {
        background-color: #2a2d36;
    }
    .panel-item .icon {
        width: 30px;
        text-align: center;
        color: var(--primary-color);
    }
    .panel-item .text {
        flex-grow: 1;
        margin-left: 15px;
        font-weight: 600;
    }
    .panel-item .arrow {
        font-size: 18px;
        color: #ccc;
    }
    .link-afiliado-section {
        background: var(--card-bg);
        border: 1px solid #333;
        border-radius: 10px;
        padding: 20px;
        margin-top: 30px;
        text-align: center;
        box-shadow: var(--shadow);
    }
    .link-afiliado-section h3 {
        font-size: 16px;
        color: #ccc;
        margin: 0 0 10px 0;
    }
    .input-group {
        display: flex;
        gap: 10px;
        margin-top: 10px;
    }
    .input-group input {
        flex: 1;
        padding: 10px 15px;
        background: #2a2d36;
        color: var(--text-color-light);
        border: 1px solid #333;
        border-radius: 8px;
        font-size: 12px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .btn-copy {
        background-color: var(--primary-color);
        color: var(--text-color-dark);
        font-weight: 600;
        padding: 10px 15px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        transition: opacity var(--transition);
        font-size: 12px;
    }
    .btn-copy:hover {
        opacity: 0.8;
    }
    .copy-message {
        margin-top: 10px;
        font-size: 14px;
        color: var(--primary-color);
        display: none;
    }

    .tabbar {
        position: fixed;
        bottom: 0;
        left: 0;
        width: 100%;
        display: flex;
        justify-content: space-around;
        background-color: #1a1a21;
        box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.5);
        z-index: 100;
        padding: 10px 0;
    }
    .tabbar a {
        color: #aaa;
        text-decoration: none;
        text-align: center;
        font-size: 12px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 5px;
    }
    .tabbar a.active {
        color: var(--primary-color);
    }
    .tabbar a i {
        font-size: 20px;
        margin-bottom: 5px;
    }
    
    @media (min-width: 768px) {
        .tabbar {
            display: none;
        }
    }
</style>
</head>
<body>
<div class="loader-container" id="loader">
    <div class="loader"></div>
</div>

<div class="main-content">
    <div class="profile-info-container">
        <img src="https://i.pravatar.cc/100?u=<?= $usuario['nome'] ?>" alt="Avatar">
        <div class="profile-text">
            <div class="name"><?= htmlspecialchars($usuario['nome']) ?></div>
            <div class="id">ID: <?= $_SESSION['usuario_id'] ?></div>
        </div>
    </div>

    <div class="profile-balance-section">
        <div class="balance-card">
            <h3 class="title">Seu Saldo Disponível</h3>
            <p class="value">R$ <?= number_format($usuario['saldo'], 2, ',', '.') ?></p>
        </div>
        <div class="action-buttons">
            <a href="deposito" class="btn btn-deposit">Depositar</a>
            <a href="saque" class="btn btn-withdraw">Sacar</a>
        </div>
    </div>
    
    <div class="nav-panel">
        <a href="afiliado" class="panel-item">
            <i class="fas fa-user icon"></i>
            <span class="text">Painel do Afiliado</span>
            <span class="arrow">›</span>
        </a>
        <a href="<?= $ATENDIMENTO_ONLINE_URL ?>" target="_blank" class="panel-item">
            <i class="fas fa-headset icon"></i>
            <span class="text">Atendimento online</span>
            <span class="arrow">›</span>
        </a>
        <a href="<?= $CANAL_OFICIAL_URL ?>" target="_blank" class="panel-item">
            <i class="fas fa-bullhorn icon"></i>
            <span class="text">Canal Oficial</span>
            <span class="arrow">›</span>
        </a>
        <a href="logout.php" class="panel-item">
            <i class="fas fa-sign-out-alt icon"></i>
            <span class="text">Sair da conta</span>
            <span class="arrow">›</span>
        </a>
    </div>

    <div class="link-afiliado-section">
        <h3>💰 Convide amigos e Receba prêmios</h3>
        <div class="input-group">
            <input id="linkAfiliado" type="text" value="<?= htmlspecialchars($link_afiliado) ?>" readonly>
            <button class="btn-copy" onclick="copiarLink()">Copiar</button>
        </div>
        <div id="msgCopiado" class="copy-message">Link copiado com sucesso!</div>
    </div>
</div>

<div style="height: 90px;"></div>

<?php include 'tabbar.php'; ?>

<script>
    function copiarLink() {
        const input = document.getElementById("linkAfiliado");
        input.select();
        document.execCommand("copy");
        const msgCopiado = document.getElementById("msgCopiado");
        msgCopiado.style.display = "block";
        setTimeout(() => {
            msgCopiado.style.display = "none";
        }, 2000);
    }

    // Script para o loader
    window.addEventListener('load', function() {
        const loader = document.getElementById('loader');
        loader.classList.add('loader-hidden');
    });
</script>
</body>
</html>