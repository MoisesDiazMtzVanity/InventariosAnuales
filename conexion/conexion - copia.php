<?php
/*Conexion por ODBC  
$dsn = 'prueba2';

$user = 'consultas';
$pass = '2222';

$connection = odbc_connect( $dsn, $user, $pass );
*/
// 61125
class conexionClassProscai{
    function conectarBDProscai(){
        $db_host        = 'a.galio.net';
        $db_user        = 'u125';
        $db_pass        = '$20VAN21.';
        $db_database    = 'db125vanity'; 
        $db_port        = '61125';
        $conexionProscai = mysqli_connect($db_host,$db_user,$db_pass,$db_database,$db_port);
        mysqli_select_db($conexionProscai,$db_database); 
        return $conexionProscai;
    }

    function desconectarBDProscai($conexionProscai){
        $closecon = mysqli_close($conexionProscai);
        return $closecon;
    }
}


?>
