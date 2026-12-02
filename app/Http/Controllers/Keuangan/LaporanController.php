<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Services\LaporanService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function index(Request $request, LaporanService $laporanService): View
    {
        $periode = $request->query('periode', 'harian');

        return view('keuangan.laporan', [
            'ringkasan' => $laporanService->ringkasan($periode),
        ]);
    }
}
