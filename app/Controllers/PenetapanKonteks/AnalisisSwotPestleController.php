<?php

namespace App\Controllers\PenetapanKonteks;

use App\Models\TimKerjaModel;
use App\Models\AnalisisSwotPestleTahunanModel;

class AnalisisSwotPestleController extends BaseContextController
{
    protected $timModel;
    protected $analisisTahunanModel;

    public function __construct()
    {
        $this->analisisTahunanModel = new AnalisisSwotPestleTahunanModel();
        $this->timModel = new TimKerjaModel();
    }

    private function canManage(): bool
    {
        return in_array(
            session('user_role'),
            ['admin', 'operator'],
            true
        );
    }

    /**
     * Memvalidasi tim yang dipilih pada global context.
     */
    private function getAuthorizedTeam(int $idTim): ?array
    {
        if ($idTim <= 0) {
            return null;
        }

        $tim = $this->timModel->find($idTim);

        if (!$tim || ($tim['nama_tim'] ?? '') === 'Bagian Umum') {
            return null;
        }

        $role = session('user_role');

        if ($role === 'admin') {
            return $tim;
        }

        if (!in_array($role, ['operator', 'ketua', 'pimpinan'], true)) {
            return null;
        }

        $userTim = session('user_tim') ?? [];
        $user = session('user') ?? [];

        if (empty($userTim) && !empty($user['tim'])) {
            $userTim = $user['tim'];
        }

        if (empty($userTim) && session('id_tim')) {
            $userTim = [session('id_tim')];
        }

        $userTim = array_map('strval', (array) $userTim);

        return in_array((string) $idTim, $userTim, true)
            ? $tim
            : null;
    }


    /**
     * Menentukan Tim Kerja dari request atau global context.
     * Tidak menggunakan tahun.
     */
    private function getRequestedTeam(bool $post = false): ?array
    {
        $idTim = (int) (
            $post
            ? $this->request->getPost('id_tim')
            : $this->request->getGet('id_tim')
        );

        $globalTim = (int) session('global_id_tim');

        if ($idTim <= 0) {
            $idTim = $globalTim ?: (int) session('id_tim');
        }

        if ($globalTim > 0 && $idTim !== $globalTim) {
            return null;
        }

        $tim = $this->getAuthorizedTeam($idTim);

        if (!$tim) {
            return null;
        }

        return [
            'id_tim' => $idTim,
        ];
    }

    private function isValidCategory(
        string $jenis,
        string $kategori
    ): bool {
        $categories = [
            'SWOT'   => ['S', 'W', 'O', 'T'],
            'PESTLE' => ['P', 'E', 'S', 'T', 'L', 'ENV'],
        ];

        return isset($categories[$jenis])
            && in_array($kategori, $categories[$jenis], true);
    }

    public function list()
    {
        $scope = $this->getRequestedTeam();

        if (!$scope) {
            return $this->forbidden('Tim kerja tidak dapat diakses.');
        }

        $jenis = strtoupper(trim(
            (string) $this->request->getGet('jenis')
        ));

        $kategori = strtoupper(trim(
            (string) $this->request->getGet('kategori')
        ));

        if (!$this->isValidCategory($jenis, $kategori)) {
            return $this->invalid('Jenis atau kategori analisis tidak valid.');
        }

        $data = $this->analisisTahunanModel->getByKategori(
            $scope['id_tim'],
            $jenis,
            $kategori
        );

        return $this->response->setJSON([
            'status'   => 'success',
            'data'     => $data,
            'editable' => $this->canManage(),
        ]);
    }


    public function store()
    {
        if (!$this->canManage()) {
            return $this->forbidden();
        }

        $scope = $this->getRequestedTeam(true);

        if (!$scope) {
            return $this->forbidden('Tim kerja tidak dapat diakses.');
        }

        $jenis = strtoupper(trim(
            (string) $this->request->getPost('jenis_analisis')
        ));

        $kategori = strtoupper(trim(
            (string) $this->request->getPost('kategori')
        ));

        $uraian = trim(
            (string) $this->request->getPost('uraian')
        );

        if (!$this->isValidCategory($jenis, $kategori)) {
            return $this->invalid('Jenis atau kategori analisis tidak valid.');
        }

        if ($uraian === '') {
            return $this->invalid('Uraian analisis wajib diisi.');
        }

        $id = $this->analisisTahunanModel->insert([
            'id_konteks'     => null,
            'id_tim'         => $scope['id_tim'],
            'jenis_analisis' => $jenis,
            'kategori'       => $kategori,
            'uraian'         => $uraian,
        ]);

        if (!$id) {
            return $this->invalid('Gagal menyimpan analisis.');
        }

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => 'Poin analisis berhasil ditambahkan.',
            'id'      => $id,
        ]);
    }


    public function update($id)
    {
        if (!$this->canManage()) {
            return $this->forbidden();
        }

        $row = $this->analisisTahunanModel->find((int) $id);

        if (!$row) {
            return $this->forbidden('Data analisis tidak ditemukan.');
        }

        $scope = $this->getRequestedTeam(true);

        if (
            !$scope ||
            (int) $row['id_tim'] !== $scope['id_tim']
        ) {
            return $this->forbidden('Data analisis bukan milik tim aktif.');
        }

        $uraian = trim(
            (string) $this->request->getPost('uraian')
        );

        if ($uraian === '') {
            return $this->invalid('Uraian analisis wajib diisi.');
        }

        $this->analisisTahunanModel->update(
            (int) $id,
            ['uraian' => $uraian]
        );

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => 'Poin analisis berhasil diperbarui.',
        ]);
    }

    public function delete($id)
    {
        if (!$this->canManage()) {
            return $this->forbidden();
        }

        $row = $this->analisisTahunanModel->find((int) $id);

        if (!$row) {
            return $this->forbidden('Data analisis tidak ditemukan.');
        }

        $scope = $this->getRequestedTeam(true);

        if (
            !$scope ||
            (int) $row['id_tim'] !== $scope['id_tim']
        ) {
            return $this->forbidden('Data analisis bukan milik tim aktif.');
        }

        $this->analisisTahunanModel->delete((int) $id);

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => 'Poin analisis berhasil dihapus.',
        ]);
    }

    private function forbidden(string $message = 'Akses ditolak.')
    {
        return $this->response->setStatusCode(403)->setJSON([
            'status'  => 'error',
            'message' => $message,
        ]);
    }

    private function invalid(string $message)
    {
        return $this->response->setStatusCode(422)->setJSON([
            'status'  => 'error',
            'message' => $message,
        ]);
    }
}
