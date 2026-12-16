<?php

namespace App\Controllers\PenetapanKonteks;

use App\Models\KonteksModel;
use App\Models\KonteksPemangkuModel;
use App\Models\KonteksPeraturanModel;
use App\Models\ProsesBisnisModel;
use App\Models\KonteksProsesBisnisModel;
use App\Models\PemangkuKepentinganModel;
use App\Models\PeraturanTerkaitModel;
use App\Models\TimKerjaModel;
use App\Models\SasaranStrategisModel;
use App\Models\PengelolaRisikoModel;
use App\Models\PenugasanPengelolaModel;
use App\Models\KegiatanModel;
use App\Models\WilayahModel;

class KonteksController extends BaseContextController
{
    protected $model;

    public function __construct()
    {
        $this->model = new KonteksModel();
    }

    private function validateKonteksAccess($idKonteks): bool
    {
        $row = $this->model
            ->select('id_tim')
            ->where('id_konteks', $idKonteks)
            ->first();

        if (!$row) {
            return false;
        }

        $role = session('user_role');

        // Admin boleh akses semua tim
        if ($role === 'admin') {
            return true;
        }

        // Ketua tetap mengikuti rule existing
        if ($role === 'ketua') {
            return false;
        }

        // Ambil seluruh tim yang dimiliki user
        $userTim = session('user_tim') ?? [];

        // Fallback untuk kompatibilitas akun/data lama
        if (empty($userTim) && session('id_tim')) {
            $userTim = [session('id_tim')];
        }

        $userTim = array_map('strval', $userTim);

        return in_array(
            (string) $row['id_tim'],
            $userTim,
            true
        );
    }

