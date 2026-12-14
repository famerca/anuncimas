<?php
/**
 * Archivo: item.php
 * Versión: Corregida - Alineación de miniaturas y fuentes.
 */

// --- 1. ASEGURAR QUE LA SESIÓN ESTÁ INICIADA ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once ABSPATH . 'sc-includes/php/func/hipervinculos.php';

// --- PREPARACIÓN DE VARIABLES DINÁMICAS ---
$fotos = $img;
$path_principal = Images::getImage($fotos[0], IMG_ADS, false);

$nombre_usuario = !empty($ad['ad']['name']) ? $ad['ad']['name'] : ($ad['user']['name'] ?? 'Anunciante');
$titulo_anuncio = $ad['ad']['title'];
$descripcion_texto = $ad['ad']['texto'];
$telefono_limpio = str_replace([',', '.'], '', $ad['ad']['phone']);
$link_perfil = urlAd($ad['ad']['ID_ad']);

// --- LÓGICA DE SERVICIOS ---
$diccionario_ingles = [
    'masaje erotico' => 'Erotic Massage',
    'masaje oriental dos' => 'Oriental Massage II',
    'masaje deportivo' => 'Sports Massage',
    'relajacion' => 'Relaxation',
    'aromaterapia' => 'Aromatherapy',
    'tejido profundo' => 'Deep Tissue',
    'masaje tailandes' => 'Thai Massage',
    'reflexologia' => 'Reflexology',
    'piedras calientes' => 'Hot Stones',
    'masaje sueco' => 'Swedish Massage',
    'drenaje linfatico' => 'Lymphatic Drainage',
    'descontracturante' => 'Decontracting Massage',
    'cuatro manos' => 'Four Hands Massage',
    'quiromasaje' => 'Chiromassage',
    'oriental' => 'Oriental Massage'
];

$raw_services = $ad['ad']['servicios'] ?? '';
$clean_services = str_replace(['[', ']', '"', '_'], ['', '', '', ' '], $raw_services);
$servicios_array = array_filter(array_map('trim', explode(',', $clean_services)));

$servicios_ingles = [];
foreach ($servicios_array as $srv) {
    $srv_low = mb_strtolower($srv, 'UTF-8');
    $servicios_ingles[] = $diccionario_ingles[$srv_low] ?? ucwords($srv_low);
}

$servicios_finales = array_slice($servicios_ingles, 0, 12);

// --- LÓGICA DE DISPONIBILIDAD (JSON) ---
$horario_json_raw = $ad['ad']['horario'] ?? '';
$horario_data = [];
if (!empty($horario_json_raw)) {
    $decoded = json_decode($horario_json_raw, true);
    if (is_array($decoded)) { $horario_data = $decoded; }
}
$dias_labels = [
    'lunes'      => 'Lunes',
    'martes'     => 'Martes',
    'miercoles' => 'Miércoles',
    'jueves'     => 'Jueves',
    'viernes'    => 'Viernes',
    'sabado'     => 'Sábado',
    'domingo'    => 'Domingo',
];
?>

