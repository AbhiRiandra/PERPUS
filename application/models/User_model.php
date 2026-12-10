<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * User_model
 *
 * Mengelola akun pengguna: pendaftaran akun kelurahan, verifikasi oleh admin,
 * manajemen akun petugas, dan reset password oleh admin/petugas.
 */
class User_model extends CI_Model
{
    public function get_by_id($id)
    {
        $this->db->select('user.*, lokasi.nama_lokasi');
        $this->db->from('user');
        $this->db->join('lokasi', 'lokasi.id = user.id_lokasi', 'left');
        $this->db->where('user.id', (int) $id);
        return $this->db->get()->row_array();
    }

    public function username_exists($username, $exclude_id = NULL)
    {
        $this->db->where('username', $username);
        if ($exclude_id !== NULL) {
            $this->db->where('id !=', (int) $exclude_id);
        }
        return $this->db->count_all_results('user') > 0;
    }

    /**
     * Daftar lokasi berjenis 'kelurahan' yang belum memiliki akun.
     * Digunakan untuk dropdown form pendaftaran kelurahan.
     */
    public function get_kelurahan_belum_terdaftar()
    {
        $sql = "SELECT l.id, l.nama_lokasi, l.alamat
                FROM lokasi l
                WHERE l.jenis = 'kelurahan'
                  AND NOT EXISTS (
                      SELECT 1 FROM " . $this->db->protect_identifiers('user') . " u
                      WHERE u.id_lokasi = l.id
                  )
                ORDER BY l.nama_lokasi ASC";

        return $this->db->query($sql)->result_array();
    }

    /**
     * Daftarkan akun kelurahan baru (status otomatis 'menunggu').
     * Return: [bool berhasil, string pesan]
     */
    public function daftar_kelurahan($data)
    {
        $id_lokasi = (int) $data['id_lokasi'];
        $lokasi = $this->db->get_where('lokasi', ['id' => $id_lokasi, 'jenis' => 'kelurahan'])->row_array();
        if (!$lokasi) {
            return [FALSE, 'Kelurahan yang dipilih tidak valid.'];
        }

        if ($this->username_exists($data['username'])) {
            return [FALSE, 'Username sudah digunakan. Silakan pilih username lain.'];
        }

        $debug = $this->db->db_debug;
        $this->db->db_debug = FALSE;
        $ok = $this->db->insert('user', [
            'nama'        => $data['nama'],
            'username'    => $data['username'],
            'password'    => password_hash($data['password'], PASSWORD_BCRYPT),
            'role'        => 'kelurahan',
            'id_lokasi'   => $id_lokasi,
            'no_hp'       => $data['no_hp'],
            'status_akun' => 'menunggu',
        ]);
        $this->db->db_debug = $debug;

        if (!$ok) {
            return [FALSE, 'Kelurahan ini sudah memiliki akun terdaftar atau username sudah digunakan.'];
        }

        return [TRUE, 'Pendaftaran berhasil dikirim! Akun Anda menunggu verifikasi dari Admin DIARPUS.'];
    }

    /** Daftar akun kelurahan (opsional filter status_akun) */
    public function get_kelurahan_accounts($status = '')
    {
        $this->db->select('user.id, user.nama, user.username, user.no_hp, user.status_akun, user.id_lokasi, lokasi.nama_lokasi');
        $this->db->from('user');
        $this->db->join('lokasi', 'lokasi.id = user.id_lokasi', 'left');
        $this->db->where('user.role', 'kelurahan');
        if (in_array($status, ['menunggu', 'aktif', 'ditolak'], TRUE)) {
            $this->db->where('user.status_akun', $status);
        }
        $user_table = $this->db->protect_identifiers('user');
        $this->db->order_by("CASE {$user_table}.status_akun WHEN 'menunggu' THEN 1 WHEN 'aktif' THEN 2 ELSE 3 END", '', FALSE);
        $this->db->order_by('lokasi.nama_lokasi', 'ASC');
        return $this->db->get()->result_array();
    }

    /** Jumlah pendaftaran kelurahan yang menunggu verifikasi admin */
    public function jumlah_kelurahan_menunggu()
    {
        return $this->db
            ->where('role', 'kelurahan')
            ->where('status_akun', 'menunggu')
            ->count_all_results('user');
    }

    /** Verifikasi akun kelurahan (set status 'aktif' atau 'ditolak') */
    public function set_status_kelurahan($id, $status_akun)
    {
        if (!in_array($status_akun, ['aktif', 'ditolak'], TRUE)) {
            return FALSE;
        }
        $this->db
            ->where('id', (int) $id)
            ->where('role', 'kelurahan')
            ->update('user', ['status_akun' => $status_akun]);
        return $this->db->affected_rows() > 0;
    }

    /** Daftar semua akun petugas */
    public function get_petugas_accounts()
    {
        $this->db->select('id, nama, username, no_hp, status_akun');
        $this->db->where('role', 'petugas');
        $this->db->order_by('nama', 'ASC');
        return $this->db->get('user')->result_array();
    }

    /** Tambah akun petugas baru oleh admin */
    public function tambah_petugas($nama, $username, $password, $no_hp = NULL)
    {
        if ($this->username_exists($username)) {
            return [FALSE, 'Username sudah digunakan.'];
        }
        $ok = $this->db->insert('user', [
            'nama'        => $nama,
            'username'    => $username,
            'password'    => password_hash($password, PASSWORD_BCRYPT),
            'role'        => 'petugas',
            'id_lokasi'   => NULL,
            'no_hp'       => $no_hp ?: NULL,
            'status_akun' => 'aktif',
        ]);
        return $ok ? [TRUE, 'Akun petugas berhasil ditambahkan.'] : [FALSE, 'Gagal menambahkan akun petugas.'];
    }

    /** Reset password akun (tanpa email) */
    public function reset_password($id, $password_baru)
    {
        $this->db
            ->where('id', (int) $id)
            ->update('user', [
                'password' => password_hash($password_baru, PASSWORD_BCRYPT),
            ]);
        return $this->db->affected_rows() > 0;
    }

    /** Hapus akun kelurahan yang ditolak agar kelurahan tsb bisa mendaftar ulang */
    public function hapus_kelurahan_ditolak($id)
    {
        $this->db
            ->where('id', (int) $id)
            ->where('role', 'kelurahan')
            ->where('status_akun', 'ditolak')
            ->delete('user');
        return $this->db->affected_rows() > 0;
    }
}
