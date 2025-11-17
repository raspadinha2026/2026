<?php
ob_start();
session_start();
require 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

$idRaspadinha = isset($_GET['id']) ? intval($_GET['id']) : 1;

// Buscar dados da raspadinha
$stmt = $pdo->prepare("SELECT * FROM raspadinhas_config WHERE id = ? AND ativa = 1");
$stmt->execute([$idRaspadinha]);
$raspadinha = $stmt->fetch();

if (!$raspadinha) {
    echo "Raspadinha inválida!";
    exit;
}

// Buscar dados do usuário
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['usuario_id']]);
$usuario = $stmt->fetch();

// Valor e prêmios da raspadinha
$valor = floatval($raspadinha['valor']);
$premios = json_decode($raspadinha['premios_json'], true);
$custo = $valor;

// Usa o percentual individual, ou o padrão da raspadinha
$chanceGanho = isset($usuario['percentual_ganho']) && $usuario['percentual_ganho'] !== null
    ? floatval($usuario['percentual_ganho'])
    : floatval($raspadinha['chance_ganho']);

$moeda = $raspadinha['moeda'] ?? 'R$';

$saldo = $usuario['saldo'];

// Usa o percentual individual do usuário ou o da raspadinha
$chanceGanho = isset($usuario['percentual_ganho']) && $usuario['percentual_ganho'] !== null
    ? floatval($usuario['percentual_ganho'])
    : floatval($raspadinha['chance_ganho']);

// Moeda da raspadinha (ou padrão 'R$')
$moeda = $raspadinha['moeda'] ?? 'R$';

// Prêmios da raspadinha (campo premios_json)
$premios_json = $raspadinha['premios_json'] ?? '{"R$0": 100}';
$distribuicao_json = json_decode($premios_json, true);

// Converter distribuição para formato numérico
$distribuicao = [];
foreach ($distribuicao_json as $rotulo => $chance) {
    $chance = floatval($chance);
    if ($chance > 0) {
        $valorNumerico = floatval(str_replace(['R$', ','], ['', '.'], $rotulo));
        $distribuicao[$valorNumerico] = $chance;
    }
}

// Função para sortear prêmio baseado na distribuição
function sortearPremioDistribuido($distribuicao) {
    $total = array_sum($distribuicao);
    if ($total <= 0) return 0.00;

    $rand = mt_rand(1, $total);
    $acumulado = 0;

    foreach ($distribuicao as $valor => $chance) {
        $acumulado += $chance;
        if ($rand <= $acumulado) {
            return $valor;
        }
    }
    return 0.00;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar saldo antes de processar
    if ($saldo < $custo) {
        $_SESSION['erro_raspadinha'] = "Saldo insuficiente para jogar esta raspadinha.";
        header("Location: raspadinhas.php?id=$idRaspadinha");
        exit;
    }

    $itens = [];
    $ganhou = false;
    $premio = 0.00;

    // Apenas subtrai o custo do saldo na compra. O prêmio será adicionado depois da raspada.
    $novo_saldo = $saldo - $custo;
    $stmt = $pdo->prepare("UPDATE usuarios SET saldo = ? WHERE id = ?");
    $stmt->execute([$novo_saldo, $_SESSION['usuario_id']]);

    // Lógica do sorteio do prêmio (os itens da raspadinha)
    if (mt_rand(1, 100) <= $chanceGanho) {
        $ganhou = true;
        $premio = sortearPremioDistribuido($distribuicao);
        $premio_formatado = "R$" . number_format($premio, 2, ',', '');

        $posicoesPremio = array_rand(range(0, 8), 3);
        if (!is_array($posicoesPremio)) $posicoesPremio = [$posicoesPremio];

        $valores_usados = [];

        for ($i = 0; $i < 9; $i++) {
            if (in_array($i, $posicoesPremio)) {
                $itens[$i] = $premio_formatado;
            } else {
                $outros = array_diff(array_keys($distribuicao), [$premio]);

                do {
                    $valor_outro = $outros[\array_rand($outros)] ?? 0.00;
                    $qtd_repetida = isset($valores_usados[$valor_outro]) ? $valores_usados[$valor_outro] : 0;
                } while ($qtd_repetida >= 2);

                $valores_usados[$valor_outro] = $qtd_repetida + 1;
                $itens[$i] = "R$" . number_format($valor_outro, 2, ',', '');
            }
        }
    } else {
        $valores = array_keys($distribuicao);
        $tentativas = 0;

        do {
            $valores_numericos = [];
            $itens = [];

            for ($i = 0; $i < 9; $i++) {
                $valor = $valores[\array_rand($valores)];
                $valores_numericos[] = $valor;
                $itens[] = "R$" . number_format($valor, 2, ',', '');
            }

            $contagem = \array_count_values($valores_numericos);
            $maiorRepeticao = max($contagem);

            $tentativas++;
            if ($tentativas > 30) break;

        } while ($maiorRepeticao > 2);
    }

    $_SESSION['raspadinha_resultado'] = [
        'itens' => $itens,
        'premio' => "R$" . number_format($premio, 2, ',', ''),
        'ganhou' => $ganhou,
        'custo' => $custo,
        'idRaspadinha' => $idRaspadinha
    ];

    header("Location: raspadinhas.php?id=$idRaspadinha");
    exit;
} elseif (isset($_SESSION['raspadinha_resultado'])) {
    $itens = $_SESSION['raspadinha_resultado']['itens'];
    $premio = $_SESSION['raspadinha_resultado']['premio'];
    $ganhou = $_SESSION['raspadinha_resultado']['ganhou'];
    $custo = $_SESSION['raspadinha_resultado']['custo'];
} else {
    $itens = [];
    $custo = $valor;
}

