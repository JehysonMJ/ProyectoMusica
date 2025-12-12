<?php
session_start();
require 'database.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Generar token CSRF para seguridad
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Obtener información del usuario
$usuario_id = $_SESSION['usuario_id'];
$sql_usuario = "SELECT * FROM usuarios WHERE ID_USUARIO = ?";
$stmt_usuario = $conn->prepare($sql_usuario);
$stmt_usuario->bind_param("i", $usuario_id);
$stmt_usuario->execute();
$result_usuario = $stmt_usuario->get_result();
$usuario = $result_usuario->fetch_assoc();

// Obtener álbumes con JOIN a artistas
$sql_albumes = "
    SELECT 
        a.ID_ALBUM,
        a.NOMBRE_ALBUM,
        a.FECHA_LANZAALBUM,
        a.PRECIO,
        a.DESCRIPCION,
        a.IMAGEN_URL,
        a.GENERO AS GENERO_ALBUM,
        a.STOCK,
        art.ID_ARTISTA,
        art.NOMBRE_ARTISTA,
        art.PAIS,
        art.GENERO_PRINCIPAL AS GENERO_ARTISTA
    FROM albumes a
    INNER JOIN artistas art ON a.ID_ARTISTA = art.ID_ARTISTA
    WHERE a.STOCK > 0  -- Solo mostrar álbumes con stock disponible
    ORDER BY a.FECHA_LANZAALBUM DESC
    LIMIT 12
";

