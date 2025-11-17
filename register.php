<?php
ini_set('session.gc_maxlifetime', 7200);
session_set_cookie_params(7200);

session_start();
require 'db.php';

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome']);
    $telefone = preg_replace('/\D/', '', $_POST['telefone']);
    $email = trim($_POST['email']);
    $senha = $_POST['senha'];
    $codigoConvite = $_POST['codigo_convite'] ?? null;

    if (empty($nome) || empty($telefone) || empty($email) || empty($senha)) {
        $erro = "Por favor, preencha todos os campos.";
    } else {
        // Verifica se o telefone já existe
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE REPLACE(REPLACE(REPLACE(REPLACE(telefone, '(', ''), ')', ''), '-', ''), ' ', '') = ?");
        $stmt->execute([$telefone]);
        if ($stmt->fetchColumn() > 0) {
            $erro = "Telefone já cadastrado.";
        } else {
            // Criptografa a senha
            $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
            $saldoInicial = 0.00;

            // Insere o novo usuário no banco de dados
            $stmt = $pdo->prepare("INSERT INTO usuarios (nome, telefone, email, senha, saldo, codigo_convite) VALUES (?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$nome, $telefone, $email, $senhaHash, $saldoInicial, $codigoConvite])) {
                // Inicia a sessão para o novo usuário
                $id = $pdo->lastInsertId();
                $_SESSION['usuario_id'] = $id;
                $_SESSION['usuario_nome'] = $nome;
                
                header("Location: index.php");
                exit;
            } else {
                $erro = "Erro ao cadastrar usuário. Tente novamente.";
            }
        }
    }
}

$jsonFile = __DIR__ . '/imagens_menu.json';
$imagens = file_exists($jsonFile) ? json_decode(file_get_contents($jsonFile), true) : [];

$logo = $imagens['logo'] ?? 'logo.png';
$codigoConviteUrl = htmlspecialchars($_GET['ref'] ?? '');
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>
    <style>
        :root {
            --primary-color: #00e880;
            --secondary-color: #1a1a21;
            --text-color-light: #fff;
            --text-color-dark: #0e1015;
            --danger-color: #e74c3c;
            --card-bg: #1a1a21;
            --shadow: 0 4px 10px rgba(0, 0, 0, 0.5);
            --radius: 12px;
            --transition: 0.3s ease;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #0e1015;
            color: var(--text-color-light);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
            box-sizing: border-box; 
        }

        .form-box {
            background: var(--card-bg);
            border-radius: var(--radius);
            padding: 40px;
            box-shadow: var(--shadow);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }

        .logo {
            margin-bottom: 20px;
        }
        
        .logo img {
            height: 60px;
            margin-bottom: 20px;
        }

        h2 {
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--primary-color);
        }

        p {
            font-size: 14px;
            color: #ccc;
            margin-bottom: 30px;
        }

        .input-group {
            position: relative;
            margin-bottom: 20px;
        }

        .input-group input {
            width: 100%;
            padding: 12px 12px 12px 40px;
            background-color: #2a2d36;
            border: 1px solid #333;
            border-radius: 8px;
            color: var(--text-color-light);
            font-size: 16px;
            transition: var(--transition);
            box-sizing: border-box;
        }
        
        .input-group input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(0, 232, 128, 0.2);
        }

        .input-group .icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #555;
            transition: var(--transition);
        }

        .input-group input:focus + .icon {
            color: var(--primary-color);
        }
        
        button[type="submit"] {
            width: 100%;
            padding: 12px;
            background-color: var(--primary-color);
            border: none;
            border-radius: 8px;
            color: var(--text-color-dark);
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        button[type="submit"]:hover {
            opacity: 0.9;
        }
        
        button[type="submit"]:disabled {
            background-color: #555;
            cursor: not-allowed;
        }

        .footer-text {
            margin-top: 25px;
            font-size: 14px;
            color: #aaa;
        }

        .footer-text a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
        }
        
        .footer-text a:hover {
            text-decoration: underline;
        }

        /* Spinner CSS */
        .spinner {
            border: 4px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top: 4px solid var(--text-color-dark);
            width: 24px;
            height: 24px;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Toast CSS */
        .toast {
            visibility: hidden;
            min-width: 250px;
            background-color: var(--danger-color);
            color: var(--text-color-light);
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

        @keyframes fadein { from { bottom: 0; opacity: 0; } to { bottom: 30px; opacity: 1; } }
        @keyframes fadeout { from { bottom: 30px; opacity: 1; } to { bottom: 0; opacity: 0; } }

        /* Media query para telas menores */
        @media (max-width: 480px) {
            body {
                padding: 0;
            }
            .form-box {
                padding: 30px 20px;
                border-radius: 0;
                max-width: 100%;
                min-height: 100vh;
                display: flex;
                flex-direction: column;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="form-box">
        <div class="logo">
            <img src="images/<?= $logo ?>?v=<?= time() ?>" alt="Logo">
        </div>
        <h2>Crie sua conta!</h2>
        <p>Preencha os dados abaixo para começar a <br>jogar e ganhar prêmios.</p>

        <form method="post" id="registerForm">
            <div class="input-group">
                <span class="icon"><i class="fas fa-user"></i></span>
                <input type="text" name="nome" placeholder="Seu nome" required>
            </div>
            <div class="input-group">
                <span class="icon"><i class="fas fa-phone"></i></span>
                <input type="text" name="telefone" placeholder="(00) 00000-0000" required>
            </div>
            <div class="input-group">
                <span class="icon"><i class="fas fa-envelope"></i></span>
                <input type="email" name="email" placeholder="Seu e-mail" required>
            </div>
            <div class="input-group">
                <span class="icon"><i class="fas fa-lock"></i></span>
                <input type="password" name="senha" placeholder="Sua senha" required>
            </div>
            <div class="input-group">
                <span class="icon"><i class="fas fa-gift"></i></span>
                <input type="text" name="codigo_convite" placeholder="Código de convite (opcional)" value="<?= $codigoConviteUrl ?>">
            </div>
            
            <button type="submit" id="registerButton">
                <span>Cadastrar</span>
            </button>
            <div class="footer-text">
                Já tem uma conta? <a href="login.php">Fazer login</a>
            </div>
        </form>
    </div>

    <?php if (!empty($erro)): ?>
        <div id="toast" class="toast show"><?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <script>
        $(document).ready(function() {
            $('input[name="telefone"]').mask('(00) 00000-0000');

            const registerForm = $('#registerForm');
            const registerButton = $('#registerButton');
            const buttonText = registerButton.find('span');
            
            registerForm.on('submit', function(e) {
                e.preventDefault(); 
                
                registerButton.prop('disabled', true);
                buttonText.html('<div class="spinner"></div>');

                setTimeout(() => {
                    e.target.submit(); 
                }, 1500); 
            });
            
            const toast = document.getElementById('toast');
            if(toast) {
                setTimeout(() => {
                    toast.classList.remove('show');
                }, 3000);
            }
        });
    </script>
</body>
</html>