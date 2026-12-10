<!-- =====================================================
     PERMINTAAN MENUNGGU DIPROSES
===================================================== -->
<div class="clean-card mb-4">
    <div class="card-header bg-transparent border-bottom px-4 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h5 class="fw-bold text-dark mb-0">Permintaan Pinjam Menunggu</h5>
            <span class="text-muted small">Urutan dari yang paling awal diajukan. Paket yang masih dipinjam baru bisa disetujui setelah dikembalikan.</span>
        </div>
        <span class="badge badge-soft-primary"><?= count($menunggu) ?> Menunggu</span>
    </div>

    <div class="table-responsive">
        <table class="table table-clean table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-4">Antrean</th>
                    <th>Kelurahan</th>
                    <th>Paket Diminta</th>
                    <th>Status Paket</th>
                    <th>Tgl Ajukan</th>
                    <th class="text-end pe-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($menunggu)): ?>
                    <tr>
                        <td colspan="6">
                            <div class="empty-state py-4">
                                <div class="empty-state-icon"><i class="bi bi-check2-all"></i></div>
                                <div class="fw-semibold text-dark mb-1">Tidak ada permintaan menunggu</div>
                                <div class="text-muted small">Semua permintaan dari kelurahan sudah diproses.</div>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($menunggu as $m): ?>
                        <?php $tersedia = ($m->status_paket === 'tersedia'); ?>
                        <tr>
                            <td class="ps-4">
                                <span class="badge badge-soft-primary">#<?= (int) $m->no_antrean ?></span>
                            </td>
                            <td class="fw-semibold text-dark"><?= html_escape($m->nama_lokasi) ?></td>
                            <td>
                                <a href="<?= role_url('paket/detail/' . (int) $m->id_paket) ?>" class="text-decoration-none d-inline-flex align-items-center gap-2">
                                    <span class="paket-code-badge"><?= html_escape($m->kode) ?></span>
                                    <span class="text-dark"><?= html_escape($m->nama_paket) ?></span>
                                </a>
                            </td>
                            <td>
                                <?php if ($tersedia): ?>
                                    <span class="badge badge-soft-success">Tersedia</span>
                                <?php else: ?>
                                    <span class="badge badge-soft-warning">Masih Dipinjam</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted"><?= tgl_indo(substr((string) $m->created_at, 0, 10)) ?></td>
                            <td class="text-end pe-4">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <?php if ($tersedia): ?>
                                        <button type="button"
                                                class="btn btn-sm btn-primary"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalSetujui"
                                                data-req-id="<?= (int) $m->id ?>"
                                                data-req-info="<?= html_escape('Paket ' . $m->kode . ' untuk ' . $m->nama_lokasi) ?>">
                                            Setujui
                                        </button>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-sm btn-light border text-muted" disabled title="Tunggu paket dikembalikan terlebih dahulu">
                                            Menunggu Paket
                                        </button>
                                    <?php endif; ?>

                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalTolak"
                                            data-req-id="<?= (int) $m->id ?>"
                                            data-req-info="<?= html_escape('Paket ' . $m->kode . ' dari ' . $m->nama_lokasi) ?>">
                                        Tolak
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- =====================================================
     RIWAYAT PERMINTAAN YANG SUDAH DIPROSES
===================================================== -->
<div class="clean-card">
    <div class="card-header bg-transparent border-bottom px-4 py-3">
        <h6 class="fw-bold text-dark mb-0">Riwayat Permintaan Terakhir</h6>
        <span class="text-muted small">30 permintaan terakhir yang telah disetujui, ditolak, atau dibatalkan</span>
    </div>

    <div class="table-responsive">
        <table class="table table-clean table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-4">Kelurahan</th>
                    <th>Paket</th>
                    <th>Status</th>
                    <th>Catatan</th>
                    <th>Diproses Oleh</th>
                    <th class="pe-4">Tanggal</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($riwayat)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted small">Belum ada riwayat permintaan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($riwayat as $r): ?>
                        <tr>
                            <td class="ps-4 fw-semibold text-dark"><?= html_escape($r->nama_lokasi) ?></td>
                            <td>
                                <span class="paket-code-badge me-1"><?= html_escape($r->kode) ?></span>
                                <span class="small text-dark"><?= html_escape($r->nama_paket) ?></span>
                            </td>
                            <td>
                                <?php if ($r->status === 'disetujui'): ?>
                                    <span class="badge badge-soft-success">Disetujui</span>
                                <?php elseif ($r->status === 'ditolak'): ?>
                                    <span class="badge badge-soft-danger">Ditolak</span>
                                <?php else: ?>
                                    <span class="badge badge-soft-secondary">Dibatalkan</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted"><?= $r->catatan ? html_escape($r->catatan) : '-' ?></td>
                            <td class="small text-muted"><?= $r->nama_petugas ? html_escape($r->nama_petugas) : '-' ?></td>
                            <td class="small text-muted pe-4">
                                <?= tgl_indo(substr((string) ($r->diproses_at ?: $r->created_at), 0, 10)) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL SETUJUI PERMINTAAN -->
