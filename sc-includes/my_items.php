<?php
// Iniciamos la sesión al principio del archivo para poder acceder a los datos reales
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }
    session_destroy();
    header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
    exit;
}

// ========================================================
// LÓGICA DE ACTUALIZACIÓN DE BASE DE DATOS (PRODUCCIÓN REAL)
// ========================================================
$change_pass = false;
$error_pass = false;
$data_change = false;

/* =========================
   🔥 PERFIL ACTUALIZADO
   ========================= */
if (isset($_POST['name_account'])) {

    updateSQL(
        "sc_user",
        $ma = array(
            'name' => formatName($_POST['name_account']),
            'phone' => $_POST['phone_account'],
            'mail' => $_POST['mail_account']
        ),
        $wm = array(
            'ID_user' => $_SESSION['data']['ID_user']
        )
    );

    // 🔥 refrescar sesión inmediatamente
    updateLogin();

    $data_change = $language['account_data.save_data'];
}

// Procesar cambio de contraseña
if (isset($_POST['pass1_change'])) {

    if ($_POST['pass1_change'] == $_POST['pass2_change']) {

        updateSQL(
            "sc_user",
            $ma = array(
                'pass' => ($_POST['pass1_change'])
            ),
            $wm = array(
                'ID_user' => $_SESSION['data']['ID_user']
            )
        );

        // 🔥 refrescar sesión inmediatamente
        updateLogin();

        $change_pass = $language['account_data.save_pass'];
    } else {
        $error_pass = $language['account_data.error_pass1'];
    }
}

// Sincronizar el login y los datos de sesión actualizados
updateLogin();

// ========================================================
// EXTRACTO DE LOGICA DE BASE DE DATOS DESDE MY_ITEM.PHP
// ========================================================
$deleted_ad = false;
$renoved_ad = false;
$edited_ad = false;
$del_list = false;
$BOLSA_ID = getBolsaID();

$DATAJSON = array();
$DATAJSON['renovation_price'] = getConfParam('RE_COST');

if (isset($_GET['d'])) {
    trashAd($_GET['d'], Motivo::Usuario);
    $deleted_ad = true;
}
if (isset($_GET['edit'])) {
    $edited_ad = true;
}
if (isset($_GET['delist'])) {
    if (deleteListing($_GET['delist']))
        $sc_msg = "tu anuncio fue desactivado";
}
if (isset($_GET['delprem'])) {
    if (deletePremium($_GET['delprem']))
        $sc_msg = "tu anuncio fue desactivado";
}
if (isset($_GET['delbanner'])) {
    if (deleteBanner($_GET['delbanner']))
        $sc_msg = "banner desactivado";
}
if (isset($_GET['paysuccess'])) {
    $sc_msg = $_GET['paysuccess'] != "" ? $_GET['paysuccess'] : "Servicios activados correctamente";
}
if (isset($_GET['payerror'])) {
    $sc_msg_invalid = $_GET['payerror'] != "" ? $_GET['payerror'] : "Error al activar servicios";
}
if (isset($_GET['editlimit'])) {
    $sc_msg_invalid = "no puedes editar mas de " . getConfParam('EDIT_LIMIT') . " anuncio cada 30 dias.";
}

$motivo = Motivo::Cancelado;
$motivo1 = Motivo::Desactivado;
$motivo2 = Motivo::Repetido;
$motivo3 = Motivo::INCUMPLIMIENTO;
$lapso = time() - 2 * 24 * 3600;

// Consulta de anuncios del usuario conectado directamente de la base de datos
$user_ads = rawQuerySQL("SELECT * FROM sc_ad WHERE (active = 1 OR active = 2) AND (trash = 0 OR motivo = $motivo OR motivo = $motivo1 OR (motivo = $motivo2 AND date_trash > $lapso) OR (motivo = $motivo3 AND date_trash > $lapso) ) AND ID_user = '" . $_SESSION['data']['ID_user'] . "' ORDER BY date_ad DESC");
$user_ads_count = count($user_ads);

// Contadores para el Dashboard
$published_count = 0;
$pending_count = 0;
$expired_count = 0;

for ($i = 0; $i < $user_ads_count; $i++) {
    $ad_stat = getDataAd($user_ads[$i]['ID_ad']);
    if ($ad_stat['ad']['motivo'] == 7) {
        $expired_count++;
    } elseif ($ad_stat['ad']['active'] == 2 || ($ad_stat['ad']['review'] != 0 && $ad_stat['ad']['trash'] == 0)) {
        $pending_count++;
    } elseif ($ad_stat['ad']['active'] == 1) {
        $published_count++;
    }
}

// ==========================================
// CONFIGURACIÓN DE VISTAS DINÁMICAS
// ==========================================
$pagina_actual = 'my_listings';

