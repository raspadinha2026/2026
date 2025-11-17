<?php
$duracao = 60 * 60 * 24 * 30;

session_set_cookie_params([
'lifetime' => $duracao,
'path' => '/',
'secure' => false,
'httponly' => true,
'samesite' => 'Lax'
]);

ini_set('session.gc_maxlifetime', $duracao);
session_start();

$secrets = require 'secrets.php';
require 'db.php';

$usuarioLogado = false;
$usuario = null;

if (isset($_SESSION['usuario_id'])) {
$usuarioLogado = true;
$stmt = $pdo->prepare("SELECT nome, saldo FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['usuario_id']]);
$usuario = $stmt->fetch();
}

// Carrega imagens e textos do banco de dados
$stmt_imgs = $pdo->query("SELECT nome, caminho_imagem FROM admin_imagens");
$admin_imagens = $stmt_imgs->fetchAll(PDO::FETCH_KEY_PAIR);

$stmt_textos = $pdo->query("SELECT chave, conteudo FROM admin_textos");
$admin_textos = $stmt_textos->fetchAll(PDO::FETCH_KEY_PAIR);

$logo = $admin_imagens['logo'] ?? 'logo.png';
$banner1 = $admin_imagens['banner1'] ?? 'banner.webp';
$cta_titulo = $admin_textos['cta_titulo'] ?? 'Pronto para Ganhar?';
$cta_descricao = $admin_textos['cta_descricao'] ?? 'Junte-se a milhares de jogadores que já estão se divertindo e ganhando prêmios em nossa plataforma.';

// Obter o email do arquivo de segredos
$emailContato = $secrets['CONTACT_EMAIL'];
?>
<!doctype html>
<html lang=pt-BR>
<head>
<meta charset=UTF-8>
<title>Raspadinha online do milhão fature alto com muito pouco.</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel=stylesheet>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel=stylesheet href=/css/bR3cXvZ1.css>
<style>
/* CSS do spinner */
@keyframes spin {
0% { transform: rotate(0deg); }
100% { transform: rotate(360deg); }
}

.spinner {
border: 3px solid rgba(255, 255, 255, 0.3);
border-radius: 50%;
border-top: 3px solid #fff;
width: 14px;
height: 14px;
animation: spin 1s linear infinite;
display: inline-block;
vertical-align: middle;
margin-right: 5px;
}

#auth-msg,.tabs button{font-weight:600;font-size:14px}.modal{display:none;position:fixed;z-index:9999;left:0;top:0;width:100%;height:100%;backdrop-filter:blur(1px);-webkit-backdrop-filter:blur(2px);justify-content:center;align-items:center;animation:.3s ease-in-out fadeIn;font-family: Poppins, sans-serif;}.modal.show,.tabs{display:flex}@keyframes fadeIn{from{opacity:0;transform:scale(.95)}to{opacity:1;transform:scale(1)}}.modal-content{background-color:#121419;color:#fff;border-radius:12px;width:100%;max-width:400px;font-family: Poppins, sans-serif;;padding:30px 20px;box-shadow:0 0 20px rgba(0,0,0,.5);position:relative}.modal .close{position:absolute;top:1px;right:15px;font-size:26px;color:#aaa;cursor:pointer}.modal .close:hover{color:#fff}.tabs{justify-content:space-between;margin-bottom:20px;gap:10px}.tabs button{flex:1;padding:10px;border:2px solid #f28907;background-color:transparent;color:#f28907;border-radius:8px;cursor:pointer;transition:.3s}.tabs button.active,.tabs button:hover{background-color:#f28907;color:#fff}.tab-content input{display:block;width:100%;margin:12px 0;padding:12px 16px;font-size:15px;border:none;border-radius:8px;background-color:#2c2c2c;color:#fff}.tab-content input::placeholder{color:#aaa}.tab-content button{width:100%;padding:12px 0;margin-top:14px;background-color:#f28907;color:#fff;border:none;font-size:16px;border-radius:8px;cursor:pointer;font-weight:700;transition:background-color .3s} .tab-content button:hover{background-color:#d47b0a}#auth-msg{margin-top:10px;color:#e74c3c;text-align:center}
.input-group{position:relative;margin-bottom:15px}.input-group .icon{position:absolute;left:10px;top:50%;transform:translateY(-50%);color:#aaa;font-size:16px;pointer-events:none}.input-group input{width:100%;padding:10px 10px 10px 35px;border-radius:8px;border:none;background-color:#2c2c2c;color:#fff;font-size:15px}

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
pointer-events: none; /* Impede cliques no elemento invisível */
}
/* ------------------- Fim Animação de Carregamento ------------------- */

/* Estilos para o botão de Login e Saldo */
.btn-login {
background-color: #f28907; /* Cor igual ao botão de depósito */
color: #121419;
font-weight: 700;
padding: 8px 16px;
border-radius: 8px;
cursor: pointer;
transition: background-color 0.2s;
border: none;
white-space: nowrap;
}
.btn-login:hover {
background-color: #d47b0a;
}

.saldo-container-logado {
display: flex;
align-items: center;
gap: 10px;
}
.saldo-container-logado .saldo {
background-color: #f28907; /* Fundo laranja para o saldo */
border-radius: 8px;
padding: 8px 16px;
color: #fff;
font-weight: 600;
}
.btn-depositar-logado {
background-color: #f28907; /* Botão depositar padrão */
color: #121419;
font-weight: 700;
padding: 8px 16px;
border-radius: 8px;
cursor: pointer;
border: none;
white-space: nowrap;
}
.btn-depositar-logado:hover {
background-color: #d47b0a;
}

/* Estilo para o botão de Jogar Raspadinha */
.btn-jogar {
background-color: #f28907; /* Cor do botão de JOGAR */
color: #121419;
font-weight: 700;
padding: 10px 20px;
border-radius: 8px;
cursor: pointer;
transition: background-color 0.2s;
border: none;
text-transform: uppercase;
margin-top: 15px;
}

.btn-jogar:hover {
background-color: #d47b0a;
}

/* Estilo para o valor da raspadinha na imagem */
.valor-label {
position: absolute;
top: 10px;
right: 10px;
background-color: #f28907;
color: #121419;
font-weight: 700;
padding: 5px 10px;
border-radius: 6px;
font-size: 14px;
z-index: 10;
}

/* ------------------- Layout para Desktop ------------------- */
@media (min-width: 768px) {
.header {
max-width: 1200px;
margin: 0 auto;
padding: 20px;
}

.container {
max-width: 1200px;
margin: 20px auto;
padding: 0;
}

.raspadinha-card {
display: flex;
align-items: center;
gap: 20px;
margin-bottom: 20px;
text-align: left;
}

.raspadinha-card img {
width: 300px; /* Tamanho maior para a imagem no desktop */
height: auto;
border-radius: 10px;
}

.raspadinha-card .raspadinha-info {
flex: 1;
}

.raspadinha-card .raspadinha-titulo {
font-size: 20px;
}

.raspadinha-card .raspadinha-nome {
font-size: 16px;
}

.cta-bloco {
max-width: 1200px;
margin: 40px auto;
padding: 40px;
}

.rodape-info {
max-width: 1200px;
margin: 0 auto;
padding: 20px 0;
display: grid;
grid-template-columns: repeat(4, 1fr);
gap: 20px;
text-align: left;
}

.rodape-info h4 {
margin-top: 0;
}
}

/* Estilos para a nova seção de 4 passos */
.steps-container {
display: grid;
grid-template-columns: repeat(1, 1fr);
gap: 20px;
max-width: 1200px;
margin: 40px auto;
padding: 20px;
color: #fff;
}

.step-card {
background-color: #1e1f29;
border-radius: 12px;
padding: 25px;
text-align: center;
box-shadow: 0 4px 10px rgba(0,0,0,0.2);
}

.step-number {
font-size: 40px;
font-weight: 700;
color: #f28907;
margin-bottom: 10px;
}

.step-title {
font-size: 18px;
font-weight: 600;
margin-bottom: 10px;
}

.step-description {
font-size: 14px;
color: #ccc;
}

@media (min-width: 768px) {
.steps-container {
grid-template-columns: repeat(4, 1fr);
text-align: left;
}
.step-card {
text-align: left;
}
}

/* Efeitos Neon */
#ganhadores-lista > div {
/* Efeito de neon para os cards */
box-shadow: 0 0 10px rgba(242,137,7,0.8), 0 0 15px rgba(242,137,7,0.6);
border: 1px solid #f2890750;
}