// Atualiza rollover acumulado para o usuário
$stmt = $pdo->prepare("SELECT * FROM rollover WHERE usuario_id = ? AND finalizado = 0 ORDER BY criado_em DESC LIMIT 1");
$stmt->execute([$_SESSION['usuario_id']]);
$rollover = $stmt->fetch();

if ($rollover) {
    $novo_acumulado = $rollover['valor_acumulado'] + $custo; // adiciona o valor da aposta (custo)
    $finalizado = 0;
    if ($novo_acumulado >= $rollover['valor_necessario']) {
        $finalizado = 1;
    }
    $stmt = $pdo->prepare("UPDATE rollover SET valor_acumulado = ?, finalizado = ? WHERE id = ?");
    $stmt->execute([$novo_acumulado, $finalizado, $rollover['id']]);
}

// CORREÇÃO: Buscando a logo do banco de dados
$stmt_imgs = $pdo->query("SELECT nome, caminho_imagem FROM admin_imagens");
$admin_imagens = $stmt_imgs->fetchAll(PDO::FETCH_KEY_PAIR);
$logo = $admin_imagens['logo'] ?? 'logo.png';

// Mantém a busca das imagens da raspadinha do JSON
$json = file_get_contents(__DIR__ . '/images/imagens_raspadinha.json');
$imagens = json_decode($json, true);
$imgBannerGame = $imagens['banner_game'] ?? 'banner-game.png';
$imgRaspeAqui = $imagens['raspe_aqui'] ?? 'RASPE-AQUI.png';

$saldo_insuficiente = isset($_SESSION['erro_raspadinha']);
unset($_SESSION['erro_raspadinha']);
?>

<!doctype html>
<html lang=pt-br>
<head>
<meta charset=UTF-8>
<title>Raspadinha</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel=stylesheet>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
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

