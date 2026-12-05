<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Survey;
use App\Traits\ApiResponder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    use ApiResponder;

    /**
     * Tampilkan dashboard survey
     */
    public function show(Request $req, string $slug)
    {
        $survey = Survey::where('slug', $slug)->firstOrFail();

        // Ambil filters dari request
        $filters = [
            'kecamatan' => $req->string('kecamatan')->trim()->toString() ?: null,
            'kelurahan' => $req->string('kelurahan')->trim()->toString() ?: null,
            'rw' => $req->string('rw')->trim()->toString() ?: null,
            'rt' => $req->string('rt')->trim()->toString() ?: null,
        ];

        // Nama MV sesuai slug survey
        $mvName = 'mv_dashboard_'.str_replace('-', '_', $slug);

        // Ambil data dari MV
        $query = DB::table($mvName);

        // =============================
        // Filter optional (JSONB)
        // =============================
        if (! empty($filters['kecamatan'])) {
            $query->whereRaw("(answers->'informasi_alamat'->>'kecamatan') = ?", [$filters['kecamatan']]);
        }
        if (! empty($filters['kelurahan'])) {
            $query->whereRaw("(answers->'informasi_alamat'->>'kelurahan') = ?", [$filters['kelurahan']]);
        }
        if (! empty($filters['rw'])) {
            $query->whereRaw("(answers->'informasi_alamat'->>'rw') = ?", [$filters['rw']]);
        }
        if (! empty($filters['rt'])) {
            $query->whereRaw("(answers->'informasi_alamat'->>'rt') = ?", [$filters['rt']]);
        }

        // Ambil baris pertama MV (satu row summary)
        $data = $query->first();

        if (! $data || $data->total_pendataan == 0) {
            return $this->ok($req, [
                'filters' => $filters,
            ], 'Filter tidak ditemukan atau tidak ada data');
        }

        // Buat overview dari MV
        $overview = [
            'total_pendataan' => (int) $data->total_pendataan,
            'total_kk' => (int) $data->total_kk,
            'total_warga' => json_decode($data->total_warga, true) ?? null,
            'berdasarkan_gender' => json_decode($data->berdasarkan_gender, true) ?? [],
            'berdasarkan_hubungan' => json_decode($data->berdasarkan_hubungan, true) ?? [],
            'berdasarkan_domisili' => json_decode($data->berdasarkan_domisili, true) ?? [],
            'informasi_bangunan' => json_decode($data->informasi_bangunan, true) ?? [],
            'total_daya_listrik' => (float) $data->total_daya_listrik,
            'total_luasan_tanah' => (float) $data->total_luasan_tanah,
            'total_luasan_bangunan' => (float) $data->total_luasan_bangunan,
        ];

        return $this->success($req, 'Dashboard survey berhasil diambil', $overview, 200, [
            'survey' => [
                'name' => $survey->name,
                'slug' => $survey->slug,
                'desc' => $survey->description,
            ],
            'filter' => $filters,
        ]);
    }
}
