<?php

require '../config/function.php';

if(isset($_SESSION['auth']))
{
    logoutSession();
    redirect('../index.php','Logged Out Successfully');
}

?>