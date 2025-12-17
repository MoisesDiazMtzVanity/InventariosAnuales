<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);



$archivoSubidoExitosamente=false;
if($_POST){
	$name=$_FILES['archivo2']['name'];  
    $temp_name=$_FILES['archivo2']['tmp_name'];  
    if(isset($name) and !empty($name)){
    	$location = 'archivos/';      
    	if(move_uploaded_file($temp_name, $location.$name)){
    		$archivoSubidoExitosamente=true;
        }
    } 
    else{
    	echo 'No se ha subido ningún archivo<br><a href="../">Regresar</a>';
	}
}

if($archivoSubidoExitosamente){
	 require "../conexion/conexion.php";
        $tienda = $_POST["tienda"];
        $tiendaN = $_POST["tiendaN"];

	$sql="
		SELECT IEAN, ALMCANT FROM FALM
		LEFT JOIN FINV
		ON FALM.ISEQ = FINV.ISEQ
		WHERE ALMNUM = '".$tienda."'
		AND IEAN != '' 
		;";
	
	 $servicesObject = new conexionClassProscai();
         $conexionProscai = $servicesObject->conectarBDProscai();
         if($conexionProscai){
            $result=mysqli_query($conexionProscai,$sql);
         }
         $conexionProscai = $servicesObject->desconectarBDProscai($conexionProscai);

	 $rows = array();
                while($myRow = mysqli_fetch_array($result, MYSQLI_ASSOC)){
                //$rows[] = $myRow;
		$rows[array_shift($myRow)] = array_shift($myRow); 
         }
         /*echo "<pre>";
         print_r($rows);
         echo "</pre>";*/

  	$archivo = fopen($location.$name, 'r');
  	while(!feof($archivo)){
    	$linea_de_texto[] = fgetcsv($archivo, 1024);
  	}
  	fclose($archivo);

  	$tabla="<tr><td>TDA</td><td>FECHA</td><td>IEAN_RGIS</td><td>STATUS</td><!--<td>CANT_RGIS</td>--><td>CANT</td></tr>";
  	$txt1='';
  	$arregloDeNoEncontradas[0][0]='';
  	$controlADNE=0;
  	$totalPrendas=0;
  	for($f=0; $f<count($linea_de_texto)-1; $f++){
                  if(isset($rows["".$linea_de_texto[$f][2]])){
				$tabla.="<tr>";
					$tabla.="<td>";
   					$tabla.=$linea_de_texto[$f][0];
   					$tabla.="</td>";
   					$tabla.="<td>";
   					$tabla.=$linea_de_texto[$f][1];
   					$tabla.="</td>";
   					$tabla.='<td style=\'mso-number-format:"@";\'>';
   					$tabla.=$linea_de_texto[$f][2];
   					$tabla.="</td>";
   					$tabla.='<td style=\'mso-number-format:"@";\'>';
   					//$tabla.=$row['IEAN'];
					$tabla.="OK";
   					//$txt1.=$row['IEAN'].'';
					$txt1.=$linea_de_texto[$f][2].'	';
   					$tabla.="</td>";
   					$tabla.='<td>';
   					$tabla.=$linea_de_texto[$f][3];
   					$totalPrendas+=$linea_de_texto[$f][3];
   					$txt1.=$linea_de_texto[$f][3]."\r\n";
   					$tabla.="</td>";
   					//$tabla.="<td>";
   					//$tabla.=$row['ALMCANT'];
   					//$tabla.="</td>";
   				$tabla.="</tr>";
		}
		else{
			$arregloDeNoEncontradas[$controlADNE][0]=$linea_de_texto[$f][0];
			$arregloDeNoEncontradas[$controlADNE][1]=$linea_de_texto[$f][1];
			$arregloDeNoEncontradas[$controlADNE][2]=$linea_de_texto[$f][2];
			$arregloDeNoEncontradas[$controlADNE][3]=$linea_de_texto[$f][3];
   			$controlADNE++;
		}
	}
	//$tabla.='<form action="descargarArchivos.php" method="post" name="formulario1">';
	$tabla2='';
	for($i=0;$i<$controlADNE;$i++){
		$tabla2.="<tr>";
			$tabla2.="<td>";
   			$tabla2.=$arregloDeNoEncontradas[$i][0];
   			$tabla2.="</td>";
   			$tabla2.="<td>";
   			$tabla2.=$arregloDeNoEncontradas[$i][1];
   			$tabla2.="</td>";
   			$tabla2.='<td style=\'mso-number-format:"@";\'>';
   			$tabla2.=$arregloDeNoEncontradas[$i][2];
   			$tabla2.="</td>";
   			$tabla2.="<td>";
   			$tabla2.="Corregir";
   			$tabla2.="</td>";
   			$tabla2.="<td>";
   			$tabla2.=$arregloDeNoEncontradas[$i][3];
   			$tabla2.="</td>";
   			$tabla2.="</tr>";
	}


  $txtu=($tabla.$tabla2);
  $fh = fopen("archivos/".$tienda.".txt", 'w') or die("Se produjo un error al crear el archivo");
  fwrite($fh, $txtu) or die("No se pudo escribir en el archivo xls general");
  fclose($fh);

  $fh = fopen("TXTieanCorrectos/_".$tienda.$tiendaN."_".$totalPrendas.".txt", 'w') or die("Se produjo un error al crear el archivo");
  $txtu=($txt1);
  fwrite($fh, $txtu) or die("No se pudo escribir en el archivo txt solo correctos");
  fclose($fh);

  if($tabla2!=""){
  	$fh = fopen("archivos/".$tienda."-E.txt", 'w') or die("Se produjo un error al crear el archivo");
        $txtu=$txt1;
  	fwrite($fh,$txtu) or die("No se pudo escribir en el archivo xls errores");
  	fclose($fh);
  }


	$botonesDescarga='<form action="descargarXLS.php" method="post"target="_blank">
							<input name="tienda" type="hidden" value="'.$tienda.'">
							<input name="tiendaN" type="hidden" value="'.$tiendaN.'">
							<input name="totalPrendas" type="hidden" value="'.$totalPrendas.'">
							<button type="submit" class="btn btn-primary btn-lg btn-block">Descargar XLS</button>
						</form>';
	$botonesDescarga.='<form action="descargarTXTsinE.php" method="post">
							<input name="tienda" type="hidden" value="'.$tienda.'">
							<input name="tiendaN" type="hidden" value="'.$tiendaN.'">
							<input name="totalPrendas" type="hidden" value="'.$totalPrendas.'">
							<button type="submit" class="btn btn-primary btn-lg btn-block">Descargar TXT sin Errores</button>
						</form>';
	if($tabla2!=""){
	$botonesDescarga.='<form action="descargarErrores.php" method="post" target="_blank">
							<input name="tienda" type="hidden" value="'.$tienda.'">
							<input name="tiendaN" type="hidden" value="'.$tiendaN.'">
							<button type="submit" class="btn btn-primary btn-lg btn-block">Descargar XLS solo Errores</button>
						</form>';
	}


	echo '<html>
			<head>
				<meta charset="utf-8">
    			<meta name="viewport" content="width=device-width, initial-scale=1">
    			<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  				<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
  				<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js"></script>
  				<script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
			</head>
			<body>
<center>
<table border=1>
';
	echo $tabla;

	echo $tabla2;

	echo'</table></center>';

	echo '<center><div class="row"></div><div class="col-sm-4"><br></div><div class="col-sm-4">'.$botonesDescarga.'</div><div class="col-sm-4"><br></div><center>';


echo '</body>
</html>';
}

?>
