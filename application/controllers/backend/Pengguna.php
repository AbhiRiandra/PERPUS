<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Pengguna
 * - Admin: verifikasi pendaftaran kelurahan, kelola akun petugas, reset password.
 * - Petugas: melihat akun kelurahan dan reset password kelurahan yang lupa password.
 */
class Pengguna extends MY_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->require_login(['admin', 'petugas']);
        $this->load->model('User_model');
    }

    public function index()
    {
        $status = $this->input->get('status', TRUE);
        $data['title']      = is_admin() ? 'Akun & Verifikasi' : 'Akun Kelurahan';
        $data['titlePage']  = $data['title'];
        $data['status']     = in_array($status, ['menunggu', 'aktif', 'ditolak'], TRUE) ? $status : '';
        $data['kelurahan']  = $this->User_model->get_kelurahan_accounts($data['status']);
        $data['petugas']    = is_admin() ? $this->User_model->get_petugas_accounts() : [];
        $this->render('backend/pengguna/index', $data, 'pengguna');
    }

    /** Verifikasi pendaftaran kelurahan (hanya admin) */
    public function verifikasi($id = 0)
    {
        $this->require_login(['admin']);
        $this->require_post();

        $aksi = $this->input->post('status_akun', TRUE);
        if (!in_array($aksi, ['aktif', 'ditolak'], TRUE)) {
            $this->set_flash('error', 'Status verifikasi tidak valid.');
            $this->redirect_role('pengguna');
            return;
        }

        $ok = $this->User_model->set_status_kelurahan($id, $aksi);
        $pesan = $aksi === 'aktif'
            ? 'Akun kelurahan berhasil diverifikasi dan diaktifkan.'
            : 'Pendaftaran akun kelurahan ditolak.';
        $this->set_flash($ok ? 'success' : 'error', $ok ? $pesan : 'Akun kelurahan tidak ditemukan.');
        $this->redirect_role('pengguna');
    }

    /** Hapus akun kelurahan yang ditolak agar bisa mendaftar ulang (hanya admin) */
    public function hapus_ditolak($id = 0)
    {
        $this->require_login(['admin']);
        $this->require_post();

        $ok = $this->User_model->hapus_kelurahan_ditolak($id);
        $this->set_flash($ok ? 'success' : 'error', $ok ? 'Akun ditolak dihapus. Kelurahan dapat mendaftar ulang.' : 'Hanya akun berstatus ditolak yang dapat dihapus.');
        $this->redirect_role('pengguna');
    }

    /** Tambah akun petugas baru (hanya admin) */
    public function tambah_petugas()
    {
        $this->require_login(['admin']);
        $this->require_post();

        $this->form_validation->set_rules('nama', 'Nama Petugas', 'required|trim|max_length[100]');
        $this->form_validation->set_rules('username', 'Username', 'required|trim|alpha_dash|min_length[4]|max_length[50]');
        $this->form_validation->set_rules('password', 'Password', 'required|min_length[6]');

        if (!$this->form_validation->run()) {
            $this->set_flash('error', strip_tags(validation_errors()));
            $this->redirect_role('pengguna');
            return;
        }

        list($ok, $pesan) = $this->User_model->tambah_petugas(
            trim($this->input->post('nama', TRUE)),
            strtolower(trim($this->input->post('username', TRUE))),
            $this->input->post('password'),
            trim((string) $this->input->post('no_hp', TRUE))
        );
        $this->set_flash($ok ? 'success' : 'error', $pesan);
        $this->redirect_role('pengguna');
    }

    /** Reset password (admin: petugas & kelurahan; petugas: kelurahan saja) */
    public function reset_password($id = 0)
    {
        $this->require_post();
        $target = $this->User_model->get_by_id($id);
        if (!$target) {
            $this->set_flash('error', 'Akun tidak ditemukan.');
            $this->redirect_role('pengguna');
            return;
        }

        // Batasan hak reset password
        if ($target['role'] === 'admin') {
            $this->set_flash('error', 'Reset password akun admin tidak diizinkan dari menu ini.');
            $this->redirect_role('pengguna');
            return;
        }
        if (is_petugas() && $target['role'] !== 'kelurahan') {
            $this->set_flash('error', 'Petugas hanya dapat mereset password akun kelurahan.');
            $this->redirect_role('pengguna');
            return;
        }

        $password_baru = (string) $this->input->post('password_baru');
        if (strlen($password_baru) < 6) {
            $this->set_flash('error', 'Password baru minimal 6 karakter.');
            $this->redirect_role('pengguna');
            return;
        }

        $ok = $this->User_model->reset_password($id, $password_baru);
        $this->set_flash(
            $ok ? 'success' : 'error',
            $ok ? 'Password untuk akun <strong>' . html_escape($target['username']) . '</strong> berhasil direset.' : 'Gagal mereset password.'
        );
        $this->redirect_role('pengguna');
    }
}
