# WiFiPay Mobile API

All endpoints are under `/api/v1` and return JSON. Authenticate with a Sanctum bearer token:

```http
Authorization: Bearer <token>
Accept: application/json
```

## Authentication

`POST /api/v1/auth/login`

```json
{
  "email": "customer@example.com",
  "password": "your-password",
  "device_name": "react-native"
}
```

Successful login returns `token`, `token_type`, and a safe `user` object at the top level and inside `data` for compatibility. The user object includes `role` (`admin`, `pegawai`, or `pelanggan`). Store the token securely in the app and send it as a bearer token. Example:

```json
{
  "message": "Login berhasil.",
  "token": "1|...",
  "token_type": "Bearer",
  "user": {
    "id": 1,
    "name": "Nama Pengguna",
    "email": "user@example.com",
    "role": "pelanggan",
    "status": "aktif"
  },
  "data": {
    "token": "1|...",
    "token_type": "Bearer",
    "user": {
      "id": 1,
      "name": "Nama Pengguna",
      "email": "user@example.com",
      "role": "pelanggan",
      "status": "aktif"
    }
  }
}
```

Authenticated endpoints:

- `GET /api/v1/me`
- `POST /api/v1/auth/logout`
- `GET /api/v1/dashboard`: returns the dashboard for the authenticated user's role (`admin`, `pegawai`, or `pelanggan`).
- `GET /api/v1/customer/dashboard` is retained as a compatibility alias and also selects the dashboard by role.
- `GET /api/v1/invoices`: compatibility route for the signed-in user's bills.

## Customer

Customer endpoints require `role: pelanggan`.

- `GET /api/v1/customer/dashboard`: customer summary, recent bills, and recent complaints when the signed-in user is a customer. The compatibility route returns the appropriate role-specific dashboard for admin and employee accounts too.
- `GET /api/v1/customer/profile`: customer information is available at `customer`, `pelanggan`, and `data`; the response also includes the account at `user`.
- `PATCH /api/v1/customer/profile`: JSON or multipart form data. Fields: `name`, `email`, `no_hp`, `alamat`, optional `foto_profil` (image, max 2 MB).
- `GET /api/v1/customer/bills`: paginated payment history at `data`, with compatibility aliases `bills` and `tagihan`. Each item includes both Indonesian and common mobile field names (for example `jumlah`/`amount` and `periode`/`period`).
- `POST /api/v1/customer/bills/{payment}/payment`: multipart fields `tanggal_bayar`, `metode_pembayaran`, `bukti_bayar` (JPG/PNG/PDF, max 2 MB), optional `catatan`.
- `GET /api/v1/customer/complaints`: paginated complaint history.
- `GET /api/v1/customer/complaints/{complaint}`
- `POST /api/v1/customer/complaints`: multipart or JSON fields `jenis_gangguan`, `judul_keluhan`, `deskripsi`, optional `foto` (JPG/PNG, max 2 MB).
- `GET /api/v1/customer/notifications`
- `PATCH /api/v1/customer/notifications/{notification}/read`
- `PATCH /api/v1/customer/notifications/read-all`
- Shared compatibility routes are also available at `/api/v1/notifications`, `/api/v1/notifications/{notification}/read`, and `/api/v1/notifications/read-all`.

## Employee

Sign in through the same `POST /api/v1/auth/login` endpoint. Employee endpoints require the `pegawai` or `admin` role and a bearer token.

