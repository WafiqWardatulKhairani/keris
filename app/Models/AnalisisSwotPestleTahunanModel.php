<?php

namespace App\Models;

use CodeIgniter\Model;

class AnalisisSwotPestleTahunanModel extends Model
{
    protected $table            = 'analisis_swot_pestle_tahunan';
    protected $primaryKey       = 'id_analisis';
    protected $returnType       = 'array';

    protected $allowedFields = [
        'id_konteks',
        'id_tim',
        'jenis_analisis',
        'kategori',
        'uraian',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Mengambil seluruh analisis berdasarkan tim kerja.
     */
    public function getByTim(int $idTim): array
    {
        return $this->where('id_tim', $idTim)
            ->orderBy('jenis_analisis', 'ASC')
            ->orderBy('kategori', 'ASC')
            ->orderBy('id_analisis', 'ASC')
            ->findAll();
    }

    /**
     * Mengambil analisis berdasarkan tim dan kategori.
     */
    public function getByKategori(
        int $idTim,
        string $jenis,
        string $kategori
    ): array {
        return $this->where('id_tim', $idTim)
            ->where('jenis_analisis', $jenis)
            ->where('kategori', $kategori)
            ->orderBy('id_analisis', 'ASC')
            ->findAll();
    }
}
