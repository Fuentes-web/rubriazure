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
            case 'login':  // <-- NUEVA ACCIÓN LOGIN
                loginUser();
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

// Funciones de la API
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

// 🔐 NUEVA FUNCIÓN LOGIN
function loginUser() {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Debe ingresar usuario y contraseña']);
        return;
    }

    $result = executeQuery("SELECT * FROM usuarios WHERE username = $1", [$username]);

    if ($result['rowCount'] === 0) {
        echo json_encode(['success' => false, 'message' => 'Usuario no registrado']);
        return;
    }

    $user = $result['data'][0];
    if ($user['password'] === $password) {
        echo json_encode(['success' => true, 'message' => 'Inicio de sesión exitoso']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Contraseña incorrecta']);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Web App PRD - Azure PHP</title>
<style>
/* ... estilos existentes ... */
</style>
</head>
<body>
    <div class="container">
        <h1>🚀 Web App PRD - Azure PHP</h1>
        <p class="subtitle">Ejercicio 3: Conectividad con PostgreSQL desde DMZ</p>

        <div class="status-box">
            <h3>Login básico</h3>
            <form onsubmit="login(event)">
                <div class="form-group">
                    <label>Usuario:</label>
                    <input type="text" id="username" required>
                </div>
                <div class="form-group">
                    <label>Contraseña:</label>
                    <input type="password" id="password" required>
                </div>
                <button type="submit">🔐 Iniciar Sesión</button>
            </form>
        </div>

        <div class="form-section">
            <h3>Insertar Registro de Prueba</h3>
            <form onsubmit="insertData(event)">
                <div class="form-group">
                    <label for="nombre">Nombre:</label>
                    <input type="text" id="nombre" name="nombre" required>
                </div>
                <div class="form-group">
                    <label for="descripcion">Descripción:</label>
                    <textarea id="descripcion" name="descripcion" required></textarea>
                </div>
                <button type="submit">💾 Guardar en PostgreSQL</button>
            </form>
        </div>

        <div id="result"></div>
    </div>

    <script>
    async function apiCall(endpoint, data = null) {
        const formData = new FormData();
        if (data) for (const key in data) formData.append(key, data[key]);
        const response = await fetch(endpoint, { method: 'POST', body: formData });
        return await response.json();
    }

    async function login(event) {
        event.preventDefault();
        showLoading('Iniciando sesión...');
        const username = document.getElementById('username').value;
        const password = document.getElementById('password').value;
        try {
            const data = await apiCall('', { action: 'login', username, password });
            if (data.success) showResult('✅ ' + data.message, 'success');
            else showResult('❌ ' + data.message, 'error');
        } catch (e) {
            showResult('❌ Error: ' + e.message, 'error');
        }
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
