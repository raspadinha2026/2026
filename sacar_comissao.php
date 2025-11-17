<?php
session_start();
require 'db.php';

// Função para logar no arquivo
function logToFile($message) {
    $file = 'saquecomissao.log';
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($file, "[$timestamp] $message\n", FILE_APPEND);
}

// Loga o acesso à página
if (!isset($_SESSION['usuario_id'])) {
    logToFile("Acesso negado: Tentativa de acesso sem login.");
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['usuario_id'];

logToFile("Usuário ID $userId acessou a página de saque de comissão.");

$stmt = $pdo->prepare("SELECT comissao FROM usuarios WHERE id = ?");
$stmt->execute([$userId]);
$usuario = $stmt->fetch();
$comissao = $usuario['comissao'];

$config = $pdo->query("SELECT min_saque_comissao, max_saque_comissao FROM configuracoes LIMIT 1")->fetch();

$min_saque_comissao = floatval($config['min_saque_comissao'] ?? 10);
$max_saque_comissao = floatval($config['max_saque_comissao'] ?? 1000);

// Verifica se a comissão disponível é suficiente para o saque mínimo
if ($comissao < $min_saque_comissao) {
    logToFile("Usuário ID $userId: Comissão (R$" . number_format($comissao, 2) . ") é menor que o valor mínimo de saque (R$" . number_format($min_saque_comissao, 2) . ").");
}

// Buscar histórico de saques do usuário
$stmt_historico = $pdo->prepare("SELECT * FROM saques WHERE usuario_id = ? AND tipo = 'comissao' ORDER BY data DESC LIMIT 10");
$stmt_historico->execute([$userId]);
$historico_saques = $stmt_historico->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Saque Comissão</title>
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
            margin: 0;
            font-family: 'Poppins', sans-serif;
            background-color: var(--dark-background);
            color: var(--text-color-light);
            padding-bottom: 20px;
        }

        .main-content {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }

        .header-saque-comissao {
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

        .saldo-disponivel {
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

        .generate-btn:disabled {
            background-color: #555;
            color: #aaa;
            cursor: not-allowed;
            opacity: 0.8;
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
            font-size: 18px;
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
        .status-aprovado {
            color: var(--primary-color);
        }
        .status-pendente {
            color: #ff9100;
        }
        .status-recusado {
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
        <div class="header-saque-comissao">
            <a href="afiliado.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
            <div class="title">SACAR COMISSÃO</div>
        </div>

        <div class="container">
            <div class="tab">PIX</div>
            <form id="formSaqueComissao">
                <div class="saldo-disponivel">Comissão disponível: R$ <?= number_format($comissao, 2, ',', '.') ?></div>

                <div class="input-group">
                    <input
                        type="number"
                        name="valor"
                        id="valor"
                        class="input-box"
                        placeholder="Digite o valor do saque"
                        value="<?= $comissao >= $min_saque_comissao ? number_format($comissao, 2, '.', '') : '' ?>"
                        min="<?= $min_saque_comissao ?>"
                        max="<?= min($comissao, $max_saque_comissao) ?>"
                        step="0.01"
                        required
                    >
                </div>
                <div class="subtitle">Valor mínimo de saque: R$ <?= number_format($min_saque_comissao, 2, ',', '.') ?></div>

                <div class="input-group">
                    <input type="text" name="chave_pix" id="chave_pix" placeholder="Chave Pix (email, CPF ou telefone)" class="input-box" required>
                </div>

                <button type="submit" class="generate-btn" id="btn-saque-comissao" <?= $comissao < $min_saque_comissao ? 'disabled' : '' ?>>
                    Solicitar Saque
                </button>
            </form>

            <div id="mensagem" style="text-align:center; margin-top: 15px;"></div>
        </div>
        
        <div class="historico-section">
            <div class="historico-header" onclick="toggleHistorico()">
                <h3>Histórico de Saques</h3>
                <i class="fas fa-chevron-down icon" id="historico-toggle-icon"></i>
            </div>
            <div class="historico-content" id="historico-content">
                <?php if (empty($historico_saques)): ?>
                    <div class="no-saques">Nenhum saque de comissão registrado.</div>
                <?php else: ?>
                    <?php foreach ($historico_saques as $saque): ?>
                        <div class="saque-card">
                            <div><strong>Valor:</strong> R$ <?= number_format($saque['valor'], 2, ',', '.') ?></div>
                            <div><strong>Chave Pix:</strong> <?= htmlspecialchars($saque['chave_pix']) ?></div>
                            <div><strong>Data:</strong> <?= date('d/m/Y H:i', strtotime($saque['data'])) ?></div>
                            <div>
                                <strong>Status:</strong>
                                <?php
                                    $statusClass = strtolower(str_replace(' ', '_', $saque['status']));
                                ?>
                                <span class="status <?= $statusClass ?>">
                                    <?= ucfirst(str_replace('_', ' ', $saque['status'])) ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div id="confirmacaoModal" class="modal">
        <div class="modal-content">
            <h3>Confirmação de Saque</h3>
            <p>Você está prestes a solicitar um saque de:</p>
            <p><strong>Valor:</strong> <span id="modal-valor"></span></p>
            <p><strong>Chave Pix:</strong> <span id="modal-chave"></span></p>
            <div class="modal-buttons">
                <button id="cancelar-btn">Cancelar</button>
                <button id="confirmar-saque-btn">Confirmar</button>
            </div>
        </div>
    </div>

    <script>
    // Script para esconder a tela de carregamento quando a página estiver pronta
    window.addEventListener('load', function() {
        const loader = document.getElementById('loader');
        loader.classList.add('loader-hidden');
    });

    // Lógica para o Modal de Confirmação
    const form = document.getElementById('formSaqueComissao');
    const modal = document.getElementById('confirmacaoModal');
    const valorInput = document.getElementById('valor');
    const chavePixInput = document.getElementById('chave_pix');
    const modalValor = document.getElementById('modal-valor');
    const modalChave = document.getElementById('modal-chave');
    const confirmarBtn = document.getElementById('confirmar-saque-btn');
    const cancelarBtn = document.getElementById('cancelar-btn');
    const submitBtn = document.getElementById('btn-saque-comissao');

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Formatar o valor para a exibição no modal
        const valorFormatado = parseFloat(valorInput.value).toFixed(2).replace('.', ',');
        
        if (form.checkValidity()) {
            modalValor.textContent = `R$ ${valorFormatado}`;
            modalChave.textContent = chavePixInput.value;
            modal.classList.add('show');
        }
    });

    cancelarBtn.addEventListener('click', () => {
        modal.classList.remove('show');
    });

    confirmarBtn.addEventListener('click', () => {
        modal.classList.remove('show');
        
        const originalText = submitBtn.innerHTML;
        const spinner = '<i class="fas fa-spinner fa-spin"></i>';

        submitBtn.disabled = true;
        submitBtn.innerHTML = `${spinner} Processando...`;

        const formData = new FormData(form);

        fetch('processar_saque_comissao.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            const msgDiv = document.getElementById('mensagem');
            msgDiv.textContent = data.mensagem;
            msgDiv.style.color = data.status === 'sucesso' ? 'var(--primary-color)' : '#e74c3c';

            console.log("Resposta do servidor:", data);

            setTimeout(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
                if (data.status === 'sucesso') {
                    // Recarrega a página para atualizar o saldo e o histórico
                    window.location.reload();
                }
            }, 2000);
        })
        .catch(error => {
            console.error("Erro na requisição:", error);
            const msgDiv = document.getElementById('mensagem');
            msgDiv.textContent = 'Erro ao solicitar saque. Tente novamente.';
            msgDiv.style.color = '#e74c3c';
            
            setTimeout(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }, 2000);
        });
    });

    // Lógica para mostrar/ocultar o histórico
    function toggleHistorico() {
        const historicoContent = document.getElementById('historico-content');
        const historicoHeader = document.querySelector('.historico-header');
        historicoContent.classList.toggle('show');
        historicoHeader.classList.toggle('collapsed');
    }
    </script>
</body>
</html>