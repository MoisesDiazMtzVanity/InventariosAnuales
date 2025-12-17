<?php
$tienda = $_POST["tienda"];
$tiendaN = $_POST["tiendaN"];
$totalPrendas = $_POST["totalPrendas"];


header("Content-Type: text/plain");
header('Content-Disposition: attachment; filename="TXTieanCorrectos/'.$tienda.$tiendaN.'_'.$totalPrendas.'.txt"');
echo file_get_contents('TXTieanCorrectos/_'.$tienda.$tiendaN.'_'.$totalPrendas.'.txt');


//header('Content-type: application/vnd.ms-excel;charset=iso-8859-15');
//header('Content-Disposition: attachment; filename='.$tienda.'-'.$tiendaN.'-'.$totalPrendas.'.xls');

//echo '<table border="1">'.file_get_contents('archivos/'.$tienda.'.txt').'<table>';

?>
