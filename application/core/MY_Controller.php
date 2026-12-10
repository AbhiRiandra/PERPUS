<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class MY_Controller extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Makassar'); // WITA (Mataram)
    }

    /** Halaman publik (login): header + view + footer */
    public function loadPartials($view = '', $data = [])
    {
        $this->load->view('_partials/headers', $data);
        $this->load->view($view, $data);
        $this->load->view('_partials/footer');
    }

    /** Halaman backend: header + sidebar + flash + view + footer */
    public function render($view, $data = [], $active = 'dashboard')
    {
        $data['active'] = $active;
        $role = $this->auth_session->role();

        // Badge notifikasi sidebar (tanpa tabel notifikasi terpisah)
        $data['badge_permintaan'] = 0;
        $data['badge_verifikasi'] = 0;
        if ($role === 'petugas') {
            $this->load->model('Permintaan_model');
            $data['badge_permintaan'] = (int) $this->Permintaan_model->jumlah_menunggu();
        } elseif ($role === 'admin') {
            $this->load->model('User_model');
            $data['badge_verifikasi'] = (int) $this->User_model->jumlah_kelurahan_menunggu();
        }

        $this->load->view('_partials/headers', $data);
        $this->load->view('_partials/layout_open', $data);
        $this->load->view($view, $data);
        $this->load->view('_partials/layout_close');
        $this->load->view('_partials/footer');
    }

    /**
     * Wajib login sesuai konteks role di URL (/admin/... atau /petugas/...).
     * Opsional: batasi role tertentu.
     */
    protected function require_login($roles = [])
    {
        $context = $this->auth_session->current_context();

        // Kompatibilitas URL lama (/backend/...) -> arahkan ke prefix role aktif
        if ($context === NULL) {
            $this->_redirect_legacy_backend($roles);
            return;
        }

        $user = $this->auth_session->user($context);
        if ($user === NULL) {
            redirect('login');
            return;
        }

        if (!empty($roles) && !in_array($user['role'], $roles, TRUE)) {
            $this->set_flash('error', 'Anda tidak punya akses ke halaman tersebut.');
            $fallback = $user['role'] === 'kelurahan' ? 'katalog' : 'dashboard';
            $this->redirect_role($fallback);
            return;
        }
    }

    /** Hanya terima request POST (untuk aksi simpan/hapus/pinjam) */
    protected function require_post()
    {
        if ($this->input->method() !== 'post') {
            show_404();
        }
    }

    /** ID user aktif pada tab/konteks role saat ini */
    protected function current_user_id()
    {
        return $this->auth_session->id();
    }

    /** Simpan flash message yang terisolasi untuk role pada tab saat ini */
    protected function set_flash($type, $message)
    {
        $this->auth_session->set_flash($type, $message);
    }

    /** Redirect relatif terhadap prefix role aktif (/admin/... atau /petugas/...) */
    protected function redirect_role($path = '')
    {
        redirect($this->auth_session->route($path));
    }

    /** Arahkan akses URL lama /backend/... ke /{role}/... jika ada sesi yang cocok */
    private function _redirect_legacy_backend($roles = [])
    {
        $active      = $this->auth_session->active_sessions();
        $target_role = NULL;

        if (!empty($roles)) {
            foreach ($roles as $r) {
                if (isset($active[$r])) {
                    $target_role = $r;
                    break;
                }
            }
        } elseif (count($active) === 1) {
            $target_role = array_keys($active)[0];
        }

        if ($target_role === NULL) {
            redirect('login');
            return;
        }

        $uri   = ltrim((string) $this->uri->uri_string(), '/');
        $path  = preg_replace('#^backend/?#', '', $uri);
        $path  = $path !== '' ? $path : 'dashboard';
        $query = $this->input->server('QUERY_STRING');
        $dest  = $this->auth_session->route($path, $target_role);

        if (!empty($query)) {
            $dest .= '?' . $query;
        }

        redirect($dest);
    }
}
