<?php
//define koneksi variable
$host = "10.99.23.18:3306"; //36.67.157.195:33306 lama
$base = "semarang_sit_binaamal"; //
$user = "root";
$pawd = "Smartpay1ct"; //

// $host = "localhost:3306";//36.67.157.195:33306 lama
// $base = "db_demo_haha";//
// $user = "root";
// $pawd = "";//

$dbhandle = mysql_connect($host, $user, $pawd) or die("Couldn't connect to MySQL Server on $host");

//select a database to work with
$selected = mysql_select_db($base, $dbhandle) or die("Couldn't open database $dbhandle");
