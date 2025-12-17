<?
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require "conexion/conexion.php";

$archivoCSV = "PRUEBA-RGIS UNIV 14DIC20.csv";
$csv = leerCSV($archivoCSV);

function leerCSV($archivoCSV){
  $file_handle = fopen($archivoCSV, 'r');
  while(!feof($file_handle)){
    $linea_de_texto[] = fgetcsv($file_handle, 1024);
  }
  fclose($file_handle);
  return $linea_de_texto;
}

/*
for($f=0; $f<count($csv)-1; $f++){
  for($c=0; $c<count($csv[$f]); $c++){
  	if($c==count($csv[$f])-1){
  		echo $csv[$f][$c];
  	}
  	else{
  		echo $csv[$f][$c].",";
  	}
  }
  echo "<br>";
}
*/


$sql="select iean as codigo from finv where substring(ICOD,1,1) not in ('$','#','+',' ');";
//where idtda=".$csv[0][0]." and imei=".$csv[0][2];

$result=odbc_exec($connection,$sql)or die(exit("Error en odbc_exec"));
print odbc_result_all($result,"border=1");

?>