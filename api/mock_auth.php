<?php
// API Simuladora de Autenticación Externa (Módulo de Universidad)
header("Content-Type: application/json; charset=UTF-8");

// Obtener datos recibidos (soporta POST tradicional y JSON)
$input_raw = file_get_contents("php://input");
$data = json_decode($input_raw, true);

if (!$data) {
    $data = $_POST;
}

$nombreusuario = isset($data['nombreusuario']) ? trim($data['nombreusuario']) : '';
$password = isset($data['password']) ? trim($data['password']) : '';
$empresaid = isset($data['empresaid']) ? intval($data['empresaid']) : 0;

// Validar que los campos no estén vacíos
if (empty($nombreusuario) || empty($password) || $empresaid <= 0) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Faltan parámetros requeridos: nombreusuario, password o empresaid."
    ]);
    exit();
}

// Cuentas de usuario registradas con sus respectivas empresas y roles (Contraseña de prueba general: 12345)
$usuarios_permitidos = [
    'juan' => [
        'password' => '12345',
        'nombreusuario' => 'Juan Pérez (Administrador)',
        'rol' => 'admin',
        'empresaid' => 1
    ],
    'ana' => [
        'password' => '12345',
        'nombreusuario' => 'Ana Gómez (Colaborador)',
        'rol' => 'colaborador',
        'empresaid' => 1
    ],
    'carlos' => [
        'password' => '12345',
        'nombreusuario' => 'Carlos Ruíz (Administrador)',
        'rol' => 'admin',
        'empresaid' => 2
    ],
    'maria' => [
        'password' => '12345',
        'nombreusuario' => 'María López (Colaborador)',
        'rol' => 'colaborador',
        'empresaid' => 2
    ]
];

// Validar credenciales
if (array_key_exists(strtolower($nombreusuario), $usuarios_permitidos)) {
    $user_info = $usuarios_permitidos[strtolower($nombreusuario)];
    
    // Comprobar contraseña y correspondencia de empresaid
    if ($user_info['password'] === $password && $user_info['empresaid'] === $empresaid) {
        http_response_code(200);
        echo json_encode([
            "success" => true,
            "user" => [
                "idusuario" => strtolower($nombreusuario),
                "nombreusuario" => $user_info['nombreusuario'],
                "rol" => $user_info['rol'],
                "empresaid" => $user_info['empresaid']
            ]
        ]);
        exit();
    }
} else {
    // Para facilitar pruebas dinámicas con otros usuarios académicos:
    // Si la contraseña es "12345" y el usuario no está en la lista de arriba, lo permitiremos como Colaborador.
    if ($password === '12345') {
        http_response_code(200);
        echo json_encode([
            "success" => true,
            "user" => [
                "idusuario" => strtolower($nombreusuario),
                "nombreusuario" => ucwords($nombreusuario) . " (Invitado)",
                "rol" => "colaborador",
                "empresaid" => $empresaid
            ]
        ]);
        exit();
    }
}

// Si la autenticación falla
http_response_code(401);
echo json_encode([
    "success" => false,
    "message" => "Credenciales incorrectas o el ID de empresa no coincide."
]);
exit();
