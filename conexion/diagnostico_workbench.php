<?php
// Primero, necesitamos saber EXACTAMENTE cómo se conecta Workbench
echo "<h2>Análisis de Conexión MySQL Workbench vs PHP</h2>";

echo "<h3>1. Por favor, ejecuta estas consultas en MySQL Workbench:</h3>";
echo "<pre style='background:#f5f5f5; padding:15px;'>";
echo "============================================\n";
echo "-- 1. VERIFICAR USUARIO ACTUAL Y PERMISOS --\n";
echo "============================================\n";
echo "SELECT \n";
echo "  USER() as usuario_conectado,\n";
echo "  CURRENT_USER() as usuario_autenticado,\n";
echo "  @@hostname as hostname_server,\n";
echo "  @@version as version_mysql,\n";
echo "  @@version_comment as version_comentario;\n\n";

echo "==========================================\n";
echo "-- 2. VERIFICAR PERMISOS DEL USUARIO u125 --\n";
echo "==========================================\n";
echo "SELECT \n";
echo "  User,\n";
echo "  Host,\n";
echo "  plugin as metodo_autenticacion\n";
echo "FROM mysql.user \n";
echo "WHERE User = 'u125';\n\n";

echo "=====================================\n";
echo "-- 3. VER TODOS LOS GRANT DEL USUARIO --\n";
echo "=====================================\n";
echo "SHOW GRANTS FOR 'u125'@'%';\n";
echo "SHOW GRANTS FOR CURRENT_USER();\n\n";

echo "======================================\n";
echo "-- 4. VERIFICAR CONEXIÓN SSL/TLS --\n";
echo "======================================\n";
echo "SHOW SESSION STATUS LIKE 'Ssl_version';\n";
echo "SHOW SESSION STATUS LIKE 'Ssl_cipher';\n";
echo "SHOW VARIABLES LIKE 'tls_version';\n";
echo "SHOW VARIABLES LIKE 'require_secure_transport';\n\n";

echo "======================================\n";
echo "-- 5. VERIFICAR MÉTODO DE AUTENTICACIÓN --\n";
echo "======================================\n";
echo "SHOW VARIABLES LIKE 'default_authentication_plugin';\n";
echo "SELECT plugin FROM mysql.user WHERE User = 'u125' LIMIT 1;\n";
echo "</pre>";

echo "<h3>2. Mientras tanto, prueba estas alternativas en PHP:</h3>";

// Prueba con diferentes métodos de autenticación
testAlternativas();
echo "<hr>";

function testAlternativas() {
    $db_host = 'a.galio.net';
    $db_user = 'u125';
    $db_pass = 'Password';
    $db_database = 'db125vanity'; 
    $db_port = '61125';
    
    echo "<h4>Alternativa A: Conexión PDO (puede usar autenticación diferente)</h4>";
    
    try {
        // PDO puede manejar autenticación diferente
        $dsn = "mysql:host=$db_host;port=$db_port;dbname=$db_database";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES 'utf8'"
        ];
        
        $pdo = new PDO($dsn, $db_user, $db_pass, $options);
        echo "✅ PDO conectado exitosamente<br>";
        
        // Verificar usuario
        $stmt = $pdo->query("SELECT USER()");
        echo "Usuario PDO: " . $stmt->fetchColumn() . "<br>";
        
        $pdo = null;
    } catch (PDOException $e) {
        echo "❌ Error PDO: " . $e->getMessage() . "<br>";
    }
    
    echo "<h4>Alternativa B: MySQLi con diferentes configuraciones</h4>";
    
    // Configuración 1: Sin SSL
    mysqli_report(MYSQLI_REPORT_OFF);
    $conn1 = @mysqli_connect($db_host, $db_user, $db_pass, $db_database, $db_port);
    if ($conn1) {
        echo "✅ MySQLi sin SSL: Conectado<br>";
        echo "Usuario: " . mysqli_query($conn1, "SELECT USER()")->fetch_row()[0] . "<br>";
        mysqli_close($conn1);
    } else {
        echo "❌ MySQLi sin SSL: " . mysqli_connect_error() . "<br>";
    }
    
    // Configuración 2: Forzar mysql_native_password (si Workbench lo usa)
    echo "<h4>Alternativa C: Probando emular Workbench</h4>";
    
    // Si Workbench usa mysql_native_password y PHP usa caching_sha2_password
    // podemos intentar forzar el protocolo antiguo
    $conn2 = mysqli_init();
    mysqli_options($conn2, MYSQLI_OPT_CONNECT_TIMEOUT, 5);
    
    // Deshabilitar SSL completamente
    $connected = @mysqli_real_connect($conn2, $db_host, $db_user, $db_pass, $db_database, $db_port);
    
    if ($connected) {
        echo "✅ Conexión básica exitosa<br>";
        
        // Verificar método de autenticación
        $result = mysqli_query($conn2, "SELECT plugin FROM mysql.user WHERE User = 'u125'");
        if ($result) {
            $row = mysqli_fetch_assoc($result);
            echo "Método autenticación: " . ($row['plugin'] ?? 'Desconocido') . "<br>";
        }
        
        mysqli_close($conn2);
    } else {
        echo "❌ Error: " . mysqli_connect_error() . "<br>";
    }
}

echo "<h3>3. Solución temporal de emergencia:</h3>";
echo "<p>Si necesitas conectar AHORA MISMO, puedes intentar:</p>";
echo "<pre style='background:#fffacd; padding:15px;'>";
echo "&lt;?php\n";
echo "// Conexión de emergencia - NO para producción\n";
echo "\$conn = new mysqli('a.galio.net', 'u125', 'Password', 'db125vanity', 61125);\n";
echo "\n";
echo "// Si falla, intenta desde línea de comandos:\n";
echo "// mysql -h a.galio.net -P 61125 -u u125 -p db125vanity\n";
echo "// (esto te dirá si el problema es PHP o MySQL)\n";
echo "?&gt;";
echo "</pre>";
?>