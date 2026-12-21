<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Gangguan;
use App\Models\Notification;
use App\Models\Paket;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pengaduan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;

class AdminController extends Controller
{
    public function dashboard(): JsonResponse
    {
        $today = today();
        $monthStart = $today->copy()->startOfMonth();
        $monthEnd = $today->copy()->endOfMonth();

        return response()->json([
            'data' => [
                'summary' => [
                    'total_users' => User::count(),
                    'active_employees' => User::where('role', 'pegawai')->where('status', 'aktif')->count(),
                    'wifi_packages' => Paket::count(),
                    'unpaid_bills' => Pembayaran::where('status', 'belum_bayar')->count(),
                    'income_this_month' => (int) Pembayaran::where('status', 'lunas')
                        ->whereBetween('dibayar_at', [$monthStart, $monthEnd])
                        ->sum('jumlah'),
                    'open_complaints' => Pengaduan::whereIn('status', ['Menunggu', 'Diproses'])->count(),
                ],
                'monthly_income' => $this->monthlyIncome(),
                'recent_users' => User::latest()->take(10)->get()->map(
                    fn (User $user) => $this->userData($user)
                )->values(),
                'pending_payments' => Pembayaran::with('pelanggan')
                    ->where('status', 'menunggu_verifikasi')
                    ->latest()
                    ->take(5)
                    ->get()
                    ->map(fn (Pembayaran $payment) => $this->paymentData($payment))
                    ->values(),
            ],
        ]);
    }