- `GET /api/v1/customers`: compatibility route for the paginated customer list; optional `search` and `paket` filters. Also available as `GET /api/v1/employee/customers`.
- `GET /api/v1/customers/{customer}`: compatibility route for customer details. Also available as `GET /api/v1/employee/customers/{customer}`.
- `GET /api/v1/employee/dashboard`: dashboard counts and recent unpaid bills, gangguan, and complaints. Complaints are available at `recent_complaints` and `pengaduan_terbaru`. `GET /api/v1/dashboard` also dispatches here for employee accounts. Dashboard values are available both inside `data` and at the response top level.
- `GET /api/v1/employee/complaints`: paginated complaint list; optional `search`, `status`, and `jenis` filters. The compatibility route `/api/v1/complaints` also returns complaints for employees and admins.
- `GET /api/v1/employee/complaints/{complaint}`
- `PUT|PATCH /api/v1/employee/complaints/{complaint}/status`: JSON `status` (`Menunggu`, `Diproses`, or `Selesai`) and optional `keterangan`.
- `GET /api/v1/employee/issues`: paginated issue list; optional `search` and `status` filters. The compatibility route `/api/v1/issues` returns employee gangguan for employee accounts and admin complaints for admin accounts.
- `GET /api/v1/employee/issues/{issue}`
- `PATCH /api/v1/employee/issues/{issue}/status`: JSON body with `status` (`menunggu`, `diproses`, or `selesai`).
- `GET /api/v1/employee/customers`: paginated customer list; optional `search` and `paket` filters.
- `GET /api/v1/employee/customers/{customer}`: customer, recent bills, and recent visits.
- `GET /api/v1/employee/payments`: paginated payments; optional `status`, `periode`, and `search` filters.
- `GET /api/v1/employee/payments/{payment}`
- `POST /api/v1/employee/payments/{payment}/cash-confirm`: confirm a cash payment for a bill in `belum_bayar` or `menunggu_verifikasi` status. JSON body requires `nominal_diterima` (at least the bill amount) and optionally accepts `catatan` (max 500 characters). This marks the bill paid, records the receiving employee, creates a paid-bill visit, and notifies the customer and admins. Returns `409` if the bill cannot be confirmed and `422` if the received amount is insufficient.
- `GET /api/v1/employee/visits`: paginated visits; optional `status`, `search`, `tanggal_awal`, and `tanggal_akhir` filters. Employees see their own visits; admins can see all visits and optionally filter by `pegawai_id`.
- `GET /api/v1/employee/visits/{visit}`: employees can only view their own visits; admins can view all.
- `GET /api/v1/employee/profile`
- `PATCH /api/v1/employee/profile`: JSON or multipart form data. Fields: `name`, `email`, `no_hp`, `alamat`, optional `foto_profil` (image, max 2 MB).
- `GET /api/v1/employee/notifications`
- `PATCH /api/v1/employee/notifications/{notification}/read`
- `PATCH /api/v1/employee/notifications/read-all`
- Employee notifications use the same response shape as customer notifications, with both top-level and `data` fields.

## Admin

Sign in through `POST /api/v1/auth/login`. Admin endpoints require the `admin` role and a bearer token.

