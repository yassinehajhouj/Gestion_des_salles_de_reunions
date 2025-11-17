<?php
try {

    $pdo = new PDO("mysql:host=localhost;dbname=Gestion_des_salles_de_reunions",
        "root", "");

}catch (Exception $e){
    die('Erreur : ' . $e->getMessage());

 //die('Erreur : impossible de se connecter à la base de donnée');

}

?>

