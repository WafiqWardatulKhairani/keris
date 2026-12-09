<?php

namespace App\Controllers\PenetapanKonteks;

use App\Models\ProsesBisnisModel;
use App\Models\KonteksProsesBisnisModel;

class ProsesBisnisController extends BaseContextController
{
    protected $model;
    protected $junctionModel;

    public function __construct()
    {
        $this->model = new ProsesBisnisModel();
        $this->junctionModel = new KonteksProsesBisnisModel();
    }

    /**
     * Validasi akses berdasarkan konteks.
     * Mode manage hanya untuk admin dan operator tim terkait.
     */
    private function validateKonteksAccess($idKonteks, bool $manage = false): bool
    {
        if (!$idKonteks) {
            return false;
        }

        $role = session('role') ?? session('user_role');

        if ($manage) {
            return $this->canManageContext($idKonteks);
        }

        if ($role === 'admin') {
            return true;
        }

        if (!in_array($role, ['operator', 'ketua', 'pimpinan'], true)) {
            return false;
        }

        $db = \Config\Database::connect();

        $konteks = $db->table('konteks')
            ->select('id_tim')
            ->where('id_konteks', $idKonteks)
            ->get()
            ->getRowArray();

        if (!$konteks) {
            return false;
        }

        return in_array(
            (int) $konteks['id_tim'],
            $this->getUserTeamIds(),
            true
        );
    }

    /**
     * Mengambil data Proses Bisnis berdasarkan ID.
     */
    private function getProsesBisnis($id)
    {
        return $this->junctionModel
            ->where('id_konteks_proses', $id)
            ->first();
    }

    public function index()
    {
        $activeKonteks = $this->getActiveKonteks();

        $allProses = $this->model
            ->orderBy('kode_proses', 'ASC')
            ->findAll();

        $selectedProses = [];
        $selectedProsesData = [];

        if ($activeKonteks) {
            $rows = $this->junctionModel
                ->getByKonteks($activeKonteks['id_konteks']);

            $selectedProses = array_column($rows, 'id_proses');
            $selectedProsesData = $rows;
        }

        $canEdit = $activeKonteks
            ? $this->canManageContext($activeKonteks['id_konteks'])
            : false;

        return view('penetapan_konteks/index', array_merge(
            $this->contextData(),
            [
                'activeTab' => 'proses_bisnis',
                'allProses' => $allProses,
                'selectedProses' => $selectedProses,
                'selectedProsesData' => $selectedProsesData,
                'canEdit' => $canEdit,
            ]
        ));
    }


