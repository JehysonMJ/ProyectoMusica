<?php
session_start();
require 'database.php';

// Verificar sesión
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Obtener ID del álbum desde URL
$id_album = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_album <= 0) {
    header("Location: tienda.php");
    exit();
}

// Consultar álbum específico con JOIN
$sql_album = "
    SELECT 
        a.*,
        art.NOMBRE_ARTISTA,
        art.PAIS,
        art.FECHA_NACIMIENTO,
        art.GENERO_PRINCIPAL
    FROM albumes a
    INNER JOIN artistas art ON a.ID_ARTISTA = art.ID_ARTISTA
    WHERE a.ID_ALBUM = ?
";
$stmt = $conn->prepare($sql_album);
$stmt->bind_param("i", $id_album);
$stmt->execute();
$album = $stmt->get_result()->fetch_assoc();

if (!$album) {
    header("Location: tienda.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($album['NOMBRE_ALBUM']); ?> - Tienda</title>
    <link rel="stylesheet" href="CSS/tienda.css">
    <style>
        .detalle-container {
            max-width: 1000px;
            margin: 30px auto;
            background: rgba(0, 0, 0, 0.7);
            border-radius: 20px;
            padding: 30px;
            border: 3px solid #00ffff;
            box-shadow: 0 0 30px #ff00ff;
        }
        
        .btn-volver {
            display: inline-block;
            background: #333;
            color: #00ffff;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            margin-bottom: 20px;
        }
        
        .album-detalle {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 30px;
        }
        
        .album-portada img {
            width: 100%;
            border-radius: 15px;
            border: 3px solid #ff00ff;
            box-shadow: 0 0 20px #00ffff;
        }
        
        .album-info-detalle h1 {
            color: #00ffff;
            margin-bottom: 10px;
        }
        
        .album-artista {
            color: #ff00ff;
            font-size: 1.3em;
            margin-bottom: 20px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin: 20px 0;
        }
        
        .info-item {
            background: rgba(255, 0, 255, 0.1);
            padding: 15px;
            border-radius: 10px;
        }
        
        .info-label {
            color: #00ffff;
            font-weight: bold;
            display: block;
        }
        
        .info-value {
            color: #fff;
        }
        
        .album-precio-grande {
            font-size: 2.5em;
            color: #00ff00;
            font-weight: bold;
            text-align: center;
            margin: 30px 0;
        }
        
        .btn-comprar-detalle {
            display: block;
            width: 100%;
            padding: 15px;
            background: linear-gradient(45deg, #00ffff, #ff00ff);
            color: #000;
            border: none;
            border-radius: 10px;
            font-size: 1.2em;
            font-weight: bold;
            cursor: pointer;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <nav>
        <a href="Introduccion.html">Inicio</a>
        <a href="tienda.php">Tienda</a>
        <a href="logout.php" style="color: #ff5555;">Cerrar Sesión</a>
    </nav>

    <div class="detalle-container">
        <a href="tienda.php" class="btn-volver">← Volver a Tienda</a>
        
        <div class="album-detalle">
            <div class="album-portada">
                <?php if (!empty($album['IMAGEN_URL'])): ?>
                    <img src="<?php echo htmlspecialchars($album['IMAGEN_URL']); ?>" 
                         alt="<?php echo htmlspecialchars($album['NOMBRE_ALBUM']); ?>">
                <?php else: ?>
                    <div style="background: #0a0a2a; height: 300px; display: flex; align-items: center; justify-content: center; color: #00ffff; font-size: 4em; border-radius: 15px;">
                        💿
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="album-info-detalle">
                <h1><?php echo htmlspecialchars($album['NOMBRE_ALBUM']); ?></h1>
                <div class="album-artista">
                    🎤 <?php echo htmlspecialchars($album['NOMBRE_ARTISTA']); ?>
                    <?php if (!empty($album['PAIS'])): ?>
                        <span style="color: #ffcc00; font-size: 0.9em;">
                            (<?php echo htmlspecialchars($album['PAIS']); ?>)
                        </span>
                    <?php endif; ?>
                </div>
                
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">🎵 Género:</span>
                        <span class="info-value"><?php echo htmlspecialchars($album['GENERO'] ?? 'Electrónica'); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">🗓️ Año:</span>
                        <span class="info-value">
                            <?php echo date('Y', strtotime($album['FECHA_LANZAALBUM'])); ?>
                        </span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">🏷️ Artista:</span>
                        <span class="info-value"><?php echo htmlspecialchars($album['NOMBRE_ARTISTA']); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">📍 País:</span>
                        <span class="info-value"><?php echo htmlspecialchars($album['PAIS'] ?? 'No especificado'); ?></span>
                    </div>
                    
                    <?php if (!empty($album['FECHA_NACIMIENTO'])): ?>
                    <div class="info-item">
                        <span class="info-label">🎂 Nacimiento:</span>
                        <span class="info-value">
                            <?php echo date('d/m/Y', strtotime($album['FECHA_NACIMIENTO'])); ?>
                        </span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="info-item">
                        <span class="info-label">📦 Stock:</span>
                        <span class="info-value">
                            <?php 
                            $stock = $album['STOCK'] ?? 0;
                            if ($stock > 10) {
                                echo '<span style="color:#00ff00">' . $stock . ' unidades</span>';
                            } elseif ($stock > 0) {
                                echo '<span style="color:#ff9900">Últimas ' . $stock . ' unidades</span>';
                            } else {
                                echo '<span style="color:#ff4444">Agotado</span>';
                            }
                            ?>
                        </span>
                    </div>
                </div>
                
                <?php if (!empty($album['DESCRIPCION'])): ?>
                    <div style="background: rgba(0, 255, 255, 0.1); padding: 20px; border-radius: 10px; margin: 20px 0;">
                        <h3 style="color: #00ffff; margin-top: 0;">Descripción:</h3>
                        <p style="color: #fff; line-height: 1.6;"><?php echo nl2br(htmlspecialchars($album['DESCRIPCION'])); ?></p>
                    </div>
                <?php endif; ?>
                
                <div class="album-precio-grande">
                    $<?php echo number_format($album['PRECIO'] ?? 19.99, 2); ?>
                </div>
                
                <button class="btn-comprar-detalle" 
                        onclick="agregarAlCarritoDetalle(<?php echo $album['ID_ALBUM']; ?>)"
                        <?php echo (($album['STOCK'] ?? 0) <= 0) ? 'disabled' : ''; ?>>
                    🛒 Añadir al Carrito - $<?php echo number_format($album['PRECIO'] ?? 19.99, 2); ?>
                </button>
                
                <a href="tienda.php" class="btn-volver" style="text-align: center; display: block;">
                    ← Seguir Comprando
                </a>
            </div>
        </div>
    </div>

    <script>
        function agregarAlCarritoDetalle(idAlbum) {
            // Obtener datos del álbum actual
            const albumNombre = "<?php echo addslashes($album['NOMBRE_ALBUM']); ?>";
            const albumPrecio = <?php echo $album['PRECIO'] ?? 19.99; ?>;
            
            // Obtener carrito actual
            let carrito = JSON.parse(localStorage.getItem('carrito_albumes')) || [];
            
            // Verificar si ya está en el carrito
            const index = carrito.findIndex(item => item.id === idAlbum);
            
            if (index > -1) {
                carrito[index].cantidad++;
            } else {
                carrito.push({
                    id: idAlbum,
                    nombre: albumNombre,
                    precio: albumPrecio,
                    cantidad: 1
                });
            }
            
            // Guardar en localStorage
            localStorage.setItem('carrito_albumes', JSON.stringify(carrito));
            
            // Mostrar notificación
            alert('🎵 "' + albumNombre + '" añadido al carrito!');
            
            // Redirigir a tienda
            window.location.href = 'tienda.php';
        }
    </script>

    <footer style="margin-top: 50px;">
        <p>© 2025 Tienda de Álbumes Electrónicos</p>
    </footer>
</body>
</html>