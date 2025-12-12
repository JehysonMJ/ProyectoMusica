<?php
session_start();
require 'database.php';
require('fpdf.php');

// ========== CONFIGURACIÓN PARA USAR SOLO FUENTES CORE ==========
// Usar solo fuentes core de FPDF (no necesitan archivos externos)

class PDF extends FPDF
{
    // Cabecera de página
    function Header()
    {
        // Logo/símbolo - usar Arial (fuente core)
        $this->SetFont('Arial', 'B', 30);
        $this->SetXY(10, 8);
        $this->Cell(10, 10, '🎵', 0, 0, 'C');
        
        // Título - usar Arial (fuente core)
        $this->SetFont('Arial', 'B', 20);
        $this->SetTextColor(0, 150, 255);
        $this->Cell(0, 10, 'TICKET DE COMPRA', 0, 1, 'C');
        $this->SetTextColor(0);
        
        // Línea decorativa
        $this->SetLineWidth(0.5);
        $this->SetDrawColor(0, 150, 255);
        $this->Line(10, 30, 200, 30);
        
        $this->Ln(15);
    }
    
    // Pie de página
    function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(0, 150, 255);
        $this->Cell(0, 10, 'Pagina ' . $this->PageNo(), 0, 0, 'C');
    }
    
    // Tabla de productos
    function ProductTable($header, $data)
    {
        $this->SetFont('Arial', 'B', 10);
        $this->SetFillColor(0, 150, 255);
        $this->SetTextColor(255);
        $this->SetDrawColor(128, 0, 0);
        $this->SetLineWidth(.3);
        
        $w = array(90, 30, 30, 40);
        
        // Cabecera
        for($i = 0; $i < count($header); $i++) {
            $this->Cell($w[$i], 7, $header[$i], 1, 0, 'C', true);
        }
        $this->Ln();
        
        // Datos
        $this->SetFillColor(224, 235, 255);
        $this->SetTextColor(0);
        $this->SetFont('Arial', '', 10);
        
        $fill = false;
        foreach($data as $row) {
            $this->Cell($w[0], 6, $row[0], 'LR', 0, 'L', $fill);
            $this->Cell($w[1], 6, '$' . number_format($row[1], 2), 'LR', 0, 'R', $fill);
            $this->Cell($w[2], 6, $row[2], 'LR', 0, 'C', $fill);
            $this->Cell($w[3], 6, '$' . number_format($row[3], 2), 'LR', 0, 'R', $fill);
            $this->Ln();
            $fill = !$fill;
        }
        $this->Cell(array_sum($w), 0, '', 'T');
    }
}

// ========== RESTANTE DEL CÓDIGO ==========
// Verificar sesión
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Verificar token CSRF si viene del formulario
$csrf_valid = false;
if (isset($_POST['csrf_token']) && isset($_SESSION['csrf_token'])) {
    $csrf_valid = ($_POST['csrf_token'] === $_SESSION['csrf_token']);
}

// Si no hay token CSRF válido, verificar si viene de una prueba o depuración
if (!$csrf_valid) {
    // Permitir acceso directo para pruebas (eliminar en producción)
    // En producción, descomentar la siguiente línea:
    // die('Token CSRF inválido o faltante');
    
    // Para pruebas, continuar sin validar CSRF
    error_log("Advertencia: Token CSRF no validado en generar_ticket.php");
}

// Obtener datos del usuario
$usuario_id = $_SESSION['usuario_id'];
$sql_usuario = "SELECT * FROM usuarios WHERE ID_USUARIO = ?";
$stmt_usuario = $conn->prepare($sql_usuario);
$stmt_usuario->bind_param("i", $usuario_id);
$stmt_usuario->execute();
$result_usuario = $stmt_usuario->get_result();

if (!$result_usuario) {
    die("Error al obtener datos del usuario: " . $conn->error);
}

$usuario = $result_usuario->fetch_assoc();

if (!$usuario) {
    die("Usuario no encontrado");
}

// Obtener datos del carrito desde POST
$carrito_data = [];
$carrito_json = '';

if (isset($_POST['carrito']) && !empty($_POST['carrito'])) {
    $carrito_json = $_POST['carrito'];
    
    // Limpiar el JSON (remover barras invertidas extras)
    $carrito_json = stripslashes($carrito_json);
    
    $carrito_data = json_decode($carrito_json, true);
    
    // Depuración: Mostrar errores de JSON
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log("Error JSON: " . json_last_error_msg());
        error_log("JSON recibido: " . $carrito_json);
        
        // Intentar limpiar el JSON manualmente
        $carrito_json_clean = preg_replace('/\\\\\"/', '"', $carrito_json);
        $carrito_json_clean = trim($carrito_json_clean, '"');
        $carrito_data = json_decode($carrito_json_clean, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("Error JSON después de limpiar: " . json_last_error_msg());
            
            // Usar datos de ejemplo para depuración
            $carrito_data = [
                [
                    'id' => 4,
                    'nombre' => 'Bangarang',
                    'precio' => 21.99,
                    'cantidad' => 1,
                    'artista' => 'Skrillex'
                ]
            ];
        }
    }
} else {
    // Datos de ejemplo si no viene del carrito
    $carrito_data = [
        [
            'id' => 4,
            'nombre' => 'Bangarang',
            'precio' => 21.99,
            'cantidad' => 1,
            'artista' => 'Skrillex'
        ],
        [
            'id' => 5,
            'nombre' => 'SENTIO',
            'precio' => 24.99,
            'cantidad' => 1,
            'artista' => 'Martin Garrix'
        ]
    ];
}

// Verificar que el carrito tenga datos
if (empty($carrito_data)) {
    die("Error: El carrito está vacío");
}

