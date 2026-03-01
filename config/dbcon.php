<?php

// MAMP Configuration for Mac
define('DB_SERVER',"localhost");
define('DB_PORT',"3306");           // MAMP MySQL Port
define('DB_USERNAME',"root");       // MAMP default username
define('DB_PASSWORD',"root");       // MAMP default password (change if modified)
define('DB_DATABASE',"parkingdb");

$conn= mysqli_connect(DB_SERVER,DB_USERNAME,DB_PASSWORD,DB_DATABASE,DB_PORT);

if(!$conn){
    die("Connection Failed: ".mysqli_connect_error());
}


?>