<div class="modal fade" id="modalSetujui" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <?= form_open('', ['id' => 'formSetujui']) ?>
                <div class="modal-header border-bottom">
                    <h6 class="modal-title fw-bold">Setujui Permintaan Pinjam</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="p-3 rounded-3 bg-light border small text-dark mb-3" id="setujuiInfo">-</div>

                    <div class="mb-3">
                        <label class="form-label small fw-medium text-muted">Tanggal Pinjam <span class="text-danger">*</span></label>
                        <input type="date" name="tgl_pinjam" id="modalTglPinjam" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                    </div>

                    <div>
                        <label class="form-label small fw-medium text-muted">Tanggal Jatuh Tempo <span class="text-danger">*</span></label>
                        <input type="date" name="tgl_jatuh_tempo" id="modalTglTempo" class="form-control form-control-sm" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" required>
                        <div class="d-flex flex-wrap gap-1 mt-2">
                            <?php foreach ([30 => '+30 hr', 60 => '+60 hr', 90 => '+90 hr'] as $h => $lbl): ?>
                                <button type="button" class="btn btn-sm btn-light border py-0 px-2" style="font-size: 0.75rem;" onclick="setTempoModal(<?= $h ?>)">
                                    <?= $lbl ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary">Setujui &amp; Catat Peminjaman</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<!-- MODAL TOLAK PERMINTAAN -->
<div class="modal fade" id="modalTolak" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <?= form_open('', ['id' => 'formTolak']) ?>
                <div class="modal-header border-bottom">
                    <h6 class="modal-title fw-bold">Tolak Permintaan Pinjam</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="p-3 rounded-3 bg-light border small text-dark mb-3" id="tolakInfo">-</div>

                    <label class="form-label small fw-medium text-muted">Alasan Penolakan <span class="text-muted fw-normal">(Akan tampil di halaman kelurahan)</span></label>
                    <textarea name="catatan" rows="3" class="form-control form-control-sm" placeholder="Contoh: Paket sedang dalam perawatan / inventarisasi..."></textarea>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-danger">Tolak Permintaan</button>
                </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<script>
function setTempoModal(hari) {
    var pinjam = document.getElementById('modalTglPinjam');
    var tempo  = document.getElementById('modalTglTempo');
    if (!pinjam || !tempo || !pinjam.value) return;
    var parts = pinjam.value.split('-');
    var d = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
    d.setDate(d.getDate() + hari);
    var m = String(d.getMonth() + 1).padStart(2, '0');
    var day = String(d.getDate()).padStart(2, '0');
    tempo.value = d.getFullYear() + '-' + m + '-' + day;
}

document.addEventListener('DOMContentLoaded', function () {
    var modalSetujui = document.getElementById('modalSetujui');
    if (modalSetujui) {
        modalSetujui.addEventListener('show.bs.modal', function (e) {
            var btn = e.relatedTarget;
            document.getElementById('formSetujui').setAttribute('action', "<?= role_url('permintaan/setujui/') ?>" + btn.getAttribute('data-req-id'));
            document.getElementById('setujuiInfo').textContent = btn.getAttribute('data-req-info');
        });
    }

    var modalTolak = document.getElementById('modalTolak');
    if (modalTolak) {
        modalTolak.addEventListener('show.bs.modal', function (e) {
            var btn = e.relatedTarget;
            document.getElementById('formTolak').setAttribute('action', "<?= role_url('permintaan/tolak/') ?>" + btn.getAttribute('data-req-id'));
            document.getElementById('tolakInfo').textContent = btn.getAttribute('data-req-info');
        });
    }
});
</script>
