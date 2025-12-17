<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);




require "../conexion/conexion.php";

$tienda = $_POST["tienda"];

$sql="
SELECT CATDESCR FROM FALMCAT
WHERE CATALM = '".$tienda."';";



//$result=odbc_exec($connection,$sql)or die(exit("Error en odbc_exec")); Por ODBC


$servicesObject = new conexionClassProscai();
$conexionProscai = $servicesObject->conectarBDProscai();
   if($conexionProscai){
         $result=mysqli_query($conexionProscai,$sql);
   }
$conexionProscai = $servicesObject->desconectarBDProscai($conexionProscai);


$rows = array();
//while($myRow = odbc_fetch_array( $result )){ Por ODBC
while($myRow = mysqli_fetch_array($result, MYSQLI_NUM)){
    $rows[] = $myRow;
}

foreach($rows as $row) {
   foreach($row as $key => $value) {
       //echo $key . ': '. $value;
   		$tiendaNombre=$value;
   }
}

echo '<!DOCTYPE html>
<html>
<head>
	<title>Inventario de '.$tiendaNombre.'</title>
	<meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  	<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
  	<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js"></script>
  	<script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</head>
<body>
    <div class="row">
		<div class="col-sm-12">
			<br>
		</div>
	</div>
	<div class="row">
		<div class="col-sm-4">
			<br>
		</div>
        <div class="col-sm-4">
        	<center>
            	<h4>Subir el archivo correspondiente a la tienda</h4>
            	<h3>'.$tiendaNombre.'</h3>
           	</center>
			<form action="subeArchivo.php" method="post" name="formulario1" enctype="multipart/form-data">
				<div class="custom-file">
					<input type="hidden" name="MAX_FILE_SIZE" value="512000" />
    				<input type="file" class="custom-file-input" id="customFile" name="archivo2">
    				<label class="custom-file-label" for="customFile">Choose file</label>
    				<input name="tienda" type="hidden" value="'.$tienda.'">
    				<input name="tiendaN" type="hidden" value="'.$tiendaNombre.'">
    				<!--<input type="file" name="archivo2">
    				<button type="submit">Subir</button>-->
  				</div>
				<div class="form-group">
					<br>
					<button type="submit" class="btn btn-primary btn-lg btn-block">Subir</button>
				</div>
			</form>
		</div>
		<div class="col-sm-4">
			<br>
		</div>
	</div>
	<script>
		// name of the file appear on select
		$(".custom-file-input").on("change", function() {
			console.log("hola");
  			var fileName = $(this).val().split("\\\").pop();
  			console.log(fileName);
  			$(this).siblings(".custom-file-label").addClass("selected").html(fileName);
		});
	</script>
</body>
</html>';

?>
