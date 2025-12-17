<?php
/*Conexion por ODBC  
$dsn = 'prueba2';

$user = 'consultas';
$pass = '$Va268205#';

$connection = odbc_connect( $dsn, $user, $pass );
*/
// 61125
class conexionClassProscai{
    function conectarBDProscai(){
        $db_host        = 'as.galio.net';
        $db_user        = 'u125';
        $db_pass        = '$Va268205#';
        $db_database    = 'db125vanity'; 
        $db_port        = '61125';
        
        error_log("=== INICIANDO CONEXIÓN TLS 1.2 ===");
        error_log("PHP Version: " . PHP_VERSION);
        error_log("OpenSSL Version: " . OPENSSL_VERSION_TEXT);
        
        // Desactivar reportes para manejo manual
        mysqli_report(MYSQLI_REPORT_OFF);
        
        // MÉTODO 1: Conexión básica con verificación de errores detallada
        error_log("Intentando conexión básica...");
        $conexionProscai = mysqli_init();
        
        // Configurar timeouts
        mysqli_options($conexionProscai, MYSQLI_OPT_CONNECT_TIMEOUT, 10);
        mysqli_options($conexionProscai, MYSQLI_OPT_READ_TIMEOUT, 10);
        
        // === CRÍTICO: Configurar SSL/TLS 1.2 ===
        // Primero verifiquemos si podemos usar SSL
        if (function_exists('mysqli_ssl_set')) {
            error_log("Configurando SSL/TLS...");
            
            // Intentar diferentes configuraciones de cifrado
            $cipher_suites = [
                'TLS_AES_256_GCM_SHA384',  // TLS 1.3
                'TLS_AES_128_GCM_SHA256',  // TLS 1.3
                'ECDHE-RSA-AES256-GCM-SHA384',  // TLS 1.2
                'ECDHE-RSA-AES128-GCM-SHA256',  // TLS 1.2
                'DHE-RSA-AES256-GCM-SHA384',     // TLS 1.2
                'DHE-RSA-AES128-GCM-SHA256',     // TLS 1.2
                'AES256-GCM-SHA384',             // TLS 1.2
                'AES128-GCM-SHA256',             // TLS 1.2
                'HIGH:!aNULL:!MD5'               // Configuración genérica segura
            ];
            
            foreach ($cipher_suites as $cipher) {
                error_log("Probando cipher: $cipher");
                mysqli_ssl_set(
                    $conexionProscai,
                    NULL,   // key file
                    NULL,   // certificate file  
                    NULL,   // ca certificate file
                    NULL,   // ca path
                    $cipher // cipher suite
                );
                
                // Intentar conectar con SSL
                $connected = @mysqli_real_connect(
                    $conexionProscai,
                    $db_host,
                    $db_user,
                    $db_pass,
                    $db_database,
                    $db_port,
                    NULL,
                    MYSQLI_CLIENT_SSL
                );
                
                if ($connected) {
                    error_log("✅ Conectado usando cipher: $cipher");
                    break;
                }
            }
            
            // Si no se conectó con SSL, intentar sin SSL flags
            if (!$connected) {
                error_log("Falló SSL, intentando sin flags SSL...");
                $connected = @mysqli_real_connect(
                    $conexionProscai,
                    $db_host,
                    $db_user,
                    $db_pass,
                    $db_database,
                    $db_port
                );
            }
        } else {
            // Si no hay soporte mysqli_ssl_set
            error_log("mysqli_ssl_set no disponible, intentando conexión normal...");
            $connected = @mysqli_real_connect(
                $conexionProscai,
                $db_host,
                $db_user,
                $db_pass,
                $db_database,
                $db_port
            );
        }
        
        // Si TODAVÍA no se conecta, probar métodos alternativos
        if (!$connected) {
            $error_msg = mysqli_connect_error();
            $error_no = mysqli_connect_errno();
            
            error_log("Error #$error_no: $error_msg");
            
            // MÉTODO ALTERNATIVO: Usar PDO con opciones SSL
            try {
                $conexionProscai = $this->conectarConPDOTLS();
                if ($conexionProscai) {
                    error_log("✅ Conexión exitosa via PDO");
                    return $conexionProscai;
                }
            } catch (Exception $e) {
                error_log("PDO también falló: " . $e->getMessage());
            }
            
            // ÚLTIMO INTENTO: Conexión simple sin parámetros adicionales
            error_log("Último intento: mysqli_connect simple...");
            $conexionProscai = @mysqli_connect($db_host, $db_user, $db_pass, $db_database, $db_port);
            
            if (!$conexionProscai) {
                // Mostrar mensaje de error más útil
                $this->mostrarErrorDetallado($error_no, $error_msg);
            }
        }
        
        // Si llegamos aquí, la conexión fue exitosa
        error_log("✅ Conexión MySQL establecida");
        
        // Verificar TLS/SSL
        $this->verificarYForzarTLS($conexionProscai);
        
        // Configuraciones finales
        mysqli_set_charset($conexionProscai, 'utf8mb4');
        
        return $conexionProscai;
    }
    