    public function show($id)
    {
        if ((int)$id === 0) {
            return view(
                'penetapan_konteks/index',
                [
                    'activeKonteks'      => null,
                    'listKonteks'        => $this->getListKonteks(),
                    'activeTab'          => 'konteks',
                    'mode'               => 'create',
                    'hasKegiatan'        => true,
                    'hasScope'           => false,
                    'hideGlobalContext'  => false,
                ]
            );
        }

        $activeKonteks = $this->getActiveKonteks($id);
        log_message(
            'error',
            'SHOW KONTEKS => ID=' . $id .
                ' STATUS=' . ($activeKonteks['status'] ?? 'NULL')
        );

        if (!$activeKonteks) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $requestedTahun    = session('global_tahun');
        $requestedTim      = session('global_id_tim');
        $requestedKegiatan = session('global_id_kegiatan');

        $hasTim = !empty($requestedTim);

        $hasSpecificKegiatan = !empty($requestedKegiatan)
            && $requestedKegiatan !== 'all';

        $hasKegiatan = $hasTim;

        // Kalau user memilih kegiatan tertentu
        if ($hasTim) {
            $isMatch =
                (int) $activeKonteks['tahun'] === (int) $requestedTahun
                && (int) $activeKonteks['id_tim'] === (int) $requestedTim;

            if ($hasSpecificKegiatan) {
                $isMatch = $isMatch
                    && (int) $activeKonteks['id_kegiatan'] === (int) $requestedKegiatan;
            }

            if (!$isMatch) {
                return redirect()->to(site_url('penetapan-konteks/konteks'));
            }
        }

        $hasScope = true;

        $pemilikRisiko = (new PengelolaRisikoModel())
            ->getPemilikByWilayah(1);

        $pengelolaRisiko = (new PenugasanPengelolaModel())
            ->getKetuaTimWithFallback(
                (int)$activeKonteks['id_tim'],
                (int)$activeKonteks['tahun']
            );

        $listPemangku = (new PemangkuKepentinganModel())->findAll();
        $listPeraturan = (new PeraturanTerkaitModel())->findAll();
        $listTimKerja = (new TimKerjaModel())->findAll();
        $listSasaran = (new SasaranStrategisModel())->findAll();

        $db = \Config\Database::connect();

        $idTimAktif = (int) $activeKonteks['id_tim'];


        $idTimAktif = (int) $activeKonteks['id_tim'];
        $tahunAktif = (int) $activeKonteks['tahun'];

        // Ambil indikator berdasarkan Tim Kerja dan Tahun aktif
        $selectedSasaranStrategis = $db->table('tim_sasaran_strategis tss')
            ->select('
        ss.id_sasaran_strategis,
        ss.id_sasaran,
        s.id_tujuan
    ')
            ->join(
                'sasaran_strategis ss',
                'ss.id_sasaran_strategis = tss.id_sasaran_strategis'
            )
            ->join(
                'sasaran s',
                's.id_sasaran = ss.id_sasaran'
            )
            ->where('tss.id_tim', $idTimAktif)
            ->where('tss.tahun', $tahunAktif)
            ->orderBy('ss.id_sasaran_strategis', 'ASC')
            ->get()
            ->getRowArray();

        $selectedHierarki = $selectedSasaranStrategis ?? [];

        $listWilayah = (new WilayahModel())
            ->orderBy('nama_wilayah', 'ASC')
            ->findAll();

        $selectedProsesData = (new KonteksProsesBisnisModel())
            ->getByKonteks($id);

        $allProses = (new ProsesBisnisModel())
            ->orderBy('kode_proses', 'ASC')
            ->findAll();

        $sasaranOrganisasi = \Config\Database::connect()
            ->table('konteks_proses_bisnis kpb')
            ->select('
        kpb.id_konteks_proses,
        kpb.deskripsi_proses,
        pb.kode_proses,
        pb.jenis_proses,
        pb.uraian_proses,
        sk.id_sasaran,
        sk.uraian_sasaran
    ')
            ->join('proses_bisnis pb', 'pb.id_proses = kpb.id_proses')
            ->join('sasaran_kinerja sk', 'sk.id_konteks_proses = kpb.id_konteks_proses', 'left')
            ->where('kpb.id_konteks', $id)
            ->orderBy('pb.kode_proses', 'ASC')
            ->get()
            ->getResultArray();

        $user = session('user');

        $canManageContext = in_array(
            $user['role'] ?? '',
            ['admin', 'operator']
        );

        // Saat membuka konteks yang sudah ada, tampilkan mode view terlebih dahulu
        $mode = 'view';

        // Berubah ke mode edit hanya jika user menekan tombol Edit
        if (session('konteks_mode') === 'edit' && $canManageContext) {
            $mode = 'edit';
            session()->remove('konteks_mode');
        }

        $selectedPemangku = (new KonteksPemangkuModel())
            ->select('
        konteks_pemangku.id_konteks_pemangku,
        pemangku_kepentingan.id_pemangku,
        pemangku_kepentingan.nama_instansi,
        konteks_pemangku.hubungan AS hubungan_konteks,
        konteks_pemangku.nama_lainnya
    ')
            ->join(
                'pemangku_kepentingan',
                'pemangku_kepentingan.id_pemangku = konteks_pemangku.id_pemangku'
            )
            ->where('konteks_pemangku.id_konteks', $id)
            ->findAll();

        $selectedPeraturan = (new KonteksPeraturanModel())
            ->select('
        konteks_peraturan.id_konteks_peraturan,
        konteks_peraturan.id_konteks,
        konteks_peraturan.id_peraturan,
        konteks_peraturan.nama_peraturan_lainnya,
        peraturan_terkait.nama_peraturan,
        peraturan_terkait.is_default
    ')
            ->join(
                'peraturan_terkait',
                'peraturan_terkait.id_peraturan = konteks_peraturan.id_peraturan',
                'left'
            )
            ->where('konteks_peraturan.id_konteks', $id)
            ->findAll();

        log_message('error', 'JUMLAH PEMANGKU: ' . count($selectedPemangku));
        log_message('error', 'JUMLAH PERATURAN: ' . count($selectedPeraturan));

        log_message('error', 'DATA PEMANGKU: ' . json_encode($selectedPemangku));
        log_message('error', 'DATA PERATURAN: ' . json_encode($selectedPeraturan));

        return view(
            'penetapan_konteks/index',
            array_merge(
                $this->contextData($id),
                [
                    'activeTab'         => 'konteks',
                    'mode' => $mode,
                    'hasKegiatan' => $hasTim,
                    'hasScope' => $hasScope,
                    'hideGlobalContext' => false,
                    'listPemangku'      => $listPemangku,
                    'listPeraturan'     => $listPeraturan,
                    'listTimKerja'      => $listTimKerja,
                    'listSasaran'       => $listSasaran,
                    'selectedSasaranStrategis' => $selectedSasaranStrategis,
                    'selectedHierarki' => $selectedHierarki,
                    'listWilayah'       => $listWilayah,
                    'pemilikRisiko'   => $pemilikRisiko,
                    'pengelolaRisiko' => $pengelolaRisiko,
                    'allProses'         => $allProses,
                    'sasaranOrganisasi' => $sasaranOrganisasi,
                    'selectedPemangku'  => $selectedPemangku,
                    'selectedPeraturan' => $selectedPeraturan,
                ]
            )
        );
    }

    public function redirectToActive()
    {
        $tahun      = session('global_tahun') ?? date('Y');
        $idTim      = session('global_id_tim') ?? session('id_tim');
        $idKegiatan = session('global_id_kegiatan');

        // PRIORITAS 1: Kegiatan tertentu dipilih
        if (!empty($idKegiatan)) {
            $konteks = $this->model
                ->where('tahun', $tahun)
                ->where('id_tim', $idTim)
                ->where('id_kegiatan', $idKegiatan)
                ->first();

            if ($konteks) {
                return redirect()->to(
                    site_url('penetapan-konteks/konteks/' . $konteks['id_konteks'])
                );
            }

            return redirect()->to(
                site_url('penetapan-konteks/konteks/0')
            );
        }

        // PRIORITAS 2: Semua Kegiatan
        $konteks = $this->model
            ->where('tahun', $tahun)
            ->where('id_tim', $idTim)
            ->orderBy('id_kegiatan', 'ASC')
            ->first();

        if (!$konteks) {
            return redirect()->to(
                site_url('penetapan-konteks/konteks/0')
            );
        }

        // PENTING:
        // Jangan mengubah global_id_kegiatan menjadi kegiatan pertama.
        // Biarkan tetap NULL agar Semua Kegiatan tetap terpilih.

        return redirect()->to(
            site_url('penetapan-konteks/konteks/' . $konteks['id_konteks'])
        );
    }


    public function edit($id)
    {
        if (!$this->validateKonteksAccess($id)) {
            return redirect()
                ->back()
                ->with(
                    'error',
                    'Anda tidak memiliki akses untuk mengubah konteks ini.'
                );
        }
        $activeKonteks = $this->getActiveKonteks($id);

        if (!$activeKonteks) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        if (!$this->validateKonteksAccess($id)) {
            return redirect()->to(
                site_url('penetapan-konteks/konteks/' . $id)
            );
        }

        session()->set('konteks_mode', 'edit');

        return redirect()->to(
            site_url('penetapan-konteks/konteks/' . $id)
        );
    }

    /* INDEX (LOAD FULL PAGE) */
    public function index()
    {
        $listPemangku = (new PemangkuKepentinganModel())->findAll();
        $listPeraturan = (new PeraturanTerkaitModel())->findAll();
        $listTimKerja = (new TimKerjaModel())->findAll();
        $listSasaran = (new SasaranStrategisModel())->findAll();

        // FILTER
        $filterTahun  = $this->request->getGet('tahun');
        $filterTim    = $this->request->getGet('id_tim');
        $filterStatus = $this->request->getGet('status');

        $builder = $this->model
            ->select('
                konteks.*,
                tim_kerja.nama_tim,
                sasaran_strategis.uraian_sasaran,
                kegiatan.nama_kegiatan,
                p.nama as nama_pemilik,
                g.nama as nama_pengelola
            ')
            ->join('tim_kerja', 'tim_kerja.id_tim = konteks.id_tim', 'left')
            ->join('sasaran_strategis', 'sasaran_strategis.id_sasaran_strategis = konteks.id_sasaran_strategis', 'left')
            ->join('kegiatan', 'kegiatan.id_kegiatan = konteks.id_kegiatan', 'left')
            ->join('pengelola_risiko p', 'p.id = konteks.pemilik_risiko_id', 'left')
            ->join('pengelola_risiko g', 'g.id = konteks.pengelola_risiko_id', 'left');

        if (!empty($filterTahun)) {
            $builder->where('konteks.tahun', $filterTahun);
        }

        if (!empty($filterTim)) {
            $builder->where('konteks.id_tim', $filterTim);
        }

        if (!empty($filterStatus)) {

            if ($filterStatus === 'lengkap') {
                $builder->where('konteks.status', 'lengkap');
            }

            if ($filterStatus === 'draft') {
                $builder->groupStart()
                    ->where('konteks.status IS NULL', null, false)
                    ->orWhere('konteks.status !=', 'lengkap')
                    ->groupEnd();
            }
        }

        $perPage = (int) ($this->request->getGet('perPage') ?? 5);

        $data  = $builder->orderBy('tahun', 'DESC')->paginate($perPage);
        $pager = $this->model->pager;

        $total       = $pager->getTotal();
        $currentPage = $pager->getCurrentPage();
        $from        = ($currentPage - 1) * $perPage + 1;
        $to          = $from + count($data) - 1;

        if ($total == 0) {
            $from = 0;
            $to   = 0;
        }

        $listWilayah = (new WilayahModel())
            ->orderBy('nama_wilayah', 'ASC')
            ->findAll();

        $listTahun = $this->model
            ->select('tahun')
            ->distinct()
            ->orderBy('tahun', 'DESC')
            ->findAll();

        return view(
            'penetapan_konteks/index',
            array_merge(
                $this->contextData(),
                [
                    'activeTab'       => 'ruang_lingkup',
                    'data'            => $data,
                    'pager'           => $pager,
                    'from'            => $from,
                    'to'              => $to,
                    'total'           => $total,
                    'perPage'         => $perPage,
                    'listPemangku'    => $listPemangku,
                    'listPeraturan'   => $listPeraturan,
                    'listTimKerja' => $listTimKerja,
                    'listSasaran'     => $listSasaran,
                    'listWilayah'     => $listWilayah,
                    'listTahun' => $listTahun,
                    'filters' => [
                        'tahun'  => $filterTahun,
                        'id_tim' => $filterTim,
                        'status' => $filterStatus,
                    ],
                    'hideGlobalContext' => true,
                ]
            )
        );
    }

    public function createDraft()
    {
        if (!$this->request->isAJAX()) {
            return redirect()->back();
        }

        $toInt = fn($v) => $v !== '' && $v !== null ? (int) $v : null;

        $data = [
            'tahun'       => (int) $this->request->getPost('tahun'),
            'id_tim'      => $toInt($this->request->getPost('id_tim')),
            'id_kegiatan' => $toInt($this->request->getPost('id_kegiatan')),
            'status'      => 'draft',
        ];
        $exists = $this->model
            ->where('tahun', $data['tahun'])
            ->where('id_tim', $data['id_tim'])
            ->first();

        if ($exists) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Tim Kerja ini sudah memiliki ruang lingkup pada tahun tersebut.'
            ]);
        }

        if ($exists) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Kegiatan tersebut sudah memiliki ruang lingkup pada tahun yang sama.'
            ]);
        }

