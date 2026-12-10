<?php $this->load->view('katalog/_nav'); ?>
<?php
$flash_ok  = $this->auth_session->get_flash('success', 'kelurahan');
$flash_err = $this->auth_session->get_flash('error', 'kelurahan');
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

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">Permintaan Saya</h4>
            <p class="text-muted small mb-0">Pantau status pengajuan pinjam paket buku, nomor antrean, dan riwayat permintaan kelurahan Anda.</p>
        </div>
        <a href="<?= base_url('kelurahan/katalog') ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-collection me-1"></i>Jelajahi Katalog
        </a>
    </div>

    <!-- PEMINJAMAN AKTIF SAAT INI (JIKA ADA) -->
    <?php if (!empty($pinjam_aktif)): ?>
        <div class="clean-card p-3 mb-4" style="border-left: 3px solid #2563eb;">
            <div class="small fw-semibold text-primary mb-2">
                <i class="bi bi-book-half me-1"></i>Paket yang Sedang Dipinjam Saat Ini
            </div>
            <?php foreach ($pinjam_aktif as $pa): ?>
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 small">
                    <div>
                        <span class="paket-code-badge me-2"><?= html_escape($pa['kode_paket']) ?></span>
                        <strong><?= html_escape($pa['nama_paket']) ?></strong>
                        <span class="text-muted ms-2">Pinjam: <?= tgl_indo($pa['tgl_pinjam']) ?> &bull; Jatuh Tempo: <strong><?= tgl_indo($pa['tgl_jatuh_tempo']) ?></strong></span>
                    </div>
                    <div><?= badge_jatuh_tempo($pa['tgl_jatuh_tempo']) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- TABEL PERMINTAAN SAYA -->
    <div class="clean-card">
        <div class="card-header bg-transparent border-bottom px-4 py-3">
            <h6 class="fw-bold text-dark mb-0">Daftar Pengajuan Peminjaman</h6>
        </div>

        <div class="table-responsive">
            <table class="table table-clean table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Paket</th>
                        <th>Tanggal Ajukan</th>
                        <th>Status</th>
                        <th>Antrean / Keterangan</th>
                        <th class="text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($permintaan)): ?>
                        <tr>
                            <td colspan="5">
                                <div class="empty-state py-4">
                                    <div class="empty-state-icon"><i class="bi bi-inbox"></i></div>
                                    <div class="fw-semibold text-dark mb-1">Belum ada permintaan</div>
                                    <div class="text-muted small mb-3">Pilih paket buku dari katalog untuk mengajukan peminjaman.</div>
                                    <a href="<?= base_url('kelurahan/katalog') ?>" class="btn btn-sm btn-primary">Buka Katalog Paket</a>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($permintaan as $r): ?>
                            <tr>
                                <td class="ps-4">
                                    <a href="<?= base_url('kelurahan/katalog/detail/' . (int) $r->id_paket) ?>" class="text-decoration-none d-inline-flex align-items-center gap-2">
                                        <span class="paket-code-badge"><?= html_escape($r->kode) ?></span>
                                        <span class="fw-semibold text-dark"><?= html_escape($r->nama_paket) ?></span>
                                    </a>
                                </td>
                                <td class="small text-muted"><?= tgl_indo(substr((string) $r->created_at, 0, 10)) ?></td>
                                <td>
                                    <?php if ($r->status === 'menunggu'): ?>
                                        <span class="badge badge-soft-warning">Menunggu</span>
                                    <?php elseif ($r->status === 'disetujui'): ?>
                                        <span class="badge badge-soft-success">Disetujui</span>
                                    <?php elseif ($r->status === 'ditolak'): ?>
                                        <span class="badge badge-soft-danger">Ditolak</span>
                                    <?php else: ?>
                                        <span class="badge badge-soft-secondary">Dibatalkan</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small">
                                    <?php if ($r->status === 'menunggu'): ?>
                                        <span class="badge badge-soft-primary me-1">Antrean #<?= (int) $r->no_antrean ?></span>
                                        <?php if ($r->status_paket === 'dipinjam'): ?>
                                            <span class="text-muted">Paket masih dipinjam kelurahan lain</span>
                                        <?php else: ?>
                                            <span class="text-muted">Menunggu persetujuan petugas</span>
                                        <?php endif; ?>
                                    <?php elseif ($r->status === 'ditolak'): ?>
                                        <span class="text-danger">
                                            <?= $r->catatan ? 'Alasan: ' . html_escape($r->catatan) : 'Ditolak oleh petugas.' ?>
                                        </span>
                                    <?php elseif ($r->status === 'disetujui'): ?>
                                        <span class="text-success">Disetujui pada <?= tgl_indo(substr((string) $r->diproses_at, 0, 10)) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <?php if ($r->status === 'menunggu'): ?>
                                        <?= form_open('kelurahan/permintaan/batalkan/' . (int) $r->id, ['class' => 'd-inline']) ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Batalkan permintaan paket <?= html_escape($r->kode) ?>?');">
                                                Batalkan
                                            </button>
                                        <?= form_close() ?>
                                    <?php else: ?>
                                        <span class="text-muted small">&mdash;</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
