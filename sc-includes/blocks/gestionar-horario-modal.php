<?php
// SVGs sol y luna (mismos que gestionar_horario.php)
if (!isset($GLOBALS['sol'])) {
    $GLOBALS['sol'] = '<?xml version="1.0" encoding="UTF-8"?>
    <svg id="uuid-35a452b5-d528-4366-9dad-dfdc567d22a4" data-name="Capa 1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 38.74 38.03">
    <defs><style>.uuid-652aaa07-3685-42c1-856f-cfe5ef8c2f8a { fill: #fff; }</style></defs>
    <path class="uuid-652aaa07-3685-42c1-856f-cfe5ef8c2f8a" d="m31.79,24.07l6.49-3.8c.6-.35.62-1.2.04-1.58l-6.73-4.45c-.33-.22-.48-.61-.39-.99l1.56-6.59c.16-.66-.43-1.26-1.09-1.13l-6.83,1.38c-.38.08-.76-.09-.97-.41L19.95.43c-.37-.57-1.19-.57-1.56,0l-4.22,6.38c-.23.35-.66.5-1.06.38l-6.52-2.05c-.69-.22-1.36.4-1.19,1.11l1.73,7.18c.1.41-.09.83-.46,1.04L.48,17.86c-.64.35-.64,1.27,0,1.63l5.66,3.18c.34.19.52.57.47.95l-1.26,8.32c-.1.65.49,1.2,1.14,1.05l7.26-1.7c.39-.09.78.07,1,.41l3.78,5.9c.37.57,1.2.57,1.57,0l3.77-5.89c.22-.34.63-.5,1.01-.4l7.27,1.84c.69.18,1.32-.46,1.13-1.15l-1.9-6.88c-.11-.41.06-.84.43-1.05Zm-12.42,4.78c-5.43,0-9.83-4.4-9.83-9.83s4.4-9.83,9.83-9.83,9.83,4.4,9.83,9.83-4.4,9.83-9.83,9.83Z"/>
    <circle class="uuid-652aaa07-3685-42c1-856f-cfe5ef8c2f8a" cx="19.37" cy="19.02" r="7.6"/>
    </svg>';

    $GLOBALS['luna'] = '<?xml version="1.0" encoding="UTF-8"?>
    <svg id="uuid-1bee79ce-470d-437f-98e4-766498baed20" data-name="Capa 1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 38.22 40.32">
    <defs><style>.uuid-b8caf4e5-edf7-468d-b87f-21ac40c1e8c8 { fill: #fff; }</style></defs>
    <path class="uuid-b8caf4e5-edf7-468d-b87f-21ac40c1e8c8" d="m29.45,31.68c-8.88,0-16.09-7.2-16.09-16.09,0-7.04,4.53-13.01,10.82-15.19-1.3-.26-2.65-.4-4.03-.4C9.03,0,0,9.03,0,20.16s9.03,20.16,20.16,20.16c7.93,0,14.77-4.59,18.06-11.25-2.52,1.65-5.53,2.61-8.77,2.61Z"/>
    </svg>';
}
?>

<!-- ============================================================ -->
<!--   MODAL: GESTIONAR HORARIO                                   -->
<!--   Incluir con: loadBlock('gestionar-horario-modal');        -->
<!--   Abrir con:   window.abrirModalHorario()                    -->
<!-- ============================================================ -->

<style>
    /* ---- Estilos scoped al modal de horario ---- */
    #modal-gestionar-horario {
        border: none;
        border-radius: 12px;
        padding: 0;
        width: min(620px, 96vw);
        max-height: 90vh;
        overflow: hidden;
        box-shadow: 0 8px 40px rgba(0, 0, 0, 0.22);
        font-family: 'Poppins', sans-serif;
    }

    #modal-gestionar-horario::backdrop {
        background: rgba(0, 0, 0, 0.55);
        backdrop-filter: blur(2px);
    }

    .mgh-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 18px 24px 14px;
        border-bottom: 1px solid #eee;
        background: #fff;
        position: sticky;
        top: 0;
        z-index: 2;
    }

    .mgh-header h2 {
        margin: 0;
        font-size: 1.1rem;
        font-weight: 700;
        color: #1a1a1a;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .mgh-header h2 svg {
        width: 22px;
        height: 22px;
        flex-shrink: 0;
    }

    .mgh-btn-cerrar {
        background: none;
        border: none;
        cursor: pointer;
        color: #888;
        font-size: 1.6rem;
        line-height: 1;
        padding: 4px 6px;
        border-radius: 6px;
        transition: background 0.15s, color 0.15s;
    }

    .mgh-btn-cerrar:hover {
        background: #f3f3f3;
        color: #333;
    }

    .mgh-body {
        padding: 20px 24px;
        overflow-y: auto;
        max-height: calc(90vh - 140px);
    }

    /* Fila por día */
    .mgh-dia-horario {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 0;
        border-bottom: 1px dotted #dee2e6;
        flex-wrap: wrap;
    }

    .mgh-dia-horario:last-of-type {
        border-bottom: none;
    }

    .mgh-nombre-dia {
        width: 108px;
        flex-shrink: 0;
        font-weight: 600;
        font-size: 0.88rem;
        color: #444;
    }

    .mgh-btn-estado {
        flex-shrink: 0;
        border: none;
        border-radius: 6px;
        padding: 8px 14px;
        font-size: 0.8rem;
        font-weight: 700;
        cursor: pointer;
        min-width: 118px;
        transition: background 0.18s, color 0.18s;
    }

    .mgh-btn-estado.disponible {
        background: #f1a1cb;
        color: #6b003a;
    }

    .mgh-btn-estado.no-disponible {
        background: #de5962;
        color: #fff;
    }

    .mgh-btn-estado:hover {
        opacity: 0.88;
    }

    .mgh-horas {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }

    .mgh-horas.oculto {
        display: none !important;
    }

    .mgh-icono-hora {
        background: #3166cc;
        height: 34px;
        width: 44px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 4px 0 0 4px;
        flex-shrink: 0;
    }

    .mgh-icono-hora svg {
        width: 14px;
        height: 14px;
    }

    .mgh-input-hora {
        height: 34px;
        width: 88px;
        border: 1px solid #ccc;
        border-left: none;
        border-radius: 0 4px 4px 0;
        padding: 0 8px;
        font-size: 0.9rem;
        font-family: inherit;
        transition: border-color 0.2s;
    }

    .mgh-input-hora:focus {
        outline: none;
        border-color: #3166cc;
        box-shadow: 0 0 0 2px rgba(49, 102, 204, 0.18);
    }

    .mgh-input-hora:disabled {
        background: #f5f5f5;
        color: #aaa;
    }

    .mgh-separador-horas {
        font-size: 0.8rem;
        color: #999;
        padding: 0 2px;
    }

    /* Mensaje de error y estado */
    #mgh-error-msg {
        color: #dc3545;
        font-size: 0.82rem;
        margin-top: 10px;
        padding: 8px 12px;
        border-radius: 6px;
        background: #fff5f5;
        border: 1px solid #f5c6cb;
        display: none;
    }

    #mgh-error-msg.visible {
        display: block;
    }

    #mgh-estado-msg {
        font-size: 0.82rem;
        margin-top: 10px;
        padding: 8px 12px;
        border-radius: 6px;
        display: none;
    }

    #mgh-estado-msg.exito {
        display: block;
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    #mgh-estado-msg.error {
        display: block;
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    /* Footer del modal */
    .mgh-footer {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        padding: 14px 24px;
        border-top: 1px solid #eee;
        background: #fafafa;
        position: sticky;
        bottom: 0;
    }

    .mgh-btn-guardar {
        background: #3166cc;
        color: #fff;
        border: none;
        border-radius: 7px;
        padding: 9px 26px;
        font-size: 0.95rem;
        font-weight: 700;
        cursor: pointer;
        font-family: inherit;
        transition: background 0.18s, transform 0.1s;
    }

    .mgh-btn-guardar:hover {
        background: #254fa8;
    }

    .mgh-btn-guardar:active {
        transform: scale(0.97);
    }

    .mgh-btn-guardar:disabled {
        background: #9ab2de;
        cursor: not-allowed;
    }

    .mgh-btn-cancelar {
        background: none;
        color: #555;
        border: 1px solid #ccc;
        border-radius: 7px;
        padding: 9px 20px;
        font-size: 0.92rem;
        cursor: pointer;
        font-family: inherit;
        transition: background 0.15s;
    }

    .mgh-btn-cancelar:hover {
        background: #f0f0f0;
    }

    /* Responsive */
    @media (max-width: 480px) {
        .mgh-nombre-dia {
            width: 72px;
            font-size: 0.8rem;
        }

        .mgh-btn-estado {
            min-width: 96px;
            font-size: 0.75rem;
            padding: 7px 10px;
        }

        .mgh-input-hora {
            width: 74px;
        }

        .mgh-icono-hora {
            width: 36px;
        }
    }
