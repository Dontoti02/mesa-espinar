<div class="py-4 mb-5">
    <div class="mb-4">
        <a href="<?= url('/') ?>" class="text-decoration-none text-muted small d-inline-flex align-items-center gap-1 mb-2">
            <i class="bi bi-arrow-left"></i> Volver al inicio
        </a>
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-2">
            <div>
                <h3 class="fw-bold mb-1" style="color: var(--primary, #0B4F8A);">Todos los Tipos de Trámite y Documentos</h3>
                <p class="text-muted small mb-0">Catálogo completo de trámites y tipos de documento habilitados en nuestra Mesa de Partes Virtual.</p>
            </div>
            <span class="badge bg-light text-primary border border-primary-subtle px-3 py-2">
                <?= count($tramites) ?> <?= count($tramites) === 1 ? 'opción disponible' : 'opciones disponibles' ?>
            </span>
        </div>
    </div>

    <?php if (empty($tramites)): ?>
        <div class="card card-portal p-5 text-center text-muted">
            <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
            No se encontraron tipos de trámite virtuales activos en este momento.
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
</div>
