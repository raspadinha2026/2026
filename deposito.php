<?php
session_start();
require 'db.php';
$config = $pdo->query("SELECT min_deposito, max_deposito FROM configuracoes LIMIT 1")->fetch();
$min = floatval($config['min_deposito']);
$max = floatval($config['max_deposito']);

if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

$usuarioId = $_SESSION['usuario_id'];
$stmt = $pdo->prepare("SELECT valor, status, criado_em FROM transacoes_pix WHERE usuario_id = ? ORDER BY criado_em DESC");
$stmt->execute([$usuarioId]);
$transacoes = $stmt->fetchAll(PDO::FETCH_ASSOC);
$jsonFile = __DIR__ . '/imagens_menu.json';
$imagens = file_exists($jsonFile) ? json_decode(file_get_contents($jsonFile), true) : [];
$banner1 = isset($imagens['banner1']) ? $imagens['banner1'] : 'banner.webp';
$banner2 = isset($imagens['banner2']) ? $imagens['banner2'] : 'banner2.png';
$dadosJson = file_exists('imagens_menu.json') ? json_decode(file_get_contents('imagens_menu.json'), true) : [];
$logo = isset($dadosJson['logo']) ? $dadosJson['logo'] : 'logo.png';
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Depositar</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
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

        /* Estilo para remover o destaque de clique em dispositivos móveis */
        * {
            -webkit-tap-highlight-color: transparent;
            -webkit-touch-callout: none;
        }

        .main-content {
            padding: 20px;
            max-width: 600px;
            margin: auto;
        }

        .header-title {
            text-align: center;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 25px;
            border-bottom: 2px solid #2a2d36;
            padding-bottom: 15px;
        }

        .deposit-container {
            background: var(--secondary-color);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 30px;
            margin-bottom: 30px;
        }

        .deposit-container .tab {
            text-align: center;
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 25px;
            color: var(--primary-color);
        }

        .input-box {
            display: block;
            width: 100%;
            padding: 15px;
            background: #2a2d36;
            color: var(--text-color-light);
            border: 1px solid #333;
            border-radius: 10px;
            font-size: 18px;
            text-align: center;
            box-sizing: border-box;
            margin-bottom: 10px;
            transition: border-color var(--transition), box-shadow var(--transition);
        }
        .input-box:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 8px var(--primary-color);
        }

        .subtitle {
            text-align: center;
            color: #ccc;
            font-size: 14px;
            margin-bottom: 20px;
        }

        .quick-buttons {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
        }
        .quick-buttons button {
            background-color: #2a2d36;
            color: var(--text-color-light);
            font-weight: 600;
            padding: 12px 0;
            border: 1px solid #333;
            border-radius: 10px;
            cursor: pointer;
            transition: var(--transition);
        }
        .quick-buttons button:hover, .quick-buttons button.active {
            background-color: var(--primary-color);
            color: var(--text-color-dark);
            border-color: var(--primary-color);
        }

        .generate-btn {
            background-color: var(--primary-color);
            color: var(--text-color-dark);
            font-weight: 700;
            padding: 15px 0;
            border-radius: 10px;
            border: none;
            cursor: pointer;
            width: 100%;
            margin-top: 20px;
            transition: background-color var(--transition);
        }
        .generate-btn:hover {
            background-color: #d47b0a;
        }

        .historico-section {
            margin-top: 40px;
        }
        .historico-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            padding: 15px 20px;
            background: #1e1f29;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            transition: background-color var(--transition);
        }
        .historico-header:hover {
            background: #2a2d36;
        }
        .historico-header h3 {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
        }
        .historico-header .icon {
            transition: transform var(--transition);
            font-size: 18px;
        }
        .historico-header.collapsed .icon {
            transform: rotate(-90deg);
        }
        .historico-content {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.5s ease-in-out;
            margin-top: 15px;
            background: #1e1f29;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 0 20px;
        }
        .historico-content.show {
            max-height: 1000px;
            padding: 20px;
        }
        .transacao-card {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #2a2d36;
        }
        .transacao-card:last-child {
            border-bottom: none;
        }
        .transacao-card .valor {
            font-weight: 600;
            color: var(--primary-color);
        }
        .transacao-card .status {
            font-weight: 700;
        }
        .transacao-card .status.aprovado {
            color: var(--primary-color);
        }
        .transacao-card .status.pendente {
            color: #ff4d4d;
        }
        .transacao-card .data {
            font-size: 12px;
            color: #aaa;
        }
        .no-transactions {
            text-align: center;
            color: #aaa;
            padding: 15px 0;
        }
    </style>