body, header {
    background: #0e1015;
}
.btn-comprar, .btn-jogar {
    font-size: 16px;
    font-weight: 700;
}
.saldo-container, footer {
    display: flex;
    background: #121419;
}
#prizes, .raspadinha-box, .saldo-container, footer {
    background: #121419;
}
#prizes, * {
    padding: 0;
}
.footer a, .rodape-info a, footer a {
    text-decoration: none;
}
* {
    box-sizing: border-box;
    margin: 0;
}
body {
    color: #fff;
    font-family: Poppins, sans-serif;
    padding-bottom: 80px;
}
header {
    padding: 10px;
    text-align: center;
    position: sticky;
    top: 0;
    z-index: 100;
}
.saldo-container {
    justify-content: space-between;
    align-items: center;
    padding: 10px;
    margin: 10px;
    border-radius: 8px;
    background: #121419; /* Cor de fundo original */
}
.saldo-container span:first-child {
    color: #fff;
    font-weight: 700;
}
.saldo-container span:last-child {
    color: #f28907; /* Apenas o valor do saldo em laranja */
    font-weight: 700;
    position: relative; /* Para posicionar a animação */
    display: flex; /* Para centralizar a animação corretamente */
    align-items: center;
    gap: 5px;
}
.raspadinha-box {
    margin: 10px;
    border-radius: 8px;
    padding: 0px;
    text-align: center;
}
.btn-comprar, .btn-revelar-tudo, .btn-jogar {
    background: #f28907;
    color: #0e1015;
    padding: 12px 18px;
    border: none;
    border-radius: 6px;
    margin-top: 10px;
    width: 100%;
}
.btn-jogar {
    background: #e07f06;
    padding: 10px;
    border-radius: 6px;
    margin: 10px;
    width: calc(100% - 20px);
    border: none;
}
#prizes, canvas {
    position: absolute;
    top: 0;
    left: 0;
    border-radius: 8px;
}
.footer, footer {
    bottom: 0;
    border-top: 1px solid #222;
    z-index: 9999;
}
.banner {
    width: 100%;
    margin-top: 20px;
    padding: 0 10px;
}
.info-topo, .item {
    padding: 10px;
    text-align: center;
}
.banner img {
    width: 100%;
    border-radius: 10px;
}
footer {
    position: fixed;
    width: 100%;
    justify-content: space-around;
    padding: 10px 0;
}
footer a {
    text-align: center;
}
#scratch-card {
    position: relative;
    width: 100%;
    max-width: 320px;
    height: 320px;
    margin: 10px auto;
}
canvas {
    z-index: 2;
}
#prizes {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 5px;
    z-index: 1;
    width: 100%;
    height: 100%;
}
.info-topo {
    background-color: #121419;
    border-radius: 10px;
    margin: 10px;
}
/* A classe .ganhador só é aplicada no final */
.item.ganhador {
    border: 2px solid gold;
    box-shadow: 0 0 5px gold;
    font-weight: 700;
}
.item {
    background: #2a2d36;
    border-radius: 5px;
    position: relative;
    opacity: 0;
    transition: opacity 0.5s ease-in-out;
}
.item.revealed {
    opacity: 1;
}
.img-premio {
    width: 36px;
    margin-top: 6px;
    display: inline-block;
    filter: drop-shadow(0 0 2px #000);
}
.footer {
    position: fixed;
    width: 100%;
    background: #121419;
    display: flex;
    justify-content: space-around;
    padding: 12px 0;
}
.footer a {
    color: #aaa;
    font-size: 12px;
    text-align: center;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 3px;
}
.footer a.active {
    color: #f28907;
}
@media (max-width: 480px) {
    .cta-bloco h3, .logo {
        font-size: 16px;
    }
    .btn-depositar, .footer a, .saldo {
        font-size: 15px;
    }
    .btn-depositar {
        padding: 5px 10px;
    }
    .cta-bloco p, .ganhador, .rodape-info h4 {
        font-size: 13px;
    }
    .btn-jogar {
        font-size: 14px;
        padding: 10px 95px;
    }
    .rodape-info {
        font-size: 12px;
    }
}
.rodape-info {
    background: #0e1015;
    padding: 20px;
    font-size: 13px;
    color: #aaa;
}
.rodape-logo {
    font-family: Orbitron, sans-serif;
    font-size: 20px;
    margin-bottom: 10px;
    color: #fff;
}
.rodape-info h4 {
    color: #fff;
    margin: 15px 0 5px;
}
.rodape-info ul {
    list-style: none;
    padding: 0;
    margin: 0;
}
.rodape-info ul li {
    margin-bottom: 5px;
}
.rodape-info a {
    color: #aaa;
    font-size: 13px;
}
.rodape-info a:hover {
    text-decoration: underline;
}
.lista-premios {
    background: #0e1015;
    margin-top: 20px;
    padding: 15px;
    border-radius: 10px;
    color: #fff;
}
.lista-premios h4 {
    margin-bottom: 10px;
    color: #f28907;
    text-align: center;
}
.grid-premios {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
}
.premio-item {
    background: #2a2d36;
    border-radius: 8px;
    padding: 12px;
    text-align: center;
    box-shadow: 0 0 3px rgba(0, 0, 0, .5);
    font-size: 15px;
}
.premio-item strong {
    color: #f28907;
    font-size: 16px;
}
.premio-item small {
    color: #ccc;
    font-size: 12px;
}
/* Modal e Toast */
.modal {
    display: none;
    position: fixed;
    z-index: 10000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    backdrop-filter: blur(2px);
    -webkit-backdrop-filter: blur(2px);
    justify-content: center;
    align-items: center;
    animation: fadeIn 0.3s ease-in-out;
}
.modal.show {
    display: flex;
}
.modal-content {
    background-color: #1a1a21;
    color: #fff;
    border-radius: 12px;
    width: 90%;
    max-width: 350px;
    padding: 20px;
    box-shadow: 0 0 20px rgba(0, 0, 0, 0.5);
    text-align: center;
}
.modal-content h3 {
    margin-top: 0;
}
.modal-buttons {
    display: flex;
    justify-content: space-around;
    margin-top: 20px;
    gap: 10px;
}
.modal-buttons button {
    flex: 1;
    padding: 10px;
    border-radius: 8px;
    border: none;
    font-weight: 600;
    cursor: pointer;
}
#confirmar-btn {
    background-color: #f28907;
    color: #0e1015;
}
#cancelar-btn {
    background-color: #333;
    color: #fff;
}
#depositar-btn {
    background-color: #f28907;
    color: #0e1015;
    width: 100%;
}
#fechar-btn {
    background-color: #333;
    color: #fff;
    width: 100%;
    margin-top: 10px;
}
.toast {
    visibility: hidden;
    min-width: 250px;
    background-color: #f28907;
    color: #0e1015;
    text-align: center;
    border-radius: 8px;
    padding: 16px;
    position: fixed;
    z-index: 10001;
    left: 50%;
    bottom: 30px;
    transform: translateX(-50%);
    font-size: 17px;
    font-weight: 600;
    box-shadow: 0 0 10px rgba(0, 0, 0, 0.2);
}
.toast.show {
    visibility: visible;
    -webkit-animation: fadein 0.5s, fadeout 0.5s 2.5s;
    animation: fadein 0.5s, fadeout 0.5s 2.5s;
}
@-webkit-keyframes fadein {
    from {bottom: 0; opacity: 0;}
    to {bottom: 30px; opacity: 1;}
}
@keyframes fadein {
    from {bottom: 0; opacity: 0;}
    to {bottom: 30px; opacity: 1;}
}
@-webkit-keyframes fadeout {
    from {bottom: 30px; opacity: 1;}
    to {bottom: 0; opacity: 0;}
}
@keyframes fadeout {
    from {bottom: 30px; opacity: 1;}
    to {bottom: 0; opacity: 0;}
}

