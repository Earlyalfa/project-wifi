<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Gangguan;
use App\Models\Notification;
use App\Models\Pelanggan;
use App\Models\Pengaduan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ComplaintController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $complaints = Pengaduan::where('user_id', $request->user()->id)
            ->latest()
            ->paginate(15);

        return response()->json([
            'data' => $complaints->getCollection()->map(fn (Pengaduan $complaint) => $this->complaintData($complaint))->values(),
            'meta' => [
                'current_page' => $complaints->currentPage(),
                'last_page' => $complaints->lastPage(),
                'per_page' => $complaints->perPage(),
                'total' => $complaints->total(),
            ],
        ]);
    }

    public function show(Request $request, int $complaint): JsonResponse
    {
        $record = Pengaduan::where('user_id', $request->user()->id)->findOrFail($complaint);

        return response()->json(['data' => $this->complaintData($record)]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'jenis_gangguan' => ['required', 'string', 'max:255'],
            'judul_keluhan' => ['required', 'string', 'max:100'],
            'deskripsi' => ['required', 'string'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $user = $request->user();
        $pelanggan = $user->pelanggan()->first();

        if (! $pelanggan) {
            return response()->json([
                'message' => 'Data pelanggan belum terhubung ke akun ini. Hubungi administrator.',
            ], 409);
        }

        $foto = $request->hasFile('foto')
            ? $request->file('foto')->store('pengaduan', 'public')
            : null;

        [$complaint, $gangguan] = DB::transaction(function () use ($validated, $user, $pelanggan, $foto) {
            $complaint = Pengaduan::create([
                'user_id' => $user->id,
                'jenis_gangguan' => $validated['jenis_gangguan'],
                'judul_keluhan' => $validated['judul_keluhan'],
                'deskripsi' => $validated['deskripsi'],
                'foto' => $foto,
                'status' => 'Menunggu',
            ]);

            $gangguan = Gangguan::create([
                'no_tiket' => Gangguan::generateNoTiket(),
                'pelanggan_id' => $pelanggan->id,
                'pengaduan_id' => $complaint->id,
                'keluhan' => $validated['judul_keluhan'] . ' — ' . $validated['deskripsi'],
                'tanggal_lapor' => now(),
                'status' => 'menunggu',
            ]);

            return [$complaint, $gangguan];
        });

        Notification::notifyPegawai(
            'gangguan',
            'Pengaduan baru dari ' . $pelanggan->nama . ': ' . $complaint->judul_keluhan,
            route('pegawai.gangguan.show', $gangguan),
            'message-square-warning',
            'amber'
        );

        return response()->json([
            'message' => 'Pengaduan berhasil dikirim.',
            'data' => $this->complaintData($complaint),
        ], 201);
    }

    private function complaintData(Pengaduan $complaint): array
    {
        return [
            'id' => $complaint->id,
            'jenis_gangguan' => $complaint->jenis_gangguan,
            'judul_keluhan' => $complaint->judul_keluhan,
            'deskripsi' => $complaint->deskripsi,
            'foto' => $complaint->foto ? asset('storage/' . $complaint->foto) : null,
            'status' => $complaint->status,
            'keterangan' => $complaint->keterangan,
            'created_at' => $complaint->created_at?->toIso8601String(),
            'updated_at' => $complaint->updated_at?->toIso8601String(),
        ];
    }
}