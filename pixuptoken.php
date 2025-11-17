<?php

// Incluir o arquivo de segredos
$secrets = require 'secrets.php';

// Acessar as credenciais da API PixUp do array de segredos
$CLIENT_ID = $secrets['PIXUP_CLIENT_ID'];
$CLIENT_SECRET = $secrets['PIXUP_CLIENT_SECRET'];

// Gerar a string base64 com client_id:client_secret
$credentials = base64_encode($CLIENT_ID . ':' . $CLIENT_SECRET);

// Inicializar o curl para chamar o endpoint de token
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => 'https://api.pixupbr.com/v2/oauth/token',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'Authorization: Basic ' . $credentials,
        'Accept: application/json'
    ]
]);

// Executar a requisição
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// Exibir resultados para diagnóstico
echo "HTTP Status Code: $http_code\n";
echo "Resposta da API:\n$response\n";

// Tentar decodificar JSON para pegar token
$data = json_decode($response, true);

if (isset($data['access_token'])) {
    echo "\nToken gerado com sucesso:\n" . $data['access_token'] . "\n";
} else {
    echo "\nNão foi possível gerar o token. Verifique as credenciais e a conexão.\n";
}
?>