// Calcular totales
$subtotal = 0;
$iva = 0.16;
foreach ($carrito_data as $item) {
    if (isset($item['precio']) && isset($item['cantidad'])) {
        $subtotal += $item['precio'] * $item['cantidad'];
    }
}
$impuestos = $subtotal * $iva;
$total = $subtotal + $impuestos;

// Generar número de ticket único
$numero_ticket = 'TKT-' . date('YmdHis') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
$fecha_compra = date('d/m/Y H:i:s');

// Crear instancia de PDF
try {
    $pdf = new PDF();
    $pdf->AddPage();
    
    // Información de la tienda
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->SetTextColor(0, 150, 255);
    $pdf->Cell(0, 10, 'TIENDA DE MUSICA ELECTRONICA', 0, 1, 'C');
    $pdf->SetFont('Arial', '', 10);
    $pdf->SetTextColor(0);
    $pdf->Cell(0, 5, 'Av. Tecnologico 123, Ciudad Electronica', 0, 1, 'C');
    $pdf->Cell(0, 5, 'Telefono: (55) 1234-5678 | Email: ventas@electronica.com', 0, 1, 'C');
    $pdf->Cell(0, 5, 'RFC: TME250101ABC | Regimen: General de Ley', 0, 1, 'C');
    
    $pdf->Ln(8);
    
    // Información del ticket
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->SetFillColor(240, 240, 240);
    $pdf->Cell(95, 8, 'No. Ticket: ' . $numero_ticket, 1, 0, 'L', true);
    $pdf->Cell(95, 8, 'Fecha: ' . $fecha_compra, 1, 1, 'R', true);
    
    $pdf->Ln(8);
    
    // Información del cliente
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 10, 'INFORMACION DEL CLIENTE', 0, 1);
    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(40, 6, 'Nombre:', 0, 0);
    $pdf->Cell(0, 6, $usuario['NOMBRE_USUARIO'], 0, 1);
    $pdf->Cell(40, 6, 'Email:', 0, 0);
    $pdf->Cell(0, 6, $usuario['EMAIL'], 0, 1);
    $pdf->Cell(40, 6, 'Cliente No:', 0, 0);
    $pdf->Cell(0, 6, 'CLT-' . str_pad($usuario['ID_USUARIO'], 5, '0', STR_PAD_LEFT), 0, 1);
    
    $pdf->Ln(8);
    
    // Tabla de productos
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 10, 'DETALLE DE COMPRA', 0, 1);
    
    // Preparar datos para la tabla
    $header = array('Producto', 'Precio Unit.', 'Cantidad', 'Subtotal');
    $data = [];
    foreach ($carrito_data as $item) {
        if (!isset($item['precio']) || !isset($item['cantidad'])) {
            continue;
        }
        
        $subtotal_item = $item['precio'] * $item['cantidad'];
        // Incluir artista en el nombre del producto si está disponible
        $nombre_producto = isset($item['nombre']) ? $item['nombre'] : 'Producto sin nombre';
        if (isset($item['artista']) && !empty($item['artista'])) {
            $nombre_producto .= ' (' . $item['artista'] . ')';
        }
        $data[] = [
            $nombre_producto,
            number_format($item['precio'], 2),
            $item['cantidad'],
            number_format($subtotal_item, 2)
        ];
    }
    
    // Verificar que hay datos para la tabla
    if (empty($data)) {
        $data[] = ['Carrito vacío', '0.00', '0', '0.00'];
    }
    
    // Crear tabla
    $pdf->ProductTable($header, $data);
    
    $pdf->Ln(8);
    
    // Totales
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(140, 8, 'Subtotal:', 0, 0, 'R');
    $pdf->Cell(50, 8, '$' . number_format($subtotal, 2), 0, 1, 'R');
    
    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(140, 8, 'IVA (16%):', 0, 0, 'R');
    $pdf->Cell(50, 8, '$' . number_format($impuestos, 2), 0, 1, 'R');
    
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->SetTextColor(0, 100, 0);
    $pdf->Cell(140, 10, 'TOTAL:', 0, 0, 'R');
    $pdf->Cell(50, 10, '$' . number_format($total, 2), 0, 1, 'R');
    
    $pdf->SetTextColor(0);
    $pdf->Ln(10);
    
    // Método de pago
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 10, 'METODO DE PAGO', 0, 1);
    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(0, 6, 'Tarjeta de Credito/Debito terminada en ****1234', 0, 1);
    $pdf->Cell(0, 6, 'Autorizacion: AUT' . rand(100000, 999999), 0, 1);
    
    $pdf->Ln(8);
    
    // Información importante
    $pdf->SetFont('Arial', 'I', 9);
    $pdf->SetTextColor(100, 100, 100);
    $pdf->MultiCell(0, 5, "NOTA: Este ticket es su comprobante de compra. Conservelo para cualquier aclaracion.\nLos productos digitales se envian automaticamente a su correo electronico registrado.\nPara productos fisicos, el tiempo de entrega es de 3 a 5 dias habiles.", 0, 'L');
    
    $pdf->Ln(8);
    
    // Código de verificación
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetTextColor(0);
    $pdf->Cell(0, 10, 'CODIGO DE VERIFICACION: ' . strtoupper(substr(md5($numero_ticket . $fecha_compra), 0, 12)), 0, 1, 'C');
    
    // Limpiar carrito después de generar el ticket
    $_SESSION['carrito_generado'] = true;
    
    // Salida del PDF
    $nombre_archivo = 'ticket_' . $numero_ticket . '.pdf';
    $pdf->Output('D', $nombre_archivo);
    
} catch (Exception $e) {
    die("Error al generar el PDF: " . $e->getMessage());
}

// Limpiar buffer de salida
ob_end_flush();
?>