/* Alerta de Raspadinha */
#raspadinha-alerta {
    background-color: #ff4d4d;
    color: #fff;
    font-weight: 700;
    padding: 10px;
    border-radius: 8px;
    margin: 10px;
    text-align: center;
    display: none;
}
.raspadinha-box {
    position: relative;
}

/* Estilos para a animação do prêmio */
.animated-prize {
    position: absolute;
    right: 0; /* Posição à direita dentro do span */
    top: -10px; /* Posição inicial acima do saldo */
    font-weight: 700;
    color: #f28907; /* Cor laranja para destacar ganho */
    font-size: 12px;
    white-space: nowrap; /* Impede quebra de linha */
    animation: prize-up 2s forwards;
    opacity: 0;
    z-index: 100;
}
@keyframes prize-up {
    0% {
        transform: translateY(0);
        opacity: 0;
    }
    10% {
        opacity: 1;
    }
    70% {
        transform: translateY(-20px);
        opacity: 1;
    }
    100% {
        transform: translateY(-30px);
        opacity: 0;
    }
}

/* Estilos para Desktop */
@media (min-width: 768px) {
    .page-container {
        max-width: 1000px;
        margin: 0 auto;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        align-items: flex-start;
    }
    .raspadinha-area {
        order: 1;
    }
    .lista-premios {
        order: 2;
    }
    .header, .saldo-container {
        max-width: 1000px;
        margin-left: auto;
        margin-right: auto;
    }
}
</style>
</head>
<body>
<div class="loader-container" id="loader">
    <div class="loader"></div>
