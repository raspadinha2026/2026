<?php
session_start();
require 'db.php';

define('MAX_TENTATIVAS', 5);
define('BLOQUEIO_MINUTOS', 5);

$erro = '';
if (isset($_SESSION['tentativas']) && $_SESSION['tentativas'] >= MAX_TENTATIVAS) {
    $ultimaTentativa = $_SESSION['ultima_tentativa'] ?? time();
    $tempoRestante = ($ultimaTentativa + BLOQUEIO_MINUTOS * 60) - time();

    if ($tempoRestante > 0) {
        $erro = "Muitas tentativas falhas. Tente novamente em " . ceil($tempoRestante / 60) . " minuto(s).";
    } else {
        $_SESSION['tentativas'] = 0;
        unset($_SESSION['ultima_tentativa']);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($erro)) {
    $email = trim($_POST['email']);
    $senha = $_POST['senha'];

    $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
    $stmt->execute([$email]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($senha, $admin['senha'])) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        $_SESSION['admin_id'] = $admin['id'];

        unset($_SESSION['tentativas'], $_SESSION['ultima_tentativa']);

        header("Location: painel_admin");
        exit;
    } else {
        $_SESSION['tentativas'] = ($_SESSION['tentativas'] ?? 0) + 1;
        $_SESSION['ultima_tentativa'] = time();

        $erro = "Credenciais inválidas.";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Login Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            background-color: #0e1015;
            color: #fff;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .login-container {
            max-width: 400px;
            width: 100%;
            margin: 20px;
            padding: 20px;
            background: #121419;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.5);
            text-align: center;
        }
        .login-container h2 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 20px;
            color: #fff;
        }
        .login-container input {
            width: 100%;
            padding: 12px;
            margin-bottom: 15px;
            background: #151515;
            border: 1px solid #333;
            border-radius: 8px;
            color: #fff;
            font-size: 16px;
            box-sizing: border-box;
        }
        .login-container input::placeholder {
            color: #aaa;
        }
        .login-container button {
            width: 100%;
            padding: 15px;
            background-color: #00e880;
            color: #121419;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        .login-container button:hover {
            background-color: #00c26d;
        }

        /* Estilo para o Toast */
        .toast {
            position: fixed;
            top: 20px;
            right: 20px;
            background-color: #ff4d4d;
            color: #fff;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);
            display: none;
            z-index: 1000;
            opacity: 0;
            transition: opacity 0.3s ease-in-out;
        }
        .toast.show {
            display: block;
            opacity: 1;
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
            border-top: 8px solid #00e880; /* Cor da animação */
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
    </style>
</head>
<body>

    <div class="loader-container" id="loader">
        <div class="loader"></div>
    </div>
    
    <div class="login-container">
        <h2>Login Admin</h2>
        <form method="POST">
            <input type="email" name="email" placeholder="E-mail" required>
            <input type="password" name="senha" placeholder="Senha" required>
            <button type="submit">Entrar</button>
        </form>
    </div>
    
    <div id="toast" class="toast"></div>

    <script>
        // Função para mostrar o toast
        function showToast(message) {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.classList.add('show');
            setTimeout(() => {
                toast.classList.remove('show');
            }, 3000); // O toast desaparecerá após 3 segundos
        }

        // Verifica se há uma mensagem de erro PHP e a exibe no toast
        <?php if (isset($erro) && !empty($erro)): ?>
            showToast("<?= htmlspecialchars($erro) ?>");
        <?php endif; ?>

        // Script para esconder a tela de carregamento quando a página terminar de carregar
        window.addEventListener('load', function() {
            const loader = document.getElementById('loader');
            loader.classList.add('loader-hidden');
        });
    </script>
</body>
</html>