$menu_items = [
    ['id' => 'dashboard', 'label' => $language['account_menu.dashboard'] ?? 'Panel de Control', 'url' => '#', 'icon' => '<img src="sc-includes/iconos-movil/gallery-grid-view-1405-svgrepo-com.svg" alt="Dashboard">'],
    ['id' => 'my_listings', 'label' => $language['account_menu.listings'] ?? 'Mis Anuncios', 'url' => '#', 'icon' => '<img src="sc-includes/iconos-movil/list-1422-svgrepo-com.svg" alt="Mis anuncios">'],
    ['id' => 'how_it_works', 'label' => $language['account_menu.how_it_works'] ?? 'Como funciona', 'url' => '#', 'icon' => '<img src="sc-includes/iconos-movil/info-square-svgrepo-com.svg" alt="Como funciona">'],
    ['id' => 'help', 'label' => $language['account_menu.help'] ?? 'Ayuda', 'url' => '#', 'icon' => '<img src="sc-includes/iconos-movil/question-svgrepo-com.svg" alt="Ayuda">'],
    ['id' => 'chat', 'label' => $language['account_menu.chat'] ?? 'Chat', 'url' => '#', 'icon' => '<img src="sc-includes/iconos-movil/chats-line-2-svgrepo-com.svg" alt="Chat">'],
    ['id' => 'favourites', 'label' => $language['account_menu.favourites'] ?? 'Favoritos', 'url' => '#', 'icon' => '<img src="sc-includes/iconos-movil/heart-svgrepo-com.svg" alt="Favoritos">'],
    ['id' => 'payments', 'label' => $language['account_menu.payments'] ?? 'Pagos', 'url' => '#', 'icon' => '<img src="sc-includes/iconos-movil/wallet-svgrepo-com.svg" alt="Pagos">'],
    ['id' => 'account_details', 'label' => $language['account_menu.details'] ?? 'Detalles de Cuenta', 'url' => '#', 'icon' => '<img src="sc-includes/iconos-movil/user-alt-1-svgrepo-com.svg" alt="Cuenta">'],
    ['id' => 'logout', 'label' => $language['account_menu.logout'] ?? 'Cerrar Sesión', 'url' => '?action=logout', 'icon' => '<img src="sc-includes/iconos-movil/off-svgrepo-com.svg" alt="Cerrar sesión">']
];
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    
    /* CONTENEDOR PRINCIPAL EN DOS COLUMNAS */
    .dashboard-layout {
    display: flex;
    gap: 30px;
    max-width: 1300px; /* <--- CAMBIAR ESTE VALOR */
    margin: 40px auto;
    padding: 0 15px;
    align-items: flex-start;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    box-sizing: border-box;
}

    /* COLUMNA IZQUIERDA: SIDEBAR (ESCRITORIO) */
    .sidebar-container {
        width: 280px;
        min-width: 280px;
        background-color: #ffffff;
        border: 1px solid #eaeaea;
        border-radius: 4px;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.02);
    }

    .sidebar-header {
        padding: 22px 24px;
        font-size: 18px;
        font-weight: 700;
        color: #1a202c;
        border-bottom: 1px solid #f0f0f0;
        margin: 0;
    }

    .sidebar-menu {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .sidebar-menu li {
        border-bottom: 1px solid #f0f0f0;
    }

    .sidebar-menu li:last-child {
        border-bottom: none;
    }

    .sidebar-link {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 14px 24px;
        color: #5a6a85;
        text-decoration: none;
        font-size: 15px;
        font-weight: 500;
        transition: background-color 0.2s ease, color 0.2s ease;
    }

    .sidebar-link .icon {
        font-size: 18px;
        display: inline-block;
        width: 20px;
        text-align: center;
        opacity: 0.7;
        transition: opacity 0.2s ease;
    }

    .sidebar-link.active,
    .sidebar-link:hover {
        background-color: #f6526b;
        color: #ffffff;
    }

    .sidebar-link.active .icon,
    .sidebar-link:hover .icon {
        opacity: 1;
    }

    /* COLUMNA DERECHA: CONTENIDO DINÁMICO */
    .main-content-area {
        flex-grow: 1;
        background-color: #ffffff;
        width: 100%;
    }

    /* Vistas de contenido (Desktop maneja bloques ocultos/visibles) */
    .content-panel {
        display: none;
    }

    .content-panel.active {
        display: block;
    }

    .placeholder-view {
        padding: 40px 20px;
        border: 1px dashed #cbd5e0;
        border-radius: 6px;
        text-align: center;
        color: #718096;
        box-sizing: border-box;
    }

    /* ESTILOS DE LA TABLA Y BUSCADOR (MY LISTINGS) */
    .search-wrapper {
        margin-bottom: 16px;
        text-align: left;
    }

    .search-input {
        font-family: inherit;
        padding: 10px 14px;
        width: 300px;
        max-width: 100%;
        font-size: 14px;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        outline: none;
        color: #4a5568;
        transition: border-color 0.2s;
        box-sizing: border-box;
    }

    .search-input:focus {
        border-color: #f6526b;
        box-shadow: 0 0 0 3px rgba(246, 82, 107, 0.1);
    }

    .custom-table-container {
        width: 100%;
        border-collapse: collapse;
        background-color: #ffffff;
        border: 1px solid #e5e7eb;
    }

    .custom-table-container th {
        background-color: #e6f2ff;
        color: #374151;
        text-align: left;
        padding: 14px 20px;
        font-weight: 500;
        font-size: 14px;
        border: none;
    }

    .custom-table-container td {
        padding: 12px 20px;
        border-bottom: 1px solid #e5e7eb;
        border-top: none;
        border-left: none;
        border-right: none;
        vertical-align: middle;
        color: #4b5563;
        font-size: 14px;
        background-color: #f4f4f4;
    }

    .img-wrapper {
        width: 75px;
        height: 75px;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: transparent;
    }

    .product-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .product-info {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .product-title-link {
        text-decoration: none;
        color: inherit;
    }

    .product-title {
        font-weight: 700;
        font-size: 15px;
        color: #000000;
        margin: 0;
        word-break: break-all;
    }

    .product-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 14px;
        font-size: 13px;
        color: #7c7c7c;
        align-items: center;
    }

    .product-meta span {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .product-meta i {
        font-size: 14px;
        color: #7c7c7c;
    }

    .product-title-link,
    .product-title-link:hover,
    .product-title-link * {
        text-decoration: none !important;
    }

    .mobile-label {
        display: none;
    }

    .price-text {
        font-weight: 700;
        font-size: 15px;
        color: #000000;
    }

    .expire-text {
        color: #4b5563;
        font-size: 14px;
    }

    .status-badge {
        padding: 6px 16px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 500;
        display: inline-block;
        text-align: center;
    }

    .status-pending {
        background-color: #fef08a;
        color: #b45309;
    }

    .status-draft {
        background-color: #e5e7eb;
        color: #4b5563;
    }

    .status-published {
        background-color: #dcfce7;
        color: #15803d;
    }

    .action-btn {
        background: none;
        border: none;
        font-size: 20px;
        color: #4b5563;
        cursor: pointer;
        padding: 4px 8px;
        letter-spacing: 1px;
    }

    .action-td-container {
        position: relative;
    }

    .actions-dropdown {
        display: none;
        position: absolute;
        top: 40px;
        right: 16px;
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 4px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        z-index: 100;
        min-width: 160px;
    }

    .actions-dropdown.show {
        display: block;
    }

    .dropdown-item {
        display: flex;
        align-items: center;
        gap: 12px;
        width: 100%;
        padding: 10px 14px;
        font-size: 14px;
        color: #2d3748;
        background: none;
        border: none;
        cursor: pointer;
    }

    .dropdown-item:hover {
        background-color: #f7fafc;
    }

    /* --- ESTILOS RESTAURADOS DEL DASHBOARD (CUADROS BLANCOS) --- */
    .dashboard-wrapper {
        background-color: #f4f7f6 !important;
        padding: 24px !important;
        border-radius: 4px !important;
        box-sizing: border-box !important;
        width: 100% !important;
    }

    .profile-card {
        background-color: #ffffff !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 4px !important;
        padding: 24px !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 20px !important;
        min-width: 400px !important;
        max-width: 100% !important;
        margin-bottom: 24px !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02) !important;
        box-sizing: border-box !important;
    }

    .profile-avatar {
        width: 80px !important;
        height: 80px !important;
        background-color: #b3b3b3 !important;
        border-radius: 50% !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        position: relative !important;
        overflow: hidden !important;
        flex-shrink: 0 !important;
    }

    .profile-avatar::before {
        content: "" !important;
        width: 32px !important;
        height: 32px !important;
        background-color: #ffffff !important;
        border-radius: 50% !important;
        position: absolute !important;
        top: 15px !important;
    }

    .profile-avatar::after {
        content: "" !important;
        width: 56px !important;
        height: 28px !important;
        background-color: #ffffff !important;
        border-radius: 28px 28px 0 0 !important;
        position: absolute !important;
        bottom: 0 !important;
    }

    .profile-info {
        display: flex !important;
        flex-direction: column !important;
        gap: 4px !important;
        text-align: left !important;
    }

    .profile-info h3 {
        margin: 0 !important;
        font-size: 18px !important;
        font-weight: 700 !important;
        color: #1a202c !important;
    }

    .profile-info p {
        margin: 0 !important;
        font-size: 14px !important;
        color: #4a5568 !important;
    }

    .profile-info p strong {
        color: #1a202c !important;
    }

    .stats-grid {
        display: grid !important;
        grid-template-columns: repeat(2, 1fr) !important;
        gap: 20px !important;
        width: 100% !important;
    }

    .stats-card {
        background-color: #ffffff !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 4px !important;
        padding: 24px !important;
        display: flex !important;
        align-items: center !important;
        gap: 20px !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02) !important;
        box-sizing: border-box !important;
    }

    .stat-icon {
        width: 65px !important;
        height: 65px !important;
        border-radius: 50% !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        flex-shrink: 0 !important;
    }

    .stat-icon svg {
        width: 28px !important;
        height: 32px !important;
        display: block !important;
    }

    .stat-details {
        display: flex !important;
        flex-direction: column !important;
        gap: 2px !important;
        text-align: left !important;
    }

    .stat-title {
        font-size: 14px !important;
        color: #4a5568 !important;
        font-weight: 500 !important;
    }

    .stat-number {
        font-size: 28px !important;
        font-weight: 700 !important;
        color: #1a202c !important;
        line-height: 1 !important;
    }

    .icon-total {
        background-color: #e0f2fe !important;
        fill: #0284c7 !important;
    }

    .icon-published {
        background-color: #dcfce7 !important;
        fill: #16a34a !important;
    }

    .icon-pending {
        background-color: #ffedd5 !important;
        fill: #ea580c !important;
    }

    .icon-expired {
        background-color: #ffe4e6 !important;
        fill: #dc2626 !important;
    }

    /* --- ALERTAS (INFO_VALID / INVALID) --- */
    .info_valid {
        background-color: #dcfce7;
        color: #16a34a;
        padding: 12px 16px;
        border-radius: 6px;
        margin-bottom: 15px;
        font-size: 14px;
        font-weight: 500;
        border: 1px solid #bbf7d0;
    }

    .info_invalid {
        background-color: #ffe4e6;
        color: #dc2626;
        padding: 12px 16px;
        border-radius: 6px;
        margin-bottom: 15px;
        font-size: 14px;
        font-weight: 500;
        border: 1px solid #fecdd3;
    }

    /* --- ESTILOS DE ACCOUNT DETAILS --- */
    .account-details-container {
        background-color: #ffffff;
        padding: 10px 24px 24px 24px;
        color: #1a202c;
        width: 100%;
        box-sizing: border-box;
    }

    .account-details-container h2 {
        font-size: 22px;
        font-weight: 600;
        margin-top: 0;
        margin-bottom: 20px;
        color: #1a202c;
    }

    .username-info {
        font-size: 15px;
        margin-bottom: 24px;
        color: #2d3748;
    }

    .username-info strong {
        font-weight: 600;
        margin-right: 8px;
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
        margin-bottom: 20px;
    }

    .form-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .form-group label {
        font-size: 14px;
        font-weight: 500;
        color: #1a202c;
    }

    .form-group label .required {
        color: #e53e3e;
        margin-left: 2px;
    }

    /* Campos Editables (conservan bordes originales) */
    .form-control {
        font-family: inherit;
        padding: 10px 14px;
        font-size: 14px;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        outline: none;
        color: #4a5568;
        background-color: #ffffff;
        transition: border-color 0.2s;
        width: 100%;
        box-sizing: border-box;
    }

    .form-control:focus {
        border-color: #f6526b;
        box-shadow: 0 0 0 3px rgba(246, 82, 107, 0.1);
    }

    /* Campos NO Editables (Nombre y Correo - Sin bordes, alineados y estáticos) */
    .form-control-static {
        padding: 10px 0;
        font-size: 14px;
        border: none !important;
        border-radius: 0px !important;
        outline: none;
        color: #4a5568;
        background-color: transparent !important;
        width: 100%;
        box-sizing: border-box;
        pointer-events: none;
        /* Evita interacciones o clics */
        user-select: none;
    }

    .password-section {
        display: flex;
        flex-direction: column;
        gap: 16px;
        margin-top: 24px;
        border-top: 1px solid #e2e8f0;
        padding-top: 24px;
    }

    .password-section h3 {
        font-size: 16px;
        font-weight: 600;
        margin: 0;
        color: #1a202c;
    }

    .submit-btn-container {
        margin-top: 30px;
        text-align: left;
    }

    .btn-submit {
        background-color: #f6526b;
        color: #ffffff;
        padding: 12px 24px;
        font-size: 14px;
        font-weight: 500;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        transition: background-color 0.2s;
    }

    .btn-submit:hover {
        background-color: #e0435c;
    }

    .custom-mobile-navbar {
        display: none;
    }

    /* =========================================
       RESPONSIVE COMPLETO Y AJUSTES DE BARRA
    ========================================= */

    @media (max-width: 991px) {

        .dashboard-layout {
            flex-direction: column;
            gap: 20px;
            margin: 20px auto 95px auto;
            padding: 0 10px;
        }

        .mobile-label {
            display: block;
            font-weight: 700;
            color: #1a202c;
            font-size: 15px;
            margin-bottom: 10px;
            width: 100%;
        }

        .sidebar-container {
            width: 100%;
            min-width: 100%;
            overflow: hidden;
        }

        .sidebar-header {
            padding: 18px 20px;
            font-size: 17px;
        }

        .sidebar-menu {
            display: flex;
            flex-direction: column;
            width: 100%;
        }

        .sidebar-menu li {
            width: 100%;
        }

        .sidebar-link {
            width: 100%;
            justify-content: flex-start;
            padding: 16px 18px;
            font-size: 15px;
            box-sizing: border-box;
        }

        .main-content-area {
            width: 100%;
            overflow: hidden;
        }

        .content-panel {
            width: 100%;
        }

        /* TABLA RESPONSIVE ADAPTADA A TARJETAS */
        .custom-table-container {
            display: block;
            width: 100%;
            border-collapse: collapse;
            border: none;
        }

        .custom-table-container thead {
            display: none;
        }

        .custom-table-container tbody {
            display: block;
            width: 100%;
        }

        .custom-table-container tr {
            display: block;
            background: #f4f4f4;
            margin-bottom: 15px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 15px;
            box-sizing: border-box;
        }

        .custom-table-container td {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
            border: none;
            border-bottom: 1px solid #edf2f7;
            padding: 12px 0;
            white-space: normal;
            gap: 10px;
            box-sizing: border-box;
            background-color: transparent;
        }

        .custom-table-container td:nth-child(1) {
            display: flex !important;
            flex-direction: column !important;
            align-items: flex-start !important;
            justify-content: flex-start !important;
            gap: 0px !important;
            text-align: left !important;
        }

        .custom-table-container td:nth-child(1)::before {
            display: none !important;
        }

        .custom-table-container td:last-child {
            border-bottom: none;
            padding-bottom: 5px;
        }

        .custom-table-container td::before {
            font-weight: 700;
            color: #1a202c;
            min-width: 100px;
            flex-shrink: 0;
            text-align: left;
        }

        .custom-table-container td:nth-child(2)::before {
            content: "Precio";
        }

        .custom-table-container td:nth-child(3)::before {
            content: "Vencimiento";
        }

        .custom-table-container td:nth-child(4)::before {
            content: "Estado";
        }

        .custom-table-container td:nth-child(5)::before {
            content: "Acción";
        }

        .img-wrapper {
            width: 65px;
            height: 65px;
            flex-shrink: 0;
        }

        .product-info {
            width: 100%;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .product-title {
            font-size: 14px;
            word-break: break-word;
        }

        .product-meta {
            flex-direction: row;
            gap: 10px;
        }

        /* DASHBOARD EN MÓVILES */
        .dashboard-wrapper {
            padding: 15px !important;
        }

        .profile-card {
            width: 100% !important;
            min-width: 100% !important;
            flex-direction: column !important;
            text-align: center !important;
            align-items: center !important;
            padding: 20px 15px !important;
        }

        .profile-info {
            align-items: center !important;
        }

        .stats-grid {
            grid-template-columns: 1fr !important;
            gap: 15px !important;
        }

        .stats-card {
            width: 100% !important;
            padding: 18px !important;
        }

        .stat-number {
            font-size: 24px !important;
        }

        /* ACCOUNT DETAILS EN MÓVILES */
        .account-details-container {
            padding: 10px 15px 20px 15px;
        }

        .form-grid {
            grid-template-columns: 1fr;
            gap: 15px;
        }

        .form-control,
        .form-control-static {
            width: 100%;
        }

        .btn-submit {
            width: 100%;
            text-align: center;
        }

        .search-input {
            width: 100%;
        }

        .actions-dropdown {
            right: 0;
            left: auto;
            top: auto;
            bottom: 40px;
            min-width: 180px;
        }

        /* BARRA INFERIOR FLOTANTE MÓVIL */
        .custom-mobile-navbar {
            display: flex !important;
            position: fixed !important;
            bottom: 0 !important;
            left: 0 !important;
            width: 100% !important;
            height: 60px !important;
            background-color: #ffffff !important;
            box-shadow: 0 -3px 12px rgba(0, 0, 0, 0.08) !important;
            z-index: 999999 !important;
            margin: 0 !important;
            padding: 0 4px !important;
            box-sizing: border-box !important;
            justify-content: space-around !important;
            align-items: center !important;
            overflow: visible !important;
        }

        .navbar-item {
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: center !important;
            flex: 1 !important;
            min-width: 0 !important;
            text-decoration: none !important;
            color: #718096 !important;
            font-size: 10px !important;
            font-weight: 500 !important;
            height: 100% !important;
            gap: 1px !important;
            transition: color 0.2s ease !important;
        }

        .navbar-item.active,
        .navbar-item:hover {
            color: #f6526b !important;
        }

        .navbar-item .nav-icon {
            font-size: 18px !important;
            line-height: 1 !important;
            margin-bottom: 1px !important;
        }

        .center-button-container {
            position: relative !important;
            flex: 1 !important;
            display: flex !important;
            justify-content: center !important;
            align-items: center !important;
            height: 100% !important;
            min-width: 55px !important;
            overflow: visible !important;
        }

        .center-add-button {
            position: absolute !important;
            top: -16px !important;
            width: 52px !important;
            height: 52px !important;
            background-color: #f6526b !important;
            color: #ffffff !important;
            border-radius: 50% !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            font-size: 28px !important;
            font-weight: 400 !important;
            box-shadow: 0 4px 10px rgba(246, 82, 107, 0.4) !important;
            text-decoration: none !important;
            transition: transform 0.2s ease, background-color 0.2s ease !important;
            z-index: 9999999 !important;
        }

        .center-add-button:hover {
            background-color: #e0435c !important;
            transform: scale(1.05) !important;
        }
    }

    /* EXTRA PEQUEÑOS */
    @media (max-width: 576px) {
        .dashboard-layout {
            padding: 0 8px;
            margin-bottom: 105px;
        }

        .sidebar-header {
            font-size: 16px;
            padding: 16px;
        }

        .sidebar-link {
            padding: 15px 16px;
            font-size: 14px;
        }

        .custom-table-container tr {
            padding: 12px;
        }

        .custom-table-container td {
            padding: 10px 0;
        }

        .custom-table-container td::before {
            min-width: 90px;
            font-size: 13px;
        }

        .product-title {
            font-size: 13px;
        }

        .price-text {
            font-size: 14px;
        }

        .status-badge {
            font-size: 11px;
            padding: 5px 10px;
        }

        .profile-avatar {
            width: 70px !important;
            height: 70px !important;
        }

        .profile-info h3 {
            font-size: 16px !important;
        }

        .profile-info p {
            font-size: 13px !important;
        }

        .stats-card {
            flex-direction: column !important;
            text-align: center !important;
        }

        .stat-details {
            align-items: center !important;
        }

        .stat-icon {
            width: 58px !important;
            height: 58px !important;
        }

        .stat-number {
            font-size: 22px !important;
        }

        .account-details-container h2 {
            font-size: 20px;
        }

        .form-group label {
            font-size: 13px;
        }

        .form-control,
        .form-control-static {
            font-size: 13px;
        }

        .form-control {
            padding: 10px 12px;
        }

        .btn-submit {
            font-size: 14px;
            padding: 12px 16px;
        }
    }



    /* === SEPARACIÓN DE CELDAS EN TABLA === */
    .custom-table-container {
        border-collapse: separate;
        border-spacing: 0;
    }

    /* Bordes verticales entre columnas */
    .custom-table-container th,
    .custom-table-container td {
        border-right: 1px solid #e5e7eb;
    }

    /* Quitar borde en la última columna */
    .custom-table-container th:last-child,
    .custom-table-container td:last-child {
        border-right: none;
    }

    /* Mejor separación visual general */
    .custom-table-container th {
        border-bottom: 1px solid #dbe4f0;
    }

    .custom-table-container td {
        background-color: #ffffff;
        /* mejora contraste entre celdas */
    }

    

    .nav-icon {
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        width: 22px !important;
        height: 22px !important;
    }

    .nav-icon img {
        width: 22px !important;
        height: 22px !important;
        display: block !important;
        object-fit: contain !important;
        filter: none !important;
    }

    .sidebar-link .icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 22px;
        min-width: 22px;
        opacity: 0.8;
        transition: opacity 0.2s ease;
    }

    .sidebar-link .icon img {
        width: 22px;
        height: 22px;
        object-fit: contain;
        display: block;
    }
	
	/* --- ESTILO DE LA TABLA CON BORDES DE SEPARACIÓN --- */