</div>

<script src=https://cdn.jsdelivr.net/npm/canvas-confetti@1.5.1/dist/confetti.browser.min.js></script>
<header>
<img src="images/<?= $logo ?>?v=<?= time() ?>" alt=Logo style=height:40px>
</header>
<div class=saldo-container>
    <span><strong>Seu Saldo:</strong></span>
    <span>R$ <span id="saldo-valor"><?= number_format($saldo, 2, ',', '.') ?></span></span>
</div>

<div class="page-container">
    <div class="raspadinha-area">
        <?php if (!isset($_SESSION['raspadinha_resultado'])): ?>
        <div class=raspadinha-box>
            <img src="images/<?= $imgRaspeAqui ?>?v=<?= filemtime("images/$imgRaspeAqui") ?>" alt="Raspe Aqui" style=width:100%;border-radius:8px;max-width:300px>
            <button class=btn-comprar id="btn-comprar">Comprar e Raspar (<?= $moeda ?><?= number_format($custo, 2, ',', '.') ?>)</button>
        </div>
        <?php else: ?>
        <div class=raspadinha-box>
            <div id="raspadinha-alerta">
                Você já comprou! Passe o dedo e raspe.
            </div>
            <h4 id=resultado style=display:none></h4>
            <div id=resultado-data data-text-win="<?= 'Parabéns! Você ganhou ' . $premio ?>" data-text-loss="Não foi dessa vez! Mas quem sabe a sorte esta na proxima"></div>
            <div id=scratch-card>
                <canvas id=scratchCanvas width=320 height=330></canvas>
                <div id=prizes>
                    <?php
                    $itens_marcados = [];
                    if ($ganhou) {
                        $valor_vencedor = "R$" . number_format(floatval(str_replace(['R$', ','], ['', '.'], $premio)), 2, ',', '');
                        $contador = 0;
                        foreach ($itens as $i => $valor) {
                            if ($valor === $valor_vencedor && $contador < 3) {
                                $itens_marcados[$i] = true;
                                $contador++;
                            }
                        }
                    }
                    ?>
                    <?php foreach ($itens as $i => $item):
                        preg_match('/([\d,]+)/', $item, $matches);
                        $valorLimpo = isset($matches[1]) ? str_replace(',', '.', $matches[1]) : '0.00';
                        $valorNumero = floatval($valorLimpo);
                        $valorInteiro = intval($valorNumero);
                        $caminhoImagem = "images/premios/{$valorInteiro}.png";
                    ?>
                    <div class="item" data-index="<?= $i ?>">
                        <?php
                            $valorSemCentavos = intval(floatval(str_replace(['R$', ','], ['', '.'], $item)));
                            echo "R$ " . $valorSemCentavos;
                        ?><br>
                        <img src="<?= $caminhoImagem ?>" alt=Prêmio style=width:50px;margin-top:5px>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <button class="btn-comprar" id="btn-revelar-tudo">Revelar Tudo</button>
            <button class=btn-comprar id="btn-jogar-novamente" style="margin-top: 13px; display: none;">Jogar Novamente (R$ <?= number_format($custo, 2, ',', '.') ?>)</button>
        </div>
        <?php endif; ?>
    </div>

    <div class="lista-premios">
        <h4>Prêmios possíveis:</h4>
        <div class=grid-premios>
            <?php foreach ($distribuicao as $valorPremio => $chance):
                    $valorInteiro = intval($valorPremio);
                    $imagemPremio = "images/premios/{$valorInteiro}.png";
            ?>
            <div class="premio-item">
                <img src="<?= $imagemPremio ?>" alt="Prêmio" class="img-premio">
                <div class="valor-premio">
                    R$ <?= number_format($valorPremio, 2, ',', '.') ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<div style="background-color:#0e1015;padding:30px 20px;text-align:left;color:#ccc;font-family:Arial,sans-serif">
