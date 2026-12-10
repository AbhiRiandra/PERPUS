<div class="d-flex align-items-center justify-content-center" style="min-height: 100vh; padding: 1.5rem; background: #f8fafc;">
    <div class="clean-card p-4 p-sm-5" style="width: 100%; max-width: 480px;">
        <div class="text-center mb-4">
            <div class="brand-icon mx-auto mb-2" style="width: 44px; height: 44px; font-size: 1.3rem;">
                <i class="bi bi-building-add"></i>
            </div>
            <h5 class="fw-bold text-dark mb-1">Pendaftaran Akun Kelurahan</h5>
            <p class="text-muted small mb-0">Satu kelurahan hanya dapat memiliki satu akun. Akun akan aktif setelah diverifikasi Admin.</p>
        </div>

        <?php if ($this->session->flashdata('message')): ?>
            <div class="alert alert-danger border-0 small py-2 px-3 mb-3 d-flex align-items-center" role="alert" style="background: #fef2f2; color: #b91c1c;">
                <i class="bi bi-exclamation-circle-fill me-2"></i>
                <div class="flex-grow-1"><?= $this->session->flashdata('message') ?></div>
            </div>
        <?php endif; ?>

        <?php if (validation_errors()): ?>
            <div class="alert alert-danger border-0 small py-2 px-3 mb-3" role="alert" style="background: #fef2f2; color: #b91c1c;">
                <?= validation_errors('<div>', '</div>') ?>
            </div>
        <?php endif; ?>

        <?php if (empty($kelurahan)): ?>
            <div class="alert alert-light border small text-muted text-center py-3 mb-3">
                Semua data kelurahan yang terdaftar sudah memiliki akun, atau belum ada kelurahan yang ditambahkan oleh Admin.
            </div>
        <?php else: ?>
            <?= form_open('daftar') ?>
                <div class="mb-3">
                    <label for="id_lokasi" class="form-label small fw-semibold text-secondary">Pilih Kelurahan <span class="text-danger">*</span></label>
                    <select name="id_lokasi" id="id_lokasi" class="form-select" required>
                        <option value="">-- Pilih Kelurahan Anda --</option>
                        <?php foreach ($kelurahan as $k): ?>
                            <option value="<?= (int) $k['id'] ?>" <?= set_select('id_lokasi', $k['id']) ?>>
                                <?= html_escape($k['nama_lokasi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="nama" class="form-label small fw-semibold text-secondary">Nama Penanggung Jawab <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="nama" name="nama" maxlength="100" required
                           placeholder="Nama petugas / penanggung jawab kelurahan"
                           value="<?= set_value('nama') ?>">
                </div>

                <div class="mb-3">
                    <label for="no_hp" class="form-label small fw-semibold text-secondary">No. HP / WhatsApp <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="no_hp" name="no_hp" maxlength="20" required
                           placeholder="08xxxxxxxxxx"
                           value="<?= set_value('no_hp') ?>">
                </div>

                <div class="mb-3">
                    <label for="username" class="form-label small fw-semibold text-secondary">Username <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="username" name="username" maxlength="50" required
                           placeholder="Contoh: kel_dasanagung"
                           value="<?= set_value('username') ?>">
                    <div class="form-text text-muted" style="font-size: 0.75rem;">Minimal 4 karakter, hanya huruf, angka, _ atau -</div>
                </div>

                <div class="row g-2 mb-4">
                    <div class="col-sm-6">
                        <label for="password" class="form-label small fw-semibold text-secondary">Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="password" name="password" required minlength="6" placeholder="Min. 6 karakter">
                    </div>
                    <div class="col-sm-6">
                        <label for="password_konfirmasi" class="form-label small fw-semibold text-secondary">Konfirmasi Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="password_konfirmasi" name="password_konfirmasi" required minlength="6" placeholder="Ulangi password">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 fw-medium">
                    Kirim Pendaftaran
                </button>
            <?= form_close() ?>
        <?php endif; ?>

        <div class="text-center mt-4 pt-3 border-top d-flex justify-content-between align-items-center small">
            <a href="<?= base_url('katalog') ?>" class="text-secondary text-decoration-none">
                <i class="bi bi-arrow-left me-1"></i>Katalog
            </a>
            <a href="<?= base_url('login') ?>" class="fw-semibold text-decoration-none">
                Sudah punya akun? Masuk
            </a>
        </div>
    </div>
</div>
