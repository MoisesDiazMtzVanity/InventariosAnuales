<?php
if($_POST){
	$erroneas = $_POST["noErroneas"];
	$erronea=array();
	for($i=0;$i<$erroneas;$i++){
		$erronea[$i] = $_POST["erronea".$i];
		echo $erronea[$i]."<br>";
	}
}
?>