    /**
     * Tambah Proses Bisnis.
     * Hanya menyimpan ke konteks_proses_bisnis.
     */
    public function store()
    {
        if (!$this->request->isAJAX()) {
            return redirect()->back();
        }

        $idKonteks = $this->request->getPost('id_konteks');

        if (!$this->validateKonteksAccess($idKonteks, true)) {
            return $this->response
                ->setStatusCode(403)
                ->setJSON([
                    'status' => 'error',
                    'message' => 'Tidak memiliki akses untuk menambah Proses Bisnis.'
                ]);
        }

        $idProses = $this->request->getPost('id_proses');

        if (empty($idProses)) {
            return $this->response
                ->setStatusCode(422)
                ->setJSON([
                    'status' => 'error',
                    'message' => 'Proses Bisnis wajib dipilih.'
                ]);
        }

        $db = \Config\Database::connect();

        $db->table('konteks_proses_bisnis')->insert([
            'id_konteks' => $idKonteks,
            'id_proses' => $idProses,
            'deskripsi_proses' => $this->request->getPost('deskripsi_proses'),
        ]);

        if ($db->affectedRows() < 1) {
            return $this->response
                ->setStatusCode(500)
                ->setJSON([
                    'status' => 'error',
                    'message' => 'Gagal menyimpan Proses Bisnis.'
                ]);
        }

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Proses Bisnis berhasil ditambahkan.'
        ]);
    }

    /**
     * Ubah Proses Bisnis.
     * Tidak mengubah Sasaran Kinerja.
     */
  public function update($id)
{
    if (!$this->request->isAJAX()) {
        return redirect()->back();
    }

    $existing = $this->getProsesBisnis($id);

    if (!$existing) {
        return $this->response->setStatusCode(404)->setJSON([
            'status' => 'error',
            'message' => 'Data Proses Bisnis tidak ditemukan.'
        ]);
    }

    if (!$this->validateKonteksAccess($existing['id_konteks'], true)) {
        return $this->response->setStatusCode(403)->setJSON([
            'status' => 'error',
            'message' => 'Tidak memiliki akses untuk mengubah Proses Bisnis.'
        ]);
    }

    $idProses = $this->request->getPost('id_proses');
    $idSasaran = $this->request->getPost('id_sasaran');
    $uraianSasaran = trim($this->request->getPost('uraian_sasaran') ?? '');

    if (empty($idProses)) {
        return $this->response->setStatusCode(422)->setJSON([
            'status' => 'error',
            'message' => 'Proses Bisnis wajib dipilih.'
        ]);
    }

    $db = \Config\Database::connect();
    $db->transStart();

    // Update Proses Bisnis
    $db->table('konteks_proses_bisnis')
        ->where('id_konteks_proses', $id)
        ->update([
            'id_proses' => $idProses,
            'deskripsi_proses' => $this->request->getPost('deskripsi_proses'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

    // Update atau tambah Sasaran Kinerja
    if (!empty($idSasaran)) {
        $db->table('sasaran_kinerja')
            ->where('id_sasaran', $idSasaran)
            ->where('id_konteks_proses', $id)
            ->update([
                'uraian_sasaran' => $uraianSasaran,
            ]);
    } elseif ($uraianSasaran !== '') {
        $db->table('sasaran_kinerja')->insert([
            'id_konteks_proses' => $id,
            'uraian_sasaran' => $uraianSasaran,
        ]);
    }

    $db->transComplete();

    if ($db->transStatus() === false) {
        return $this->response->setStatusCode(500)->setJSON([
            'status' => 'error',
            'message' => 'Gagal menyimpan perubahan Proses Bisnis dan Sasaran Kinerja.'
        ]);
    }

    return $this->response->setJSON([
        'status' => 'success',
        'message' => 'Proses Bisnis dan Sasaran Kinerja berhasil diperbarui.'
    ]);
}

    /**
     * Detail Proses Bisnis.
     */
    public function detail($id)
    {
        if (!$this->request->isAJAX()) {
            return redirect()->back();
        }

        $data = $this->junctionModel
           ->select('
    konteks_proses_bisnis.*,
    proses_bisnis.kode_proses,
    proses_bisnis.jenis_proses,
    proses_bisnis.uraian_proses,
    sasaran_kinerja.id_sasaran,
    sasaran_kinerja.uraian_sasaran
')
            ->join(
                'proses_bisnis',
                'proses_bisnis.id_proses = konteks_proses_bisnis.id_proses'
            )
            ->join(
                'sasaran_kinerja',
                'sasaran_kinerja.id_konteks_proses = konteks_proses_bisnis.id_konteks_proses',
                'left'
            )
            ->where('konteks_proses_bisnis.id_konteks_proses', $id)
            ->first();

        if (!$data) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                ]);
        }

        return $this->response->setJSON([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    /**
     * Hapus Proses Bisnis.
     * Tidak menghapus Sasaran Kinerja.
     */
    public function delete($id)
    {
        if (!$this->request->isAJAX()) {
            return redirect()->back();
        }

        $existing = $this->getProsesBisnis($id);

        if (!$existing) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON([
                    'status' => 'error',
                    'message' => 'Data Proses Bisnis tidak ditemukan.'
                ]);
        }

        if (!$this->validateKonteksAccess($existing['id_konteks'], true)) {
            return $this->response
                ->setStatusCode(403)
                ->setJSON([
                    'status' => 'error',
                    'message' => 'Tidak memiliki akses untuk menghapus Proses Bisnis.'
                ]);
        }

        $db = \Config\Database::connect();

        $jumlahSasaran = $db->table('sasaran_kinerja')
            ->where('id_konteks_proses', $id)
            ->countAllResults();

        if ($jumlahSasaran > 0) {
            return $this->response
                ->setStatusCode(409)
                ->setJSON([
                    'status' => 'error',
                    'message' => 'Proses Bisnis tidak dapat dihapus karena masih memiliki Sasaran Kinerja. Hapus atau pindahkan Sasaran Kinerja terlebih dahulu.'
                ]);
        }

        $db->table('konteks_proses_bisnis')
            ->where('id_konteks_proses', $id)
            ->delete();

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Proses Bisnis berhasil dihapus.'
        ]);
    }

    /**
     * Refresh tabel Proses Bisnis.
     */
   public function ajaxTable()
{
    $activeKonteks = $this->getActiveKonteks();

    log_message('error', 'DEBUG PENETAPAN KONTEKS: ' . json_encode([
    'global_tahun' => session('global_tahun'),
    'global_id_tim' => session('global_id_tim'),
    'global_id_kegiatan' => session('global_id_kegiatan'),
    'active_konteks' => $activeKonteks['id_konteks'] ?? null,
]));

    $selectedProsesData = [];
    $idKonteks = null;

    if ($activeKonteks) {
        $idKonteks = $activeKonteks['id_konteks'];

        $selectedProsesData = $this->junctionModel
            ->getByKonteks($idKonteks);
    }

    $canEdit = $activeKonteks
        ? $this->canManageContext($activeKonteks['id_konteks'])
        : false;

    $allProses = $this->model
        ->orderBy('kode_proses', 'ASC')
        ->findAll();

    return view(
        'penetapan_konteks/tabs/proses_bisnis/_table_section',
        [
            'data' => $selectedProsesData,
            'allProses' => $allProses,
            'idKonteks' => $idKonteks,
            'canEdit' => $canEdit,
        ]
    );
}
}
