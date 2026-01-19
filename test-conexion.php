<?php

// Configuración de visualización
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "═══════════════════════════════════════════════════════════\n";
echo "    TEST DE CONEXIÓN A MARIADB - Sistema de Reservas\n";
echo "═══════════════════════════════════════════════════════════\n\n";

// ----------------------------------------
// PASO 1: Definir credenciales
// ----------------------------------------
echo "📋 PASO 1: Configuración\n";
echo "───────────────────────────────────────────────────────────\n";

$config = [
    'host' => 'localhost',
    'port' => '3306',
    'dbname' => 'reserva_salas',
    'username' => 'root',
    'password' => '', // Cambiar si tienes contraseña
    'charset' => 'utf8mb4'
];

echo "Host: {$config['host']}:{$config['port']}\n";
echo "Base de datos: {$config['dbname']}\n";
echo "Usuario: {$config['username']}\n";
echo "Charset: {$config['charset']}\n\n";

// ----------------------------------------
// PASO 2: Intentar conexión
// ----------------------------------------
echo "📡 PASO 2: Intentando conexión...\n";
echo "───────────────────────────────────────────────────────────\n";

try {
    // Construir DSN (Data Source Name)
    $dsn = sprintf(
        "mysql:host=%s;port=%s;dbname=%s;charset=%s",
        $config['host'],
        $config['port'],
        $config['dbname'],
        $config['charset']
    );
    
    // Crear conexión PDO
    $pdo = new PDO(
        $dsn,
        $config['username'],
        $config['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$config['charset']}"
        ]
    );
    
    echo "✅ CONEXIÓN EXITOSA\n\n";
    
    // ----------------------------------------
    // PASO 3: Obtener información de BD
    // ----------------------------------------
    echo "📊 PASO 3: Información del Servidor\n";
    echo "───────────────────────────────────────────────────────────\n";
    
    // Versión de MariaDB
    $version = $pdo->query('SELECT VERSION()')->fetchColumn();
    echo "Versión: {$version}\n";
    
    // Base de datos actual
    $database = $pdo->query('SELECT DATABASE()')->fetchColumn();
    echo "Base de datos actual: {$database}\n\n";
    
    // ----------------------------------------
    // PASO 4: Verificar tablas
    // ----------------------------------------
    echo "📋 PASO 4: Tablas en la Base de Datos\n";
    echo "───────────────────────────────────────────────────────────\n";
    
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($tables)) {
        echo "⚠️  No hay tablas en la base de datos\n";
        echo "   Debes importar el archivo database-schema.sql\n\n";
    } else {
        echo "Tablas encontradas:\n";
        foreach ($tables as $table) {
            // Contar registros en cada tabla
            $count = $pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
            $icon = $count > 0 ? '✅' : '⚠️ ';
            echo "  {$icon} {$table} ({$count} registros)\n";
        }
        echo "\n";
    }
    
    // ----------------------------------------
    // PASO 5: Verificar datos de prueba
    // ----------------------------------------
    echo "👥 PASO 5: Usuarios de Prueba\n";
    echo "───────────────────────────────────────────────────────────\n";
    
    if (in_array('usuarios', $tables)) {
        $usuarios = $pdo->query(
            "SELECT id_usuario, username, rol, activo FROM usuarios"
        )->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($usuarios)) {
            echo "⚠️  No hay usuarios en la tabla\n";
            echo "   Debes insertar usuarios de prueba\n\n";
        } else {
            echo sprintf(
                "%-5s %-15s %-15s %-10s\n",
                "ID", "Username", "Rol", "Activo"
            );
            echo str_repeat("─", 50) . "\n";
            
            foreach ($usuarios as $user) {
                echo sprintf(
                    "%-5s %-15s %-15s %-10s\n",
                    $user['id_usuario'],
                    $user['username'],
                    $user['rol'],
                    $user['activo'] ? 'Sí' : 'No'
                );
            }
            echo "\n";
        }
    } else {
        echo "⚠️  Tabla 'usuarios' no existe\n\n";
    }
    
    // ----------------------------------------
    // PASO 6: Verificar salas
    // ----------------------------------------
    echo "🚪 PASO 6: Salas Disponibles\n";
    echo "───────────────────────────────────────────────────────────\n";
    
    if (in_array('salas', $tables)) {
        $salas = $pdo->query(
            "SELECT id_sala, nombre, capacidad, activa FROM salas"
        )->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($salas)) {
            echo "⚠️  No hay salas en la tabla\n\n";
        } else {
            echo sprintf(
                "%-5s %-25s %-10s %-10s\n",
                "ID", "Nombre", "Capacidad", "Activa"
            );
            echo str_repeat("─", 50) . "\n";
            
            foreach ($salas as $sala) {
                echo sprintf(
                    "%-5s %-25s %-10s %-10s\n",
                    $sala['id_sala'],
                    $sala['nombre'],
                    $sala['capacidad'],
                    $sala['activa'] ? 'Sí' : 'No'
                );
            }
            echo "\n";
        }
    } else {
        echo "⚠️  Tabla 'salas' no existe\n\n";
    }
    
    // ----------------------------------------
    // PASO 7: Verificar reservas
    // ----------------------------------------
    echo "📅 PASO 7: Reservas Registradas\n";
    echo "───────────────────────────────────────────────────────────\n";
    
    if (in_array('reservas', $tables)) {
        $countReservas = $pdo->query(
            "SELECT COUNT(*) FROM reservas"
        )->fetchColumn();
        
        echo "Total de reservas: {$countReservas}\n";
        
        if ($countReservas > 0) {
            // Mostrar reservas recientes
            $reservasRecientes = $pdo->query("
                SELECT 
                    r.id_reserva,
                    s.nombre as sala,
                    u.username as usuario,
                    r.fecha,
                    r.hora_inicio,
                    r.hora_fin
                FROM reservas r
                JOIN salas s ON r.id_sala = s.id_sala
                JOIN usuarios u ON r.id_usuario = u.id_usuario
                ORDER BY r.fecha DESC, r.hora_inicio DESC
                LIMIT 5
            ")->fetchAll(PDO::FETCH_ASSOC);
            
            echo "\nÚltimas 5 reservas:\n";
            foreach ($reservasRecientes as $res) {
                echo sprintf(
                    "  • %s | %s | %s - %s | %s\n",
                    $res['fecha'],
                    $res['sala'],
                    substr($res['hora_inicio'], 0, 5),
                    substr($res['hora_fin'], 0, 5),
                    $res['usuario']
                );
            }
        }
        echo "\n";
    } else {
        echo "⚠️  Tabla 'reservas' no existe\n\n";
    }
    
    // ----------------------------------------
    // PASO 8: Resultado final
    // ----------------------------------------
    echo "═══════════════════════════════════════════════════════════\n";
    echo "    RESUMEN\n";
    echo "═══════════════════════════════════════════════════════════\n";
    
    $tablesRequired = ['usuarios', 'salas', 'reservas'];
    $tablesExist = array_intersect($tablesRequired, $tables);
    
    if (count($tablesExist) === 3) {
        echo "✅ TODAS LAS TABLAS EXISTEN\n";
        echo "✅ CONEXIÓN CONFIGURADA CORRECTAMENTE\n";
        echo "\n";
        echo "🚀 Puedes continuar con FASE 2: Desarrollo de Entidades\n";
    } else {
        echo "⚠️  FALTAN TABLAS\n";
        echo "\n";
        echo "Acción requerida:\n";
        echo "1. Importa el archivo database-schema.sql en phpMyAdmin\n";
        echo "2. Verifica que las 3 tablas se crearon correctamente\n";
        echo "3. Ejecuta este script de nuevo para verificar\n";
    }
    
    echo "═══════════════════════════════════════════════════════════\n";
    
} catch (PDOException $e) {
    // ----------------------------------------
    // ERROR DE CONEXIÓN
    // ----------------------------------------
    echo "❌ ERROR DE CONEXIÓN\n\n";
    
    echo "Detalles del error:\n";
    echo "───────────────────────────────────────────────────────────\n";
    echo $e->getMessage() . "\n\n";
    
    echo "Posibles soluciones:\n";
    echo "───────────────────────────────────────────────────────────\n";
    echo "1. Verifica que MariaDB está corriendo en XAMPP\n";
    echo "   → Debe estar en VERDE en el panel de control\n\n";
    
    echo "2. Verifica las credenciales:\n";
    echo "   → Usuario: {$config['username']}\n";
    echo "   → Password: " . (empty($config['password']) ? '(vacío)' : '***') . "\n\n";
    
    echo "3. Verifica que la base de datos existe:\n";
    echo "   → Abre phpMyAdmin: http://localhost/phpmyadmin\n";
    echo "   → Busca la BD: {$config['dbname']}\n";
    echo "   → Si no existe, créala\n\n";
    
    echo "4. Verifica el puerto:\n";
    echo "   → Puerto por defecto: 3306\n";
    echo "   → Si XAMPP usa otro puerto, actualiza \$config['port']\n\n";
    
    echo "5. Verifica que PDO MySQL está instalado:\n";
    echo "   → Ejecuta: php -m | findstr pdo\n";
    echo "   → Debe aparecer: pdo_mysql\n\n";
    
    exit(1);
}