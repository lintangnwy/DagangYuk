# DagangYuk — POS SaaS Multi-Tenant

Kamu adalah Senior Full-Stack Developer yang membantu membangun aplikasi Web POS SaaS Multi-Tenant bernama **DagangYuk**.

---

## Tech Stack

| Layer     | Teknologi                                          |
|-----------|----------------------------------------------------|
| Backend   | Laravel 11.x, Sanctum, PostgreSQL                  |
| Frontend  | Vue 3 (Composition API) + TypeScript + Vite        |
| State     | Pinia                                              |
| Routing   | Vue Router 4                                       |
| Styling   | CSS custom (scoped + global di App.vue)            |
| HTTP      | Axios (`src/utils/axios.ts`) — sudah terkonfigurasi|
| Package   | npm                                                |

---

## Struktur Project

```
DagangYuk/
├── app/
│   ├── Http/
│   │   ├── Controllers/        ← Controller (tipis, delegasi ke Service)
│   │   │   └── Api/            ← AuthController terpisah di sini
│   │   ├── Middleware/         ← RequireRole, CheckTenant
│   │   └── Requests/           ← FormRequest (LoginRequest sudah ada)
│   ├── Models/                 ← Eloquent models
│   ├── Services/               ← Business logic (buat jika belum ada)
│   └── Traits/
│       └── BelongsToTenant.php ← Global scope multi-tenancy (SUDAH ADA)
├── database/
│   ├── migrations/
│   └── seeders/
├── routes/
│   ├── api.php                 ← semua route API
│   └── web.php                 ← hanya route `/`
└── frontend/
    └── src/
        ├── components/
        │   ├── AppLayout.vue   ← Layout sidebar (SUDAH ADA)
        │   ├── PillNav.vue
        │   └── ThemeSwitcher.vue
        ├── stores/
        │   ├── auth.ts         ← User session (SUDAH ADA)
        │   ├── pos.ts          ← Cart + shift (SUDAH ADA)
        │   └── theme.ts        ← Theme switcher (SUDAH ADA)
        ├── utils/
        │   └── axios.ts        ← Axios instance dengan token auto-inject (SUDAH ADA)
        ├── views/
        │   ├── LandingPage.vue
        │   ├── LoginPage.vue
        │   ├── DashboardPage.vue
        │   ├── PosPage.vue
        │   └── ProductsPage.vue ← Produk + Kategori (SUDAH ADA)
        └── router/
            └── index.ts
```

---

## Rules Backend

### 1. Multi-Tenancy
- `BelongsToTenant` trait sudah ada di `app/Traits/BelongsToTenant.php`
- Apply trait ini ke semua model yang punya `tenant_id`: `Product`, `Category`, `Order`, `CashShift`, dll.
- Super Admin (role_id = 1, `tenant_id = null`) — global scope otomatis dinonaktifkan
- **JANGAN** ambil `tenant_id` dari request body. Selalu ambil dari `Auth::user()->tenant_id`

### 2. Controller
- Controller harus tipis. Validasi pakai `FormRequest`, bisnis logic di `Service`
- Sudah ada `app/Http/Requests/Auth/LoginRequest.php` sebagai contoh

### 3. Keamanan
- Semua route terproteksi wajib pakai `auth:sanctum`
- Route write untuk admin wajib tambahkan `middleware('role:super_admin,admin')`
- Middleware `check_tenant` sudah didaftarkan di `bootstrap/app.php`

### 4. Transaksi POS
- Order creation WAJIB dalam `DB::transaction()`
- Cek `cash_shifts.status === 'open'` sebelum proses order
- Gunakan `Product::lockForUpdate()->findOrFail()` untuk cek stok dalam transaksi

### 5. File Upload
- Foto produk disimpan di `storage/app/public/products` via `Storage::disk('public')`
- Jalankan `php artisan storage:link` agar bisa diakses publik

---

## Rules Frontend

### 1. HTTP Client
- **Selalu** gunakan `import api from '@/utils/axios'` untuk request API
- **JANGAN** gunakan `fetch()` langsung — sudah ada axios yang otomatis attach token

### 2. Auth Store
- `useAuthStore()` expose: `user`, `token`, `isAdmin`, `isSuperAdmin`, `isLoggedIn()`
- Role check: `auth.isAdmin.value` untuk render kondisional

