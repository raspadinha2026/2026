<?php
session_start();
require 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT saldo FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['usuario_id']]);
$usuario = $stmt->fetch();
$saldo = $usuario['saldo'];

$config = $pdo->query("SELECT min_saque, max_saque FROM configuracoes LIMIT 1")->fetch();
$min_saque = floatval($config['min_saque'] ?? 1);
$max_saque = floatval($config['max_saque'] ?? 1000);

$stmtSaques = $pdo->prepare("SELECT valor, chave_pix, tipo_chave, status, data FROM saques WHERE usuario_id = ? ORDER BY data DESC");
$stmtSaques->execute([$_SESSION['usuario_id']]);
$saques = $stmtSaques->fetchAll(PDO::FETCH_ASSOC);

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
    <title>Sacar</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/Kt7nQe9P.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta name="format-detection" content="telephone=no,email=no,address=no">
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

        /* ------------------- Animação de Carregamento ------------------- */
        .loader-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: var(--dark-background);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            transition: opacity 0.5s ease-in-out;
        }
        .loader {
            border: 8px solid #333;
            border-top: 8px solid var(--primary-color);
            border-radius: 50%;
            width: 60px;
            height: 60px;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .loader-hidden {
            opacity: 0;
            pointer-events: none;
        }
        /* ------------------- Fim Animação de Carregamento ------------------- */

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--dark-background);
            color: var(--text-color-light);
            margin: 0;
            padding-bottom: 90px;
        }
        
        .main-content {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }

        .header-sacar {
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            margin-bottom: 20px;
        }

        .back-btn {
            position: absolute;
            left: 0;
            color: var(--text-color-light);
            font-size: 24px;
            text-decoration: none;
            transition: color var(--transition);
        }
        .back-btn:hover {
            color: var(--primary-color);
        }

        .container {
            padding: 30px;
            background: var(--secondary-color);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            margin-bottom: 20px;
        }

        .title {
            text-align: center;
            font-size: 24px;
            font-weight: 700;
            margin: 0;
        }

        .tab {
            text-align: center;
            font-size: 16px;
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 20px;
        }
        
        .input-group {
            margin-bottom: 15px;
        }

        .input-box {
            background: #1e1f29;
            border: 1px solid #333;
            padding: 15px;
            border-radius: 12px;
            color: var(--text-color-light);
            width: 100%;
            font-size: 16px;
            box-sizing: border-box;
            transition: border-color var(--transition), box-shadow var(--transition);
        }
        .input-box::placeholder {
            color: #aaa;
        }
        .input-box:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 8px var(--primary-color);
        }
        
        .subtitle {
            text-align: left;
            font-size: 14px;
            color: #ccc;
            margin-top: -10px;
            margin-bottom: 20px;
        }

        .subtitle-orange {
            color: var(--primary-color);
            font-weight: 600;
            text-align: left;
            margin-bottom: 20px;
            font-size: 16px;
        }
        
        .generate-btn {
            background-color: var(--primary-color);
            color: var(--text-color-dark);
            border: none;
            padding: 18px;
            font-size: 18px;
            border-radius: 12px;
            width: 100%;
            cursor: pointer;
            font-weight: bold;
            transition: background-color var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .generate-btn:hover {
            background-color: #d47b0a;
        }

        /* ------------------- Histórico ------------------- */
        .historico-section {
            margin-top: 40px;
        }

        .historico-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            padding: 20px;
            background: #1e1f29;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            transition: background-color var(--transition);
        }
        .historico-header h3 {
            margin: 0;
        }
        .historico-header:hover {
            background: #2a2d36;
        }
        .historico-header .icon {
            transition: transform var(--transition);
        }
        .historico-header.collapsed .icon {
            transform: rotate(-90deg);
        }
        .historico-content {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.5s ease-in-out;
            margin-top: 20px;
            background: var(--secondary-color);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 0 20px;
        }
        .historico-content.show {
            max-height: 1000px;
            padding: 20px;
        }

        .saque-card {
            background: var(--card-bg);
            border: 1px solid #333;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 15px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.3);
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .saque-card:last-child {
            margin-bottom: 0;
        }
        .saque-card strong {
            color: var(--primary-color);
            font-weight: 700;
        }
        .saque-card .status {
            font-weight: 700;
        }
        .saque-card .status.aprovado {
            color: var(--primary-color);
        }
        .saque-card .status.pendente {
            color: #ff9100;
        }
        .saque-card .status.recusado {
            color: #e74c3c;
        }
        .no-saques {
            text-align: center;
            color: #ccc;
            padding: 20px;
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 10000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.6);
            backdrop-filter: blur(2px);
            justify-content: center;
            align-items: center;
        }
        .modal.show {
            display: flex;
        }
        .modal-content {
            background-color: #1e1f29;
            padding: 30px;
            border-radius: 12px;
            width: 90%;
            max-width: 350px;
            text-align: center;
            box-shadow: var(--shadow);
        }
        .modal-buttons {
            display: flex;
            justify-content: space-around;
            margin-top: 20px;
            gap: 10px;
        }
        .modal-buttons button {
            flex: 1;
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color var(--transition);
        }
        #confirmar-saque-btn { 
            background-color: var(--primary-color); 
            color: var(--text-color-dark); 
        }
        #confirmar-saque-btn:hover {
            background-color: #d47b0a;
        }
        #cancelar-btn { 
            background-color: #555; 
            color: white; 
        }
        #cancelar-btn:hover {
            background-color: #666;
        }
    </style>
