<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Auth_session
 *
 * Mengelola sesi login independen per role (admin & petugas) agar kedua akun
 * dapat login bersamaan di tab berbeda dalam satu browser maupun perangkat berbeda
 * tanpa saling menimpa atau memengaruhi status login/logout satu sama lain.
 */
class Auth_session {

    const SUPPORTED_ROLES = ['admin', 'petugas'];
    const SESSION_PREFIX  = 'auth_';
    const FLASH_PREFIX    = 'flash_';

    /** @var CI_Controller */
    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
    }

    /** Cek apakah role termasuk role yang didukung. */
    public function is_valid_role($role)
    {
        return is_string($role) && in_array($role, self::SUPPORTED_ROLES, TRUE);
    }

    /** Ambil konteks role aktif dari segmen pertama URL (/admin/... atau /petugas/...). */
    public function current_context()
    {
        $segment = strtolower((string) $this->CI->uri->segment(1));
        return $this->is_valid_role($segment) ? $segment : NULL;
    }

    /**
     * Simpan sesi login untuk role user tanpa mengganggu sesi role lainnya.
     *
     * @param array $user Data user dari database (id, nama, username, role)
     * @return bool
     */
    public function login(array $user)
    {
        $role = isset($user['role']) ? strtolower((string) $user['role']) : '';
        if (!$this->is_valid_role($role)) {
            return FALSE;
        }

        $this->CI->session->set_userdata($this->session_key($role), [
            'id'       => (int) $user['id'],
            'nama'     => (string) $user['nama'],
            'username' => (string) $user['username'],
            'role'     => $role,
        ]);

        return TRUE;
    }

    /**
     * Hapus sesi untuk role tertentu saja tanpa merusak sesi role lainnya.
     *
     * @param string|null $role
     * @return void
     */
    public function logout($role = NULL)
    {
        $target = $this->resolve_role($role);
        if ($target !== NULL) {
            $this->CI->session->unset_userdata($this->session_key($target));
        }
    }

    /** Ambil data user aktif untuk role tertentu (default: konteks URL saat ini). */
    public function user($role = NULL)
    {
        $target = $this->resolve_role($role);
        if ($target === NULL) {
            return NULL;
        }

        $data = $this->CI->session->userdata($this->session_key($target));
        if (!is_array($data) || empty($data['id']) || ($data['role'] ?? '') !== $target) {
            return NULL;
        }

        return $data;
    }

    /** Ambil satu field dari data user aktif. */
    public function field($key, $role = NULL)
    {
        $user = $this->user($role);
        return ($user !== NULL && array_key_exists($key, $user)) ? $user[$key] : NULL;
    }

    public function id($role = NULL)       { return $this->field('id', $role); }
    public function nama($role = NULL)     { return $this->field('nama', $role); }
    public function username($role = NULL) { return $this->field('username', $role); }
    public function role($role = NULL)     { return $this->field('role', $role); }

    public function is_logged_in($role = NULL)
    {
        return $this->user($role) !== NULL;
    }

    public function is_admin()
    {
        return $this->role() === 'admin';
    }

    /** Daftar semua sesi role yang sedang aktif di browser ini. */
    public function active_sessions()
    {
        $active = [];
        foreach (self::SUPPORTED_ROLES as $role) {
            $user = $this->user($role);
            if ($user !== NULL) {
                $active[$role] = $user;
            }
        }
        return $active;
    }

    /** Buat relative route dengan prefix role (contoh: admin/paket/detail/1). */
    public function route($path = '', $role = NULL)
    {
        $target = $this->resolve_role($role);
        $clean  = ltrim((string) $path, '/');

        if ($target === NULL) {
            return $clean;
        }

        return $clean === '' ? $target : $target . '/' . $clean;
    }

    /** Buat full URL dengan prefix role. */
    public function url($path = '', $role = NULL)
    {
        return base_url($this->route($path, $role));
    }

    /** Simpan flash message yang terisolasi per role agar tidak bocor antar tab. */
    public function set_flash($type, $message, $role = NULL)
    {
        $this->CI->session->set_flashdata($this->flash_key($type, $role), $message);
    }

    /** Ambil flash message untuk role aktif. */
    public function get_flash($type, $role = NULL)
    {
        return $this->CI->session->flashdata($this->flash_key($type, $role));
    }

    private function resolve_role($role = NULL)
    {
        if ($role !== NULL) {
            $normalized = strtolower((string) $role);
            return $this->is_valid_role($normalized) ? $normalized : NULL;
        }
        return $this->current_context();
    }

    private function session_key($role)
    {
        return self::SESSION_PREFIX . $role;
    }

    private function flash_key($type, $role = NULL)
    {
        $target = $this->resolve_role($role);
        return $target !== NULL
            ? self::FLASH_PREFIX . $target . '_' . $type
            : (string) $type;
    }
}
