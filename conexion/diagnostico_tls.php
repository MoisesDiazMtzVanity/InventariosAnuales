<?php
require_once 'conexion.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h2>Diagnóstico de TLS/SSL en la conexión</h2>";

$conexionObj = new conexionClassProscai();

echo "<h3>1. Información del sistema PHP:</h3>";
echo "Versión PHP: " . PHP_VERSION . "<br>";
echo "Versión MySQLi cliente: " . mysqli_get_client_info() . "<br>";

// Verificar extensiones SSL
echo "<h4>Extensiones SSL disponibles:</h4>";
$extensions = ['openssl', 'curl', 'mbstring'];
foreach ($extensions as $ext) {
    echo $ext . ": " . (extension_loaded($ext) ? "✅ Cargada" : "❌ No cargada") . "<br>";
}

echo "<h3>2. Intentando conexión y verificando TLS:</h3>";

try {
    $conexion = $conexionObj->conectarBDProscai();
    
    if ($conexion) {
        echo "✅ Conexión establecida<br>";
        
        // Verificar todas las variables SSL/TLS
        echo "<h4>Estado SSL/TLS de la conexión:</h4>";
        
        $ssl_queries = [
            'Ssl_version' => 'Versión SSL/TLS',
            'Ssl_cipher' => 'Cifrado SSL',
            'Ssl_verify_mode' => 'Modo de verificación',
            'Ssl_server_not_before' => 'Certificado válido desde',
            'Ssl_server_not_after' => 'Certificado válido hasta',
            'Ssl_client_verify' => 'Verificación cliente',
            'Ssl_get_protocol' => 'Protocolo obtenido'
        ];
        
        foreach ($ssl_queries as $variable => $descripcion) {
            $result = mysqli_query($conexion, "SHOW SESSION STATUS LIKE '$variable'");
            if ($result && mysqli_num_rows($result) > 0) {
                $row = mysqli_fetch_assoc($result);
                echo "<strong>$descripcion:</strong> " . ($row['Value'] ?: 'No disponible') . "<br>";
            } else {
                echo "<strong>$descripcion:</strong> No disponible<br>";
            }
        }
        
        // Verificar variables globales SSL
        echo "<h4>Configuración SSL del servidor:</h4>";
        $ssl_vars = [
            'have_ssl' => 'Soporta SSL',
            'have_openssl' => 'Soporta OpenSSL', 
            'ssl_ca' => 'CA SSL',
            'ssl_cert' => 'Certificado SSL',
            'ssl_key' => 'Clave SSL',
            'tls_version' => 'Versión TLS'
        ];
        
        foreach ($ssl_vars as $variable => $descripcion) {
            $result = mysqli_query($conexion, "SHOW VARIABLES LIKE '%$variable%'");
            if ($result && mysqli_num_rows($result) > 0) {
                $row = mysqli_fetch_assoc($result);
                echo "<strong>$descripcion:</strong> " . ($row['Value'] ?: 'No configurado') . "<br>";
            }
        }
        
        // Verificar protocolo específico
        echo "<h4>Información de protocolo:</h4>";
        
        // Método 1: Verificar protocol_version
        $result = mysqli_query($conexion, "SELECT @@protocol_version");
        if ($result) {
            $row = mysqli_fetch_assoc($result);
            echo "<strong>Versión de protocolo MySQL:</strong> " . $row['@@protocol_version'] . "<br>";
        }
        
        // Método 2: Verificar version_compile_ssl
        $result = mysqli_query($conexion, "SHOW VARIABLES LIKE 'version_compile_ssl'");
        if ($result && mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            echo "<strong>SSL de compilación:</strong> " . $row['Value'] . "<br>";
        }
        
        // Método 3: Comando específico para TLS
        $result = mysqli_query($conexion, "SHOW SESSION STATUS LIKE 'Current_tls_version'");
        if ($result && mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            echo "<strong>Versión TLS actual:</strong> " . $row['Value'] . "<br>";
        } else {
            // Alternativa para MySQL 5.7+
            $result = mysqli_query($conexion, "SHOW SESSION STATUS LIKE 'Ssl_version'");
            if ($result && mysqli_num_rows($result) > 0) {
                $row = mysqli_fetch_assoc($result);
                $ssl_version = $row['Value'];
                echo "<strong>Versión SSL detectada:</strong> $ssl_version<br>";
                
                // Determinar si es TLS 1.2
                if (stripos($ssl_version, 'TLSv1.2') !== false) {
                    echo "✅ <strong style='color:green;'>¡TLS 1.2 está siendo utilizado!</strong><br>";
                } elseif (stripos($ssl_version, 'TLSv1.3') !== false) {
                    echo "✅ <strong style='color:green;'>¡TLS 1.3 está siendo utilizado! (aún mejor)</strong><br>";
                } elseif (stripos($ssl_version, 'TLSv1.1') !== false) {
                    echo "⚠️ <strong style='color:orange;'>TLS 1.1 detectado (debe actualizarse a 1.2)</strong><br>";
                } elseif (stripos($ssl_version, 'TLSv1.0') !== false) {
                    echo "❌ <strong style='color:red;'>TLS 1.0 detectado (NO SEGURO - debe actualizarse a 1.2)</strong><br>";
                } elseif (stripos($ssl_version, 'SSL') !== false) {
                    echo "❌ <strong style='color:red;'>SSL detectado (OBSOLETO - debe actualizarse a TLS 1.2)</strong><br>";
                } elseif (empty($ssl_version)) {
                    echo "❌ <strong style='color:red;'>NO se detectó SSL/TLS en la conexión</strong><br>";
                }
            } else {
                echo "⚠️ No se pudo determinar la versión SSL/TLS<br>";
            }
        }
        
        // Información adicional de la conexión
        echo "<h4>Información de conexión:</h4>";
        echo "Host info: " . mysqli_get_host_info($conexion) . "<br>";
        echo "Server info: " . mysqli_get_server_info($conexion) . "<br>";
        echo "Charset: " . mysqli_character_set_name($conexion) . "<br>";
        
        // Probar consulta simple
        echo "<h4>Prueba de consulta:</h4>";
        $result = mysqli_query($conexion, "SELECT USER() as user, DATABASE() as db, NOW() as time");
        if ($result) {
            $row = mysqli_fetch_assoc($result);
            echo "Usuario: " . $row['user'] . "<br>";
            echo "Base de datos: " . $row['db'] . "<br>";
            echo "Hora servidor: " . $row['time'] . "<br>";
        }
        
        $conexionObj->desconectarBDProscai($conexion);
        echo "<br>✅ Diagnóstico completado";
        
    }
} catch (Exception $e) {
    echo "<div style='color: red; padding: 10px; border: 1px solid red;'>";
    echo "❌ Error durante el diagnóstico: " . htmlspecialchars($e->getMessage());
    echo "</div>";
    
    echo "<h4>Para forzar TLS 1.2 necesitas:</h4>";
    echo "1. PHP 5.6 o superior (mejor PHP 7.0+)<br>";
    echo "2. OpenSSL 1.0.1 o superior<br>";
    echo "3. Configurar contexto SSL en la conexión<br>";
}

