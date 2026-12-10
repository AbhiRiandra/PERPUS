<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Permintaan (Khusus Petugas)
 * Memproses permintaan peminjaman paket buku dari kelurahan:
 * - Menyetujui (mengisi tanggal pinjam & jatuh tempo -> otomatis catat peminjaman & update paket)
 * - Menolak (dengan catatan alasan)
 */
class Permintaan extends MY_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->require_login(['petugas']);
        $this->load->model('Permintaan_model');
    }

    public function index()
    {
        $data['title']     = 'Permintaan Pinjam';
        $data['titlePage'] = 'Permintaan Pinjam Kelurahan';
        $data['menunggu']  = $this->Permintaan_model->daftar_menunggu();
        $data['riwayat']   = $this->Permintaan_model->riwayat_diproses(30);
        $this->render('backend/permintaan/index', $data, 'permintaan');
    }

    /** Petugas menyetujui permintaan & mengisi tanggal pinjam + jatuh tempo */
    public function setujui($id = 0)
    {
        $this->require_post();

        $tgl_pinjam      = trim((string) $this->input->post('tgl_pinjam', TRUE));
        $tgl_jatuh_tempo = trim((string) $this->input->post('tgl_jatuh_tempo', TRUE));

        if (!$this->_tgl_valid($tgl_pinjam) || !$this->_tgl_valid($tgl_jatuh_tempo)) {
            $this->set_flash('error', 'Format tanggal pinjam atau tanggal jatuh tempo tidak valid.');
            $this->redirect_role('permintaan');
            return;
        }

        list($ok, $pesan) = $this->Permintaan_model->setujui(
            (int) $id,
            $this->current_user_id(),
            $tgl_pinjam,
            $tgl_jatuh_tempo
        );
        $this->set_flash($ok ? 'success' : 'error', $pesan);
        $this->redirect_role('permintaan');
    }

    /** Petugas menolak permintaan dengan catatan alasan */
    public function tolak($id = 0)
    {
        $this->require_post();

        $catatan = trim((string) $this->input->post('catatan', TRUE));
        $ok = $this->Permintaan_model->tolak(
            (int) $id,
            $this->current_user_id(),
            $catatan !== '' ? $catatan : NULL
        );

        $this->set_flash(
            $ok ? 'success' : 'error',
            $ok ? 'Permintaan peminjaman telah ditolak.' : 'Permintaan tidak ditemukan atau sudah diproses.'
        );
        $this->redirect_role('permintaan');
    }

    private function _tgl_valid($tgl)
    {
        $d = DateTime::createFromFormat('Y-m-d', (string) $tgl);
        return $d && $d->format('Y-m-d') === $tgl;
    }
}
