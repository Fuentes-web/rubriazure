<?php
// Configuración de la base de datos
$db_config = [
    'host' => getenv('DB_HOST') ?: '10.0.0.4',
    'port' => getenv('DB_PORT') ?: 5432,
    'dbname' => getenv('DB_NAME') ?: 'postgres',
    'user' => getenv('DB_USER') ?: 'gmatute',
    'password' => getenv('DB_PASSWORD') ?: 'Luisangel2479+'
];

// Función para conectar a PostgreSQL
function connectDB($config) {
    $conn_string = "host={$config['host']} port={$config['port']} dbname={$config['dbname']} user={$config['user']} password={$config['password']} sslmode=require";
    return pg_connect($conn_string);
}

// Función para ejecutar consultas seguras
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

// Procesar solicitudes AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'test-connection':
                testConnection();
                break;
            case 'create-table':
                createTable();
                break;
            case 'insert-data':
                insertData();
                break;
            case 'custom-query':
                customQuery();
                break;
            case 'login':  // NUEVO LOGIN
                loginUser();
                break;
            case 'register': // NUEVO REGISTRO
                registerUser();
                break;
        }
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    switch ($_GET['action']) {
        case 'tables':
            listTables();
            break;
        case 'test-connection':
            testConnection();
            break;
    }
    exit;
}

// FUNCIONES PRINCIPALES

function testConnection() {
    global $db_config;
    $conn = connectDB($db_config);
    
    if (!$conn) {
        echo json_encode(['success' => false, 'error' => pg_last_error()]);
        return;
    }
    
    $result = pg_query($conn, "SELECT version(), current_database(), current_timestamp");
    if (!$result) {
        echo json_encode(['success' => false, 'error' => pg_last_error($conn)]);
        return;
    }
    
    $row = pg_fetch_assoc($result);
    echo json_encode([
        'success' => true,
        'host' => $db_config['host'],
        'version' => $row['version'],
        'database' => $row['current_database'],
        'timestamp' => $row['current_timestamp']
    ]);
    
    pg_close($conn);
}

function listTables() {
    $result = executeQuery(
        "SELECT table_name 
         FROM information_schema.tables 
         WHERE table_schema = 'public' 
         ORDER BY table_name"
    );
    echo json_encode($result);
}

function createTable() {
    $result = executeQuery(
        "CREATE TABLE IF NOT EXISTS test_data (
            id SERIAL PRIMARY KEY,
            nombre VARCHAR(255) NOT NULL,
            descripcion TEXT,
            fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS usuarios (
            id SERIAL PRIMARY KEY,
            username VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL
        );"
    );
    echo json_encode($result);
}

function insertData() {
    $nombre = $_POST['nombre'] ?? '';
    $descripcion = $_POST['descripcion'] ?? '';
    
    if (empty($nombre) || empty($descripcion)) {
        echo json_encode(['success' => false, 'error' => 'Nombre y descripción son requeridos']);
        return;
    }
    
    $result = executeQuery(
        "INSERT INTO test_data (nombre, descripcion) VALUES ($1, $2) RETURNING id",
        [$nombre, $descripcion]
    );
    
    echo json_encode($result);
}

function customQuery() {
    $query = $_POST['query'] ?? '';
    if (empty($query)) {
        echo json_encode(['success' => false, 'error' => 'Consulta vacía']);
        return;
    }
    if (!preg_match('/^\s*SELECT/i', $query)) {
        echo json_encode(['success' => false, 'error' => 'Solo se permiten consultas SELECT']);
        return;
    }
    $result = executeQuery($query);
    echo json_encode($result);
}

// 🔐 LOGIN DE USUARIO
function loginUser() {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Debe ingresar usuario y contraseña']);
        return;
    }

    $result = executeQuery("SELECT * FROM usuarios WHERE username = $1", [$username]);

    if (!$result['success']) {
        echo json_encode(['success' => false, 'message' => 'Error en la consulta: ' . $result['error']]);
        return;
    }

    if ($result['rowCount'] === 0) {
        echo json_encode(['success' => false, 'message' => 'Usuario no registrado']);
        return;
    }

    $user = $result['data'][0];
    $storedPassword = $user['password'];

    if (password_verify($password, $storedPassword) || $storedPassword === $password) {
        echo json_encode(['success' => true, 'message' => 'Inicio de sesión exitoso']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Contraseña incorrecta']);
    }
}