#aovivologo {
/* Remove o efeito neon da logo */
box-shadow: none;
}

#aovivologo::after {
/* Remove a luz "vazando" por baixo da logo */
content: none;
}
</style>
</head>
<body>

<div class="loader-container" id="loader">
<div class="loader"></div>
</div>

<script>
const urlParams = new URLSearchParams(window.location.search);
const codigoConvite = urlParams.get('codigo');
if (codigoConvite) {
localStorage.setItem('codigo_convite', codigoConvite);
}
</script>
<div class=header>
<div class=logo onclick="location.reload()" style="cursor: pointer;">
<img src="images/<?= $logo ?>?v=<?= time() ?>" alt=Logo style=height:40px>
</div>
<div class=saldo-depositar>
<?php if ($usuarioLogado): ?>
<div class="saldo-container-logado">
<span class="saldo">R$ <?= number_format($usuario['saldo'], 2, ',', '.') ?></span>
<button class="btn-depositar-logado" onclick='window.location.href="deposito"'>Depositar</button>
</div>
<?php else: ?>
<button class="btn-login" onclick="mostrarModalAuth()">Login</button>
<?php endif; ?>
</div>
</div>
<div class=banners>
<img src="images/<?= $banner1 ?>?v=<?= filemtime("images/$banner1") ?>" class=banner>
</div>
<?php
// --- LÓGICA DO CARROSSEL ---
$premios_json = '{"R$1.000,00": 5, "R$500,00": 5, "R$50,00": 15, "R$100,00": 10, "R$15,00": 20, "R$10,00": 30}';
$distribuicao_json = json_decode($premios_json, true);
$distribuicao = [];
$premiosFormatados = [];
foreach ($distribuicao_json as $rotulo => $chance) {
$chance = floatval($chance);
if ($chance > 0) {
$valorNumerico = floatval(str_replace(['R$', ','], ['', '.'], $rotulo));
$distribuicao[$valorNumerico] = $chance;
$premiosFormatados[] = $rotulo;
}
}
function gerarGanhadores($premios, $quantidade = 5) {
$nomes = [
"João Silva", "Maria Ferreira", "Carlos Souza", "Ana Oliveira",
"Pedro Martins", "Juliana Rocha", "Lucas Mendes", "Amanda Lima",
"Gabriel Costa", "Fernanda Almeida", "Rafael Dias", "Patrícia Santos",
"Bruno Lima", "Camila Souza", "Diego Pereira", "Larissa Nunes",
"Mariana Alves", "Felipe Cunha", "Renata Gomes", "Thiago Rocha",
"Beatriz Lima", "Eduardo Silva", "Isabela Fernandes", "Matheus Costa",
"Camila Rodrigues", "Gustavo Martins", "Sofia Almeida", "Luiz Henrique",
"Amanda Souza", "Bruno Pereira", "Cláudia Santos", "Ricardo Oliveira",
"Aline Carvalho", "Vitor Barbosa", "Letícia Moreira", "Daniela Ramos",
"Marcelo Teixeira", "Juliana Silva", "Henrique Gonçalves", "Paula Duarte",
"Fábio Ribeiro", "Carla Fernandes", "André Souza", "Lorena Castro",
"Caio Santana", "Tatiana Lopes", "Vinicius Almeida", "Bianca Costa",
"Leonardo Nascimento", "Sabrina Moura", "Rodrigo Farias", "Larissa Melo",
"Thiago Almeida", "Daniele Pereira", "Gustavo Silva", "Jéssica Moraes",
"Bruno Lima", "Fernanda Ribeiro", "Carlos Henrique", "Marcela Souza",
"Rafael Santos", "Patrícia Lima", "Renato Oliveira", "Daniela Campos",
"Alexandre Martins", "Juliana Rocha", "Felipe Almeida", "Caroline Silva",
"Eduardo Gomes", "Camila Santos", "Diego Oliveira", "Bruna Costa",
"Lucas Fernandes", "Marina Ribeiro", "Felipe Souza", "Letícia Nunes",
"Ricardo Almeida", "Natália Pereira", "Anderson Santos", "Vanessa Lima",
"Marcelo Costa", "Tatiane Rocha", "Rodrigo Silva", "Ana Paula Santos"
];
shuffle($nomes);
$ganhadores = [];
for ($i = 0; $i < $quantidade; $i++) {
$nome = $nomes[$i];
$partes = explode(" ", $nome);
$nomeAbreviado = $partes[0] . " " . strtoupper(substr($partes[1], 0, 1)) . ".";

$premio = $premios[array_rand($premios)];
$ganhadores[] = [
"nome" => $nomeAbreviado,
"produto" => "Ganhou $premio",
"valor" => $premio
];
}
return $ganhadores;
}
$ganhadores_iniciais = gerarGanhadores($premiosFormatados);
?>
<div id="ganhadores-container" style="background: #121419; padding: 1px 10px; border-radius: 12px; max-width: 650px; margin: 0 auto 0px auto; display: flex; align-items: center; gap: 16px; font-family: 'Poppins', sans-serif; color: #fff; box-shadow: 0 2px 8px rgba(0,0,0,0.5);">
<div style="display:flex; align-items:center; gap:8px; flex-shrink:0;">
<div id="aovivologo" style="filter: invert(1) hue-rotate(132deg) brightness(1.2); flex: 0 0 auto; margin-right: 0px; position: relative; border-top-right-radius: 20px; border-bottom-right-radius: 20px; overflow: hidden; animation: 1.8s linear 0s infinite normal none running logoOpacityPulse;">
<svg viewBox="0 0 59 60" fill="none" xmlns="http://www.w3.org/2000/svg" class="sm:!w-110 w-[90rem] aspect-square" style="height: 60px;">
<path d="M2.381 31.8854L0.250732 32.1093L5.76436 16.3468L8.04082 16.1075L13.5753 30.7088L11.4242 30.9349L10.0667 27.2976L3.71764 27.9649L2.381 31.8854ZM6.64153 19.5306L4.34418 26.114L9.461 25.5762L7.14277 19.4779C7.101 19.3283 7.05227 19.1794 6.99657 19.0313C6.94088 18.8691 6.90607 18.7328 6.89215 18.6222C6.8643 18.7372 6.82949 18.8808 6.78772 19.0532C6.74595 19.2116 6.69722 19.3707 6.64153 19.5306Z" fill="#7B869D"></path>
<path d="M28.5469 21.5332C28.5469 23.0732 28.2336 24.4711 27.6071 25.727C26.9945 26.9674 26.1382 27.9814 25.0382 28.769C23.9522 29.5411 22.6922 30.0026 21.2581 30.1533C19.8518 30.3011 18.5987 30.1038 17.4988 29.5614C16.4128 29.0036 15.5634 28.1688 14.9508 27.0572C14.3382 25.9456 14.0319 24.6128 14.0319 23.0588C14.0319 21.5188 14.3382 20.1286 14.9508 18.8882C15.5774 17.6464 16.4336 16.6324 17.5197 15.8462C18.6057 15.0601 19.8588 14.5924 21.2789 14.4431C22.7131 14.2924 23.9731 14.4959 25.0591 15.0538C26.1451 15.6117 26.9945 16.4464 27.6071 17.558C28.2336 18.6681 28.5469 19.9932 28.5469 21.5332ZM26.3958 21.7593C26.3958 20.5833 26.18 19.577 25.7483 18.7404C25.3306 17.9023 24.7389 17.2855 23.9731 16.8899C23.2073 16.4804 22.3093 16.3298 21.2789 16.4381C20.2625 16.5449 19.3715 16.8836 18.6057 17.4541C17.8399 18.0106 17.2412 18.7525 16.8096 19.6799C16.3919 20.6058 16.183 21.6567 16.183 22.8327C16.183 24.0087 16.3919 25.0158 16.8096 25.8539C17.2412 26.6905 17.8399 27.3136 18.6057 27.7231C19.3715 28.1326 20.2625 28.2839 21.2789 28.1771C22.3093 28.0688 23.2073 27.7294 23.9731 27.1589C24.7389 26.5745 25.3306 25.8193 25.7483 24.8934C26.18 23.966 26.3958 22.9213 26.3958 21.7593Z" fill="#7B869D"></path>
<path d="M5.74539 52.1851L0.200195 37.8724L3.66344 37.5084L6.46607 44.7421C6.63956 45.1801 6.79971 45.6397 6.94652 46.1208C7.09332 46.6018 7.2468 47.156 7.40695 47.7833C7.59379 47.0525 7.76061 46.4445 7.90742 45.9594C8.06757 45.4729 8.22772 44.9998 8.38787 44.5401L11.1505 36.7215L14.5336 36.3659L9.08853 51.8337L5.74539 52.1851Z" fill="#f28907"></path>
<path d="M19.3247 35.8623V50.7578L16.0816 51.0987V36.2032L19.3247 35.8623Z" fill="#f28907"></path>
<path d="M26.4195 50.0121L20.8743 35.6995L24.3375 35.3355L27.1401 42.5692C27.3136 43.0072 27.4738 43.4667 27.6206 43.9478C27.7674 44.4289 27.9209 44.9831 28.081 45.6104C28.2679 44.8795 28.4347 44.2716 28.5815 43.7864C28.7416 43.2999 28.9018 42.8268 29.0619 42.3672L31.8245 34.5486L35.2077 34.193L29.7626 49.6608L26.4195 50.0121Z" fill="#f28907"></path>
<path d="M49.647 40.1029C49.647 41.6193 49.3401 42.9935 48.7261 44.2255C48.1122 45.4441 47.2581 46.4397 46.1637 47.2123C45.0694 47.9714 43.8015 48.4268 42.3602 48.5782C40.9322 48.7283 39.671 48.5388 38.5766 48.0097C37.4956 47.4658 36.6482 46.6491 36.0343 45.5595C35.4337 44.4686 35.1334 43.1649 35.1334 41.6485C35.1334 40.1321 35.4404 38.7646 36.0543 37.5461C36.6682 36.314 37.5156 35.3192 38.5967 34.5614C39.691 33.7889 40.9522 33.3275 42.3802 33.1774C43.8216 33.0259 45.0827 33.2222 46.1637 33.7661C47.2581 34.2952 48.1122 35.1045 48.7261 36.1941C49.3401 37.2836 49.647 38.5866 49.647 40.1029ZM46.2238 40.4627C46.2238 39.51 46.0703 38.7142 45.7634 38.0755C45.4564 37.4234 45.016 36.9463 44.4421 36.6443C43.8816 36.3409 43.201 36.2313 42.4002 36.3155C41.5995 36.3996 40.9122 36.653 40.3383 37.0757C39.7644 37.4983 39.324 38.0679 39.017 38.7846C38.7101 39.4878 38.5566 40.3158 38.5566 41.2686C38.5566 42.2214 38.7101 43.0238 39.017 43.6759C39.324 44.3281 39.7644 44.8051 40.3383 45.1071C40.9122 45.4091 41.5995 45.5181 42.4002 45.4339C43.201 45.3497 43.8816 45.097 44.4421 44.6758C45.016 44.2398 45.4564 43.6634 45.7634 42.9467C46.0703 42.2301 46.2238 41.4021 46.2238 40.4627Z" fill="#7B869D"></path>
<circle cx="39" cy="20" r="6" fill="none"></circle>
<g filter="url(#filter0_d_726_17235)"><circle cx="39" cy="20" r="3.75" fill="#f28907"></circle></g>
</svg>
</div>
</div>
<div id="ganhadores-lista" style="display: flex; gap: 20px; overflow-x: auto; flex: 1; scrollbar-width: none; -ms-overflow-style: none; -webkit-overflow-scrolling: touch;">
<?php foreach ($ganhadores_iniciais as $g): ?>
<div style="background:#1e1f29; border-radius: 10px; padding: 12px 16px; min-width: 180px; box-shadow: 0 0 8px rgba(242,137,7,0.3); flex-shrink: 0;">
<div style="font-weight: 700; color:#f5c518; font-size: 14px;"><?= htmlspecialchars($g['nome']) ?></div>
<div style="font-size: 13px; color:#ccc; margin: 4px 0;"><?= htmlspecialchars($g['produto']) ?></div>
<div style="font-weight: 700; color:#f28907; font-size: 15px;"><?= htmlspecialchars($g['valor']) ?></div>
</div>
<?php endforeach; ?>
</div>
</div>
<script>
const premios = <?= json_encode($premiosFormatados) ?>;
const nomes = [
"João Silva", "Maria Ferreira", "Carlos Souza", "Ana Oliveira",
"Pedro Martins", "Juliana Rocha", "Lucas Mendes", "Amanda Lima",
"Gabriel Costa", "Fernanda Almeida", "Rafael Dias", "Patrícia Santos",
"Bruno Lima", "Camila Souza", "Diego Pereira", "Larissa Nunes",
"Mariana Alves", "Felipe Cunha", "Renata Gomes", "Thiago Rocha",
"Beatriz Lima", "Eduardo Silva", "Isabela Fernandes", "Matheus Costa",
"Camila Rodrigues", "Gustavo Martins", "Sofia Almeida", "Luiz Henrique",
"Amanda Souza", "Bruno Pereira", "Cláudia Santos", "Ricardo Oliveira",
"Aline Carvalho", "Vitor Barbosa", "Letícia Moreira", "Daniela Ramos",
"Marcelo Teixeira", "Juliana Silva", "Henrique Gonçalves", "Paula Duarte",
"Fábio Ribeiro", "Carla Fernandes", "André Souza", "Lorena Castro",
"Caio Santana", "Tatiana Lopes", "Vinicius Almeida", "Bianca Costa",
"Leonardo Nascimento", "Sabrina Moura", "Rodrigo Farias", "Larissa Melo",
"Thiago Almeida", "Daniele Pereira", "Gustavo Silva", "Jéssica Moraes",
"Bruno Lima", "Fernanda Ribeiro", "Carlos Henrique", "Marcela Souza",
"Rafael Santos", "Patrícia Lima", "Renato Oliveira", "Daniela Campos",
"Alexandre Martins", "Juliana Rocha", "Felipe Almeida", "Caroline Silva",
"Eduardo Gomes", "Camila Santos", "Diego Oliveira", "Bruna Costa",
"Lucas Fernandes", "Marina Ribeiro", "Felipe Souza", "Letícia Nunes",
"Ricardo Almeida", "Natália Pereira", "Anderson Santos", "Vanessa Lima",
"Marcelo Costa", "Tatiane Rocha", "Rodrigo Silva", "Ana Paula Santos"
];
function abreviarNome(nome) {
let partes = nome.split(" ");
return partes[0] + " " + partes[1].charAt(0).toUpperCase() + ".";
}
function shuffle(array) {
for (let i = array.length - 1; i > 0; i--) {
const j = Math.floor(Math.random() * (i + 1));
[array[i], array[j]] = [array[j], array[i]];
}
}
function gerarGanhadoresJS(qtd = 5) {
let nomesCopia = [...nomes];
let premiosCopia = [...premios];
shuffle(nomesCopia);
shuffle(premiosCopia);
let ganhadores = [];
for (let i = 0; i < qtd; i++) {
let premioSorteado = premiosCopia[Math.floor(Math.random() * premiosCopia.length)];
ganhadores.push({
nome: abreviarNome(nomesCopia[i]),
produto: `Ganhou ${premioSorteado}`,
valor: premioSorteado
});
}
return ganhadores;
}
const container = document.getElementById('ganhadores-lista');
const MAX_GANHADORES = 15;
function adicionarGanhadoresSuavemente(qtd = 5) {
const ganhadoresNovos = gerarGanhadoresJS(qtd);
ganhadoresNovos.forEach(g => {
const card = document.createElement('div');
card.style.cssText = `
background:#1e1f29;
border-radius: 10px;
padding: 12px 16px;
min-width: 180px;
box-shadow: 0 0 8px rgba(242,137,7,0.3);
flex-shrink: 0;
`;
card.innerHTML = `
<div style="font-weight: 700; color:#f5c518; font-size: 14px;"><?= htmlspecialchars($g['nome']) ?></div>
<div style="font-size: 13px; color:#ccc; margin: 4px 0;"><?= htmlspecialchars($g['produto']) ?></div>
<div style="font-weight: 700; color:#f28907; font-size: 15px;"><?= htmlspecialchars($g['valor']) ?></div>
</div>
`;
container.appendChild(card);
});
while (container.children.length > MAX_GANHADORES) {
container.removeChild(container.children[0]);
}
}
adicionarGanhadoresSuavemente(10);
setInterval(() => {
adicionarGanhadoresSuavemente(3);
}, 8000);
function autoScroll() {
container.scrollLeft += 2.2; // Ajuste a velocidade do scroll aqui
if (container.scrollLeft + container.clientWidth >= container.scrollWidth - 1) {
container.scrollLeft = 0;
}
requestAnimationFrame(autoScroll);
}
autoScroll();
</script>
<div class=container>
<h2 style=margin-left:5px>Raspadinhas</h2>
<?php
// Novo código para buscar raspadinhas do banco de dados
$stmt = $pdo->prepare("SELECT id, nome, valor, descricao, premio_max, imagem FROM raspadinhas_config WHERE ativa = 1 ORDER BY valor ASC");
$stmt->execute();
$raspadinhas_db = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!empty($raspadinhas_db)) {
foreach ($raspadinhas_db as $r) {
$valorFormatado = number_format($r['valor'], 2, ',', '.');
$premioMaxFormatado = number_format($r['premio_max'], 2, ',', '.');
$imagemUrl = "raspasimg/imagens/" . htmlspecialchars($r['imagem']) . "?v=" . (file_exists("raspasimg/imagens/" . $r['imagem']) ? filemtime("raspasimg/imagens/" . $r['imagem']) : time());

echo '
<div class="raspadinha-card">
<div style="position: relative;">
<img src="' . $imagemUrl . '" alt="Imagem da Raspadinha">
<span class="valor-label">R$' . $valorFormatado . '</span>
</div>
<div class="raspadinha-info">
<div class="raspadinha-titulo">Prêmios até R$ ' . $premioMaxFormatado . ' NO PIX</div>
<div class="raspadinha-nome">' . htmlspecialchars($r['descricao']) . '</div>
<div class="premio-max">Prêmio até: R$ ' . $premioMaxFormatado . '</div>
<button class="btn-jogar" data-id="' . htmlspecialchars($r['id']) . '">JOGAR RASPADINHA →</button>
</div>
</div>
';
}
} else {
echo '<p style="text-align:center; color:#ccc;">Nenhuma raspadinha disponível no momento. Volte mais tarde!</p>';
}
?>
</div>