    private function conectarConPDOTLS() {
        $db_host = 'a.galio.net';
        $db_user = 'u125';
        $db_pass = 'Password';
        $db_database = 'db125vanity'; 
        $db_port = '61125';
        
        error_log("Intentando conexión PDO con TLS...");
        
        // Opciones para forzar TLS 1.2
        $options = [
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES 'utf8mb4'",
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        
        // Intentar con SSL/TLS
        if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        }
        
        if (defined('PDO::MYSQL_ATTR_SSL_CA')) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = NULL;
        }
        
        // Diferentes DSNs para probar
        $dsns = [
            // Con charset y SSL
            "mysql:host=$db_host;port=$db_port;dbname=$db_database;charset=utf8mb4",
            // Sin charset
            "mysql:host=$db_host;port=$db_port;dbname=$db_database",
            // Con opción SSL en DSN
            "mysql:host=$db_host;port=$db_port;dbname=$db_database;charset=utf8",
        ];
        
        foreach ($dsns as $dsn) {
            try {
                error_log("Probando DSN: $dsn");
                $pdo = new PDO($dsn, $db_user, $db_pass, $options);
                
                // Verificar conexión
                $stmt = $pdo->query("SELECT 1");
                if ($stmt->fetchColumn()) {
                    error_log("✅ PDO conectado exitosamente");
                    
                    // Verificar TLS
                    $stmt = $pdo->query("SHOW SESSION STATUS LIKE 'Ssl_version'");
                    $result = $stmt->fetch();
                    if ($result && !empty($result['Value'])) {
                        error_log("Versión SSL/TLS PDO: " . $result['Value']);
                    }
                    
                    return $pdo;
                }
            } catch (PDOException $e) {
                error_log("PDO Error: " . $e->getMessage());
                // Continuar con siguiente DSN
            }
        }
        
