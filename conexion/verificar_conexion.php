<?php
require_once 'conexion.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

// Habilitar logging a pantalla temporalmente
ini_set('log_errors', 1);
ini_set('error_log', 'php://stderr');

echo "<h2>Pruebas de Conexión con TLS 1.2</h2>";
echo "<p><strong>Nota:</strong> Revisa el log de errores de PHP para ver detalles técnicos.</p>";

$conexionObj = new conexionClassProscai();

try {
    echo "<h3>Estableciendo conexión...</h3>";
    
    $conexion = $conexionObj->conectarBDProscai();
    
    if ($conexion) {
        echo "<div style='background:#e8f5e8; padding:15px; border:2px solid green;'>";
        echo "✅ <strong>Conexión exitosa!</strong><br><br>";
        
        // Información de la conexión
        if ($conexion instanceof mysqli) {
            echo "<strong>Tipo:</strong> MySQLi<br>";
            echo "<strong>Host Info:</strong> " . mysqli_get_host_info($conexion) . "<br>";
            echo "<strong>Server Version:</strong> " . mysqli_get_server_info($conexion) . "<br>";
            
            // Verificar TLS
            echo "<h4>Verificación TLS/SSL:</h4>";
            $queries = [
                'Ssl_version' => 'Versión SSL/TLS',
                'Ssl_cipher' => 'Cifrado SSL',
                'Current_tls_version' => 'Versión TLS actual'
            ];
            
            foreach ($queries as $var => $desc) {
                $result = mysqli_query($conexion, "SHOW SESSION STATUS LIKE '$var'");
                if ($result && mysqli_num_rows($result) > 0) {
                    $row = mysqli_fetch_assoc($result);
                    $value = $row['Value'];
                    echo "<strong>$desc:</strong> " . ($value ?: 'No disponible') . "<br>";
                    
                    // Verificar si es TLS 1.2
                    if ($var === 'Ssl_version' && $value) {
                        if (stripos($value, 'TLSv1.2') !== false || 
                            stripos($value, 'TLSv1.3') !== false) {
                            echo "✅ <strong style='color:green;'>¡TLS 1.2 o superior confirmado!</strong><br>";
                        } elseif ($value && stripos($value, 'TLS') === false) {
                            echo "⚠️ <strong style='color:orange;'>No se detectó TLS</strong><br>";
                        }
                    }
                }
            }
            
            // Verificar protocolo del servidor
            $result = mysqli_query($conexion, "SHOW VARIABLES LIKE 'tls_version'");
            if ($result && mysqli_num_rows($result) > 0) {
                $row = mysqli_fetch_assoc($result);
                echo "<strong>TLS soportado por servidor:</strong> " . $row['Value'] . "<br>";
            }
            
        } elseif ($conexion instanceof PDO) {
            echo "<strong>Tipo:</strong> PDO<br>";
            echo "<strong>Server Version:</strong> " . $conexion->getAttribute(PDO::ATTR_SERVER_VERSION) . "<br>";
        }
        
        // Probar consulta
        echo "<h4>Prueba de consulta:</h4>";
        if ($conexion instanceof mysqli) {
            $result = mysqli_query($conexion, "SELECT USER() as user, DATABASE() as db, VERSION() as version");
            if ($result) {
                $row = mysqli_fetch_assoc($result);
                echo "Usuario: " . $row['user'] . "<br>";
                echo "Base de datos: " . $row['db'] . "<br>";
                echo "Versión MySQL: " . $row['version'] . "<br>";
            }
        }
        
        echo "</div>";
        
        $conexionObj->desconectarBDProscai($conexion);
        echo "<br>✅ Conexión cerrada correctamente";
    }
    
} catch (Exception $e) {
    // Mostrar el mensaje de error formateado
    echo $e->getMessage();
    
    // Información técnica adicional
    echo "<hr><h4>Información técnica:</h4>";
    echo "<pre>";
    echo "PHP Version: " . PHP_VERSION . "\n";
    echo "OpenSSL: " . OPENSSL_VERSION_TEXT . "\n";
    echo "MySQLi Client: " . mysqli_get_client_info() . "\n";
    echo "Server IP: 201.137.33.135\n";
    echo "Target: a.galio.net:61125\n";
    echo "Time: " . date('Y-m-d H:i:s') . "\n";
    echo "</pre>";
}

echo "<hr><h3>Resumen de requisitos TLS 1.2:</h3>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Requisito</th><th>Estado</th><th>Comentario</th></tr>";
echo "<tr><td>PHP 5.6+</td><td>✅ " . PHP_VERSION . "</td><td>Cumple</td></tr>";
echo "<tr><td>OpenSSL 1.0.1+</td><td>✅ " . OPENSSL_VERSION_TEXT . "</td><td>Cumple</td></tr>";
echo "<tr><td>MySQL 5.7+</td><td>❓ Por verificar</td><td>Depende del servidor</td></tr>";
echo "<tr><td>Permisos de usuario</td><td>❌ Bloqueado</td><td>IP no autorizada</td></tr>";
echo "</table>";
?>