- `GET /api/v1/admin/dashboard`
- `GET /api/v1/admin/employees`: paginated employee list; optional `search` and `status` filters. Also available at `/api/v1/employees`. The list is available as `data`, `employees`, and `pegawai`.
- `GET /api/v1/admin/customers`: paginated customer records; optional `search` and `status` filters.
- Admin customer CRUD also has compatibility paths at `/api/v1/customers` (list/detail for admins; create/update/delete for admins).
- `POST /api/v1/admin/customers`: create a customer record. Required JSON: `nama` (also accepts `name`/`customerName`). Optional: `kode`, `email`, `no_hp` (also accepts `phone`), `alamat` (also accepts `address`), `paket_id` (or package ID/name via `package_id`/`package`), `tagihan_jatuh_tempo`, `status`, and `user_id` to link an existing customer-role account. Mobile labels `active` and `waiting` are normalized to `aktif` and `nonaktif`.
- `GET /api/v1/admin/customers/{customer}`
- `PUT|PATCH /api/v1/admin/customers/{customer}`: update customer fields. Linked user profile fields are synchronized.
- `DELETE /api/v1/admin/customers/{customer}`: only unlinked customers without payment, issue, visit, or complaint history can be deleted; otherwise returns `409`.
- `GET /api/v1/admin/users`: paginated users; optional `search`, `role`, and `status` filters.
- User CRUD is also available at `/api/v1/users` for admin accounts. The user list is returned at `data`, `users`, and `items`; pagination is returned at `meta` and `pagination`.
- `POST /api/v1/admin/users`: JSON fields `name`, `email`, `password`, `role`, `status`, optional `no_hp`, `alamat`, `paket_id`, and `tagihan_jatuh_tempo`. A customer role creates a linked customer record.
- `GET /api/v1/admin/users/{user}`
- `PUT|PATCH /api/v1/admin/users/{user}`: optional JSON fields `name`, `email`, `password`, `role`, `status`, `no_hp`, and `alamat`. Changing an account to `pelanggan` creates its linked customer record if missing.
- `PUT|PATCH /api/v1/admin/users/{user}/role`: JSON field `role` (`admin`, `pegawai`, or `pelanggan`).
- `PUT|PATCH /api/v1/admin/users/{user}/status`: JSON field `status` (`aktif` or `nonaktif`).
- `DELETE /api/v1/admin/users/{user}`: accounts with related records are deactivated instead of deleted.
- `GET /api/v1/admin/payments`: paginated; optional `status`, `periode`, and `search` filters. Also available at `/api/v1/payments`, `/api/v1/bills`, and `/api/v1/admin/bills`.
- `POST /api/v1/admin/payments`: create an unpaid invoice. JSON fields: `pelanggan_id`, `periode`, `jumlah`, and optional `jatuh_tempo`. The same operation is available at the bill aliases.
- `GET /api/v1/admin/payments/{payment}`: details, also available at `/api/v1/payments/{payment}` and the bill aliases.
- `PUT|PATCH /api/v1/admin/payments/{payment}`: update `pelanggan_id`, `periode`, `jumlah`, or `jatuh_tempo`. Only invoices still `belum_bayar` with no payment proof can be changed.
- `DELETE /api/v1/admin/payments/{payment}`: only invoices still `belum_bayar` with no payment proof can be deleted; otherwise returns `409`.
- `POST /api/v1/admin/payments/{payment}/verify`: JSON fields `aksi` (`setujui` or `tolak`) and optional `catatan_verifikasi`.
- `GET /api/v1/admin/complaints`: paginated; optional `search`, `status`, and `jenis` filters. Also available at `/api/v1/complaints`, `/api/v1/issues`, and `/api/v1/admin/issues`. The list is returned at `data`, `complaints`, `pengaduan`, and `items`.
- `GET /api/v1/admin/complaints/{complaint}`: details, also available at `/api/v1/complaints/{complaint}` and `/api/v1/admin/issues/{complaint}`.
- `PUT|PATCH /api/v1/admin/complaints/{complaint}/status`: JSON fields `status` (`Menunggu`, `Diproses`, or `Selesai`) and optional `keterangan`; also available under the complaint and issue aliases.
- `GET /api/v1/admin/packages`
- `POST /api/v1/admin/packages`: JSON fields `nama`, `harga`, `status`, optional `deskripsi`.
- `GET /api/v1/admin/packages/{package}`
- `PATCH /api/v1/admin/packages/{package}`: same fields as create.
- `DELETE /api/v1/admin/packages/{package}`: packages assigned to customers cannot be deleted.
- `GET /api/v1/admin/reports`: optional filters `dari`, `sampai`, `jenis_laporan` (`semua`, `pembayaran`, `tunggakan`, `lunas`) and `status_pembayaran`.
- `GET /api/v1/admin/profile`
- `PATCH /api/v1/admin/profile`: JSON fields `name`, `email`, and optional `no_hp`, `alamat`.
- `PATCH /api/v1/admin/profile/password`: JSON fields `current_password`, `password` (minimum 8 characters), and `password_confirmation` (must match `password`).
- `GET /api/v1/admin/notifications`
- `PATCH /api/v1/admin/notifications/{notification}/read`
- `PATCH /api/v1/admin/notifications/read-all`

Packages already have admin CRUD endpoints: `GET|POST /api/v1/admin/packages`, `GET|PATCH|PUT|DELETE /api/v1/admin/packages/{package}`. Employees can view customers and payments but cannot modify them; customer accounts can view their own bills and submit payment proof through the customer endpoints above.

Validation errors return HTTP 422 with Laravel's standard `message` and `errors` fields. Unauthenticated requests return 401; role violations return 403.