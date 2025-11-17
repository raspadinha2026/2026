<?php
session_start();

// Carrega as credenciais e configurações do secrets.php
$config = require 'secrets.php';

require 'db.php';

// Inicia o log de depósito
file_put_contents("log_deposito.txt", date('[Y-m-d H:i:s] ') . "Iniciando geração de PIX para usuario_id: " . ($_SESSION['usuario_id'] ?? 'N/A') . PHP_EOL, FILE_APPEND);

if (!isset($_SESSION['usuario_id'])) {
header('Location: index.php');
exit;
}

$usuario_id = $_SESSION['usuario_id'];
$valor_post = floatval($_POST['valor'] ?? 0);

$stmt = $pdo->query("SELECT min_deposito, max_deposito FROM configuracoes LIMIT 1");
$config_deposito = $stmt->fetch(PDO::FETCH_ASSOC); // Renomeei para evitar conflito com a variável $config
$min_deposito = floatval($config_deposito['min_deposito']);
$max_deposito = floatval($config_deposito['max_deposito']);

if ($valor_post < $min_deposito || $valor_post > $max_deposito) {
echo "⚠️ Valor inválido! O valor deve ser entre R$ " . number_format($min_deposito, 2, ',', '.') . " e R$ " . number_format($max_deposito, 2, ',', '.') . ".";
file_put_contents("log_deposito.txt", date('[Y-m-d H:i:s] ') . "Erro: Valor de depósito inválido." . PHP_EOL, FILE_APPEND);
exit;
}

$PIX_SESSION_KEY = 'pix_gerado_' . $usuario_id;
$tempo_expiracao = 60 * 5; // 5 minutos em segundos

$pix_dados = $_SESSION[$PIX_SESSION_KEY] ?? null;