echo "<hr><h3>3. Configuración OpenSSL de PHP:</h3>";

// Verificar OpenSSL
if (extension_loaded('openssl')) {
    echo "✅ OpenSSL cargado<br>";
    echo "Versión OpenSSL: " . OPENSSL_VERSION_TEXT . "<br>";
    echo "Versión OpenSSL número: " . OPENSSL_VERSION_NUMBER . "<br>";
    
    // Listar métodos/cifrados disponibles
    echo "<h4>Cifrados SSL disponibles:</h4>";
    $methods = openssl_get_cipher_methods();
    $tls_methods = array_filter($methods, function($method) {
        return stripos($method, 'tls') !== false;
    });
    
    echo "Total métodos: " . count($methods) . "<br>";
    echo "Métodos TLS: " . count($tls_methods) . "<br>";
    
    // Mostrar algunos métodos TLS importantes
    $important_tls = ['TLSv1.2', 'TLSv1.3', 'AES256-GCM-SHA384', 'AES128-GCM-SHA256'];
    foreach ($important_tls as $tls) {
        $found = false;
        foreach ($methods as $method) {
            if (stripos($method, $tls) !== false) {
                echo "✅ $tls disponible<br>";
                $found = true;
                break;
            }
        }
        if (!$found) {
            echo "❌ $tls NO disponible<br>";
        }
    }
} else {
    echo "❌ OpenSSL NO cargado<br>";
}

echo "<hr><h3>4. Configuración de contexto SSL para TLS 1.2:</h3>";

// Mostrar configuración actual
echo "Para forzar TLS 1.2 en PHP, necesitas:<br>";
echo "<pre>";
echo "// Configurar contexto SSL\n";
echo "\$context = stream_context_create([\n";
echo "    'ssl' => [\n";
echo "        'crypto_method' => STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT,\n";
echo "        'verify_peer' => false,\n";
echo "        'verify_peer_name' => false,\n";
echo "        'allow_self_signed' => true\n";
echo "    ]\n";
echo "]);\n";
echo "\n";
echo "// O para MySQLi\n";
echo "mysqli_ssl_set(\$mysqli, NULL, NULL, NULL, NULL, 'TLS_AES_256_GCM_SHA384');\n";
echo "</pre>";
?>