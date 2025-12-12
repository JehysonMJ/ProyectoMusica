<?php
session_start();
require 'database.php';

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $usuario = trim($_POST['usuario']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validaciones
    if (empty($nombre) || empty($email) || empty($usuario) || empty($password)) {
        $error = "Todos los campos son obligatorios";
    } elseif ($password !== $confirm_password) {
        $error = "Las contraseñas no coinciden";
    } elseif (strlen($password) < 6) {
        $error = "La contraseña debe tener al menos 6 caracteres";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email no válido";
    } else {
        // Verificar si usuario o email ya existen
        $check_sql = "SELECT ID_USUARIO FROM usuarios WHERE NOMBRE_USUARIO = ? OR EMAIL = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("ss", $usuario, $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $error = "El usuario o email ya están registrados";
        } else {
            // Hash de la contraseña
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $fecha_registro = getCurrentDateTime();
            $rol = "usuario"; // Rol por defecto
            
            // Insertar nuevo usuario
            $insert_sql = "INSERT INTO usuarios (NOMBRE_USUARIO, EMAIL, FECHA_REGISTRO, PASSWORD, ROL) VALUES (?, ?, ?, ?, ?)";
            $insert_stmt = $conn->prepare($insert_sql);
            $insert_stmt->bind_param("sssss", $usuario, $email, $fecha_registro, $password_hash, $rol);
            
            if ($insert_stmt->execute()) {
                $success = "¡Registro exitoso! Ahora puedes iniciar sesión.";
            } else {
                $error = "Error en el registro: " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro - Tienda Música Electrónica</title>
    <link rel="stylesheet" href="CSS/login.css">
</head>
<body>
    <nav>
        <a href="Introduccion.html">Inicio</a>
        <a href="Historia.html">Historia</a>
        <a href="Generos.html">Géneros</a>
        <a href="Galeria.html">DJs/Festivales</a>
        <a href="Canciones.html">Canciones</a>
        <a href="Multimedia.html">Multimedia</a>
        <a href="Formulario.html">Formulario</a>
        <a href="login.php">Tienda</a>
    </nav>

    <div class="login-container">
        <h1>📝 Registro de Usuario</h1>
        
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div style="background: rgba(0,255,0,0.2); color: #4CAF50; padding: 10px; border-radius: 5px; margin-bottom: 20px; border: 1px solid #4CAF50;">
                <?php echo $success; ?>
                <br>
                <a href="login.php">Ir al login</a>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="nombre">Nombre Completo:</label>
                <input type="text" id="nombre" name="nombre" required>
            </div>
            
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" required>
            </div>
            
            <div class="form-group">
                <label for="usuario">Nombre de Usuario:</label>
                <input type="text" id="usuario" name="usuario" required>
            </div>
            
            <div class="form-group">
                <label for="password">Contraseña (mínimo 6 caracteres):</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirmar Contraseña:</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            
            <button type="submit">Registrarse</button>
            
            <div class="register-link">
                ¿Ya tienes cuenta? <a href="login.php">Inicia sesión aquí</a>
            </div>
        </form>
    </div>
</body>
</html>