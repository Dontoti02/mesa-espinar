<div class="auth-card">
    <div class="row g-0 align-items-stretch">
        <!-- Panel Visual Institucional -->
        <div class="col-12 col-lg-7">
            <div class="auth-photo-panel">
                <img src="<?= uploadUrl('uploads/config/iestp-espinar.jpg') ?>"
                     alt="Fachada principal del <?= e(config('institucion_nombre', 'IESTP ESPINAR')) ?>">
                <div class="auth-photo-overlay">
                    <div class="mb-2">
                        <span class="badge px-3 py-1 fw-semibold" style="background-color: var(--secondary, #F59E0B); color: #ffffff; border-radius: 20px; font-size: 0.72rem; letter-spacing: 0.4px;">
                            <i class="bi bi-building me-1"></i> MESA DE PARTES DIGITAL
                        </span>
                    </div>
                    <h5 class="fw-bold text-white mb-1 lh-sm"><?= e(config('institucion_nombre', 'IESTP ESPINAR')) ?></h5>
                    <p class="small mb-0 d-none d-lg-block" style="color: rgba(255, 255, 255, 0.88);">
                        Plataforma oficial de gestión, derivación y trazabilidad documentaria institucional.
                    </p>
                </div>
            </div>
        </div>

        <!-- Panel Formulario de Acceso -->
        <div class="col-12 col-lg-5 d-flex flex-column justify-content-center">
            <div class="auth-form-panel">
                <div class="text-center mb-4">
                    <?php $logoPath = config('logo_login') ?: config('logo_principal'); ?>
                    <?php if (!empty($logoPath)): ?>
                        <div class="mb-3">
                            <img src="<?= uploadUrl($logoPath) ?>" alt="<?= e(config('institucion_sigla', 'Logo')) ?>" class="auth-logo" style="max-height: 68px; max-width: 165px; object-fit: contain;">
                        </div>
                    <?php endif; ?>
                    <div class="mb-2">
                        <span class="badge px-3 py-2 text-white fw-bold" style="background-color: var(--primary, #0B4F8A); border-radius: 20px; font-size: 0.76rem; letter-spacing: 0.5px;">
                            INTRANET INSTITUCIONAL
                        </span>
                    </div>
                    <h4 class="fw-bold mb-1" style="color: var(--primary, #0B4F8A);"><?= e(config('institucion_sigla', 'IESTP ESPINAR')) ?></h4>
                    <p class="text-muted small mb-0">Acceso exclusivo para personal y oficinas</p>
                </div>

                <!-- Alertas Flash -->
                <?php if (hasFlash('error')): ?>
                    <div class="alert alert-danger d-flex align-items-center mb-3" role="alert" style="border-radius: 10px; font-size: 0.9rem;">
                        <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                        <div><?= e(flash('error')) ?></div>
                    </div>
                <?php endif; ?>

                <?php if (hasFlash('warning')): ?>
                    <div class="alert alert-warning d-flex align-items-center mb-3" role="alert" style="border-radius: 10px; font-size: 0.9rem;">
                        <i class="bi bi-exclamation-circle-fill me-2 fs-5"></i>
                        <div><?= e(flash('warning')) ?></div>
                    </div>
                <?php endif; ?>

                <?php if (hasFlash('success')): ?>
                    <div class="alert alert-success d-flex align-items-center mb-3" role="alert" style="border-radius: 10px; font-size: 0.9rem;">
                        <i class="bi bi-check-circle-fill me-2 fs-5"></i>
                        <div><?= e(flash('success')) ?></div>
                    </div>
                <?php endif; ?>

                <?php if (hasFlash('info')): ?>
                    <div class="alert alert-info d-flex align-items-center mb-3" role="alert" style="border-radius: 10px; font-size: 0.9rem;">
                        <i class="bi bi-info-circle-fill me-2 fs-5"></i>
                        <div><?= e(flash('info')) ?></div>
                    </div>
                <?php endif; ?>

                <form action="<?= url('/login') ?>" method="POST" autocomplete="off">
                    <?= csrf_field() ?>

                    <div class="form-floating mb-3">
                        <input type="text" 
                               class="form-control" 
                               id="identificador" 
                               name="identificador" 
                               placeholder="Usuario o Correo" 
                               value="<?= e(old('identificador')) ?>" 
                               required 
                               autofocus>
                        <label for="identificador"><i class="bi bi-person me-1"></i> Usuario o Correo</label>
                    </div>

                    <div class="form-floating mb-4 position-relative">
                        <input type="password" 
                               class="form-control" 
                               id="password" 
                               name="password" 
                               placeholder="Contraseña" 
                               required>
                        <label for="password"><i class="bi bi-lock me-1"></i> Contraseña</label>
                        <button type="button" class="password-toggle-btn" id="togglePasswordBtn" title="Mostrar/Ocultar contraseña" tabindex="-1">
                            <i class="bi bi-eye" id="togglePasswordIcon"></i>
                        </button>
                    </div>

                    <button type="submit" class="btn btn-primary-institutional mb-3">
                        <i class="bi bi-box-arrow-in-right fs-5"></i>
                        <span>Acceder al Sistema</span>
                    </button>
                </form>

                <div class="text-center pt-3 border-top mt-2">
                    <a href="<?= url('/tramite') ?>" class="text-decoration-none small text-muted d-inline-flex align-items-center gap-1 hover-primary">
                        <i class="bi bi-arrow-left"></i> Volver a Mesa de Partes Virtual Pública
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const toggleBtn = document.getElementById('togglePasswordBtn');
        const passwordInput = document.getElementById('password');
        const icon = document.getElementById('togglePasswordIcon');

        if (toggleBtn && passwordInput && icon) {
            toggleBtn.addEventListener('click', () => {
                const isPassword = passwordInput.type === 'password';
                passwordInput.type = isPassword ? 'text' : 'password';
                icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
            });
        }
    });
</script>
