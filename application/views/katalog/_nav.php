<?php
$is_kel     = !empty($kelurahan);
$katalogUrl = $is_kel ? base_url('kelurahan/katalog') : base_url('katalog');
?>
<header class="bg-white border-bottom sticky-top" style="z-index: 1020;">
    <div class="container py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2" style="max-width: 1140px;">
        <a href="<?= $katalogUrl ?>" class="d-flex align-items-center gap-2 text-decoration-none text-dark">
            <div class="brand-icon" style="width: 32px; height: 32px; font-size: 1rem;">
                <i class="bi bi-book"></i>
            </div>
            <div>
                <span class="fw-bold d-block lh-1" style="font-size: 0.95rem;">SI-PUSTAKA</span>
                <small class="text-muted" style="font-size: 0.72rem;">DIARPUS Kota Mataram</small>
            </div>
        </a>

        <div class="d-flex align-items-center flex-wrap gap-2">
            <a href="<?= $katalogUrl ?>" class="btn btn-sm <?= ($nav_active ?? '') === 'katalog' ? 'btn-primary' : 'btn-light border' ?>">
                <i class="bi bi-collection me-1"></i>Katalog Paket
            </a>

            <?php if ($is_kel): ?>
                <a href="<?= base_url('kelurahan/permintaan') ?>" class="btn btn-sm <?= ($nav_active ?? '') === 'permintaan' ? 'btn-primary' : 'btn-light border' ?>">
                    <i class="bi bi-inbox me-1"></i>Permintaan Saya
                </a>
                <span class="small text-muted d-none d-md-inline ms-1">
                    <strong><?= html_escape($kelurahan['nama']) ?></strong>
                </span>
                <a href="<?= base_url('kelurahan/logout') ?>" class="btn btn-sm btn-light border text-danger" onclick="return confirm('Keluar dari akun kelurahan?');">
                    <i class="bi bi-box-arrow-right me-1"></i>Keluar
                </a>
            <?php else: ?>
                <a href="<?= base_url('daftar') ?>" class="btn btn-sm btn-light border">Daftar Kelurahan</a>
                <a href="<?= base_url('login') ?>" class="btn btn-sm btn-outline-primary">Masuk</a>
            <?php endif; ?>
        </div>
    </div>
</header>
