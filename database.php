<?php
// database.php
$host = "localhost";
$username = "root";
$password = "";
$database = "musicaelectronica";

// Crear conexión
$conn = new mysqli($host, $username, $password, $database);

// Verificar conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// Establecer charset
$conn->set_charset("utf8");

// Función para obtener fecha actual en formato MySQL
function getCurrentDateTime() {
    return date('Y-m-d H:i:s');
}
?>