<div style="max-width:600px;margin:0 auto">
</div>
</div>
<div class=rodape-info>
<div class=logo>
<img src="images/<?= $logo ?>?v=<?= time() ?>" alt=Logo style=height:50px>
</div>
<p>Raspa Mil é a maior e melhor plataforma de raspadinhas do Brasil</p>
<h4>Links Rápidos</h4>
<ul>
<li><a href=index.php>Início</a></li>
<li><a href=menu.php>Raspadinhas</a></li>
<li><a href=deposito.php>Depositar</a></li>
</ul>
<h4>Contato</h4>
<p>contato@raspamil.com</p>
<h4>Suporte</h4>
<p>Horário de atendimento:<br>Segunda a Sexta, 9h às 18h</p>
</div>

<div id="modal-confirmacao" class="modal">
    <div class="modal-content">
        <h3>Confirmação</h3>
        <p>Você tem certeza que deseja comprar esta raspadinha por R$ <?= number_format($custo, 2, ',', '.') ?>?</p>
        <div class="modal-buttons">
            <button id="confirmar-btn">Sim, comprar</button>
            <button id="cancelar-btn">Cancelar</button>
        </div>
    </div>
</div>

<div id="modal-saldo-insuficiente" class="modal">
    <div class="modal-content">
        <h3>Saldo Insuficiente</h3>
        <p>Seu saldo é menor que o custo da raspadinha. Por favor, faça um depósito para continuar.</p>
        <div class="modal-buttons" style="flex-direction: column;">
            <button id="depositar-btn" onclick="window.location.href='deposito.php'">Ir para Depósito</button>
            <button id="fechar-btn" onclick="fecharModal('modal-saldo-insuficiente')">Fechar</button>
        </div>
    </div>
</div>

<div id="toast-sucesso" class="toast">
    Compra realizada com sucesso!
</div>

<div style="height: 62px;"></div>
<?php include 'tabbar.php'; ?>

