<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Kelurahan_permintaan
 * Mengelola pengajuan pinjam, daftar "Permintaan Saya", dan pembatalan
 * khusus untuk pengguna ber-role 'kelurahan'.
 */
class Kelurahan_permintaan extends MY_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->require_login(['kelurahan']);
        $this->load->model(['Permintaan_model', 'Peminjaman_model']);
    }

    /** Halaman "Permintaan Saya" */
    public function index()
    {
        $kelurahan = $this->auth_session->user('kelurahan');
        $id_lokasi = (int) $kelurahan['id_lokasi'];

        $data['titlePage']  = 'Permintaan Saya';
        $data['nav_active'] = 'permintaan';
        $data['kelurahan']  = $kelurahan;
        $data['permintaan'] = $this->Permintaan_model->milik_lokasi($id_lokasi);
        $data['pinjam_aktif'] = $this->Peminjaman_model->get_all([
            'status'    => 'berjalan',
            'id_lokasi' => $id_lokasi,
        ]);

        $this->loadPartials('kelurahan/permintaan', $data);
    }

    /** Ajukan permintaan pinjam paket */
    public function ajukan($id_paket = 0)
    {
        $this->require_post();
        $id_lokasi = (int) $this->auth_session->id_lokasi('kelurahan');

        list($ok, $pesan) = $this->Permintaan_model->buat($id_lokasi, (int) $id_paket);
        $this->set_flash($ok ? 'success' : 'error', $pesan);

        if ($ok) {
            redirect('kelurahan/permintaan');
        } else {
            redirect('kelurahan/katalog/detail/' . (int) $id_paket);
        }
    }

    /** Batalkan permintaan yang masih menunggu */
    public function batalkan($id = 0)
    {
        $this->require_post();
        $id_lokasi = (int) $this->auth_session->id_lokasi('kelurahan');

        $ok = $this->Permintaan_model->batalkan((int) $id, $id_lokasi);
        $this->set_flash(
            $ok ? 'success' : 'error',
            $ok ? 'Permintaan peminjaman berhasil dibatalkan.' : 'Permintaan tidak dapat dibatalkan (mungkin sudah diproses).'
        );
        redirect('kelurahan/permintaan');
    }
}
