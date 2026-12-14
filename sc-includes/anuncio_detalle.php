<?php
// 1. Inicialización del entorno del sistema
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Incluimos el cargador principal para tener acceso a la base de datos y a las funciones del sistema
if (file_exists(__DIR__ . '/../sc-load.php')) {
    require_once __DIR__ . '/../sc-load.php';
} elseif (file_exists(__DIR__ . '/sc-load.php')) {
    require_once __DIR__ . '/sc-load.php';
}

// 2. Capturamos el ID dinámico real que viene desde el enlace de la tabla (URL)
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$anuncio = array();

// Si viene un ID válido y la función hidratadora existe, consultamos el anuncio
if ($id > 0 && function_exists('getDataAd')) {
    
    // Llamamos a la información exactamente de la misma forma que el otro código (Hidratación de datos)
    $ad_stat = getDataAd($id);
    
    // Si la BD devolvió información válida del anuncio, mapeamos las variables reales utilizando la subllave ['ad']
    if (!empty($ad_stat) && isset($ad_stat['ad'])) {
        $anuncio = [
            'title'       => $ad_stat['ad']['title_ad'] ?? 'Sin título',
            'price'       => $ad_stat['ad']['price_ad'] ?? '0',
            // Lógica exacta del estado basado en las propiedades 'active', 'review' y 'trash' analizadas anteriormente
            'status'      => (isset($ad_stat['ad']['active']) && $ad_stat['ad']['active'] == 1) ? 'Published' : 'Pending',
            'category'    => $ad_stat['ad']['category_name'] ?? 'General',
            'time_ago'    => isset($ad_stat['ad']['date_ad']) ? date('d/m/Y H:i', $ad_stat['ad']['date_ad']) : '--/--/----',
            'location'    => $ad_stat['ad']['location_name'] ?? 'No especificada',
            'views'       => $ad_stat['ad']['views'] ?? 0,
            'image'       => !empty($ad_stat['ad']['image']) ? $ad_stat['ad']['image'] : 'https://images.unsplash.com/photo-1618005182384-a83a8bd57fbe?w=800&auto=format&fit=crop&q=80',
            'description' => $ad_stat['ad']['text'] ?? 'Sin descripción.',
            'seller'      => $ad_stat['ad']['seller_name'] ?? 'admin',
            'phone'       => $ad_stat['ad']['phone'] ?? 'No disponible'
        ];
    }
}

