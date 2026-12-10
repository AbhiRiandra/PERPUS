<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Login extends MY_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->model(['Login_model', 'User_model']);
    }

    public function index()
    {
        $this->form_validation->set_rules('username', 'Username', 'required|trim');
        $this->form_validation->set_rules('password', 'Password', 'required');

        if ($this->form_validation->run() == FALSE) {
            $data['titlePage']       = 'Login Sistem Peminjaman Buku';
            $data['active_sessions'] = $this->auth_session->active_sessions();
            $this->loadPartials('login', $data);
        } else {
            $this->proses_login();
        }
    }

    /** Pendaftaran akun kelurahan (status awal: menunggu verifikasi admin) */
    public function daftar()
    {
        if ($this->input->method() === 'post') {
            $this->form_validation->set_rules('id_lokasi', 'Kelurahan', 'required|integer', [
                'required' => 'Silakan pilih %s terlebih dahulu.',
            ]);
            $this->form_validation->set_rules('nama', 'Nama Penanggung Jawab', 'required|trim|max_length[100]', [
                'required' => '%s tidak boleh kosong.',
            ]);
            $this->form_validation->set_rules('no_hp', 'No. HP / WhatsApp', 'required|trim|max_length[20]', [
                'required' => '%s tidak boleh kosong.',
            ]);
            $this->form_validation->set_rules('username', 'Username', 'required|trim|alpha_dash|min_length[4]|max_length[50]', [
                'required'   => '%s tidak boleh kosong.',
                'alpha_dash' => '%s hanya boleh huruf, angka, garis bawah, atau tanda hubung.',
                'min_length' => '%s minimal 4 karakter.',
            ]);
            $this->form_validation->set_rules('password', 'Password', 'required|min_length[6]', [
                'required'   => '%s tidak boleh kosong.',
                'min_length' => '%s minimal 6 karakter.',
            ]);
            $this->form_validation->set_rules('password_konfirmasi', 'Konfirmasi Password', 'required|matches[password]', [
                'required' => '%s tidak boleh kosong.',
                'matches'  => 'Konfirmasi password tidak cocok.',
            ]);

            if ($this->form_validation->run()) {
                list($ok, $pesan) = $this->User_model->daftar_kelurahan([
                    'id_lokasi' => (int) $this->input->post('id_lokasi'),
                    'nama'      => trim($this->input->post('nama', TRUE)),
                    'no_hp'     => trim($this->input->post('no_hp', TRUE)),
                    'username'  => strtolower(trim($this->input->post('username', TRUE))),
                    'password'  => $this->input->post('password'),
                ]);

                if ($ok) {
                    $this->session->set_flashdata('success_login', $pesan);
                    redirect('login');
                    return;
                }
                $this->session->set_flashdata('message', $pesan);
                redirect('daftar');
                return;
            }
        }

        $data['titlePage'] = 'Pendaftaran Akun Kelurahan';
        $data['kelurahan'] = $this->User_model->get_kelurahan_belum_terdaftar();
        $this->loadPartials('daftar', $data);
    }

    private function proses_login()
    {
        $username = $this->input->post('username', TRUE);
        $password = $this->input->post('password');
        $user     = $this->Login_model->getUser($username);

        // Pesan sengaja sama untuk username/password salah (tidak membocorkan akun mana yang ada)
        if ($user && password_verify($password, $user['password'])) {
            $status_akun = isset($user['status_akun']) ? $user['status_akun'] : 'aktif';
            if ($status_akun === 'menunggu') {
                $this->session->set_flashdata('message', 'Akun kelurahan Anda masih <b>menunggu verifikasi Admin</b>. Silakan coba lagi setelah disetujui.');
                redirect('login');
                return;
            }
            if ($status_akun === 'ditolak') {
                $this->session->set_flashdata('message', 'Pendaftaran akun Anda <b>ditolak oleh Admin</b>. Silakan hubungi DIARPUS Kota Mataram.');
                redirect('login');
                return;
            }

            if ($this->auth_session->login($user)) {
                $home = $user['role'] === 'kelurahan' ? 'katalog' : 'dashboard';
                redirect($this->auth_session->route($home, $user['role']));
                return;
            }
        }

        $this->session->set_flashdata('message', '<b>Username atau password salah!</b>');
        redirect('login');
    }

    /**
     * Logout hanya untuk role tertentu (admin, petugas, atau kelurahan)
     * agar tidak memengaruhi sesi role lain yang sedang aktif di tab berbeda.
     */
    public function logout($role = NULL)
    {
        $this->auth_session->logout($role);
        redirect($role === 'kelurahan' ? 'katalog' : 'login');
    }
}