$result_albumes = $conn->query($sql_albumes);
$total_albumes = $result_albumes->num_rows;
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Tienda de Álbumes - Música Electrónica</title>
    <link rel="stylesheet" href="CSS/tienda.css">
    <style>
        /* Estilos para álbumes con info de artista */
        .album-card {
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        
        .album-badge {
            position: absolute;
            top: 10px;
            left: 10px;
            background: rgba(255, 0, 255, 0.9);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: bold;
            z-index: 2;
        }
        
        .artist-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(0, 255, 255, 0.9);
            color: #000;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: bold;
            z-index: 2;
        }
        
        .album-image-container {
            position: relative;
            height: 200px;
            overflow: hidden;
            border-radius: 10px;
            margin-bottom: 15px;
        }
        
        .album-image-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        
        .album-card:hover .album-image-container img {
            transform: scale(1.05);
        }
        
        .no-image {
            background: linear-gradient(135deg, #0f0f1a, #1a0033);
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #00ffff;
            font-size: 3em;
        }
        
        .album-info {
            padding: 10px 0;
        }
        
        .album-title {
            color: #00ffff;
            font-size: 1.2em;
            margin: 0 0 5px 0;
            min-height: 3em;
        }
        
        .artist-info {
            color: #ff00ff;
            font-size: 0.95em;
            margin: 5px 0;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .artist-country {
            color: #ffcc00;
            font-size: 0.85em;
            display: inline-block;
            padding: 2px 8px;
            background: rgba(255, 204, 0, 0.1);
            border-radius: 10px;
            margin-left: 5px;
        }
        
        .album-details {
            display: flex;
            justify-content: space-between;
            margin: 10px 0;
            font-size: 0.9em;
        }
        
        .album-year {
            color: #00ffcc;
        }
        
        .album-genre {
            color: #ff66ff;
            background: rgba(255, 102, 255, 0.1);
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 0.85em;
        }
        
        .album-price {
            color: #00ff00;
            font-size: 1.3em;
            font-weight: bold;
            text-align: center;
            margin: 15px 0;
        }
        
        .stock-info {
            text-align: center;
            font-size: 0.9em;
            margin-bottom: 10px;
        }
        
        .in-stock {
            color: #00ff00;
        }
        
        .low-stock {
            color: #ff9900;
        }
        
        .out-stock {
            color: #ff4444;
        }
        
        .album-actions {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }
        
        .btn-comprar {
            flex: 2;
            background: linear-gradient(45deg, #00ffff, #0099ff);
        }
        
        .btn-detalles {
            flex: 1;
            background: linear-gradient(45deg, #ff00ff, #cc00cc);
        }
        
        .stats-bar {
            background: rgba(0, 255, 255, 0.1);
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
            display: flex;
            justify-content: space-around;
            text-align: center;
        }
        
        .stat-item {
            color: #00ffff;
        }
        
        .stat-number {
            font-size: 2em;
            font-weight: bold;
            color: #ff00ff;
        }
        
        /* Estilos para el carrito mejorado */
        .carrito-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 15px;
            background: rgba(255, 255, 255, 0.1);
            margin: 8px 0;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .carrito-item:hover {
            background: rgba(255, 255, 255, 0.15);
        }
        
        .carrito-item-info {
            flex: 3;
            display: flex;
            flex-direction: column;
        }
        
        .carrito-item-nombre {
            color: #00ffff;
            font-weight: bold;
            margin-bottom: 3px;
        }
        
        .carrito-item-detalles {
            color: #cccccc;
            font-size: 0.9em;
        }
        
        .carrito-item-cantidad {
            flex: 1;
            text-align: center;
            color: #ff00ff;
            font-weight: bold;
        }
        
        .carrito-item-precio {
            flex: 1;
            text-align: right;
            color: #00ff00;
            font-weight: bold;
            margin-right: 15px;
        }
        
        .carrito-item-eliminar {
            background: #ff4444;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .carrito-item-eliminar:hover {
            background: #ff6666;
            transform: scale(1.1);
        }
        
        .btn-comprar-final {
            background: linear-gradient(45deg, #00ff00, #00cc00);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 10px;
            font-size: 1.1em;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 20px;
            width: 100%;
        }
        
        .btn-comprar-final:hover {
            background: linear-gradient(45deg, #00cc00, #009900);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 255, 0, 0.3);
        }
        
        .btn-comprar:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none !important;
        }
    </style>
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
        <a href="tienda.php">Tienda</a>
        <a href="logout.php" style="color: #ff5555;">Cerrar Sesión</a>
    </nav>

    <div class="tienda-header">
        <h1>🎵 Tienda de Álbumes Electrónicos</h1>
        <p class="bienvenida">Bienvenido, <strong><?php echo htmlspecialchars($usuario['NOMBRE_USUARIO']); ?></strong></p>
        <p class="subtitulo">Explora los mejores álbumes de tus artistas favoritos</p>
    </div>

    <!-- Barra de estadísticas -->
    <div class="stats-bar">
        <div class="stat-item">
            <div class="stat-number"><?php echo $total_albumes; ?></div>
            <div>Álbumes Disponibles</div>
        </div>
        <div class="stat-item">
            <div class="stat-number">
                <?php 
                // Contar artistas únicos
                $sql_artistas_count = "SELECT COUNT(DISTINCT ID_ARTISTA) as total FROM albumes";
                $result_count = $conn->query($sql_artistas_count);
                echo $result_count->fetch_assoc()['total'] ?? 0;
                ?>
            </div>
            <div>Artistas</div>
        </div>
        <div class="stat-item">
            <div class="stat-number">
                <?php
                // Precio promedio
                $sql_avg_price = "SELECT AVG(PRECIO) as promedio FROM albumes";
                $result_avg = $conn->query($sql_avg_price);
                $promedio = $result_avg->fetch_assoc()['promedio'] ?? 0;
                echo '$' . number_format($promedio, 2);
                ?>
            </div>
            <div>Precio Promedio</div>
        </div>
    </div>

    <div class="productos-container">
        <h2>💿 Catálogo de Álbumes</h2>
        
        <?php if ($total_albumes > 0): ?>
            <div class="productos-grid">
                <?php while($album = $result_albumes->fetch_assoc()): 
                    // Determinar estado de stock
                    $stock_class = '';
                    $stock_text = '';
                    if ($album['STOCK'] > 10) {
                        $stock_class = 'in-stock';
                        $stock_text = 'Disponible';
                    } elseif ($album['STOCK'] > 0 && $album['STOCK'] <= 10) {
                        $stock_class = 'low-stock';
                        $stock_text = 'Últimas ' . $album['STOCK'] . ' unidades';
                    } else {
                        $stock_class = 'out-stock';
                        $stock_text = 'Agotado';
                    }
                ?>
                    <div class="producto album-card">
                        <!-- Badges -->
                        <div class="album-badge">ÁLBUM</div>
                        <div class="artist-badge"><?php echo substr($album['GENERO_ALBUM'] ?? 'EDM', 0, 10); ?></div>
                        
                        <!-- Contenedor de imagen -->
                        <div class="album-image-container">
                            <?php if (!empty($album['IMAGEN_URL'])): ?>
                                <img src="<?php echo htmlspecialchars($album['IMAGEN_URL']); ?>" 
                                     alt="<?php echo htmlspecialchars($album['NOMBRE_ALBUM']); ?>"
                                     onerror="this.src='https://via.placeholder.com/300x300/0a0a2a/00ffff?text='+encodeURIComponent('<?php echo $album['NOMBRE_ALBUM'] ?>')">
                            <?php else: ?>
                                <div class="no-image">💿</div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Información del álbum -->
                        <div class="album-info">
                            <h3 class="album-title"><?php echo htmlspecialchars($album['NOMBRE_ALBUM']); ?></h3>
                            
                            <!-- Información del artista -->
                            <div class="artist-info">
                                <span>🎤 <?php echo htmlspecialchars($album['NOMBRE_ARTISTA']); ?></span>
                                <?php if (!empty($album['PAIS'])): ?>
                                    <span class="artist-country"><?php echo htmlspecialchars($album['PAIS']); ?></span>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Detalles del álbum -->
                            <div class="album-details">
                                <?php if (!empty($album['FECHA_LANZAALBUM'])): ?>
                                    <span class="album-year">
                                        🗓️ <?php echo date('Y', strtotime($album['FECHA_LANZAALBUM'])); ?>
                                    </span>
                                <?php endif; ?>
                                
                                <?php if (!empty($album['GENERO_ARTISTA'])): ?>
                                    <span class="album-genre"><?php echo htmlspecialchars($album['GENERO_ARTISTA']); ?></span>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Descripción corta -->
                            <?php if (!empty($album['DESCRIPCION'])): ?>
                                <p class="descripcion">
                                    <?php 
                                    $desc = htmlspecialchars($album['DESCRIPCION']);
                                    echo strlen($desc) > 80 ? substr($desc, 0, 80) . '...' : $desc;
                                    ?>
                                </p>
                            <?php endif; ?>
                            
                            <!-- Precio -->
                            <div class="album-price">
                                $<?php echo number_format($album['PRECIO'] ?? 19.99, 2); ?>
                            </div>
                            
                            <!-- Stock -->
                            <div class="stock-info <?php echo $stock_class; ?>">
                                📦 <?php echo $stock_text; ?>
                            </div>
                            
                            <!-- Botones de acción -->
                            <div class="album-actions">
                                <button class="btn-comprar" 
                                        onclick="agregarAlCarrito(<?php echo $album['ID_ALBUM']; ?>, '<?php echo htmlspecialchars(addslashes($album['NOMBRE_ALBUM'])); ?>', <?php echo $album['PRECIO'] ?? 19.99; ?>, '<?php echo htmlspecialchars(addslashes($album['NOMBRE_ARTISTA'])); ?>')"
                                        <?php echo ($album['STOCK'] <= 0) ? 'disabled' : ''; ?>>
                                    🛒 Añadir
                                </button>
                                <button class="btn-detalles" 
                                        onclick="window.location.href='album_detalle.php?id=<?php echo $album['ID_ALBUM']; ?>'">
                                    👁️ Ver
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="no-albums">
                <h3>📭 No hay álbumes disponibles en este momento</h3>
                <p>Estamos actualizando nuestro catálogo. Vuelve pronto.</p>
                
                <!-- Sugerencia para agregar álbumes -->
                <?php if ($usuario['ROL'] == 'admin'): ?>
                    <a href="admin_agregar_album.php" class="btn-admin">➕ Agregar Nuevo Álbum</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Carrito de compras -->
    <div class="carrito-section">
        <h2>🛒 Tu Carrito de Compras</h2>
        <div id="carrito-contenido">
            <div class="carrito-vacio" id="carrito-vacio">
                <p>Tu carrito está vacío</p>
                <p>Selecciona álbumes para comprar</p>
            </div>
            <div id="carrito-items" style="display: none;"></div>
        </div>
        <div id="carrito-total" style="display: none;">
            <h3>Total: $<span id="total-precio">0.00</span></h3>
            <button class="btn-comprar-final" onclick="checkout()">🚀 Finalizar Compra y Generar Ticket</button>
            <p style="font-size: 0.9em; color: #cccccc; margin-top: 10px;">Se generará un archivo PDF con los detalles de tu compra</p>
        </div>
    </div>

    <!-- Información del usuario -->
    <div class="info-usuario-detallada">
        <h2>📋 Tu Información</h2>
        <div class="info-card">
            <p><strong>Usuario:</strong> <?php echo htmlspecialchars($usuario['NOMBRE_USUARIO']); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($usuario['EMAIL']); ?></p>
            <p><strong>Rol:</strong> <?php echo htmlspecialchars($usuario['ROL']); ?></p>
            <p><strong>Registrado desde:</strong> <?php echo date('d/m/Y', strtotime($usuario['FECHA_REGISTRO'])); ?></p>
            <p><strong>Último acceso:</strong> <?php echo date('d/m/Y H:i', strtotime($usuario['FECHA_ULTIMO_LOGIN'])); ?></p>
        </div>
        <a href="logout.php" class="btn-logout">🚪 Cerrar Sesión</a>
    </div>

    <!-- JavaScript para el carrito -->
    <script>
        let carrito = JSON.parse(localStorage.getItem('carrito_albumes')) || [];
        
        function agregarAlCarrito(id, nombre, precio, artista) {
            // Verificar si ya está en el carrito
            const index = carrito.findIndex(item => item.id === id);
            
            if (index > -1) {
                // Incrementar cantidad
                carrito[index].cantidad++;
            } else {
                // Agregar nuevo item
                carrito.push({
                    id: id,
                    nombre: nombre,
                    precio: parseFloat(precio),
                    artista: artista,
                    cantidad: 1
                });
            }
            
            // Guardar en localStorage
            localStorage.setItem('carrito_albumes', JSON.stringify(carrito));
            
            // Mostrar notificación
            mostrarNotificacion('🎵 "' + nombre + '" añadido al carrito');
            
            // Actualizar interfaz
            actualizarCarrito();
        }
        
        function mostrarNotificacion(mensaje) {
            // Crear elemento de notificación
            const notif = document.createElement('div');
            notif.style.cssText = `
                position: fixed;
                top: 100px;
                right: 20px;
                background: linear-gradient(45deg, #00ffff, #ff00ff);
                color: #000;
                padding: 15px 20px;
                border-radius: 10px;
                z-index: 10000;
                font-weight: bold;
                box-shadow: 0 0 20px #00ffff;
                animation: slideIn 0.3s ease;
            `;
            notif.textContent = mensaje;
            document.body.appendChild(notif);
            
            // Remover después de 3 segundos
            setTimeout(() => {
                notif.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => notif.remove(), 300);
            }, 3000);
        }
        
        function actualizarCarrito() {
            const carritoVacio = document.getElementById('carrito-vacio');
            const carritoItems = document.getElementById('carrito-items');
            const carritoTotal = document.getElementById('carrito-total');
            const totalPrecio = document.getElementById('total-precio');
            
            if (carrito.length === 0) {
                carritoVacio.style.display = 'block';
                carritoItems.style.display = 'none';
                carritoTotal.style.display = 'none';
                return;
            }
            
            // Calcular total
            let total = 0;
            let itemsHTML = '<h3>Álbumes en el carrito:</h3>';
            
            carrito.forEach((item, index) => {
                const subtotal = item.precio * item.cantidad;
                total += subtotal;
                
                itemsHTML += `
                    <div class="carrito-item">
                        <div class="carrito-item-info">
                            <span class="carrito-item-nombre">${item.nombre}</span>
                            <span class="carrito-item-detalles">${item.artista}</span>
                        </div>
                        <div class="carrito-item-cantidad">
                            ${item.cantidad} x
                        </div>
                        <div class="carrito-item-precio">
                            $${item.precio.toFixed(2)}
                        </div>
                        <button class="carrito-item-eliminar" onclick="eliminarDelCarrito(${index})">
                            ❌
                        </button>
                    </div>
                `;
            });
            
            carritoVacio.style.display = 'none';
            carritoItems.innerHTML = itemsHTML;
            carritoItems.style.display = 'block';
            totalPrecio.textContent = total.toFixed(2);
            carritoTotal.style.display = 'block';
        }
        
        function eliminarDelCarrito(index) {
            if (confirm('¿Eliminar este álbum del carrito?')) {
                carrito.splice(index, 1);
                localStorage.setItem('carrito_albumes', JSON.stringify(carrito));
                actualizarCarrito();
                mostrarNotificacion('🗑️ Álbum eliminado del carrito');
            }
        }
        
        function checkout() {
            if (carrito.length === 0) {
                alert('El carrito está vacío');
                return;
            }
            
            const total = carrito.reduce((sum, item) => sum + (item.precio * item.cantidad), 0);
            
            if (confirm(`¿Confirmar compra de ${carrito.length} álbumes por $${total.toFixed(2)}?\n\nSe generará un ticket en PDF con los detalles de tu compra.`)) {
                // Mostrar indicador de carga
                mostrarNotificacion('⏳ Procesando compra...');
                
                // Limpiar JSON para evitar problemas
                const carritoJSON = JSON.stringify(carrito).replace(/\\/g, '');
                
                // Crear formulario para enviar datos al servidor
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'generar_ticket.php';
                form.style.display = 'none';
                
                // Agregar datos del carrito
                const carritoInput = document.createElement('input');
                carritoInput.type = 'hidden';
                carritoInput.name = 'carrito';
                carritoInput.value = carritoJSON;
                form.appendChild(carritoInput);
                
                // Agregar token CSRF
                const csrf = document.createElement('input');
                csrf.type = 'hidden';
                csrf.name = 'csrf_token';
                csrf.value = '<?php echo $_SESSION['csrf_token']; ?>';
                form.appendChild(csrf);
                
                // Enviar formulario
                document.body.appendChild(form);
                
                // Limpiar carrito solo después de enviar
                localStorage.removeItem('carrito_albumes');
                carrito = [];
                actualizarCarrito();
                
                form.submit();
            }
        }
        
        // Inicializar carrito al cargar la página
        document.addEventListener('DOMContentLoaded', actualizarCarrito);
        
        // Agregar estilos CSS para animaciones
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideIn {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            @keyframes slideOut {
                from { transform: translateX(0); opacity: 1; }
                to { transform: translateX(100%); opacity: 0; }
            }
        `;
        document.head.appendChild(style);
    </script>

    <footer>
        <p>© 2025 Tienda de Álbumes Electrónicos - Todos los derechos reservados</p>
        <p>Catálogo con <?php echo $total_albumes; ?> álbumes disponibles • Precios en USD</p>
        <p>Sistema de compra seguro • Generación automática de tickets PDF</p>
    </footer>
</body>
</html>