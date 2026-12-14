<?php

use Dompdf\FrameDecorator\Image;

check_login();

$DATAJSON = array();
$DATAJSON['max_photos'] = getConfParam('MAX_PHOTOS_AD');
$DATAJSON['edit'] = 1;

if (!User::checkEdits() && !DEBUG) {
	echo "<script>window.location.href = '" . $urlfriendly['url.my_items'] . "?editlimit'</script>";
	exit;
}

$en_revision = false;

if (isset($_GET['i'])) {

	$check = selectSQL("sc_ad", $w = array('ID_ad' => $_GET['i'], 'ID_user' => $_SESSION['data']['ID_user'], 'active' => 1));

	if (count($check) != 0) {

		$ad = getDataAd($check[0]['ID_ad']);

		$error_insert = false;

		if (isset($_POST['tit'])) {

			$datos_ad = array();

			$datos_ad['ad_type']    = $_POST['ad_type'];
			$datos_ad['title']      = trim($_POST['tit']);
			$datos_ad['title_seo']  = toAscii($datos_ad['title']);
			$datos_ad['texto']      = htmlspecialchars(trim($_POST['text']), ENT_QUOTES, 'UTF-8');
			$datos_ad['name']       = isset($_POST['name']) ? formatName($_POST['name']) : '';
			$datos_ad['phone']      = isset($_POST['phone']) ? trim($_POST['phone']) : '';
			$datos_ad['whatsapp']   = isset($_POST['whatsapp']) ? (int)$_POST['whatsapp'] : 0;
			$datos_ad['seller_type'] = isset($_POST['seller_type']) ? $_POST['seller_type'] : 0;
			$datos_ad['price']      = isset($_POST['precio']) && is_numeric($_POST['precio']) ? $_POST['precio'] : 0;

			// Campos de categoría (coches, inmuebles)
			$datos_ad['mileage']  = isset($_POST['km_car']) ? $_POST['km_car'] : null;
			$datos_ad['fuel']     = isset($_POST['fuel_car']) ? $_POST['fuel_car'] : null;
			$datos_ad['date_car'] = isset($_POST['date_car']) ? $_POST['date_car'] : null;
			$datos_ad['area']     = isset($_POST['area']) ? $_POST['area'] : null;
			$datos_ad['room']     = isset($_POST['room']) ? $_POST['room'] : null;
			$datos_ad['broom']    = isset($_POST['bathroom']) ? $_POST['bathroom'] : null;

			// Salidas
			$datos_ad['out'] = isset($_POST['out']) ? (int)$_POST['out'] : 0;

			// Servicios -> JSON
			$lista_servicios = [];
			if (isset($_POST['servicios']) && is_array($_POST['servicios'])) {
				$lista_servicios = array_filter($_POST['servicios'], 'strlen');
			}
			$datos_ad['servicios'] = json_encode(array_values($lista_servicios));

			// Horario semanal -> JSON
			$horario_completo = [];
			$dias_semana = ['lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado', 'domingo'];
			if (isset($_POST['horario_dia']) && is_array($_POST['horario_dia'])) {
				$formato_hora = '/^([01]\d|2[0-3]):([0-5]\d)$/';
				foreach ($dias_semana as $dia) {
					if (isset($_POST['horario_dia'][$dia])) {
						$dia_data = $_POST['horario_dia'][$dia];
						$activo   = isset($dia_data['activo']) && $dia_data['activo'] == '1';
						$inicio   = (isset($dia_data['inicio']) && preg_match($formato_hora, $dia_data['inicio'])) ? $dia_data['inicio'] : '09:00';
						$fin      = (isset($dia_data['fin'])    && preg_match($formato_hora, $dia_data['fin']))    ? $dia_data['fin']    : '18:00';
						$horario_completo[$dia] = ['activo' => $activo ? 1 : 0, 'inicio' => $inicio, 'fin' => $fin];
					} else {
						$horario_completo[$dia] = ['activo' => 0, 'inicio' => '09:00', 'fin' => '18:00'];
					}
				}
			} else {
				foreach ($dias_semana as $dia) {
					$horario_completo[$dia] = ['activo' => 0, 'inicio' => '09:00', 'fin' => '18:00'];
				}
			}
			$datos_ad['horario'] = json_encode($horario_completo);

			// Idiomas -> JSON
			$lista_idiomas = [];
			$i_lang = 1;
			while (isset($_POST['idioma_' . $i_lang])) {
				$idioma_code = trim($_POST['idioma_' . $i_lang]);
				if (!empty($idioma_code)) {
					$nivel = isset($_POST['nivel_idioma_' . $i_lang]) && !empty($_POST['nivel_idioma_' . $i_lang]) ? trim($_POST['nivel_idioma_' . $i_lang]) : 'basico';
					$lista_idiomas[] = ['idioma' => $idioma_code, 'nivel' => $nivel];
				}
				$i_lang++;
				if ($i_lang > 5) break;
			}
			$datos_ad['idiomas'] = json_encode($lista_idiomas);

			// Rotar imágenes
			if (isset($_POST['photo_name']) && is_array($_POST['photo_name']) && isset($_POST['optImgage']) && is_array($_POST['optImgage'])) {
				foreach ($_POST['photo_name'] as $photo_index => $name) {
					if (isset($_POST['optImgage'][$photo_index]['rotation'])) {
						$rotation_value = (int)$_POST['optImgage'][$photo_index]['rotation'];
						if ($rotation_value != 0) {
							Images::rotateImage($name, $rotation_value);
							if (getConfParam('REVIEW_ITEM') == 1) {
								$datos_ad['review']    = 2;
								$datos_ad['date_edit'] = time();
								$datos_ad['trash']     = 0;
								$datos_ad['motivo']    = null;
							}
						}
					}
				}
			}

			// Validación
			$validation_ok = (
				!empty($datos_ad['ad_type'])     && $datos_ad['ad_type'] != 0 &&
				!empty($datos_ad['seller_type']) && $datos_ad['seller_type'] != 0 &&
				!empty($datos_ad['title']) &&
				!empty($datos_ad['texto']) &&
				!empty($datos_ad['name']) &&
				!empty($datos_ad['phone'])
			);

			if ($validation_ok) {

				if (!isset($datos_ad['review'])) {
					$datos_ad['review'] = 0;
				}

				// Nuevas fotos
				if (isset($_FILES['userImage']) && !empty($_FILES['userImage']['name'][0])) {
					if (getConfParam('REVIEW_ITEM') == 1) {
						$datos_ad['review']    = 2;
						$datos_ad['date_edit'] = time();
						$datos_ad['trash']     = 0;
						$datos_ad['motivo']    = null;
					}
					$tot = count($_FILES['userImage']['name']);
					for ($i = 0; $i < $tot; $i++) {
						if ($_FILES['userImage']['error'][$i] == UPLOAD_ERR_OK) {
							$resultado = uploadImage($_FILES['userImage'], IMG_ADS, $i, true);
							if ($resultado !== false) {
								$current_images_count = selectSQL("sc_images", ['ID_ad' => $ad['ad']['ID_ad']], '', 'COUNT(*) as count')[0]['count'] ?? 0;
								insertSQL("sc_images", array(
									'ID_ad'       => $ad['ad']['ID_ad'],
									'name_image'  => $resultado,
									'date_upload' => time(),
									'position'    => $current_images_count + $i,
									'status'      => 1
								));
							}
						}
					}
				}




				// Imágenes a borrar
				if (isset($_POST['deleted_images']) && is_array($_POST['deleted_images'])) {
					foreach ($_POST['deleted_images'] as $image_name_to_delete) {
						$img_data = selectSQL("sc_images", ['ID_ad' => $ad['ad']['ID_ad'], 'name_image' => $image_name_to_delete]);
						if ($img_data && count($img_data) > 0) {
							Images::deleteImage($img_data[0]['ID_image']);
						}
					}
				}

				// Reordenar fotos existentes
				if (isset($_POST['photo_name']) && is_array($_POST['photo_name'])) {
					foreach ($_POST['photo_name'] as $photo_index => $name) {
						Images::setImage($name, $ad['ad']['ID_ad']);
						updateSQL("sc_images", array('position' => $photo_index), array('name_image' => $name, 'ID_ad' => $ad['ad']['ID_ad']));
					}
				}

				if (getConfParam('REVIEW_ITEM') == 1 && Images::checkImageChanges($ad['ad']['ID_ad'])) {
					$datos_ad['review']    = 2;
					$datos_ad['date_edit'] = time();
					$datos_ad['trash']     = 0;
					$datos_ad['motivo']    = null;
				}

				$insert = updateSQL("sc_ad", $datos_ad, $w = array('ID_ad' => $ad['ad']['ID_ad']));

				if ($insert) {
					if (isset($datos_ad['review']) && $datos_ad['review'] != 0) {
						$en_revision = true;
					} else {
						echo '<script type="text/javascript">location.href = "' . $urlfriendly['url.my_items'] . '?edit";</script>';
					}
				} else {
					$error_insert = true;
				}
			} else {
				$error_insert = true;
			}
		}

		$ad = getDataAd($check[0]['ID_ad'], false);

		// Decodificar JSON
		$ad_servicios = isset($ad['ad']['servicios']) ? json_decode($ad['ad']['servicios'], true) : [];
		if (!is_array($ad_servicios)) $ad_servicios = [];

		$ad_horario = isset($ad['ad']['horario']) ? json_decode($ad['ad']['horario'], true) : [];
		if (!is_array($ad_horario)) $ad_horario = [];

		$ad_idiomas = isset($ad['ad']['idiomas']) ? json_decode($ad['ad']['idiomas'], true) : [];
		if (!is_array($ad_idiomas)) $ad_idiomas = [];
?>

		<div class="col_single formularioEditNew">

			<h1><?= $language['edit.title_h1'] ?? 'Editar Anuncio' ?></h1>

			<?php if ($en_revision): ?>
				<div class="info_post">
					<span class="title_one">¡Tu anuncio ha sido enviado a revisión!</span>
					<span class="title_two">Revisaremos tu anuncio en un plazo de 24 horas. No trabajamos fines de semana ni festivos.</span>
					<a href="<?= $urlfriendly['url.my_items'] ?>" class="post_again">Mis Anuncios</a>
				</div>
			<?php else: ?>

				<?php if ($error_insert): ?>
					<div class="error_msg" style="display: block; border: 1px solid red; padding: 10px; margin-bottom: 15px; background-color: #ffebeb;">
						<strong>Error:</strong> No se pudo guardar el anuncio. Revisa los campos marcados.
					</div>
				<?php endif; ?>

				<form id="new_item_post" class="formulario-multi-etapa" method="post" action="<?= htmlspecialchars($_SERVER['REQUEST_URI']); ?>" enctype="multipart/form-data">

					<?php /* Campos ocultos del anuncio */ ?>
					<input type="hidden" name="category" value="<?= htmlspecialchars($ad['ad']['ID_cat'] ?? ''); ?>">
					<input type="hidden" name="ad_type" value="<?= htmlspecialchars($ad['ad']['ad_type'] ?? '1'); ?>">
					<input type="hidden" name="seller_type" value="<?= htmlspecialchars($ad['ad']['seller_type'] ?? ''); ?>">
					<input type="hidden" name="imagesEdited" id="imageEdited" value="0">
					<div id="deleted-images-container"></div>

					<!-- ======================= ETAPA 1: DATOS DEL PERFIL ======================= -->
					<div id="etapa-perfil" class="etapa activa">
						<div class="divisor-anuncio-principal">

							<div class="imagen-anuncio etapa-perfil-imagen">
								<img src="<?php echo getConfParam('SITE_URL') ?>src/photos/20250412/form-imagen.jpg" alt="">
							</div>

							<div class="divisor-anuncio">
								<div class="titulo-etapa-anuncio-div">
									<p class="numero-etapa">1</p>
									<h2 class="titulo-etapa">Perfil</h2>
								</div>

								<fieldset class="frm-seccion">

									<div class="frm-grupo">
										<label for="edit_nombre" class="frm-etiqueta">Nombre del perfil *</label>
										<input type="text" name="name" id="edit_nombre" class="frm-campo" required maxlength="50" value="<?= htmlspecialchars($ad['ad']['name'] ?? ''); ?>">
										<div class="error-msg oculto" id="error-nombre">El nombre es obligatorio.</div>
									</div>

									<div class="frm-grupo">
										<label for="edit_provincia" class="frm-etiqueta">Dónde se motrará tu anuncio:</label>

										<div class="custom-select-wrapper" id="custom-edit-provincia-wrapper">
											<button type="button" class="frm-campo custom-select-trigger" aria-haspopup="listbox" aria-expanded="false" data-select-id="edit_provincia">
												<span class="custom-select-value">
													<?php
													$prov_sel = selectSQL("sc_region", ['ID_region' => $ad['ad']['ID_region'] ?? 0]);
													echo $prov_sel ? htmlspecialchars($prov_sel[0]['name']) : '+ Selecciona una provincia';
													?>
												</span>
												<span class="custom-select-arrow">▾</span>
											</button>
											<div class="custom-select-dropdown" role="listbox" hidden>
												<div class="custom-select-header">
													<input type="search" class="custom-select-search" aria-label="Buscar provincia">
													<button type="button" class="custom-select-close" aria-label="Cerrar selector">×</button>
												</div>
												<ul class="custom-select-options"></ul>
											</div>
										</div>

										<select name="region" id="edit_provincia" class="frm-select visually-hidden" required>
											<option value="">+ Selecciona una provincia</option>
											<?php
											$provincias = selectSQL("sc_region", [], "name ASC");
											foreach ($provincias as $prov) {
												$selected = ($prov['ID_region'] == ($ad['ad']['ID_region'] ?? '')) ? 'selected' : '';
												echo '<option value="' . $prov['ID_region'] . '" ' . $selected . '>' . htmlspecialchars($prov['name']) . '</option>';
											}
											?>
										</select>
										<div class="error-msg oculto" id="error-provincia">Debes seleccionar una provincia.</div>
									</div>
								</fieldset>

								<fieldset class="frm-seccion">

									<div>
										<label for="edit_tit" class="frm-etiqueta">Título del Anuncio *</label>
										<input type="text" name="tit" id="edit_tit" class="frm-campo" required minlength="10" maxlength="50" value="<?= htmlspecialchars(stripslashes($ad['ad']['title'] ?? '')); ?>">
										<div class="flex-mensajes-error">
											<div class="contador-caracteres">Caracteres: <span id="cont-titulo">0</span> (mín. 10 / máx. 50)</div>
											<div class="error-msg oculto" id="error-titulo">El título es obligatorio (entre 10 y 50 caracteres).</div>
										</div>
									</div>

									<div class="frm-grupo">
										<label for="edit_text" class="frm-etiqueta">Descripción *</label>
										<label for="edit_text" class="frm-etiqueta">Acerca de mí *</label>
										<textarea name="text" id="edit_text" class="frm-campo frm-textarea" rows="6" required minlength="100" maxlength="300"><?= htmlspecialchars(stripslashes($ad['ad']['texto'] ?? '')); ?></textarea>
										<div class="flex-mensajes-error">
											<div class="contador-caracteres">Caracteres: <span id="cont-desc">0</span> (mín. 100 / máx. 300)</div>
											<div class="error-msg oculto" id="error-descripcion">La descripción es obligatoria (entre 100 y 300 caracteres).</div>
										</div>
									</div>

									<div class="frm-grupo">
										<label class="frm-etiqueta">Servicios *</label>
										<p>Selecciona de 1 hasta 12 servicios.</p>
										<div class="grupo-checkboxes" id="servicios-container">
											<?php
											$db_all_services = selectSQL("sc_services", array(), "ord ASC");
											if ($db_all_services && count($db_all_services) > 0) {
												foreach ($db_all_services as $db_servicio) {
													$valor_servicio  = $db_servicio['value'];
													$nombre_servicio = $db_servicio['name'];
													$id_categoria    = $db_servicio['category'];
													$checked = in_array($valor_servicio, $ad_servicios) ? 'checked' : '';
													echo '<label class="frm-checkbox sc_services" data-value="' . htmlspecialchars($id_categoria) . '">';
													echo    '<input type="checkbox" name="servicios[]" value="' . htmlspecialchars($valor_servicio) . '" ' . $checked . '>';
													echo    ' ' . htmlspecialchars($nombre_servicio);
													echo '</label>';
												}
											} else {
												echo '<p>No hay servicios disponibles.</p>';
											}
											?>
										</div>
										<div class="error-msg oculto" id="error-servicios">Debes seleccionar al menos un servicio.</div>
									</div>

								</fieldset>

								<div class="navegacion-etapa">
									<span></span>
									<button type="button" class="frm-boton btn-siguiente">Siguiente</button>
								</div>

								<div class="progresos-etapa">
									<div class="numero-etapa-progreso etapa-actual-progreso">
										<p>1</p>
									</div>
									<div class="linea-etapa-progreso"></div>
									<div class="numero-etapa-progreso">
										<p>2</p>
									</div>
									<div class="linea-etapa-progreso"></div>
									<div class="numero-etapa-progreso">
										<p>3</p>
									</div>
								</div>
							</div>
						</div>
					</div>

					<!-- ======================= ETAPA 2: DETALLES ======================= -->
					<div id="etapa-anuncio" class="etapa oculto">
						<div class="divisor-anuncio-principal">
							<div class="imagen-anuncio etapa-anuncio-imagen">
								<img src="<?php echo getConfParam('SITE_URL') ?>src/photos/20250412/form-imagen.jpg" alt="">
							</div>
							<div class="divisor-anuncio">

								<div class="titulo-etapa-anuncio-div">
									<p class="numero-etapa">2</p>
									<h2 class="titulo-etapa">Detalles</h2>
								</div>

								<!-- FOTOS -->
								<div class="frm-grupo">
									<label class="frm-etiqueta">Fotos del anuncio (Máx: <?= htmlspecialchars($DATAJSON['max_photos'] ?? 3) ?>)</label>
									<div class="photos-container m-auto">
										<div class="title_photos_list" id="title_photos_list">¡Sube o modifica las fotos de tu anuncio!</div>
									</div>
									<div class="error_msg" id="error_photo" style="display:none;">Sube al menos una foto.</div>
									<div class="photos_list sortable">
										<?php
										$current_photos = isset($ad['images']) && is_array($ad['images']) ? count($ad['images']) : 0;
										if ($current_photos > 0 && isset($ad['images'][0]['position'])) {
											usort($ad['images'], function ($a, $b) {
												return ($a['position'] ?? 99) <=> ($b['position'] ?? 99);
											});
										}
										$max_photos       = $DATAJSON['max_photos'];
										$upload_slots     = $max_photos - $current_photos;
										$photo_id_counter = 1;

										if ($current_photos > 0) {
											foreach ($ad['images'] as $img) {
												$image_url = getConfParam('SITE_URL') . ltrim(IMG_ADS, '/') . $img['name_image'];
										?>
												<div class="photo_box" data-photo-id="<?= $photo_id_counter ?>">
													<div id="photo_container-<?= $photo_id_counter; ?>" class="photo_list">
														<div class="removeImg" title="Marcar para eliminar" onclick="markImageForDeletion(this, '<?= htmlspecialchars($img['name_image']) ?>')"><i class="fa fa-times" aria-hidden="true"></i></div>
														<a href="javascript:void(0);" class="edit-photo-icon" onclick="editImage(<?= $photo_id_counter ?>)">
															<svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px">
																<path d="M200-120q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h357l-80 80H200v560h560v-278l80-80v358q0 33-23.5 56.5T760-120H200Zm280-360ZM360-360v-170l367-367q12-12 27-18t30-6q16 0 30.5 6t26.5 18l56 57q11 12 17 26.5t6 29.5q0 15-5.5 29.5T897-728L530-360H360Zm481-424-56-56 56 56ZM440-440h56l232-232-28-28-29-28-231 231v57Zm260-260-29-28 29 28 28 28-28-28Z"></path>
															</svg>
														</a>
														<span class="helper"></span>
														<img class="<?= getImgOrientation($img['name_image']) ?>" src="<?= $image_url ?>" alt="Foto <?= $photo_id_counter ?>" />
														<input type="hidden" name="photo_name[]" value="<?= htmlspecialchars($img['name_image']); ?>">
														<input type="hidden" name="optImgage[<?= $photo_id_counter - 1 ?>][rotation]" id="rotation-<?= $photo_id_counter; ?>" value="0">
													</div>
													<div class="photos_options">
														<?php if ($photo_id_counter - 1 >= 1): ?>
															<a href="javascript:void(0);" onclick="transferPhoto(<?= $photo_id_counter ?>,<?= $photo_id_counter - 1 ?>)">
																<svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#e8eaed">
																	<path d="m313-440 224 224-57 56-320-320 320-320 57 56-224 224h487v80H313Z" />
																</svg>
															</a>
														<?php endif; ?>
														<a href="javascript:void(0);" onclick="rotateRight(<?= $photo_id_counter ?>)">
															<svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px">
																<path d="M522-80v-82q34-5 66.5-18t61.5-34l56 58q-42 32-88 51.5T522-80Zm-80 0Q304-98 213-199.5T122-438q0-75 28.5-140.5t77-114q48.5-48.5 114-77T482-798h6l-62-62 56-58 160 160-160 160-56-56 64-64h-8q-117 0-198.5 81.5T202-438q0 104 68 182.5T442-162v82Zm322-134-58-56q21-29 34-61.5t18-66.5h82q-5 50-24.5 96T764-214Zm76-264h-82q-5-34-18-66.5T706-606l58-56q32 39 51 86t25 98Z" />
															</svg>
														</a>
														<?php if ($photo_id_counter + 1 <= $max_photos): ?>
															<a href="javascript:void(0);" onclick="transferPhoto(<?= $photo_id_counter ?>,<?= $photo_id_counter + 1 ?>)">
																<svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#e8eaed">
																	<path d="M647-440H160v-80h487L423-744l57-56 320 320-320 320-57-56 224-224Z" />
																</svg>
															</a>
														<?php endif; ?>
													</div>
												</div>
											<?php
												$photo_id_counter++;
											}
										}

										for ($i = 0; $i < $upload_slots; $i++) {
											$current_slot_id = $photo_id_counter + $i;
											?>
											<div class="photo_box empty_slot" data-photo-id="<?= $current_slot_id ?>">
												<div id="photo_container-<?= $current_slot_id; ?>" class="photo_list free">
													<input name="userImage[]" id="photo-<?= $current_slot_id; ?>" type="file" class="photoFile" accept="image/jpeg, image/png" onchange="previewImage(this, <?= $current_slot_id ?>)" />
													<div class="upload-placeholder">
														<i class="fa fa-plus-circle" style="font-size: 24px; color: #ccc;"></i><br>Añadir Foto
													</div>
													<img src="#" alt="Previsualización" class="img-preview" style="display:none; max-width:100%; max-height:100%; position:absolute; top:0; left:0;" />
												</div>
												<div class="photos_options" style="visibility: hidden;"></div>
											</div>
										<?php } ?>
									</div>
									<div class="error_msg" id="error_photos"></div>
								</div>

								<!-- HORARIO -->
								<div class="frm-grupo" style="display: flex; flex-direction: column;">
									<label class="frm-etiqueta" id="btn-mostrar-horario" style="margin-bottom: 4px;">Administrar horario*</label>
									<div class="ayuda-texto oculto" id="ayuda-horario">Marca los días que estás disponible y selecciona tu horario.</div>

									<div class="horario-semanal oculto" id="contenedor-horario">
										<?php
										$dias_es = ['lunes' => 'Lunes', 'martes' => 'Martes', 'miercoles' => 'Miércoles', 'jueves' => 'Jueves', 'viernes' => 'Viernes', 'sabado' => 'Sábado', 'domingo' => 'Domingo'];
										foreach ($dias_es as $key => $nombre_dia) {
											$dia_actual_data = $ad_horario[$key] ?? ['activo' => 0, 'inicio' => '09:00', 'fin' => '18:00'];
											$activo = $dia_actual_data['activo'] == 1;
											$inicio = $dia_actual_data['inicio'];
											$fin    = $dia_actual_data['fin'];
										?>
											<div class="dia-horario" id="horario-<?= $key ?>" data-dia="<?= $key ?>">
												<span class="nombre-dia"><?= $nombre_dia ?>:</span>
												<button type="button" class="btn-dia-estado <?= $activo ? 'disponible' : 'no-disponible' ?>" data-dia="<?= $key ?>"><?= $activo ? 'Disponible' : 'No disponible' ?></button>
												<input type="hidden" id="horario_dia_<?= $key ?>_activo" name="horario_dia[<?= $key ?>][activo]" value="<?= $activo ? 1 : 0 ?>">
												<div class="horas-dia <?= $activo ? '' : 'oculto' ?>">
													<div class="inputhorahorario">
														<label class="iconohorario"><?php echo $GLOBALS['sol']; ?></label>
														<select name="horario_dia[<?= $key ?>][inicio]" class="frm-campo frm-select corto" <?= $activo ? '' : 'disabled' ?>>
															<?php for ($h = 0; $h < 24; $h++) {
																$hora = sprintf('%02d', $h);
																$h00 = $hora . ':00';
																$h30 = $hora . ':30';
																echo "<option value='$h00'" . ($h00 == $inicio ? ' selected' : '') . ">$h00</option>";
																echo "<option value='$h30'" . ($h30 == $inicio ? ' selected' : '') . ">$h30</option>";
															} ?>
														</select>
													</div>
													<div class="inputhorahorario">
														<label class="iconohorario"><?php echo $GLOBALS['luna']; ?></label>
														<select name="horario_dia[<?= $key ?>][fin]" class="frm-campo frm-select corto" <?= $activo ? '' : 'disabled' ?>>
															<?php for ($h = 0; $h < 24; $h++) {
																$hora = sprintf('%02d', $h);
																$h00 = $hora . ':00';
																$h30 = $hora . ':30';
																echo "<option value='$h00'" . ($h00 == $fin ? ' selected' : '') . ">$h00</option>";
																echo "<option value='$h30'" . ($h30 == $fin ? ' selected' : '') . ">$h30</option>";
															} ?>
														</select>
													</div>
												</div>
											</div>
										<?php } ?>
									</div>
									<div id="error-horarioDos" class="error-msg oculto">Debes configurar el horario.</div>
									<div id="horario-feedback" style="margin-top: 10px;">
										<button type="button" class="botones-horario-pestana" id="btn-administrar-horario-feedback"
											onclick="window.abrirModalHorario(true)">
											Administrar horario
										</button>
									</div>
									<div class="error-msg oculto" id="error-horario">Debes marcar al menos un día como disponible y configurar su horario.</div>
								</div>

								<!-- TELÉFONO -->
								<div class="frm-grupo">
									<label for="edit_telefono" class="frm-etiqueta">Teléfono de Contacto *</label>
									<div class="grupo-telefono">
										<input type="tel" name="phone" id="edit_telefono" class="frm-campo" required pattern="[0-9]{9,15}" value="<?= htmlspecialchars($ad['ad']['phone'] ?? ''); ?>">
										<div class="grupo-whatsapp-radio" style="margin-left: 15px;display: flex;align-items: center;flex-direction: column;">
											<p class="etiqueta-whatsapp">¿Tienes WhatsApp?</p>
											<div style="display: flex; gap: 15px;">
												<label class="frm-radio">
													<input type="radio" name="whatsapp" id="whatsapp_si" value="1" <?= ($ad['ad']['whatsapp'] ?? 0) == 1 ? 'checked' : '' ?>> Sí
												</label>
												<label class="frm-radio">
													<input type="radio" name="whatsapp" id="whatsapp_no" value="0" <?= ($ad['ad']['whatsapp'] ?? 0) != 1 ? 'checked' : '' ?>> No
												</label>
											</div>
										</div>
									</div>
									<div class="error-msg oculto" id="error-telefono">Introduce un teléfono válido (solo números, 9-15 dígitos).</div>
								</div>

								<!-- IDIOMAS -->
								<div class="frm-grupo">
									<label class="frm-etiqueta">Idiomas que Hablas *</label>
									<div class="grupo-idiomas">
										<?php
										$idiomas_lista = [
											'es' => 'Español',
											'ca' => 'Catalán',
											'en' => 'Inglés',
											'fr' => 'Francés',
											'de' => 'Alemán',
											'pt' => 'Portugués',
											'it' => 'Italiano',
											'ru' => 'Ruso',
											'zh' => 'Chino',
											'ja' => 'Japonés',
											'ko' => 'Coreano',
											'hi' => 'Hindi',
											'bn' => 'Bengalí',
											'pa' => 'Panyabí',
											'sw' => 'Swahili',
											'tr' => 'Turco',
											'pl' => 'Polaco',
											'nl' => 'Neerlandés',
											'ot' => 'Otros'
										];
										$levels = ['basico' => 'Básico', 'intermedio' => 'Intermedio', 'avanzado' => 'Avanzado', 'nativo' => 'Nativo'];
										$max_langs = 3;
										for ($li = 0; $li < $max_langs; $li++) {
											$lang_data = $ad_idiomas[$li] ?? null;
											$li_num = $li + 1;
										?>
											<div class="par-idioma">
												<select name="idioma_<?= $li_num ?>" id="idioma_<?= $li_num ?>" class="frm-campo frm-select">
													<option value="">Idioma <?= $li_num ?> <?= $li > 0 ? '(Opcional)' : '' ?></option>
													<?php foreach ($idiomas_lista as $code => $name) {
														$sel = ($lang_data && $lang_data['idioma'] == $code) ? 'selected' : '';
														echo '<option value="' . htmlspecialchars($code) . '" ' . $sel . '>' . htmlspecialchars($name) . '</option>';
													} ?>
												</select>
												<select name="nivel_idioma_<?= $li_num ?>" id="nivel_idioma_<?= $li_num ?>" class="frm-campo frm-select">
													<option value="">Nivel</option>
													<?php foreach ($levels as $lc => $ln) {
														$sel = ($lang_data && isset($lang_data['nivel']) && $lang_data['nivel'] == $lc) ? 'selected' : '';
														echo '<option value="' . htmlspecialchars($lc) . '" ' . $sel . '>' . htmlspecialchars($ln) . '</option>';
													} ?>
												</select>
											</div>
										<?php } ?>
										<div id="error-idiomas" class="error-msg oculto"></div>
									</div>
								</div>

								<!-- SALIDAS -->
								<div class="frm-grupo">
									<label for="edit_salidas" class="frm-etiqueta">¿Realizas salidas a domicilio/hotel? *</label>
									<select name="out" id="edit_salidas" class="frm-campo frm-select" required>
										<?php $selected_out = $ad['ad']['out'] ?? '0'; ?>
										<option value="0" <?= ($selected_out == 0) ? 'selected' : '' ?>>No</option>
										<option value="1" <?= ($selected_out == 1) ? 'selected' : '' ?>>Sí, a domicilio/hotel</option>
									</select>
									<div class="error-msg oculto" id="error-salidas">Debes indicar si realizas salidas.</div>
								</div>

								<div class="navegacion-etapa">
									<button type="button" class="frm-boton btn-anterior">Anterior</button>
									<button type="button" class="frm-boton btn-siguiente">Siguiente</button>
								</div>

								<div class="progresos-etapa">
									<div class="numero-etapa-progreso">
										<p>1</p>
									</div>
									<div class="linea-etapa-progreso"></div>
									<div class="numero-etapa-progreso etapa-actual-progreso">
										<p>2</p>
									</div>
									<div class="linea-etapa-progreso"></div>
									<div class="numero-etapa-progreso">
										<p>3</p>
									</div>
								</div>
							</div>
						</div>
					</div>

					<!-- ======================= ETAPA 3: FINALIZAR ======================= -->
					<div id="etapa-extras" class="etapa oculto">
						<div class="divisor-anuncio-principal">
							<div class="imagen-anuncio imagen-etapa-extra">
								<img src="<?php echo getConfParam('SITE_URL') ?>src/photos/20250412/form-imagen.jpg" alt="">
							</div>
							<div class="divisor-anuncio">

								<div class="titulo-etapa-anuncio-div">
									<p class="numero-etapa">3</p>
									<h2 class="titulo-etapa">Finalizar</h2>
								</div>

								<div class="frm-grupo opcion-gratis-extra">
									<div style="text-align:center; padding: 20px 0;">
										<p style="font-size: 1.1em; color: var(--color-texto, #333);">Revisa que toda la información esté correcta antes de guardar los cambios.</p>
									</div>
								</div>

								<div class="navegacion-etapa">
									<button type="button" class="frm-boton btn-anterior">Anterior</button>
									<button type="submit" class="frm-boton btn-publicar"
										<?php if ($ad['ad']['premium1'] == 1) echo 'style="opacity:0.5;" disabled onclick="alert(\'No se puede modificar el anuncio mientras el servicio Premium esté activo\')"'; ?>>
										<?= $language['edit.button_update'] ?? 'Guardar Cambios' ?>
									</button>
								</div>

								<div class="progresos-etapa">
									<div class="numero-etapa-progreso">
										<p>1</p>
									</div>
									<div class="linea-etapa-progreso"></div>
									<div class="numero-etapa-progreso">
										<p>2</p>
									</div>
									<div class="linea-etapa-progreso"></div>
									<div class="numero-etapa-progreso etapa-actual-progreso">
										<p>3</p>
									</div>
								</div>
							</div>
						</div>
					</div>

				</form>

				<?php loadBlock("gestionar-horario-modal"); ?>

			<?php endif; ?>

		</div>

		<script>
			function previewImage(input, id) {
				if (input.files && input.files[0]) {
					var reader = new FileReader();
					reader.onload = function(e) {
						var container = document.getElementById('photo_container-' + id);
						var preview = container.querySelector('.img-preview');
						var placeholder = container.querySelector('.upload-placeholder');
						if (preview) {
							preview.src = e.target.result;
							preview.style.display = 'block';
						}
						if (placeholder) placeholder.style.display = 'none';
						container.classList.remove('free');
					}
					reader.readAsDataURL(input.files[0]);
				}
			}

			function markImageForDeletion(button, imageName) {
				var photoBox = button.closest('.photo_box');
				if (photoBox.classList.contains('marked-for-deletion')) {
					photoBox.classList.remove('marked-for-deletion');
					photoBox.style.opacity = '1';
					var hiddenInput = document.getElementById('delete_' + imageName.replace(/\./g, '_'));
					if (hiddenInput) hiddenInput.remove();
				} else {
					photoBox.classList.add('marked-for-deletion');
					photoBox.style.opacity = '0.5';
					var input = document.createElement('input');
					input.type = 'hidden';
					input.name = 'deleted_images[]';
					input.value = imageName;
					input.id = 'delete_' + imageName.replace(/\./g, '_');
					document.getElementById('deleted-images-container').appendChild(input);
				}
			}

			function rotateRight(id) {
				var rotationInput = document.getElementById('rotation-' + id);
				if (rotationInput) {
					var currentRotation = parseInt(rotationInput.value) || 0;
					var newRotation = (currentRotation - 90) % 360;
					if (newRotation < 0) newRotation += 360;
					rotationInput.value = newRotation;
					var imgElement = document.querySelector('#photo_container-' + id + ' img');
					if (imgElement) imgElement.style.transform = 'rotate(' + newRotation + 'deg)';
				}
			}
		</script>

		<script src="<?= getConfParam('SITE_URL') ?>src/js/post.js"></script>
		<script type="text/javascript">
			$(document).ready(function() {
				$('.sortable').sortable({
					helper: "clone",
					forcePlaceholderSize: true,
					forceHelperSize: true,
					grid: [10, 10],
					items: '> .photo_box:not(.empty_slot)',
					update: function(event, ui) {
						$('.sortable .photo_box').each(function(index) {
							var rotationInput = $(this).find('input[id^="rotation-"]');
							if (rotationInput.length) {
								rotationInput.attr('name', 'optImgage[' + index + '][rotation]');
							}
						});
					}
				});

				// Contador de caracteres
				function updateCounter(inputId, counterId, min, max) {
					var input = document.getElementById(inputId);
					var counter = document.getElementById(counterId);
					if (input && counter) {
						var len = input.value.length;
						counter.textContent = len;
						input.style.borderColor = (len < min || len > max) ? 'red' : '';
					}
				}
				$('#edit_tit').on('input', function() {
					updateCounter('edit_tit', 'cont-titulo', 10, 50);
				});
				$('#edit_text').on('input', function() {
					updateCounter('edit_text', 'cont-desc', 100, 300);
				});
				updateCounter('edit_tit', 'cont-titulo', 10, 50);
				updateCounter('edit_text', 'cont-desc', 100, 300);

				// Filtro de servicios según categoría
				var currentCat = $('input[name="category"]').val();
				if (currentCat) switchServices(currentCat);
			});
		</script>

		<?php loadBlock("datajson"); ?>

		<style>
			/* ---- Estilos de edición heredados ---- */
			.grupo-checkboxes label {
				margin-right: 15px;
			}

			.par-idioma {
				margin-bottom: 8px;
				display: flex;
				gap: 6px;
				flex-wrap: wrap;
			}

			.photo_box.marked-for-deletion {
				border: 2px dashed red;
			}

			.photo_box .removeImg {
				position: absolute;
				top: 2px;
				right: 2px;
				background: rgba(255, 0, 0, 0.7);
				color: white;
				border-radius: 50%;
				width: 20px;
				height: 20px;
				text-align: center;
				line-height: 20px;
				cursor: pointer;
				z-index: 10;
			}

			.photo_box .removeImg:hover {
				background: red;
			}

			.photo_box.empty_slot .upload-placeholder {
				position: absolute;
				top: 50%;
				left: 50%;
				transform: translate(-50%, -50%);
				text-align: center;
				color: #aaa;
				cursor: pointer;
			}

			.photo_box.empty_slot .photoFile {
				position: absolute;
				top: 0;
				left: 0;
				width: 100%;
				height: 100%;
				opacity: 0;
				cursor: pointer;
				z-index: 5;
			}

			.photo_box .img-preview {
				object-fit: cover;
				width: 100%;
				height: 100%;
			}

			label.frm-checkbox {
				font-weight: 700;
				font-size: 14px;
				display: flex;
				line-height: 21px;
			}

			.fm h2 {
				margin-bottom: 0;
			}
		</style>

<?php
	} else echo "<script>window.history.go(-1)</script>";
} else echo "<script>window.history.go(-1)</script>";
?>

<script src="<?= getConfParam('SITE_URL') ?>src/js/newPost.js"></script>