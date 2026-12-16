<?php

namespace App\Controllers\PenetapanKonteks;

use App\Controllers\BaseController;

class PiagamController extends BaseController
{
    public function index()
    {
        return view('penetapan_konteks/index', [
            'title'         => 'Penetapan Konteks | KERIS',
            'activeTab'     => 'piagam_mr',
            'activeKonteks' => null,
        ]);
    }
}
