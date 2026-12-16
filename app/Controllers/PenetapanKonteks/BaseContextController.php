<?php

namespace App\Controllers\PenetapanKonteks;

use App\Controllers\BaseController;
use App\Models\KonteksModel;

class BaseContextController extends BaseController
{

    protected function getActiveKonteks($id = null)
    {
        $builder = (new KonteksModel())
            ->select('
            konteks.*,
            kegiatan.nama_kegiatan,
            tim_kerja.nama_tim,
            ts.id_sasaran_strategis,
            ss.uraian_sasaran,
            p.nama as nama_pemilik,
            g.nama as nama_pengelola
        ')
            ->join('kegiatan', 'kegiatan.id_kegiatan = konteks.id_kegiatan')
            ->join('tim_kerja', 'tim_kerja.id_tim = konteks.id_tim')
            ->join(
                'tim_sasaran_strategis ts',
                'ts.id_tim = konteks.id_tim',
                'left'
            )
            ->join(
                'sasaran_strategis ss',
                'ss.id_sasaran_strategis = ts.id_sasaran_strategis',
                'left'
            )
            ->join('pengelola_risiko p', 'p.id = konteks.pemilik_risiko_id', 'left')
            ->join('pengelola_risiko g', 'g.id = konteks.pengelola_risiko_id', 'left');

        if ($id) {
            return $builder
                ->where('konteks.id_konteks', $id)
                ->first();
        }

        $tahun      = session('global_tahun');
        $idTim      = session('global_id_tim');
        $idKegiatan = session('global_id_kegiatan');

        if ($tahun) {
            $builder->where('konteks.tahun', $tahun);
        }

        if ($idTim) {
            $builder->where('konteks.id_tim', $idTim);
        }

        if (!empty($idKegiatan) && $idKegiatan !== 'all') {
            $builder->where('konteks.id_kegiatan', $idKegiatan);
        }

        $result = $builder
            ->orderBy(
                "CASE WHEN konteks.status = 'lengkap' THEN 0 ELSE 1 END",
                'ASC',
                false
            )
            ->orderBy('konteks.created_at', 'DESC')
            ->first();

        log_message('error', 'HASIL ACTIVE KONTEKS: ' . json_encode([
            'user_id'       => session('user_id'),
            'role'          => session('user_role'),
            'tahun'         => session('global_tahun'),
            'id_tim'        => session('global_id_tim'),
            'id_kegiatan'   => session('global_id_kegiatan'),
            'hasil'         => $result,
        ]));

        return $result;
    }

    protected function getListKonteks()
    {
        $tahun = session('global_tahun');
        $idTim = session('global_id_tim');
        $idKegiatan = session('global_id_kegiatan');

        $builder = (new KonteksModel())
            ->select('
            konteks.id_konteks,
            konteks.tahun,
            konteks.id_tim,
            konteks.pengelola_risiko_id,
            konteks.id_kegiatan,
            kegiatan.nama_kegiatan,
            tim_kerja.nama_tim,
            ts.id_sasaran_strategis,
            ss.uraian_sasaran,
            p.nama as nama_pemilik,
            g.nama as nama_pengelola
        ')
            ->join('tim_kerja', 'tim_kerja.id_tim = konteks.id_tim')
            ->join(
                'tim_sasaran_strategis ts',
                'ts.id_tim = konteks.id_tim',
                'left'
            )
            ->join(
                'sasaran_strategis ss',
                'ss.id_sasaran_strategis = ts.id_sasaran_strategis',
                'left'
            )
            ->join('kegiatan', 'kegiatan.id_kegiatan = konteks.id_kegiatan')
            ->join('pengelola_risiko p', 'p.id = konteks.pemilik_risiko_id', 'left')
            ->join('pengelola_risiko g', 'g.id = konteks.pengelola_risiko_id', 'left');

        if (!empty($tahun)) {
            $builder->where('konteks.tahun', $tahun);
        }

        if (!empty($idTim)) {
            $builder->where('konteks.id_tim', $idTim);
        }

        if (!empty($idKegiatan) && $idKegiatan !== 'all') {
            $builder->where('konteks.id_kegiatan', $idKegiatan);
        }

        return $builder
            ->orderBy('konteks.created_at', 'DESC')
            ->findAll();
    }

    /**
     * Mengambil daftar ID tim yang dimiliki user.
     */
    protected function getUserTeamIds(): array
    {
        $userTim = session('user_tim') ?? session('user')['tim'] ?? [];

        if (!is_array($userTim)) {
            $userTim = [$userTim];
        }

        $ids = [];

        foreach ($userTim as $tim) {
            if (is_array($tim)) {
                $id = $tim['id_tim'] ?? null;
            } elseif (is_object($tim)) {
                $id = $tim->id_tim ?? null;
            } else {
                $id = $tim;
            }

            if ($id !== null && $id !== '') {
                $ids[] = (int) $id;
            }
        }

        // Fallback untuk struktur session lama.
        if (empty($ids) && session('id_tim')) {
            $ids[] = (int) session('id_tim');
        }

        return array_values(array_unique($ids));
    }

    /**
     * Validasi hak akses pengelolaan konteks.
     */
    protected function canManageContext($idKonteks): bool
    {
        $role = session('role') ?? session('user_role');

        if ($role === 'admin') {
            return true;
        }

        if ($role !== 'operator' || !$idKonteks) {
            return false;
        }

        $konteks = (new KonteksModel())
            ->select('id_tim')
            ->where('id_konteks', $idKonteks)
            ->first();

        if (!$konteks) {
            return false;
        }

        return in_array(
            (int) $konteks['id_tim'],
            $this->getUserTeamIds(),
            true
        );
    }


    protected function contextData($id = null): array
    {
        return [
            'activeKonteks' => $this->getActiveKonteks($id),
            'listKonteks'   => $this->getListKonteks(),
        ];
    }
}
