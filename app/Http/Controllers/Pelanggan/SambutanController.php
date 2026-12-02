<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Services\SesiMejaService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SambutanController extends Controller
{
    public function index(string $kode_qr, Request $request, SesiMejaService $sesiMejaService): View
    {
        $hasil = $sesiMejaService->pindai($kode_qr, $request->session());

        return view('pelanggan.sambutan', [
            'kodeQr' => $kode_qr,
            'meja' => $hasil['meja'],
            'sesiAktif' => $hasil['konteks']['sesi_ref'] !== null,
        ]);
    }
}
