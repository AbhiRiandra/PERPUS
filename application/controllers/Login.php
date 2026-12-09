<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Login extends MY_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Login_model');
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

    private function proses_login()
    {
        $username = $this->input->post('username', TRUE);
        $password = $this->input->post('password');
        $user     = $this->Login_model->getUser($username);

        // Pesan sengaja sama untuk username/password salah (tidak membocorkan akun mana yang ada)
        if ($user && password_verify($password, $user['password'])) {
            if ($this->auth_session->login($user)) {
                redirect($this->auth_session->route('dashboard', $user['role']));
                return;
            }
        }

        $this->session->set_flashdata('message', '<b>Username atau password salah!</b>');
        redirect('login');
    }

    /**
     * Logout hanya untuk role tertentu (admin atau petugas)
     * agar tidak memengaruhi sesi role lain yang sedang aktif di tab berbeda.
     */
    public function logout($role = NULL)
    {
        $this->auth_session->logout($role);
        redirect('login');
    }
}