if ($pix_dados && (time() - $pix_dados['timestamp'] < $tempo_expiracao) && $pix_dados['valor'] == $valor_post) {
$valor = $pix_dados['valor'];
$external_id = $pix_dados['external_id'];
$qrcode = $pix_dados['qrcode'];
$expira_em = $pix_dados['timestamp'] + $tempo_expiracao;
file_put_contents("log_deposito.txt", date('[Y-m-d H:i:s] ') . "Reutilizando PIX da sessão para external_id: " . $external_id . PHP_EOL, FILE_APPEND);
} else {
$valor = $valor_post;

// ===== DADOS SILVERPAY PUXADOS DO SECRETS.PHP =====
$CLIENT_ID = $config['SILVERPAY_CLIENT_ID'];
$CLIENT_SECRET = $config['SILVERPAY_CLIENT_SECRET'];
$CALLBACK_URL = $config['SILVERPAY_POSTBACK_URL'];

// Gera um external_id único para sua referência interna.
// A SilverPay.io não exige um ID interno, então usaremos o transactionId retornado.
// O external_id interno será mantido para consistência com o código original
// mas o `transactionId` da SilverPay é o que será usado para o status.
$external_id_interno = md5(uniqid("user{$usuario_id}_", true));

// CPF de exemplo válido para testes
function gerarCpfValido() {
$n = rand(100000000, 999999999);
$n = str_pad($n, 9, '0', STR_PAD_LEFT);
$d1 = 0;
for ($i = 0; $i < 9; $i++) {
$d1 += (int) $n[$i] * (10 - $i);
}
$d1 = 11 - ($d1 % 11);
if ($d1 >= 10) $d1 = 0;
$d2 = 0;
for ($i = 0; $i < 9; $i++) {
$d2 += (int) $n[$i] * (11 - $i);
}
$d2 += $d1 * 2;
$d2 = 11 - ($d2 % 11);
if ($d2 >= 10) $d2 = 0;
return $n . $d1 . $d2;
}

$cpf = gerarCpfValido();

$payload = [
'client_id' => $CLIENT_ID,
'client_secret' => $CLIENT_SECRET,
'valor' => $valor,
'nome' => "Usuário $usuario_id",
'cpf' => $cpf,
'descricao' => 'Depósito na plataforma',
'urlnoty' => $CALLBACK_URL
];

file_put_contents("log_deposito.txt", date('[Y-m-d H:i:s] ') . "Payload para API: " . json_encode($payload) . PHP_EOL, FILE_APPEND);

$ch = curl_init();
curl_setopt_array($ch, [
CURLOPT_URL => 'https://silverpay.io/v3/pix/qrcode',
CURLOPT_RETURNTRANSFER => true,
CURLOPT_POST => true,
CURLOPT_POSTFIELDS => http_build_query($payload),
CURLOPT_HTTPHEADER => [
'Content-Type: application/x-www-form-urlencoded'
]
]);
$response = curl_exec($ch);
curl_close($ch);
$resposta = json_decode($response, true);

file_put_contents("log_deposito.txt", date('[Y-m-d H:i:s] ') . "Resposta da API: " . $response . PHP_EOL, FILE_APPEND);

if (!isset($resposta['qrcode']) || !isset($resposta['transactionId'])) {
echo "❌ Erro ao gerar QR Code PIX SilverPay.";
print_r($resposta);
file_put_contents("log_deposito.txt", date('[Y-m-d H:i:s] ') . "Erro: QR Code ou transactionId não encontrados na resposta da API." . PHP_EOL, FILE_APPEND);
exit;
}

$qrcode = $resposta['qrcode'];
// IMPORTANTE: A SilverPay.io retorna o 'transactionId', que é o identificador único da transação.
$external_id = $resposta['transactionId']; // Usamos o transactionId como external_id para rastrear o status
$transaction_id = $resposta['transactionId']; 
$expira_em = time() + $tempo_expiracao;

$stmt = $pdo->prepare("INSERT INTO transacoes_pix (usuario_id, valor, external_id, transaction_id, status, criado_em) VALUES (?, ?, ?, ?, 'pendente', NOW())");
$stmt->execute([$usuario_id, $valor, $external_id, $transaction_id]);

file_put_contents("log_deposito.txt", date('[Y-m-d H:i:s] ') . "Transação salva no BD. external_id: " . $external_id . ", transaction_id: " . $transaction_id . PHP_EOL, FILE_APPEND);

$_SESSION[$PIX_SESSION_KEY] = [
'valor' => $valor,
'external_id' => $external_id,
'qrcode' => $qrcode,
'timestamp' => time()
];
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<title>PIX Gerado</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
:root {
--primary-color: #f28907;
--secondary-color: #121419;
--dark-background: #0e1015;
--card-background: #1e1f29;
--text-color: #fff;
--subtle-text-color: #ccc;
}

body {
font-family: 'Poppins', sans-serif;
background-color: var(--dark-background);
color: var(--text-color);
margin: 0;
padding: 0;
display: flex;
justify-content: center;
align-items: center;
min-height: 100vh;
}

.main-content {
max-width: 600px;
width: 100%;
margin: 0 auto;
padding: 20px;
}

.header-deposito {
display: flex;
align-items: center;
justify-content: center;
position: relative;
margin-bottom: 20px;
}

.back-btn {
position: absolute;
left: 0;
color: var(--text-color);
font-size: 24px;
text-decoration: none;
}

.container {
background: var(--secondary-color);
border-radius: 12px;
box-shadow: 0 0 20px rgba(0, 0, 0, 0.4);
padding: 30px;
text-align: center;
}

.title {
font-size: 24px;
font-weight: 700;
margin-bottom: 10px;
}

.subtitle {
font-size: 16px;
color: var(--subtle-text-color);
margin-bottom: 20px;
}

.timer {
font-size: 18px;
font-weight: 600;
color: var(--primary-color);
margin-bottom: 20px;
}

.qrcode {
background: var(--text-color);
padding: 10px;
border-radius: 8px;
display: inline-block;
margin-bottom: 20px;
}

.qrcode img {
display: block;
max-width: 200px;
height: auto;
}

textarea {
width: 100%;
background: var(--card-background);
border: 1px solid #333;
color: var(--subtle-text-color);
padding: 10px;
border-radius: 8px;
resize: none;
font-size: 14px;
margin-bottom: 15px;
box-sizing: border-box;
-webkit-user-select: all; /* Safari */
-moz-user-select: all; /* Firefox */
-ms-user-select: all; /* IE10+ */
user-select: all; /* Standard syntax */
}

.btn-copiar {
background-color: var(--primary-color);
color: var(--secondary-color);
border: none;
padding: 15px;
font-size: 16px;
font-weight: bold;
border-radius: 10px;
width: 100%;
cursor: pointer;
transition: background-color 0.2s;
}

.btn-copiar:hover {
background-color: #d47b0a;
}

.msg-copiado {
margin-top: 10px;
color: var(--primary-color);
}

.tutorial {
background: var(--card-background);
border-radius: 8px;
padding: 20px;
margin-top: 20px;
text-align: left;
}

.tutorial h3 {
font-size: 18px;
margin-top: 0;
margin-bottom: 15px;
color: var(--primary-color);
text-align: center;
}

.passo {
display: flex;
align-items: flex-start;
margin-bottom: 10px;
line-height: 1.5;
}

.passo span {
display: flex;
align-items: center;
justify-content: center;
width: 24px;
height: 24px;
background-color: var(--primary-color);
color: var(--secondary-color);
border-radius: 50%;
font-weight: bold;
font-size: 14px;
margin-right: 10px;
flex-shrink: 0;
}

.overlay {
position: fixed;
top: 0;
left: 0;
width: 100%;
height: 100%;
background-color: rgba(0, 0, 0, 0.9);
display: none;
justify-content: center;
align-items: center;
flex-direction: column;
color: var(--text-color);
font-size: 24px;
text-align: center;
z-index: 1000;
}
.checkmark__circle {
stroke-dasharray: 166;
stroke-dashoffset: 166;
stroke-width: 2;
stroke-miterlimit: 10;
stroke: var(--primary-color);
fill: none;
animation: stroke 0.6s cubic-bezier(0.65, 0, 0.45, 1) forwards;
}
.checkmark {
width: 56px;
height: 56px;
border-radius: 50%;
display: block;
stroke-width: 2;
stroke: var(--text-color);
stroke-miterlimit: 10;
margin: 10% auto;
box-shadow: inset 0 0 0 var(--primary-color);
animation: fill 0.4s ease-in-out 0.4s forwards, scale 0.3s ease-in-out 0.9s both;
}
.checkmark__check {
transform-origin: 50% 50%;
stroke-dasharray: 48;
stroke-dashoffset: 48;
animation: stroke 0.3s cubic-bezier(0.65, 0, 0.45, 1) 0.8s forwards;
}
@keyframes stroke {
100% { stroke-dashoffset: 0; }
}
@keyframes fill {
100% { box-shadow: inset 0 0 0 30px var(--primary-color); }
}
@keyframes scale {
0%, 100% { transform: none; }
50% { transform: scale3d(1.1, 1.1, 1); }
}
</style>
</head>
<body>
<div class="main-content">
<div class="header-deposito">
<a href="index.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
<div class="title">PIX gerado</div>
</div>

<div class="container">
<div class="title">Depósito de R$ <?= number_format($valor, 2, ',', '.') ?></div>
<div class="subtitle">Escaneie o QR Code ou copie o código abaixo:</div>

<div class="timer" id="countdown"></div>

<div class="qrcode">
<img src="https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=<?= urlencode($qrcode) ?>" alt="QR Code PIX">
</div>
<textarea id="codigoPix" rows="4" readonly><?= htmlspecialchars($qrcode) ?></textarea>
<button class="btn-copiar" onclick="copiarCodigo()">Copiar código PIX</button>
<div class="msg-copiado" id="mensagemCopiado" style="display:none;">Código copiado com sucesso!</div>
<div class="tutorial">
<h3>Como pagar com PIX:</h3>
<div class="passo"><span>1</span>Abra seu aplicativo do banco</div>
<div class="passo"><span>2</span>Escolha a opção **PIX**</div>
<div class="passo"><span>3</span>Selecione **Pix Copia e Cola**</div>
<div class="passo"><span>4</span>Cole o código que você copiou acima</div>
<div class="passo"><span>5</span>Confirme o valor e finalize o pagamento</div>
</div>
<div id="statusPagamento" style="text-align:center; margin-top: 15px; color: #f28907;"></div>
</div>
</div>

<div class="overlay" id="successOverlay">
<svg class="checkmark" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52">
<circle class="checkmark__circle" cx="26" cy="26" r="25" fill="none"/>
<path class="checkmark__check" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8"/>
</svg>
<p>Pagamento confirmado!</p>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
<script>
function copiarCodigo() {
const textarea = document.getElementById("codigoPix");
textarea.select();
document.execCommand("copy");
const msg = document.getElementById("mensagemCopiado");
msg.style.display = "block";
setTimeout(() => msg.style.display = "none", 3000);
}

const externalId = "<?= $external_id ?>";
const statusMsg = document.getElementById("statusPagamento");
const successOverlay = document.getElementById('successOverlay');
let pollingInterval;

function verificarStatus() {
fetch(`status_transacao.php?external_id=${externalId}`)
.then(res => res.json())
.then(data => {
if (data.status === 'aprovado') {
clearInterval(pollingInterval);
successOverlay.style.display = 'flex';
setTimeout(() => {
window.location.href = 'menu';
}, 2000);
} else if (data.status === 'pendente') {
statusMsg.innerHTML = '⏳ Aguardando confirmação do pagamento...';
} else {
statusMsg.innerHTML = '⚠️ Status desconhecido.';
}
})
.catch(() => statusMsg.innerHTML = '❌ Erro ao verificar status.');
}

verificarStatus();
pollingInterval = setInterval(verificarStatus, 5000);

// Script do contador
const expirationTime = <?= $expira_em ?>;
const countdownElement = document.getElementById('countdown');

function updateCountdown() {
const now = Math.floor(Date.now() / 1000);
const remaining = expirationTime - now;

if (remaining <= 0) {
countdownElement.textContent = 'Tempo esgotado!';
clearInterval(countdownInterval);
statusMsg.innerHTML = 'O PIX expirou. Por favor, gere um novo depósito.';
// Poderíamos redirecionar o usuário ou desabilitar o botão de copiar aqui
} else {
const minutes = Math.floor(remaining / 60);
const seconds = remaining % 60;
countdownElement.textContent = `Expira em: ${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
}
}
updateCountdown();
const countdownInterval = setInterval(updateCountdown, 1000);
</script>
</body>
</html>