<div class="steps-container">
<div class="step-card">
<div class="step-number">1</div>
<div class="step-title">Cadastre-se em Minutos</div>
<div class="step-description">Crie sua conta de forma prática e prepare-se para começar a jogar.</div>
</div>
<div class="step-card">
<div class="step-number">2</div>
<div class="step-title">Escolha Sua Raspadinha Favorita</div>
<div class="step-description">Navegue pelas opções disponíveis e selecione a que mais te atrai.</div>
</div>
<div class="step-card">
<div class="step-number">3</div>
<div class="step-title">Raspe e Surpreenda-se</div>
<div class="step-description">Use seu mouse ou dedo para raspar e descobrir se você levou o prêmio.</div>
</div>
<div class="step-card">
<div class="step-number">4</div>
<div class="step-title">Receba Instantaneamente</div>
<div class="step-description">Se ganhar, receba sua recompensa na hora via PIX ou retire seu produto.</div>
</div>
</div>

<div class=cta-bloco>
<h3><?= htmlspecialchars($cta_titulo) ?></h3>
<p><?= htmlspecialchars($cta_descricao) ?></p>
<button class=btn-jogar onclick='window.location.href="menu"'>JOGAR AGORA</button>
</div>
<div class=rodape-info>
<div class=logo>
<img src="images/<?= $logo ?>?v=<?= time() ?>" alt=Logo style=height:40px>
</div>
<p>Raspe Mil é a maior e melhor plataforma de raspadinhas do Brasil</p>
<h4>Links Rápidos</h4>
<ul>
<li><a href=index>Início</a></li>
<li><a href=menu>Raspadinhas</a></li>
<li><a href=deposito>Depositar</a></li>
</ul>
<h4>Contato</h4>
<p><?= htmlspecialchars($emailContato) ?></p>
<h4>Suporte</h4>
<p>Horário de atendimento:<br>Segunda a Sexta, 9h às 18h</p>
</div>
<?php include 'tabbar.php'; ?>
<?php if (!$usuarioLogado): ?>
<div id="modal-auth" class="modal show">
<div class="modal-content">
<span class="close" onclick="fecharModal()">&times;</span>
<img src="images/bannerlogin.png" alt="Bem-vindo" style="max-width:100%; border-radius:10px; margin-bottom:20px;">
<div class="tabs">
<button onclick="mostrarTab('login')">Login</button>
<button onclick="mostrarTab('register')">Cadastro</button>
</div>
<div id="form-login" class="tab-content">
<form id="loginForm">
<div class="input-group">
<span class="icon"><i class="fa fa-phone"></i></span>
<input type="text" name="telefone" placeholder="(00) 00000-0000" required>
</div>
<div class="input-group">
<span class="icon"><i class="fa fa-lock"></i></span>
<input type="password" name="senha" placeholder="Senha" required>
</div>
<button type="submit">Entrar</button>
</form>
</div>
<div id="form-register" class="tab-content" style="display:none;">
<form id="registerForm">
<div class="input-group">
<span class="icon"><i class="fa fa-user"></i></span>
<input type="text" name="nome" placeholder="Nome completo" required>
</div>
<div class="input-group">
<span class="icon"><i class="fa fa-phone"></i></span>
<input type="text" name="telefone" placeholder="(00) 00000-0000" required>
</div>
<div class="input-group">
<span class="icon"><i class="fa fa-envelope"></i></span>
<input type="email" name="email" placeholder="Email" required>
</div>
<div class="input-group">
<span class="icon"><i class="fa fa-lock"></i></span>
<input type="password" name="senha" placeholder="Senha" required>
</div>
<div class="input-group">
<span class="icon"><i class="fa fa-gift"></i></span>
<input type="text" name="codigo_convite" placeholder="Código de convite (opcional)" value="<?= htmlspecialchars($_GET['ref'] ?? '') ?>">
</div>
<button type="submit">Cadastrar</button>
</form>
</div>
<div id="auth-msg" style="margin-top:10px; color:red;"></div>
</div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
const campoCodigo = document.querySelector('#registerForm input[name="codigo_convite"]');
const valorSalvo = localStorage.getItem('codigo_convite');
if (campoCodigo && valorSalvo) {
campoCodigo.value = valorSalvo;
}
});
</script>
<script>
function mostrarTab(tab) {
document.getElementById('form-login').style.display = (tab === 'login') ? 'block' : 'none';
document.getElementById('form-register').style.display = (tab === 'register') ? 'block' : 'none';
document.getElementById('auth-msg').innerText = '';

if (tab === 'register') {
const campoCodigo = document.querySelector('#registerForm input[name="codigo_convite"]');
const valorSalvo = localStorage.getItem('codigo_convite');
if (campoCodigo && valorSalvo) {
campoCodigo.value = valorSalvo;
}
}
}
</script>
<?php endif; ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>
<script>
$(document).ready(function() {
$('#loginForm input[name="telefone"], #registerForm input[name="telefone"]').mask('(00) 00000-0000');
});
</script>
<script>
const usuarioLogado = <?= $usuarioLogado ? 'true' : 'false' ?>;
document.querySelectorAll('a[data-requer-login]').forEach(link => {
link.addEventListener('click', function(e) {
if (!usuarioLogado) {
e.preventDefault();
document.getElementById('modal-auth').classList.add('show');
return false;
}
});
});

