<?php $this->load->view('katalog/_nav'); ?>
<?php
$is_kel     = !empty($kelurahan);
$baseKat    = $is_kel ? 'kelurahan/katalog' : 'katalog';
$flash_ok   = $this->auth_session->get_flash('success', 'kelurahan');
$flash_err  = $this->auth_session->get_flash('error', 'kelurahan');
?>

<main class="container py-4 px-3" style="max-width: 1140px;">
    <?php if ($flash_ok): ?>
        <div class="alert alert-success border-0 small py-2 px-3 mb-3 d-flex align-items-center" style="background: #ecfdf5; color: #047857;">
            <i class="bi bi-check-circle-fill me-2"></i>
            <div class="flex-grow-1"><?= $flash_ok ?></div>
        </div>
    <?php endif; ?>

    <?php if ($flash_err): ?>
        <div class="alert alert-danger border-0 small py-2 px-3 mb-3 d-flex align-items-center" style="background: #fef2f2; color: #b91c1c;">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <div class="flex-grow-1"><?= $flash_err ?></div>
        </div>
    <?php endif; ?>

    <!-- HEADER KATALOG -->
    <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">Katalog Paket Buku Kolektif</h4>
            <p class="text-muted small mb-0">
                Lihat daftar koleksi buku pada setiap paket sebelum mengajukan peminjaman untuk kelurahan Anda.
            </p>
        </div>

        <div class="d-flex align-items-center flex-wrap gap-2">
            <div class="filter-pills">
                <?php foreach (['' => 'Semua', 'tersedia' => 'Tersedia', 'dipinjam' => 'Dipinjam'] as $v => $lbl): ?>
                    <a href="<?= base_url($baseKat . ($v ? '?status=' . $v : '')) ?>" class="filter-pill <?= $status === $v ? 'active' : '' ?>">
                        <?= $lbl ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <input type="search" id="cariKatalog" class="form-control form-control-sm" style="width: 220px;" placeholder="Cari kode / nama paket...">
        </div>
    </div>

    <?php if ($is_kel && !empty($pesan_aktif)): ?>
        <div class="clean-card p-3 mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2" style="border-left: 3px solid #2563eb;">
            <div class="small text-dark">
                <i class="bi bi-info-circle text-primary me-1"></i>
                <?= html_escape($pesan_aktif) ?>
            </div>
            <a href="<?= base_url('kelurahan/permintaan') ?>" class="btn btn-sm btn-outline-primary">Lihat Permintaan Saya &rarr;</a>
        </div>
    <?php endif; ?>

    <!-- GRID PAKET -->
    <?php if (empty($paket)): ?>
        <div class="clean-card">
            <div class="empty-state">
                <div class="empty-state-icon"><i class="bi bi-inbox"></i></div>
                <div class="fw-semibold text-dark mb-1">Tidak ada paket buku</div>
                <div class="text-muted small">Belum ada paket buku yang sesuai dengan filter saat ini.</div>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-3" id="gridKatalog">
            <?php foreach ($paket as $p): ?>
                <?php $sudah_pernah = in_array((int) $p['id'], $pernah_pinjam_ids, TRUE); ?>
                <div class="col-md-6 col-lg-4 katalog-item">
                    <div class="clean-card p-3 h-100 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <span class="paket-code-badge"><?= html_escape($p['kode']) ?></span>
                            <div class="d-flex flex-wrap gap-1 justify-content-end">
                                <?php if ($p['status'] === 'tersedia'): ?>
                                    <span class="badge badge-soft-success">Tersedia</span>
                                <?php else: ?>
                                    <span class="badge badge-soft-warning">Dipinjam</span>
                                <?php endif; ?>
                                <?php if ($sudah_pernah): ?>
                                    <span class="badge badge-soft-secondary">Pernah Dipinjam</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <h6 class="fw-bold text-dark mb-1"><?= html_escape($p['nama']) ?></h6>
                        <p class="text-muted small mb-3 flex-grow-1">
                            <?= $p['deskripsi'] ? html_escape(character_limiter((string) $p['deskripsi'], 90)) : 'Paket koleksi bacaan perpustakaan keliling.' ?>
                        </p>

                        <div class="d-flex justify-content-between align-items-center pt-2 border-top small">
                            <span class="text-muted">
                                <i class="bi bi-book me-1"></i><?= (int) $p['jml_buku'] ?> judul buku
                            </span>
                            <a href="<?= base_url($baseKat . '/detail/' . (int) $p['id']) ?>" class="btn btn-sm btn-outline-primary">
                                Lihat Isi &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var input = document.getElementById('cariKatalog');
    if (input) {
        input.addEventListener('input', function () {
            var q = this.value.toLowerCase();
            document.querySelectorAll('#gridKatalog .katalog-item').forEach(function (el) {
                el.style.display = el.textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none';
            });
        });
    }
});
</script>