<style>
    /* --- FORZADO DE FONDO NEGRO SIN AFECTAR EL LAYOUT --- */
    html, body {
        background-color: #000000 !important;
        background: #000000 !important;
        margin: 0;
        padding: 0;
    }

    /* CAPA DE FONDO NEGRO TOTALMENTE FIJA */
    #fondo-negro-capa {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        background-color: #000000 !important;
        z-index: -1; 
        pointer-events: none;
        overflow: hidden;
    }

    /* Aseguramos que los contenedores no hereden fondos claros de estilos externos */
    .container, .perfil-grid, main, .main-content {
        background-color: transparent !important;
        background: transparent !important;
        box-shadow: none !important;
        border: none !important;
    }

    /* --- AJUSTE SOLICITADO: BOTÓN DE VOLVER MÁS PEQUEÑO Y SUBIDO UN POCO --- */
    #btn-volver-dinamico {
        transform: scale(0.85) !important;
        transform-origin: right center !important;
        margin-top: -10px !important;
    }

    .contenedor-acciones-top {
        margin-bottom: 10px !important;
    }

    /* --- Estilos Generales y Estructura --- */
    .columna-derecha {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .panel-contacto-movil {
        display: none;
    }

    #btn-ver-mas-servicios {
        display: none;
    }

    .panel-contacto { order: 1; }
    .disponibilidad { order: 2; }
    .info-extra { order: 3; }

    /* AJUSTE SOLICITADO: Mismo tamaño de letra que disponibilidad */
    .info-extra, .detalle-info {
        font-size: 0.9rem; /* Ajustado para coincidir con la tabla */
    }

    .servicios-grid {
        display: flex;
        flex-direction: column;
        gap: 10px;
        overflow: hidden;
        transition: max-height 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }

    /* --- TRANSICIÓN FLUIDA PARA IMAGEN PRINCIPAL --- */
    #img-principal {
        transition: opacity 0.5s ease-in-out;
    }

    /* --- AJUSTE DE MINIATURAS ALINEADAS (MODO ESCRITORIO) --- */
    .galeria-fiverr {
        display: flex;
        gap: 10px;
        align-items: stretch; /* Estira ambos hijos para que midan lo mismo */
    }

    .foto-principal-container {
        flex: 1;
    }

    .foto-grande {
        width: 100%;
        display: block;
        height: auto;
    }

    .miniaturas-derecha {
        display: flex;
        flex-direction: column;
        gap: 5px;
        width: 80px; /* Ancho fijo para miniaturas */
        height: 100%; /* Ocupa el 100% del alto del contenedor padre (galeria-fiverr) */
    }

    .miniaturas-derecha img {
        flex: 1; /* Cada miniatura toma una parte igual del alto disponible */
        width: 100%;
        object-fit: cover; /* Evita que la imagen se deforme al estirarse */
        min-height: 0; /* Permite que flex-shrink funcione correctamente */
        opacity: 0.8;
        transition: 0.3s;
    }

    /* --- BOTONES ALINEADOS --- */
    .fila-botones-top {
        display: flex;
        justify-content: center;
        gap: 12px;
        margin-top: 15px;
        width: 100%;
    }

    .btn-accion {
        flex: none !important; 
        width: 140px !important;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 10px 15px;
        border-radius: 50px;
        font-weight: bold;
        font-size: 0.85rem;
        text-decoration: none;
        border: none;
        cursor: pointer;
    }

    .btn-favoritos-grande {
        width: 292px !important; 
        margin: 12px auto 0 auto !important; 
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        padding: 12px;
        border-radius: 50px;
        border: none;
        font-weight: bold;
        cursor: pointer;
        background-color: rgba(255, 255, 255, 0.1);
        color: white;
        transition: background 0.3s;
    }

    .btn-favoritos-grande:hover {
        background-color: rgba(255, 255, 255, 0.2);
    }

    /* --- BADGES --- */
    .badges-verificacion {
        display: flex;
        gap: 10px;
        margin-bottom: 15px;
        justify-content: flex-end;
        align-items: center;
    }

    .badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 50px;
        font-weight: 700;
        font-size: 0.8rem;
        color: #ffffff;
    }

    .badge-verificado { background-color: #2ecc71; }
    .badge-increible { background-color: #f39c12; }
    .badge-oro { background-color: #d4ac0d; }

    /* --- COMPORTAMIENTO DE SERVICIOS --- */
    .servicio-oculto {
        display: flex !important; 
    }

    /* AJUSTE SOLICITADO: Mover horario a la derecha */
    .tabla-horarios {
        width: 100%;
        font-size: 0.9rem;
    }
    .tabla-horarios td:last-child {
        text-align: right;
        padding-right: 10px;
    }

    @media (max-width: 900px) {
        /* --- AJUSTE SOLICITADO: Reducir ligeramente el tamaño de la letra en móvil --- */
        body, .container, p, span, div, td, th {
            font-size: 0.83rem;
        }

        .nombre-perfil-header {
            font-size: 1.1rem !important;
        }

        .ubicacion {
            font-size: 0.8rem !important;
        }

        .numero-telefono {
            font-size: 1.05rem !important;
        }

        .about-me h3, .servicios h3, .disponibilidad h3 {
            font-size: 0.95rem !important;
        }

        .descripcion-perfil {
            font-size: 0.82rem !important;
            line-height: 1.4 !important;
        }

        .servicio-item {
            font-size: 0.8rem !important;
        }

        .mensaje-automatico {
            font-size: 0.78rem !important;
        }

        .tabla-horarios {
            font-size: 0.8rem !important;
        }

        .info-extra, .detalle-info {
            font-size: 0.8rem !important;
        }

        .badge {
            font-size: 0.72rem !important;
            padding: 4px 10px !important;
        }

        .galeria-fiverr {
            flex-direction: column;
        }

        .miniaturas-derecha {
            flex-direction: row;
            width: 100%;
            height: auto;
            overflow-x: auto;
        }

        .miniaturas-derecha img {
            width: 70px;
            height: 70px;
            flex: none;
        }

        .servicio-oculto {
            display: none !important;
        }

        .servicios-expandido .servicio-oculto {
            display: flex !important;
        }

        .columna-derecha .panel-contacto {
            display: none;
        }

        .panel-contacto-movil {
            display: block;
            order: 2;
            margin: 20px 0;
            width: 100%;
        }

        .galeria-fiverr { order: 1; }
        .perfil-detalles { order: 3; }
        .disponibilidad { order: 1; }
        .info-extra { order: 2; }

        .servicios-grid {
            max-height: 115px;
        }

        .servicios-expandido {
            max-height: none;
        }

        #btn-ver-mas-servicios {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            margin-top: 15px;
            background: transparent;
            color: #ffc107;
            border: 1px solid #ffc107;
            padding: 12px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            font-size: 0.82rem !important;
            transition: background 0.3s;
        }
        
        .btn-accion {
            width: 125px !important;
            font-size: 0.78rem !important;
        }

        .btn-favoritos-grande {
            width: 262px !important; 
            font-size: 0.8rem !important;
        }
    }

    /* --- ESTILOS LIGHTBOX --- */
    .lightbox-overlay {
        display: none;
        position: fixed;
        z-index: 9999;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.9);
        justify-content: center;
        align-items: center;
        cursor: zoom-out;
    }

    .lightbox-img {
        max-width: 95%;
        max-height: 95%;
        box-shadow: 0 0 20px rgba(0,0,0,0.5);
        border-radius: 4px;
    }
</style>

<div id="fondo-negro-capa"></div>

<link rel="stylesheet" href="src/css/styles.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<div id="lightbox" class="lightbox-overlay" onclick="cerrarImagen()">
    <img id="lightbox-img" class="lightbox-img" src="" alt="Vista completa">
</div>

<div class="container">
    <div class="perfil-grid">
        <div class="contenedor-acciones-top" style="display: flex; justify-content: flex-end; align-items: center; width: 100%;">
            <!-- Único botón circular restante -->
            <button type="button" id="btn-volver-dinamico" class="btn-circular-volver" style="border:none; cursor:pointer; position:relative; z-index:10;">
                <i class="fa-solid fa-rotate-left"></i>
            </button>
        </div>

        <div class="galeria-y-about">
            <div class="galeria galeria-fiverr">
                <div class="foto-principal-container">
                    <img id="img-principal" src="<?= $path_principal ?>" class="foto-grande" alt="<?= $titulo_anuncio ?>" onclick="abrirImagen(this.src)" style="cursor: zoom-in;">
                </div>
                <div class="miniaturas-derecha">
                    <?php foreach ($fotos as $index => $foto_item):
                        $path_thumb = Images::getImage($foto_item, IMG_ADS, false); ?>
                        <img src="<?= $path_thumb ?>" onclick="seleccionarImagen(this, true)" class="miniatura-borde" data-index="<?= $index ?>" style="cursor: pointer;">
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="panel-contacto panel-contacto-movil">
                <div class="nombre-perfil-header"><?= strtoupper($nombre_usuario) ?></div>
                <div class="ubicacion"><?= stripslashes($ad['ad']['location']); ?> / <?= $ad['region']['name']; ?></div>
                <div class="numero-telefono"><?php echo wordwrap($telefono_limpio, 3, '.', true); ?></div>
                <div class="fila-botones-top">
                    <a href="https://wa.me/34<?= $telefono_limpio ?>" target="_blank" class="btn-accion btn-whatsapp-mini"><i class="fab fa-whatsapp"></i> WhatsApp</a>
                    <button class="btn-accion btn-ligar-mini" onclick="$('#contact-modal').modal('show')"><i class="fa-solid fa-comments"></i> Chat</button>
                </div>
                <button class="btn-favoritos-grande" id="fav-mob-<?= $ad['ad']['ID_ad'] ?>"><i class="fa-solid fa-heart"></i> Añadir a favoritos</button>
            </div>

            <div class="perfil-detalles">
                <div class="badges-verificacion">
                    <?php if ($ad['ad']['premium1'] == 1): ?>
                        <span class="badge badge-oro"><i class="fas fa-star"></i> Oro</span>
                    <?php endif; ?>
                    <span class="badge badge-verificado"><i class="fas fa-check"></i> Verificado</span>
                    <span class="badge badge-increible"><i class="fas fa-grin-stars"></i> Increíble</span>
                </div>

                <section class="about-me">
                    <h3>Sobre mí</h3>
                    <div class="descripcion-perfil">
                        <?= Hipervinculos::crear_hipervinculos($descripcion_texto, $ad['ad']['parent_cat'], $ad['region']['ID_region']) ?>
                    </div>
                </section>

                <section class="servicios">
                    <h3>Mis servicios</h3>
                    <div class="servicios-grid" id="servicios-grid">
                        <?php if (!empty($servicios_finales)): 
                            $count = 0;
                            foreach ($servicios_finales as $display_name): 
                                $count++;
                                $clase_extra = ($count > 3) ? 'servicio-oculto' : '';
                            ?>
                                <div class="servicio-item <?= $clase_extra ?>">
                                    <span class="check-amarillo"><i class="fas fa-check"></i></span> 
                                    <?= htmlspecialchars($display_name) ?>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="servicio-item">Check availability</div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (count($servicios_finales) > 3): ?>
                    <button class="btn-ver-mas-servicios" id="btn-ver-mas-servicios" onclick="toggleServicios(this)" aria-expanded="false">
                        <i class="fas fa-chevron-down"></i> <span class="btn-texto">Ver más</span>
                    </button>
                    <?php endif; ?>
                </section>

                <div class="mensaje-automatico">Cuando me llames dime que me has visto en <strong>Solo Masajistas</strong></div>

                <div class="compartir-container">
                    <span class="compartir-label">Compartir perfil:</span>
                    <div class="redes-iconos">
                        <a href="https://api.whatsapp.com/send?text=<?= $link_perfil ?>" target="_blank" class="btn-share" style="background-color: #25D366; color: white;"><i class="fab fa-whatsapp"></i></a>
                        <button class="btn-share fb" onclick="window.open('https://www.facebook.com/sharer/sharer.php?u='+encodeURIComponent('<?= $link_perfil ?>'))" style="background-color: #1877F2; color: white;"><i class="fab fa-facebook-f"></i></button>
                    </div>
                    <div class="input-group-copiar">
                        <input type="text" class="input-enlace" value="<?= $link_perfil ?>" id="linkPerfil" readonly>
                        <button class="btn-copiar-enlace" onclick="copiarAlPortapapeles()"><i class="fa-solid fa-link"></i> Copiar</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="columna-derecha">
            <div class="panel-contacto">
                <div class="nombre-perfil-header"><?= strtoupper($nombre_usuario) ?></div>
                <div class="ubicacion"><?= stripslashes($ad['ad']['location']); ?> / <?= $ad['region']['name']; ?></div>
                <div class="numero-telefono"><?php echo wordwrap($telefono_limpio, 3, '.', true); ?></div>
                <div class="fila-botones-top">
                    <a href="https://wa.me/34<?= $telefono_limpio ?>" target="_blank" class="btn-accion btn-whatsapp-mini"><i class="fab fa-whatsapp"></i> WhatsApp</a>
                    <button class="btn-accion btn-ligar-mini" onclick="$('#contact-modal').modal('show')"><i class="fa-solid fa-comments"></i> Chat</button>
                </div>
                <button class="btn-favoritos-grande" id="fav-<?= $ad['ad']['ID_ad'] ?>"><i class="fa-solid fa-heart"></i> Añadir a favoritos</button>
            </div>

            <div class="disponibilidad">
                <h3>Disponibilidad</h3>
                <?php if (!empty($horario_data)): ?>
                    <table class="tabla-horarios">
                        <?php foreach ($dias_labels as $key => $label):
                            if (!isset($horario_data[$key])) continue;
                            $activo = (int)($horario_data[$key]['activo'] ?? 0);
                        ?>
                            <tr>
                                <td><?= htmlspecialchars($label) ?></td>
                                <td>
                                    <?php if ($activo === 1): ?>
                                        <span class="status-normal">
                                            <?= htmlspecialchars($horario_data[$key]['inicio'] ?? '') ?> a <?= htmlspecialchars($horario_data[$key]['fin'] ?? '') ?> hs
                                        </span>
                                    <?php else: ?>
                                        <span class="label-busy-amarillo">No disponible</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php else: ?>
                    <p class="label-busy-amarillo">Consultar disponibilidad</p>
                <?php endif; ?>
            </div>

            <div class="info-extra">
                <div class="detalle-info">
                    <strong>Salidas:</strong>
                    <span><?= ($ad['ad']['salidas'] == 1) ? 'Sí (Hoteles y Domicilio)' : 'No (Solo local)'; ?></span>
                </div>
                <div class="detalle-info">
                    <strong>Idiomas:</strong>
                    <div class="banderas" style="display: flex; flex-direction: row; flex-wrap: wrap; gap: 10px; justify-content: flex-start; align-items: center; margin-top: 8px;">
                        <?php
                        $idiomas_ejemplo = [
                            ['code' => 'es', 'nivel' => 'Nativo'],
                            ['code' => 'us', 'nivel' => 'Básico']
                        ];

                        foreach ($idiomas_ejemplo as $item):
                        ?>
                            <div class="idioma-item-fila" style="display: flex; flex-direction: row; align-items: center; gap: 6px; background: rgba(255,255,255,0.05); padding: 3px 10px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.1);">
                                <div class="flag-container" style="width: 18px; height: 18px; overflow: hidden; border-radius: 50%; border: 1px solid rgba(255,255,255,0.2);">
                                    <img src="https://flagcdn.com/w80/<?= $item['code'] ?>.png" style="width: 100%; height: 100%; object-fit: cover; display: block;">
                                </div>
                                <span class="nivel-badge" style="color: #fff; font-size: 0.65rem; text-transform: uppercase; letter-spacing: 0.5px;">
                                    <?= $item['nivel'] ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="detalle-info" style="margin-top: 10px;">
                    <strong>Referencia:</strong> <span>#<?= $ad['ad']['ref'] ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    let currentImgIndex = 0;
    const miniaturas = document.querySelectorAll('.miniaturas-derecha img');
    let autoPlayInterval;

    // Detectamos la sesión usando la estructura real de tu sistema ($_SESSION['data']['ID_user'])
    const usuarioLogeado = <?php echo json_encode(isset($_SESSION['data']['ID_user']) && !empty($_SESSION['data']['ID_user'])); ?>;

    function abrirImagen(src) {
        var lightbox = document.getElementById('lightbox');
        var lightboxImg = document.getElementById('lightbox-img');
        if (lightbox && lightboxImg) {
            lightboxImg.src = src;
            lightbox.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
    }

    function cerrarImagen() {
        var lightbox = document.getElementById('lightbox');
        if (lightbox) {
            lightbox.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    }

    function seleccionarImagen(elemento, resetTimer = false) {
        var imgPrincipal = document.getElementById('img-principal');
        if (imgPrincipal) {
            imgPrincipal.style.opacity = '0.3';
            
            setTimeout(() => {
                imgPrincipal.src = elemento.src;
                imgPrincipal.style.opacity = '1';
                
                miniaturas.forEach((img, idx) => {
                    img.style.border = "none";
                    img.style.opacity = "0.8";
                    img.style.transform = "scale(1)";
                    if(img === elemento) currentImgIndex = idx;
                });

                elemento.style.border = "2px solid #ffc107";
                elemento.style.opacity = "1";
                elemento.style.transform = "scale(1.05)";
            }, 250);

            if (resetTimer) {
                clearInterval(autoPlayInterval);
                iniciarAutoPlay();
            }
        }
    }

    function iniciarAutoPlay() {
        if (miniaturas.length <= 1) return;
        autoPlayInterval = setInterval(() => {
            currentImgIndex = (currentImgIndex + 1) % miniaturas.length;
            seleccionarImagen(miniaturas[currentImgIndex]);
        }, 5000);
    }

    function copiarAlPortapapeles() {
        var copyText = document.getElementById("linkPerfil");
        if (copyText) {
            copyText.select();
            navigator.clipboard.writeText(copyText.value).then(() => {
                alert("Enlace copiado al portapapeles");
            });
        }
    }

    function toggleServicios(btn) {
        var grid = document.getElementById('servicios-grid');
        if (!grid) return;
        
        var isExpanded = btn.getAttribute('aria-expanded') === 'true';
        
        if (isExpanded) {
            grid.style.maxHeight = "115px"; 
            btn.setAttribute('aria-expanded', 'false');
            btn.querySelector('span.btn-texto').textContent = 'Ver más';
            btn.querySelector('i').classList.replace('fa-chevron-up', 'fa-chevron-down');
            setTimeout(() => {
                if (btn.getAttribute('aria-expanded') === 'false') {
                    grid.classList.remove('servicios-expandido');
                }
            }, 400); 
        } else {
            grid.classList.add('servicios-expandido');
            grid.style.maxHeight = grid.scrollHeight + "px";
            btn.setAttribute('aria-expanded', 'true');
            btn.querySelector('span.btn-texto').textContent = 'Ver menos';
            btn.querySelector('i').classList.replace('fa-chevron-down', 'fa-chevron-up');
        }
    }

    // Unificación de tareas al cargar el DOM
    document.addEventListener('DOMContentLoaded', () => {
        // Inicialización del slider de miniaturas
        if (miniaturas.length > 0) {
            miniaturas[0].style.border = "2px solid #ffc107";
            miniaturas[0].style.opacity = "1";
            iniciarAutoPlay();
        }

        // Lógica del botón circular dinámico de volver
        const btnVolver = document.getElementById('btn-volver-dinamico');
        if (btnVolver) {
            btnVolver.addEventListener('click', function() {
                if (usuarioLogeado === true) {
                    window.location.href = 'mis-anuncios';
                } else {
                    window.location.href = 'masajistas-eroticos';
                }
            });
        }
    });
</script>
<script type="module" src="src/js/item.js"></script>