/* Asegura que los bordes no se dupliquen ni dejen huecos */
.custom-table-container {
    width: 100%;
    border-collapse: collapse; /* Crucial para que funcionen los bordes de las celdas */
    border-spacing: 0;
}

/* 1. Línea inferior para las celdas del encabezado */
.custom-table-container thead th {
    border-bottom: 2px solid #e5e7eb; /* Línea gris bajo la zona azul/cabecera */
    padding: 14px 16px;
    font-weight: 600;
    color: #646464;
}

/* 2. Línea de separación para cada fila del cuerpo */
/* Aplicamos el borde directamente a las celdas (td) para evitar que el fondo de estas tape la línea del 'tr' */
.custom-table-container tbody tr td {
    border-bottom: 1px solid #e5e7eb; /* Línea horizontal divisoria entre filas */
    padding: 16px;
    vertical-align: middle;
    background-color: transparent; /* Evita que fondos sólidos oculten el borde */
}

/* 3. Opcional: Quitar la línea en la última fila para que cierre limpia */
.custom-table-container tbody tr:last-child td {
    border-bottom: none;
}
@media (max-width:991px){.sidebar-header{cursor:pointer;position:relative}.sidebar-header::after{content:'▼';float:right;font-size:14px;transition:.3s}.sidebar-container.collapsed .sidebar-header::after{transform:rotate(-90deg)}.sidebar-menu{max-height:1000px;overflow:hidden;transition:max-height .3s}.sidebar-container.collapsed .sidebar-menu{max-height:0}}
</style>




