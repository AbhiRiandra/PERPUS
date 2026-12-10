<?php $is_admin = is_admin(); ?>

<!-- =====================================================
     AKUN KELURAHAN & VERIFIKASI PENDAFTARAN
===================================================== -->
<div class="clean-card mb-4">
    <div class="card-header bg-transparent border-bottom px-4 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h5 class="fw-bold text-dark mb-0"><?= $is_admin ? 'Verifikasi & Akun Kelurahan' : 'Daftar Akun Kelurahan' ?></h5>
            <span class="text-muted small">
                <?= $is_admin ? 'Verifikasi pendaftaran akun kelurahan baru atau reset password akun yang lupa.' : 'Bantu reset password akun kelurahan yang lupa kata sandi.' ?>
            </span>
        </div>

        <div class="filter-pills">
            <?php foreach (['' => 'Semua', 'menunggu' => 'Menunggu', 'aktif' => 'Aktif', 'ditolak' => 'Ditolak'] as $v => $lbl): ?>
                <a href="<?= role_url('pengguna' . ($v ? '?status=' . $v : '')) ?>" class="filter-pill <?= $status === $v ? 'active' : '' ?>">
                    <?= $lbl ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-clean table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Kelurahan</th>
                        <th>Penanggung Jawab</th>
                        <th>Username</th>
                        <th>No. HP</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($kelurahan)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted small">
                                Tidak ada data akun kelurahan.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($kelurahan as $k): ?>
                            <tr>
                                <td class="ps-4 fw-semibold text-dark"><?= html_escape($k['nama_lokasi'] ?: '-') ?></td>
                                <td><?= html_escape($k['nama']) ?></td>
                                <td class="text-muted small"><code><?= html_escape($k['username']) ?></code></td>
                                <td class="text-muted small"><?= $k['no_hp'] ? html_escape($k['no_hp']) : '-' ?></td>
                                <td>
                                    <?php if ($k['status_akun'] === 'menunggu'): ?>
                                        <span class="badge badge-soft-warning">Menunggu</span>
                                    <?php elseif ($k['status_akun'] === 'aktif'): ?>
                                        <span class="badge badge-soft-success">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge badge-soft-danger">Ditolak</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex align-items-center gap-1 flex-wrap justify-content-end">
                                        <?php if ($is_admin && $k['status_akun'] === 'menunggu'): ?>
                                            <?= form_open(role_route('pengguna/verifikasi/' . (int) $k['id']), ['class' => 'd-inline']) ?>
                                                <input type="hidden" name="status_akun" value="aktif">
                                                <button type="submit" class="btn btn-sm btn-primary" onclick="return confirm('Setujui dan aktifkan akun kelurahan ini?');">
                                                    Setujui
                                                </button>
                                            <?= form_close() ?>

                                            <?= form_open(role_route('pengguna/verifikasi/' . (int) $k['id']), ['class' => 'd-inline']) ?>
                                                <input type="hidden" name="status_akun" value="ditolak">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Tolak pendaftaran kelurahan ini?');">
                                                    Tolak
                                                </button>
                                            <?= form_close() ?>
                                        <?php endif; ?>

                                        <?php if ($is_admin && $k['status_akun'] === 'ditolak'): ?>
                                            <?= form_open(role_route('pengguna/verifikasi/' . (int) $k['id']), ['class' => 'd-inline']) ?>
                                                <input type="hidden" name="status_akun" value="aktif">
                                                <button type="submit" class="btn btn-sm btn-outline-primary">Aktifkan</button>
                                            <?= form_close() ?>

                                            <?= form_open(role_route('pengguna/hapus_ditolak/' . (int) $k['id']), ['class' => 'd-inline']) ?>
                                                <button type="submit" class="btn btn-sm btn-light border text-danger" onclick="return confirm('Hapus akun ditolak ini agar kelurahan bisa mendaftar ulang?');" title="Hapus">
                                                    <i class="bi bi-trash3"></i>
                                                </button>
                                            <?= form_close() ?>
                                        <?php endif; ?>

                                        <?php if ($k['status_akun'] === 'aktif'): ?>
                                            <button type="button"
                                                    class="btn btn-sm btn-light border"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalResetPassword"
                                                    data-user-id="<?= (int) $k['id'] ?>"
                                                    data-user-label="<?= html_escape($k['nama'] . ' (' . $k['username'] . ')') ?>">
                                                <i class="bi bi-key me-1"></i>Reset Password
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- =====================================================
     AKUN PETUGAS (KHUSUS ADMIN)
