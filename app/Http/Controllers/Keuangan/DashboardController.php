<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Services\LaporanService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, LaporanService $laporanService): View
    {
        $periode = $request->query('periode', 'harian');

        return view('keuangan.dashboard', [
            'ringkasan' => $laporanService->ringkasan($periode),
        ]);
    }
}