<?php if ($edited_ad && isset($language['my_items.info_updated'])): ?><div class="info_valid"><?= $language['my_items.info_updated'] ?></div><?php endif; ?>
<?php if ($deleted_ad && isset($language['my_items.info_deleted'])): ?><div class="info_valid"><?= $language['my_items.info_deleted'] ?></div><?php endif; ?>
<?php if ($renoved_ad && isset($language['my_items.info_renoved'])): ?><div class="info_valid"><?= $language['my_items.info_renoved'] ?></div><?php endif; ?>

<?php if (isset($sc_msg)): ?>
    <div class="info_valid" style="max-width:450px;"><?= $sc_msg ?></div>
<?php endif ?>
<?php if (isset($sc_msg_invalid)): ?>
    <div class="info_invalid"><?= $sc_msg_invalid ?></div>
<?php endif ?>

<?php if ($data_change): ?>
    <div class="info_valid"><?= $data_change ?></div>
<?php endif; ?>

<?php if ($change_pass): ?>
    <div class="info_valid"><?= $change_pass ?></div>
<?php endif; ?>

<?php if ($error_pass): ?>
    <div class="info_invalid"><?= $error_pass ?></div>
<?php endif; ?>

<div class="dashboard-layout">

<aside class="sidebar-container collapsed">
        <h2 class="sidebar-header"><?= $language['account_menu.my_account'] ?? 'Mi Cuenta' ?></h2>
        <ul class="sidebar-menu">
            <?php foreach ($menu_items as $item): ?>
                <li>
                    <a href="<?= $item['url'] ?>"
                        class="sidebar-link <?= $item['id'] === $pagina_actual ? 'active' : '' ?>"
                        data-target="<?= $item['id'] ?>">
                        <span class="icon"><?= $item['icon'] ?></span>
                        <?= $item['label'] ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </aside>

    <main class="main-content-area">

        <section id="dashboard" class="content-panel <?= $pagina_actual === 'dashboard' ? 'active' : '' ?>">
    <div class="dashboard-wrapper">
        <div class="profile-card">
            <div class="profile-avatar"></div>
            <div class="profile-info">
                <h3><?= htmlspecialchars($_SESSION['data']['name'] ?? '') ?></h3>
                <p>Email: <strong><?= htmlspecialchars($_SESSION['data']['mail'] ?? '') ?></strong></p>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stats-card">
                <div class="stat-icon icon-total">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 28 32" fill="none"><path fill="#0e88a8" fill-rule="evenodd" d="M27.405 3.478C27.405 1.558 25.83 0 23.887 0H4.185C2.242 0 .667 1.558.667 3.478v25.044C.667 30.442 2.242 32 4.185 32h19.702c1.943 0 3.518-1.558 3.518-3.478zm-1.407 0v25.044c0 1.152-.945 2.087-2.111 2.087H4.185c-1.166 0-2.111-.935-2.111-2.087V3.478c0-1.152.945-2.087 2.11-2.087h19.703c1.166 0 2.11.935 2.11 2.087" clip-rule="evenodd"/><path fill="#0e88a8" fill-rule="evenodd" d="m5.094 8.144 1.408 1.391c.274.272.72.272.994 0l2.815-2.782a.69.69 0 0 0 0-.984.71.71 0 0 0-.995 0L7 8.06l-.91-.899a.71.71 0 0 0-.995 0 .69.69 0 0 0 0 .984M5.094 13.71l1.408 1.39c.274.273.72.273.994 0l2.815-2.782a.69.69 0 0 0 0-.984.71.71 0 0 0-.995 0L7 13.625l-.91-.9a.71.71 0 0 0-.995 0 .69.69 0 0 0 0 .984M5.094 19.275l1.408 1.39c.274.273.72.273.994 0l2.815-2.782a.69.69 0 0 0 0-.983.71.71 0 0 0-.995 0L7 19.19l-.91-.9a.71.71 0 0 0-.995 0 .69.69 0 0 0 0 .985M5.094 24.84l1.408 1.391c.274.272.72.272.994 0l2.815-2.783a.69.69 0 0 0 0-.983.71.71 0 0 0-.995 0L7 24.755l-.91-.899a.71.71 0 0 0-.995 0 .69.69 0 0 0 0 .984M12.629 8.348h9.85a.7.7 0 0 0 .704-.696.7.7 0 0 0-.703-.695h-9.851a.7.7 0 0 0-.704.695.7.7 0 0 0 .704.696M12.629 13.913h9.85a.7.7 0 0 0 .704-.696.7.7 0 0 0-.703-.695h-9.851a.7.7 0 0 0-.704.695.7.7 0 0 0 .704.696M12.629 19.478h9.85a.7.7 0 0 0 .704-.695.7.7 0 0 0-.703-.696h-9.851a.7.7 0 0 0-.704.696.7.7 0 0 0 .704.695M12.629 25.044h9.85a.7.7 0 0 0 .704-.696.7.7 0 0 0-.703-.696h-9.851a.7.7 0 0 0-.704.696.7.7 0 0 0 .704.696" clip-rule="evenodd"/></svg>
                </div>
                <div class="stat-details">
                    <span class="stat-title">Total de Anuncios</span>
                    <span class="stat-number"><?= $user_ads_count ?></span>
                </div>
            </div>
            <div class="stats-card">
                <div class="stat-icon icon-published">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 33 32" fill="none"><path fill="#008a48" d="M16.932 1.01A3.47 3.47 0 0 0 14.473 0a3.47 3.47 0 0 0-2.459 1.01 3.4 3.4 0 0 0-1.019 2.438c0 .7.21 1.37.6 1.936L4.824 21.822a3.5 3.5 0 0 0-1.348-.268 3.47 3.47 0 0 0-2.459 1.01 3.43 3.43 0 0 0 0 4.876l3.58 3.55A3.47 3.47 0 0 0 7.058 32a3.47 3.47 0 0 0 2.459-1.01 3.41 3.41 0 0 0 1.019-2.438c0-.466-.094-.919-.27-1.336l3.443-1.395 1.346 1.335c.863.856 2.206 1.336 3.494 1.336.584 0 1.156-.098 1.667-.305l3.3-1.337c.913-.37 1.532-1.052 1.7-1.874.166-.822-.138-1.69-.835-2.38l-.784-.778 3.248-1.316a3.47 3.47 0 0 0 1.953.595 3.47 3.47 0 0 0 2.459-1.01 3.43 3.43 0 0 0 0-4.876zm4.638 19.603-.01.003-7.98 3.232-.008.003-4.5 1.823-2.693-2.67 6.64-16.12L25.332 19.09zM8.179 29.665c-.3.296-.698.46-1.122.46s-.822-.164-1.122-.46l-3.58-3.55a1.566 1.566 0 0 1 0-2.225c.299-.297.697-.461 1.121-.461s.822.164 1.122.46l3.58 3.55c.3.298.465.693.465 1.113s-.165.815-.464 1.113m14.864-5.744c.241.24.357.49.317.684-.04.196-.244.382-.56.51l-3.3 1.336c-.94.38-2.392.09-3.109-.62l-.784-.778 6.09-2.466zm6.875-5.16c-.3.297-.698.46-1.121.46s-.823-.163-1.123-.46l-14.323-14.2a1.56 1.56 0 0 1-.465-1.113 1.583 1.583 0 0 1 1.587-1.573c.424 0 .822.164 1.122.46l14.323 14.202a1.565 1.565 0 0 1 0 2.224M27.006 6.16a.95.95 0 0 0 .669-.274l4.322-4.285a.93.93 0 0 0 0-1.326.95.95 0 0 0-1.337 0L26.337 4.56a.93.93 0 0 0 0 1.326.95.95 0 0 0 .669.275M22.709 3.32a.95.95 0 0 0 .669-.274L24.835 1.6a.93.93 0 0 0 0-1.325.95.95 0 0 0-1.337 0L22.04 1.72a.93.93 0 0 0 0 1.326.95.95 0 0 0 .669.274M30.66 7.375l-1.458 1.446a.93.93 0 0 0 0 1.326.95.95 0 0 0 .669.274.95.95 0 0 0 .668-.274L31.997 8.7a.93.93 0 0 0 0-1.326.95.95 0 0 0-1.337 0"/></svg>
                </div>
                <div class="stat-details">
                    <span class="stat-title">Anuncios Activos</span>
                    <span class="stat-number"><?= $published_count ?></span>
                </div>
            </div>
            <div class="stats-card">
                <div class="stat-icon icon-pending">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 30 30" fill="none"><path fill="#e68a00" d="M17.619 4.53a.74.74 0 0 0-.452-.679.7.7 0 0 0-.28-.055H4.074a.73.73 0 0 0-.732.733.735.735 0 0 0 .732.734h12.813a.73.73 0 0 0 .732-.734M14.866 8.943a.735.735 0 0 0-.732-.734H4.074a.73.73 0 0 0-.725.734.735.735 0 0 0 .725.734h10.06a.73.73 0 0 0 .732-.734M4.074 12.623a.73.73 0 0 0-.732.734.735.735 0 0 0 .732.733H9.16a.73.73 0 0 0 .732-.733.735.735 0 0 0-.732-.734z"/><path fill="#e68a00" d="M30 17.236c0-4.58-3.717-8.308-8.287-8.308-4.569 0-8.286 3.727-8.286 8.308a8.315 8.315 0 0 0 6.892 8.19v2.776a.33.33 0 0 1-.328.33H1.793a.33.33 0 0 1-.329-.33V1.798a.33.33 0 0 1 .329-.33h18.198a.33.33 0 0 1 .328.33V6.31a.735.735 0 0 0 .732.734.73.73 0 0 0 .732-.734V1.798A1.793 1.793 0 0 0 19.99 0H1.793C1.318 0 .862.19.526.527A1.8 1.8 0 0 0 0 1.797v26.405c0 .477.19.934.526 1.271S1.318 30 1.793 30h18.198c.475 0 .93-.19 1.267-.527s.525-.794.526-1.27v-2.66C26.32 25.505 30 21.793 30 17.236m-8.287 6.84a6.8 6.8 0 0 1-3.79-1.153 6.84 6.84 0 0 1-2.513-3.07 6.86 6.86 0 0 1 1.48-7.454 6.82 6.82 0 0 1 7.434-1.483 6.83 6.83 0 0 1 3.062 2.52 6.85 6.85 0 0 1 1.15 3.8 6.86 6.86 0 0 1-2 4.834 6.82 6.82 0 0 1-4.823 2.006"/><path fill="#e68a00" d="M25.603 16.502h-3.158v-3.165a.735.735 0 0 0-.732-.728.73.73 0 0 0-.732.728v3.899a.735.735 0 0 0 .732.734h3.89a.73.73 0 0 0 .732-.734.735.735 0 0 0-.732-.734"/></svg>
                </div>
                <div class="stat-details">
                    <span class="stat-title">Pendientes / Desactivados</span>
                    <span class="stat-number"><?= $pending_count ?></span>
                </div>
            </div>
            <div class="stats-card">
                <div class="stat-icon icon-expired">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 35 30" fill="none"><path fill="#ef4444" d="M33.923 25.248 19.827 1.515A3.1 3.1 0 0 0 17.183 0c-1.076 0-2.089.58-2.644 1.516L.443 25.248a3.18 3.18 0 0 0-.045 3.16A3.09 3.09 0 0 0 3.087 30h28.192c1.112 0 2.142-.61 2.689-1.593a3.18 3.18 0 0 0-.045-3.16m-1.904 2.042a.85.85 0 0 1-.74.439H3.087a.85.85 0 0 1-.74-.439.88.88 0 0 1 .012-.87L16.455 2.69a.85.85 0 0 1 .728-.418c.296 0 .575.16.728.418L32.007 26.42c.158.265.163.599.012.87"/><path fill="#ef4444" d="M17.193 9.345c-.85 0-1.515.464-1.515 1.285 0 2.508.29 6.111.29 8.62 0 .652.561.926 1.225.926.498 0 1.204-.274 1.204-.927 0-2.508.29-6.11.29-8.619 0-.821-.684-1.285-1.494-1.285M17.214 21.63c-.913 0-1.598.738-1.598 1.623 0 .864.685 1.622 1.598 1.622.851 0 1.578-.758 1.578-1.622 0-.885-.727-1.623-1.578-1.623"/></svg>
                </div>
                <div class="stat-details">
                    <span class="stat-title">Caducados</span>
                    <span class="stat-number"><?= $expired_count ?></span>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="my_listings" class="content-panel <?= $pagina_actual === 'my_listings' ? 'active' : '' ?>">

    <!-- Estilos de soporte para romper contenedores padre y expandir horizontalmente -->
