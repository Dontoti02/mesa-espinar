<div class="row align-items-center py-4 py-lg-5 mb-4">
    <div class="col-12 col-lg-7">
        <span class="badge px-3 py-2 text-white fw-bold mb-3" style="background-color: var(--secondary, #F59E0B); border-radius: 20px; font-size: 0.8rem;">
            ATENCIÓN CIUDADANA DIGITAL
        </span>
        <h1 class="display-5 fw-bold mb-3" style="color: var(--primary, #0B4F8A); letter-spacing: -1px;">
            Mesa de Partes Virtual Institucional
        </h1>
        <p class="lead text-muted mb-4">
            Bienvenido a la plataforma digital de recepción documental del <strong><?= e(config('institucion_nombre', 'IESTP ESPINAR')) ?></strong>. Presenta tus solicitudes, documentos y realiza el seguimiento de tus trámites en línea desde cualquier dispositivo.
        </p>
        <div class="d-flex flex-wrap gap-3">
            <a href="<?= url('/tramite') ?>" class="btn btn-primary-portal px-4 py-3 fs-6 d-inline-flex align-items-center gap-2">
                <i class="bi bi-file-earmark-plus-fill fs-5"></i>
                <span>Presentar un Nuevo Trámite</span>
            </a>
            <a href="<?= url('/consulta') ?>" class="btn btn-outline-secondary px-4 py-3 fs-6 fw-semibold d-inline-flex align-items-center gap-2" style="border-radius: 8px;">
                <i class="bi bi-search fs-5"></i>
                <span>Consultar Estado de Expediente</span>
            </a>
        </div>
    </div>
    <div class="col-12 col-lg-5 mt-4 mt-lg-0">
        <div class="card card-portal border-0 shadow overflow-hidden" style="background: #ffffff;">
            <div class="position-relative" style="aspect-ratio: 16 / 10; overflow: hidden; background-color: #e2e8f0;">
                <img src="<?= uploadUrl('uploads/config/iestp-espinar.jpg') ?>"
                     alt="Fachada principal del <?= e(config('institucion_nombre', 'IESTP ESPINAR')) ?>"
                     class="w-100 h-100"
                     style="object-fit: cover; object-position: center 62%; display: block;"
                     loading="eager">
                <div class="position-absolute bottom-0 start-0 end-0 px-3 py-2 d-flex align-items-center justify-content-between"
                     style="background: linear-gradient(to top, rgba(15, 23, 42, 0.82) 0%, rgba(15, 23, 42, 0.35) 65%, transparent 100%);">
                    <span class="text-white small fw-semibold">
                        <i class="bi bi-geo-alt-fill text-warning me-1"></i>Sede Principal • <?= e(config('institucion_sigla', 'IESTP ESPINAR')) ?>
                    </span>
                </div>
            </div>
            <div class="p-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                         style="width: 44px; height: 44px; background-color: var(--primary-subtle, rgba(11,79,138,0.1)); color: var(--primary, #0B4F8A);">
                        <i class="bi bi-clock-history fs-5"></i>
                    </div>
                    <div class="text-start">
                        <h6 class="fw-bold mb-0 text-dark">Horario de Recepción</h6>
                        <small class="text-muted"><?= e(config('institucion_horario', 'Lunes a Viernes de 08:00 a.m. a 04:30 p.m.')) ?></small>
                    </div>
                </div>
                <div class="p-3 bg-light rounded border text-start small text-muted">
                    <div class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Los documentos ingresados después del horario oficial se consideran recepcionados al siguiente día hábil.</div>
                    <div><i class="bi bi-shield-check text-primary me-2"></i>Emisión inmediata de cargo oficial de recepción en formato PDF con código QR.</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tipos de Documento / Trámites Frecuentes -->
<div class="mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--primary, #0B4F8A);">Tipos de Documento / Trámites Frecuentes</h4>
            <p class="text-muted small mb-0">Selecciona el tipo de documento o trámite que vas a presentar de forma virtual.</p>
        </div>
    </div>

    <?php if (empty($tramites)): ?>
        <div class="card card-portal p-4 text-center text-muted small">
            No hay tipos de trámite virtuales activos en este momento.
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($tramites as $t): ?>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card card-portal p-4 h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge bg-light text-primary border border-primary-subtle fw-bold">
                                    <?= e($t['codigo']) ?>
                                </span>
                                <?php if (!empty($t['requiere_pago'])): ?>
                                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle small">
                                        S/ <?= number_format((float)$t['monto'], 2) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle small">
                                        Gratuito
                                    </span>
                                <?php endif; ?>
                            </div>
                            <h6 class="fw-bold text-dark mb-2"><?= e($t['nombre']) ?></h6>
                            <p class="small text-muted mb-3">
                                <?= e($t['descripcion'] ?: 'Presentación de solicitud formal con documentos de sustento.') ?>
                            </p>
                        </div>
                        <div>
                            <a href="<?= url('/tramite?tipo=' . $t['id']) ?>" class="btn btn-outline-primary btn-sm w-100 fw-semibold">
                                Iniciar Trámite <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="text-center mt-4">
        <a href="<?= url('/tramites') ?>" class="btn btn-primary-portal px-4 py-2 d-inline-flex align-items-center gap-2">
            <span>Ver más trámites</span>
            <i class="bi bi-arrow-right"></i>
        </a>
    </div>
</div>

<?php $androidApp = androidAppInfo(); ?>
<?php if ($androidApp): ?>
<!-- Descarga Segura de App Móvil (Solo Android) -->
<div class="mb-5">
    <div class="card card-portal border-0 shadow-sm overflow-hidden" style="background: linear-gradient(135deg, #ffffff 0%, #f8fafc 60%, #f0fdf4 100%); border: 1px solid #e2e8f0 !important;">
        <div class="p-4 p-md-5">
            <div class="row align-items-center g-4">
                <div class="col-12 col-lg-8">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        <span class="badge px-3 py-2 fw-bold" style="background-color: #dcfce7; color: #166534; border: 1px solid #bbf7d0; border-radius: 20px; font-size: 0.76rem;">
                            <i class="bi bi-android2 me-1"></i> APP OFICIAL • SOLO PARA ANDROID
                        </span>
                        <span class="badge bg-light text-secondary border px-2 py-1" style="font-size: 0.74rem;">
                            <i class="bi bi-shield-lock-fill text-success me-1"></i> Descarga directa segura
                        </span>
                    </div>
                    <h4 class="fw-bold mb-2" style="color: var(--primary, #0B4F8A);">
                        Presenta tus solicitudes desde nuestra App Móvil
                    </h4>
                    <p class="text-muted mb-3">
                        Descarga la aplicación oficial de <strong><?= e(config('institucion_sigla', 'IESTP ESPINAR')) ?></strong> en tu celular Android para presentar trámites, adjuntar fotos desde tu cámara o documentos PDF y hacer seguimiento en tiempo real.
                    </p>
                    <div class="d-flex flex-wrap gap-3 small text-muted">
                        <span><i class="bi bi-phone text-success me-1"></i> <strong>Plataforma:</strong> Solo Android</span>
                        <span><i class="bi bi-hdd text-primary me-1"></i> <strong>Peso:</strong> <?= e($androidApp['size_human']) ?></span>
                        <span><i class="bi bi-calendar-check text-primary me-1"></i> <strong>Actualizado:</strong> <?= e($androidApp['updated_at']) ?></span>
                    </div>
                </div>
                <div class="col-12 col-lg-4 text-center">
                    <a href="<?= e($androidApp['download_url']) ?>"
                       class="btn btn-success fw-semibold w-100 py-3 px-4 d-inline-flex align-items-center justify-content-center gap-2 shadow-sm mb-2"
                       style="border-radius: 10px; background-color: #15803d; border-color: #15803d;">
                        <i class="bi bi-android2 fs-5"></i>
                        <span>Descargar App Android (.apk)</span>
                    </a>
                    <button type="button"
                            class="btn btn-link btn-sm text-decoration-none fw-semibold p-0 mb-2"
                            style="color: var(--primary, #0B4F8A);"
                            data-bs-toggle="modal"
                            data-bs-target="#modalGuiaAppAndroid">
                        <i class="bi bi-question-circle me-1"></i> ¿Cómo instalar en Android?
                    </button>
                    <div class="text-muted" style="font-size: 0.75rem;">
                        <i class="bi bi-info-circle me-1"></i> Exclusiva para dispositivos Android (no disponible para iPhone / iOS).
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Guía de Instalación Android -->
<div class="modal fade" id="modalGuiaAppAndroid" tabindex="-1" aria-labelledby="modalGuiaAppAndroidLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius: 16px;">
            <div class="modal-header border-bottom">
                <h6 class="modal-title fw-bold d-flex align-items-center gap-2" id="modalGuiaAppAndroidLabel" style="color: var(--primary, #0B4F8A);">
                    <i class="bi bi-android2 text-success fs-5"></i>
                    <span>Guía de Instalación (Android)</span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body small">
                <div class="alert alert-light border small mb-3">
                    <i class="bi bi-shield-check text-success me-1"></i>
                    Esta aplicación es oficial del <strong><?= e(config('institucion_sigla', 'IESTP ESPINAR')) ?></strong> y solo es compatible con teléfonos y tablets <strong>Android</strong>.
                </div>

                <ol class="ps-3 mb-0 text-dark" style="line-height: 1.65;">
                    <li class="mb-2">Pulsa en <strong>Descargar App Android (.apk)</strong> para obtener el archivo <code><?= e($androidApp['download_name']) ?></code> (<?= e($androidApp['size_human']) ?>).</li>
                    <li class="mb-2">Al terminar la descarga, abre el archivo desde la barra de notificaciones o desde tu carpeta <strong>Descargas</strong>.</li>
                    <li>Si Android muestra un aviso de seguridad, entra a <strong>Configuración</strong>, habilita <em>"Permitir desde esta fuente"</em> para tu navegador y toca <strong>Instalar</strong>.</li>
                </ol>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                <a href="<?= e($androidApp['download_url']) ?>" class="btn btn-success btn-sm fw-semibold" style="background-color: #15803d; border-color: #15803d;">
                    <i class="bi bi-download me-1"></i> Descargar APK
                </a>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
