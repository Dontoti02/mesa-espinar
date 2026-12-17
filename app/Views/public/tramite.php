<?php
$validationErrors = \App\Core\Session::get('_validation_errors', []);
\App\Core\Session::remove('_validation_errors');
$tipoSeleccionado = $_GET['tipo'] ?? old('tipo_tramite_id', '');
if ($tipoSeleccionado === '' && !empty($_GET['doc'])) {
    $docCodigoParam = strtoupper(trim((string)$_GET['doc']));
    foreach ($tramites as $trItem) {
        if (strtoupper((string)$trItem['codigo']) === $docCodigoParam) {
            $tipoSeleccionado = $trItem['id'];
            break;
        }
    }
}
$tipoDocIdentidadOld = old('tipo_documento', 'DNI');
?>

<div class="row justify-content-center py-4">
    <div class="col-12 col-xl-10">
        <div class="text-center mb-4">
            <span class="badge px-3 py-2 text-white fw-bold mb-2" style="background-color: var(--primary, #0B4F8A); border-radius: 20px; font-size: 0.8rem;">
                MESA DE PARTES DIGITAL
            </span>
            <h2 class="fw-bold" style="color: var(--primary, #0B4F8A);">Presentación de Trámite Virtual</h2>
            <p class="text-muted">Completa el siguiente formulario para ingresar formalmente tu solicitud institucional.</p>
        </div>

        <?php $androidApp = androidAppInfo(); ?>
        <?php if ($androidApp): ?>
            <div class="card card-portal px-3 py-3 mb-4 border-0 shadow-sm" style="background: linear-gradient(90deg, #f0fdf4 0%, #ffffff 100%); border: 1px solid #bbf7d0 !important;">
                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-3">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width: 42px; height: 42px; background-color: #dcfce7; color: #15803d;">
                            <i class="bi bi-android2 fs-4"></i>
                        </div>
                        <div class="small">
                            <div class="fw-bold text-dark">
                                ¿Prefieres presentar tu solicitud desde tu celular?
                                <span class="badge bg-success-subtle text-success border border-success-subtle ms-1" style="font-size: 0.7rem;">Solo Android</span>
                            </div>
                            <div class="text-muted" style="font-size: 0.78rem;">
                                Descarga nuestra app oficial (<?= e($androidApp['size_human']) ?>) para adjuntar fotos con cámara y hacer seguimiento.
                            </div>
                        </div>
                    </div>
                    <a href="<?= e($androidApp['download_url']) ?>"
                       class="btn btn-success btn-sm fw-semibold px-3 py-2 d-inline-flex align-items-center justify-content-center gap-2 flex-shrink-0"
                       style="border-radius: 8px; background-color: #15803d; border-color: #15803d;">
                        <i class="bi bi-download"></i>
                        <span>Descargar App (.apk)</span>
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <div class="card card-portal p-4 p-md-5">
            <form action="<?= url('/tramite') ?>" method="POST" enctype="multipart/form-data" autocomplete="off">
                <?= csrf_field() ?>

                <!-- SECCIÓN 1: DATOS DEL SOLICITANTE -->
                <h5 class="fw-bold text-primary mb-3 pb-2 border-bottom d-flex align-items-center gap-2">
                    <span class="badge rounded-circle bg-primary text-white" style="width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center; font-size: 0.85rem;">1</span>
                    Identificación del Solicitante
                </h5>

                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Tipo de Persona <span class="text-danger">*</span></label>
                        <select name="tipo_persona" id="tipoPersonaSelect" class="form-select" required>
                            <option value="NATURAL" <?= (old('tipo_persona') === 'NATURAL') ? 'selected' : '' ?>>Persona Natural (Ciudadano / Estudiante / Egresado)</option>
                            <option value="JURIDICA" <?= (old('tipo_persona') === 'JURIDICA') ? 'selected' : '' ?>>Persona Jurídica (Empresa / Entidad)</option>
                        </select>
                    </div>

                    <div class="col-6 col-md-3">
                        <label class="form-label fw-semibold">Tipo Doc. de Identidad <span class="text-danger">*</span></label>
                        <select name="tipo_documento" id="tipoDocSelect" class="form-select" required>
                            <option value="DNI" <?= ($tipoDocIdentidadOld === 'DNI') ? 'selected' : '' ?>>DNI</option>
                            <option value="CE" <?= ($tipoDocIdentidadOld === 'CE') ? 'selected' : '' ?>>Carné de Extranjería</option>
                            <option value="RUC" <?= ($tipoDocIdentidadOld === 'RUC') ? 'selected' : '' ?>>RUC</option>
                            <option value="PASAPORTE" <?= ($tipoDocIdentidadOld === 'PASAPORTE') ? 'selected' : '' ?>>Pasaporte</option>
                        </select>
                    </div>

                    <div class="col-6 col-md-5">
                        <label class="form-label fw-semibold">Número de Documento <span class="text-danger">*</span></label>
                        <div class="input-group has-validation">
                            <input type="text" 
                                   class="form-control <?= isset($validationErrors['numero_documento']) ? 'is-invalid' : '' ?>" 
                                   name="numero_documento" 
                                   id="numDocInput"
                                   maxlength="20" 
                                   value="<?= e(old('numero_documento')) ?>" 
                                   placeholder="Ej. 70123456" 
                                   required>
                            <button type="button" class="btn btn-outline-primary" id="btnBuscarDoc" title="Buscar datos registrados con este documento">
                                <i class="bi bi-search"></i>
                            </button>
                            <?php if (isset($validationErrors['numero_documento'])): ?>
                                <div class="invalid-feedback"><?= e($validationErrors['numero_documento'][0]) ?></div>
                            <?php endif; ?>
                        </div>
                        <div id="estadoBusquedaDoc" class="small mt-1"></div>
                    </div>
                </div>

                <div class="row g-3 mb-3" id="camposPersonaNatural">
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Nombres Completos <span class="text-danger">*</span></label>
                        <input type="text" 
                               class="form-control <?= isset($validationErrors['nombres']) ? 'is-invalid' : '' ?>" 
                               name="nombres" 
                               id="nombresInput"
                               value="<?= e(old('nombres')) ?>" 
                               placeholder="Tus nombres">
                        <?php if (isset($validationErrors['nombres'])): ?>
                            <div class="invalid-feedback"><?= e($validationErrors['nombres'][0]) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Apellidos Completos <span class="text-danger">*</span></label>
                        <input type="text" 
                               class="form-control" 
                               name="apellidos" 
                               id="apellidosInput"
                               value="<?= e(old('apellidos')) ?>" 
                               placeholder="Tus apellidos">
                    </div>
                </div>

                <div class="mb-3" id="campoPersonaJuridica" style="display: none;">
                    <label class="form-label fw-semibold">Razón Social <span class="text-danger">*</span></label>
                    <input type="text" 
                           class="form-control" 
                           name="razon_social" 
                           id="razonSocialInput"
                           value="<?= e(old('razon_social')) ?>" 
                           placeholder="Nombre oficial de la persona jurídica o entidad">
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Correo Electrónico <span class="text-danger">*</span></label>
                        <input type="email" 
                               class="form-control <?= isset($validationErrors['correo']) ? 'is-invalid' : '' ?>" 
                               id="correoInput"
                               name="correo" 
                               value="<?= e(old('correo')) ?>" 
                               placeholder="tu_correo@gmail.com" 
                               required>
                        <?php if (isset($validationErrors['correo'])): ?>
                            <div class="invalid-feedback"><?= e($validationErrors['correo'][0]) ?></div>
                        <?php endif; ?>
                        <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">Para confirmación y respuestas oficiales.</small>
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Teléfono / WhatsApp (Opcional)</label>
                        <input type="tel" 
                               class="form-control" 
                               id="inputTelefono"
                               name="telefono" 
                               inputmode="numeric"
                               pattern="[0-9]{6,15}"
                               autocomplete="tel"
                               maxlength="15"
                               value="<?= e(old('telefono')) ?>" 
                               placeholder="Ej. 984000000" 
                               title="Ingrese solo números (6 a 15 dígitos)"
                               oninput="this.value = this.value.replace(/\D/g, '')">
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Dirección Actual</label>
                        <input type="text" 
                               class="form-control" 
                               id="direccionInput"
                               name="direccion" 
                               value="<?= e(old('direccion')) ?>" 
                               placeholder="Dirección referencial">
                    </div>
                </div>

                <!-- SECCIÓN 2: DETALLE DEL TRÁMITE -->
                <h5 class="fw-bold text-primary mb-3 pb-2 border-bottom d-flex align-items-center gap-2">
                    <span class="badge rounded-circle bg-primary text-white" style="width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center; font-size: 0.85rem;">2</span>
                    Información del Documento y Petición
                </h5>

                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-8">
                        <label class="form-label fw-semibold">Tipo de Documento / Trámite <span class="text-danger">*</span></label>
                        <select name="tipo_tramite_id" id="tipoTramiteSelect" class="form-select <?= isset($validationErrors['tipo_tramite_id']) ? 'is-invalid' : '' ?>" required>
                            <option value="">-- Seleccionar Tipo de Documento / Trámite --</option>
                            <?php foreach ($tramites as $tr): ?>
                                <option value="<?= $tr['id'] ?>" 
                                        data-plazo="<?= $tr['plazo_referencial_dias'] ?>"
                                        data-requisitos="<?= e($tr['requisitos']) ?>"
                                        data-costo="<?= !empty($tr['requiere_pago']) ? 'S/ ' . number_format((float)$tr['monto'], 2) : 'Gratuito' ?>"
                                        <?= ($tipoSeleccionado == $tr['id']) ? 'selected' : '' ?>>
                                    <?= e($tr['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($validationErrors['tipo_tramite_id'])): ?>
                            <div class="invalid-feedback"><?= e($validationErrors['tipo_tramite_id'][0]) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold">Cantidad de Folios <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" name="folios" value="<?= e(old('folios', 1)) ?>" min="1" required>
                        <small class="text-muted" style="font-size: 0.75rem;">Suma del documento principal y todos los anexos.</small>
                    </div>
                </div>

                <!-- Caja de requisitos del trámite seleccionado -->
                <div id="requisitosBox" class="p-3 bg-light rounded border mb-3" style="display: none;">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <strong class="text-primary small"><i class="bi bi-info-circle me-1"></i> Requisitos y Orientación:</strong>
                        <span class="badge bg-secondary" id="tramiteCostoBadge"></span>
                    </div>
                    <div class="small text-muted" id="requisitosText"></div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Asunto de la Solicitud <span class="text-danger">*</span></label>
                    <input type="text" 
                           class="form-control <?= isset($validationErrors['asunto']) ? 'is-invalid' : '' ?>" 
                           name="asunto" 
                           maxlength="255"
                           value="<?= e(old('asunto')) ?>" 
                           placeholder="Ej. Solicito emisión de Certificado Oficial de Estudios Modulares" 
                           required>
                    <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">Indica aquí el pedido específico (ej. certificado de estudios, constancia de matrícula, prácticas, invitación, etc.).</small>
                    <?php if (isset($validationErrors['asunto'])): ?>
                        <div class="invalid-feedback"><?= e($validationErrors['asunto'][0]) ?></div>
                    <?php endif; ?>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">Exposición de Motivos / Detalle</label>
                    <textarea class="form-control" name="descripcion" rows="3" placeholder="Fundamenta tu petición, periodo cursado, programa de estudios u observaciones..."><?= e(old('descripcion')) ?></textarea>
                </div>

                <!-- SECCIÓN 3: ARCHIVOS ADJUNTOS -->
                <h5 class="fw-bold text-primary mb-3 pb-2 border-bottom d-flex align-items-center gap-2">
                    <span class="badge rounded-circle bg-primary text-white" style="width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center; font-size: 0.85rem;">3</span>
                    Documentos Digitales
                </h5>

                <div class="row g-3 mb-4">
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Documento Principal (FUT / Oficio / Carta / Informe) <span class="text-danger">*</span></label>
                        <input type="file" 
                               class="form-control <?= isset($validationErrors['archivo_principal']) ? 'is-invalid' : '' ?>" 
                               id="inputArchivoPrincipal"
                               name="archivo_principal" 
                               accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.jfif,.png,.webp,image/jpeg,image/png,image/webp" 
                               required>
                        <small class="text-muted" style="font-size: 0.75rem;">Formatos admitidos: PDF, Word (DOC/DOCX), Excel (XLS/XLSX) e imágenes (JPG, JPEG, PNG, WEBP). Máx. 25 MB.</small>
                        <?php if (isset($validationErrors['archivo_principal'])): ?>
                            <div class="invalid-feedback"><?= e($validationErrors['archivo_principal'][0]) ?></div>
                        <?php endif; ?>
                        <div id="previewArchivoPrincipal" class="mt-2" style="display: none;"></div>
                        <div id="alertaErrorPrincipal" class="alert alert-danger py-1 px-2 small mt-2" style="display: none;"></div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Archivos de Sustento o Anexos (Opcional)</label>
                        <input type="file" class="form-control" id="inputAnexos" name="anexos[]" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.jfif,.png,.webp,image/jpeg,image/png,image/webp">
                        <small class="text-muted" style="font-size: 0.75rem;">Comprobantes de pago, boletas, DNI escaneado o fotos (PDF, Word, Excel, JPG, JPEG, PNG, WEBP; máx. 25 MB por archivo).</small>
                        
                        <!-- Lista visual interactiva de documentos adjuntos seleccionados -->
                        <div id="contenedorListaAnexos" class="mt-2" style="display: none;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small fw-bold text-secondary">
                                    <i class="bi bi-paperclip me-1"></i> Documentos seleccionados (<span id="contadorAnexos">0</span>):
                                </span>
                                <button type="button" class="btn btn-link btn-sm text-danger p-0 text-decoration-none" id="btnLimpiarAnexos" style="font-size: 0.75rem;">
                                    Limpiar todos
                                </button>
                            </div>
                            <div id="listaVisualAnexos" class="d-flex flex-column gap-2"></div>
                        </div>
                        <div id="alertaErrorAnexos" class="alert alert-danger py-1 px-2 small mt-2" style="display: none;"></div>
                    </div>
                </div>

                <!-- SECCIÓN 4: DECLARACIONES Y SEGURIDAD -->
                <div class="p-3 bg-light rounded border mb-4">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="declaracion_veracidad" value="1" id="declVeracidadCheck" required>
                        <label class="form-check-label small fw-semibold" for="declVeracidadCheck">
                            Declaro bajo juramento que toda la información consignada y los documentos adjuntos son verdaderos y fidedignos, sujetándome a las sanciones legales pertinentes. <span class="text-danger">*</span>
                        </label>
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="tratamiento_datos" value="1" id="declDatosCheck" checked required>
                        <label class="form-check-label small text-muted" for="declDatosCheck">
                            Autorizo la notificación electrónica mediante el correo consignado y el tratamiento de mis datos personales para la atención exclusiva de este trámite. <span class="text-danger">*</span>
                        </label>
                    </div>

                    <!-- Captcha Anti-Spam -->
                    <div class="row align-items-center g-2 pt-2 border-top">
                        <div class="col-12 col-md-5">
                            <label class="form-label fw-bold text-dark small mb-0">
                                <i class="bi bi-shield-check text-success me-1"></i> Control de Seguridad Anti-Spam:
                            </label>
                            <div class="small text-muted">Resuelve: <strong><?= e($captchaQuestion) ?></strong></div>
                        </div>
                        <div class="col-12 col-md-3">
                            <input type="number" class="form-control" name="captcha" placeholder="Tu respuesta" required>
                        </div>
                    </div>
                </div>

                <div class="text-center pt-2">
                    <button type="submit" class="btn btn-primary-portal px-5 py-3 fs-6">
                        <i class="bi bi-send-check-fill me-2 fs-5"></i> Enviar Trámite y Generar Cargo
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const tipoPersona = document.getElementById('tipoPersonaSelect');
        const camposNat = document.getElementById('camposPersonaNatural');
        const campoJur = document.getElementById('campoPersonaJuridica');
        const tipoDoc = document.getElementById('tipoDocSelect');
        const numDocInput = document.getElementById('numDocInput');
        const btnBuscarDoc = document.getElementById('btnBuscarDoc');
        const estadoBusquedaDoc = document.getElementById('estadoBusquedaDoc');
        const nombresInp = document.getElementById('nombresInput');
        const apellidosInp = document.getElementById('apellidosInput');
        const razonSocialInp = document.getElementById('razonSocialInput');
        const correoInp = document.getElementById('correoInput');
        const telefonoInp = document.getElementById('inputTelefono');
        const direccionInp = document.getElementById('direccionInput');
        const csrfInput = document.querySelector('input[name="_csrf_token"]');

        function actualizarTipoDoc() {
            if (tipoDoc.value === 'DNI') {
                numDocInput.maxLength = 8;
                numDocInput.placeholder = 'Ej. 77088658 (8 dígitos)';
            } else if (tipoDoc.value === 'RUC') {
                numDocInput.maxLength = 11;
                numDocInput.placeholder = 'Ej. 20490000001 (11 dígitos)';
            } else if (tipoDoc.value === 'CE') {
                numDocInput.maxLength = 12;
                numDocInput.placeholder = 'Carné de Extranjería';
            } else {
                numDocInput.maxLength = 20;
                numDocInput.placeholder = 'Número de Documento';
            }
        }

        function actualizarTipoPersona(preservarDatos = false) {
            if (tipoPersona.value === 'JURIDICA') {
                camposNat.style.display = 'none';
                campoJur.style.display = 'block';
                if (!preservarDatos) {
                    tipoDoc.value = 'RUC';
                    if (!nombresInp.value.trim()) {
                        nombresInp.value = 'Representante';
                    }
                }
            } else {
                camposNat.style.display = 'flex';
                campoJur.style.display = 'none';
                if (!preservarDatos) {
                    if (tipoDoc.value === 'RUC') {
                        tipoDoc.value = 'DNI';
                    }
                    if (nombresInp.value === 'Representante') {
                        nombresInp.value = '';
                    }
                }
            }
            actualizarTipoDoc();
        }

        // Autocompletado de datos del solicitante por DNI / documento
        let lookupTimer = null;
        let lookupAbort = null;
        let ultimoDocConsultado = null;
        let ultimoDocAutocompletado = null;
        let datosAutocompletados = false;

        function limpiarDatosAutocompletados() {
            if (!datosAutocompletados) return;
            if (tipoPersona.value === 'JURIDICA') {
                nombresInp.value = 'Representante';
                if (razonSocialInp) razonSocialInp.value = '';
            } else {
                nombresInp.value = '';
                if (apellidosInp) apellidosInp.value = '';
            }
            if (correoInp) correoInp.value = '';
            if (telefonoInp) telefonoInp.value = '';
            if (direccionInp) direccionInp.value = '';
            datosAutocompletados = false;
            ultimoDocAutocompletado = null;
        }

        function resaltarCampo(el) {
            if (!el || !el.value) return;
            el.classList.add('border-success');
            setTimeout(() => el.classList.remove('border-success'), 1600);
        }

        function mostrarEstadoBusqueda(html, clase = 'text-muted') {
            if (!estadoBusquedaDoc) return;
            estadoBusquedaDoc.className = 'small mt-1 ' + clase;
            estadoBusquedaDoc.innerHTML = html;
        }

        function documentoListoParaBuscar(tipo, numero) {
            if (tipo === 'DNI') return /^\d{8}$/.test(numero);
            if (tipo === 'RUC') return /^\d{11}$/.test(numero);
            return /^[A-Za-z0-9\-]{6,20}$/.test(numero);
        }

        async function buscarDatosSolicitante(forzar = false) {
            const tipo = (tipoDoc.value || 'DNI').toUpperCase();
            const numero = (numDocInput.value || '').trim();
            const clave = tipo + ':' + numero;

            if (!documentoListoParaBuscar(tipo, numero)) {
                if (forzar) {
                    const msg = tipo === 'DNI'
                        ? 'Ingresa los 8 dígitos de tu DNI para buscar tus datos registrados.'
                        : (tipo === 'RUC' ? 'Ingresa los 11 dígitos del RUC para buscar.' : 'Ingresa al menos 6 caracteres del documento.');
                    mostrarEstadoBusqueda('<i class="bi bi-info-circle me-1"></i> ' + msg, 'text-muted');
                }
                return;
            }

            if (!forzar && ultimoDocConsultado === clave) {
                return;
            }
            ultimoDocConsultado = clave;

            if (lookupAbort) {
                lookupAbort.abort();
            }
            lookupAbort = new AbortController();

            mostrarEstadoBusqueda('<span class="spinner-border spinner-border-sm me-1" role="status"></span> Buscando datos registrados...', 'text-primary');
            if (btnBuscarDoc) btnBuscarDoc.disabled = true;

            try {
                const formData = new FormData();
                formData.append('tipo_documento', tipo);
                formData.append('numero_documento', numero);
                if (csrfInput && csrfInput.value) {
                    formData.append('_csrf_token', csrfInput.value);
                }

                const resp = await fetch('<?= url('/tramite/buscar-solicitante') ?>', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        ...(csrfInput && csrfInput.value ? { 'X-CSRF-TOKEN': csrfInput.value } : {})
                    },
                    body: formData,
                    signal: lookupAbort.signal
                });

                const data = await resp.json();

                if (!resp.ok) {
                    mostrarEstadoBusqueda('<i class="bi bi-exclamation-circle me-1"></i> ' + (data.error || 'No se pudo consultar en este momento.'), 'text-warning');
                    return;
                }

                if (data.found && data.solicitante) {
                    const s = data.solicitante;
                    if (s.tipo_persona === 'JURIDICA' || s.tipo_persona === 'NATURAL') {
                        tipoPersona.value = s.tipo_persona;
                        actualizarTipoPersona(true);
                    }

                    if (tipoPersona.value === 'JURIDICA') {
                        if (razonSocialInp) {
                            razonSocialInp.value = s.razon_social || '';
                            resaltarCampo(razonSocialInp);
                        }
                        nombresInp.value = s.nombres || 'Representante';
                    } else {
                        nombresInp.value = s.nombres || '';
                        resaltarCampo(nombresInp);
                        if (apellidosInp) {
                            apellidosInp.value = s.apellidos || '';
                            resaltarCampo(apellidosInp);
                        }
                    }

                    if (correoInp) {
                        correoInp.value = s.correo || '';
                        resaltarCampo(correoInp);
                    }
                    if (telefonoInp) {
                        telefonoInp.value = (s.telefono || '').replace(/\D/g, '');
                        resaltarCampo(telefonoInp);
                    }
                    if (direccionInp) {
                        direccionInp.value = s.direccion || '';
                        resaltarCampo(direccionInp);
                    }

                    datosAutocompletados = true;
                    ultimoDocAutocompletado = clave;
                    mostrarEstadoBusqueda('<i class="bi bi-check-circle-fill me-1"></i> Datos encontrados y completados automáticamente. Puedes verificarlos o actualizarlos si cambió alguno.', 'text-success fw-medium');
                } else {
                    if (ultimoDocAutocompletado && ultimoDocAutocompletado !== clave) {
                        limpiarDatosAutocompletados();
                    }
                    mostrarEstadoBusqueda('<i class="bi bi-info-circle me-1"></i> No hay trámites previos con este documento. Ingresa tus datos y quedarán guardados para futuros trámites.', 'text-muted');
                }
            } catch (err) {
                if (err.name !== 'AbortError') {
                    mostrarEstadoBusqueda('', 'text-muted');
                }
            } finally {
                if (btnBuscarDoc) btnBuscarDoc.disabled = false;
            }
        }

        tipoDoc.addEventListener('change', () => {
            actualizarTipoDoc();
            ultimoDocConsultado = null;
            if (datosAutocompletados) {
                limpiarDatosAutocompletados();
            }
            mostrarEstadoBusqueda('', 'text-muted');
            if (numDocInput && (tipoDoc.value === 'DNI' || tipoDoc.value === 'RUC')) {
                numDocInput.value = numDocInput.value.replace(/\D/g, '').slice(0, numDocInput.maxLength);
            }
        });

        if (numDocInput) {
            numDocInput.addEventListener('input', function() {
                if (tipoDoc.value === 'DNI' || tipoDoc.value === 'RUC') {
                    this.value = this.value.replace(/\D/g, '');
                }

                const tipo = (tipoDoc.value || 'DNI').toUpperCase();
                const numero = this.value.trim();
                const clave = tipo + ':' + numero;

                if (ultimoDocAutocompletado && ultimoDocAutocompletado !== clave) {
                    limpiarDatosAutocompletados();
                }

                if (lookupTimer) clearTimeout(lookupTimer);

                if (tipo === 'DNI' || tipo === 'RUC') {
                    if (documentoListoParaBuscar(tipo, numero)) {
                        lookupTimer = setTimeout(() => buscarDatosSolicitante(false), 250);
                    } else {
                        ultimoDocConsultado = null;
                        mostrarEstadoBusqueda('', 'text-muted');
                    }
                }
            });

            numDocInput.addEventListener('blur', () => {
                const tipo = (tipoDoc.value || 'DNI').toUpperCase();
                const numero = numDocInput.value.trim();
                if (documentoListoParaBuscar(tipo, numero)) {
                    buscarDatosSolicitante(false);
                }
            });
        }

        if (btnBuscarDoc) {
            btnBuscarDoc.addEventListener('click', () => buscarDatosSolicitante(true));
        }

        tipoPersona.addEventListener('change', () => {
            ultimoDocConsultado = null;
            if (datosAutocompletados) {
                limpiarDatosAutocompletados();
            }
            mostrarEstadoBusqueda('', 'text-muted');
            actualizarTipoPersona(false);
        });
        actualizarTipoPersona(true);
        if (tipoPersona.value === 'JURIDICA' && !nombresInp.value.trim()) {
            nombresInp.value = 'Representante';
        }

        // Actualizar caja de requisitos al cambiar de trámite
        const tramiteSelect = document.getElementById('tipoTramiteSelect');
        const reqBox = document.getElementById('requisitosBox');
        const reqText = document.getElementById('requisitosText');
        const costoBadge = document.getElementById('tramiteCostoBadge');

        function actualizarRequisitos() {
            const opt = tramiteSelect ? tramiteSelect.selectedOptions[0] : null;
            if (opt && opt.value) {
                const reqs = opt.dataset.requisitos;
                const costo = opt.dataset.costo;
                reqText.textContent = reqs || 'Adjunta tu documento formal legible con los anexos de sustento que correspondan.';
                if (costoBadge) {
                    costoBadge.textContent = 'Arancel: ' + (costo || 'Gratuito');
                }
                reqBox.style.display = 'block';
            } else if (reqBox) {
                reqBox.style.display = 'none';
            }
        }

        if (tramiteSelect) {
            tramiteSelect.addEventListener('change', actualizarRequisitos);
            actualizarRequisitos();
        }

        // Gestión de archivos adjuntos con DataTransfer y vista previa del documento principal
        const inputPrincipal = document.getElementById('inputArchivoPrincipal');
        const previewPrincipal = document.getElementById('previewArchivoPrincipal');
        const errorPrincipal = document.getElementById('alertaErrorPrincipal');
        const inputAnexos = document.getElementById('inputAnexos');
        const contAnexos = document.getElementById('contenedorListaAnexos');
        const listAnexos = document.getElementById('listaVisualAnexos');
        const countSpan = document.getElementById('contadorAnexos');
        const errorAnexos = document.getElementById('alertaErrorAnexos');
        const btnLimpiar = document.getElementById('btnLimpiarAnexos');
        const maxMbArchivo = 25;
        const extsValidas = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'jfif', 'png', 'webp'];
        const extsImagen = ['jpg', 'jpeg', 'jfif', 'png', 'webp'];

        function formatTamano(bytes) {
            if (bytes === 0) return '0 B';
            const k = 1024;
            const unidades = ['B', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + unidades[i];
        }

        function getIconoExt(ext) {
            switch(ext) {
                case 'pdf': return { icon: 'bi-file-earmark-pdf-fill', color: 'danger' };
                case 'doc':
                case 'docx': return { icon: 'bi-file-earmark-word-fill', color: 'primary' };
                case 'xls':
                case 'xlsx': return { icon: 'bi-file-earmark-excel-fill', color: 'success' };
                case 'jpg':
                case 'jpeg':
                case 'jfif':
                case 'png':
                case 'webp': return { icon: 'bi-file-earmark-image-fill', color: 'info' };
                default: return { icon: 'bi-file-earmark-fill', color: 'secondary' };
            }
        }

        function escapeTexto(str) {
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        }

        if (inputPrincipal && previewPrincipal && errorPrincipal) {
            let principalPreviewUrl = null;
            inputPrincipal.addEventListener('change', function() {
                errorPrincipal.style.display = 'none';
                errorPrincipal.textContent = '';
                previewPrincipal.style.display = 'none';
                previewPrincipal.innerHTML = '';
                if (principalPreviewUrl) {
                    URL.revokeObjectURL(principalPreviewUrl);
                    principalPreviewUrl = null;
                }

                const file = this.files && this.files[0];
                if (!file) return;

                const ext = file.name.includes('.') ? file.name.split('.').pop().toLowerCase() : '';
                if (!extsValidas.includes(ext)) {
                    errorPrincipal.innerHTML = `<i class="bi bi-exclamation-triangle-fill me-1"></i> Formato .${escapeTexto(ext || 'desconocido')} no permitido. Usa PDF, Word, Excel o imágenes JPG, JPEG, PNG o WEBP.`;
                    errorPrincipal.style.display = 'block';
                    this.value = '';
                    return;
                }
                if (file.size > maxMbArchivo * 1024 * 1024) {
                    errorPrincipal.innerHTML = `<i class="bi bi-exclamation-triangle-fill me-1"></i> "${escapeTexto(file.name)}" supera el tamaño máximo de ${maxMbArchivo} MB.`;
                    errorPrincipal.style.display = 'block';
                    this.value = '';
                    return;
                }

                const icono = getIconoExt(ext);
                const peso = formatTamano(file.size);
                let thumbHtml = `<i class="bi ${icono.icon} text-${icono.color} fs-4 flex-shrink-0"></i>`;
                if (extsImagen.includes(ext)) {
                    principalPreviewUrl = URL.createObjectURL(file);
                    thumbHtml = `<img src="${principalPreviewUrl}" alt="Vista previa" class="rounded border flex-shrink-0" style="width: 42px; height: 42px; object-fit: cover;">`;
                }

                previewPrincipal.innerHTML = `
                    <div class="p-2 border rounded bg-white d-flex align-items-center justify-content-between gap-2 shadow-sm">
                        <div class="d-flex align-items-center gap-2 text-truncate" style="min-width: 0;">
                            ${thumbHtml}
                            <div class="text-truncate">
                                <div class="fw-semibold text-truncate text-dark small" title="${escapeTexto(file.name)}">${escapeTexto(file.name)}</div>
                                <small class="text-muted" style="font-size: 0.72rem;">
                                    <span class="badge bg-light text-dark border me-1">${ext.toUpperCase()}</span> ${peso}
                                </small>
                            </div>
                        </div>
                        <button type="button" class="btn btn-outline-danger btn-sm px-2 py-1 flex-shrink-0" id="btnQuitarPrincipal" title="Quitar archivo">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                `;
                previewPrincipal.style.display = 'block';

                const btnQuitar = document.getElementById('btnQuitarPrincipal');
                if (btnQuitar) {
                    btnQuitar.addEventListener('click', () => {
                        inputPrincipal.value = '';
                        previewPrincipal.style.display = 'none';
                        previewPrincipal.innerHTML = '';
                        if (principalPreviewUrl) {
                            URL.revokeObjectURL(principalPreviewUrl);
                            principalPreviewUrl = null;
                        }
                    });
                }
            });
        }

        if (inputAnexos && contAnexos && listAnexos) {
            let dtAnexos = new DataTransfer();
            const maxMbAnexo = maxMbArchivo;

            function refrescarListaAnexos() {
                listAnexos.innerHTML = '';
                if (dtAnexos.files.length === 0) {
                    contAnexos.style.display = 'none';
                    inputAnexos.value = '';
                    return;
                }

                contAnexos.style.display = 'block';
                countSpan.textContent = dtAnexos.files.length;

                Array.from(dtAnexos.files).forEach((file, index) => {
                    const ext = file.name.split('.').pop().toLowerCase();
                    const icono = getIconoExt(ext);
                    const peso = formatTamano(file.size);

                    const card = document.createElement('div');
                    card.className = 'p-2 border rounded bg-white d-flex align-items-center justify-content-between gap-2 shadow-sm';
                    card.innerHTML = `
                        <div class="d-flex align-items-center gap-2 text-truncate" style="min-width: 0;">
                            <i class="bi ${icono.icon} text-${icono.color} fs-5 flex-shrink-0"></i>
                            <div class="text-truncate">
                                <div class="fw-semibold text-truncate text-dark small" title="${escapeTexto(file.name)}">${escapeTexto(file.name)}</div>
                                <small class="text-muted" style="font-size: 0.72rem;">
                                    <span class="badge bg-light text-dark border me-1">${ext.toUpperCase()}</span> ${peso}
                                </small>
                            </div>
                        </div>
                        <button type="button" class="btn btn-outline-danger btn-sm px-2 py-1 flex-shrink-0" aria-label="Eliminar archivo ${escapeTexto(file.name)}" title="Eliminar archivo">
                            <i class="bi bi-trash3"></i> <span class="d-none d-sm-inline ms-1" style="font-size: 0.75rem;">Eliminar</span>
                        </button>
                    `;

                    card.querySelector('button').addEventListener('click', function(e) {
                        e.preventDefault();
                        eliminarArchivoAnexo(index);
                    });

                    listAnexos.appendChild(card);
                });
            }

            function eliminarArchivoAnexo(indice) {
                const nuevoDt = new DataTransfer();
                Array.from(dtAnexos.files).forEach((file, i) => {
                    if (i !== indice) {
                        nuevoDt.items.add(file);
                    }
                });
                dtAnexos = nuevoDt;
                inputAnexos.files = dtAnexos.files;
                refrescarListaAnexos();
            }

            inputAnexos.addEventListener('change', function() {
                errorAnexos.style.display = 'none';
                errorAnexos.textContent = '';
                const errores = [];

                Array.from(this.files).forEach(file => {
                    const ext = file.name.split('.').pop().toLowerCase();
                    if (!extsValidas.includes(ext)) {
                        errores.push(`"${file.name}": Formato .${ext} no permitido.`);
                        return;
                    }
                    if (file.size > maxMbAnexo * 1024 * 1024) {
                        errores.push(`"${file.name}": Supera el tamaño máximo de ${maxMbAnexo} MB.`);
                        return;
                    }
                    const esDuplicado = Array.from(dtAnexos.files).some(f => f.name === file.name && f.size === file.size);
                    if (esDuplicado) {
                        errores.push(`"${file.name}": Ya está en la lista de archivos seleccionados.`);
                        return;
                    }
                    dtAnexos.items.add(file);
                });

                inputAnexos.files = dtAnexos.files;
                refrescarListaAnexos();

                if (errores.length > 0) {
                    errorAnexos.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i> ' + errores.join('<br>');
                    errorAnexos.style.display = 'block';
                }
            });

            if (btnLimpiar) {
                btnLimpiar.addEventListener('click', function(e) {
                    e.preventDefault();
                    dtAnexos = new DataTransfer();
                    inputAnexos.files = dtAnexos.files;
                    inputAnexos.value = '';
                    errorAnexos.style.display = 'none';
                    refrescarListaAnexos();
                });
            }
        }
    });
</script>
<?php \App\Core\Session::remove('_old_inputs'); ?>