    public function users(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', 'in:admin,pegawai,pelanggan'],
            'status' => ['nullable', 'in:aktif,nonaktif'],
        ]);

        $users = User::query()
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($filters['role'] ?? null, fn (Builder $query, string $role) => $query->where('role', $role))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->latest()
            ->paginate(15);

        $data = $users->getCollection()
            ->map(fn (User $user) => $this->userData($user))
            ->values();
        $meta = $this->paginationData($users);

        return response()->json([
            'success' => true,
            'data' => $data,
            'users' => $data,
            'items' => $data,
            'meta' => $meta,
            'pagination' => $meta,
        ]);
    }

    public function employees(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:aktif,nonaktif'],
        ]);

        $employees = User::query()
            ->where('role', 'pegawai')
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->latest()
            ->paginate(15);

        $data = $employees->getCollection()
            ->map(fn (User $employee) => $this->userData($employee))
            ->values();
        $meta = $this->paginationData($employees);

        return response()->json([
            'success' => true,
            'data' => $data,
            'customers' => $data,
            'pelanggan' => $data,
            'employees' => $data,
            'pegawai' => $data,
            'items' => $data,
            'meta' => $meta,
            'pagination' => $meta,
        ]);
    }

    public function showUser(int $user): JsonResponse
    {
        $record = User::with(['pelanggan.paketWifi', 'pelanggan.pembayarans' => fn ($query) => $query->latest()->limit(5)])
            ->findOrFail($user);
        $userData = $this->userData($record);

        return response()->json([
            ...$userData,
            'user' => $userData,
            'data' => [
                'user' => $userData,
                'customer' => $record->pelanggan ? [
                    'id' => $record->pelanggan->id,
                    'kode' => $record->pelanggan->kode,
                    'paket' => $record->pelanggan->paket,
                    'status' => $record->pelanggan->status,
                ] : null,
                'recent_bills' => $record->pelanggan?->pembayarans
                    ->map(fn (Pembayaran $payment) => $this->paymentData($payment))
                    ->values() ?? collect(),
            ],
        ]);
    }

    public function storeUser(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Rules\Password::defaults()],
            'role' => ['required', 'in:admin,pegawai,pelanggan'],
            'status' => ['required', 'in:aktif,nonaktif'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'paket_id' => ['nullable', 'exists:pakets,id'],
            'tagihan_jatuh_tempo' => ['nullable', 'integer', 'between:1,31'],
        ]);

        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => $validated['role'],
                'status' => $validated['status'],
                'no_hp' => $validated['no_hp'] ?? null,
                'alamat' => $validated['alamat'] ?? null,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();

            if ($validated['role'] === 'pelanggan') {
                $package = isset($validated['paket_id'])
                    ? Paket::findOrFail($validated['paket_id'])
                    : null;
                Pelanggan::create([
                    'user_id' => $user->id,
                    'paket_id' => $package?->id,
                    'kode' => $this->generateCustomerCode(),
                    'nama' => $user->name,
                    'email' => $user->email,
                    'paket' => $package?->nama,
                    'tagihan_jatuh_tempo' => $validated['tagihan_jatuh_tempo'] ?? null,
                    'alamat' => $user->alamat,
                    'no_hp' => $user->no_hp,
                    'status' => $user->status,
                ]);
            }

            return $user;
        });

        $userData = $this->userData($user);

        return response()->json([
            'message' => 'Pengguna berhasil ditambahkan.',
            ...$userData,
            'user' => $userData,
            'data' => ['user' => $userData],
        ], 201);
    }

    public function updateUser(Request $request, int $user): JsonResponse
    {
        $record = User::findOrFail($user);
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', 'unique:users,email,'.$record->id],
            'password' => ['sometimes', 'required', Rules\Password::defaults()],
            'role' => ['sometimes', 'required', 'in:admin,pegawai,pelanggan'],
            'status' => ['sometimes', 'required', 'in:aktif,nonaktif'],
            'no_hp' => ['sometimes', 'nullable', 'string', 'max:20'],
            'alamat' => ['sometimes', 'nullable', 'string', 'max:500'],
        ]);

        if (isset($validated['role']) && $record->is($request->user())) {
            return response()->json(['message' => 'Tidak dapat mengubah role sendiri.'], 422);
        }

        $record = DB::transaction(function () use ($record, $validated) {
            $record->update($validated);
            $this->syncCustomerRecord($record->fresh());

            return $record->fresh();
        });
        $userData = $this->userData($record);

        return response()->json([
            'message' => 'Data pengguna berhasil diperbarui.',
            ...$userData,
            'user' => $userData,
            'data' => ['user' => $userData],
        ]);
    }

    public function updateUserRole(Request $request, int $user): JsonResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'in:admin,pegawai,pelanggan'],
        ]);
        $record = User::findOrFail($user);

        if ($record->is($request->user())) {
            return response()->json(['message' => 'Tidak dapat mengubah role sendiri.'], 422);
        }

        $record = DB::transaction(function () use ($record, $validated) {
            $record->update(['role' => $validated['role']]);
            $this->syncCustomerRecord($record->fresh());

            return $record->fresh();
        });
        $userData = $this->userData($record);

        return response()->json([
            'message' => 'Role pengguna berhasil diperbarui.',
            ...$userData,
            'user' => $userData,
            'data' => ['user' => $userData],
        ]);
    }

    public function updateUserStatus(Request $request, int $user): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:aktif,nonaktif'],
        ]);
        $record = User::findOrFail($user);
        $record->update(['status' => $validated['status']]);

        if ($record->pelanggan) {
            $record->pelanggan->update(['status' => $validated['status']]);
        }

        $userData = $this->userData($record->fresh());

        return response()->json([
            'message' => 'Status pengguna berhasil diperbarui.',
            ...$userData,
            'user' => $userData,
            'data' => ['user' => $userData],
        ]);
    }

    public function destroyUser(Request $request, int $user): JsonResponse
    {
        $record = User::findOrFail($user);

        if ($record->is($request->user())) {
            return response()->json(['message' => 'Akun admin yang sedang digunakan tidak dapat dihapus.'], 422);
        }

        $deleted = DB::transaction(function () use ($record) {
            $record = User::query()->lockForUpdate()->findOrFail($record->id);
            $hasRelatedData = Pelanggan::where(function (Builder $query) use ($record) {
                $query->where('user_id', $record->id)
                    ->orWhere('nama', $record->name);
            })->exists()
                || Pengaduan::where('user_id', $record->id)->exists()
                || DB::table('kunjungans')->where('pegawai_id', $record->id)->exists()
                || Pembayaran::where('diterima_oleh_id', $record->id)->exists()
                || Notification::where('user_id', $record->id)->exists();

            if ($hasRelatedData) {
                $record->update(['status' => 'nonaktif']);

                return false;
            }

            $record->delete();

            return true;
        });

        return response()->json([
            'message' => $deleted
                ? 'Pengguna berhasil dihapus.'
                : 'Pengguna memiliki riwayat terkait sehingga akunnya dinonaktifkan, bukan dihapus.',
            'data' => ['deleted' => $deleted],
        ]);
    }

    public function customers(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:aktif,nonaktif'],
        ]);

        $customers = Pelanggan::with(['user', 'paketWifi'])
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('nama', 'like', "%{$search}%")
                        ->orWhere('kode', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('alamat', 'like', "%{$search}%");
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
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
            'pelanggan' => $data,
            'items' => $data,
            'meta' => $meta,
            'pagination' => $meta,
        ]);
    }

    public function showCustomer(string $customer): JsonResponse
    {
        $record = Pelanggan::query()
            ->where(function ($query) use ($customer) {
                if (ctype_digit($customer)) {
                    $query->whereKey((int) $customer);
                } else {
                    $query->whereRaw('UPPER(TRIM(kode)) = ?', [strtoupper(trim($customer))]);
                }
            })
            ->with(['user', 'paketWifi', 'pembayarans' => fn ($query) => $query->latest()->limit(5)])
            ->firstOrFail();

        $data = [
            'customer' => $this->customerData($record),
            'recent_bills' => $record->pembayarans
                ->map(fn (Pembayaran $payment) => $this->paymentData($payment))
                ->values(),
        ];

        return response()->json([
            'success' => true,
            ...$data,
            'data' => [
                ...$data,
            ],
        ]);
    }

    public function storeCustomer(Request $request): JsonResponse
    {
        $this->normalizeCustomerPayload($request);
        $validated = $request->validate($this->customerRules($request));

        $customer = DB::transaction(function () use ($validated) {
            $user = isset($validated['user_id']) ? User::findOrFail($validated['user_id']) : null;
            $package = isset($validated['paket_id']) ? Paket::findOrFail($validated['paket_id']) : null;
            $customer = Pelanggan::create([
                'user_id' => $user?->id,
                'paket_id' => $package?->id,
                'kode' => $validated['kode'] ?? $this->generateCustomerCode(),
                'nama' => $validated['nama'],
                'email' => $validated['email'] ?? $user?->email,
                'paket' => $package?->nama,
                'tagihan_jatuh_tempo' => $validated['tagihan_jatuh_tempo'] ?? null,
                'alamat' => $validated['alamat'] ?? null,
                'no_hp' => $validated['no_hp'] ?? null,
                'status' => $validated['status'] ?? 'aktif',
            ]);

            if ($user) {
                $user->update([
                    'name' => $customer->nama,
                    'email' => $customer->email ?? $user->email,
                    'status' => $customer->status,
                    'no_hp' => $customer->no_hp,
                    'alamat' => $customer->alamat,
                ]);
            }

            return $customer;
        });

        $data = $this->customerData($customer->fresh(['user', 'paketWifi']));

        return response()->json([
            'message' => 'Data pelanggan berhasil ditambahkan.',
            ...$data,
            'customer' => $data,
            'data' => $data,
        ], 201);
    }

    public function updateCustomer(Request $request, int $customer): JsonResponse
    {
        $record = Pelanggan::with('user')->findOrFail($customer);
        $this->normalizeCustomerPayload($request);
        $validated = $request->validate($this->customerRules($request, $record));
        $data = array_intersect_key($validated, array_flip([
            'kode',
            'nama',
            'email',
            'paket_id',
            'tagihan_jatuh_tempo',
            'alamat',
            'no_hp',
            'status',
            'user_id',
        ]));

        DB::transaction(function () use ($record, $data, $validated) {
            if (array_key_exists('paket_id', $validated)) {
                $data['paket'] = isset($validated['paket_id'])
                    ? Paket::findOrFail($validated['paket_id'])->nama
                    : null;
            }

            $record->update($data);

            $linkedUser = $record->user_id ? User::findOrFail($record->user_id) : null;
            if ($linkedUser) {
                $linkedUser->update([
                    'name' => $record->nama,
                    'email' => $record->email ?? $linkedUser->email,
                    'status' => $record->status,
                    'no_hp' => $record->no_hp,
                    'alamat' => $record->alamat,
                ]);
            }
        });

        $data = $this->customerData($record->fresh(['user', 'paketWifi']));

        return response()->json([
            'message' => 'Data pelanggan berhasil diperbarui.',
            ...$data,
            'customer' => $data,
            'data' => $data,
        ]);
    }

    public function destroyCustomer(int $customer): JsonResponse
    {
        $record = Pelanggan::findOrFail($customer);
        $hasHistory = Pembayaran::where('pelanggan_id', $record->id)->exists()
            || Gangguan::where('pelanggan_id', $record->id)->exists()
            || DB::table('kunjungans')->where('pelanggan_id', $record->id)->exists()
            || ($record->user_id && Pengaduan::where('user_id', $record->user_id)->exists());

        if ($record->user_id || $hasHistory) {
            return response()->json([
                'message' => 'Pelanggan memiliki akun atau riwayat terkait. Nonaktifkan akunnya agar riwayat tetap tersimpan.',
            ], 409);
        }

        $record->delete();

        return response()->json(['message' => 'Data pelanggan berhasil dihapus.']);
    }

    public function payments(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:belum_bayar,menunggu_penagihan,menunggu_verifikasi,lunas,ditolak'],
            'periode' => ['nullable', 'string', 'max:100'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $payments = Pembayaran::with('pelanggan')
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['periode'] ?? null, fn (Builder $query, string $periode) => $query->where('periode', 'like', "%{$periode}%"))
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->whereHas('pelanggan', fn (Builder $query) => $query
                    ->where('nama', 'like', "%{$search}%")
                    ->orWhere('kode', 'like', "%{$search}%"));
            })
            ->latest()
            ->paginate(15);

        $data = $payments->getCollection()
            ->map(fn (Pembayaran $payment) => $this->paymentData($payment))
            ->values();
        $meta = $this->paginationData($payments);

        return response()->json([
            'success' => true,
            'data' => $data,
            'payments' => $data,
            'bills' => $data,
            'tagihan' => $data,
            'items' => $data,
            'meta' => $meta,
            'pagination' => $meta,
        ]);
    }

    public function showPayment(int $payment): JsonResponse
    {
        $record = Pembayaran::with('pelanggan')->findOrFail($payment);

        $data = $this->paymentData($record);

        return response()->json([
            'success' => true,
            ...$data,
            'payment' => $data,
            'bill' => $data,
            'tagihan' => $data,
            'data' => $data,
        ]);
    }

    public function storePayment(Request $request): JsonResponse
    {
        $validated = $request->validate($this->paymentRules());
        $payment = Pembayaran::create([
            'pelanggan_id' => $validated['pelanggan_id'],
            'periode' => $validated['periode'],
            'jumlah' => $validated['jumlah'],
            'status' => 'belum_bayar',
            'jatuh_tempo' => $validated['jatuh_tempo'] ?? null,
        ]);

        $data = $this->paymentData($payment->load('pelanggan'));

        return response()->json([
            'message' => 'Tagihan berhasil dibuat.',
            ...$data,
            'payment' => $data,
            'bill' => $data,
            'tagihan' => $data,
            'data' => $data,
        ], 201);
    }

    public function updatePayment(Request $request, int $payment): JsonResponse
    {
        $record = Pembayaran::with('pelanggan')->findOrFail($payment);
        if ($record->status !== 'belum_bayar' || $record->bukti_bayar) {
            return response()->json([
                'message' => 'Tagihan hanya dapat diubah sebelum pelanggan mengirim pembayaran.',
            ], 409);
        }

        $validated = $request->validate($this->paymentRules(true));
        $record->update($validated);

        $data = $this->paymentData($record->fresh('pelanggan'));

        return response()->json([
            'message' => 'Tagihan berhasil diperbarui.',
            ...$data,
            'payment' => $data,
            'bill' => $data,
            'tagihan' => $data,
            'data' => $data,
        ]);
    }

    public function destroyPayment(int $payment): JsonResponse
    {
        $record = Pembayaran::findOrFail($payment);
        if ($record->status !== 'belum_bayar' || $record->bukti_bayar) {
            return response()->json([
                'message' => 'Tagihan hanya dapat dihapus sebelum pelanggan mengirim pembayaran.',
            ], 409);
        }

        $record->delete();

        return response()->json(['message' => 'Tagihan berhasil dihapus.']);
    }

    public function verifyPayment(Request $request, int $payment): JsonResponse
    {
        $validated = $request->validate([
            'aksi' => ['required', 'in:setujui,tolak'],
            'catatan_verifikasi' => ['nullable', 'string', 'max:500'],
        ]);
        $record = Pembayaran::with('pelanggan')->findOrFail($payment);

        if ($record->status !== 'menunggu_verifikasi') {
            return response()->json(['message' => 'Pembayaran tidak sedang menunggu verifikasi.'], 409);
        }

        $approved = $validated['aksi'] === 'setujui';
        $verificationNote = $validated['catatan_verifikasi'] ?? ($approved ? 'Disetujui' : 'Tidak valid');
        $record->update([
            'status' => $approved ? 'lunas' : 'ditolak',
            'dibayar_at' => $approved ? now() : $record->dibayar_at,
            'catatan' => $record->catatan
                ? $record->catatan.' | '.($approved ? 'Verifikasi: ' : 'Ditolak: ').$verificationNote
                : $verificationNote,
        ]);

        if ($record->pelanggan?->user_id) {
            Notification::create([
                'user_id' => $record->pelanggan->user_id,
                'type' => 'pembayaran',
                'icon' => $approved ? 'check-circle' : 'x-circle',
                'color' => $approved ? 'emerald' : 'rose',
                'message' => $approved
                    ? 'Pembayaran periode '.$record->periode.' telah diverifikasi dan dinyatakan LUNAS oleh Admin.'
                    : 'Pembayaran periode '.$record->periode.' ditolak oleh Admin. Alasan: '.$verificationNote,
                'url' => route('pelanggan.pembayaran'),
            ]);
        }

        return response()->json([
            'message' => $approved ? 'Pembayaran disetujui.' : 'Pembayaran ditolak.',
            'data' => $this->paymentData($record->fresh('pelanggan')),
        ]);
    }

    public function complaints(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:Menunggu,Diproses,Selesai'],
            'jenis' => ['nullable', 'string', 'max:255'],
        ]);

        $complaints = Pengaduan::with('user')
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('judul_keluhan', 'like', "%{$search}%")
                        ->orWhere('deskripsi', 'like', "%{$search}%")
                        ->orWhere('jenis_gangguan', 'like', "%{$search}%")
                        ->orWhereHas('user', fn (Builder $query) => $query
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['jenis'] ?? null, fn (Builder $query, string $jenis) => $query->where('jenis_gangguan', $jenis))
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
        $record = Pengaduan::with('user')->findOrFail($complaint);

        $data = $this->complaintData($record);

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
            'status' => ['required', 'in:Menunggu,Diproses,Selesai'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ]);
        $record = Pengaduan::with('user')->findOrFail($complaint);
        $record->update([
            'status' => $validated['status'],
            'keterangan' => $validated['keterangan'] ?? $record->keterangan,
        ]);

        $statusMap = [
            'Menunggu' => 'menunggu',
            'Diproses' => 'diproses',
            'Selesai' => 'selesai',
        ];
        Gangguan::where('pengaduan_id', $record->id)->update(['status' => $statusMap[$record->status]]);

        Notification::create([
            'user_id' => $record->user_id,
            'type' => 'pengaduan',
            'icon' => match ($record->status) {
                'Selesai' => 'check-circle',
                'Diproses' => 'loader',
                default => 'clock',
            },
            'color' => match ($record->status) {
                'Selesai' => 'emerald',
                'Diproses' => 'blue',
                default => 'amber',
            },
            'message' => 'Status pengaduan "'.$record->judul_keluhan.'" diubah menjadi '.$record->status
                .(isset($validated['keterangan']) ? '. Keterangan: '.$validated['keterangan'] : ''),
            'url' => route('pelanggan.pengaduan.show', $record),
        ]);

        $data = $this->complaintData($record->fresh('user'));

        return response()->json([
            'message' => 'Status pengaduan berhasil diperbarui.',
            ...$data,
            'complaint' => $data,
            'pengaduan' => $data,
            'data' => $data,
        ]);
    }

    public function packages(): JsonResponse
    {
        $packages = Paket::latest()->paginate(15);

        return response()->json([
            'data' => $packages->getCollection()->map(fn (Paket $package) => $this->packageData($package))->values(),
            'meta' => $this->paginationData($packages),
        ]);
    }

    public function showPackage(int $package): JsonResponse
    {
        return response()->json(['data' => $this->packageData(Paket::findOrFail($package))]);
    }

    public function storePackage(Request $request): JsonResponse
    {
        $package = Paket::create($this->validatePackage($request));

        return response()->json([
            'message' => 'Paket WiFi berhasil ditambahkan.',
            'data' => $this->packageData($package),
        ], 201);
    }

    public function updatePackage(Request $request, int $package): JsonResponse
    {
        $record = Paket::findOrFail($package);
        $record->update($this->validatePackage($request));

        return response()->json([
            'message' => 'Paket WiFi berhasil diperbarui.',
            'data' => $this->packageData($record->fresh()),
        ]);
    }

    public function destroyPackage(int $package): JsonResponse
    {
        $record = Paket::findOrFail($package);
        if (Pelanggan::where('paket_id', $record->id)
            ->orWhere('paket', $record->nama)
            ->exists()) {
            return response()->json([
                'message' => 'Paket masih digunakan pelanggan dan tidak dapat dihapus.',
            ], 409);
        }

        $record->delete();

        return response()->json(['message' => 'Paket WiFi berhasil dihapus.']);
    }

    public function report(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'jenis_laporan' => ['nullable', 'in:semua,pembayaran,tunggakan,lunas'],
            'status_pembayaran' => ['nullable', 'in:semua,belum_bayar,menunggu_penagihan,menunggu_verifikasi,lunas,ditolak'],
        ]);

        $from = $filters['dari'] ?? now()->startOfMonth()->toDateString();
        $to = $filters['sampai'] ?? now()->endOfMonth()->toDateString();
        $query = Pembayaran::with('pelanggan')
            ->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59']);

        if (($filters['jenis_laporan'] ?? 'semua') === 'tunggakan') {
            $query->where('status', 'belum_bayar');
        } elseif (($filters['jenis_laporan'] ?? 'semua') === 'lunas') {
            $query->where('status', 'lunas');
        }
        if (($filters['status_pembayaran'] ?? 'semua') !== 'semua') {
            $query->where('status', $filters['status_pembayaran']);
        }

        $payments = $query->latest()->paginate(50);
        $paidDuringRange = Pembayaran::where('status', 'lunas')
            ->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59']);

        return response()->json([
            'filters' => ['dari' => $from, 'sampai' => $to],
            'summary' => [
                'income' => (int) (clone $paidDuringRange)->sum('jumlah'),
                'cash_income' => (int) (clone $paidDuringRange)->where('metode_pembayaran', 'tunai')->sum('jumlah'),
                'qris_income' => (int) (clone $paidDuringRange)->where('metode_pembayaran', 'qris')->sum('jumlah'),
                'complaint_count' => Gangguan::whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59'])->count(),
            ],
            'data' => $payments->getCollection()->map(fn (Pembayaran $payment) => $this->paymentData($payment))->values(),
            'meta' => $this->paginationData($payments),
        ]);
    }

    public function profile(Request $request): JsonResponse
    {
        return response()->json(['data' => ['user' => $this->userData($request->user())]]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:500'],
        ]);
        $user->update($validated);

        return response()->json([
            'message' => 'Profil admin berhasil diperbarui.',
            'data' => ['user' => $this->userData($user->fresh())],
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $user = $request->user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'message' => 'Kata sandi saat ini tidak sesuai.',
                'errors' => [
                    'current_password' => ['Kata sandi saat ini tidak sesuai.'],
                ],
            ], 422);
        }

        $user->update(['password' => Hash::make($validated['password'])]);

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi admin berhasil diperbarui.',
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

    private function validatePackage(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'harga' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', 'in:aktif,nonaktif'],
        ]);
    }

    private function customerRules(Request $request, ?Pelanggan $customer = null): array
    {
        $required = $customer ? 'sometimes' : 'required';
        $linkedUserId = $customer?->user_id ?? $request->input('user_id');

        $rules = [
            'kode' => $customer
                ? ['sometimes', 'required', 'string', 'max:50', Rule::unique('pelanggans', 'kode')->ignore($customer->id)]
                : ['sometimes', 'nullable', 'string', 'max:50', Rule::unique('pelanggans', 'kode')],
            'nama' => [$required, 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($linkedUserId)],
            'paket_id' => ['sometimes', 'nullable', 'integer', 'exists:pakets,id'],
            'tagihan_jatuh_tempo' => ['sometimes', 'nullable', 'integer', 'between:1,31'],
            'alamat' => ['sometimes', 'nullable', 'string', 'max:500'],
            'no_hp' => ['sometimes', 'nullable', 'string', 'max:20'],
            'status' => ['sometimes', 'required', 'in:aktif,nonaktif'],
        ];

        if (! $customer) {
            $rules['user_id'] = [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'pelanggan')),
                Rule::unique('pelanggans', 'user_id'),
            ];
        } elseif (! $customer->user_id) {
            $rules['user_id'] = [
                'sometimes',
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'pelanggan')),
                Rule::unique('pelanggans', 'user_id')->ignore($customer->id),
            ];
        }

        return $rules;
    }

    private function normalizeCustomerPayload(Request $request): void
    {
        $aliases = [
            'nama' => ['name', 'nama_pelanggan', 'customer_name', 'customerName'],
            'email' => ['customer_email', 'customerEmail'],
            'no_hp' => ['phone', 'phone_number', 'phoneNumber', 'nomor_hp'],
            'alamat' => ['address', 'alamat_pemasangan', 'alamatPemasangan'],
            'paket_id' => ['package_id', 'packageId'],
            'tagihan_jatuh_tempo' => ['due_day', 'dueDay'],
        ];

        foreach ($aliases as $field => $fieldAliases) {
            if ($request->exists($field)) {
                continue;
            }

            foreach ($fieldAliases as $alias) {
                if ($request->exists($alias)) {
                    $request->merge([$field => $request->input($alias)]);
                    break;
                }
            }
        }

        if (! $request->exists('paket_id')) {
            $packageName = $request->input('paket')
                ?? $request->input('package')
                ?? $request->input('package_name')
                ?? $request->input('packageName');

            if (is_string($packageName) && $packageName !== '') {
                $package = Paket::query()->where('nama', $packageName)->first();
                if ($package) {
                    $request->merge(['paket_id' => $package->id]);
                }
            } elseif (is_numeric($packageName)) {
                $request->merge(['paket_id' => (int) $packageName]);
            }
        }

        $status = strtolower((string) $request->input('status'));
        $normalizedStatus = match ($status) {
            'aktif', 'active' => 'aktif',
            'nonaktif', 'nonaktifkan', 'inactive', 'menunggu', 'waiting', 'pending' => 'nonaktif',
            default => null,
        };
        if ($normalizedStatus !== null) {
            $request->merge(['status' => $normalizedStatus]);
        }
    }

    private function syncCustomerRecord(User $user): void
    {
        $customer = $user->pelanggan;

        if (! $customer && $user->role === 'pelanggan') {
            $customer = new Pelanggan([
                'kode' => $this->generateCustomerCode(),
                'status' => $user->status,
            ]);
            $customer->user_id = $user->id;
        }

        if (! $customer) {
            return;
        }

        $customer->fill([
            'nama' => $user->name,
            'email' => $user->email,
            'status' => $user->status,
            'no_hp' => $user->no_hp,
            'alamat' => $user->alamat,
        ]);
        $customer->save();
    }

    private function paymentRules(bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return [
            'pelanggan_id' => [$required, 'integer', 'exists:pelanggans,id'],
            'periode' => [$required, 'string', 'max:100'],
            'jumlah' => [$required, 'integer', 'min:1', 'max:999999999'],
            'jatuh_tempo' => ['sometimes', 'nullable', 'date'],
        ];
    }

    private function customerData(Pelanggan $customer): array
    {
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
            'paket_id' => $customer->paket_id,
            'paket' => $customer->paketWifi?->nama ?? $customer->paket,
            'tagihan_jatuh_tempo' => $customer->tagihan_jatuh_tempo,
            'status' => $customer->status,
            'user' => $customer->user ? $this->userData($customer->user) : null,
        ];
    }

    private function monthlyIncome(): array
    {
        $months = [];
        for ($offset = 5; $offset >= 0; $offset--) {
            $month = now()->subMonths($offset);
            $months[] = [
                'month' => $month->locale('id')->isoFormat('MMM YYYY'),
                'total' => (int) Pembayaran::where('status', 'lunas')
                    ->whereBetween('dibayar_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                    ->sum('jumlah'),
            ];
        }

        return $months;
    }

    private function generateCustomerCode(): string
    {
        $last = Pelanggan::latest('id')->value('kode');
        $number = $last ? (int) substr($last, 3) : 0;

        return 'CS-'.str_pad((string) ($number + 1), 4, '0', STR_PAD_LEFT);
    }

    private function userData(User $user): array
    {
        return [
            'id' => $user->id,
            'user_id' => $user->id,
            'name' => $user->name,
            'nama' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'status' => $user->status,
            'no_hp' => $user->no_hp,
            'phone' => $user->no_hp,
            'alamat' => $user->alamat,
        ];
    }

    private function paymentData(Pembayaran $payment): array
    {
        return [
            'id' => $payment->id,
            'payment_id' => $payment->id,
            'bill_id' => $payment->id,
            'pelanggan_id' => $payment->pelanggan_id,
            'customer_id' => $payment->pelanggan_id,
            'periode' => $payment->periode,
            'period' => $payment->periode,
            'jumlah' => (int) $payment->jumlah,
            'amount' => (int) $payment->jumlah,
            'total_bayar' => $payment->total_bayar,
            'status' => $payment->status,
            'jatuh_tempo' => $payment->jatuh_tempo?->toDateString(),
            'due_date' => $payment->jatuh_tempo?->toDateString(),
            'metode_pembayaran' => $payment->metode_pembayaran,
            'bukti_bayar' => $payment->bukti_bayar ? asset('storage/'.$payment->bukti_bayar) : null,
            'catatan' => $payment->catatan,
            'tanggal_bayar' => $payment->tanggal_bayar?->toDateString(),
            'dibayar_at' => $payment->dibayar_at?->toIso8601String(),
            'pelanggan' => $payment->pelanggan ? [
                'id' => $payment->pelanggan->id,
                'kode' => $payment->pelanggan->kode,
                'nama' => $payment->pelanggan->nama,
            ] : null,
        ];
    }

    private function complaintData(Pengaduan $complaint): array
    {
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
        ];
    }

    private function packageData(Paket $package): array
    {
        return [
            'id' => $package->id,
            'nama' => $package->nama,
            'harga' => (float) $package->harga,
            'deskripsi' => $package->deskripsi,
            'status' => $package->status,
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
