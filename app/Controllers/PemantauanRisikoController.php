<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\PemantauanRisikoModel;
use App\Models\BuktiPemantauanModel;
use App\Models\KonteksModel;

class PemantauanRisikoController extends BaseController
{
    protected $pemantauanModel;
    protected $buktiModel;
    protected $db;

    public function __construct()
    {
        $this->pemantauanModel = new PemantauanRisikoModel();
        $this->buktiModel      = new BuktiPemantauanModel();
        $this->db              = \Config\Database::connect();
    }

    private function getSummary(int $triwulan = 1, int $idKonteks = 0): array
    {
        $globalTahun    = session('global_tahun');
        $globalTim      = session('global_id_tim');
        $globalKegiatan = session('global_id_kegiatan');

        $qTotal = $this->db->table('rencana_penanganan_risiko rtp')
            ->join('evaluasi_risiko er',        'er.id_evaluasi = rtp.id_penilaian_awal')
            ->join('identifikasi_risiko ir',    'ir.id_identifikasi = er.id_identifikasi')
            ->join('konteks_proses_bisnis kpb', 'kpb.id_konteks_proses = ir.id_konteks_proses')
            ->join('konteks k',                 'k.id_konteks = kpb.id_konteks');

        if ($globalTahun) {
            $qTotal->where('k.tahun', $globalTahun);
        }

        if ($globalTim) {
            $qTotal->where('k.id_tim', $globalTim);
        }

        if ($globalKegiatan) {
            $qTotal->where('k.id_kegiatan', $globalKegiatan);
        }

        if ($idKonteks > 0) {
            $qTotal->where('k.id_konteks', $idKonteks);
        }

        $totalRtp = $qTotal->countAllResults();

        $distribusi = $this->pemantauanModel->getDistribusiStatus(
            $globalTahun,
            $globalTim,
            $globalKegiatan,
            $idKonteks
        );

        $totalSudahDipantau = $totalRtp - ($distribusi['Belum Dilaksanakan'] ?? 0);

        // Distribusi keterjadian risiko berdasarkan triwulan
        $keterjadian = [
            'T'  => 0,
            'TT' => 0,
            'BT' => 0,
            'RB' => 0,
        ];

        $qKeterjadian = $this->db->table('pemantauan_keterjadian_risiko pkr')
            ->select('pkr.keterjadian_risiko, COUNT(DISTINCT pkr.id_identifikasi) AS jumlah')
            ->join(
                'identifikasi_risiko ir',
                'ir.id_identifikasi = pkr.id_identifikasi'
            )
            ->join(
                'konteks_proses_bisnis kpb',
                'kpb.id_konteks_proses = ir.id_konteks_proses'
            )
            ->join(
                'konteks k',
                'k.id_konteks = kpb.id_konteks'
            )
            ->where('pkr.tahun', $globalTahun)
            ->where('pkr.triwulan', $triwulan);

        if ($globalTim) {
            $qKeterjadian->where('k.id_tim', $globalTim);
        }

        if ($globalKegiatan) {
            $qKeterjadian->where('k.id_kegiatan', $globalKegiatan);
        }

        if ($idKonteks > 0) {
            $qKeterjadian->where('k.id_konteks', $idKonteks);
        }

        $hasilKeterjadian = $qKeterjadian
            ->groupBy('pkr.keterjadian_risiko')
            ->get()
            ->getResultArray();

        foreach ($hasilKeterjadian as $row) {
            $status = $row['keterjadian_risiko'];

            if (isset($keterjadian[$status])) {
                $keterjadian[$status] = (int) $row['jumlah'];
            }
        }

        return compact(
            'totalRtp',
            'totalSudahDipantau',
            'distribusi',
            'keterjadian'
        );
    }

    private function validateTimAccessByRtp($idRtp): bool
    {
        $row = $this->db->table('rencana_penanganan_risiko rtp')
            ->select('k.id_tim')
            ->join('evaluasi_risiko er', 'er.id_evaluasi = rtp.id_penilaian_awal')
            ->join('identifikasi_risiko ir', 'ir.id_identifikasi = er.id_identifikasi')
            ->join('konteks_proses_bisnis kpb', 'kpb.id_konteks_proses = ir.id_konteks_proses')
            ->join('konteks k', 'k.id_konteks = kpb.id_konteks')
            ->where('rtp.id_rtp', $idRtp)
            ->get()
            ->getRow();

        if (!$row) {
            return false;
        }

        $role = session('user_role');

        if ($role === 'admin' || $role === 'ketua') {
            return true;
        }

        if ($role !== 'operator') {
            return false;
        }

        $userTim = session('user_tim') ?? [];

        if (empty($userTim) && session('id_tim')) {
            $userTim = [session('id_tim')];
        }

        return in_array(
            (string) $row->id_tim,
            array_map('strval', $userTim),
            true
        );
    }

    private function validateTimAccessByRisiko($idIdentifikasi): bool
    {
        $row = $this->db->table('identifikasi_risiko ir')
            ->select('k.id_tim')
            ->join(
                'konteks_proses_bisnis kpb',
                'kpb.id_konteks_proses = ir.id_konteks_proses'
            )
            ->join(
                'konteks k',
                'k.id_konteks = kpb.id_konteks'
            )
            ->where('ir.id_identifikasi', $idIdentifikasi)
            ->get()
            ->getRow();

        if (!$row) {
            return false;
        }

        $role = session('user_role');

        // Admin boleh mengubah semua risiko
        if ($role === 'admin') {
            return true;
        }

        // Hanya operator yang boleh mengubah selain admin
        if ($role !== 'operator') {
            return false;
        }

        // Ambil seluruh tim yang dimiliki operator
        $userTim = session('user_tim') ?? [];

        // Fallback untuk akun yang masih menggunakan relasi tim lama
        if (empty($userTim) && session('id_tim')) {
            $userTim = [session('id_tim')];
        }

        return in_array((string) $row->id_tim, array_map('strval', $userTim), true);
    }

