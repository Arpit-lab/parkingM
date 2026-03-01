<?php
        // MAMP Configuration for Mac
        $dbhost = "localhost";
        $dbuser = "root";
        $dbpass = "root";          // MAMP default password
        $dbname = "parkingdb";
        $dbport = "3306";           // MAMP MySQL Port
        
        //database connection
        global $conn ;
        $conn= mysqli_connect($dbhost, $dbuser, $dbpass, $dbname, $dbport);
        
        if(!$conn) {
            die("Connection Failed: " . mysqli_connect_error());
        }
?>