</style>

<dialog id="modal-gestionar-horario" aria-labelledby="mgh-titulo" aria-modal="true">
    <!-- Cabecera -->
    <div class="mgh-header">
        <h2 id="mgh-titulo">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" fill="currentColor">
                <path d="M480-80q-83 0-156-31.5T197-197q-54-54-85.5-127T80-480q0-83 31.5-156T197-763q54-54 127-85.5T480-880q83 0 156 31.5T763-763q54 54 85.5 127T880-480q0 83-31.5 156T763-197q-54 54-127 85.5T480-80Zm0-80q134 0 227-93t93-227q0-134-93-227t-227-93q-134 0-227 93t-93 227q0 134 93 227t227 93Zm0-320Zm28 168-171-171 57-57 114 114 228-228 57 57-285 285Z" />
            </svg>
            Administrar Horario
        </h2>
        <button type="button" class="mgh-btn-cerrar" id="mgh-btn-cerrar" aria-label="Cerrar modal">×</button>
    </div>

    <!-- Cuerpo: días de la semana -->
    <div class="mgh-body">
        <?php
        $dias_modal = [
            'lunes'     => 'Lunes',
            'martes'    => 'Martes',
            'miercoles' => 'Miércoles',
            'jueves'    => 'Jueves',
            'viernes'   => 'Viernes',
            'sabado'    => 'Sábado',
            'domingo'   => 'Domingo',
        ];
        foreach ($dias_modal as $key => $nombre_dia):
        ?>
            <div class="mgh-dia-horario" id="mgh-horario-<?= $key ?>" data-dia="<?= $key ?>">
                <span class="mgh-nombre-dia"><?= $nombre_dia ?>:</span>
                <button type="button" class="mgh-btn-estado no-disponible" data-dia="<?= $key ?>">
                    No disponible
                </button>
                <div class="mgh-horas oculto">
                    <!-- Hora inicio -->
                    <div class="mgh-icono-hora" title="Hora de inicio">
                        <?php echo $GLOBALS['sol']; ?>
                    </div>
                    <input type="text"
                        class="mgh-input-hora"
                        data-tipo="inicio"
                        data-dia="<?= $key ?>"
                        value="09:00"
                        placeholder="HH:MM"
                        pattern="([01]?[0-9]|2[0-3]):[0-5][0-9]"
                        maxlength="5"
                        disabled
                        title="Hora de inicio (HH:MM)">
                    <span class="mgh-separador-horas">→</span>
                    <!-- Hora fin -->
                    <div class="mgh-icono-hora" title="Hora de fin">
                        <?php echo $GLOBALS['luna']; ?>
                    </div>
                    <input type="text"
                        class="mgh-input-hora"
                        data-tipo="fin"
                        data-dia="<?= $key ?>"
                        value="18:30"
                        placeholder="HH:MM"
                        pattern="([01]?[0-9]|2[0-3]):[0-5][0-9]"
                        maxlength="5"
                        disabled
                        title="Hora de fin (HH:MM)">
                </div>
            </div>
        <?php endforeach; ?>

        <div id="mgh-error-msg" role="alert"></div>
        <div id="mgh-estado-msg" role="status"></div>
    </div>

    <!-- Pie -->
    <div class="mgh-footer">
        <button type="button" class="mgh-btn-cancelar" id="mgh-btn-cancelar">Cancelar</button>
        <button type="button" class="mgh-btn-guardar" id="mgh-btn-guardar">Guardar Horario</button>
    </div>
