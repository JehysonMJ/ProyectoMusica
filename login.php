<?php
session_start();
require 'database.php';

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $usuario = trim($_POST['usuario']);
    $password = $_POST['password'];
    
    // Consulta segura con prepared statements
    $sql = "SELECT ID_USUARIO, NOMBRE_USUARIO, PASSWORD, ROL FROM usuarios WHERE NOMBRE_USUARIO = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $usuario);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $row = $result->fetch_assoc();
        
        // Verificar contraseña (hash)
        if (password_verify($password, $row['PASSWORD'])) {
            // Actualizar fecha de último login
            $fecha_login = getCurrentDateTime();
            $update_sql = "UPDATE usuarios SET FECHA_ULTIMO_LOGIN = ? WHERE ID_USUARIO = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("si", $fecha_login, $row['ID_USUARIO']);
            $update_stmt->execute();
            
            // Establecer variables de sesión
            $_SESSION['usuario_id'] = $row['ID_USUARIO'];
            $_SESSION['usuario_nombre'] = $row['NOMBRE_USUARIO'];
            $_SESSION['usuario_rol'] = $row['ROL'];
            
            header("Location: tienda.php");
            exit();
        } else {
            $error = "Usuario o contraseña incorrectos";
        }
    } else {
        $error = "Usuario o contraseña incorrectos";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Login - Tienda Música Electrónica</title>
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
        <h1>🔐 Acceso a la Tienda</h1>
        
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="usuario">Usuario:</label>
                <input type="text" id="usuario" name="usuario" required>
            </div>
            
            <div class="form-group">
                <label for="password">Contraseña:</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <button type="submit">Iniciar Sesión</button>
            
            <div class="register-link">
                ¿No tienes cuenta? <a href="register.php">Regístrate aquí</a>
            </div>
        </form>
    </div>
</body>
</html>