<style>
    /* Forzamos al elemento padre directo e interno a tomar todo el ancho */
    #my_listings {
        width: 100% !important;
        max-width: 100% !important;
        box-sizing: border-box !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
        margin-left: 0 !important;
        margin-right: 0 !important;
    }

    /* En caso de que el layout general use CSS Grid / Flexbox restrictivo */
    .content-panel.active#my_listings {
        flex: 1 1 100% !important;
        grid-column: 1 / -1 !important;
    }

    /* Estilos del buscador y botones estirados */
    .search-actions-container {
        display: flex !important;
        width: 100% !important;
        justify-content: space-between !important;
        align-items: center !important;
        gap: 16px;
        margin-bottom: 20px;
        box-sizing: border-box !important;
    }

    .search-wrapper {
        flex: 1 1 auto !important; /* Permite que la barra de búsqueda se expanda tanto como pueda */
        margin-bottom: 0 !important;
    }

    .search-input {
        width: 100% !important;
        box-sizing: border-box !important;
    }

    /* Tabla al 100% real de ancho */
    .custom-table-container {
        width: 100% !important;
        max-width: 100% !important;
        border-collapse: collapse;
        margin-top: 15px;
        table-layout: auto; /* Permite una mejor adaptación a los extremos */
    }

    .custom-table-container th, 
    .custom-table-container td {
        padding: 16px 20px !important;
        vertical-align: middle;
    }

    .product-img {
        width: 80px;
        height: 80px;
        object-fit: cover;
        border-radius: 8px;
    }

    .product-title-link {
        text-decoration: none;
        color: inherit;
        display: flex !important;
        width: 100% !important;
        gap: 18px;
        align-items: center;
        justify-content: flex-start !important;
    }

    .product-info {
        display: flex !important;
        flex-direction: column !important;
        align-items: flex-start !important;
        justify-content: center !important;
        flex-grow: 1;
        min-width: 0;
        text-align: left !important;
    }

    /* --- ESCRITORIO: Grid 2x2 ---
       Fila 1: Días | Etiqueta
       Fila 2: Ref  | Vistas
    ----------------------------------- */
    .product-meta {
        display: grid !important;
        grid-template-columns: auto auto !important;
        column-gap: 12px !important;
        row-gap: 4px !important;
        justify-content: start !important;
        font-size: 13px;
        color: #6b7280;
        width: 100%;
        text-align: left !important;
    }

    .product-meta span {
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px;
        text-align: left !important;
        white-space: nowrap;
    }

    /* Asignación explícita de celdas para PC (Grid 2x2) */
    .product-meta .meta-dias      { grid-column: 1; grid-row: 1; }
    .product-meta .meta-categoria { grid-column: 2; grid-row: 1; }
    .product-meta .meta-ref        { grid-column: 1; grid-row: 2; }
    .product-meta .meta-vistas     { grid-column: 2; grid-row: 2; }

    /* --- VISTA MÓVIL (< 768px) ---
       Secuencia vertical:
       1. Etiqueta
       2. Días
       3. Vistas
       4. Ref
    ----------------------------------- */
    @media (max-width: 768px) {
        /* Ajuste de contenedor del buscador y espacio entre elementos */
        .search-actions-container {
            gap: 8px !important;
        }

        .buttons-wrapper {
            gap: 6px !important;
        }

        /* Ajuste exclusivo de los botones en versión móvil */
        .btn-promote,
        .btn-publish {
            padding: 8px 10px !important;
            font-size: 12px !important;
        }

        .product-meta {
            display: flex !important;
            flex-direction: column !important;
            align-items: flex-start !important;
            gap: 4px !important;
        }

        /* Orden en columna vertical para Móvil */
        .product-meta .meta-categoria { order: 1 !important; }
        .product-meta .meta-dias      { order: 2 !important; }
        .product-meta .meta-vistas    { order: 3 !important; }
        .product-meta .meta-ref        { order: 4 !important; }

        /* Quitar fondo gris y bordes/líneas en móvil */
        .custom-table-container,
        .custom-table-container tbody,
        .custom-table-container tr,
        .custom-table-container tr.js-table-row,
        .custom-table-container td,
        .custom-table-container th {
            background-color: #ffffff !important;
            background: #ffffff !important;
            border: none !important;
            box-shadow: none !important;
        }

        /* Quitar pseudo-elementos que puedan generar líneas laterales */
        .custom-table-container td::before,
        .custom-table-container td::after,
        .custom-table-container tr::before,
        .custom-table-container tr::after {
            border: none !important;
            background: transparent !important;
        }

        /* Aumentar el tamaño de la imagen en móvil */
        .product-img {
            width: 105px !important;
            height: 105px !important;
        }
    }
