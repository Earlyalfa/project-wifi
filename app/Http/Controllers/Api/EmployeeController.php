<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Gangguan;
use App\Models\Kunjungan;
use App\Models\Notification;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pengaduan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class EmployeeController extends Controller
{
    public function dashboard(): JsonResponse
    {
        $today = today();
        $unpaidPayments = Pembayaran::with('pelanggan')
            ->where('status', 'belum_bayar')
            ->latest()
            ->take(5)
            ->get();
        $recentIssues = Gangguan::with('pelanggan')
            ->latest('tanggal_lapor')
            ->take(5)
            ->get();
        $recentComplaints = Pengaduan::with(['user.pelanggan', 'gangguan'])
            ->latest()
            ->take(5)
            ->get()
            ->map(fn (Pengaduan $complaint) => $this->complaintData($complaint))
            ->values();

        $summary = [
            'customers' => Pelanggan::count(),
            'unpaid_bills' => Pembayaran::where('status', 'belum_bayar')->count(),
            'open_complaints' => Pengaduan::whereIn('status', ['Menunggu', 'Diproses'])->count(),
            'payments_today' => Pembayaran::where('status', 'lunas')
                ->whereDate('dibayar_at', $today)
                ->count(),
            'waiting_issues_today' => Gangguan::whereDate('tanggal_lapor', $today)
                ->where('status', 'menunggu')
                ->count(),
            'waiting_complaints_today' => Pengaduan::whereDate('created_at', $today)
                ->whereIn('status', ['Menunggu', 'menunggu'])
                ->count(),
            'visits_today' => Kunjungan::whereDate('waktu_kunjungan', $today)->count(),
        ];
        $recentBills = $unpaidPayments->map(
            fn (Pembayaran $payment) => $this->paymentData($payment)
        )->values();
        $recentIssues = $recentIssues->map(
            fn (Gangguan $issue) => $this->issueData($issue)
        )->values();
        $data = [
            'summary' => $summary,
            'recent_unpaid_bills' => $recentBills,
            'recent_issues' => $recentIssues,
            'gangguan_terbaru' => $recentIssues,
            'recent_complaints' => $recentComplaints,
            'pengaduan_terbaru' => $recentComplaints,
        ];

        return response()->json([
            'success' => true,
            ...$data,
            'data' => $data,
        ]);
    }

    public function issues(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:menunggu,diproses,selesai'],
        ]);

        $issues = Gangguan::with(['pelanggan', 'pengaduan'])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('no_tiket', 'like', "%{$search}%")
                        ->orWhere('keluhan', 'like', "%{$search}%")
                        ->orWhereHas('pelanggan', function ($query) use ($search) {
                            $query->where('nama', 'like', "%{$search}%")
                                ->orWhere('alamat', 'like', "%{$search}%");
                        });
                });
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest('tanggal_lapor')
            ->paginate(15);

        $data = $issues->getCollection()->map(
                fn (Gangguan $issue) => $this->issueData($issue)
            )->values();
        $meta = $this->paginationData($issues);

        return response()->json([
            'success' => true,
            'data' => $data,
            'issues' => $data,
            'gangguan' => $data,
            'items' => $data,
            'meta' => $meta,
            'pagination' => $meta,
        ]);
    }

    public function complaints(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:Menunggu,Diproses,Selesai,menunggu,diproses,selesai'],
            'jenis' => ['nullable', 'string', 'max:255'],
        ]);
        $status = isset($filters['status']) ? ucfirst(strtolower($filters['status'])) : null;

        $complaints = Pengaduan::with(['user.pelanggan', 'gangguan'])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('judul_keluhan', 'like', "%{$search}%")
                        ->orWhere('deskripsi', 'like', "%{$search}%")
                        ->orWhere('jenis_gangguan', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($query) => $query
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->when($status, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['jenis'] ?? null, fn ($query, $jenis) => $query->where('jenis_gangguan', $jenis))
            ->latest()
            ->paginate(15);
        $data = $complaints->getCollection()
            ->map(fn (Pengaduan $complaint) => $this->complaintData($complaint))
            ->values();
        $meta = $this->paginationData($complaints);

        return response()->json([
            'success' => true,
            'data' => $data,
            'complaints' => $data,
            'pengaduan' => $data,
            'items' => $data,
            'meta' => $meta,
            'pagination' => $meta,
        ]);
    }

    public function showComplaint(int $complaint): JsonResponse
    {
        $data = $this->complaintData(
            Pengaduan::with(['user.pelanggan', 'gangguan'])->findOrFail($complaint)
        );

        return response()->json([
            'success' => true,
            ...$data,
            'complaint' => $data,
            'pengaduan' => $data,
            'data' => $data,
        ]);
    }

    public function updateComplaintStatus(Request $request, int $complaint): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:Menunggu,Diproses,Selesai,menunggu,diproses,selesai'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ]);
        $status = ucfirst(strtolower($validated['status']));
        $record = Pengaduan::with(['user.pelanggan', 'gangguan'])->findOrFail($complaint);
        $record->update([
            'status' => $status,
            'keterangan' => $validated['keterangan'] ?? $record->keterangan,
        ]);

        Gangguan::where('pengaduan_id', $record->id)->update([
            'status' => strtolower($status),
        ]);

        $data = $this->complaintData($record->fresh(['user.pelanggan', 'gangguan']));

        return response()->json([
            'success' => true,
            'message' => 'Status pengaduan berhasil diperbarui.',
            'data' => $data,
            'complaint' => $data,
            'pengaduan' => $data,
        ]);
    }

    public function showIssue(int $issue): JsonResponse
    {
        $record = Gangguan::with(['pelanggan', 'pengaduan'])->findOrFail($issue);

        $data = $this->issueData($record);

        return response()->json([
            'success' => true,
            ...$data,
            'issue' => $data,
            'gangguan' => $data,
            'data' => $data,
        ]);
    }

    public function updateIssueStatus(Request $request, int $issue): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:menunggu,diproses,selesai'],
        ]);

        $record = Gangguan::with(['pelanggan', 'pengaduan'])->findOrFail($issue);
        $record->update(['status' => $validated['status']]);

        if ($record->pengaduan_id) {
            Pengaduan::whereKey($record->pengaduan_id)->update([
                'status' => ucfirst($validated['status']),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Status gangguan berhasil diperbarui.',
            'data' => $this->issueData($record->fresh(['pelanggan', 'pengaduan'])),
        ]);
    }

    public function customers(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'paket' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:aktif,nonaktif'],
        ]);

        $customers = Pelanggan::query()
            ->when(
                ! $request->user()->isAdmin(),
                fn ($query) => $query->whereHas('user', fn ($query) => $query->where('role', 'pelanggan'))
            )
            ->with(['user', 'paketWifi'])
            ->with(['pembayarans' => fn ($query) => $query->latest()->limit(1)])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('nama', 'like', "%{$search}%")
                        ->orWhere('kode', 'like', "%{$search}%")
                        ->orWhere('alamat', 'like', "%{$search}%");
                });
            })
            ->when($filters['paket'] ?? null, fn ($query, $paket) => $query->where('paket', $paket))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate(15);

        $data = $customers->getCollection()
            ->map(fn (Pelanggan $customer) => $this->customerData($customer))
            ->values();
        $meta = $this->paginationData($customers);

        return response()->json([
            'success' => true,
            'data' => $data,
            'customers' => $data,
            'items' => $data,
            'meta' => $meta,
            'pagination' => $meta,
        ]);
    }

    public function showCustomer(Request $request, string $customer): JsonResponse
    {
        $record = Pelanggan::query()
            ->when(
                ! $request->user()->isAdmin(),
                fn ($query) => $query->whereHas('user', fn ($query) => $query->where('role', 'pelanggan'))
            )
            ->where(function ($query) use ($customer) {
                if (ctype_digit($customer)) {
                    $query->whereKey((int) $customer);
                } else {
                    $query->whereRaw('UPPER(TRIM(kode)) = ?', [strtoupper(trim($customer))]);
                }
            })
            ->with([
                'user',
                'paketWifi',
                'pembayarans' => fn ($query) => $query->latest()->take(10),
                'kunjungans' => fn ($query) => $query->with('pegawai')->latest('waktu_kunjungan')->take(10),
            ])
            ->firstOrFail();

        $data = [
            'customer' => $this->customerData($record),
            'recent_bills' => $record->pembayarans->map(
                fn (Pembayaran $payment) => $this->paymentData($payment)
            )->values(),
            'recent_visits' => $record->kunjungans->map(
                fn (Kunjungan $visit) => $this->visitData($visit)
            )->values(),
        ];

        return response()->json([
            'success' => true,
            ...$data,
            'data' => [
                ...$data,
            ],
        ]);
    }

    public function payments(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:belum_bayar,menunggu_penagihan,menunggu_verifikasi,lunas,ditolak'],
            'periode' => ['nullable', 'string', 'max:100'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $payments = Pembayaran::with('pelanggan')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['periode'] ?? null, fn ($query, $periode) => $query->where('periode', 'like', "%{$periode}%"))
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->whereHas('pelanggan', function ($query) use ($search) {
                    $query->where('nama', 'like', "%{$search}%")
                        ->orWhere('kode', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15);

        return response()->json([
            'data' => $payments->getCollection()->map(
                fn (Pembayaran $payment) => $this->paymentData($payment)
            )->values(),
            'meta' => $this->paginationData($payments),
        ]);
    }

    public function showPayment(int $payment): JsonResponse
    {
        $record = Pembayaran::with('pelanggan')->findOrFail($payment);

        return response()->json(['data' => $this->paymentData($record)]);
    }

    public function confirmCashPayment(Request $request, int $payment): JsonResponse
    {
        $validated = $request->validate([
            'nominal_diterima' => ['required', 'numeric', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $record = DB::transaction(function () use ($request, $payment, $validated) {
            $record = Pembayaran::with('pelanggan')
                ->lockForUpdate()
                ->findOrFail($payment);

            if (! in_array($record->status, ['belum_bayar', 'menunggu_verifikasi'], true)) {
                return null;
            }

            if ((float) $validated['nominal_diterima'] < (float) $record->jumlah) {
                return false;
            }

            $record->update([
                'status' => 'lunas',
                'metode_pembayaran' => 'Tunai',
                'tanggal_bayar' => today(),
                'dibayar_at' => now(),
                'diterima_oleh' => $request->user()->name,
                'diterima_oleh_id' => $request->user()->id,
                'catatan' => $validated['catatan']
                    ? ($record->catatan
                        ? $record->catatan.' | '.$validated['catatan']
                        : $validated['catatan'])
                    : $record->catatan,
            ]);

            Kunjungan::create([
                'pelanggan_id' => $record->pelanggan_id,
                'pegawai_id' => $request->user()->id,
                'status' => 'tagihan_dibayar',
                'catatan' => 'Pembayaran tunai dikonfirmasi melalui mobile. Nominal diterima: Rp '
                    .number_format((float) $validated['nominal_diterima'], 0, ',', '.')
                    .(filled($validated['catatan']) ? ' - '.$validated['catatan'] : ''),
                'waktu_kunjungan' => now(),
            ]);

            return $record->fresh('pelanggan');
        });

        if ($record === null) {
            return response()->json([
                'message' => 'Tagihan tidak ditemukan atau statusnya sudah tidak valid untuk konfirmasi tunai.',
            ], 409);
        }

        if ($record === false) {
            return response()->json([
                'message' => 'Nominal yang diterima kurang dari jumlah tagihan.',
                'errors' => [
                    'nominal_diterima' => ['Nominal yang diterima harus minimal sebesar jumlah tagihan.'],
                ],
            ], 422);
        }

        $record->loadMissing('pelanggan.user');
        $customerName = $record->pelanggan?->nama ?? 'Pelanggan';
        $formattedAmount = number_format((float) $record->jumlah, 0, ',', '.');

        foreach (User::query()->where('role', 'admin')->get() as $admin) {
            Notification::create([
                'user_id' => $admin->id,
                'type' => 'pembayaran',
                'icon' => 'credit-card',
                'color' => 'emerald',
                'message' => 'Pembayaran tunai dikonfirmasi: '.$customerName.' - Rp '.$formattedAmount,
                'url' => route('admin.pembayaran.show', $record),
            ]);
        }

        if ($record->pelanggan?->user_id) {
            Notification::create([
                'user_id' => $record->pelanggan->user_id,
                'type' => 'pembayaran',
                'icon' => 'check-circle',
                'color' => 'emerald',
                'message' => 'Pembayaran tunai periode '.$record->periode.' telah dikonfirmasi. Status tagihan: LUNAS.',
                'url' => route('pelanggan.pembayaran'),
            ]);
        }

        $data = $this->paymentData($record);

        return response()->json([
            'success' => true,
            'message' => 'Pembayaran tunai berhasil dikonfirmasi.',
            'data' => $data,
            'payment' => $data,
            'tagihan' => $data,
        ]);
    }

    public function visits(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:tagihan_dibayar,belum_bayar'],
            'search' => ['nullable', 'string', 'max:255'],
            'tanggal_awal' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_awal'],
            'pegawai_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $visits = Kunjungan::with(['pelanggan', 'pegawai'])
            ->when(! $request->user()->isAdmin(), fn ($query) => $query->where('pegawai_id', $request->user()->id))
            ->when($request->user()->isAdmin() && isset($filters['pegawai_id']), fn ($query) => $query->where('pegawai_id', $filters['pegawai_id']))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['tanggal_awal'] ?? null, fn ($query, $date) => $query->whereDate('waktu_kunjungan', '>=', $date))
            ->when($filters['tanggal_akhir'] ?? null, fn ($query, $date) => $query->whereDate('waktu_kunjungan', '<=', $date))
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('catatan', 'like', "%{$search}%")
                        ->orWhereHas('pelanggan', function ($query) use ($search) {
                            $query->where('nama', 'like', "%{$search}%")
                                ->orWhere('kode', 'like', "%{$search}%");
                        });
                });
            })
            ->latest('waktu_kunjungan')
            ->paginate(15);

        return response()->json([
            'data' => $visits->getCollection()->map(
                fn (Kunjungan $visit) => $this->visitData($visit)
            )->values(),
            'meta' => $this->paginationData($visits),
        ]);
    }

    public function showVisit(Request $request, int $visit): JsonResponse
    {
        $query = Kunjungan::with(['pelanggan', 'pegawai']);
        if (! $request->user()->isAdmin()) {
            $query->where('pegawai_id', $request->user()->id);
        }

        $record = $query->findOrFail($visit);

        return response()->json(['data' => $this->visitData($record)]);
    }

    public function profile(Request $request): JsonResponse
    {
        return response()->json(['data' => ['user' => $this->userData($request)]]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'foto_profil' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'no_hp' => $validated['no_hp'] ?? null,
            'alamat' => $validated['alamat'] ?? null,
        ]);

        if ($request->hasFile('foto_profil')) {
            $oldPhoto = $user->foto_profil;
            $newPhoto = $request->file('foto_profil')->store('foto_profil_pegawai', 'public');
            $user->update(['foto_profil' => $newPhoto]);

            if ($oldPhoto && Storage::disk('public')->exists($oldPhoto)) {
                Storage::disk('public')->delete($oldPhoto);
            }
        }

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            'data' => ['user' => $this->userData($request)],
        ]);
    }

    public function notifications(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $notifications = Notification::where('user_id', $userId)->latest()->paginate(15);

        return response()->json([
            'data' => $notifications->getCollection()->map(fn (Notification $notification) => [
                'id' => $notification->id,
                'type' => $notification->type,
                'icon' => $notification->icon,
                'color' => $notification->color,
                'message' => $notification->message,
                'url' => $notification->url,
                'is_read' => $notification->is_read,
                'created_at' => $notification->created_at?->toIso8601String(),
            ])->values(),
            'meta' => $this->paginationData($notifications),
            'unread_count' => Notification::where('user_id', $userId)->where('is_read', false)->count(),
        ]);
    }

    public function markNotificationRead(Request $request, int $notification): JsonResponse
    {
        $record = Notification::where('user_id', $request->user()->id)->findOrFail($notification);
        $record->update(['is_read' => true]);

        return response()->json(['message' => 'Notifikasi ditandai sudah dibaca.']);
    }

    public function markAllNotificationsRead(Request $request): JsonResponse
    {
        Notification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json(['message' => 'Semua notifikasi ditandai sudah dibaca.']);
    }

    private function issueData(Gangguan $issue): array
    {
        return [
            'id' => $issue->id,
            'issue_id' => $issue->id,
            'gangguan_id' => $issue->id,
            'no_tiket' => $issue->no_tiket,
            'ticket_number' => $issue->no_tiket,
            'keluhan' => $issue->keluhan,
            'description' => $issue->keluhan,
            'tanggal_lapor' => $issue->tanggal_lapor?->toIso8601String(),
            'reported_at' => $issue->tanggal_lapor?->toIso8601String(),
            'status' => $issue->status,
            'pelanggan' => $issue->pelanggan ? [
                'id' => $issue->pelanggan->id,
                'kode' => $issue->pelanggan->kode,
                'nama' => $issue->pelanggan->nama,
                'name' => $issue->pelanggan->nama,
                'no_hp' => $issue->pelanggan->no_hp,
            ] : null,
            'pengaduan' => $issue->pengaduan ? [
                'id' => $issue->pengaduan->id,
                'jenis_gangguan' => $issue->pengaduan->jenis_gangguan,
                'judul_keluhan' => $issue->pengaduan->judul_keluhan,
                'deskripsi' => $issue->pengaduan->deskripsi,
                'foto' => $issue->pengaduan->foto
                    ? asset('storage/'.$issue->pengaduan->foto)
                    : null,
            ] : null,
        ];
    }

    private function complaintData(Pengaduan $complaint): array
    {
        $customer = $complaint->user?->pelanggan;

        return [
            'id' => $complaint->id,
            'complaint_id' => $complaint->id,
            'pengaduan_id' => $complaint->id,
            'jenis_gangguan' => $complaint->jenis_gangguan,
            'jenis' => $complaint->jenis_gangguan,
            'judul_keluhan' => $complaint->judul_keluhan,
            'judul' => $complaint->judul_keluhan,
            'deskripsi' => $complaint->deskripsi,
            'description' => $complaint->deskripsi,
            'foto' => $complaint->foto ? asset('storage/'.$complaint->foto) : null,
            'status' => $complaint->status,
            'keterangan' => $complaint->keterangan,
            'created_at' => $complaint->created_at?->toIso8601String(),
            'user_id' => $complaint->user_id,
            'user' => $complaint->user ? [
                'id' => $complaint->user->id,
                'name' => $complaint->user->name,
                'nama' => $complaint->user->name,
                'email' => $complaint->user->email,
            ] : null,
            'pelanggan' => $customer ? [
                'id' => $customer->id,
                'kode' => $customer->kode,
                'nama' => $customer->nama,
                'name' => $customer->nama,
                'no_hp' => $customer->no_hp,
            ] : null,
            'gangguan' => $complaint->gangguan ? $this->issueData(
                $complaint->gangguan->load('pelanggan')
            ) : null,
        ];
    }

    private function customerData(Pelanggan $customer): array
    {
        $lastPayment = $customer->pembayarans->first();

        return [
            'id' => $customer->id,
            'customer_id' => $customer->id,
            'pelanggan_id' => $customer->id,
            'kode' => $customer->kode,
            'nama' => $customer->nama,
            'name' => $customer->nama,
            'email' => $customer->email ?: $customer->user?->email,
            'no_hp' => $customer->no_hp,
            'alamat' => $customer->alamat,
            'paket' => $customer->paket,
            'status' => $customer->status,
            'foto_rumah' => $customer->foto_rumah ? asset('storage/'.$customer->foto_rumah) : null,
            'user' => $customer->user ? [
                'id' => $customer->user->id,
                'status' => $customer->user->status,
            ] : null,
            'pembayaran_terakhir' => $lastPayment ? $this->paymentData($lastPayment) : null,
        ];
    }

    private function paymentData(Pembayaran $payment): array
    {
        return [
            'id' => $payment->id,
            'periode' => $payment->periode,
            'jumlah' => (int) $payment->jumlah,
            'total_bayar' => $payment->total_bayar,
            'status' => $payment->status,
            'jatuh_tempo' => $payment->jatuh_tempo?->toDateString(),
            'metode_pembayaran' => $payment->metode_pembayaran,
            'bukti_bayar' => $payment->bukti_bayar ? asset('storage/'.$payment->bukti_bayar) : null,
            'catatan' => $payment->catatan,
            'tanggal_bayar' => $payment->tanggal_bayar?->toDateString(),
            'dibayar_at' => $payment->dibayar_at?->toIso8601String(),
            'diterima_oleh' => $payment->diterima_oleh,
            'diterima_oleh_id' => $payment->diterima_oleh_id,
            'pelanggan' => $payment->pelanggan ? [
                'id' => $payment->pelanggan->id,
                'kode' => $payment->pelanggan->kode,
                'nama' => $payment->pelanggan->nama,
            ] : null,
        ];
    }

    private function visitData(Kunjungan $visit): array
    {
        return [
            'id' => $visit->id,
            'status' => $visit->status,
            'catatan' => $visit->catatan,
            'waktu_kunjungan' => $visit->waktu_kunjungan?->toIso8601String(),
            'pelanggan' => $visit->pelanggan ? [
                'id' => $visit->pelanggan->id,
                'kode' => $visit->pelanggan->kode,
                'nama' => $visit->pelanggan->nama,
            ] : null,
            'pegawai' => $visit->pegawai ? [
                'id' => $visit->pegawai->id,
                'name' => $visit->pegawai->name,
            ] : null,
        ];
    }

    private function userData(Request $request): array
    {
        $user = $request->user();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'status' => $user->status,
            'no_hp' => $user->no_hp,
            'alamat' => $user->alamat,
            'foto_profil' => $user->foto_profil ? asset('storage/'.$user->foto_profil) : null,
        ];
    }

    private function paginationData($paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ];
    }
}