</dialog>

<script>
    (function() {
        'use strict';

        const HORARIO_STORAGE_KEY = 'userPendingSchedule';
        const DIAS = ['lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado', 'domingo'];

        const dialog = document.getElementById('modal-gestionar-horario');
        const btnCerrar = document.getElementById('mgh-btn-cerrar');
        const btnCancelar = document.getElementById('mgh-btn-cancelar');
        const btnGuardar = document.getElementById('mgh-btn-guardar');
        const errorMsg = document.getElementById('mgh-error-msg');
        const estadoMsg = document.getElementById('mgh-estado-msg');

        /* ── Utilidades de mensajes ─────────────────────────── */
        function mostrarError(texto) {
            errorMsg.textContent = texto;
            errorMsg.className = 'visible';
            estadoMsg.className = '';
        }

        function mostrarExito(texto) {
            estadoMsg.textContent = texto;
            estadoMsg.className = 'exito';
            errorMsg.className = '';
        }

        function limpiarMensajes() {
            errorMsg.className = '';
            estadoMsg.className = '';
        }

        /* ── Toggle estado de un día ────────────────────────── */
        function toggleDia(boton) {
            const diaDiv = boton.closest('.mgh-dia-horario');
            const horasDiv = diaDiv.querySelector('.mgh-horas');
            const inputs = horasDiv.querySelectorAll('.mgh-input-hora');
            const esDisponible = boton.classList.contains('disponible');

            if (esDisponible) {
                boton.textContent = 'No disponible';
                boton.classList.replace('disponible', 'no-disponible');
                horasDiv.classList.add('oculto');
                inputs.forEach(i => i.disabled = true);
            } else {
                boton.textContent = 'Disponible';
                boton.classList.replace('no-disponible', 'disponible');
                horasDiv.classList.remove('oculto');
                inputs.forEach(i => i.disabled = false);
            }
            limpiarMensajes();
            btnGuardar.disabled = false;
        }

        /* ── Cargar estado desde localStorage (modo new) ────── */
        function cargarDesdeStorage() {
            const raw = localStorage.getItem(HORARIO_STORAGE_KEY);
            if (!raw) return;
            try {
                const schedule = JSON.parse(raw);
                DIAS.forEach(key => {
                    const diaDiv = dialog.querySelector('#mgh-horario-' + key);
                    if (!diaDiv) return;
                    const boton = diaDiv.querySelector('.mgh-btn-estado');
                    const horasDiv = diaDiv.querySelector('.mgh-horas');
                    const inputs = horasDiv.querySelectorAll('.mgh-input-hora');
                    const info = schedule[key];

                    if (info && info.disponible) {
                        boton.textContent = 'Disponible';
                        boton.classList.replace('no-disponible', 'disponible');
                        horasDiv.classList.remove('oculto');
                        inputs.forEach(i => i.disabled = false);
                        const inicioInput = horasDiv.querySelector('[data-tipo="inicio"]');
                        const finInput = horasDiv.querySelector('[data-tipo="fin"]');
                        if (inicioInput) inicioInput.value = info.inicio || '09:00';
                        if (finInput) finInput.value = info.fin || '18:30';
                    } else {
                        boton.textContent = 'No disponible';
                        boton.classList.replace('disponible', 'no-disponible');
                        horasDiv.classList.add('oculto');
                        inputs.forEach(i => i.disabled = true);
                    }
                });
            } catch (e) {
                console.error('Error al leer localStorage en modal horario:', e);
            }
        }

        /* ── Cargar estado desde los <select> del form edit ─── */
        function cargarDesdeFormEdit() {
            const form = document.getElementById('new_item_post');
            if (!form) return;

            DIAS.forEach(key => {
                const diaDiv = dialog.querySelector('#mgh-horario-' + key);
                if (!diaDiv) return;

                // El formulario de edit.php tiene:
                //   name="horario_dia[lunes][activo]" (checkbox o valor oculto, según estado)
                //   name="horario_dia[lunes][inicio]" (select)
                //   name="horario_dia[lunes][fin]"    (select)
                const selectInicio = form.querySelector(`select[name="horario_dia[${key}][inicio]"]`);
                const selectFin = form.querySelector(`select[name="horario_dia[${key}][fin]"]`);
                const btnEstado = form.querySelector(`.btn-dia-estado[data-dia="${key}"]`);

                const boton = diaDiv.querySelector('.mgh-btn-estado');
                const horasDiv = diaDiv.querySelector('.mgh-horas');
                const inputs = horasDiv.querySelectorAll('.mgh-input-hora');
                const inicioInput = horasDiv.querySelector('[data-tipo="inicio"]');
                const finInput = horasDiv.querySelector('[data-tipo="fin"]');

                const estaDisponible = btnEstado && btnEstado.classList.contains('disponible');

                if (estaDisponible) {
                    boton.textContent = 'Disponible';
                    boton.classList.replace('no-disponible', 'disponible');
                    horasDiv.classList.remove('oculto');
                    inputs.forEach(i => i.disabled = false);
                } else {
                    boton.textContent = 'No disponible';
                    boton.classList.replace('disponible', 'no-disponible');
                    horasDiv.classList.add('oculto');
                    inputs.forEach(i => i.disabled = true);
                }

                if (inicioInput && selectInicio) inicioInput.value = selectInicio.value || '09:00';
                if (finInput && selectFin) finInput.value = selectFin.value || '18:30';
            });
        }

        /* ── Guardar: vuelca los datos al destino correcto ───── */
        function guardarHorario(modoEdit) {
            limpiarMensajes();

            const diasDisponibles = dialog.querySelectorAll('.mgh-btn-estado.disponible');
            if (diasDisponibles.length === 0) {
                mostrarError('Debes marcar al menos un día como disponible.');
                return;
            }

            // Validar horas
            let errorEncontrado = false;
            const scheduleData = {};

            DIAS.forEach(key => {
                const diaDiv = dialog.querySelector('#mgh-horario-' + key);
                const boton = diaDiv.querySelector('.mgh-btn-estado');
                const horasDiv = diaDiv.querySelector('.mgh-horas');
                const inicioInput = horasDiv.querySelector('[data-tipo="inicio"]');
                const finInput = horasDiv.querySelector('[data-tipo="fin"]');

                if (boton.classList.contains('disponible')) {
                    const inicio = inicioInput ? inicioInput.value.trim() : '';
                    const fin = finInput ? finInput.value.trim() : '';
                    const reHora = /^([01]?\d|2[0-3]):[0-5]\d$/;

                    if (!reHora.test(inicio) || !reHora.test(fin)) {
                        mostrarError(`Formato de hora inválido en ${key.charAt(0).toUpperCase() + key.slice(1)} (usa HH:MM).`);
                        errorEncontrado = true;
                        return;
                    }
                    if (fin <= inicio) {
                        mostrarError(`La hora de fin debe ser mayor que la de inicio en ${key.charAt(0).toUpperCase() + key.slice(1)}.`);
                        errorEncontrado = true;
                        return;
                    }
                    scheduleData[key] = {
                        disponible: true,
                        inicio,
                        fin
                    };
                } else {
                    scheduleData[key] = {
                        disponible: false
                    };
                }
            });

            if (errorEncontrado) return;

            if (modoEdit) {
                // ── Modo EDIT: actualizar los selects/botones del formulario ──
                const form = document.getElementById('new_item_post');
                if (!form) {
                    mostrarError('No se encontró el formulario de edición.');
                    return;
                }

                DIAS.forEach(key => {
                    const data = scheduleData[key];
                    const btnEstado = form.querySelector(`.btn-dia-estado[data-dia="${key}"]`);
                    const hiddenActivo = form.querySelector(`#horario_dia_${key}_activo`);
                    const horasDivForm = btnEstado ? btnEstado.closest('.dia-horario')?.querySelector('.horas-dia') : null;
                    const selectInicio = form.querySelector(`select[name="horario_dia[${key}][inicio]"]`);
                    const selectFin = form.querySelector(`select[name="horario_dia[${key}][fin]"]`);
                    const inputsForm = horasDivForm ? horasDivForm.querySelectorAll('select') : [];

                    if (!btnEstado) return;

                    if (data.disponible) {
                        btnEstado.textContent = 'Disponible';
                        btnEstado.classList.replace('no-disponible', 'disponible');
                        if (horasDivForm) horasDivForm.classList.remove('oculto');
                        inputsForm.forEach(s => s.disabled = false);
                        if (hiddenActivo) hiddenActivo.value = '1';
                        if (selectInicio) selectInicio.value = data.inicio;
                        if (selectFin) selectFin.value = data.fin;
                        // Si la opción exacta no existe en el select, seleccionamos la más cercana
                        [selectInicio, selectFin].forEach((sel, idx) => {
                            if (!sel) return;
                            const val = idx === 0 ? data.inicio : data.fin;
                            if (sel.value !== val) {
                                let best = null;
                                Array.from(sel.options).forEach(opt => {
                                    if (!best || Math.abs(opt.value.localeCompare(val)) < Math.abs(best.localeCompare(val))) {
                                        best = opt.value;
                                    }
                                });
                                if (best) sel.value = best;
                            }
                        });
                    } else {
                        btnEstado.textContent = 'No disponible';
                        btnEstado.classList.replace('disponible', 'no-disponible');
                        if (horasDivForm) horasDivForm.classList.add('oculto');
                        inputsForm.forEach(s => s.disabled = true);
                        if (hiddenActivo) hiddenActivo.value = '0';
                    }
                });

                mostrarExito('¡Horario actualizado correctamente!');
                btnGuardar.disabled = true;
                setTimeout(() => cerrarModal(), 1200);

            } else {
                // ── Modo NEW: guardar en localStorage ──
                try {
                    localStorage.setItem(HORARIO_STORAGE_KEY, JSON.stringify(scheduleData));
                    mostrarExito('¡Horario guardado! Cerrando…');
                    btnGuardar.disabled = true;

                    // Notificar a newPost.js si tiene el callback
                    if (typeof window.horarioActualizado === 'function') {
                        window.horarioActualizado();
                    }
                    setTimeout(() => cerrarModal(), 1100);
                } catch (e) {
                    console.error('Error al guardar en localStorage:', e);
                    mostrarError('No se pudo guardar el horario. Verifica los permisos del navegador.');
                }
            }
        }

        /* ── Abrir / Cerrar ─────────────────────────────────── */
        function abrirModal(modoEdit) {
            limpiarMensajes();
            btnGuardar.disabled = false;

            // Resetear todos los días a "no disponible" antes de cargar
            DIAS.forEach(key => {
                const diaDiv = dialog.querySelector('#mgh-horario-' + key);
                if (!diaDiv) return;
                const boton = diaDiv.querySelector('.mgh-btn-estado');
                const horasDiv = diaDiv.querySelector('.mgh-horas');
                const inputs = horasDiv.querySelectorAll('.mgh-input-hora');
                boton.textContent = 'No disponible';
                boton.className = 'mgh-btn-estado no-disponible';
                horasDiv.classList.add('oculto');
                inputs.forEach(i => {
                    i.disabled = true;
                });
            });

            if (modoEdit) {
                cargarDesdeFormEdit();
            } else {
                cargarDesdeStorage();
            }

            // Configurar el botón de guardar para el modo correcto
            btnGuardar.onclick = () => guardarHorario(modoEdit);

            dialog.showModal();
        }

        function cerrarModal() {
            dialog.close();
        }

        /* ── Listeners internos del modal ───────────────────── */
        dialog.querySelectorAll('.mgh-btn-estado').forEach(btn => {
            btn.addEventListener('click', () => toggleDia(btn));
        });

        btnCerrar.addEventListener('click', cerrarModal);
        btnCancelar.addEventListener('click', cerrarModal);

        // Cerrar al hacer clic en el backdrop
        dialog.addEventListener('click', e => {
            if (e.target === dialog) cerrarModal();
        });

        // Cerrar con Escape (ya lo hace el browser, pero limpiamos mensajes)
        dialog.addEventListener('cancel', () => limpiarMensajes());

        /* ── API pública ────────────────────────────────────── */
        // Llamar con modoEdit=true desde newPost.js en modo 'edit'
        // Llamar con modoEdit=false (o sin argumento) en modo 'new'
        window.abrirModalHorario = function(modoEdit) {
            abrirModal(!!modoEdit);
        };

    })();
</script>