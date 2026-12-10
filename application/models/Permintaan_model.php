<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Permintaan_model
 * Letakkan di: application/models/Permintaan_model.php
 *
 * Aturan yang dijaga:
 * 1. Kelurahan yang pernah meminjam suatu paket (jenis pinjam/oper, status apa pun)
 *    tidak boleh meminjam paket itu lagi.
 * 2. Satu kelurahan hanya boleh punya 1 paket aktif
 *    (peminjaman berjalan ATAU permintaan menunggu).
 * 3. Permintaan untuk paket yang masih dipinjam kelurahan lain tetap boleh,
 *    masuk antrean (urut created_at, lalu id). Persetujuan baru bisa
 *    dilakukan setelah paket berstatus 'tersedia'.
 */
class Permintaan_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    /* =========================================================
     * ATURAN
     * ========================================================= */

    // Apakah kelurahan ini pernah meminjam paket tersebut?
    public function pernah_pinjam($id_lokasi, $id_paket)
    {
        return $this->db
            ->where('id_lokasi', (int) $id_lokasi)
            ->where('id_paket', (int) $id_paket)
            ->count_all_results('peminjaman') > 0;
    }

    // Daftar id paket yang pernah dipinjam kelurahan (untuk menandai tombol di katalog)
    public function id_paket_pernah_dipinjam($id_lokasi)
    {
        $rows = $this->db
            ->select('id_paket')
            ->distinct()
            ->where('id_lokasi', (int) $id_lokasi)
            ->get('peminjaman')
            ->result();

        return array_map(function ($r) {
            return (int) $r->id_paket;
        }, $rows);
    }

    // Pesan alasan jika kelurahan masih punya paket aktif, NULL jika tidak ada
    public function pesan_paket_aktif($id_lokasi)
    {
        $berjalan = $this->db
            ->where('id_lokasi', (int) $id_lokasi)
            ->where('status', 'berjalan')
            ->count_all_results('peminjaman');

        if ($berjalan > 0) {
            return 'Kelurahan Anda masih meminjam satu paket. Kembalikan dulu sebelum mengajukan paket lain.';
        }

        $menunggu = $this->db
            ->where('id_lokasi', (int) $id_lokasi)
            ->where('status', 'menunggu')
            ->count_all_results('permintaan');

        if ($menunggu > 0) {
            return 'Anda masih memiliki permintaan yang menunggu. Batalkan atau tunggu diproses dulu.';
        }

        return NULL;
    }

    // NULL = boleh request, string = pesan warning
    public function cek_bisa_request($id_lokasi, $id_paket)
    {
        if ($this->pernah_pinjam($id_lokasi, $id_paket)) {
            return 'Kelurahan Anda sudah pernah meminjam paket ini. Silakan pilih paket lain.';
        }
        return $this->pesan_paket_aktif($id_lokasi);
    }

    /* =========================================================
     * SISI KELURAHAN
     * ========================================================= */

    // Return: [bool berhasil, string pesan]
    public function buat($id_lokasi, $id_paket)
    {
        $paket = $this->db->get_where('paket', ['id' => (int) $id_paket])->row();
        if (!$paket) {
            return [FALSE, 'Paket tidak ditemukan.'];
        }

        $pesan = $this->cek_bisa_request($id_lokasi, $id_paket);
        if ($pesan !== NULL) {
            return [FALSE, $pesan];
        }

        // Matikan tampilan error sementara supaya pelanggaran unique index
        // (klik ganda) ditangani dengan pesan ramah, bukan halaman error.
        $debug = $this->db->db_debug;
        $this->db->db_debug = FALSE;
        $ok = $this->db->insert('permintaan', [
            'id_lokasi' => (int) $id_lokasi,
            'id_paket'  => (int) $id_paket,
            'status'    => 'menunggu',
        ]);
        $this->db->db_debug = $debug;

        if (!$ok) {
            return [FALSE, 'Permintaan gagal dikirim. Mungkin Anda sudah memiliki permintaan yang menunggu.'];
        }
        return [TRUE, 'Permintaan terkirim. Silakan tunggu diproses petugas.'];
    }

    // Halaman "Permintaan Saya"
    public function milik_lokasi($id_lokasi)
    {
        $sql = "SELECT p.id, p.id_paket, p.status, p.catatan, p.created_at, p.diproses_at,
                       k.kode, k.nama AS nama_paket, k.status AS status_paket,
                       " . $this->_sql_no_antrean() . "
                FROM permintaan p
                JOIN paket k ON k.id = p.id_paket
                WHERE p.id_lokasi = ?
                ORDER BY p.created_at DESC, p.id DESC";

        return $this->db->query($sql, [(int) $id_lokasi])->result();
    }

    // Hanya permintaan milik kelurahan itu dan yang masih menunggu
    public function batalkan($id, $id_lokasi)
    {
        $this->db
            ->where('id', (int) $id)
            ->where('id_lokasi', (int) $id_lokasi)
            ->where('status', 'menunggu')
            ->update('permintaan', ['status' => 'dibatalkan']);

        return $this->db->affected_rows() > 0;
    }

    /* =========================================================
     * SISI PETUGAS
     * ========================================================= */

    // Angka untuk badge notifikasi
    public function jumlah_menunggu()
    {
        return $this->db
            ->where('status', 'menunggu')
            ->count_all_results('permintaan');
    }

    // Daftar permintaan menunggu (terlama di atas) + nomor antrean per paket
    public function daftar_menunggu()
    {
        $sql = "SELECT p.id, p.id_lokasi, p.id_paket, p.created_at,
                       l.nama_lokasi, k.kode, k.nama AS nama_paket, k.status AS status_paket,
                       " . $this->_sql_no_antrean() . "
                FROM permintaan p
                JOIN lokasi l ON l.id = p.id_lokasi
                JOIN paket k ON k.id = p.id_paket
                WHERE p.status = 'menunggu'
                ORDER BY p.created_at ASC, p.id ASC";

        return $this->db->query($sql)->result();
    }

    // Riwayat permintaan yang sudah diproses (untuk referensi petugas)
    public function riwayat_diproses($limit = 30)
    {
        $user_table = $this->db->protect_identifiers('user');
        $sql = "SELECT p.id, p.id_lokasi, p.id_paket, p.status, p.catatan, p.created_at, p.diproses_at,
                       l.nama_lokasi, k.kode, k.nama AS nama_paket,
                       u.nama AS nama_petugas
                FROM permintaan p
                JOIN lokasi l ON l.id = p.id_lokasi
                JOIN paket k ON k.id = p.id_paket
                LEFT JOIN {$user_table} u ON u.id = p.id_petugas
                WHERE p.status <> 'menunggu'
                ORDER BY COALESCE(p.diproses_at, p.created_at) DESC, p.id DESC
                LIMIT ?";

        return $this->db->query($sql, [(int) $limit])->result();
    }

    public function tolak($id, $id_petugas, $catatan = NULL)
    {
        $this->db->set('diproses_at', 'CURRENT_TIMESTAMP', FALSE);
        $this->db
            ->where('id', (int) $id)
            ->where('status', 'menunggu')
            ->update('permintaan', [
                'status'     => 'ditolak',
                'catatan'    => $catatan,
                'id_petugas' => (int) $id_petugas,
            ]);

        return $this->db->affected_rows() > 0;
    }

    // Return: [bool berhasil, string pesan]
    public function setujui($id, $id_petugas, $tgl_pinjam, $tgl_jatuh_tempo)
    {
        if ($tgl_jatuh_tempo < $tgl_pinjam) {
            return [FALSE, 'Tanggal jatuh tempo tidak boleh sebelum tanggal pinjam.'];
        }

        $this->db->trans_begin();

        // Kunci baris supaya dua petugas tidak memproses hal yang sama bersamaan
        $req = $this->db->query(
            "SELECT * FROM permintaan WHERE id = ? AND status = 'menunggu' FOR UPDATE",
            [(int) $id]
        )->row();
        if (!$req) {
            return $this->_gagal('Permintaan tidak ditemukan atau sudah diproses.');
        }

        $paket = $this->db->query(
            "SELECT * FROM paket WHERE id = ? FOR UPDATE",
            [(int) $req->id_paket]
        )->row();
        if (!$paket || $paket->status !== 'tersedia') {
            return $this->_gagal('Paket belum tersedia (masih dipinjam). Tunggu sampai dikembalikan.');
        }

        // Cek ulang aturan saat persetujuan
        if ($this->pernah_pinjam($req->id_lokasi, $req->id_paket)) {
            return $this->_gagal('Kelurahan ini sudah pernah meminjam paket tersebut.');
        }
        $berjalan = $this->db
            ->where('id_lokasi', (int) $req->id_lokasi)
            ->where('status', 'berjalan')
            ->count_all_results('peminjaman');
        if ($berjalan > 0) {
            return $this->_gagal('Kelurahan ini masih memiliki peminjaman yang berjalan.');
        }

        // 1. catat peminjaman (riwayat)
        $this->db->insert('peminjaman', [
            'id_paket'        => (int) $req->id_paket,
            'id_lokasi'       => (int) $req->id_lokasi,
            'jenis'           => 'pinjam',
            'tgl_pinjam'      => $tgl_pinjam,
            'tgl_jatuh_tempo' => $tgl_jatuh_tempo,
            'status'          => 'berjalan',
            'id_user'         => (int) $id_petugas,
        ]);

        // 2. posisi paket berubah otomatis
        $this->db
            ->where('id', (int) $req->id_paket)
            ->update('paket', [
                'status'    => 'dipinjam',
                'id_lokasi' => (int) $req->id_lokasi,
            ]);

        // 3. tandai permintaan selesai diproses
        $this->db->set('diproses_at', 'CURRENT_TIMESTAMP', FALSE);
        $this->db
            ->where('id', (int) $req->id)
            ->update('permintaan', [
                'status'     => 'disetujui',
                'id_petugas' => (int) $id_petugas,
            ]);

        if ($this->db->trans_status() === FALSE) {
            return $this->_gagal('Terjadi kesalahan database. Tidak ada data yang berubah.');
        }

        $this->db->trans_commit();
        return [TRUE, 'Permintaan disetujui dan peminjaman tercatat.'];
    }

    /* =========================================================
     * PRIVATE
     * ========================================================= */

    private function _gagal($pesan)
    {
        $this->db->trans_rollback();
        return [FALSE, $pesan];
    }

    // Nomor antrean: urutan permintaan 'menunggu' pada paket yang sama
    private function _sql_no_antrean()
    {
        return "CASE WHEN p.status = 'menunggu' THEN (
                    SELECT COUNT(*) FROM permintaan q
                    WHERE q.id_paket = p.id_paket
                      AND q.status = 'menunggu'
                      AND (q.created_at, q.id) <= (p.created_at, p.id)
                ) END AS no_antrean";
    }
}
