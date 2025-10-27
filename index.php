<?php
// Configuración de la base de datos
$db_config = [
    'host' => getenv('DB_HOST') ?: '10.0.0.4',
    'port' => getenv('DB_PORT') ?: 5432,
    'dbname' => getenv('DB_NAME') ?: 'postgres',
    'user' => getenv('DB_USER') ?: 'gmatute',
    'password' => getenv('DB_PASSWORD') ?: 'Luisangel2479+'
];

// Conexión a PostgreSQL
function connectDB($config) {
    $conn_string = "host={$config['host']} port={$config['port']} dbname={$config['dbname']} user={$config['user']} password={$config['password']} sslmode=require";
    return pg_connect($conn_string);
}

// Ejecutar consultas seguras
function executeQuery($query, $params = []) {
    global $db_config;
    $conn = connectDB($db_config);
    if (!$conn) return ['success' => false, 'error' => pg_last_error()];

    $result = pg_query_params($conn, $query, $params);
    if (!$result) {
        $error = pg_last_error($conn);
        pg_close($conn);
        return ['success' => false, 'error' => $error];
    }

    $data = [];
    while ($row = pg_fetch_assoc($result)) {
        $data[] = $row;
    }

    pg_close($conn);
    return ['success' => true, 'data' => $data, 'rowCount' => count($data)];
}

// Crear tabla usuarios si no existe
executeQuery("
    CREATE TABLE IF NOT EXISTS usuarios (
        id SERIAL PRIMARY KEY,
        username VARCHAR(255) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

// Procesar solicitudes de registro o login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $action = $_POST['action'] ?? '';
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($action === 'register') {
        if (empty($username) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Todos los campos son obligatorios']);
            exit;
        }

        // Verificar si ya existe
        $check = executeQuery("SELECT * FROM usuarios WHERE username = $1", [$username]);
        if ($check['rowCount'] > 0) {
            echo json_encode(['success' => false, 'message' => 'El usuario ya está registrado']);
            exit;
        }

        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $insert = executeQuery("INSERT INTO usuarios (username, password) VALUES ($1, $2)", [$username, $hashed]);

        if ($insert['success']) {
            echo json_encode(['success' => true, 'message' => '✅ Usuario registrado correctamente']);
        } else {
            echo json_encode(['success' => false, 'message' => '❌ Error al registrar usuario']);
        }
        exit;
    }

    if ($action === 'login') {
        if (empty($username) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Todos los campos son obligatorios']);
            exit;
        }

        $result = executeQuery("SELECT * FROM usuarios WHERE username = $1", [$username]);
        if ($result['rowCount'] === 0) {
            echo json_encode(['success' => false, 'message' => '❌ Usuario no registrado']);
            exit;
        }

        $user = $result['data'][0];
        if (password_verify($password, $user['password'])) {
            echo json_encode(['success' => true, 'message' => '✅ Inicio de sesión exitoso']);
        } else {
            echo json_encode(['success' => false, 'message' => '❌ Contraseña incorrecta']);
        }
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login y Registro | PostgreSQL PHP</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea, #764ba2);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            width: 400px;
            text-align: center;
        }
        h1 {
            color: #333;
            margin-bottom: 15px;
        }
        input {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 14px;
        }
        button {
            background: #667eea;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            width: 100%;
            margin-top: 10px;
        }
        button:hover {
            background: #5568d3;
        }
        .msg {
            margin-top: 20px;
            padding: 12px;
            border-radius: 8px;
            display: none;
        }
        .msg.success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        .msg.error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        .section {
            margin-top: 30px;
            border-top: 2px solid #e9ecef;
            padding-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔐 Iniciar Sesión</h1>
        <input type="text" id="loginUser" placeholder="Usuario" required>
        <input type="password" id="loginPass" placeholder="Contraseña" required>
        <button onclick="login()">Ingresar</button>

        <div class="section">
            <h1>🆕 Registrar Nuevo Usuario</h1>
            <input type="text" id="regUser" placeholder="Nuevo usuario" required>
            <input type="password" id="regPass" placeholder="Contraseña" required>
            <button onclick="register()">Registrar</button>
        </div>

        <div id="msgBox" class="msg"></div>
    </div>

    <script>
        async function apiCall(data) {
            const formData = new FormData();
            for (const key in data) formData.append(key, data[key]);

            const res = await fetch('', { method: 'POST', body: formData });
            return await res.json();
        }

        function showMessage(msg, success = true) {
            const box = document.getElementById('msgBox');
            box.innerHTML = msg;
            box.className = success ? 'msg success' : 'msg error';
            box.style.display = 'block';
        }

        async function register() {
            const username = document.getElementById('regUser').value.trim();
            const password = document.getElementById('regPass').value.trim();
            const data = await apiCall({ action: 'register', username, password });
            showMessage(data.message, data.success);
        }

        async function login() {
            const username = document.getElementById('loginUser').value.trim();
            const password = document.getElementById('loginPass').value.trim();
            const data = await apiCall({ action: 'login', username, password });
            showMessage(data.message, data.success);
        }
    </script>
</body>
</html>