</head>
<body>
    <div class="loader-container" id="loader">
        <div class="loader"></div>
    </div>

    <div class="main-content">
        <div class="header-sacar">
            <a href="perfil.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
            <div class="title">SACAR</div>
        </div>

        <div class="container">
            <div class="tab">PIX</div>
            <form id="formSaque">
                <div class="subtitle-orange">Saldo disponível: R$ <?= number_format($saldo, 2, ',', '.') ?></div>
                <div class="input-group">
                    <input
                        type="number"
                        name="valor"
                        id="valor"
                        class="input-box"
                        placeholder="Digite o valor"
                        min="<?= $min_saque ?>"
                        max="<?= $max_saque ?>"
                        required
                    >
                </div>
                <div class="subtitle">Valor mínimo: R$ <?= number_format($min_saque, 2, ',', '.') ?> | Valor máximo: R$ <?= number_format($max_saque, 2, ',', '.') ?></div>
                <div class="input-group">
                    <input type="text" name="nome" placeholder="Nome completo" class="input-box" required>
                </div>
                <div class="input-group">
                    <input type="text" name="cpf_cnpj" placeholder="CPF ou CNPJ" class="input-box" required>
                </div>
                <div class="input-group">
                    <select name="tipo_chave" class="input-box" required>
                        <option value="">Selecione o tipo de chave</option>
                        <option value="CPF">CPF</option>
                        <option value="CNPJ">CNPJ</option>
                        <option value="EMAIL">Email</option>
                        <option value="PHONE">Telefone</option>
                        <option value="RANDOM">Chave Aleatória</option>
                    </select>
                </div>
                <div class="input-group">
                    <input type="text" name="chave_pix" placeholder="Digite a chave Pix" class="input-box" required>
                </div>
                <button type="submit" class="generate-btn" id="btn-saque">Solicitar Saque</button>
            </form>
            <div id="mensagem" style="text-align:center; margin-top: 15px;"></div>
        </div>

        <div class="historico-section">
            <div class="historico-header" onclick="toggleHistorico()">
                <h3>Histórico de Saques</h3>
                <i class="fas fa-chevron-down icon"></i>
            </div>
            <div class="historico-content" id="historico-content">
                <?php if (count($saques) === 0): ?>
                    <div class="no-saques">Nenhum saque solicitado ainda.</div>
                <?php else: ?>
                    <?php foreach ($saques as $s): ?>
                        <div class="saque-card">
                            <div><strong>Valor:</strong> R$ <?= number_format($s['valor'], 2, ',', '.') ?></div>
                            <div><strong>Chave Pix:</strong> <span style="user-select: text; pointer-events: none;"><?= htmlspecialchars($s['chave_pix']) ?></span> (<?= $s['tipo_chave'] ?>)</div>
                            <div>
                                <strong>Status:</strong>
                                <?php
                                    $corStatus = match($s['status']) {
                                        'aprovado' => '#f28907',
                                        'pendente' => '#ff9100',
                                        'recusado' => '#e74c3c',
                                        default => '#aaa'
                                    };
                                    $textoStatus = ucfirst($s['status']);
                                ?>
                                <span class="status" style="color: <?= $corStatus ?>;"><?= $textoStatus ?></span>
                            </div>
                            <?php
                                $dataUtc = new DateTime($s['data'], new DateTimeZone('UTC'));
                                $dataUtc->setTimezone(new DateTimeZone('America/Sao_Paulo'));
                            ?>
                            <div><strong>Data:</strong> <?= $dataUtc->format('d/m/Y H:i') ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div style="height: 62px;"></div>

    <div id="confirmacaoModal" class="modal">
        <div class="modal-content">
            <h3>Confirmação de Saque</h3>
            <p>Você está prestes a solicitar um saque de:</p>
            <p><strong>Valor:</strong> <span id="modal-valor"></span></p>
            <p><strong>Nome:</strong> <span id="modal-nome"></span></p>
            <p><strong>CPF/CNPJ:</strong> <span id="modal-cpf-cnpj"></span></p>
            <p><strong>Chave Pix:</strong> <span id="modal-chave-pix"></span> (<span id="modal-tipo-chave"></span>)</p>
            <div class="modal-buttons">
                <button id="cancelar-btn">Cancelar</button>
                <button id="confirmar-saque-btn">Confirmar</button>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>
    <script>
        $(document).ready(function(){
            $('input[name="cpf_cnpj"]').mask('000.000.000-00', {
                onKeyPress: function(cpf_cnpj, e, field, options) {
                    var masks = ['000.000.000-00', '00.000.000/0000-00'];
                    var mask = (cpf_cnpj.length > 14) ? masks[1] : masks[0];
                    $('input[name="cpf_cnpj"]').mask(mask, options);
                }
            });
        });
    </script>
    
    <script>
    window.addEventListener('load', function() {
        const loader = document.getElementById('loader');
        if (loader) {
            loader.classList.add('loader-hidden');
        }
    });

    function toggleHistorico() {
        const content = document.getElementById('historico-content');
        const header = document.querySelector('.historico-header');
        content.classList.toggle('show');
        header.classList.toggle('collapsed');
    }

    document.getElementById('formSaque').addEventListener('submit', function(e) {
        e.preventDefault();

        // Pega os dados do formulário para exibir no modal
        const valor = document.getElementById('valor').value;
        const nome = document.querySelector('input[name="nome"]').value;
        const cpf_cnpj = document.querySelector('input[name="cpf_cnpj"]').value;
        const tipo_chave = document.querySelector('select[name="tipo_chave"]').value;
        const chave_pix = document.querySelector('input[name="chave_pix"]').value;

        // Preenche o modal
        document.getElementById('modal-valor').textContent = `R$ ${parseFloat(valor).toFixed(2).replace('.', ',')}`;
        document.getElementById('modal-nome').textContent = nome;
        document.getElementById('modal-cpf-cnpj').textContent = cpf_cnpj;
        document.getElementById('modal-tipo-chave').textContent = tipo_chave;
        document.getElementById('modal-chave-pix').textContent = chave_pix;

        // Mostra o modal
        document.getElementById('confirmacaoModal').classList.add('show');
    });

    document.getElementById('cancelar-btn').addEventListener('click', function() {
        document.getElementById('confirmacaoModal').classList.remove('show');
    });

    document.getElementById('confirmar-saque-btn').addEventListener('click', function() {
        document.getElementById('confirmacaoModal').classList.remove('show');

        const form = document.getElementById('formSaque');
        const submitBtn = document.getElementById('btn-saque');
        const originalText = submitBtn.innerHTML;
        const spinner = '<i class="fas fa-spinner fa-spin"></i>';

        submitBtn.disabled = true;
        submitBtn.innerHTML = `${spinner} Processando...`;

        const formData = new FormData(form);

        fetch('processar_saque.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            const msgDiv = document.getElementById('mensagem');
            msgDiv.textContent = data.mensagem;
            msgDiv.style.color = data.status === 'sucesso' ? '#f28907' : 'red';
            
            setTimeout(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }, 1000);
            
            if (data.status === 'sucesso') {
                window.location.reload();
            }
        })
        .catch(() => {
            const msgDiv = document.getElementById('mensagem');
            msgDiv.textContent = 'Erro ao solicitar saque. Tente novamente.';
            msgDiv.style.color = 'red';

            setTimeout(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }, 1000);
        });
    });
    </script>
</body>
</html>