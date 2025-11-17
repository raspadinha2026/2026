<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    /* Estilo para remover o destaque de clique em dispositivos móveis */
    * {
        -webkit-tap-highlight-color: transparent;
        -webkit-touch-callout: none;
    }
    .footer {
        position: fixed;
        bottom: 0;
        left: 0;
        width: 100%;
        background-color: #1a1a21;
        color: #fff;
        display: flex;
        justify-content: space-around;
        align-items: center;
        padding: 6px 0;
        box-shadow: 0 -4px 10px rgba(0, 0, 0, 0.3);
        z-index: 1000;
        height: 62px;
        box-sizing: border-box;
    }
    .footer a {
        color: #fff;
        text-decoration: none;
        text-align: center;
        flex: 1;
        transition: color 0.3s ease;
        padding: 5px 0;
        border-radius: 10px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        position: relative;
    }
    .footer a:hover {
        color: #f28907;
    }
    .footer a.active {
        color: #f28907;
        font-weight: bold;
    }
    .footer a.active::before {
        content: '';
        position: absolute;
        top: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 60%;
        height: 3px;
        background-color: #f28907;
        border-radius: 2px;
        animation: active-line 0.5s ease forwards;
    }
    .footer i {
        font-size: 18px;
        margin-bottom: 2px;
        display: block;
    }
    .footer div {
        font-size: 11px;
        line-height: 1.2;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    @keyframes active-line {
        from { width: 0; }
        to { width: 60%; }
    }
</style>
<div class="footer">
    <a href="index" id="tab-inicio">
        <div><i class="fas fa-house"></i><br>Início</div>
    </a>
    <a href="menu" id="tab-raspadinhas">
        <div><i class="fas fa-dice"></i><br>Raspadinhas</div>
    </a>
    <a href="deposito" id="tab-depositar">
        <div><i class="fas fa-money-bill-wave"></i><br>Depositar</div>
    </a>
    <a href="afiliado" id="tab-indique">
        <div><i class="fas fa-user-plus"></i><br>Indique</div>
    </a>
    <a href="perfil" id="tab-perfil">
        <div><i class="fas fa-user"></i><br>Perfil</div>
    </a>
</div>

<script src="tabbar.js"></script>