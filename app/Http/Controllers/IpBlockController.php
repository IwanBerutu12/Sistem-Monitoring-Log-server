<?php
namespace App\Http\Controllers;


//class IpBlockController extends Controller
//
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\BlockerService;
use Illuminate\Routing\Controller as controller;

class IpBlockController extends Controller
{
    public function block(Request $request)
    {
        $data = $request->validate([
            'ip' => ['required','ip'],
            'reason' => ['nullable','string'],
        ]);

        $ip = $data['ip'];
        $reason = $data['reason'] ?? 'manual';

        $res = BlockerService::requestBlock($ip, $reason, 0);

        if (! $res['ok']) {
            return back()->with('error', 'Gagal membuat request blok untuk ' . $ip);
        }

        return back()->with('status', 'Block request dibuat untuk ' . $ip);
    }
}