// Adiciona uma nova função para mostrar o modal
function mostrarModalAuth() {
document.getElementById('modal-auth').classList.add('show');
}

// Altera a lógica do botão de depositar para usar a nova função se não estiver logado
document.querySelectorAll('.btn-depositar').forEach(btn => {
btn.addEventListener('click', function(e) {
if (!usuarioLogado) {
e.preventDefault();
mostrarModalAuth();
return false;
}
});
});

const ctaBtn = document.querySelector('.cta-bloco .btn-jogar');
if (ctaBtn) {
ctaBtn.addEventListener('click', function(e) {
if (!usuarioLogado) {
e.preventDefault();
document.getElementById('modal-auth').classList.add('show');
return false;
}
});
}
</script>
<script>
function fecharModal() {
const modal = document.getElementById('modal-auth');
if (modal) {
modal.classList.remove('show');
}
}
</script>
<script>
$(document).ready(function() {
$('#loginForm').submit(function(e) {
e.preventDefault();
const submitButton = $('#loginForm button[type="submit"]');
const originalText = submitButton.html();
submitButton.html('<span class="spinner"></span> Entrando...').prop('disabled', true);

setTimeout(() => {
const formData = $(this).serialize();
$.ajax({
url: 'login_ajax.php',
type: 'POST',
data: formData,
success: function(response) {
if (response.trim() === 'success') {
location.reload();
} else {
$('#auth-msg').text(response);
submitButton.html(originalText).prop('disabled', false);
}
},
error: function() {
$('#auth-msg').text('Erro ao processar requisição. Tente novamente.');
submitButton.html(originalText).prop('disabled', false);
}
});
}, 1500); // 1.5 segundos
});
$('#registerForm').submit(function(e) {
e.preventDefault();
const submitButton = $('#registerForm button[type="submit"]');
const originalText = submitButton.html();
submitButton.html('<span class="spinner"></span> Cadastrando...').prop('disabled', true);

setTimeout(() => {
const formData = $(this).serialize();
$.ajax({
url: 'register_ajax.php',
type: 'POST',
data: formData,
success: function(response) {
if (response.trim() === 'success') {
location.reload();
} else {
$('#auth-msg').text(response);
submitButton.html(originalText).prop('disabled', false);
}
},
error: function() {
$('#auth-msg').text('Erro ao processar requisição. Tente novamente.');
submitButton.html(originalText).prop('disabled', false);
}
});
}, 1500); // 1.5 segundos
});

// Adiciona a lógica do spinner para os botões "JOGAR RASPADINHA"
$('.btn-jogar').on('click', function(e) {
// Apenas para os botões que não são do CTA
if (!$(this).parent().hasClass('cta-bloco')) {
e.preventDefault();
const button = $(this);
const originalText = button.html();
const raspadinhaId = button.data('id');

button.html('<i class="fas fa-spinner fa-spin"></i> Carregando...').prop('disabled', true);

setTimeout(() => {
window.location.href = `raspadinhas.php?id=${raspadinhaId}`;
}, 500);
}
});

});
</script>
<script>
window.addEventListener('load', function() {
const loader = document.getElementById('loader');
loader.classList.add('loader-hidden');
});
</script>
</body>
</html>