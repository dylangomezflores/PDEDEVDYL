<?php
// ia.php
function llamar_a_openai($prompt, $ultimo_mensaje_ia = null, $mensaje_usuario = null) {
    $api_key = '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';
    $url = 'https://api.openai.com/v1/chat/completions';
    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $api_key
    ];

    $messages = [];
    // Mensaje de sistema (el prompt largo)
    $messages[] = [
        'role' => 'system',
        'content' => $prompt
    ];
    // Si hay mensaje anterior de la IA, agregarlo
    if ($ultimo_mensaje_ia) {
        $messages[] = [
            'role' => 'assistant',
            'content' => $ultimo_mensaje_ia
        ];
    }
    // Mensaje nuevo del usuario
    if ($mensaje_usuario) {
        $messages[] = [
            'role' => 'user',
            'content' => $mensaje_usuario
        ];
    }

    $data = [
        'model' => 'gpt-4o-mini',
        'messages' => $messages,
        'max_tokens' => 3000,
        'temperature' => 0.6
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if (curl_errno($ch)) {
        $error_msg = curl_error($ch);
        curl_close($ch);
        return ['error' => $error_msg];
    }
    curl_close($ch);
    $result = json_decode($response, true);
    if ($http_code !== 200 || !isset($result['choices'][0]['message']['content'])) {
        return ['error' => $result['error']['message'] ?? 'Error desconocido'];
    }
    return [
        'respuesta' => $result['choices'][0]['message']['content'],
        'raw' => $result
    ];
}
