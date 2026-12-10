<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboard extends MY_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->require_login();
        $this->load->model(['Paket_model', 'Peminjaman_model', 'Permintaan_model', 'User_model']);
    }

    public function index()
    {
        $data['title']               = 'Dashboard';
        $data['titlePage']           = 'Dashboard';
        $data['stat']                = $this->Paket_model->statistik();
        $data['paket']               = $this->Paket_model->get_all();
        $data['terlambat']           = $this->Peminjaman_model->get_all(['status' => 'terlambat']);
        $data['permintaan_menunggu'] = is_petugas() ? (int) $this->Permintaan_model->jumlah_menunggu() : 0;
        $data['verifikasi_menunggu'] = is_admin() ? (int) $this->User_model->jumlah_kelurahan_menunggu() : 0;
        $this->render('backend/dashboard/index', $data, 'dashboard');
    }
}
