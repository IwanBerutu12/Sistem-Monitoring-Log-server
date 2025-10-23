<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ZeekLog;
use App\Models\ThreatScore;
use App\Services\ThreatAnalysisService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

class LogReceiverController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->json()->all();

        // Normalize dotted keys into nested array for Validator and Arr::get usage
        $normalized = [];
        foreach ($data as $key => $value) {
            if (is_string($key) && strpos($key, '.') !== false) {
                Arr::set($normalized, $key, $value);
            } else {
                $normalized[$key] = $value;
            }
        }

        // Validation rules
        $validator = Validator::make($normalized, [
            'uid'         => 'required|unique:zeek_logs,uid',
            'ts'          => 'required',
            'id.orig_h'   => 'required|ip',
            'id.orig_p'   => 'required|integer',
            'id.resp_h'   => 'required|ip',
            'id.resp_p'   => 'required|integer',
            'proto'       => 'required|string',
            'conn_state'  => 'required|string',
        ]);

        if ($validator->fails()) {
            Log::warning('LogReceiver validation failed', ['errors' => $validator->errors()->all(), 'payload' => $normalized]);
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Quick-block check: jika IP sudah 'blocked', tolak dan jangan simpan
        $sourceIp = Arr::get($normalized, 'id.orig_h');
        if ($sourceIp) {
            $tsModel = ThreatScore::where('ip_address', $sourceIp)->first();
            if ($tsModel && $tsModel->status === 'blocked') {
                Log::info('Rejected incoming log from blocked IP', ['ip' => $sourceIp, 'uid' => Arr::get($normalized, 'uid')]);
                return response()->json(['error' => 'ip_blocked'], 403);
            }
        }

        // Map into model and save
        $log = new ZeekLog();
        $log->uid = Arr::get($normalized, 'uid');
        $log->ts = Arr::get($normalized, 'ts');
        $log->source_ip = Arr::get($normalized, 'id.orig_h');
        $log->source_port = Arr::get($normalized, 'id.orig_p');
        $log->destination_ip = Arr::get($normalized, 'id.resp_h');
        $log->destination_port = Arr::get($normalized, 'id.resp_p');
        $log->proto = Arr::get($normalized, 'proto');
        $log->service = Arr::get($normalized, 'service');
        $log->conn_state = Arr::get($normalized, 'conn_state');

        $log->save();

        Log::info('Zeek log stored', ['uid' => $log->uid, 'src' => $log->source_ip, 'dst' => $log->destination_ip, 'conn_state' => $log->conn_state]);

        // run analyzer (passes saved model)
        $analyzer = new ThreatAnalysisService();
        try {
            $analyzer->analyze($log);
        } catch (\Throwable $e) {
            Log::error('ThreatAnalysisService::analyze failed', ['err' => $e->getMessage(), 'uid' => $log->uid]);
        }

        return response()->json(['ok' => true], 201);
    }
}

