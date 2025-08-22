<? php
$conn=mysqli_connect('localhost','root','','restaurent_inventory');
?>


<?php
$servername = "localhost";
$username = "root";      
$password = "";          
$database = "restaurent_inventory"; 
$conn = mysqli_connect($servername, $username, $password, $database);

if(!$conn){
    die("Connection failed: " . mysqli_connect_error());
}
?>