</head>
<body>

    <div class="loader-container" id="loader">
        <div class="loader"></div>
    </div>

    <div class="main-content">
        <div class="header-title">DEPOSITAR</div>
        <div class="deposit-container">
            <div class="tab">PIX</div>
            <form method="POST" action="gerar_pix" onsubmit="handleFormSubmit(event)">
                <input type="number" name="valor" id="valor" class="input-box" value="<?= $min ?>" min="<?= $min ?>" max="<?= $max ?>" step="1" required>
                <div class="subtitle">Mínimo R$ <?= number_format($min, 2, ',', '.') ?> | Máximo: R$ <?= number_format($max, 2, ',', '.') ?></div>
                <div class="quick-buttons">
                    <?php
                    $valores = [20, 30, 50, 100, 150, 200];
                    foreach ($valores as $v) {
                        echo "<button type='button' onclick='setValor(this, $v)'>R$ {$v}</button>";
                    }
                    ?>
                </div>
                <button type="submit" class="generate-btn" id="generate-btn">Gerar PIX</button>
            </form>
        </div>
        
        <div class="historico-section">
            <div class="historico-header" onclick="toggleHistorico()">
                <h3>Histórico de Depósitos</h3>
                <i class="fas fa-chevron-down icon"></i>
            </div>
            <div class="historico-content" id="historico-content">
                <?php if (count($transacoes) === 0): ?>
                    <p class="no-transactions">Nenhuma transação encontrada.</p>
                <?php else: ?>
                    <?php foreach ($transacoes as $t): ?>
                        <div class="transacao-card">
                            <div>
                                <span class="valor">R$ <?= number_format($t['valor'], 2, ',', '.') ?></span><br>
                                <span class="data">
                                    <?php
                                        $dataUtc = new DateTime($t['criado_em'], new DateTimeZone('UTC'));
                                        $dataUtc->setTimezone(new DateTimeZone('America/Sao_Paulo'));
                                        echo $dataUtc->format('d/m/Y H:i');
                                    ?>
                                </span>
                            </div>
                            <div>
                                <span class="status <?= $t['status'] === 'aprovado' ? 'aprovado' : 'pendente' ?>">
                                    <?= $t['status'] === 'aprovado' ? 'Pago' : 'Pendente' ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div style="height: 62px;"></div>

    <?php include 'tabbar.php'; ?>

    <script>
        function setValor(element, v) {
            document.getElementById('valor').value = v;
            document.querySelectorAll('.quick-buttons button').forEach(button => {
                button.classList.remove('active');
            });
            element.classList.add('active');
        }

        function handleFormSubmit(event) {
            event.preventDefault();
            const form = event.target;
            const submitBtn = document.getElementById('generate-btn');
            const originalText = submitBtn.innerHTML;

            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Gerando...';

            setTimeout(() => {
                submitBtn.innerHTML = 'Redirecionando...';
                setTimeout(() => {
                    form.submit();
                }, 500);
            }, 2000);
        }
        
        function toggleHistorico() {
            const content = document.getElementById('historico-content');
            const header = document.querySelector('.historico-header');
            content.classList.toggle('show');
            header.classList.toggle('collapsed');
        }

        // Script para o loader
        window.addEventListener('load', function() {
            const loader = document.getElementById('loader');
            loader.classList.add('loader-hidden');
        });
    </script>
</body>
</html>