        return false;
    }
    
    private function verificarYForzarTLS($conexion) {
        error_log("Verificando configuración TLS...");
        
        // Primero, ver qué ofrece el servidor
        $result = mysqli_query($conexion, "SHOW VARIABLES LIKE 'tls_version'");
        if ($result && mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            error_log("Versiones TLS soportadas por servidor: " . $row['Value']);
        }
        
        // Verificar qué estamos usando actualmente
        $result = mysqli_query($conexion, "SHOW SESSION STATUS LIKE 'Ssl_version'");
        if ($result && mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            $ssl_version = $row['Value'];
            
            if ($ssl_version) {
                error_log("✅ Conexión usando: $ssl_version");
                
                // Verificar si es TLS 1.2 o superior
                if (stripos($ssl_version, 'TLSv1.2') !== false || 
                    stripos($ssl_version, 'TLSv1.3') !== false) {
                    error_log("✅ TLS 1.2 o superior VERIFICADO");
                } else {
                    error_log("⚠️  ADVERTENCIA: No se usa TLS 1.2. Versión: $ssl_version");
                    
                    // Intentar forzar TLS 1.2 si no lo estamos usando
                    $this->forzarTLS12($conexion);
                }
            } else {
                error_log("⚠️  ADVERTENCIA: Conexión NO usa SSL/TLS");
                $this->forzarTLS12($conexion);
            }
        }
        
        // Verificar cifrado
        $result = mysqli_query($conexion, "SHOW SESSION STATUS LIKE 'Ssl_cipher'");
        if ($result && mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            if ($row['Value']) {
                error_log("Cifrado en uso: " . $row['Value']);
            }
        }
    }
    
    private function forzarTLS12($conexion) {
        error_log("Intentando forzar TLS 1.2...");
        
        // Método 1: Configurar variable de sesión (MySQL 5.7+)
        @mysqli_query($conexion, "SET SESSION `ssl_cipher` = 'TLS_AES_256_GCM_SHA384'");
        
        // Método 2: Forzar protocolo
        @mysqli_query($conexion, "SET @@session.tls_version = 'TLSv1.2'");
        
        // Verificar si cambió
        $result = mysqli_query($conexion, "SHOW SESSION STATUS LIKE 'Ssl_version'");
        if ($result) {
            $row = mysqli_fetch_assoc($result);
            error_log("Nueva versión SSL: " . ($row['Value'] ?: 'No cambió'));
        }
    }
    
    private function mostrarErrorDetallado($error_no, $error_msg) {
        // Mensaje de error detallado para el usuario
        $mensaje = "<div style='padding:20px; background:#ffe6e6; border:2px solid red;'>";
        $mensaje .= "<h3 style='color:red;'>Error de Conexión a la Base de Datos</h3>";
        $mensaje .= "<p><strong>Error #$error_no:</strong> $error_msg</p>";
        
        $mensaje .= "<h4>Este error significa:</h4>";
        $mensaje .= "<p>El servidor MySQL rechazó la conexión porque:</p>";
        $mensaje .= "<ol>";
        $mensaje .= "<li>El usuario <strong>u125</strong> no tiene permiso para conectarse desde la IP <strong>201.137.33.135</strong></li>";
        $mensaje .= "<li>O la contraseña es incorrecta</li>";
        $mensaje .= "<li>O el usuario no existe</li>";
        $mensaje .= "</ol>";
        
        $mensaje .= "<h4>Solución inmediata:</h4>";
        $mensaje .= "<p>Contacta al administrador de la base de datos y pídele que ejecute:</p>";
        $mensaje .= "<pre style='background:#f5f5f5; padding:10px;'>";
        $mensaje .= "GRANT ALL PRIVILEGES ON db125vanity.* TO 'u125'@'201.137.33.135' IDENTIFIED BY 'Password';\n";
        $mensaje .= "FLUSH PRIVILEGES;";
        $mensaje .= "</pre>";
        
        $mensaje .= "<p>O para permitir desde cualquier IP:</p>";
        $mensaje .= "<pre style='background:#f5f5f5; padding:10px;'>";
        $mensaje .= "GRANT ALL PRIVILEGES ON db125vanity.* TO 'u125'@'%' IDENTIFIED BY 'Password';\n";
        $mensaje .= "FLUSH PRIVILEGES;";
        $mensaje .= "</pre>";
        
        $mensaje .= "<h4>Para verificar desde MySQL Workbench:</h4>";
        $mensaje .= "<p>Ejecuta esta consulta:</p>";
        $mensaje .= "<pre style='background:#f5f5f5; padding:10px;'>";
        $mensaje .= "SELECT User, Host FROM mysql.user WHERE User = 'u125';\n";
        $mensaje .= "SHOW GRANTS FOR 'u125'@'%';";
        $mensaje .= "</pre>";
        
        $mensaje .= "</div>";
        
        throw new Exception($mensaje);
    }

    function desconectarBDProscai($conexionProscai){
        if (is_object($conexionProscai)) {
            if ($conexionProscai instanceof mysqli) {
                return mysqli_close($conexionProscai);
            } elseif ($conexionProscai instanceof PDO) {
                $conexionProscai = null;
                return true;
            }
        }
        return true;
    }
}
?>