<?php $this->load->view('katalog/_nav'); ?>
<?php
$is_kel    = !empty($kelurahan);
$baseKat   = $is_kel ? 'kelurahan/katalog' : 'katalog';
$detailUrl = base_url($baseKat . '/detail/' . (int) $paket['id']);
$flash_ok  = $this->auth_session->get_flash('success', 'kelurahan');
$flash_err = $this->auth_session->get_flash('error', 'kelurahan');
?>

<main class="container py-4 px-3" style="max-width: 1140px;">
    <div class="mb-3">
        <a href="<?= base_url($baseKat) ?>" class="text-decoration-none text-muted small fw-medium d-inline-flex align-items-center gap-1">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Katalog Paket</span>
        </a>
    </div>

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

    <!-- RINGKASAN PAKET & PANEL PENGAJUAN -->
    <div class="clean-card p-4 mb-4">
        <div class="row g-4 align-items-center">
            <div class="col-lg-7">
                <div class="d-flex align-items-start gap-3">
                    <span class="paket-code-badge" style="width:44px;height:44px;font-size:1.15rem;border-radius:10px;">
                        <?= html_escape($paket['kode']) ?>
                    </span>
                    <div>
                        <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                            <h4 class="fw-bold text-dark mb-0"><?= html_escape($paket['nama']) ?></h4>
                            <span class="badge badge-soft-secondary"><?= (int) $paket['jml_buku'] ?> judul buku</span>
                            <?php if ($paket['status'] === 'tersedia'): ?>
                                <span class="badge badge-soft-success">Tersedia di Perpustakaan</span>
                            <?php else: ?>
                                <span class="badge badge-soft-warning">Sedang Dipinjam</span>
                            <?php endif; ?>
                        </div>
                        <p class="text-muted small mb-0">
                            <?= $paket['deskripsi'] ? nl2br(html_escape($paket['deskripsi'])) : 'Paket koleksi buku bacaan untuk layanan kelurahan.' ?>
                        </p>
                        <?php if ($paket['status'] === 'dipinjam' && !empty($aktif['tgl_jatuh_tempo'])): ?>
                            <div class="small text-muted mt-2">
                                <i class="bi bi-calendar-event me-1"></i>Perkiraan kembali: <strong><?= tgl_indo($aktif['tgl_jatuh_tempo']) ?></strong>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="p-3 rounded-3 border bg-light bg-opacity-50">
                    <?php if ($is_kel): ?>
                        <?php if ($warning_request !== NULL): ?>
                            <div class="small text-danger mb-2">
                                <i class="bi bi-exclamation-circle-fill me-1"></i>
                                <?= html_escape($warning_request) ?>
                            </div>
                            <button type="button" class="btn btn-sm btn-secondary w-100" disabled>
                                Tidak Dapat Mengajukan
                            </button>
                        <?php else: ?>
                            <div class="small text-muted mb-2">
                                <?php if ($paket['status'] === 'tersedia'): ?>
                                    Paket tersedia di perpustakaan dan siap diajukan peminjaman.
                                <?php else: ?>
                                    Paket sedang dipinjam kelurahan lain. Pengajuan Anda akan <strong>masuk antrean</strong> dan diproses setelah paket dikembalikan.
                                <?php endif; ?>
                            </div>
                            <?= form_open('kelurahan/permintaan/ajukan/' . (int) $paket['id']) ?>
                                <button type="submit" class="btn btn-primary btn-sm w-100" onclick="return confirm('Ajukan peminjaman untuk Paket <?= html_escape($paket['kode']) ?>?');">
                                    <i class="bi bi-send me-1"></i>
                                    <?= $paket['status'] === 'tersedia' ? 'Ajukan Pinjam Paket' : 'Ajukan Pinjam (Masuk Antrean)' ?>
                                </button>
                            <?= form_close() ?>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="small text-muted mb-2">
                            Ingin meminjam paket ini untuk kelurahan Anda? Masuk dengan akun kelurahan atau daftar terlebih dahulu.
                        </div>
                        <div class="d-flex gap-2">
                            <a href="<?= base_url('login') ?>" class="btn btn-primary btn-sm flex-fill">Masuk</a>
                            <a href="<?= base_url('daftar') ?>" class="btn btn-light border btn-sm flex-fill">Daftar Kelurahan</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- DAFTAR JUDUL BUKU (PENCARIAN + PAGINATION) -->
    <div class="clean-card">
        <div class="card-header bg-transparent border-bottom px-4 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h6 class="fw-bold text-dark mb-0">Daftar Judul Buku</h6>
                <span class="text-muted small">
                    <?php if ($total_buku > 0): ?>
                        Menampilkan <?= $offset + 1 ?>&ndash;<?= min($offset + count($buku), $total_buku) ?> dari <?= $total_buku ?> judul
                        <?= $q !== '' ? 'untuk kata kunci "' . html_escape($q) . '"' : '' ?>
                    <?php else: ?>
                        0 judul ditemukan
                    <?php endif; ?>
                </span>
            </div>

            <form method="get" action="<?= $detailUrl ?>" class="d-flex gap-2">
                <input type="search" name="q" value="<?= html_escape($q) ?>" class="form-control form-control-sm" style="width: 240px;" placeholder="Cari judul, penulis, kategori...">
                <button type="submit" class="btn btn-sm btn-primary">Cari</button>
                <?php if ($q !== ''): ?>
                    <a href="<?= $detailUrl ?>" class="btn btn-sm btn-light border" title="Reset">Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-clean table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 50px;">#</th>
                        <th>Judul Buku</th>
                        <th>Penulis</th>
                        <th>Penerbit</th>
                        <th class="text-center" style="width: 75px;">Tahun</th>
                        <th>Kategori</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($buku)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted small">
                                <?= $q !== '' ? 'Tidak ada buku yang cocok dengan pencarian Anda.' : 'Belum ada daftar judul buku pada paket ini.' ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = $offset + 1; foreach ($buku as $b): ?>
                            <tr>
                                <td class="text-center text-muted small"><?= $no++ ?></td>
                                <td class="fw-semibold text-dark"><?= html_escape($b['judul']) ?></td>
                                <td class="text-muted small"><?= $b['penulis'] ? html_escape((string) $b['penulis']) : '-' ?></td>
                                <td class="text-muted small"><?= $b['penerbit'] ? html_escape((string) $b['penerbit']) : '-' ?></td>
                                <td class="text-center small"><?= $b['tahun'] ? html_escape((string) $b['tahun']) : '-' ?></td>
                                <td>
                                    <?php if ($b['kategori']): ?>
                                        <span class="badge badge-soft-secondary"><?= html_escape((string) $b['kategori']) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_pages > 1): ?>
            <?php
            $qs = $q !== '' ? '&q=' . urlencode($q) : '';
            $start = max(1, $page - 2);
            $end   = min($total_pages, $page + 2);
            ?>
            <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span class="small text-muted">Halaman <?= $page ?> dari <?= $total_pages ?></span>
                <nav aria-label="Navigasi halaman buku">
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= $detailUrl . '?page=' . ($page - 1) . $qs ?>">&laquo;</a>
                        </li>
                        <?php for ($i = $start; $i <= $end; $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="<?= $detailUrl . '?page=' . $i . $qs ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= $detailUrl . '?page=' . ($page + 1) . $qs ?>">&raquo;</a>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    </div>
</main>