        $this->model->insert($data);

        $id = $this->model->getInsertID();
        session()->set([
            'global_tahun'       => $data['tahun'],
            'global_id_tim'      => $data['id_tim'],
            'global_id_kegiatan' => $data['id_kegiatan'],
        ]);

        return $this->response->setJSON([
            'status' => 'success',
            'id'     => $id,
        ]);
    }


    /* UPDATE RUANG LINGKUP */
    public function updateRuangLingkup()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(400)->setJSON([
                'status' => 'error',
                'message' => 'Permintaan tidak valid.'
            ]);
        }

        $id = (int) $this->request->getPost('id_konteks');

        $tahun = (int) $this->request->getPost('tahun');
        $idTim = (int) $this->request->getPost('id_tim');
        $idKegiatan = (int) $this->request->getPost('id_kegiatan');

        if ($id <= 0 || $tahun <= 0 || $idTim <= 0 || $idKegiatan <= 0) {
            return $this->response->setStatusCode(422)->setJSON([
                'status' => 'error',
                'message' => 'Data ruang lingkup belum lengkap.'
            ]);
        }

        if (!$this->validateKonteksAccess($id)) {
            return $this->response->setStatusCode(403)->setJSON([
                'status' => 'error',
                'message' => 'Tidak punya akses.'
            ]);
        }

        $konteks = $this->model->find($id);

        if (!$konteks) {
            return $this->response->setStatusCode(404)->setJSON([
                'status' => 'error',
                'message' => 'Ruang lingkup tidak ditemukan.'
            ]);
        }

        // Cegah duplikasi ruang lingkup
        $exists = $this->model
            ->where('tahun', $tahun)
            ->where('id_tim', $idTim)
            ->where('id_kegiatan', $idKegiatan)
            ->where('id_konteks !=', $id)
            ->first();

        if ($exists) {
            return $this->response->setStatusCode(422)->setJSON([
                'status' => 'error',
                'message' => 'Kegiatan tersebut sudah memiliki ruang lingkup pada tahun yang sama.'
            ]);
        }

        $updated = $this->model->update($id, [
            'tahun' => $tahun,
            'id_tim' => $idTim,
            'id_kegiatan' => $idKegiatan,
        ]);

        if (!$updated) {
            return $this->response->setStatusCode(500)->setJSON([
                'status' => 'error',
                'message' => 'Gagal memperbarui ruang lingkup.'
            ]);
        }

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Ruang lingkup berhasil diperbarui.'
        ]);
    }

    /* STORE (AJAX CREATE) */
    public function store()
    {
        if (!$this->request->isAJAX()) {
            return redirect()->back();
        }

        $db = \Config\Database::connect();

        $idKonteks = (int) $this->request->getPost('id_konteks');

        $idIndikator = $this->request->getPost('id_sasaran_strategis');
        $idIndikator = ($idIndikator !== '' && $idIndikator !== null)
            ? (int) $idIndikator
            : null;

        // Validasi indikator jika dipilih
        if ($idIndikator !== null) {
            $indikatorValid = $db->table('sasaran_strategis')
                ->where('id_sasaran_strategis', $idIndikator)
                ->countAllResults();

            if (!$indikatorValid) {
                return $this->response
                    ->setStatusCode(422)
                    ->setJSON([
                        'status' => 'error',
                        'message' => 'Indikator Sasaran Strategis tidak valid.'
                    ]);
            }
        }

        // Ambil Tim Kerja dari konteks
        $konteks = $db->table('konteks')
            ->select('id_tim, tahun')
            ->where('id_konteks', $idKonteks)
            ->get()
            ->getRowArray();

        if (!$konteks) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON([
                    'status' => 'error',
                    'message' => 'Konteks tidak ditemukan.'
                ]);
        }

        $idTim = (int) $konteks['id_tim'];
        $tahun = (int) $konteks['tahun'];

        $db->transStart();

        // Update status konteks saja.
        // Indikator tidak lagi disimpan di tabel konteks.
        $db->table('konteks')
            ->where('id_konteks', $idKonteks)
            ->update([
                'status' => 'lengkap'
            ]);

        // Ganti pilihan indikator hanya untuk Tim Kerja dan Tahun aktif.
        $db->table('tim_sasaran_strategis')
            ->where('id_tim', $idTim)
            ->where('tahun', $tahun)
            ->delete();

        if ($idIndikator !== null) {
            $db->table('tim_sasaran_strategis')->insert([
                'id_tim' => $idTim,
                'tahun' => $tahun,
                'id_sasaran_strategis' => $idIndikator
            ]);
        }

        // Simpan peraturan
        $peraturanModel = new KonteksPeraturanModel();

        $peraturanModel
            ->where('id_konteks', $idKonteks)
            ->delete();

        foreach ($this->request->getPost('peraturan') ?? [] as $idPeraturan) {
            $peraturanModel->insert([
                'id_konteks' => $idKonteks,
                'id_peraturan' => $idPeraturan
            ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response
                ->setStatusCode(500)
                ->setJSON([
                    'status' => 'error',
                    'message' => 'Gagal menyimpan data.'
                ]);
        }

        return $this->response->setJSON([
            'status'   => 'success',
            'message'  => 'Data berhasil disimpan',
            'redirect' => site_url('identifikasi-risiko')
        ]);
    }

    /* UPDATE (AJAX EDIT) */
    public function update()
    {
        if (!$this->request->isAJAX()) {
            return redirect()->back();
        }

        $id = (int) $this->request->getPost('id_konteks');

        if (!$this->validateKonteksAccess($id)) {
            return $this->response
                ->setStatusCode(403)
                ->setJSON([
                    'status' => 'error',
                    'message' => 'Tidak punya akses'
                ]);
        }

        $db = \Config\Database::connect();

        $idIndikator = $this->request->getPost('id_sasaran_strategis');
        $idIndikator = ($idIndikator !== '' && $idIndikator !== null)
            ? (int) $idIndikator
            : null;

        // Validasi indikator jika dipilih
        if ($idIndikator !== null) {
            $indikatorValid = $db->table('sasaran_strategis')
                ->where('id_sasaran_strategis', $idIndikator)
                ->countAllResults();

            if (!$indikatorValid) {
                return $this->response
                    ->setStatusCode(422)
                    ->setJSON([
                        'status' => 'error',
                        'message' => 'Indikator Sasaran Strategis tidak valid.'
                    ]);
            }
        }

        $konteks = $db->table('konteks')
            ->select('id_tim, tahun')
            ->where('id_konteks', $id)
            ->get()
            ->getRowArray();

        if (!$konteks) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON([
                    'status' => 'error',
                    'message' => 'Konteks tidak ditemukan.'
                ]);
        }

        $idTim = (int) $konteks['id_tim'];
        $tahun = (int) $konteks['tahun'];

        $db->transStart();

        // Ganti pilihan indikator hanya untuk Tim Kerja dan Tahun aktif.
        $db->table('tim_sasaran_strategis')
            ->where('id_tim', $idTim)
            ->where('tahun', $tahun)
            ->delete();

        if ($idIndikator !== null) {
            $db->table('tim_sasaran_strategis')->insert([
                'id_tim' => $idTim,
                'tahun' => $tahun,
                'id_sasaran_strategis' => $idIndikator
            ]);
        }

        // UPDATE PERATURAN
        $peraturanModel = new KonteksPeraturanModel();

        $peraturanModel
            ->where('id_konteks', $id)
            ->delete();

        foreach ($this->request->getPost('peraturan') ?? [] as $idPeraturan) {
            $peraturanModel->insert([
                'id_konteks' => $id,
                'id_peraturan' => $idPeraturan
            ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response
                ->setStatusCode(500)
                ->setJSON([
                    'status' => 'error',
                    'message' => 'Gagal memperbarui data.'
                ]);
        }

        return $this->response->setJSON([
            'status'   => 'success',
            'message'  => 'Data berhasil diubah',
            'redirect' => site_url(
                'penetapan-konteks/konteks/' . $id
            )
        ]);
    }

    private function validatePemangkuRowAccess(int $idKonteks): bool
    {
        $role = session('user_role') ?? session('role');

        if ($role === 'admin') {
            return true;
        }

        if ($role !== 'operator') {
            return false;
        }

        return $this->validateKonteksAccess($idKonteks);
    }

    public function storePemangku()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(400);
        }

        $idKonteks = (int) $this->request->getPost('id_konteks');

        if (!$this->validatePemangkuRowAccess($idKonteks)) {
            return $this->response->setStatusCode(403)->setJSON([
                'status' => 'error',
                'message' => 'Anda tidak memiliki akses.'
            ]);
        }

        $idPemangku = (int) $this->request->getPost('id_pemangku');
        $hubungan = trim($this->request->getPost('hubungan') ?? '');
        $namaLainnya = trim($this->request->getPost('nama_lainnya') ?? '');

        $master = (new PemangkuKepentinganModel())->find($idPemangku);

        if (!$master || $hubungan === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'status' => 'error',
                'message' => 'Nama instansi dan hubungan wajib diisi.'
            ]);
        }

        $isOther = ($master['nama_instansi'] ?? '') === 'Lainnya, sebutkan ...';

        if ($isOther && $namaLainnya === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'status' => 'error',
                'message' => 'Nama instansi lainnya wajib diisi.'
            ]);
        }

        $model = new KonteksPemangkuModel();

        $model->insert([
            'id_konteks' => $idKonteks,
            'id_pemangku' => $idPemangku,
            'hubungan' => $hubungan,
            'nama_lainnya' => $namaLainnya ?: null
        ]);

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Pemangku Kepentingan berhasil ditambahkan.'
        ]);
    }

    public function updatePemangkuRow($id)
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(400);
        }

        $model = new KonteksPemangkuModel();
        $row = $model->find($id);

        if (!$row || !$this->validatePemangkuRowAccess((int) $row['id_konteks'])) {
            return $this->response->setStatusCode(403)->setJSON([
                'status' => 'error',
                'message' => 'Anda tidak memiliki akses.'
            ]);
        }

        $idPemangku = (int) $this->request->getPost('id_pemangku');
        $hubungan = trim($this->request->getPost('hubungan') ?? '');
        $namaLainnya = trim($this->request->getPost('nama_lainnya') ?? '');

        $master = (new PemangkuKepentinganModel())->find($idPemangku);

        if (!$master || $hubungan === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'status' => 'error',
                'message' => 'Nama instansi dan hubungan wajib diisi.'
            ]);
        }

        $isOther = ($master['nama_instansi'] ?? '') === 'Lainnya, sebutkan ...';

        if ($isOther && $namaLainnya === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'status' => 'error',
                'message' => 'Nama instansi lainnya wajib diisi.'
            ]);
        }

        $model->update($id, [
            'id_pemangku' => $idPemangku,
            'hubungan' => $hubungan,
            'nama_lainnya' => $namaLainnya ?: null
        ]);

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Pemangku Kepentingan berhasil diperbarui.'
        ]);
    }

    public function deletePemangkuRow($id)
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(400);
        }

        $model = new KonteksPemangkuModel();
        $row = $model->find($id);

        if (!$row || !$this->validatePemangkuRowAccess((int) $row['id_konteks'])) {
            return $this->response->setStatusCode(403)->setJSON([
                'status' => 'error',
                'message' => 'Anda tidak memiliki akses.'
            ]);
        }

        $model->delete($id);

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Pemangku Kepentingan berhasil dihapus.'
        ]);
    }

    public function storePemangkuBatch()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(400)->setJSON([
                'status' => 'error',
                'message' => 'Permintaan tidak valid.'
            ]);
        }

        $idKonteks = (int) $this->request->getPost('id_konteks');
        $rowsJson = $this->request->getPost('rows');
        $rows = json_decode($rowsJson ?? '', true);

        if ($idKonteks <= 0 || !$this->model->find($idKonteks)) {
            return $this->response->setStatusCode(404)->setJSON([
                'status' => 'error',
                'message' => 'Konteks tidak ditemukan.'
            ]);
        }

        if (!$this->validatePemangkuRowAccess($idKonteks)) {
            return $this->response->setStatusCode(403)->setJSON([
                'status' => 'error',
                'message' => 'Anda tidak memiliki akses.'
            ]);
        }

        if (!is_array($rows) || empty($rows)) {
            return $this->response->setStatusCode(422)->setJSON([
                'status' => 'error',
                'message' => 'Belum ada data pemangku yang akan disimpan.'
            ]);
        }

        $masterModel = new PemangkuKepentinganModel();

        // Validasi seluruh baris sebelum menyimpan.
        $dataInsert = [];

        foreach ($rows as $index => $row) {
            $idPemangku = (int) ($row['id_pemangku'] ?? 0);
            $hubungan = trim($row['hubungan'] ?? '');
            $namaLainnya = trim($row['nama_lainnya'] ?? '');

            $master = $masterModel->find($idPemangku);

            if (!$master || $hubungan === '') {
                return $this->response->setStatusCode(422)->setJSON([
                    'status' => 'error',
                    'message' => 'Baris ' . ($index + 1) .
                        ': Nama instansi dan hubungan wajib diisi.'
                ]);
            }

            $isOther = ($master['nama_instansi'] ?? '') === 'Lainnya, sebutkan ...';

            if ($isOther && $namaLainnya === '') {
                return $this->response->setStatusCode(422)->setJSON([
                    'status' => 'error',
                    'message' => 'Baris ' . ($index + 1) .
                        ': Nama instansi lainnya wajib diisi.'
                ]);
            }

            $dataInsert[] = [
                'id_konteks' => $idKonteks,
                'id_pemangku' => $idPemangku,
                'hubungan' => $hubungan,
                'nama_lainnya' => $namaLainnya ?: null
            ];
        }

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $model = new KonteksPemangkuModel();

            foreach ($dataInsert as $data) {
                if (!$model->insert($data)) {
                    throw new \RuntimeException('Gagal menyimpan data pemangku.');
                }
            }

            $db->transCommit();

            return $this->response->setJSON([
                'status' => 'success',
                'message' => count($dataInsert) .
                    ' pemangku kepentingan berhasil ditambahkan.'
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();

            log_message('error', 'Simpan pemangku batch: ' . $e->getMessage());

            return $this->response->setStatusCode(500)->setJSON([
                'status' => 'error',
                'message' => 'Gagal menyimpan seluruh data pemangku.'
            ]);
        }
    }

    public function storePeraturanBatch()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(400)->setJSON([
                'status' => 'error',
                'message' => 'Permintaan tidak valid.'
            ]);
        }

        $idKonteks = (int) $this->request->getPost('id_konteks');
        $rows = json_decode($this->request->getPost('rows') ?? '', true);

        if (!$this->validateKonteksAccess($idKonteks)) {
            return $this->response->setStatusCode(403)->setJSON([
                'status' => 'error',
                'message' => 'Anda tidak memiliki akses.'
            ]);
        }

        if (!is_array($rows) || empty($rows)) {
            return $this->response->setStatusCode(422)->setJSON([
                'status' => 'error',
                'message' => 'Belum ada peraturan yang akan disimpan.'
            ]);
        }

        $masterModel = new PeraturanTerkaitModel();
        $model = new KonteksPeraturanModel();

        $dataInsert = [];
        $daftarId = [];
        $daftarCustom = [];

        // Validasi seluruh baris.
        foreach ($rows as $index => $row) {
            $idPeraturan = $row['id_peraturan'] ?? '';
            $namaCustom = trim($row['nama_peraturan_lainnya'] ?? '');

            if ($namaCustom !== '') {
                if (mb_strlen($namaCustom) > 255) {
                    return $this->response->setStatusCode(422)->setJSON([
                        'status' => 'error',
                        'message' => 'Baris ' . ($index + 1) .
                            ': Nama peraturan maksimal 255 karakter.'
                    ]);
                }

                $namaKey = mb_strtolower($namaCustom);

                if (in_array($namaKey, $daftarCustom, true)) {
                    return $this->response->setStatusCode(422)->setJSON([
                        'status' => 'error',
                        'message' => 'Nama peraturan custom tidak boleh duplikat.'
                    ]);
                }

                $daftarCustom[] = $namaKey;

                $duplikat = $model
                    ->where('id_konteks', $idKonteks)
                    ->where('nama_peraturan_lainnya', $namaCustom)
                    ->first();

                if ($duplikat) {
                    return $this->response->setStatusCode(422)->setJSON([
                        'status' => 'error',
                        'message' => 'Peraturan tersebut sudah ditambahkan.'
                    ]);
                }

                $dataInsert[] = [
                    'id_konteks' => $idKonteks,
                    'id_peraturan' => null,
                    'nama_peraturan_lainnya' => $namaCustom
                ];
            } else {
                $idPeraturan = (int) $idPeraturan;

                if (!$masterModel->find($idPeraturan)) {
                    return $this->response->setStatusCode(422)->setJSON([
                        'status' => 'error',
                        'message' => 'Baris ' . ($index + 1) .
                            ': Silakan pilih peraturan.'
                    ]);
                }

                if (in_array($idPeraturan, $daftarId, true)) {
                    return $this->response->setStatusCode(422)->setJSON([
                        'status' => 'error',
                        'message' => 'Peraturan tersebut sudah ditambahkan.'
                    ]);
                }

                $daftarId[] = $idPeraturan;

                $duplikat = $model
                    ->where('id_konteks', $idKonteks)
                    ->where('id_peraturan', $idPeraturan)
                    ->first();

                if ($duplikat) {
                    return $this->response->setStatusCode(422)->setJSON([
                        'status' => 'error',
                        'message' => 'Peraturan tersebut sudah ditambahkan.'
                    ]);
                }

                $dataInsert[] = [
                    'id_konteks' => $idKonteks,
                    'id_peraturan' => $idPeraturan,
                    'nama_peraturan_lainnya' => null
                ];
            }
        }

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            foreach ($dataInsert as $data) {
                if (!$model->insert($data)) {
                    throw new \RuntimeException('Gagal menyimpan peraturan.');
                }
            }

            $db->transCommit();

            return $this->response->setJSON([
                'status' => 'success',
                'message' => count($dataInsert) .
                    ' peraturan berhasil ditambahkan.'
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();

            log_message('error', 'Simpan peraturan batch: ' . $e->getMessage());

            return $this->response->setStatusCode(500)->setJSON([
                'status' => 'error',
                'message' => 'Gagal menyimpan peraturan.'
            ]);
        }
    }

    public function storePeraturan()
{
    if (!$this->request->isAJAX()) {
        return $this->response->setStatusCode(400);
    }

    $idKonteks = (int) $this->request->getPost('id_konteks');
    $idPeraturan = $this->request->getPost('id_peraturan');
    $namaCustom = trim(
        $this->request->getPost('nama_peraturan_lainnya') ?? ''
    );

    if (!$this->validateKonteksAccess($idKonteks)) {
        return $this->response->setStatusCode(403)->setJSON([
            'status' => 'error',
            'message' => 'Anda tidak memiliki akses.'
        ]);
    }

    $model = new KonteksPeraturanModel();
    $masterModel = new PeraturanTerkaitModel();

    if ($namaCustom !== '') {
        if (mb_strlen($namaCustom) > 255) {
            return $this->response->setStatusCode(422)->setJSON([
                'status' => 'error',
                'message' => 'Nama peraturan maksimal 255 karakter.'
            ]);
        }

        $duplikat = $model
            ->where('id_konteks', $idKonteks)
            ->where('nama_peraturan_lainnya', $namaCustom)
            ->first();

        if ($duplikat) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Peraturan tersebut sudah ditambahkan.'
            ]);
        }

        $data = [
            'id_konteks' => $idKonteks,
            'id_peraturan' => null,
            'nama_peraturan_lainnya' => $namaCustom
        ];
    } else {
        $idPeraturan = (int) $idPeraturan;

        if (!$masterModel->find($idPeraturan)) {
            return $this->response->setStatusCode(422)->setJSON([
                'status' => 'error',
                'message' => 'Peraturan tidak ditemukan.'
            ]);
        }

        $duplikat = $model
            ->where('id_konteks', $idKonteks)
            ->where('id_peraturan', $idPeraturan)
            ->first();

        if ($duplikat) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Peraturan tersebut sudah ditambahkan.'
            ]);
        }

        $data = [
            'id_konteks' => $idKonteks,
            'id_peraturan' => $idPeraturan,
            'nama_peraturan_lainnya' => null
        ];
    }

    if (!$model->insert($data)) {
        return $this->response->setStatusCode(500)->setJSON([
            'status' => 'error',
            'message' => 'Gagal menyimpan peraturan.'
        ]);
    }

    return $this->response->setJSON([
        'status' => 'success',
        'message' => 'Peraturan berhasil ditambahkan.'
    ]);
}

  public function updatePeraturan($id)
{
    if (!$this->request->isAJAX()) {
        return $this->response->setStatusCode(400);
    }

    $model = new KonteksPeraturanModel();
    $row = $model->find($id);

    if (!$row || !$this->validateKonteksAccess((int) $row['id_konteks'])) {
        return $this->response->setStatusCode(403)->setJSON([
            'status' => 'error',
            'message' => 'Anda tidak memiliki akses.'
        ]);
    }

    $idPeraturan = $this->request->getPost('id_peraturan');
    $namaCustom = trim(
        $this->request->getPost('nama_peraturan_lainnya') ?? ''
    );

    if ($namaCustom !== '') {
        if (mb_strlen($namaCustom) > 255) {
            return $this->response->setStatusCode(422)->setJSON([
                'status' => 'error',
                'message' => 'Nama peraturan maksimal 255 karakter.'
            ]);
        }

        $duplikat = $model
            ->where('id_konteks', $row['id_konteks'])
            ->where('nama_peraturan_lainnya', $namaCustom)
            ->where('id_konteks_peraturan !=', $id)
            ->first();

        if ($duplikat) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Peraturan tersebut sudah ditambahkan.'
            ]);
        }

        $data = [
            'id_peraturan' => null,
            'nama_peraturan_lainnya' => $namaCustom
        ];
    } else {
        $idPeraturan = (int) $idPeraturan;

        if (!(new PeraturanTerkaitModel())->find($idPeraturan)) {
            return $this->response->setStatusCode(422)->setJSON([
                'status' => 'error',
                'message' => 'Peraturan tidak ditemukan.'
            ]);
        }

        $duplikat = $model
            ->where('id_konteks', $row['id_konteks'])
            ->where('id_peraturan', $idPeraturan)
            ->where('id_konteks_peraturan !=', $id)
            ->first();

        if ($duplikat) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Peraturan tersebut sudah ditambahkan.'
            ]);
        }

        $data = [
            'id_peraturan' => $idPeraturan,
            'nama_peraturan_lainnya' => null
        ];
    }

    if (!$model->update($id, $data)) {
        return $this->response->setStatusCode(500)->setJSON([
            'status' => 'error',
            'message' => 'Gagal memperbarui peraturan.'
        ]);
    }

    return $this->response->setJSON([
        'status' => 'success',
        'message' => 'Peraturan berhasil diperbarui.'
    ]);
}

    public function deletePeraturan($id)
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(400);
        }

        $model = new KonteksPeraturanModel();
        $row = $model->find($id);

        if (!$row || !$this->validateKonteksAccess((int) $row['id_konteks'])) {
            return $this->response->setStatusCode(403)->setJSON([
                'status' => 'error',
                'message' => 'Anda tidak memiliki akses.'
            ]);
        }

        // Hanya menghapus relasi, bukan data master peraturan.
        $model->delete($id);

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Peraturan berhasil dihapus dari konteks.'
        ]);
    }

    /**
     * Mengambil seluruh data Tujuan
     */
    public function getTujuan()
    {
        $db = \Config\Database::connect();

        $data = $db->table('tujuan')
            ->orderBy('id_tujuan', 'ASC')
            ->get()
            ->getResultArray();

        return $this->response->setJSON($data);
    }

    /**
     * Mengambil Sasaran berdasarkan Tujuan
     */
    public function getSasaran($idTujuan)
    {
        $idTujuan = (int) $idTujuan;

        if ($idTujuan <= 0) {
            return $this->response->setJSON([]);
        }

        $db = \Config\Database::connect();

        $data = $db->table('sasaran')
            ->where('id_tujuan', $idTujuan)
            ->orderBy('id_sasaran', 'ASC')
            ->get()
            ->getResultArray();

        return $this->response->setJSON($data);
    }

    /**
     * Mengambil Indikator berdasarkan Sasaran
     */
    public function getIndikator($idSasaran)
    {
        $idSasaran = (int) $idSasaran;

        if ($idSasaran <= 0) {
            return $this->response->setJSON([]);
        }

        $db = \Config\Database::connect();

        $data = $db->table('sasaran_strategis')
            ->where('id_sasaran', $idSasaran)
            ->orderBy('id_sasaran_strategis', 'ASC')
            ->get()
            ->getResultArray();

        return $this->response->setJSON($data);
    }

    /**
     * Mengambil hierarki Tujuan, Sasaran, dan Indikator
     * berdasarkan ID indikator yang sudah tersimpan.
     */
    public function getHierarkiIndikator($idIndikator)
    {
        $db = \Config\Database::connect();

        $data = $db->table('sasaran_strategis ss')
            ->select('
            ss.id_sasaran_strategis,
            s.id_sasaran,
            s.uraian_sasaran,
            t.id_tujuan,
            t.uraian_tujuan
        ')
            ->join('sasaran s', 's.id_sasaran = ss.id_sasaran')
            ->join('tujuan t', 't.id_tujuan = s.id_tujuan')
            ->where('ss.id_sasaran_strategis', (int) $idIndikator)
            ->get()
            ->getRowArray();

        return $this->response->setJSON($data ?? []);
    }

    /* AJAX TABLE REFRESH */
    public function ajaxTable()
    {
        $data = $this->model
            ->select('
                konteks.*,
                kegiatan.nama_kegiatan,
                tim_kerja.nama_tim,
                sasaran_strategis.uraian_sasaran,
                p.nama as nama_pemilik,
                g.nama as nama_pengelola
            ')
            ->join('kegiatan', 'kegiatan.id_kegiatan = konteks.id_kegiatan', 'left')
            ->join('tim_kerja', 'tim_kerja.id_tim = konteks.id_tim', 'left')
            ->join('sasaran_strategis', 'sasaran_strategis.id_sasaran_strategis = konteks.id_sasaran_strategis', 'left')
            ->join('pengelola_risiko p', 'p.id = konteks.pemilik_risiko_id', 'left')
            ->join('pengelola_risiko g', 'g.id = konteks.pengelola_risiko_id', 'left')
            ->orderBy('tahun', 'DESC')
            ->findAll();

        return view('penetapan_konteks/tabs/ruang_lingkup/_table_section', [
            'data'    => $data,
            'from'    => 1,
            'to'      => count($data),
            'total'   => count($data),
            'filters' => [],
            'perPage' => 5,
        ]);
    }

    /* SET ACTIVE */
    public function setActive()
    {
        $id = $this->request->getPost('id_konteks');
        if (!$id) return redirect()->back();
        session()->set('id_konteks_aktif', $id);
        $redirect = $this->request->getPost('redirect') ?? site_url('penetapan-konteks');
        return redirect()->to($redirect);
    }

    public function detail($id)
    {
        if (!$this->request->isAJAX()) return redirect()->back();

        $konteks = $this->model
            ->select('konteks.*, kegiatan.nama_kegiatan, tim_kerja.nama_tim, sasaran_strategis.uraian_sasaran, wilayah.nama_wilayah, wilayah.tipe')
            ->join('kegiatan', 'kegiatan.id_kegiatan = konteks.id_kegiatan', 'left')
            ->join('tim_kerja', 'tim_kerja.id_tim = konteks.id_tim', 'left')
            ->join('sasaran_strategis', 'sasaran_strategis.id_sasaran_strategis = konteks.id_sasaran_strategis', 'left')
            ->join('pengelola_risiko p', 'p.id = konteks.pemilik_risiko_id', 'left')
            ->join('pengelola_risiko g', 'g.id = konteks.pengelola_risiko_id', 'left')
            ->join('wilayah', 'wilayah.id = p.wilayah_id', 'left')
            ->where('konteks.id_konteks', $id)
            ->first();

        $pemangku  = (new KonteksPemangkuModel())->select('id_pemangku')->where('id_konteks', $id)->findAll();
        $peraturan = (new KonteksPeraturanModel())->select('id_peraturan')->where('id_konteks', $id)->findAll();

        // Ambil sasaran kinerja untuk konteks ini
        $db = \Config\Database::connect();
        $sasaranKinerja = $db->table('sasaran_kinerja sk')
            ->select('sk.uraian_sasaran, pb.kode_proses, pb.jenis_proses, pb.uraian_proses')
            ->join('konteks_proses_bisnis kpb', 'kpb.id_konteks_proses = sk.id_konteks_proses')
            ->join('proses_bisnis pb', 'pb.id_proses = kpb.id_proses')
            ->where('kpb.id_konteks', $id)
            ->orderBy('pb.kode_proses', 'ASC')
            ->get()
            ->getResultArray();

        return $this->response->setJSON([
            'konteks'        => $konteks,
            'pemangku'       => array_column($pemangku, 'id_pemangku'),
            'peraturan'      => array_column($peraturan, 'id_peraturan'),
            'sasaranKinerja' => $sasaranKinerja,
        ]);
    }

    /* GET PEMILIK PROVINSI (AJAX) */
    public function getPemilikProvinsi()
    {
        $data = (new PengelolaRisikoModel())
            ->where('is_pemilik', true)
            ->first();

        return $this->response->setJSON($data);
    }
    /* GET PENGELOLA LIST BY SATUAN KERJA & TAHUN (AJAX)
       → sekarang pakai penugasan_pengelola */
    public function getPengelolaList()
    {
        $id_tim = (int) $this->request->getGet('tim');
        $tahun  = (int) ($this->request->getGet('tahun') ?? date('Y'));

        if (!$id_tim) {
            return $this->response->setJSON([]);
        }

        $db = \Config\Database::connect();

        // ambil ketua tim sesuai tahun
        $data = $db->table('penugasan_pengelola pp')
            ->select('
            pr.id,
            pr.nama,
            pr.nip,
            pr.jabatan,
            pp.tahun
        ')
            ->join('pengelola_risiko pr', 'pr.id = pp.pengelola_id')
            ->where('pp.tim_kerja_id', $id_tim)
            ->where('pp.tahun', $tahun)
            ->where('pp.is_ketua_tim', true)
            ->orderBy('pp.id', 'DESC')
            ->get()
            ->getRowArray();

        // fallback tahun lain
        if (!$data) {
            $data = $db->table('penugasan_pengelola pp')
                ->select('
                pr.id,
                pr.nama,
                pr.nip,
                pr.jabatan,
                pp.tahun
            ')
                ->join('pengelola_risiko pr', 'pr.id = pp.pengelola_id')
                ->where('pp.tim_kerja_id', $id_tim)
                ->where('pp.is_ketua_tim', true)
                ->orderBy('pp.tahun', 'DESC')
                ->get()
                ->getRowArray();

            if ($data) {
                $data['is_fallback'] = true;
            }
        }

        return $this->response->setJSON($data ?? []);
    }
    /* GET KEGIATAN BY TIM KERJA (AJAX) */
    public function getKegiatanByTim($id)
    {
        // if (!$this->request->isAJAX()) {
        //     return redirect()->back();
        // }

        $tahun = $this->request->getGet('tahun');

        $usedKegiatan = [];

        $usedKegiatan = $this->model
            ->where('tahun', $tahun)
            ->where('id_tim', $id)
            ->findColumn('id_kegiatan');

        $usedKegiatan = array_filter(
            $usedKegiatan,
            fn($v) => !empty($v)
        );

        $builder = (new KegiatanModel())
            ->where('id_tim', $id);

        if (!empty($usedKegiatan)) {
            $builder->whereNotIn('id_kegiatan', $usedKegiatan);
        }

        $data = $builder
            ->orderBy('nama_kegiatan', 'ASC')
            ->findAll();

        // DEBUG
        log_message('error', json_encode([
            'tahun' => $tahun,
            'id_tim' => $id,
            'usedKegiatan' => $usedKegiatan,
            'result' => $data,
        ]));

        return $this->response->setJSON($data);
    }

    public function cekRuangLingkup()
    {
        $idTim = (int) $this->request->getGet('id_tim');
        $tahun = (int) $this->request->getGet('tahun');

        if ($idTim <= 0 || $tahun <= 0) {
            return $this->response->setStatusCode(422)->setJSON([
                'exists' => false,
                'message' => 'Tim Kerja dan tahun wajib dipilih.'
            ]);
        }

        // Admin boleh memilih semua Tim Kerja
        if (session('user_role') !== 'admin') {
            $userTim = session('user_tim') ?? [];

            if (empty($userTim) && session('id_tim')) {
                $userTim = [session('id_tim')];
            }

            $userTim = array_map('intval', $userTim);

            if (!in_array($idTim, $userTim, true)) {
                return $this->response->setStatusCode(403)->setJSON([
                    'exists' => false,
                    'message' => 'Anda tidak memiliki akses ke Tim Kerja ini.'
                ]);
            }
        }

        $exists = $this->model
            ->where('id_tim', $idTim)
            ->where('tahun', $tahun)
            ->first();

        return $this->response->setJSON([
            'exists' => (bool) $exists
        ]);
    }

    public function resetActive()
    {
        session()->remove('id_konteks_aktif');
        $redirect = $this->request->getPost('redirect') ?? site_url('penetapan-konteks/proses-bisnis');
        return redirect()->to($redirect);
    }

    public function updateSasaranStrategis()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(400);
        }

        $idKonteks = (int) $this->request->getPost('id_konteks');

        if (!$this->validateKonteksAccess($idKonteks)) {
            return $this->response->setStatusCode(403)->setJSON([
                'status' => 'error',
                'message' => 'Anda tidak memiliki akses.'
            ]);
        }

        $db = \Config\Database::connect();

        $idIndikator = $this->request->getPost('id_sasaran_strategis');

        $idIndikator = ($idIndikator !== '' && $idIndikator !== null)
            ? (int) $idIndikator
            : null;

        if ($idIndikator !== null) {
            $valid = $db->table('sasaran_strategis')
                ->where('id_sasaran_strategis', $idIndikator)
                ->countAllResults();

            if (!$valid) {
                return $this->response->setStatusCode(422)->setJSON([
                    'status' => 'error',
                    'message' => 'Indikator tidak valid.'
                ]);
            }
        }

        $konteks = $db->table('konteks')
            ->select('id_tim, tahun')
            ->where('id_konteks', $idKonteks)
            ->get()
            ->getRowArray();

        if (!$konteks) {
            return $this->response->setStatusCode(404)->setJSON([
                'status' => 'error',
                'message' => 'Konteks tidak ditemukan.'
            ]);
        }

        $idTim = (int) $konteks['id_tim'];
        $tahun = (int) $konteks['tahun'];

        $db->transStart();

        $db->table('tim_sasaran_strategis')
            ->where('id_tim', $idTim)
            ->where('tahun', $tahun)
            ->delete();

        if ($idIndikator !== null) {
            $db->table('tim_sasaran_strategis')->insert([
                'id_tim' => $idTim,
                'tahun' => $tahun,
                'id_sasaran_strategis' => $idIndikator
            ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setStatusCode(500)->setJSON([
                'status' => 'error',
                'message' => 'Gagal menyimpan Sasaran Strategis.'
            ]);
        }

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Sasaran Strategis berhasil diperbarui.'
        ]);
    }
}
