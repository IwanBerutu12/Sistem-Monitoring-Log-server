<?php

namespace App\Http\Controllers;

use App\Models\ZeekLog;
use App\Models\ThreatScore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB; // <-- Penting! Tambahkan ini.

class DashboardController extends Controller
{
    public function index()
    {
        // 1. Ambil 100 log terakhir, diurutkan berdasarkan waktu terbaru
        $logs = ZeekLog::latest('ts')->take(100)->get();

        // 2. Ambil 5 IP sumber teratas berdasarkan jumlah koneksi
        $topSourceIps = ZeekLog::query()
            ->select('source_ip', DB::raw('count(*) as total'))
            ->groupBy('source_ip')
            ->orderBy('total', 'desc')
            ->take(5)
            ->get();

        // 3. Kirim data ke view 'dashboard'
        $threatScores = ThreatScore::orderBy('score', 'desc')->get();

        return view('dashboard', [
            'logs' => $logs,
            'topSourceIps' => $topSourceIps,
            'threatScores' => $threatScores,
        ]);
    }
}
