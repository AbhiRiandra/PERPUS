<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Katalog
 * Halaman publik katalog paket buku (dapat diakses tanpa login)
 * sekaligus mode interaktif untuk akun kelurahan yang sudah login.
 */
class Katalog extends MY_Controller {

    const PER_PAGE = 25;

    public function __construct()
    {
        parent::__construct();
        $this->load->model(['Paket_model', 'Buku_model', 'Permintaan_model']);
    }

    /** Daftar seluruh paket buku */
    public function index()
    {
        $kelurahan = $this->_kelurahan_user();
        $status    = $this->input->get('status', TRUE);
        $status    = in_array($status, ['tersedia', 'dipinjam'], TRUE) ? $status : '';

        $data['titlePage']         = 'Katalog Paket Buku';
        $data['nav_active']        = 'katalog';
        $data['kelurahan']         = $kelurahan;
        $data['status']            = $status;
        $data['paket']             = $this->Paket_model->get_all($status);
        $data['pernah_pinjam_ids'] = $kelurahan && !empty($kelurahan['id_lokasi'])
            ? $this->Permintaan_model->id_paket_pernah_dipinjam($kelurahan['id_lokasi'])
            : [];
        $data['pesan_aktif']       = $kelurahan && !empty($kelurahan['id_lokasi'])
            ? $this->Permintaan_model->pesan_paket_aktif($kelurahan['id_lokasi'])
            : NULL;

        $this->loadPartials('katalog/index', $data);
    }

    /** Detail paket beserta daftar judul buku (pencarian + pagination) */
    public function detail($id = 0)
    {
        $kelurahan = $this->_kelurahan_user();
        $paket     = $this->Paket_model->get_by_id((int) $id);
        if (!$paket) {
            show_404();
            return;
        }

        $q           = trim((string) $this->input->get('q', TRUE));
        $page        = max(1, (int) $this->input->get('page'));
        $total_buku  = $this->Buku_model->count_by_paket($paket['id'], $q);
        $total_pages = max(1, (int) ceil($total_buku / self::PER_PAGE));
        if ($page > $total_pages) {
            $page = $total_pages;
        }
        $offset = ($page - 1) * self::PER_PAGE;

        $data['titlePage']       = 'Katalog Paket ' . $paket['kode'];
        $data['nav_active']      = 'katalog';
        $data['kelurahan']       = $kelurahan;
        $data['paket']           = $paket;
        $data['aktif']           = $this->Paket_model->get_aktif($paket['id']);
        $data['buku']            = $this->Buku_model->get_by_paket_paginated($paket['id'], $q, self::PER_PAGE, $offset);
        $data['q']               = $q;
        $data['page']            = $page;
        $data['per_page']        = self::PER_PAGE;
        $data['total_buku']      = $total_buku;
        $data['total_pages']     = $total_pages;
        $data['offset']          = $offset;
        $data['warning_request'] = ($kelurahan && !empty($kelurahan['id_lokasi']))
            ? $this->Permintaan_model->cek_bisa_request($kelurahan['id_lokasi'], $paket['id'])
            : NULL;

        $this->loadPartials('katalog/detail', $data);
    }

    /** Ambil sesi kelurahan jika sedang login (tanpa memaksa login di /katalog) */
    private function _kelurahan_user()
    {
        $user = $this->auth_session->user('kelurahan');
        // Jika mengakses URL /kelurahan/* tapi belum login sebagai kelurahan, arahkan ke login
        if ($this->auth_session->current_context() === 'kelurahan' && $user === NULL) {
            redirect('login');
        }
        return $user;
    }
}
