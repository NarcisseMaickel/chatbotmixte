<?php

$host = "localhost";
$user = "root";
$password = "";
$db = "chatbot_db";

$conn = new mysqli($host,$user,$password,$db);

if($conn->connect_error){
die("Erreur connexion");
}

?>