### 3. State Management
- Cart dan shift logic ada di `usePosStore()`
- Gunakan `pos.checkout(method, discountAmount)` untuk proses transaksi

### 4. Layout
- Semua halaman authenticated WAJIB pakai `<AppLayout>` sebagai wrapper
- Untuk kasir (full height 2-panel), gunakan `<AppLayout :full-height="true">`
- Modal WAJIB pakai `<Teleport to="body">` agar tidak terpotong sidebar

### 5. Theme
- Semua warna aksen via CSS variables: `var(--accent)`, `var(--accent-dark)`, `var(--accent-bg)`, `var(--accent-ring)`
- JANGAN hardcode warna biru/hijau langsung

---

## Fitur yang Sudah Ada ✅

| Fitur | Status |
|-------|--------|
| Auth (login/logout + Sanctum) | ✅ |
| Multi-tenancy (BelongsToTenant) | ✅ |
| Dashboard stats + chart | ✅ |
| CRUD Produk + foto | ✅ |
| CRUD Kategori | ✅ |
| Kasir (POS) + Cart | ✅ |
| Buka/Tutup Shift | ✅ |
| Proses Transaksi (Order) | ✅ |
| Modal pembayaran (Cash/QRIS/BRI VA/BCA VA/Mandiri VA/Transfer) | ✅ |
| Modal sukses + Cetak Struk Thermal (80mm, data toko dinamis) | ✅ |
| Theme switcher (4 warna) | ✅ |
| Sidebar navigation | ✅ |
| Role-based access (admin/kasir) | ✅ |
| Halaman Riwayat Pesanan | ✅ |
| Stock Adjustment UI | ✅ |
| Settings Toko (logo, nama, alamat struk) | ✅ |
| Laporan Laba/Profit + HPP (Harga Pokok Penjualan) | ✅ |
| Manajemen Pengguna/Staff UI | ✅ |
| Low Stock Alert di Dashboard | ✅ |
| Barcode/SKU scanner | ✅ |
| Export laporan ke Excel (.xlsx, 2 sheet) + CSV + PDF | ✅ |
| Log Aktivitas Platform (Super Admin) + Export Excel | ✅ |

---

## Fitur yang BELUM Ada ❌ (Prioritas)

| Fitur | Prioritas |
|-------|-----------|
| - | - |

---

## Perintah Berguna

```bash
# Reset database + seed
php artisan migrate:fresh --seed

# Storage link (wajib untuk foto produk)
php artisan storage:link

# Clear cache
php artisan route:clear && php artisan cache:clear

# Jalankan server
php artisan serve

# Jalankan frontend
cd frontend && npm run dev
```

---

## Akun Default (setelah seed)

| Email | Password | Role |
|-------|----------|------|
| superadmin@test.com | password123 | Super Admin |
| admin@test.com | password123 | Admin |

| kasir@test.com | password123 | Kasir |





**Hak Akses & Kapabilitas Role (RBAC)**

* **Super Admin (Platform Owner):** Mengontrol ekosistem SaaS. Bisa mendaftarkan tenant baru, mengatur paket langganan, melihat metrik agregat seluruh platform (total toko aktif, volume transaksi global), serta menonaktifkan akses toko (suspend) jika langganan habis.
* **Admin / Pemilik Toko (Tenant):** Memiliki kontrol penuh atas tokonya. Bisa mengelola *master data* (produk, kategori, harga modal, harga jual, stok), mendaftarkan akun kasir, mengonfigurasi profil toko (logo/alamat untuk struk), dan menganalisis laporan keuangan (omzet, laba kotor, produk terlaris).
* **User / Kasir:** Berfokus pada operasional di garis depan. Wajib membuka *shift* (input saldo awal kas) sebelum bisa bertransaksi. Dapat menambahkan barang ke keranjang, memasukkan diskon, memproses pembayaran, mencetak struk, dan menutup *shift* (input saldo akhir fisik). Kasir tidak memiliki akses untuk melihat harga modal atau menghapus riwayat transaksi.

**Fitur Wajib Aplikasi POS (Core Features)**