===================================================== -->
<?php if ($is_admin): ?>
<div class="clean-card">
    <div class="card-header bg-transparent border-bottom px-4 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h5 class="fw-bold text-dark mb-0">Akun Petugas Perpustakaan</h5>
            <span class="text-muted small">Kelola akun petugas yang memproses permintaan dan sirkulasi paket buku</span>
        </div>

        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#formTambahPetugas">
            <i class="bi bi-plus-lg me-1"></i>Tambah Petugas
        </button>
    </div>

    <div class="collapse border-bottom bg-light bg-opacity-50 p-4" id="formTambahPetugas">
        <?= form_open(role_route('pengguna/tambah_petugas'), ['class' => 'row g-2']) ?>
            <div class="col-md-3">
                <input type="text" name="nama" class="form-control form-control-sm" placeholder="Nama lengkap petugas *" required maxlength="100">
            </div>
            <div class="col-md-3">
                <input type="text" name="username" class="form-control form-control-sm" placeholder="Username *" required minlength="4" maxlength="50">
            </div>
            <div class="col-md-2">
                <input type="password" name="password" class="form-control form-control-sm" placeholder="Password (min. 6) *" required minlength="6">
            </div>
            <div class="col-md-2">
                <input type="text" name="no_hp" class="form-control form-control-sm" placeholder="No. HP (opsional)" maxlength="20">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">Simpan</button>
            </div>
        <?= form_close() ?>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-clean table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Nama Petugas</th>
                        <th>Username</th>
                        <th>No. HP</th>
                        <th class="text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($petugas)): ?>
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted small">Belum ada akun petugas.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($petugas as $pt): ?>
                            <tr>
                                <td class="ps-4 fw-semibold text-dark"><?= html_escape($pt['nama']) ?></td>
                                <td class="text-muted small"><code><?= html_escape($pt['username']) ?></code></td>
                                <td class="text-muted small"><?= $pt['no_hp'] ? html_escape($pt['no_hp']) : '-' ?></td>
                                <td class="text-end pe-4">
                                    <button type="button"
                                            class="btn btn-sm btn-light border"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalResetPassword"
                                            data-user-id="<?= (int) $pt['id'] ?>"
                                            data-user-label="<?= html_escape($pt['nama'] . ' (' . $pt['username'] . ')') ?>">
                                        <i class="bi bi-key me-1"></i>Reset Password
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- MODAL RESET PASSWORD -->
<div class="modal fade" id="modalResetPassword" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <?= form_open('', ['id' => 'formResetPassword']) ?>
                <div class="modal-header border-bottom">
                    <h6 class="modal-title fw-bold">Reset Password</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="small text-muted mb-3">
                        Atur password baru untuk akun: <strong id="resetUserLabel" class="text-dark">-</strong>
                    </div>
                    <label class="form-label small fw-medium text-muted">Password Baru <span class="text-danger">*</span></label>
                    <input type="text" name="password_baru" class="form-control form-control-sm" required minlength="6" placeholder="Minimal 6 karakter">
                    <div class="form-text small">Sampaikan password baru ini secara langsung ke pemilik akun.</div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary">Simpan Password</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('modalResetPassword');
    var form  = document.getElementById('formResetPassword');
    var label = document.getElementById('resetUserLabel');
    var baseAction = "<?= role_url('pengguna/reset_password/') ?>";

    if (modal && form && label) {
        modal.addEventListener('show.bs.modal', function (event) {
            var btn = event.relatedTarget;
            var uid = btn.getAttribute('data-user-id');
            var ulbl = btn.getAttribute('data-user-label');
            form.setAttribute('action', baseAction + uid);
            label.textContent = ulbl;
        });
    }
});
</script>