<script>
    // Script para esconder a tela de carregamento quando a página estiver pronta
    window.addEventListener('load', function() {
        const loader = document.getElementById('loader');
        loader.classList.add('loader-hidden');
    });

    const saldoUsuario = <?= $saldo ?>;
    const custoRaspadinha = <?= $custo ?>;
    const idRaspadinha = <?= $idRaspadinha ?>;
    const premioGanho = <?= $ganhou ? floatval(str_replace(['R$', ','], ['', '.'], $premio)) : 0.00 ?>;
    const ganhou = <?= $ganhou ? 'true' : 'false' ?>;

    // Função para mostrar modais
    function mostrarModal(id) {
        document.getElementById(id).classList.add('show');
    }

    // Função para fechar modais
    function fecharModal(id) {
        document.getElementById(id).classList.remove('show');
    }

    // Eventos para o modal de confirmação
    const btnComprar = document.getElementById('btn-comprar');
    if(btnComprar) {
        btnComprar.addEventListener('click', () => {
            if (saldoUsuario < custoRaspadinha) {
                mostrarModal('modal-saldo-insuficiente');
            } else {
                mostrarModal('modal-confirmacao');
            }
        });
    }

    const btnJogarNovamente = document.getElementById('btn-jogar-novamente');
    if(btnJogarNovamente) {
        btnJogarNovamente.addEventListener('click', () => {
            if (saldoUsuario < custoRaspadinha) {
                mostrarModal('modal-saldo-insuficiente');
            } else {
                mostrarModal('modal-confirmacao');
            }
        });
    }
    
    document.getElementById('cancelar-btn').addEventListener('click', () => {
        fecharModal('modal-confirmacao');
    });

    document.getElementById('confirmar-btn').addEventListener('click', () => {
        // Exibir toast antes de qualquer coisa
        const toast = document.getElementById('toast-sucesso');
        toast.classList.add('show');

        // Adicionar um atraso para dar tempo de o toast aparecer
        setTimeout(() => {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `raspadinhas.php?id=${idRaspadinha}`;
            document.body.appendChild(form);
            form.submit();
        }, 1500);
    });

    // Se o PHP retornar erro de saldo insuficiente, mostrar o modal
    const saldoInsuficiente = <?= $saldo_insuficiente ? 'true' : 'false' ?>;
    if(saldoInsuficiente) {
        window.addEventListener('load', () => {
            mostrarModal('modal-saldo-insuficiente');
        });
    }

    // Lógica para a raspadinha
    const alerta = document.getElementById('raspadinha-alerta');
    const scratchCanvas = document.getElementById('scratchCanvas');
    const prizeItems = document.querySelectorAll('.item');
    const saldoValor = document.getElementById('saldo-valor');
    const btnRevelarTudo = document.getElementById('btn-revelar-tudo');

    if (alerta && scratchCanvas) {
        let hasScratched = false;
        let isComplete = false;
        const ctx = scratchCanvas.getContext('2d');
        const img = new Image();
        img.src = 'images/<?= $imgBannerGame ?>?v=<?= filemtime("images/$imgBannerGame") ?>';

        img.onload = () => {
            ctx.drawImage(img, 0, 0, scratchCanvas.width, scratchCanvas.height);
            alerta.style.display = 'block';
        };

        const reveal = (x, y) => {
            const size = 30;
            ctx.globalCompositeOperation = 'destination-out';
            ctx.beginPath();
            ctx.arc(x, y, size, 0, 2 * Math.PI);
            ctx.fill();
        };
        
        const finishGame = () => {
            if (isComplete) return;
            isComplete = true;

            // Remove a imagem de raspadinha para revelar o fundo
            ctx.clearRect(0, 0, scratchCanvas.width, scratchCanvas.height);

            const resultadoDiv = document.getElementById('resultado');
            const resultadoData = document.getElementById('resultado-data');
            const btnJogarNovamente = document.getElementById('btn-jogar-novamente');
            const btnRevelarTudo = document.getElementById('btn-revelar-tudo');
            
            if (ganhou) {
                resultadoDiv.innerText = resultadoData.getAttribute('data-text-win');
                resultadoDiv.style.color = '#f28907';
                confetti({
                    particleCount: 150,
                    spread: 100
                });
                // Adiciona o contorno de ganhador APENAS no final
                const valorVencedor = "<?= "R$" . number_format(floatval(str_replace(['R$', ','], ['', '.'], $premio)), 2, ',', '') ?>";
                let contador = 0;
                prizeItems.forEach(item => {
                    const valorItem = item.innerText.trim().replace('R$ ', '').replace(',', '.');
                    const valorPremio = valorVencedor.trim().replace('R$ ', '').replace(',', '.');
                    
                    if (valorItem === valorPremio && contador < 3) {
                        item.classList.add('ganhador');
                        contador++;
                    }
                });
            } else {
                resultadoDiv.innerText = resultadoData.getAttribute('data-text-loss');
                resultadoDiv.style.color = '#ff4d4d';
            }

            // Envia os dados do resultado para o PHP para atualizar o saldo
            fetch('update_saldo.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    ganhou: ganhou,
                    premio: premioGanho,
                    custo: custoRaspadinha,
                    idRaspadinha: idRaspadinha
                })
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    // Mostra a animação do prêmio ganho
                    if (ganhou && premioGanho > 0) {
                        showPrizeAnimation(premioGanho);
                    }

                    // Atualiza o saldo exibido na página sem recarregar
                    if (saldoValor) {
                        saldoValor.innerText = parseFloat(data.novo_saldo).toFixed(2).replace('.', ',');
                    }
                }
            });

            resultadoDiv.style.display = 'block';
            btnJogarNovamente.style.display = 'block';
            btnRevelarTudo.style.display = 'none'; // Esconde o botão de revelar tudo
        };

        const getScratchedPercentage = () => {
            const pixels = ctx.getImageData(0, 0, scratchCanvas.width, scratchCanvas.height).data;
            let scratchedPixels = 0;
            for (let i = 0; i < pixels.length; i += 4) {
                if (pixels[i + 3] === 0) {
                    scratchedPixels++;
                }
            }
            return (scratchedPixels / (scratchCanvas.width * scratchCanvas.height)) * 100;
        };
        
        const revealPrizes = () => {
            const scratchCardRect = scratchCanvas.getBoundingClientRect();
            prizeItems.forEach(item => {
                const itemRect = item.getBoundingClientRect();
                
                // Converte as coordenadas do item para o contexto do canvas
                const canvasX = itemRect.left - scratchCardRect.left;
                const canvasY = itemRect.top - scratchCardRect.top;

                const imageData = ctx.getImageData(canvasX, canvasY, itemRect.width, itemRect.height);
                const pixels = imageData.data;
                let scratchedPixels = 0;
                for (let j = 0; j < pixels.length; j += 4) {
                    if (pixels[j + 3] === 0) {
                        scratchedPixels++;
                    }
                }
                const percentRevealed = (scratchedPixels / (itemRect.width * itemRect.height)) * 100;

                if (percentRevealed > 10) { 
                    item.classList.add('revealed');
                }
            });
        };

        const handleScratchStart = () => {
            if (!hasScratched) {
                alerta.style.display = 'none';
                hasScratched = true;
                btnRevelarTudo.style.display = 'block'; // Mostra o botão após o primeiro arranhão
            }
        };

        const showPrizeAnimation = (prize) => {
            if (prize > 0) {
                const prizeElement = document.createElement('div');
                prizeElement.className = 'animated-prize';
                prizeElement.innerText = `+${parseFloat(prize).toFixed(2).replace('.', ',')}`;
                
                const saldoSpan = document.querySelector('.saldo-container span:last-child');
                saldoSpan.appendChild(prizeElement);

                prizeElement.addEventListener('animationend', () => {
                    prizeElement.remove();
                });
            }
        };

        const handleScratching = (e) => {
            e.preventDefault();
            const rect = scratchCanvas.getBoundingClientRect();
            let x, y;
            if (e.touches) {
                x = e.touches[0].clientX - rect.left;
                y = e.touches[0].clientY - rect.top;
            } else {
                x = e.clientX - rect.left;
                y = e.clientY - rect.top;
            }
            reveal(x, y);

            if (!isComplete) {
                revealPrizes(); 
                const percent = getScratchedPercentage();

                if (percent >= 90) { 
                    finishGame();
                }
            }
        };

        // Nova função para revelar tudo
        const revelarTudo = () => {
            if (isComplete) return;

            // Simula o "raspar" completamente
            ctx.clearRect(0, 0, scratchCanvas.width, scratchCanvas.height);
            prizeItems.forEach(item => {
                item.classList.add('revealed');
            });
            
            finishGame();
        };

        // Adiciona o evento de clique ao botão "Revelar Tudo"
        btnRevelarTudo.addEventListener('click', revelarTudo);

        scratchCanvas.addEventListener('mousedown', (e) => {
            handleScratchStart();
            scratchCanvas.addEventListener('mousemove', handleScratching);
        });
        scratchCanvas.addEventListener('mouseup', () => {
            scratchCanvas.removeEventListener('mousemove', handleScratching);
        });
        scratchCanvas.addEventListener('touchstart', (e) => {
            handleScratchStart();
            scratchCanvas.addEventListener('touchmove', handleScratching);
        });
        scratchCanvas.addEventListener('touchend', () => {
            scratchCanvas.removeEventListener('touchmove', handleScratching);
        });
    }
</script>

<?php
unset($_SESSION["raspadinha_resultado"]);
ob_end_flush();
?>
</body>
</html>