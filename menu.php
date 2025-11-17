<?php
session_start();
require 'db.php';

// Carrega o arquivo de segredos
$secrets = require 'secrets.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT nome, saldo FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['usuario_id']]);
$usuario = $stmt->fetch();

// Carrega imagens do banco de dados
$stmt_imgs = $pdo->query("SELECT nome, caminho_imagem FROM admin_imagens");
$admin_imagens = $stmt_imgs->fetchAll(PDO::FETCH_KEY_PAIR);
$logo = $admin_imagens['logo'] ?? 'logo.png';
$emailContato = $secrets['CONTACT_EMAIL'];
?>

<!doctype html>
<html lang=pt-BR>
<head>
    <meta charset=UTF-8>
    <title>Raspadinhas</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel=stylesheet>
    <link rel=stylesheet href=/css/Gp5kUo2H.css>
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

        /* Estilos para o cabeçalho e saldo */
        .header {
            background: #121419;
            color: #fff;
            padding: 10px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .saldo-depositar {
            display: flex;
            align-items: center;
            gap: 10px; /* Espaço entre o saldo e o botão */
        }
        .saldo-depositar .saldo {
            background-color: #ff9100; /* Fundo laranja APENAS para o saldo */
            color: #fff;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 8px;
            white-space: nowrap;
        }
        .btn-depositar {
            background-color: #f28907;
            color: #121419;
            font-weight: 700;
            padding: 8px 16px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            white-space: nowrap;
            transition: background-color 0.2s;
        }
        .btn-depositar:hover {
            background-color: #d47b0a;
        }

        /* ------------------- Layout para Desktop ------------------- */
        @media (min-width: 768px) {
            .header, .container, .rodape-info {
                max-width: 1200px;
                margin: 0 auto;
            }
            .header {
                padding: 20px;
            }
            .container {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 20px;
                margin-top: 20px;
            }
            .raspadinha-card {
                display: flex;
                align-items: center;
                gap: 20px;
                text-align: left;
            }
            .raspadinha-card img {
                width: 250px; /* Tamanho maior para a imagem no desktop */
                height: auto;
            }
            .raspadinha-card .raspadinha-info {
                flex: 1;
            }
            .rodape-info {
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                gap: 20px;
                text-align: left;
                padding: 20px 0;
            }
            .rodape-info h4 {
                margin-top: 0;
            }
        }

        /* Estilos para os cards de raspadinha */
        .raspadinha-card {
            background: #1e1f29;
            border-radius: 12px;
            box-shadow: 0 0 15px rgba(0,0,0,0.5);
            padding: 20px;
            margin-bottom: 20px;
        }
        .raspadinha-card .valor-label {
            background-color: #f28907; /* Cor alterada */
            color: #121419; /* Cor alterada */
        }
        .raspadinha-card .raspadinha-titulo {
            color: #f28907; /* Cor alterada */
            font-weight: 700;
        }
        .raspadinha-card .premio-max {
            color: #ccc;
        }
        .raspadinha-card .btn-jogar {
            background-color: #f28907; /* Cor alterada */
            color: #121419; /* Cor alterada */
            font-weight: 700;
            transition: background-color 0.2s;
        }
        .raspadinha-card .btn-jogar:hover {
            background-color: #d47b0a; /* Cor alterada */
        }

    </style>

</head>
<body>

<div class="loader-container" id="loader">
    <div class="loader"></div>
</div>

<div class=header>
    <div class=logo>
        <img src="images/<?= $logo ?>?v=<?= time() ?>" alt=Logo style=height:40px>
    </div>
    <div class=saldo-depositar>
        <span class=saldo>R$ <?= number_format($usuario['saldo'], 2, ',', '.') ?></span>
        <button class=btn-depositar onclick='window.location.href="deposito"'> Depositar</button>
    </div>
</div>
<div class=container>
    <h2 style=margin-left:5px>Raspadinhas</h2>
    <?php
    // Consulta para buscar todas as raspadinhas ativas do banco de dados
    $stmt_raspadinhas = $pdo->prepare("SELECT id, nome, valor, descricao, premio_max, imagem FROM raspadinhas_config WHERE ativa = 1 ORDER BY valor ASC");
    $stmt_raspadinhas->execute();
    $raspadinhas_db = $stmt_raspadinhas->fetchAll(PDO::FETCH_ASSOC);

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
                    <button class="btn-jogar" data-id="' . htmlspecialchars($r['id']) . '">JOGAR AGORA →</button>
                </div>
            </div>
            ';
        }
    } else {
        echo '<p style="text-align:center; color:#ccc;">Nenhuma raspadinha disponível no momento. Volte mais tarde!</p>';
    }
    ?>
</div>
<div class=rodape-info>
    <div class=logo>
        <img src="images/<?= $logo ?>?v=<?= time() ?>" alt=Logo style=height:50px>
    </div>
    <p>Raspe Mil é a maior e melhor plataforma de raspadinhas do Brasil</p>
    <h4>Links Rápidos</h4>
    <ul>
        <li><a href=index.php>Início</a></a></li>
        <li><a href=menu.php>Raspadinhas</a></li>
        <li><a href=deposito.php>Depositar</a></li>
    </ul>
    <h4>Contato</h4>
    <p><?= htmlspecialchars($emailContato) ?></p>
    <h4>Suporte</h4>
    <p>Horário de atendimento:<br>Segunda a Sexta, 9h às 18h</p>
</div>

<div style="height: 62px;"></div>

<?php include 'tabbar.php'; ?>

<script>
    // Script para esconder a tela de carregamento quando a página estiver pronta
    window.addEventListener('load', function() {
        const loader = document.getElementById('loader');
        loader.classList.add('loader-hidden');
    });

    // Seleciona todos os botões com a classe 'btn-jogar'
    const jogarButtons = document.querySelectorAll('.btn-jogar');

    jogarButtons.forEach(button => {
        button.addEventListener('click', (event) => {
            // Previne o comportamento padrão do link (redirecionamento imediato)
            event.preventDefault();

            const button = event.target;
            const raspadinhaId = button.getAttribute('data-id');

            // Desabilita o botão
            button.disabled = true;

            // Altera o texto do botão para o spinner
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Carregando...';

            // Atraso de 1.5 segundos antes de redirecionar
            setTimeout(() => {
                window.location.href = `raspadinhas.php?id=${raspadinhaId}`;
            }, 500);
        });
    });
</script>

</body>
</html>