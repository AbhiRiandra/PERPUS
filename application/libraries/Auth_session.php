<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Auth_session
 *
 * Mengelola sesi login independen per role (admin & petugas) menggunakan
 * signed HttpOnly cookie terpisah untuk masing-masing role (perpus_auth_admin
 * dan perpus_auth_petugas).
 *
 * Keunggulan:
 * - Admin (/admin/*) dan Petugas (/petugas/*) dapat login bersamaan di tab
 *   berbeda dalam satu browser maupun di perangkat berbeda tanpa saling menimpa.
 * - Login atau logout salah satu role tidak pernah memengaruhi sesi role lain.
 * - Stateless & aman (HMAC-SHA256 + HttpOnly), sehingga tidak mudah ter-logout
 *   saat dijalankan di lingkungan serverless seperti Vercel maupun localhost.
 */
class Auth_session {

    const SUPPORTED_ROLES = ['admin', 'petugas', 'kelurahan'];
    const COOKIE_PREFIX   = 'perpus_auth_';
    const FLASH_PREFIX    = 'flash_';
    const DEFAULT_TTL     = 604800; // 7 hari

    /** @var CI_Controller */
    private $CI;

    /** @var array Cache user hasil dekode per role dalam satu request */
    private $cache = [];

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
        if (!$this->is_valid_role($role) || empty($user['id'])) {
            return FALSE;
        }

        $ttl     = $this->ttl();
        $payload = [
            'id'        => (int) $user['id'],
            'nama'      => (string) $user['nama'],
            'username'  => (string) $user['username'],
            'role'      => $role,
            'id_lokasi' => isset($user['id_lokasi']) && $user['id_lokasi'] !== NULL ? (int) $user['id_lokasi'] : NULL,
            'exp'       => time() + $ttl,
        ];

        $token       = $this->encode_token($payload);
        $cookie_name = $this->cookie_name($role);

        $this->write_cookie($cookie_name, $token, $payload['exp']);
        $_COOKIE[$cookie_name] = $token;
        $this->cache[$role]    = $payload;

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
        if ($target === NULL) {
            return;
        }

        $cookie_name = $this->cookie_name($target);
        $this->write_cookie($cookie_name, '', time() - 3600);
        unset($_COOKIE[$cookie_name], $this->cache[$target]);
    }

    /** Ambil data user aktif untuk role tertentu (default: konteks URL saat ini). */
    public function user($role = NULL)
    {
        $target = $this->resolve_role($role);
        if ($target === NULL) {
            return NULL;
        }

        if (array_key_exists($target, $this->cache)) {
            return $this->cache[$target];
        }

        $cookie_name = $this->cookie_name($target);
        $raw_token   = isset($_COOKIE[$cookie_name]) ? (string) $_COOKIE[$cookie_name] : '';
        $decoded     = $this->decode_token($raw_token, $target);

        $this->cache[$target] = $decoded;
        return $decoded;
    }

    /** Ambil satu field dari data user aktif. */
    public function field($key, $role = NULL)
    {
        $user = $this->user($role);
        return ($user !== NULL && array_key_exists($key, $user)) ? $user[$key] : NULL;
    }

    public function id($role = NULL)        { return $this->field('id', $role); }
    public function nama($role = NULL)      { return $this->field('nama', $role); }
    public function username($role = NULL)  { return $this->field('username', $role); }
    public function role($role = NULL)      { return $this->field('role', $role); }
    public function id_lokasi($role = NULL) { return $this->field('id_lokasi', $role); }

    public function is_logged_in($role = NULL)
    {
        return $this->user($role) !== NULL;
    }

    public function is_admin()     { return $this->role() === 'admin'; }
    public function is_petugas()   { return $this->role() === 'petugas'; }
    public function is_kelurahan() { return $this->role() === 'kelurahan'; }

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

    // ------------------------------------------------------------------ private

    private function resolve_role($role = NULL)
    {
        if ($role !== NULL) {
            $normalized = strtolower((string) $role);
            return $this->is_valid_role($normalized) ? $normalized : NULL;
        }
        return $this->current_context();
    }

    private function cookie_name($role)
    {
        return self::COOKIE_PREFIX . $role;
    }

    private function flash_key($type, $role = NULL)
    {
        $target = $this->resolve_role($role);
        return $target !== NULL
            ? self::FLASH_PREFIX . $target . '_' . $type
            : (string) $type;
    }

    private function ttl()
    {
        $configured = (int) $this->CI->config->item('sess_expiration');
        return $configured > 0 ? $configured : self::DEFAULT_TTL;
    }

    private function secret_key()
    {
        $key = (string) $this->CI->config->item('encryption_key');
        if ($key === '') {
            $key = getenv('APP_ENCRYPTION_KEY') ?: 'sipustaka_mataram_2026_auth_secret_key_v1';
        }
        return $key;
    }

    private function encode_token(array $payload)
    {
        $json = json_encode($payload);
        $body = rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
        $sig  = hash_hmac('sha256', $body, $this->secret_key());
        return $body . '.' . $sig;
    }

    private function decode_token($token, $expected_role)
    {
        if ($token === '' || strpos($token, '.') === FALSE) {
            return NULL;
        }

        list($body, $sig) = explode('.', $token, 2);
        $expected_sig = hash_hmac('sha256', $body, $this->secret_key());

        if (!hash_equals($expected_sig, $sig)) {
            return NULL;
        }

        $padded = strtr($body, '-_', '+/') . str_repeat('=', (4 - strlen($body) % 4) % 4);
        $json   = base64_decode($padded, TRUE);
        if ($json === FALSE) {
            return NULL;
        }

        $data = json_decode($json, TRUE);
        if (!is_array($data) || empty($data['id']) || empty($data['exp'])) {
            return NULL;
        }

        if ((int) $data['exp'] < time()) {
            return NULL;
        }

        if (($data['role'] ?? '') !== $expected_role) {
            return NULL;
        }

        return [
            'id'        => (int) $data['id'],
            'nama'      => (string) ($data['nama'] ?? ''),
            'username'  => (string) ($data['username'] ?? ''),
            'role'      => $expected_role,
            'id_lokasi' => isset($data['id_lokasi']) && $data['id_lokasi'] !== NULL ? (int) $data['id_lokasi'] : NULL,
        ];
    }

    private function write_cookie($name, $value, $expires)
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        $is_https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');

        setcookie($name, $value, [
            'expires'  => (int) $expires,
            'path'     => '/',
            'secure'   => $is_https,
            'httponly' => TRUE,
            'samesite' => 'Lax',
        ]);
    }
}