// 🧾 REGISTRO DE NUEVOS USUARIOS
function registerUser() {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Debe ingresar usuario y contraseña']);
        return;
    }

    // Verificar si ya existe
    $exists = executeQuery("SELECT * FROM usuarios WHERE username = $1", [$username]);
    if ($exists['rowCount'] > 0) {
        echo json_encode(['success' => false, 'message' => 'El usuario ya existe']);
        return;
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $insert = executeQuery("INSERT INTO usuarios (username, password) VALUES ($1, $2)", [$username, $hash]);

    if ($insert['success'])
        echo json_encode(['success' => true, 'message' => 'Usuario registrado correctamente']);
    else
        echo json_encode(['success' => false, 'message' => 'Error al registrar usuario']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Web App PRD - Azure PHP</title>
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        min-height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 20px;
    }
    .container {
        background: white;
        border-radius: 16px;
        box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        padding: 40px;
        max-width: 700px;
        width: 100%;
    }
    h1 { color: #333; margin-bottom: 10px; font-size: 28px; }
    .subtitle { color: #666; margin-bottom: 30px; font-size: 14px; }
    button {
        background: #667eea; color: white; border: none;
        padding: 12px 24px; border-radius: 8px;
        font-size: 14px; font-weight: 600; cursor: pointer;
        transition: all 0.3s ease;
    }
    button:hover { background: #5568d3; transform: translateY(-2px); }
    input { width: 100%; padding: 10px; margin-top: 5px; border: 2px solid #ddd; border-radius: 8px; }
    .form-group { margin-bottom: 15px; }
    #result { margin-top: 20px; padding: 20px; border-radius: 8px; display: none; white-space: pre-wrap; font-family: monospace; font-size: 14px; }
    #result.success { background: #d4edda; border-left: 4px solid #28a745; color: #155724; }
    #result.error { background: #f8d7da; border-left: 4px solid #dc3545; color: #721c24; }
    .form-section { margin-top: 30px; padding-top: 30px; border-top: 2px solid #eee; }
</style>
</head>
<body>
<div class="container">
    <h1>🚀 Web App PRD - Azure PHP</h1>
    <p class="subtitle">Login y Registro con PostgreSQL</p>

    <div class="form-section">
        <h3>🔐 Iniciar Sesión</h3>
        <form onsubmit="login(event)">
            <div class="form-group">
                <label>Usuario:</label>
                <input type="text" id="usernameLogin" required>
            </div>
            <div class="form-group">
                <label>Contraseña:</label>
                <input type="password" id="passwordLogin" required>
            </div>
            <button type="submit">Ingresar</button>
        </form>
    </div>

    <div class="form-section">
        <h3>🆕 Registrar Nuevo Usuario</h3>
        <form onsubmit="register(event)">
            <div class="form-group">
                <label>Usuario:</label>
                <input type="text" id="usernameRegister" required>
            </div>
            <div class="form-group">
                <label>Contraseña:</label>
                <input type="password" id="passwordRegister" required>
            </div>
            <button type="submit">Registrar</button>
        </form>
    </div>

    <div id="result"></div>
</div>

<script>
async function apiCall(data = {}) {
    const formData = new FormData();
    for (const key in data) formData.append(key, data[key]);
    const res = await fetch('', { method: 'POST', body: formData });
    return await res.json();
}

async function login(e) {
    e.preventDefault();
    showLoading('Iniciando sesión...');
    const username = document.getElementById('usernameLogin').value;
    const password = document.getElementById('passwordLogin').value;
    const data = await apiCall({ action: 'login', username, password });
    showResult((data.success ? '✅ ' : '❌ ') + data.message, data.success ? 'success' : 'error');
}

async function register(e) {
    e.preventDefault();
    showLoading('Registrando usuario...');
    const username = document.getElementById('usernameRegister').value;
    const password = document.getElementById('passwordRegister').value;
    const data = await apiCall({ action: 'register', username, password });
    showResult((data.success ? '✅ ' : '❌ ') + data.message, data.success ? 'success' : 'error');
}

function showResult(message, type) {
    const resultDiv = document.getElementById('result');
    resultDiv.innerHTML = message;
    resultDiv.className = type;
    resultDiv.style.display = 'block';
}

function showLoading(message) {
    const resultDiv = document.getElementById('result');
    resultDiv.innerHTML = '<div class="loading"></div> ' + message;
    resultDiv.style.display = 'block';
}
</script>
</body>
</html>
