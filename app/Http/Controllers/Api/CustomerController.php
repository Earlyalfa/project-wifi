<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Gangguan;
use App\Models\Notification;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CustomerController extends Controller
{
    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $pelanggan = $this->findPelanggan($user);

        if (! $pelanggan) {
            return response()->json([
                'message' => 'Data pelanggan belum terhubung ke akun ini.',
            ], 404);
        }

        $tagihanBelumBayar = $pelanggan->pembayarans()
            ->whereIn('status', ['belum_bayar', 'menunggu_penagihan'])
            ->latest()
            ->get();

        $pengaduanTerbaru = Gangguan::where('pelanggan_id', $pelanggan->id)
            ->latest('tanggal_lapor')
            ->take(5)
            ->get();

        return response()->json([
            'data' => [
                'customer' => $this->customerData($user, $pelanggan),
                'summary' => [
                    'unpaid_total' => (int) $tagihanBelumBayar->sum('jumlah'),
                    'unpaid_count' => $tagihanBelumBayar->count(),
                    'nearest_due_date' => $tagihanBelumBayar->whereNotNull('jatuh_tempo')->sortBy('jatuh_tempo')->first()?->jatuh_tempo?->toDateString(),
                ],
                'recent_bills' => $tagihanBelumBayar->take(5)->map(fn (Pembayaran $payment) => $this->paymentData($payment))->values(),
                'recent_complaints' => $pengaduanTerbaru->map(fn (Gangguan $complaint) => $this->complaintData($complaint))->values(),
            ],
        ]);
    }

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();
        $pelanggan = $this->findPelanggan($user);
        $customer = $pelanggan ? $this->customerData($user, $pelanggan) : null;
        $userData = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'status' => $user->status,
            'no_hp' => $user->no_hp,
            'alamat' => $user->alamat,
            'foto_profil' => $user->foto_profil ? asset('storage/'.$user->foto_profil) : null,
        ];

        return response()->json([
            'user' => $userData,
            'customer' => $customer,
            'pelanggan' => $customer,
            'data' => [
                ...($customer ?? []),
                'user' => $userData,
                'customer' => $customer,
                'pelanggan' => $customer,
            ],
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $pelanggan = $this->findPelanggan($user);
        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'email'       => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'no_hp'       => ['nullable', 'string', 'max:20'],
            'alamat'      => ['nullable', 'string', 'max:500'],
            'foto_profil' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'no_hp' => $validated['no_hp'] ?? null,
            'alamat' => $validated['alamat'] ?? null,
        ]);

        $fotoPath = $user->foto_profil;
        if ($request->hasFile('foto_profil')) {
            $fotoPath = $request->file('foto_profil')->store('foto_profil', 'public');
            if ($user->foto_profil && Storage::disk('public')->exists($user->foto_profil)) {
                Storage::disk('public')->delete($user->foto_profil);
            }
            $user->update(['foto_profil' => $fotoPath]);
        }

        if ($pelanggan) {
            $pelanggan->update([
                'user_id' => $pelanggan->user_id ?: $user->id,
                'nama' => $user->name,
                'email' => $user->email,
                'no_hp' => $validated['no_hp'] ?? null,
                'alamat' => $validated['alamat'] ?? null,
                'foto_profil' => $fotoPath,
            ]);
        }

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'status' => $user->status,
                    'no_hp' => $user->no_hp,
                    'alamat' => $user->alamat,
                    'foto_profil' => $user->foto_profil ? asset('storage/' . $user->foto_profil) : null,
                ],
                'customer' => $pelanggan ? $this->customerData($user, $pelanggan->fresh('paketWifi')) : null,
            ],
        ]);
    }

    public function bills(Request $request): JsonResponse
    {
        $pelanggan = $this->findPelanggan($request->user());
        if (! $pelanggan) {
            return response()->json(['message' => 'Data pelanggan belum terhubung ke akun ini.'], 404);
        }

        $payments = $pelanggan->pembayarans()->latest()->paginate(15);
        $bills = $payments->getCollection()
            ->map(fn (Pembayaran $payment) => $this->paymentData($payment))
            ->values();
        $meta = [
            'current_page' => $payments->currentPage(),
            'last_page' => $payments->lastPage(),
            'per_page' => $payments->perPage(),
            'total' => $payments->total(),
        ];

        return response()->json([
            'success' => true,
            'data' => $bills,
            'bills' => $bills,
            'tagihan' => $bills,
            'meta' => $meta,
            'pagination' => $meta,
        ]);
    }

    public function submitPayment(Request $request, int $payment): JsonResponse
    {
        $pelanggan = $this->findPelanggan($request->user());
        if (! $pelanggan) {
            return response()->json(['message' => 'Data pelanggan belum terhubung ke akun ini.'], 404);
        }

        $validated = $request->validate([
            'tanggal_bayar' => ['required', 'date'],
            'metode_pembayaran' => ['required', 'string', 'max:50'],
            'bukti_bayar' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $tagihan = $pelanggan->pembayarans()
            ->whereKey($payment)
            ->where('status', 'belum_bayar')
            ->firstOrFail();

        $path = $request->file('bukti_bayar')->store('bukti-pembayaran', 'public');
        $tagihan->update([
            'total_bayar' => $tagihan->jumlah,
            'status' => 'menunggu_verifikasi',
            'metode_pembayaran' => $validated['metode_pembayaran'],
            'bukti_bayar' => $path,
            'catatan' => $validated['catatan'] ?? null,
            'tanggal_bayar' => $validated['tanggal_bayar'],
            'dibayar_at' => now(),
        ]);

        return response()->json([
            'message' => 'Konfirmasi pembayaran berhasil dikirim.',
            'data' => $this->paymentData($tagihan->fresh()),
        ], 202);
    }

    private function findPelanggan(User $user): ?Pelanggan
    {
        return $user->pelanggan()->with('paketWifi')->first();
    }

    private function customerData(User $user, Pelanggan $pelanggan): array
    {
        return [
            'id' => $pelanggan->id,
            'customer_id' => $pelanggan->id,
            'pelanggan_id' => $pelanggan->id,
            'kode' => $pelanggan->kode,
            'name' => $pelanggan->nama ?: $user->name,
            'nama' => $pelanggan->nama ?: $user->name,
            'email' => $pelanggan->email ?: $user->email,
            'no_hp' => $pelanggan->no_hp ?: $user->no_hp,
            'phone' => $pelanggan->no_hp ?: $user->no_hp,
            'alamat' => $pelanggan->alamat ?: $user->alamat,
            'status' => $pelanggan->status,
            'paket' => $pelanggan->paketWifi ? [
                'id' => $pelanggan->paketWifi->id,
                'nama' => $pelanggan->paketWifi->nama,
                'harga' => (int) round((float) $pelanggan->paketWifi->harga),
            ] : null,
            'tagihan_jatuh_tempo' => $pelanggan->tagihan_jatuh_tempo,
            'foto_rumah' => $pelanggan->foto_rumah ? asset('storage/' . $pelanggan->foto_rumah) : null,
            'foto_profil' => $pelanggan->foto_profil ? asset('storage/' . $pelanggan->foto_profil) : null,
        ];
    }

    private function paymentData(Pembayaran $payment): array
    {
        return [
            'id' => $payment->id,
            'payment_id' => $payment->id,
            'pelanggan_id' => $payment->pelanggan_id,
            'customer_id' => $payment->pelanggan_id,
            'periode' => $payment->periode,
            'period' => $payment->periode,
            'jumlah' => $payment->jumlah,
            'amount' => (int) $payment->jumlah,
            'total_bayar' => $payment->total_bayar ?? $payment->jumlah,
            'status' => $payment->status,
            'jatuh_tempo' => $payment->jatuh_tempo?->toDateString(),
            'due_date' => $payment->jatuh_tempo?->toDateString(),
            'metode_pembayaran' => $payment->metode_pembayaran,
            'tanggal_bayar' => $payment->tanggal_bayar?->toDateString(),
            'dibayar_at' => $payment->dibayar_at?->toIso8601String(),
            'bukti_bayar' => $payment->bukti_bayar ? asset('storage/' . $payment->bukti_bayar) : null,
            'catatan' => $payment->catatan,
        ];
    }

    private function complaintData(Gangguan $complaint): array
    {
        return [
            'id' => $complaint->id,
            'no_tiket' => $complaint->no_tiket,
            'keluhan' => $complaint->keluhan,
            'status' => $complaint->status,
            'tanggal_lapor' => $complaint->tanggal_lapor?->toIso8601String(),
        ];
    }
}