</style>

    <!-- Barra de búsqueda y botones estirados -->
    <div class="search-actions-container">
        <div class="search-wrapper">
            <input type="text" class="search-input" id="js-search-input" placeholder="Buscar anuncio...">
        </div>

        <div class="buttons-wrapper" style="display: flex; gap: 12px; align-items: center; flex-shrink: 0;">
            <button type="button" class="btn-promote"
                style="display: inline-flex; align-items: center; gap: 8px; background-color: #ffffff; color: #1f2937; padding: 10px 18px; font-size: 14px; font-weight: 500; border: 1px solid #e5e7eb; border-radius: 6px; cursor: pointer; transition: all 0.2s;"
                onmouseover="this.style.backgroundColor='#f9fafb'; this.style.borderColor='#9ca3af';"
                onmouseout="this.style.backgroundColor='#ffffff'; this.style.borderColor='#e5e7eb';">
                <svg width="16px" height="16px" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" style="display: block;">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M10 16L12 14V10L13.6569 8.34314C15.1571 6.84285 16 4.80802 16 2.68629V0H13.3137C11.192 0 9.15714 0.842855 7.65685 2.34315L6 4H2L0 6L10 16ZM10.5 7C11.3284 7 12 6.32843 12 5.5C12 4.67157 11.3284 4 10.5 4C9.67157 4 9 4.67157 9 5.5C9 6.32843 9.67157 7 10.5 7Z" fill="#1f2937" />
                    <path d="M4.9274 13.7558L2.24423 11.0726L0 15L1 16L4.9274 13.7558Z" fill="#1f2937" />
                </svg>
                Promocionar
            </button>

            <a href="publicar-anuncio-gratis/" class="btn-publish"
                style="display: inline-flex; align-items: center; gap: 8px; background-color: #ffffff; color: #1f2937; padding: 10px 18px; font-size: 14px; font-weight: 500; border: 1px solid #e5e7eb; border-radius: 6px; text-decoration: none; cursor: pointer; transition: all 0.2s;"
                onmouseover="this.style.backgroundColor='#f9fafb'; this.style.borderColor='#9ca3af';"
                onmouseout="this.style.backgroundColor='#ffffff'; this.style.borderColor='#e5e7eb';">
                <i class="fa-solid fa-plus" style="color: #1f2937;"></i> Publicar anuncio
            </a>
        </div>
    </div>

    <table class="custom-table-container">
        <thead>
            <tr>
                <th style="width: 50%; text-align: left;">Anuncio</th>
                <th style="width: 25%; text-align: center;">Fecha de Vencimiento</th>
                <th style="width: 15%; text-align: center;">Estado</th>
                <th style="width: 10%; text-align: right;">Acción</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($user_ads_count != 0): ?>
                <?php
                for ($i = 0; $i < $user_ads_count; $i++) {
                    $review_on = false;
                    $image = false;
                    $ad = getDataAd($user_ads[$i]['ID_ad']);
                    if (count($ad['images']) != 0) $image = true;
                    if ($ad['ad']['review'] != 0) $review_on = true;
                    if ($ad['ad']['motivo'] == Motivo::Desactivado) $review_on = true;

                    $img_src = 'src/photos/' . IMG_AD_DEFAULT_MIN;
                    if ($image) {
                        $foto = $ad['images'][0];
                        $img_src = Images::getImage($foto['name_image'], IMG_ADS, true, $foto['edit']);
                    } elseif ($BOLSA_ID == $ad['ad']['parent_cat']) {
                        $img_src = Images::getBolsaImg();
                    }
                ?>
                    <tr class="js-table-row">
                        <td style="text-align: left;">
                            <span class="mobile-label">Anuncio</span>
                            <a href="<?= urlAd($ad['ad']['ID_ad']) ?>" target="_blank" class="product-title-link">
                                <div class="img-wrapper" style="flex-shrink: 0;">
                                    <img src="<?= $img_src ?>" class="product-img" alt="Ad Image">
                                </div>
                                <div class="product-info">
                                    <?php
                                    $titulo_original = stripslashes($ad['ad']['title']);
                                    // Recorte exacto a 25 caracteres máximo
                                    $titulo_recortado = mb_strimwidth($titulo_original, 0, 25, '...');

                                    $texto_tiempo = '21 Días';
                                    if (!empty($ad['ad']['date_created'])) {
                                        try {
                                            $fecha_publicacion = new DateTime($ad['ad']['date_created']);
                                            $fecha_actual = new DateTime();
                                            $dias = $fecha_publicacion->diff($fecha_actual)->days;
                                            $texto_tiempo = ($dias == 1) ? "1 Día" : $dias . " Días";
                                        } catch (Exception $e) {
                                            $texto_tiempo = "0 Días";
                                        }
                                    }
                                    ?>
                                    <h4 class="product-title js-product-title" style="margin: 0 0 6px 0; font-size: 15px; text-align: left; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; width: 100%;" title="<?= htmlspecialchars($titulo_original) ?>">
                                        <?= htmlspecialchars($titulo_recortado) ?>
                                    </h4>
                                    
                                    <!-- Contenedor de metadatos adaptativo -->
                                    <div class="product-meta">
                                        <span class="meta-dias"><i class="fa-regular fa-clock"></i> <?= $texto_tiempo ?></span> 
                                        <span class="meta-categoria"><i class="fa-solid fa-tag"></i> <?= htmlspecialchars($ad['ad']['category_name'] ?? 'Masajes eroticos') ?></span>
                                        <span class="meta-vistas"><i class="fa-regular fa-eye"></i> <?= number_format($ad['ad']['views'] ?? 10) ?> Vistas</span>
                                        <span class="meta-ref"><i class="fa-regular fa-hashtag"></i> Ref: <?= htmlspecialchars($ad['ad']['reference'] ?? $ad['ad']['ID_ad']) ?></span>
                                    </div>
                                </div>
                            </a>
                        </td>
                        <td style="text-align: center;">
                            <span class="expire-text">
                                <?php if ($ad['ad']['motivo'] == 7): ?>
                                    <span style="color: #dc2626; font-weight: 600;">Caducado</span>
                                <?php else: ?>
                                    <?= isset($ad['ad']['date_ad']) ? 'Caduca en ' . cal_restant($ad['ad']['date_ad']) . ' días' : 'N/A' ?>
                                <?php endif; ?>
                            </span>
                        </td>
                        <td style="text-align: center;">
                            <?php if ($ad['ad']['motivo'] == 7): ?>
                                <span class="status-badge status-draft">Caducado</span>
                            <?php elseif ($ad['ad']['active'] == 2): ?>
                                <span class="status-badge status-draft">Desactivado</span>
                            <?php elseif ($review_on): ?>
                                <span class="status-badge status-pending">Pending</span>
                            <?php else: ?>
                                <span class="status-badge status-published">Activo</span>
                            <?php endif; ?>
                        </td>
                        <td class="action-td-container" style="text-align: right;">
                            <button type="button" class="action-btn js-dropdown-toggle">•••</button>
                            <div class="actions-dropdown">
                                <button type="button" class="dropdown-item">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="display: inline-block; vertical-align: middle;">
                                        <path d="M11.2691 4.41115C11.5006 3.89177 11.6164 3.63208 11.7776 3.55211C11.9176 3.48263 12.082 3.48263 12.222 3.55211C12.3832 3.63208 12.499 3.89177 12.7305 4.41115L14.5745 8.54808C14.643 8.70162 14.6772 8.77839 14.7302 8.83718C14.777 8.8892 14.8343 8.93081 14.8982 8.95929C14.9705 8.99149 15.0541 9.00031 15.2213 9.01795L19.7256 9.49336C20.2911 9.55304 20.5738 9.58288 20.6997 9.71147C20.809 9.82316 20.8598 9.97956 20.837 10.1342C20.8108 10.3122 20.5996 10.5025 20.1772 10.8832L16.8125 13.9154C16.6877 14.0279 16.6252 14.0842 16.5857 14.1527C16.5507 14.2134 16.5288 14.2807 16.5215 14.3503C16.5132 14.429 16.5306 14.5112 16.5655 14.6757L17.5053 19.1064C17.6233 19.6627 17.6823 19.9408 17.5989 20.1002C17.5264 20.2388 17.3934 20.3354 17.2393 20.3615C17.0619 20.3915 16.8156 20.2495 16.323 19.9654L12.3995 17.7024C12.2539 17.6184 12.1811 17.5765 12.1037 17.56C12.0352 17.5455 11.9644 17.5455 11.8959 17.56C11.8185 17.5765 11.7457 17.6184 11.6001 17.7024L7.67662 19.9654C7.18404 20.2495 6.93775 20.3915 6.76034 20.3615C6.60623 20.3354 6.47319 20.2388 6.40075 20.1002C6.31736 19.9408 6.37635 19.6627 6.49434 19.1064L7.4341 14.6757C7.46898 14.5112 7.48642 14.429 7.47814 14.3503C7.47081 14.2807 7.44894 14.2134 7.41394 14.1527C7.37439 14.0842 7.31195 14.0279 7.18708 13.9154L3.82246 10.8832C3.40005 10.5025 3.18884 10.3122 3.16258 10.1342C3.13978 9.97956 3.19059 9.82316 3.29993 9.71147C3.42581 9.58288 3.70856 9.55304 4.27406 9.49336L8.77835 9.01795C8.94553 9.00031 9.02911 8.99149 9.10139 8.95929C9.16534 8.93081 9.2226 8.8892 9.26946 8.83718C9.32241 8.77839 9.35663 8.70162 9.42508 8.54808L11.2691 4.41115Z" stroke="#646464" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                    Destacar
                                </button>

                                <?php if (!$review_on): ?>
                                    <?php if ($ad['ad']['active'] == 1): ?>
                                        <button type="button" class="dropdown-item" onclick="renovate(<?= $ad['ad']['ID_ad'] ?>)">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#646464" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="display: inline-block; vertical-align: middle;">
                                                <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67" />
                                            </svg>
                                            <?= $ad['ad']['motivo'] == 7 ? 'Reactivar' : 'Renovar' ?>
                                        </button>
                                    <?php elseif ($ad['ad']['active'] == 2): ?>
                                        <button type="button" class="dropdown-item" onclick="activarAnuncio(<?= $ad['ad']['ID_ad'] ?>)">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#646464" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="display: inline-block; vertical-align: middle;">
                                                <polyline points="20 6 9 17 4 12"></polyline>
                                            </svg>
                                            Activar
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($ad['ad']['review'] == 0): ?>
                                        <a class="dropdown-item" style="text-decoration:none;" href="<?= $urlfriendly['url.my_items'] . $urlfriendly['url.my_items.edit'] . $ad['ad']['ID_ad'] ?>">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" style="display: inline-block; vertical-align: middle;">
                                                <path fill="#646464" d="M11.5 16H1.833A1.835 1.835 0 0 1 0 14.166V4.5c0-1.011.822-1.833 1.833-1.833H7.5a.5.5 0 0 1 0 1H1.833A.835.835 0 0 0 1 4.499v9.668c0 .459.374.833.833.833H11.5c.46 0 .833-.374.833-.834V8.5a.5.5 0 0 1 1 0v5.667A1.835 1.835 0 0 1 11.5 16" />
                                                <path fill="#646464" d="M5.848 10.652a.5.5 0 0 1-.49-.598l.471-2.358a.5.5 0 0 1 .137-.255L12.87.536A1.835 1.835 0 0 1 16 1.832c0 .49-.19.95-.537 1.296l-6.904 6.906a.5.5 0 0 1-.256.136l-2.356.472a.5.5 0 0 1-.099.01M6.78 8.04l-.294 1.473 1.473-.295 6.797-6.797a.83.83 0 0 0 .244-.59.835.835 0 0 0-1.423-.59z" />
                                                <path fill="#646464" d="M14.167 4.218a.5.5 0 0 1-.354-.146l-1.885-1.886a.5.5 0 0 1 .707-.708l1.886 1.886a.5.5 0 0 1-.354.854" />
                                            </svg>
                                            Editar Anuncio
                                        </a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?php if ($ad['ad']['motivo'] == Motivo::Cancelado || $ad['ad']['motivo'] == Motivo::Desactivado): ?>
                                        <a class="dropdown-item" style="text-decoration:none;" href="<?= $urlfriendly['url.my_items'] . $urlfriendly['url.my_items.edit'] . $ad['ad']['ID_ad'] ?>">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" style="display: inline-block; vertical-align: middle;">
                                                <path fill="#646464" d="M11.5 16H1.833A1.835 1.835 0 0 1 0 14.166V4.5c0-1.011.822-1.833 1.833-1.833H7.5a.5.5 0 0 1 0 1H1.833A.835.835 0 0 0 1 4.499v9.668c0 .459.374.833.833.833H11.5c.46 0 .833-.374.833-.834V8.5a.5.5 0 0 1 1 0v5.667A1.835 1.835 0 0 1 11.5 16" />
                                                <path fill="#646464" d="M5.848 10.652a.5.5 0 0 1-.49-.598l.471-2.358a.5.5 0 0 1 .137-.255L12.87.536A1.835 1.835 0 0 1 16 1.832c0 .49-.19.95-.537 1.296l-6.904 6.906a.5.5 0 0 1-.256.136l-2.356.472a.5.5 0 0 1-.099.01M6.78 8.04l-.294 1.473 1.473-.295 6.797-6.797a.83.83 0 0 0 .244-.59.835.835 0 0 0-1.423-.59z" />
                                                <path fill="#646464" d="M14.167 4.218a.5.5 0 0 1-.354-.146l-1.885-1.886a.5.5 0 0 1 .707-.708l1.886 1.886a.5.5 0 0 1-.354.854" />
                                            </svg>
                                            Editar Anuncio
                                        </a>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <button type="button" class="dropdown-item" style="color:#dc2626;" onclick="setDeleteAd(<?= $ad['ad']['ID_ad'] ?>)">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" style="display: inline-block; vertical-align: middle;">
                                        <path fill="#dc2626" d="M6.4 2.732h3.2c0-.414-.169-.811-.469-1.104A1.62 1.62 0 0 0 8 1.17a1.62 1.62 0 0 0-1.131.457c-.3.293-.469.69-.469 1.104m-1.2 0c0-.359.072-.714.213-1.046.14-.331.347-.632.607-.886s.569-.455.908-.592a2.86 2.86 0 0 1 2.144 0c.34.137.648.338.908.592s.466.555.607.886c.14.332.213.687.213 1.046h4.6c.16 0 .312.061.424.171a.58.58 0 0 1 0 .828.6.6 0 0 1-.424.171h-1.056l-.936 9.453a2.9 2.9 0 0 1-.97 1.885c-.552.49-1.271.76-2.017.76H5.579c-.746 0-1.465-.27-2.017-.76a2.9 2.9 0 0 1-.97-1.885l-.936-9.453H.6a.6.6 0 0 1-.424-.171.58.58 0 0 1 0-.828.6.6 0 0 1 .424-.171zm1.6 3.707a.58.58 0 0 0-.176-.414.61.61 0 0 0-.848 0 .58.58 0 0 0-.176.414v5.854c0 .155.063.304.176.414a.61.61 0 0 0 .848 0 .58.58 0 0 0 .176-.414zm3-.585c.16 0 .312.061.424.171.113.11.176.259.176.414v5.854a.58.58 0 0 1-.176.414.61.61 0 0 1-.848 0 .58.58 0 0 1-.176-.414V6.439c0-.155.063-.304.176-.414a.6.6 0 0 1 .424-.171m-6.013 7.389c.043.434.25.837.582 1.13.331.294.763.456 1.21.456h4.842c.447 0 .879-.162 1.21-.456a1.74 1.74 0 0 0 .582-1.13l.926-9.34H2.861z" />
                                    </svg>
                                    Eliminar
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php } ?>
            <?php else: ?>
                <tr>
                    <td colspan="4">
                        <div style="padding: 30px; text-align: center;">
                            <p>No tienes ningún anuncio en este momento.</p>
                            <a href="publicar-anuncio-gratis/" style="color:#f6526b; font-weight:600;">¡Publica tu anuncio ahora!</a>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>

        <section id="favourites" class="content-panel">
            <div class="placeholder-view">
                <p>Aquí se listarán tus anuncios guardados como favoritos.</p>
            </div>
        </section>

        <section id="chat" class="content-panel">
            <div class="placeholder-view">
                <p>Bandeja de entrada de tus mensajes y conversaciones.</p>
            </div>
        </section>

        <section id="payments" class="content-panel">
            <div class="placeholder-view">
                <p>Historial de transacciones y facturación de servicios premium.</p>
            </div>
        </section>

        <section id="account_details" class="content-panel <?= $pagina_actual === 'account_details' ? 'active' : '' ?>">
            <div class="account-details-container">
                <h2><?= $language['account_menu.details'] ?? 'Detalles de Cuenta' ?></h2>
                <div class="username-info">
                    <!-- Ahora muestra el correo electrónico -->
                    <strong>Cuenta de Usuario:</strong> <?= htmlspecialchars($_SESSION['data']['mail'] ?? '') ?>
                </div>

                <form action="" method="POST" autocomplete="off">
                    <div class="form-grid">
    <!-- Se removió el grupo del correo; dejamos el Nombre limpio -->
    <div class="form-group" style="display: flex !important; flex-direction: row !important; align-items: center !important; gap: 8px !important;">
        <label for="name_account" style="margin-bottom: 0 !important;">Nombre:</label>
        <span id="name_account" class="user-name-text">
            <?= htmlspecialchars($_SESSION['data']['name'] ?? '') ?>
        </span>
    </div>