    public function updateKeterjadian()
    {
        $idIdentifikasi = $this->request->getPost('id_identifikasi');
        $keterjadian    = $this->request->getPost('keterjadian_risiko');
        $jumlah         = $this->request->getPost('jumlah_keterjadian');
        $triwulan       = $this->request->getPost('triwulan');

        // Ambil tahun dari konteks global
        $tahun = session()->get('global_tahun');

        // Validasi input
        $idIdentifikasiValid = filter_var($idIdentifikasi, FILTER_VALIDATE_INT);
        $triwulanValid       = filter_var($triwulan, FILTER_VALIDATE_INT);

        if (
            $idIdentifikasiValid === false ||
            $idIdentifikasiValid <= 0 ||
            !in_array($keterjadian, ['T', 'TT', 'BT', 'RB'], true) ||
            $triwulanValid === false ||
            !in_array($triwulanValid, [1, 2, 3, 4], true) ||
            empty($tahun)
        ) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Data keterjadian tidak valid.'
            ]);
        }

        $idIdentifikasi = $idIdentifikasiValid;
        $triwulan       = $triwulanValid;
        $tahun          = (int) $tahun;

        // Validasi jumlah hanya jika risiko terjadi
        if ($keterjadian === 'T') {
            if (
                !is_numeric($jumlah) ||
                (int) $jumlah < 0 ||
                (float) $jumlah !== (float) (int) $jumlah
            ) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Jumlah keterjadian harus berupa bilangan bulat minimal 0.'
                ]);
            }
        }

        $jumlah = $keterjadian === 'T' ? (int) $jumlah : 0;

        // Pastikan risiko termasuk tim yang boleh diakses
        if (!$this->validateTimAccessByRisiko($idIdentifikasi)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke risiko ini.'
            ]);
        }

        $now = date('Y-m-d H:i:s');

        try {
            $saved = $this->db->query(
                "
                INSERT INTO pemantauan_keterjadian_risiko (
                    id_identifikasi,
                    tahun,
                    triwulan,
                    keterjadian_risiko,
                    jumlah_keterjadian,
                    created_at,
                    updated_at
                )
                VALUES (?, ?, ?, ?, ?, ?, ?)

                ON CONFLICT (id_identifikasi, tahun, triwulan)
                DO UPDATE SET
                    keterjadian_risiko = EXCLUDED.keterjadian_risiko,
                    jumlah_keterjadian = EXCLUDED.jumlah_keterjadian,
                    updated_at = EXCLUDED.updated_at
                ",
                [
                    $idIdentifikasi,
                    $tahun,
                    $triwulan,
                    $keterjadian,
                    $jumlah,
                    $now,
                    $now
                ]
            );

            if (!$saved) {
                log_message(
                    'error',
                    'Gagal menyimpan data keterjadian risiko: '
                        . json_encode($this->db->error())
                );

                return $this->response->setStatusCode(500)->setJSON([
                    'success' => false,
                    'message' => 'Data keterjadian gagal disimpan.'
                ]);
            }
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Exception updateKeterjadian: ' . $e->getMessage()
            );

            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan data keterjadian.'
            ]);
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Data keterjadian berhasil disimpan.',
            'data' => [
                'id_identifikasi'    => $idIdentifikasi,
                'keterjadian_risiko'  => $keterjadian,
                'jumlah_keterjadian' => $jumlah,
                'tahun'              => $tahun,
                'triwulan'           => $triwulan
            ],
            'csrfHash' => csrf_hash()
        ]);
    }

    public function index()
    {
        $globalTahun    = session('global_tahun');
        $globalTim      = session('global_id_tim');
        $globalKegiatan = session('global_id_kegiatan');

        $idKonteks = (int) ($this->request->getGet('id_konteks') ?? 0);
        $triwulan  = max(1, min(4, (int) ($this->request->getGet('triwulan') ?? 1)));

        // Ambil konteks aktif dan pastikan sesuai konteks global
        $activeKonteks = null;

        if ($idKonteks > 0) {
            $activeKonteks = $this->db->table('konteks')
                ->where('id_konteks', $idKonteks)
                ->get()
                ->getRowArray();

            if (
                !$activeKonteks ||
                ($globalTahun && (string) $activeKonteks['tahun'] !== (string) $globalTahun) ||
                ($globalTim && (string) $activeKonteks['id_tim'] !== (string) $globalTim) ||
                ($globalKegiatan && (string) $activeKonteks['id_kegiatan'] !== (string) $globalKegiatan)
            ) {
                return redirect()->back()->with('error', 'Konteks tidak valid atau tidak sesuai dengan pilihan aktif.');
            }
        }

        $perPage = max(1, (int) ($this->request->getGet('perPage') ?? 10));
        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        $offset  = ($page - 1) * $perPage;
        $filter  = $this->request->getGet('filter');

        // Status pemantauan RTP
        $statusCase = "
        CASE
            WHEN rtp.id_rtp IS NULL THEN NULL
            WHEN pm.realisasi_waktu IS NOT NULL
            AND pm.realisasi_waktu::date >
                (
                    DATE_TRUNC('quarter', rtp.target_waktu)
                    + INTERVAL '3 months'
                    - INTERVAL '1 day'
                )::date
            THEN 'Terlambat'

            WHEN pm.realisasi_output IS NOT NULL
                AND pm.realisasi_waktu IS NOT NULL
                AND EXISTS (
                    SELECT 1
                    FROM bukti_pemantauan bp
                    WHERE bp.id_pemantauan = pm.id_pemantauan
                )
            THEN 'Selesai'

            WHEN CURRENT_DATE >
            (
                DATE_TRUNC('quarter', rtp.target_waktu)
                + INTERVAL '3 months'
                - INTERVAL '1 day'
            )::date
            THEN 'Terlambat'

            WHEN pm.realisasi_output IS NULL
                AND pm.realisasi_waktu IS NULL
                AND NOT EXISTS (
                    SELECT 1
                    FROM bukti_pemantauan bp
                    WHERE bp.id_pemantauan = pm.id_pemantauan
                )
            THEN 'Belum Dilaksanakan'

            ELSE 'Dalam Proses'
        END
    ";

        // Filter status yang diizinkan
        $statusValid = [
            'Belum Dilaksanakan',
            'Dalam Proses',
            'Selesai',
            'Terlambat'
        ];

        if (!in_array($filter, $statusValid, true)) {
            $filter = 'semua';
        }

        /*
        |--------------------------------------------------------------------------
        | QUERY DASAR RISIKO
        |--------------------------------------------------------------------------
        | Mulai dari identifikasi_risiko.
        | LEFT JOIN memungkinkan risiko tanpa RTP tetap muncul.
        */
        $buildQuery = function () use (
            $globalTahun,
            $globalTim,
            $globalKegiatan,
            $idKonteks
        ) {
            $builder = $this->db->table('identifikasi_risiko ir')
                ->join(
                    'konteks_proses_bisnis kpb',
                    'kpb.id_konteks_proses = ir.id_konteks_proses',
                    'left'
                )
                ->join(
                    'konteks k',
                    'k.id_konteks = kpb.id_konteks',
                    'left'
                )
                ->join(
                    'evaluasi_risiko er',
                    'er.id_identifikasi = ir.id_identifikasi',
                    'left'
                )
                ->join(
                    'rencana_penanganan_risiko rtp',
                    'rtp.id_penilaian_awal = er.id_evaluasi',
                    'left'
                )
                ->join(
                    'pemantauan_risiko pm',
                    'pm.id_rtp = rtp.id_rtp',
                    'left'
                );

            if ($globalTahun) {
                $builder->where('k.tahun', $globalTahun);
            }

            if ($globalTim) {
                $builder->where('k.id_tim', $globalTim);
            }

            if ($globalKegiatan) {
                $builder->where('k.id_kegiatan', $globalKegiatan);
            }

            if ($idKonteks > 0) {
                $builder->where('k.id_konteks', $idKonteks);
            }

            return $builder;
        };

        /*
        |--------------------------------------------------------------------------
        | AMBIL DAFTAR RISIKO DAN JUMLAH RTP
        |--------------------------------------------------------------------------
        */

        $qIds = $buildQuery()
            ->select("
        ir.id_identifikasi,
        MAX(pr.nilai_risiko) AS nilai_risiko,
        (
            SELECT COUNT(DISTINCT rtp_count.id_rtp)
            FROM evaluasi_risiko er_count
            JOIN rencana_penanganan_risiko rtp_count
                ON rtp_count.id_penilaian_awal = er_count.id_evaluasi
            WHERE er_count.id_identifikasi = ir.id_identifikasi
        ) AS jumlah_rtp
    ")
            ->join(
                'penilaian_risiko pr',
                'pr.id_penilaian = er.id_penilaian',
                'left'
            )
            ->groupBy('ir.id_identifikasi')
            ->orderBy('MAX(pr.nilai_risiko)', 'DESC')
            ->orderBy('ir.id_identifikasi', 'ASC');
        if ($filter !== 'semua') {
            $qIds->where("$statusCase = " . $this->db->escape($filter), null, false);
        }

        $riskRows = $qIds->get()->getResultArray();


        /*
        |--------------------------------------------------------------------------
        | PAGINATION BERDASARKAN KELOMPOK RISIKO
        |--------------------------------------------------------------------------
        */

        // Total dihitung berdasarkan jumlah risiko, bukan jumlah RTP
        $total = count($riskRows);

        // Ambil ID risiko, lalu bagi menjadi beberapa halaman
        $allRiskIds = array_column($riskRows, 'id_identifikasi');
        $pages = array_chunk($allRiskIds, $perPage);

        $totalPages = count($pages);

        $page = min($page, max(1, $totalPages));

        // Risiko yang ditampilkan pada halaman aktif
        $riskIds = $pages[$page - 1] ?? [];

        // Rentang nomor risiko pada halaman aktif
        $from = $total > 0
            ? (($page - 1) * $perPage) + 1
            : 0;

        $to = min($page * $perPage, $total);


        /*
        |--------------------------------------------------------------------------
        | AMBIL DETAIL RISIKO DAN SELURUH RTP-NYA
        |--------------------------------------------------------------------------
        */
        $grouped = [];

        if (!empty($riskIds)) {
            $rows = $this->db->table('identifikasi_risiko ir')
                ->select("
                ir.id_identifikasi,

                (
                    SELECT pkr.keterjadian_risiko
                    FROM pemantauan_keterjadian_risiko pkr
                    WHERE pkr.id_identifikasi = ir.id_identifikasi
                    AND pkr.tahun = " . (int) ($globalTahun ?? 0) . "
                    AND pkr.triwulan = " . (int) $triwulan . "
                    LIMIT 1
                ) AS keterjadian_risiko,

                COALESCE((
                    SELECT pkr.jumlah_keterjadian
                    FROM pemantauan_keterjadian_risiko pkr
                    WHERE pkr.id_identifikasi = ir.id_identifikasi
                    AND pkr.tahun = " . (int) ($globalTahun ?? 0) . "
                    AND pkr.triwulan = " . (int) $triwulan . "
                    LIMIT 1
                ), 0) AS jumlah_keterjadian,

                COALESCE((
                    SELECT SUM(pkr.jumlah_keterjadian)
                    FROM pemantauan_keterjadian_risiko pkr
                    WHERE pkr.id_identifikasi = ir.id_identifikasi
                    AND pkr.tahun = " . (int) ($globalTahun ?? 0) . "
                    AND pkr.keterjadian_risiko = 'T'
                ), 0) AS akumulasi_tahunan,

                ir.pernyataan_risiko,
                ir.penyebab_risiko,
                ir.dampak_risiko,

                rtp.id_rtp,
                rtp.uraian_rtp,
                rtp.target_output,
                rtp.target_waktu,

                k.id_tim,

                pb.kode_proses,
                pb.uraian_proses,

                sk.nama_tim,

                pr.nilai_risiko,
                pr.warna_risiko,

                km.level AS level_kemungkinan,
                kd.level AS level_dampak,

                sl.nama_level AS nama_selera,
                sl.warna AS warna_selera,

                pm.id_pemantauan,
                pm.realisasi_output,
                pm.realisasi_waktu,
                pm.catatan,
                pm.updated_at AS pemantauan_updated_at,

                $statusCase AS status
            ")
                ->join(
                    'konteks_proses_bisnis kpb',
                    'kpb.id_konteks_proses = ir.id_konteks_proses',
                    'left'
                )
                ->join(
                    'konteks k',
                    'k.id_konteks = kpb.id_konteks',
                    'left'
                )
                ->join(
                    'proses_bisnis pb',
                    'pb.id_proses = kpb.id_proses',
                    'left'
                )
                ->join(
                    'tim_kerja sk',
                    'sk.id_tim = k.id_tim',
                    'left'
                )
                ->join(
                    'evaluasi_risiko er',
                    'er.id_identifikasi = ir.id_identifikasi',
                    'left'
                )
                ->join(
                    'penilaian_risiko pr',
                    'pr.id_penilaian = er.id_penilaian',
                    'left'
                )
                ->join(
                    'kriteria_kemungkinan km',
                    'km.id_kriteria = pr.id_kemungkinan',
                    'left'
                )
                ->join(
                    'kriteria_dampak kd',
                    'kd.id_kriteria = pr.id_dampak',
                    'left'
                )
                ->join(
                    'selera_risiko sl',
                    'sl.id_selera = pr.id_selera',
                    'left'
                )
                ->join(
                    'rencana_penanganan_risiko rtp',
                    'rtp.id_penilaian_awal = er.id_evaluasi',
                    'left'
                )
                ->join(
                    'pemantauan_risiko pm',
                    'pm.id_rtp = rtp.id_rtp',
                    'left'
                )
                ->whereIn('ir.id_identifikasi', $riskIds)
                ->orderBy('pb.kode_proses', 'ASC')
                ->orderBy('ir.id_identifikasi', 'ASC')
                ->orderBy('rtp.id_rtp', 'ASC')
                ->get()
                ->getResultArray();

            /*
        |--------------------------------------------------------------------------
        | KELOMPOKKAN BERDASARKAN IDENTIFIKASI RISIKO
        |--------------------------------------------------------------------------
        */
            foreach ($rows as $row) {
                $id = $row['id_identifikasi'];

                if (!isset($grouped[$id])) {
                    $grouped[$id] = [
                        'id_identifikasi'   => $id,
                        'id_tim'            => $row['id_tim'],
                        'keterjadian_risiko' => $row['keterjadian_risiko'] ?? '',
                        'jumlah_keterjadian' => (int) ($row['jumlah_keterjadian'] ?? 0),
                        'akumulasi_tahunan'  => (int) ($row['akumulasi_tahunan'] ?? 0),
                        'pernyataan_risiko' => $row['pernyataan_risiko'],
                        'penyebab_risiko'   => $row['penyebab_risiko'],
                        'dampak_risiko'     => $row['dampak_risiko'],
                        'kode_proses'       => $row['kode_proses'],
                        'uraian_proses'     => $row['uraian_proses'],
                        'nama_tim'          => $row['nama_tim'],
                        'nilai_risiko'      => $row['nilai_risiko'],
                        'warna_risiko'      => $row['warna_risiko'],
                        'level_kemungkinan' => $row['level_kemungkinan'],
                        'level_dampak'      => $row['level_dampak'],
                        'nama_selera'       => $row['nama_selera'],
                        'warna_selera'      => $row['warna_selera'],
                        'pemantauan_list'   => [],
                    ];
                }

                // Tambahkan RTP jika memang tersedia
                if (!empty($row['id_rtp'])) {
                    $grouped[$id]['pemantauan_list'][] = [
                        'id_rtp'           => $row['id_rtp'],
                        'uraian_rtp'       => $row['uraian_rtp'],
                        'target_output'    => $row['target_output'],
                        'target_waktu'     => $row['target_waktu'],
                        'id_pemantauan'    => $row['id_pemantauan'],
                        'realisasi_output' => $row['realisasi_output'],
                        'realisasi_waktu'  => $row['realisasi_waktu'],
                        'status'           => $row['status'],
                        'catatan'          => $row['catatan'],
                        'updated_at'       => $row['pemantauan_updated_at'],
                    ];
                }
            }

            // Risiko tanpa RTP tetap mendapat satu baris tampilan
            foreach ($grouped as &$item) {
                if (empty($item['pemantauan_list'])) {
                    $item['pemantauan_list'][] = [
                        'id_rtp'           => null,
                        'uraian_rtp'       => null,
                        'target_output'    => null,
                        'target_waktu'     => null,
                        'id_pemantauan'    => null,
                        'realisasi_output' => null,
                        'realisasi_waktu'  => null,
                        'status'           => null,
                        'catatan'          => null,
                        'updated_at'       => null,
                    ];
                }
            }
            unset($item);
        }

        /*
        |--------------------------------------------------------------------------
        | NOMOR PRIORITAS
        |--------------------------------------------------------------------------
        */

        $nomorRisiko = 0;

        // Hitung jumlah kelompok risiko pada halaman sebelumnya
        foreach ($pages as $index => $pageIds) {
            if ($index < $page - 1) {
                $nomorRisiko += count($pageIds);
            }
        }

        // Lanjutkan nomor berdasarkan kelompok risiko
        foreach ($grouped as &$item) {
            $nomorRisiko++;
            $item['no_prioritas'] = $nomorRisiko;
        }

        unset($item);

        $summary = $this->getSummary($triwulan, $idKonteks);

        // Daftar kriteria Risiko Residu
        $kriteriaKemungkinan = $this->db->table('kriteria_kemungkinan')
            ->select('id_kriteria, level, nama_level')
            ->orderBy('level', 'ASC')
            ->get()
            ->getResultArray();

        $kriteriaDampak = $this->db->table('kriteria_dampak')
            ->select('id_kriteria, level, nama_level')
            ->orderBy('level', 'ASC')
            ->get()
            ->getResultArray();

        return view('pemantauan_risiko/index', [
            'grouped'            => $grouped,
            'total'              => $total,
            'from'               => $from,
            'to'                 => $to,
            'perPage'             => $perPage,
            'filter'              => $filter,
            'triwulan'            => $triwulan,
            'activeKonteks' => $activeKonteks,
            'idKonteks'     => $idKonteks,
            'pager' => [
                'currentPage' => $page,
                'totalPages'  => $totalPages,
                'perPage'     => $perPage,
                'total'       => $total,
            ],
            'totalRtp'            => $summary['totalRtp'],
            'totalSudahDipantau'  => $summary['totalSudahDipantau'],
            'distribusi'          => $summary['distribusi'],
            'distribusiKeterjadian' => $summary['keterjadian'],
            'statusList'          => [
                'Belum Dilaksanakan',
                'Dalam Proses',
                'Selesai',
                'Terlambat'
            ],
            'kriteriaKemungkinan' => $kriteriaKemungkinan,
            'kriteriaDampak'      => $kriteriaDampak,
            'role'                => session('user_role'),
            'id_tim_user'         => session('id_tim'),
        ]);
    }

    public function ajaxTable()
    {
        if (!$this->request->isAJAX()) {
            return redirect()->back();
        }

        $db = $this->db;

        // Konteks aktif 
        $globalTahun    = session('global_tahun');
        $globalTim      = session('global_id_tim');
        $globalKegiatan = session('global_id_kegiatan');

        $idKonteks = (int) ($this->request->getGet('id_konteks') ?? 0);
        $triwulan  = max(1, min(4, (int) ($this->request->getGet('triwulan') ?? 1)));

        if ($idKonteks > 0) {
            $activeKonteks = $db->table('konteks')
                ->where('id_konteks', $idKonteks)
                ->get()
                ->getRowArray();

            if (
                !$activeKonteks ||
                ($globalTahun && (string) $activeKonteks['tahun'] !== (string) $globalTahun) ||
                ($globalTim && (string) $activeKonteks['id_tim'] !== (string) $globalTim) ||
                ($globalKegiatan && (string) $activeKonteks['id_kegiatan'] !== (string) $globalKegiatan)
            ) {
                return $this->response->setStatusCode(403)->setBody('Konteks tidak valid.');
            }
        }

        // Pagination berdasarkan risiko
        $perPage = max(1, (int) ($this->request->getGet('perPage') ?? 10));
        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        $offset  = ($page - 1) * $perPage;

        $filter = $this->request->getGet('filter') ?? 'semua';

        $statusValid = [
            'Belum Dilaksanakan',
            'Dalam Proses',
            'Selesai',
            'Terlambat'
        ];

        if (!in_array($filter, $statusValid, true)) {
            $filter = 'semua';
        }

        // Status RTP
        $statusCase = "
        CASE
            WHEN rtp.id_rtp IS NULL THEN NULL
            WHEN pm.realisasi_waktu IS NOT NULL
                AND pm.realisasi_waktu::date >
                    (
                        DATE_TRUNC('quarter', rtp.target_waktu)
                        + INTERVAL '3 months'
                        - INTERVAL '1 day'
                    )::date
            THEN 'Terlambat'

            WHEN pm.realisasi_output IS NOT NULL
                AND pm.realisasi_waktu IS NOT NULL
                AND EXISTS (
                    SELECT 1
                    FROM bukti_pemantauan bp
                    WHERE bp.id_pemantauan = pm.id_pemantauan
                )
            THEN 'Selesai'

            WHEN CURRENT_DATE >
                (
                    DATE_TRUNC('quarter', rtp.target_waktu)
                    + INTERVAL '3 months'
                    - INTERVAL '1 day'
                )::date
            THEN 'Terlambat'

            WHEN pm.realisasi_output IS NULL
                AND pm.realisasi_waktu IS NULL
                AND NOT EXISTS (
                    SELECT 1
                    FROM bukti_pemantauan bp
                    WHERE bp.id_pemantauan = pm.id_pemantauan
                )
            THEN 'Belum Dilaksanakan'

            ELSE 'Dalam Proses'
        END
    ";

        // Query dasar: mulai dari identifikasi risiko
        $buildQuery = function () use (
            $db,
            $globalTahun,
            $globalTim,
            $globalKegiatan,
            $idKonteks
        ) {
            $builder = $db->table('identifikasi_risiko ir')
                ->join(
                    'konteks_proses_bisnis kpb',
                    'kpb.id_konteks_proses = ir.id_konteks_proses',
                    'left'
                )
                ->join(
                    'konteks k',
                    'k.id_konteks = kpb.id_konteks',
                    'left'
                )
                ->join(
                    'evaluasi_risiko er',
                    'er.id_identifikasi = ir.id_identifikasi',
                    'left'
                )
                ->join(
                    'rencana_penanganan_risiko rtp',
                    'rtp.id_penilaian_awal = er.id_evaluasi',
                    'left'
                )
                ->join(
                    'pemantauan_risiko pm',
                    'pm.id_rtp = rtp.id_rtp',
                    'left'
                );

            if ($globalTahun) {
                $builder->where('k.tahun', $globalTahun);
            }

            if ($globalTim) {
                $builder->where('k.id_tim', $globalTim);
            }

            if ($globalKegiatan) {
                $builder->where('k.id_kegiatan', $globalKegiatan);
            }

            if ($idKonteks > 0) {
                $builder->where('k.id_konteks', $idKonteks);
            }

            return $builder;
        };

        // Filter status
        $applyStatusFilter = function ($builder) use ($filter, $statusCase) {
            if ($filter !== 'semua') {
                $builder->where(
                    "($statusCase) = " . $this->db->escape($filter),
                    null,
                    false
                );
            }

            return $builder;
        };

        // Ambil daftar risiko dan jumlah RTP
        $qIds = $buildQuery()
            ->select("
        ir.id_identifikasi,
        MAX(pr.nilai_risiko) AS nilai_risiko,
        (
            SELECT COUNT(DISTINCT rtp_count.id_rtp)
            FROM evaluasi_risiko er_count
            JOIN rencana_penanganan_risiko rtp_count
                ON rtp_count.id_penilaian_awal = er_count.id_evaluasi
            WHERE er_count.id_identifikasi = ir.id_identifikasi
        ) AS jumlah_rtp
    ")
            ->join(
                'penilaian_risiko pr',
                'pr.id_penilaian = er.id_penilaian',
                'left'
            )
            ->groupBy('ir.id_identifikasi')
            ->orderBy('MAX(pr.nilai_risiko)', 'DESC')
            ->orderBy('ir.id_identifikasi', 'ASC');

        $applyStatusFilter($qIds);

        $riskRows = $qIds->get()->getResultArray();


        // Pagination berdasarkan kelompok risiko
        $total = count($riskRows);

        $allRiskIds = array_column($riskRows, 'id_identifikasi');
        $pages = array_chunk($allRiskIds, $perPage);

        $totalPages = count($pages);
        $page = min($page, max(1, $totalPages));

        $riskIds = $pages[$page - 1] ?? [];

        // Rentang nomor risiko pada halaman aktif
        $from = $total > 0
            ? (($page - 1) * $perPage) + 1
            : 0;

        $to = min($page * $perPage, $total);


        $grouped = [];

        // Ambil seluruh RTP dari risiko pada halaman aktif
        if (!empty($riskIds)) {
            $rows = $db->table('identifikasi_risiko ir')
                ->select("
                ir.id_identifikasi,
                (
                    SELECT pkr.keterjadian_risiko
                    FROM pemantauan_keterjadian_risiko pkr
                    WHERE pkr.id_identifikasi = ir.id_identifikasi
                    AND pkr.tahun = " . (int) ($globalTahun ?? 0) . "
                    AND pkr.triwulan = " . (int) $triwulan . "
                    LIMIT 1
                ) AS keterjadian_risiko,
                COALESCE((
                    SELECT pkr.jumlah_keterjadian
                    FROM pemantauan_keterjadian_risiko pkr
                    WHERE pkr.id_identifikasi = ir.id_identifikasi
                      AND pkr.tahun = " . (int) ($globalTahun ?? 0) . "
                      AND pkr.triwulan = " . (int) $triwulan . "
                    LIMIT 1
                ), 0) AS jumlah_keterjadian,
                COALESCE((
                    SELECT SUM(pkr.jumlah_keterjadian)
                    FROM pemantauan_keterjadian_risiko pkr
                    WHERE pkr.id_identifikasi = ir.id_identifikasi
                      AND pkr.tahun = " . (int) ($globalTahun ?? 0) . "
                      AND pkr.keterjadian_risiko = 'T'
                ), 0) AS akumulasi_tahunan,
                ir.pernyataan_risiko,
                ir.penyebab_risiko,
                ir.dampak_risiko,

                rtp.id_rtp,
                rtp.uraian_rtp,
                rtp.target_output,
                rtp.target_waktu,

                k.id_tim,

                pb.kode_proses,
                pb.uraian_proses,

                sk.nama_tim,

                pr.nilai_risiko,
                pr.warna_risiko,

                km.level AS level_kemungkinan,
                kd.level AS level_dampak,

                sl.nama_level AS nama_selera,
                sl.warna AS warna_selera,

                pm.id_pemantauan,
                pm.realisasi_output,
                pm.realisasi_waktu,
                pm.catatan,
                pm.updated_at AS pemantauan_updated_at,

                $statusCase AS status
            ")
                ->join(
                    'konteks_proses_bisnis kpb',
                    'kpb.id_konteks_proses = ir.id_konteks_proses',
                    'left'
                )
                ->join(
                    'konteks k',
                    'k.id_konteks = kpb.id_konteks',
                    'left'
                )
                ->join(
                    'proses_bisnis pb',
                    'pb.id_proses = kpb.id_proses',
                    'left'
                )
                ->join(
                    'tim_kerja sk',
                    'sk.id_tim = k.id_tim',
                    'left'
                )
                ->join(
                    'evaluasi_risiko er',
                    'er.id_identifikasi = ir.id_identifikasi',
                    'left'
                )
                ->join(
                    'penilaian_risiko pr',
                    'pr.id_penilaian = er.id_penilaian',
                    'left'
                )
                ->join(
                    'kriteria_kemungkinan km',
                    'km.id_kriteria = pr.id_kemungkinan',
                    'left'
                )
                ->join(
                    'kriteria_dampak kd',
                    'kd.id_kriteria = pr.id_dampak',
                    'left'
                )
                ->join(
                    'selera_risiko sl',
                    'sl.id_selera = pr.id_selera',
                    'left'
                )
                ->join(
                    'rencana_penanganan_risiko rtp',
                    'rtp.id_penilaian_awal = er.id_evaluasi',
                    'left'
                )
                ->join(
                    'pemantauan_risiko pm',
                    'pm.id_rtp = rtp.id_rtp',
                    'left'
                )
                ->whereIn('ir.id_identifikasi', $riskIds)
                ->orderBy('pb.kode_proses', 'ASC')
                ->orderBy('ir.id_identifikasi', 'ASC')
                ->orderBy('rtp.id_rtp', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $id = $row['id_identifikasi'];

                if (!isset($grouped[$id])) {
                    $grouped[$id] = [
                        'id_identifikasi'    => $id,
                        'id_tim'             => $row['id_tim'],
                        'keterjadian_risiko' => $row['keterjadian_risiko'] ?? '',
                        'jumlah_keterjadian' => (int) ($row['jumlah_keterjadian'] ?? 0),
                        'akumulasi_tahunan'  => (int) ($row['akumulasi_tahunan'] ?? 0),
                        'pernyataan_risiko'  => $row['pernyataan_risiko'],
                        'penyebab_risiko'    => $row['penyebab_risiko'],
                        'dampak_risiko'      => $row['dampak_risiko'],
                        'kode_proses'        => $row['kode_proses'],
                        'uraian_proses'      => $row['uraian_proses'],
                        'nama_tim'           => $row['nama_tim'],
                        'nilai_risiko'       => $row['nilai_risiko'],
                        'warna_risiko'       => $row['warna_risiko'],
                        'level_kemungkinan'  => $row['level_kemungkinan'],
                        'level_dampak'       => $row['level_dampak'],
                        'nama_selera'        => $row['nama_selera'],
                        'warna_selera'       => $row['warna_selera'],
                        'pemantauan_list'    => [],
                    ];
                }

                if (!empty($row['id_rtp'])) {
                    $grouped[$id]['pemantauan_list'][] = [
                        'id_rtp'            => $row['id_rtp'],
                        'uraian_rtp'        => $row['uraian_rtp'],
                        'target_output'     => $row['target_output'],
                        'target_waktu'      => $row['target_waktu'],
                        'id_pemantauan'     => $row['id_pemantauan'],
                        'realisasi_output'  => $row['realisasi_output'],
                        'realisasi_waktu'   => $row['realisasi_waktu'],
                        'status'            => $row['status'],
                        'catatan'           => $row['catatan'],
                        'updated_at'        => $row['pemantauan_updated_at'],
                    ];
                }
            }

            // Risiko tanpa RTP tetap memiliki satu baris
            foreach ($grouped as &$item) {
                if (empty($item['pemantauan_list'])) {
                    $item['pemantauan_list'][] = [
                        'id_rtp'            => null,
                        'uraian_rtp'        => null,
                        'target_output'     => null,
                        'target_waktu'      => null,
                        'id_pemantauan'     => null,
                        'realisasi_output'  => null,
                        'realisasi_waktu'   => null,
                        'status'            => null,
                        'catatan'           => null,
                        'updated_at'        => null,
                    ];
                }
            }

            unset($item);
        }

        // Nomor prioritas
        /*
|--------------------------------------------------------------------------
| NOMOR PRIORITAS BERDASARKAN KELOMPOK RISIKO
|--------------------------------------------------------------------------
*/

        $nomorRisiko = 0;

        // Hitung jumlah kelompok risiko pada halaman sebelumnya
        foreach ($pages as $index => $pageIds) {
            if ($index < $page - 1) {
                $nomorRisiko += count($pageIds);
            }
        }

        // Lanjutkan nomor berdasarkan kelompok risiko
        foreach ($grouped as &$item) {
            $nomorRisiko++;
            $item['no_prioritas'] = $nomorRisiko;
        }

        unset($item);

        return view('pemantauan_risiko/_table_section', [
            'grouped' => $grouped,
            'total'   => $total,
            'from'    => $from,
            'to'      => $to,
            'perPage' => $perPage,
            'pager' => [
                'currentPage' => $page,
                'totalPages'  => $totalPages,
                'perPage'     => $perPage,
                'total'       => $total,
            ],
            'filter' => $filter,
            'triwulan' => $triwulan,
        ]);
    }

    /* DETAIL (AJAX) [FIX] Join sasaran_kinerja pakai id_konteks_proses, sama persis dengan EvaluasiRisikoController */
    public function detail($idRtp)
    {
        try {
            if (!$this->validateTimAccessByRtp($idRtp)) {
                return $this->response->setStatusCode(403)->setJSON([
                    'status'  => 'error',
                    'message' => 'Anda tidak memiliki akses ke data ini.'
                ]);
            }

            // Coba ambil via model jika pemantauan sudah ada
            $data = $this->pemantauanModel->getByRtp((int) $idRtp);

            if (!$data) {
                // Fallback: belum ada record pemantauan, ambil dari RTP saja
                $data = $this->db->table('rencana_penanganan_risiko rtp')
                    ->select('
                    rtp.id_rtp,
                     k.id_tim,
                    rtp.uraian_rtp,
                    rtp.target_output,
                    rtp.target_waktu,
                    er.id_evaluasi,
                    ir.pernyataan_risiko,
                    ir.penyebab_risiko,
                    ir.dampak_risiko,
                    pb.kode_proses,
                    pb.uraian_proses,
                    sk.nama_tim,
                    k.tahun,
                    ss.uraian_sasaran,
                    sk_kinerja.uraian_sasaran as uraian_sasaran_kinerja,
                    g.nama as nama_pengelola
                ')
                    ->join('evaluasi_risiko er', 'er.id_evaluasi = rtp.id_penilaian_awal', 'left')
                    ->join('identifikasi_risiko ir', 'ir.id_identifikasi = er.id_identifikasi', 'left')
                    ->join('konteks_proses_bisnis kpb', 'kpb.id_konteks_proses = ir.id_konteks_proses', 'left')
                    ->join('proses_bisnis pb', 'pb.id_proses = kpb.id_proses', 'left')
                    ->join('konteks k', 'k.id_konteks = kpb.id_konteks', 'left')
                    ->join('tim_kerja sk',           'sk.id_tim = k.id_tim',           'left')
                    ->join('sasaran_strategis ss',      'ss.id_sasaran_strategis = k.id_sasaran_strategis', 'left')
                    // [FIX] Sama dengan EvaluasiRisikoController: join via id_konteks_proses
                    ->join('sasaran_kinerja sk_kinerja', 'sk_kinerja.id_konteks_proses = ir.id_konteks_proses', 'left')
                    ->join('pengelola_risiko g',        'g.id = k.pengelola_risiko_id',                     'left')
                    ->where('rtp.id_rtp', $idRtp)
                    ->get()->getRowArray();

                if (!$data) {
                    return $this->response->setStatusCode(404)->setJSON([
                        'status'  => 'error',
                        'message' => 'Data RTP tidak ditemukan.',
                    ]);
                }

                $data['id_pemantauan']         = null;
                $data['realisasi_output']      = null;
                $data['realisasi_waktu']       = null;
                $data['status']                = 'Belum Dilaksanakan';
                $data['catatan']               = null;
                $data['pemantauan_updated_at'] = null;
                $data['efektivitas_pengendalian'] = null;
                $data['id_kemungkinan_residu'] = null;
                $data['id_dampak_residu'] = null;

                // Ambil data pemantauan langsung berdasarkan ID RTP
                $pemantauan = $this->db->table('pemantauan_risiko')
                    ->where('id_rtp', (int) $idRtp)
                    ->get()
                    ->getRowArray();

                // Jika data pemantauan ditemukan, gabungkan dengan data RTP
                if ($pemantauan) {
                    $data = array_merge($data, $pemantauan);
                }
            }

            // Hitung Risiko Residu berdasarkan kemungkinan dan dampak
            $data['nilai_risiko_residu'] = null;
            $data['nama_selera_residu'] = null;
            $data['warna_selera_residu'] = null;

            if (
                !empty($data['id_kemungkinan_residu']) &&
                !empty($data['id_dampak_residu'])
            ) {
                $residu = $this->db->table('kriteria_kemungkinan km')
                    ->select('
                        mr.nilai_risiko,
                        sr.nama_level,
                        sr.warna
                    ')
                    ->join(
                        'matriks_risiko mr',
                        'mr.level_kemungkinan = km.level',
                        'inner'
                    )
                    ->join(
                        'kriteria_dampak kd',
                        'kd.level = mr.level_dampak',
                        'inner'
                    )
                    ->join(
                        'selera_risiko sr',
                        'mr.nilai_risiko BETWEEN sr.nilai_min AND sr.nilai_max',
                        'left'
                    )
                    ->where('km.id_kriteria', $data['id_kemungkinan_residu'])
                    ->where('kd.id_kriteria', $data['id_dampak_residu'])
                    ->get()
                    ->getRowArray();

                if ($residu) {
                    $data['nilai_risiko_residu'] = $residu['nilai_risiko'];
                    $data['nama_selera_residu'] = $residu['nama_level'];
                    $data['warna_selera_residu'] = $residu['warna'];
                }
            }

            $data['bukti_list'] = !empty($data['id_pemantauan'])
                ? $this->buktiModel->getByPemantauan((int) $data['id_pemantauan'])
                : [];

            return $this->response->setJSON($data);
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Pemantauan Detail Error: ' . $e->getMessage()
            );

            return $this->response->setStatusCode(500)->setJSON([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan saat mengambil detail pemantauan.',
            ]);
        }
    }

    public function store()
    {
        try {
            $idRtp           = $this->request->getPost('id_rtp');
            $realisasiOutput = $this->request->getPost('realisasi_output');
            $realisasiWaktuInput = $this->request->getPost('realisasi_waktu');

            $realisasiWaktu = null;
            if (!empty($realisasiWaktuInput)) {
                // convert YYYY-MM → YYYY-MM-01 00:00:00
                $realisasiWaktu = $realisasiWaktuInput . '-01 00:00:00';
            }
            $catatan = $this->request->getPost('catatan') ?: null;

            $statusEfektivitas = $this->request->getPost('status_efektivitas') ?: null;
            $efektivitasPengendalian = $this->request->getPost('efektivitas_pengendalian') ?: null;
            $idKemungkinanResidu = $this->request->getPost('id_kemungkinan_residu') ?: null;
            $idDampakResidu      = $this->request->getPost('id_dampak_residu') ?: null;

            if (empty($idRtp)) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'ID RTP tidak ditemukan.',
                ]);
            }

            if (!$this->validateTimAccessByRtp($idRtp)) {
                return $this->response->setStatusCode(403)->setJSON([
                    'status' => 'error',
                    'message' => 'Tidak punya akses',
                ]);
            }

            if (empty($realisasiOutput)) {
                return $this->response->setStatusCode(422)->setJSON([
                    'status'  => 'error',
                    'message' => 'Realisasi output wajib diisi.',
                ]);
            }
            $link = trim($this->request->getPost('bukti_link') ?? '');

            // Validasi link sebelum transaksi dimulai
            if (!empty($link) && !filter_var($link, FILTER_VALIDATE_URL)) {
                return $this->response->setStatusCode(422)->setJSON([
                    'status'  => 'error',
                    'message' => 'Format link tidak valid.',
                ]);
            }

            $this->db->transStart();

            $idPemantauan = $this->pemantauanModel->upsertByRtp((int) $idRtp, [
                'realisasi_output' => $realisasiOutput,
                'realisasi_waktu'  => $realisasiWaktu,
                'catatan'          => $catatan,
                'status_efektivitas' => $statusEfektivitas,
                'efektivitas_pengendalian' => $efektivitasPengendalian,
                'id_kemungkinan_residu' => $idKemungkinanResidu,
                'id_dampak_residu'      => $idDampakResidu,
            ]);

            if (!$idPemantauan) {
                throw new \Exception('Gagal insert pemantauan');
            }

            if (!empty($link)) {
                $this->buktiModel->hapusSemuaByPemantauan((int) $idPemantauan);
                $this->buktiModel->simpanLink((int) $idPemantauan, $link);
            }

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                log_message(
                    'error',
                    'DB ERROR Pemantauan Store: ' . json_encode($this->db->error())
                );

                return $this->response->setStatusCode(500)->setJSON([
                    'status'  => 'error',
                    'message' => 'Gagal menyimpan data pemantauan. Silakan coba kembali.',
                ]);
            }

            $buktiList = $this->buktiModel->getByPemantauan((int) $idPemantauan);

            return $this->response->setJSON([
                'status'        => 'success',
                'message'       => 'Pemantauan berhasil disimpan.',
                'csrf_token'    => csrf_hash(),
                'bukti_list'    => $buktiList,
                'id_pemantauan' => $idPemantauan,
            ]);
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Pemantauan Store Error: ' . $e->getMessage()
            );

            return $this->response->setStatusCode(500)->setJSON([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan saat menyimpan data pemantauan.',
            ]);
        }
    }

    /* DELETE BUKTI */
    public function deleteBukti($idBukti)
    {
        try {
            $bukti = $this->buktiModel->find($idBukti);

            if (!$bukti) {
                return $this->response->setStatusCode(404)->setJSON([
                    'status'  => 'error',
                    'message' => 'Bukti tidak ditemukan',
                ]);
            }

            $pemantauan = $this->pemantauanModel
                ->where('id_pemantauan', $bukti['id_pemantauan'])
                ->first();

            if (!$pemantauan) {
                return $this->response->setStatusCode(404)->setJSON([
                    'status'  => 'error',
                    'message' => 'Pemantauan tidak ditemukan',
                ]);
            }

            if (!$this->validateTimAccessByRtp($pemantauan['id_rtp'])) {
                return $this->response->setStatusCode(403)->setJSON([
                    'status' => 'error',
                    'message' => 'Tidak punya akses',
                ]);
            }

            $berhasil = $this->buktiModel->hapus((int) $idBukti);

            if (!$berhasil) {
                return $this->response->setStatusCode(500)->setJSON([
                    'status'  => 'error',
                    'message' => 'Gagal menghapus bukti',
                ]);
            }

            return $this->response->setJSON([
                'status'     => 'success',
                'message'    => 'File bukti berhasil dihapus.',
                'csrf_token' => csrf_hash(),
            ]);
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Pemantauan DeleteBukti Error: ' . $e->getMessage()
            );

            return $this->response->setStatusCode(500)->setJSON([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan saat menghapus bukti pemantauan.',
            ]);
        }
    }

    /* DELETE PEMANTAUAN */
    public function delete($idRtp)
    {
        try {
            $pemantauan = $this->pemantauanModel->where('id_rtp', $idRtp)->first();

            if (!$pemantauan) {
                return $this->response->setStatusCode(404)->setJSON([
                    'status'  => 'error',
                    'message' => 'Data pemantauan tidak ditemukan.',
                ]);
            }

            if (!$this->validateTimAccessByRtp($idRtp)) {
                return $this->response->setStatusCode(403)->setJSON([
                    'status' => 'error',
                    'message' => 'Tidak punya akses',
                ]);
            }


            $this->db->transStart();

            $this->buktiModel->hapusSemuaByPemantauan(
                (int) $pemantauan['id_pemantauan']
            );

            $this->pemantauanModel->delete($pemantauan['id_pemantauan']);

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                log_message('error', 'Gagal menghapus data pemantauan ID: ' . $pemantauan['id_pemantauan']);

                return $this->response->setStatusCode(500)->setJSON([
                    'status'  => 'error',
                    'message' => 'Data pemantauan gagal dihapus.',
                ]);
            }

            return $this->response->setJSON([
                'status'     => 'success',
                'message'    => 'Data pemantauan berhasil dihapus.',
                'csrf_token' => csrf_hash(),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Pemantauan Delete Error: ' . $e->getMessage());

            return $this->response->setStatusCode(500)->setJSON([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan saat menghapus data pemantauan.',
            ]);
        }
    }
}
