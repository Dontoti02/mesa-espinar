<?php
$validationErrors = \App\Core\Session::get('_validation_errors', []);
\App\Core\Session::remove('_validation_errors');
$tipoDocIdentidadOld = old('tipo_documento', 'DNI');
?>

<div class="mb-4">
    <a href="<?= url('/expedientes') ?>" class="text-decoration-none text-muted small d-inline-flex align-items-center gap-1 mb-2">
        <i class="bi bi-arrow-left"></i> Volver a la bandeja
    </a>
    <h4 class="fw-bold mb-1" style="color: var(--primary, #0B4F8A);">Registro de Trámite Presencial (Mesa de Partes)</h4>
    <p class="text-muted small mb-0">Recepción de documentación física presentada en ventanilla institucional.</p>
</div>

<div class="card card-custom p-4" style="max-width: 900px;">
    <form action="<?= url('/expedientes') ?>" method="POST" enctype="multipart/form-data" autocomplete="off">
        <?= csrf_field() ?>

        <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
            <i class="bi bi-person-lines-fill me-2"></i> 1. Datos del Solicitante
        </h6>

        <div class="row g-3 mb-3">
            <div class="col-12 col-md-4">
                <label class="form-label fw-semibold">Tipo de Persona <span class="text-danger">*</span></label>
                <select name="tipo_persona" id="tipoPersonaSelect" class="form-select" required>
                    <option value="NATURAL" <?= (old('tipo_persona') === 'NATURAL') ? 'selected' : '' ?>>Persona Natural</option>
                    <option value="JURIDICA" <?= (old('tipo_persona') === 'JURIDICA') ? 'selected' : '' ?>>Persona Jurídica (Empresa/Institución)</option>
                </select>
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label fw-semibold">Tipo Doc. <span class="text-danger">*</span></label>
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
                <label class="form-label fw-semibold">Nombres <span class="text-danger">*</span></label>
                <input type="text" 
                       class="form-control <?= isset($validationErrors['nombres']) ? 'is-invalid' : '' ?>" 
                       name="nombres" 
                       id="nombresInput"
                       value="<?= e(old('nombres')) ?>">
                <?php if (isset($validationErrors['nombres'])): ?>
                    <div class="invalid-feedback"><?= e($validationErrors['nombres'][0]) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label fw-semibold">Apellidos <span class="text-danger">*</span></label>
                <input type="text" 
                       class="form-control" 
                       name="apellidos" 
                       id="apellidosInput"
                       value="<?= e(old('apellidos')) ?>">
            </div>
        </div>

        <div class="mb-3" id="campoPersonaJuridica" style="display: none;">
            <label class="form-label fw-semibold">Razón Social <span class="text-danger">*</span></label>
            <input type="text" 
                   class="form-control" 
                   name="razon_social" 
                   id="razonSocialInput"
                   value="<?= e(old('razon_social')) ?>" 
                   placeholder="Nombre oficial de la empresa o entidad">
        </div>

        <div class="row g-3 mb-4">
            <div class="col-12 col-md-4">
                <label class="form-label fw-semibold">Correo Electrónico <span class="text-danger">*</span></label>
                <input type="email" 
                       class="form-control <?= isset($validationErrors['correo']) ? 'is-invalid' : '' ?>" 
                       id="correoInput"
                       name="correo" 
                       value="<?= e(old('correo')) ?>" 
                       required>
                <?php if (isset($validationErrors['correo'])): ?>
                    <div class="invalid-feedback"><?= e($validationErrors['correo'][0]) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label fw-semibold">Teléfono / Celular</label>
                <input type="tel" 
                       class="form-control <?= isset($validationErrors['telefono']) ? 'is-invalid' : '' ?>" 
                       id="inputTelefono"
                       name="telefono" 
                       inputmode="numeric"
                       pattern="[0-9]{6,15}"
                       autocomplete="tel"
                       maxlength="15"
                       value="<?= e(old('telefono')) ?>" 
                       placeholder="Ej. 984123456"
                       title="Ingrese solo números (6 a 15 dígitos)"
                       oninput="this.value = this.value.replace(/\D/g, '')">
                <?php if (isset($validationErrors['telefono'])): ?>
                    <div class="invalid-feedback"><?= e($validationErrors['telefono'][0]) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label fw-semibold">Dirección</label>
                <input type="text" class="form-control" id="direccionInput" name="direccion" value="<?= e(old('direccion')) ?>" placeholder="Ciudad, calle, número">
            </div>
        </div>

        <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
            <i class="bi bi-file-earmark-text me-2"></i> 2. Detalle del Documento
        </h6>

        <div class="row g-3 mb-3">
            <div class="col-12 col-md-6">
                <label class="form-label fw-semibold">Tipo de Trámite <span class="text-danger">*</span></label>
                <select name="tipo_tramite_id" class="form-select" required>
                    <option value="">-- Seleccionar Trámite --</option>
                    <?php foreach ($tiposTramite as $tt): ?>
                        <option value="<?= $tt['id'] ?>" <?= (old('tipo_tramite_id') == $tt['id']) ? 'selected' : '' ?>>
                            <?= e($tt['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label fw-semibold">Prioridad <span class="text-danger">*</span></label>
                <select name="prioridad_id" class="form-select" required>
                    <?php foreach ($prioridades as $pr): ?>
                        <option value="<?= $pr['id'] ?>" <?= (old('prioridad_id', 1) == $pr['id']) ? 'selected' : '' ?>>
                            <?= e($pr['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label fw-semibold">Nº de Folios <span class="text-danger">*</span></label>
                <input type="number" class="form-control" name="folios" value="<?= e(old('folios', 1)) ?>" min="1" required>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Asunto del Trámite <span class="text-danger">*</span></label>
            <input type="text" 
                   class="form-control <?= isset($validationErrors['asunto']) ? 'is-invalid' : '' ?>" 
                   name="asunto" 
                   placeholder="Ej. Solicito emisión de constancia de egresado" 
                   value="<?= e(old('asunto')) ?>" 
                   required>
            <?php if (isset($validationErrors['asunto'])): ?>
                <div class="invalid-feedback"><?= e($validationErrors['asunto'][0]) ?></div>
            <?php endif; ?>
        </div>

        <div class="mb-4">
            <label class="form-label fw-semibold">Descripción o Fundamentación</label>
            <textarea class="form-control" name="descripcion" rows="3" placeholder="Detalle adicional de la solicitud o exposición de motivos..."><?= e(old('descripcion')) ?></textarea>
        </div>

        <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
            <i class="bi bi-paperclip me-2"></i> 3. Documentación Digitalizada
        </h6>

        <div class="row g-3 mb-4">
            <div class="col-12 col-md-6">
                <label class="form-label fw-semibold">Documento Principal (FUT / Oficio / Carta / Informe) <span class="text-danger">*</span></label>
                <input type="file" 
                       class="form-control <?= isset($validationErrors['archivo_principal']) ? 'is-invalid' : '' ?>" 
                       id="inputArchivoPrincipal"
                       name="archivo_principal" 
                       accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.jfif,.png,.webp,image/jpeg,image/png,image/webp" 
                       required>
                <small class="text-muted d-block mt-1">Formatos admitidos: PDF, Word (DOC/DOCX), Excel (XLS/XLSX) e imágenes (JPG, JPEG, PNG, WEBP). Máx. 25 MB.</small>
                <?php if (isset($validationErrors['archivo_principal'])): ?>
                    <div class="invalid-feedback"><?= e($validationErrors['archivo_principal'][0]) ?></div>
                <?php endif; ?>
                <div id="previewArchivoPrincipal" class="mt-2" style="display: none;"></div>
                <div id="alertaErrorPrincipal" class="alert alert-danger py-1 px-2 small mt-2" style="display: none;"></div>
            </div>

            <div class="col-12 col-md-6">
                <label class="form-label fw-semibold">Documentos Anexos (Opcional)</label>
                <input type="file" class="form-control" id="inputAnexos" name="anexos[]" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.jfif,.png,.webp,image/jpeg,image/png,image/webp">
                <small class="text-muted d-block mt-1">Puedes adjuntar boletas, recibos de pago, DNI escaneado o fotos (PDF, Word, Excel, JPG, JPEG, PNG, WEBP; máx. 25 MB por archivo).</small>
                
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

        <div class="d-flex align-items-center gap-2 pt-3 border-top">
            <button type="submit" class="btn btn-primary-custom px-4 py-2">
                <i class="bi bi-check-circle-fill me-1"></i> Generar Expediente y Registrar
            </button>
            <a href="<?= url('/expedientes') ?>" class="btn btn-outline-secondary px-4 py-2">
                Cancelar
            </a>
        </div>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const tipoPersonaSelect = document.getElementById('tipoPersonaSelect');
        const camposNatural = document.getElementById('camposPersonaNatural');
        const campoJuridica = document.getElementById('campoPersonaJuridica');
        const tipoDocSelect = document.getElementById('tipoDocSelect');
        const numDocInput = document.getElementById('numDocInput');
        const btnBuscarDoc = document.getElementById('btnBuscarDoc');
        const estadoBusquedaDoc = document.getElementById('estadoBusquedaDoc');
        const nombresInput = document.getElementById('nombresInput');
        const apellidosInput = document.getElementById('apellidosInput');
        const razonSocialInput = document.getElementById('razonSocialInput');
        const correoInput = document.getElementById('correoInput');
        const telefonoInput = document.getElementById('inputTelefono');
        const direccionInput = document.getElementById('direccionInput');
        const csrfInput = document.querySelector('input[name="_csrf_token"]');

        function actualizarTipoDoc() {
            if (tipoDocSelect.value === 'DNI') {
                numDocInput.maxLength = 8;
                numDocInput.placeholder = 'Ej. 77088658 (8 dígitos)';
            } else if (tipoDocSelect.value === 'RUC') {
                numDocInput.maxLength = 11;
                numDocInput.placeholder = 'Ej. 20490000001 (11 dígitos)';
            } else if (tipoDocSelect.value === 'CE') {
                numDocInput.maxLength = 12;
                numDocInput.placeholder = 'Carné de Extranjería';
            } else {
                numDocInput.maxLength = 20;
                numDocInput.placeholder = 'Número de Documento';
            }
        }

        function togglePersona(preservarDatos = false) {
            if (tipoPersonaSelect.value === 'JURIDICA') {
                camposNatural.style.display = 'none';
                campoJuridica.style.display = 'block';
                if (!preservarDatos) {
                    tipoDocSelect.value = 'RUC';
                    if (!nombresInput.value.trim()) {
                        nombresInput.value = 'Representante';
                    }
                }
            } else {
                camposNatural.style.display = 'flex';
                campoJuridica.style.display = 'none';
                if (!preservarDatos) {
                    if (tipoDocSelect.value === 'RUC') {
                        tipoDocSelect.value = 'DNI';
                    }
                    if (nombresInput.value === 'Representante') {
                        nombresInput.value = '';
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
            if (tipoPersonaSelect.value === 'JURIDICA') {
                nombresInput.value = 'Representante';
                if (razonSocialInput) razonSocialInput.value = '';
            } else {
                nombresInput.value = '';
                if (apellidosInput) apellidosInput.value = '';
            }
            if (correoInput) correoInput.value = '';
            if (telefonoInput) telefonoInput.value = '';
            if (direccionInput) direccionInput.value = '';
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
            const tipo = (tipoDocSelect.value || 'DNI').toUpperCase();
            const numero = (numDocInput.value || '').trim();
            const clave = tipo + ':' + numero;

            if (!documentoListoParaBuscar(tipo, numero)) {
                if (forzar) {
                    const msg = tipo === 'DNI'
                        ? 'Ingresa los 8 dígitos del DNI para buscar datos registrados.'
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
                        tipoPersonaSelect.value = s.tipo_persona;
                        togglePersona(true);
                    }

                    if (tipoPersonaSelect.value === 'JURIDICA') {
                        if (razonSocialInput) {
                            razonSocialInput.value = s.razon_social || '';
                            resaltarCampo(razonSocialInput);
                        }
                        nombresInput.value = s.nombres || 'Representante';
                    } else {
                        nombresInput.value = s.nombres || '';
                        resaltarCampo(nombresInput);
                        if (apellidosInput) {
                            apellidosInput.value = s.apellidos || '';
                            resaltarCampo(apellidosInput);
                        }
                    }

                    if (correoInput) {
                        correoInput.value = s.correo || '';
                        resaltarCampo(correoInput);
                    }
                    if (telefonoInput) {
                        telefonoInput.value = (s.telefono || '').replace(/\D/g, '');
                        resaltarCampo(telefonoInput);
                    }
                    if (direccionInput) {
                        direccionInput.value = s.direccion || '';
                        resaltarCampo(direccionInput);
                    }

                    datosAutocompletados = true;
                    ultimoDocAutocompletado = clave;
                    mostrarEstadoBusqueda('<i class="bi bi-check-circle-fill me-1"></i> Datos encontrados y completados automáticamente.', 'text-success fw-medium');
                } else {
                    if (ultimoDocAutocompletado && ultimoDocAutocompletado !== clave) {
                        limpiarDatosAutocompletados();
                    }
                    mostrarEstadoBusqueda('<i class="bi bi-info-circle me-1"></i> No hay trámites previos con este documento.', 'text-muted');
                }
            } catch (err) {
                if (err.name !== 'AbortError') {
                    mostrarEstadoBusqueda('', 'text-muted');
                }
            } finally {
                if (btnBuscarDoc) btnBuscarDoc.disabled = false;
            }
        }

        tipoDocSelect.addEventListener('change', () => {
            actualizarTipoDoc();
            ultimoDocConsultado = null;
            if (datosAutocompletados) {
                limpiarDatosAutocompletados();
            }
            mostrarEstadoBusqueda('', 'text-muted');
            if (numDocInput && (tipoDocSelect.value === 'DNI' || tipoDocSelect.value === 'RUC')) {
                numDocInput.value = numDocInput.value.replace(/\D/g, '').slice(0, numDocInput.maxLength);
            }
        });

        if (numDocInput) {
            numDocInput.addEventListener('input', function() {
                if (tipoDocSelect.value === 'DNI' || tipoDocSelect.value === 'RUC') {
                    this.value = this.value.replace(/\D/g, '');
                }

                const tipo = (tipoDocSelect.value || 'DNI').toUpperCase();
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
                const tipo = (tipoDocSelect.value || 'DNI').toUpperCase();
                const numero = numDocInput.value.trim();
                if (documentoListoParaBuscar(tipo, numero)) {
                    buscarDatosSolicitante(false);
                }
            });
        }

        if (btnBuscarDoc) {
            btnBuscarDoc.addEventListener('click', () => buscarDatosSolicitante(true));
        }

        tipoPersonaSelect.addEventListener('change', () => {
            ultimoDocConsultado = null;
            if (datosAutocompletados) {
                limpiarDatosAutocompletados();
            }
            mostrarEstadoBusqueda('', 'text-muted');
            togglePersona(false);
        });
        togglePersona(true);
        if (tipoPersonaSelect.value === 'JURIDICA' && !nombresInput.value.trim()) {
            nombresInput.value = 'Representante';
        }

        // Gestión de archivos adjuntos con DataTransfer y vista previa de documento principal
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