</div>
                    <div class="form-grid" style="margin-bottom: 20px;">
                        <div class="form-group">
                            <label for="phone_account">Teléfono <span class="required">*</span></label>
                            <input type="text" id="phone_account" name="phone_account" class="form-control"
                                value="<?= htmlspecialchars($_SESSION['data']['phone'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="whatsapp_account">Whatsapp</label>
                            <input type="text" id="whatsapp_account" name="whatsapp_account" class="form-control"
                                value="<?= htmlspecialchars($_SESSION['data']['whatsapp'] ?? '') ?>">
                        </div>
                    </div>

                    <!-- Sección de contraseña sin bordes o líneas divisorias extras -->
                    <div class="password-section" style="border: none; padding-top: 0; margin-top: 20px;">
                        <h3>Cambio de contraseña</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="pass1_change">Nueva contraseña (dejar en blanco para no cambiar)</label>
                                <input type="password" id="pass1_change" name="pass1_change" class="form-control" autocomplete="new-password">
                            </div>
                            <div class="form-group">
                                <label for="pass2_change">Confirmar nueva contraseña</label>
                                <input type="password" id="pass2_change" name="pass2_change" class="form-control">
                            </div>
                        </div>
                    </div>

                    <!-- Contenedor del botón con centrado explícito -->
                    <div class="submit-btn-container" style="display: flex; justify-content: center; width: 100%; margin-top: 25px;">
                        <button type="submit" class="btn-submit" style="margin: 0 auto;">Guardar cambios</button>
                    </div>
                </form>
            </div>
        </section>

    </main>