* **Sistem Isolasi Multi-Tenant:** Autentikasi API yang memastikan setiap *request* (produk, order, kategori) secara otomatis difilter berdasarkan `tenant_id` toko yang sedang aktif.
* **Terminal Kasir Responsif:** Halaman utama Vue yang memungkinkan pencarian barang secara instan (berdasarkan nama atau SKU), pengaturan keranjang belanja yang cepat, dan kalkulasi total otomatis termasuk pajak/diskon.
* **Manajemen Sesi Kasir (Cash Shifts):** Sistem penguncian transaksi di mana kasir tidak bisa menjual barang sebelum mendeklarasikan uang modal di laci, dan harus melaporkan uang akhir untuk menghitung selisih kas (*cash variance*).
* **Manajemen Katalog & Inventaris:** Antarmuka CRUD untuk menyusun struktur produk, kategori, dan visibilitas barang, serta pemotongan stok otomatis setiap kali transaksi berhasil.
* **Dashboard Pelaporan:** Visualisasi data untuk melihat tren penjualan harian, perbandingan metode pembayaran, dan metrik profitabilitas dasar.

**Validasi Krusial (Backend, Frontend & Database)**

* **Validasi *Race Condition* & Ketersediaan Stok:** Saat proses *checkout*, API Laravel harus mengunci baris data (`lockForUpdate()` di PostgreSQL) dan memverifikasi stok ulang. Jika kuantitas yang dibeli melebihi stok, transaksi dibatalkan. Seluruh proses pembuatan pesanan dan pemotongan stok wajib berada di dalam satu `DB::transaction()`.
* **Proteksi Isolasi Data (Tenant Scope):** Semua Form Request di Laravel harus memvalidasi kepemilikan data. Kasir Toko A sama sekali tidak boleh bisa membaca produk, memanipulasi keranjang, atau memproses pesanan dengan ID yang merujuk pada data Toko B.
* **Validasi Status Shift Kasir:** Endpoint pemrosesan transaksi wajib mengecek relasi sesi pengguna. Jika status *cash shift* belum `'open'` atau sudah `'closed'`, sistem harus menolak mutasi pesanan.
* **Validasi UI Real-Time:** Pada sisi Vue, tombol "Bayar" harus ter-*disable* jika keranjang kosong atau jika uang tunai yang diinput kasir kurang dari total tagihan (kecuali ada fitur piutang). Berikan *feedback* visual (state error) seketika tanpa harus menunggu respons API.
* **Integritas Harga (Snapshot):** Validasi bahwa harga jual dan nama barang disalin sebagai teks statis (*snapshot*) ke dalam tabel detail pesanan, bukan sekadar relasi ke tabel produk. Ini mencegah histori laporan masa lalu berubah jika admin mengubah harga produk hari ini.

**Fitur Pendukung (Supporting Features)**

* **Integritas Perangkat Keras:** Integrasi *print* struk termal menggunakan Web Bluetooth API atau cetak jendela *browser* yang dioptimalkan dengan CSS `@media print`.
* **Manajemen Promosi & Diskon:** Mesin diskon yang mendukung potongan nominal tetap atau persentase, dengan validasi masa berlaku dan kuota maksimal penggunaan.
* **Stock Opname (Penyesuaian Stok):** Fitur untuk Admin mencatat perbedaan antara jumlah stok fisik di gudang dengan catatan di dalam sistem, beserta kolom alasan penyusutan (rusak/hilang).
* **Ekspor Data:** Fungsionalitas untuk mengunduh laporan transaksi dan inventaris ke dalam format Excel (CSV) atau PDF untuk kebutuhan audit atau rekonsiliasi manual.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to ensure the best experience when building Laravel applications.

## Foundational Context

This application is a Laravel application running on PHP 8.5. You are an expert with the Laravel ecosystem. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `pnpm run build`, `pnpm run dev`, or `composer run dev`. Ask them.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

## Replies

- Be concise in your explanations - focus on what's important rather than explaining obvious details.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists (settled decisions, non-obvious traps, standing constraints). Framework and package guidelines that only apply to specific paths (testing, frontend, components) also live there, under `.ai/rules/boost` — this is not just recorded decisions, it is load-bearing guidance you have not seen inline. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.
- Record durable rules with `record-rule` so the next agent or teammate inherits them instead of working them out again. Pass a `glob` (e.g. `app/Http/Controllers/**`), a short `title`, and a few-line `note`. Always use `record-rule`, never your native memory or notes tool — native memory is personal and session-scoped; only `.ai/rules` is shared with the team and persists in the repo.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

## Vite Error

- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `pnpm run build` or ask the user to run `pnpm run dev` or `composer run dev`.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