// 3. Control por si el ID no existe en la base de datos o es inválido (Fallback preventivo)
if (empty($anuncio)) {
    $anuncio = [
        'title'       => 'Anuncio no encontrado',
        'price'       => '0',
        'status'      => 'Pending',
        'category'    => 'Ninguna',
        'time_ago'    => '--/--/----',
        'location'    => 'Desconocida',
        'views'       => 0,
        'image'       => 'https://images.unsplash.com/photo-1618005182384-a83a8bd57fbe?w=800&auto=format&fit=crop&q=80',
        'description' => 'El anuncio solicitado no existe, tiene un ID incorrecto o ha sido eliminado.',
        'seller'      => 'admin',
        'phone'       => '---'
    ];
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($anuncio['title']); ?> - Classima</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        /* Estilos Globales */
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background-color: #f8f9fa;
            color: #444444;
            margin: 0;
            padding: 0;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        /* --- HEADER SIMULADO CLASSIMA --- */
        .site-header {
            background: #ffffff;
            padding: 15px 50px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #eeeeee;
        }

        .logo span {
            font-size: 26px;
            font-weight: 800;
            color: #e3313a;
        }

        .nav-links {
            display: flex;
            gap: 20px;
            font-size: 14px;
            font-weight: 500;
        }

        .nav-links span {
            cursor: pointer;
        }

        /* --- BANNER PRINCIPAL --- */
        .page-banner {
            background: linear-gradient(rgba(0, 0, 0, 0.45), rgba(0, 0, 0, 0.45)), url('https://images.unsplash.com/photo-1541746972996-4e0b0f43e01a?w=1600') center/cover;
            color: #ffffff;
            padding: 40px 10% 50px 10%;
        }

        .page-banner h1 {
            font-size: 28px;
            margin: 0 0 10px 0;
            word-wrap: break-word;
            font-weight: 700;
            letter-spacing: -0.02em;
        }

        .breadcrumb {
            font-size: 13px;
            color: #dddddd;
        }

        .breadcrumb a {
            color: #ffffff;
            text-decoration: none;
        }

        /* --- CONTENEDOR PRINCIPAL --- */
        .main-layout {
            max-width: 1200px;
            margin: 30px auto;
            display: grid;
            grid-template-columns: 70% 28%;
            gap: 2%;
            padding: 0 15px;
            box-sizing: border-box;
        }

        /* --- COLUMNA IZQUIERDA --- */
        .left-column {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        .content-card {
            background: #ffffff;
            border-radius: 4px;
            border: 1px solid #e4e4e4;
            padding: 20px;
        }

        .image-container {
            width: 100%;
            background: #f1f1f1;
            position: relative;
            text-align: center;
            border-radius: 4px;
            overflow: hidden;
        }

        .image-container img {
            max-width: 100%;
            height: auto;
            display: block;
            margin: 0 auto;
        }

        .zoom-icon {
            position: absolute;
            top: 15px;
            right: 15px;
            background: #e3313a;
            color: white;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            font-size: 14px;
        }

        .meta-info-bar {
            display: flex;
            gap: 20px;
            color: #777;
            font-size: 13px;
            margin: 15px 0;
        }

        .meta-info-bar i {
            color: #e3313a;
        }

        .price-tag {
            background: #ff5a5f;
            color: #ffffff;
            display: inline-block;
            font-size: 18px;
            font-weight: 700;
            padding: 8px 20px;
            position: relative;
            margin-bottom: 20px;
            border-radius: 2px 0 0 2px;
        }

        .price-tag::after {
            content: '';
            position: absolute;
            right: -10px;
            top: 0;
            width: 0;
            height: 0;
            border-style: solid;
            border-width: 19px 0 19px 10px;
            border-color: transparent transparent transparent #ff5a5f;
        }

        .description-box {
            font-size: 15px;
            color: #555555;
            line-height: 1.7;
            margin-top: 10px;
            margin-bottom: 30px;
            word-wrap: break-word;
        }

        .overview-section {
            margin-top: 20px;
            border-top: 1px solid #f1f1f1;
            padding-top: 20px;
        }

        .overview-title {
            font-size: 18px;
            font-weight: 700;
            color: #222222;
            margin: 0 0 5px 0;
            position: relative;
            letter-spacing: -0.01em;
        }

        .overview-title::after {
            content: '';
            display: block;
            width: 35px;
            height: 2px;
            background-color: #ff5a5f;
            margin-top: 6px;
        }

        .overview-list {
            padding: 10px 0;
            max-width: 400px;
        }

        .overview-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            font-size: 14px;
            border-bottom: 1px solid #f1f1f1;
        }

        .overview-item:last-of-type {
            border-bottom: none;
        }

        .overview-label {
            color: #222222;
            font-weight: 700;
        }

        .overview-val {
            color: #666666;
        }

        .action-link-item {
            padding: 12px 0;
            font-size: 14px;
            color: #666666;
            border-top: 1px solid #f1f1f1;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            max-width: 400px;
        }

        .action-link-item i {
            color: #999;
        }

        .share-box {
            padding: 15px 0;
            border-top: 1px solid #f1f1f1;
            display: flex;
            align-items: center;
            gap: 15px;
            max-width: 400px;
        }

        .share-title {
            font-size: 14px;
            color: #666;
        }

        .social-icons {
            display: flex;
            gap: 8px;
        }

        .social-icons a {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-size: 13px;
        }

        .bg-facebook { background: #3b5998; }
        .bg-x { background: #000000; }
        .bg-linkedin { background: #0077b5; }
        .bg-whatsapp { background: #25d366; }

        /* --- SECCIÓN REVIEWS --- */
        .review-card {
            background: #ffffff;
            border-radius: 4px;
            border: 1px solid #e4e4e4;
            padding: 25px 20px;
        }

        .review-card h3 {
            font-size: 16px;
            font-weight: 700;
            color: #222222;
            margin: 0 0 20px 0;
        }

        .review-form-group {
            margin-bottom: 20px;
        }

        .review-form-group label {
            display: block;
            font-size: 14px;
            color: #444444;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .review-form-group label span {
            color: #ff0000;
        }

        .review-textarea {
            width: 100%;
            height: 140px;
            border: 1px solid #e0e0e0;
            background-color: #fafafa;
            border-radius: 4px;
            padding: 12px;
            box-sizing: border-box;
            resize: vertical;
            outline: none;
            font-family: inherit;
            font-size: 14px;
        }

        .review-textarea:focus {
            border-color: #ff5a5f;
        }

        .submit-btn {
            background-color: #ff5a5f;
            color: #ffffff;
            border: none;
            padding: 12px 28px;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.2s ease;
        }

        .submit-btn:hover {
            background-color: #e3313a;
        }

        /* --- COLUMNA DERECHA --- */
        .sidebar {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .sidebar-widget {
            background: #ffffff;
            border: 1px solid #e4e4e4;
            border-radius: 4px;
            padding: 25px 20px;
        }

        .widget-title {
            font-size: 16px;
            font-weight: 700;
            color: #222222;
            margin: 0 0 15px 0;
            border-bottom: 1px solid #f1f1f1;
            padding-bottom: 10px;
        }

        .seller-body {
            text-align: center;
        }

        .seller-name {
            font-size: 16px;
            font-weight: 700;
            color: #222222;
            margin-bottom: 5px;
        }

        .status-offline {
            color: #999999;
            font-size: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .status-offline::before {
            content: '';
            display: inline-block;
            width: 8px;
            height: 8px;
            background: #cbd5e0;
            border-radius: 50%;
        }

        .phone-btn, .email-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 12px;
            border-radius: 4px;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 12px;
            cursor: pointer;
            box-sizing: border-box;
            width: 100%;
        }

        .phone-btn {
            background-color: #ecfdf5;
            color: #059669;
            border: 1px dashed #a7f3d0;
        }

        .email-btn {
            background-color: #ff5a5f;
            color: #ffffff;
            border: none;
        }

        .email-btn:hover {
            background-color: #e3313a;
        }
    </style>
</head>

<body>
    <div class="main-layout">

        <div class="left-column">
            
            <div class="content-card">
                <div class="image-container">
                    <img src="<?php echo htmlspecialchars($anuncio['image']); ?>" alt="<?php echo htmlspecialchars($anuncio['title']); ?>">
                    <div class="zoom-icon"><i class="fa-solid fa-magnifying-glass-plus"></i></div>
                </div>

                <div class="meta-info-bar">
                    <span><i class="fa-regular fa-clock"></i> <?php echo htmlspecialchars($anuncio['time_ago']); ?></span>
                    <span><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($anuncio['location']); ?></span>
                    <span><i class="fa-regular fa-eye"></i> <?php echo htmlspecialchars($anuncio['views']); ?> Vistas</span>
                </div>

                <div class="price-tag">
                    $<?php echo htmlspecialchars($anuncio['price']); ?>
                </div>

                <div class="description-box">
                    <?php echo nl2br(htmlspecialchars($anuncio['description'])); ?>
                </div>

                <div class="overview-section">
                    <h3 class="overview-title">Resumen del Anuncio</h3>
                    <div class="overview-list">
                        <div class="overview-item">
                            <span class="overview-label">Categoría</span>
                            <span class="overview-val"><?php echo htmlspecialchars($anuncio['category']); ?></span>
                        </div>
                        <div class="overview-item">
                            <span class="overview-label">Estado de Revisión</span>
                            <span class="overview-val"><?php echo htmlspecialchars($anuncio['status']); ?></span>
                        </div>
                    </div>
                </div>

                <div class="action-link-item" style="margin-top:20px;">
                    <i class="fa-regular fa-heart"></i> Añadir a Favoritos
                </div>
                <div class="action-link-item">
                    <i class="fa-solid fa-flag"></i> Reportar este Anuncio
                </div>

                <div class="share-box">
                    <div class="share-title">Compartir:</div>
                    <div class="social-icons">
                        <a href="#" class="bg-facebook"><i class="fa-brands fa-facebook-f"></i></a>
                        <a href="#" class="bg-x"><i class="fa-brands fa-x-twitter"></i></a>
                        <a href="#" class="bg-linkedin"><i class="fa-brands fa-linkedin-in"></i></a>
                        <a href="#" class="bg-whatsapp"><i class="fa-brands fa-whatsapp"></i></a>
                    </div>
                </div>
            </div>

            <div class="review-card">
                <h3>Dejar una Reseña</h3>
                <form action="#" method="POST" onsubmit="event.preventDefault(); alert('Reseña simulada enviada');">
                    <div class="review-form-group">
                        <label for="userReview">Tu Reseña <span>*</span></label>
                        <textarea id="userReview" class="review-textarea" required></textarea>
                    </div>
                    <button type="submit" class="submit-btn">Enviar</button>
                </form>
            </div>

        </div>

        <div class="sidebar">
            <div class="sidebar-widget">
                <h3 class="widget-title">Información del Vendedor</h3>
                <div class="seller-body">
                    <div class="seller-name"><?php echo htmlspecialchars($anuncio['seller']); ?></div>
                    <div class="status-offline">No conectado</div>

                    <div class="phone-btn" id="phoneBox" onclick="revealPhone()">
                        <i class="fa-solid fa-phone"></i>
                        <span id="phoneText">Haz clic para mostrar el teléfono</span>
                    </div>

                    <div class="email-btn">
                        <i class="fa-regular fa-envelope"></i> Enviar Correo al Vendedor
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Función JS para inyectar de forma segura el teléfono dinámico real traído desde la Base de Datos
        function revealPhone() {
            document.getElementById('phoneText').innerHTML = '<?php echo esc_js_phone($anuncio['phone']); ?>';
            document.getElementById('phoneBox').style.cursor = 'default';
            document.getElementById('phoneBox').onclick = null;
        }
    </script>

</body>
</html>
<?php
// Función auxiliar interna para sanitizar strings telefónicos en JavaScript
function esc_js_phone($phone) {
    return str_replace(array("\r", "\n", "'", '"'), '', htmlspecialchars($phone));
}
?>