</div>

<nav class="custom-mobile-navbar">
    <a href="#" class="navbar-item" data-target="my_listings">
        <span class="nav-icon">
            <img src="sc-includes/iconos-movil/home-1-svgrepo-com.svg" alt="Anuncios">
        </span>
        <span>Anuncios</span>
    </a>

    <a href="#" class="navbar-item" data-target="chat">
        <span class="nav-icon">
            <img src="sc-includes/iconos-movil/search-svgrepo-com.svg" alt="Mensajes">
        </span>
        <span>Mensajes</span>
    </a>

    <div class="center-button-container">
        <a href="publicar-anuncio-gratis/" class="center-add-button">+</a>
    </div>

    <a href="#" class="navbar-item" data-target="favourites">
        <span class="nav-icon">
            <img src="sc-includes/iconos-movil/stars-svgrepo-com.svg" alt="Favoritos">
        </span>
        <span>Favoritos</span>
    </a>

    <a href="#" class="navbar-item active" data-target="dashboard">
        <span class="nav-icon">
            <img src="sc-includes/iconos-movil/group-svgrepo-com.svg" alt="Cuenta">
        </span>
        <span>Cuenta</span>
    </a>
</nav>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // --- 1. CONMUTADOR DE VISTAS DINÁMICAS (SIDEBAR LINKS Y BARRA INFERIOR) ---
        const links = document.querySelectorAll('.sidebar-link, .navbar-item');
        const panels = document.querySelectorAll('.content-panel');

        const activeLink = document.querySelector('.sidebar-link.active');
        if (activeLink) {
            const initialView = activeLink.getAttribute('data-target');
            panels.forEach(p => p.classList.remove('active'));
            const initialPanel = document.getElementById(initialView);
            if (initialPanel) {
                initialPanel.classList.add('active');
            }
        }

        links.forEach(link => {
            link.addEventListener('click', function(e) {
                const targetView = this.getAttribute('data-target');

                if (targetView === 'logout') {
                    return;
                }

                e.preventDefault();

                document.querySelectorAll('.sidebar-link, .navbar-item').forEach(l => l.classList.remove('active'));
                panels.forEach(p => p.classList.remove('active'));

                document.querySelectorAll(`[data-target="${targetView}"]`).forEach(item => {
                    item.classList.add('active');
                });

                const activePanel = document.getElementById(targetView);
                if (activePanel) {
                    activePanel.classList.add('active');
                }
            });
        });

        // --- 2. MOTOR DE BÚSQUEDA EN TIEMPO REAL PARA FILAS ---
        const searchInput = document.getElementById('js-search-input');
        const tableRows = document.querySelectorAll('.js-table-row');

        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase().trim();

                tableRows.forEach(row => {
                    const titleElement = row.querySelector('.js-product-title');
                    if (titleElement) {
                        const titleText = titleElement.textContent.toLowerCase();
                        row.style.display = titleText.includes(searchTerm) ? '' : 'none';
                    }
                });
            });
        }

        // --- 3. MENÚ DROPDOWN FLOTANTE ACCIONES (•••) ---
        const toggles = document.querySelectorAll('.js-dropdown-toggle');

        toggles.forEach(toggle => {
            toggle.addEventListener('click', function(e) {
                e.stopPropagation();
                const currentDropdown = this.nextElementSibling;

                document.querySelectorAll('.actions-dropdown').forEach(dropdown => {
                    if (dropdown !== currentDropdown) {
                        dropdown.classList.remove('show');
                    }
                });

                currentDropdown.classList.toggle('show');
            });
        });

        document.addEventListener('click', () => {
            document.querySelectorAll('.actions-dropdown').forEach(dropdown => {
                dropdown.classList.remove('show');
            });
        });
    });

    document.addEventListener('DOMContentLoaded', function() {

        setTimeout(() => {
            document.querySelectorAll('.info_valid, .info_invalid').forEach(el => {
                el.style.transition = 'opacity 0.5s ease';
                el.style.opacity = '0';
                setTimeout(() => el.remove(), 200);
            });
        }, 2000);

    });

// --- 4. CONTROL DESPLEGABLE DEL MENÚ EN MÓVIL ---
        const sidebarHeader = document.querySelector('.sidebar-header');
        const sidebarContainer = document.querySelector('.sidebar-container');

        if (sidebarHeader && sidebarContainer) {
            sidebarHeader.addEventListener('click', function() {
                // Solo ejecutamos la acción si estamos en tamaño móvil (menor o igual a 991px)
                if (window.innerWidth <= 991) {
                    sidebarContainer.classList.toggle('collapsed');
                }
            });
        }
</script>