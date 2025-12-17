<?php
$tienda = $_POST["tienda"];
$tiendaN = $_POST["tiendaN"];
$archivo = fopen('archivos/'.$tienda.'.txt', 'r');
while(!feof($archivo)){
    $tabla = fread($archivo, 10);
}
fclose($archivo);

header('Content-type: application/vnd.ms-excel;charset=iso-8859-15');
header('Content-Disposition: attachment; filename='.$tienda.'-'.$tiendaN.'-E.txt');

echo file_get_contents('archivos/'.$tienda.'-E.txt');

?>