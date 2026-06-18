# Panduan Setup Role & Akses Panel

Dokumen ini untuk tim yang baru clone / deploy project **FACINSURANCE Backend**, agar tidak kena **403 Forbidden** saat akses admin panel.

---

## Ringkasan arsitektur

Project ini punya **2 panel Filament** terpisah:

| Panel | URL | Model user | Role (Spatie) | Guard |
|-------|-----|------------|---------------|-------|
| **Admin CMS** | `/admin` | `App\Models\User` | `super_admin` | `web` |
| **Broker** | `/broker` | `App\Models\Broker` | `broker` | `broker` |

Role management (Filament Shield) hanya ada di panel **Admin**:

```
/admin/shield/roles
```

Package yang dipakai: [Filament Shield v3](https://filamentphp.com/plugins/bezhansalleh-shield) + [Spatie Permission](https://spatie.be/docs/laravel-permission).

---

## Kenapa bisa 403 Forbidden?

Filament mengecek `User::canAccessPanel()` sebelum membuka dashboard admin.

Rule saat ini (**sengaja**):

- Hanya user dengan role **`super_admin`** (guard `web`) yang boleh masuk `/admin`.
- User tanpa role, atau hanya punya role `broker` di tabel `users`, akan dapat **403**.
- Register di `/admin/register` **bukan** cara menambah anggota tim — lihat bagian di bawah.

**403 bukan bug** — artinya user belum di-assign sebagai super admin.

---

## Setup pertama kali (fresh install)

Jalankan urutan ini setelah `composer install` dan `.env` sudah benar:

```bash
# 1. Migrasi database
php artisan migrate

# 2. Seed role + generate permission Shield
php artisan db:seed --class=ShieldSeeder

# 3. (Opsional) Buat user super admin dari seeder
php artisan db:seed --class=SuperAdminSeeder

# 4. Assign super admin ke user (wajib minimal 1 user)
#    Ganti --user= dengan ID user yang ada
php artisan shield:super-admin --user=1 --panel=admin

# 5. Clear cache permission
php artisan permission:cache-reset
php artisan config:clear
```

### Cek user & ID

```bash
php artisan tinker --execute="App\Models\User::all(['id','email'])->each(fn(\$u)=>print(\$u->id.' '.\$u->email.PHP_EOL));"
```

### Login pertama

1. Buka `http://localhost:8000/admin/login`
2. Login dengan user yang sudah di-assign `super_admin`
3. Menu **Roles** muncul di sidebar (grup Filament Shield)

---

## Register `/admin/register` — hanya untuk bootstrap

Halaman register admin (`AdminRegisterPage`) hanya untuk **instalasi pertama**:

- **User pertama** (belum ada super admin): register → otomatis dapat role `super_admin` → bisa masuk admin.
- **Setelah ada super admin**: register **ditolak** dengan pesan *"Registrasi admin ditutup"*.

Ini mencegah siapa saja mendaftar jadi admin tanpa kontrol.

> **Rekomendasi production:** nonaktifkan register setelah setup selesai (lihat bagian Production).

---

## Menambah anggota tim admin (cara yang benar)

Anggota tim **tidak** seharusnya register sendiri di `/admin/register`. Gunakan salah satu cara berikut.

### Cara A — Via Artisan (paling cepat)

Super admin yang sudah ada menjalankan:

```bash
# 1. Buat user dulu (jika belum ada) — via tinker atau Filament User resource
php artisan tinker
>>> $u = App\Models\User::create(['name' => 'Nama Tim', 'email' => 'tim@company.com', 'password' => bcrypt('password-aman')]);
>>> exit

# 2. Assign super admin (ganti ID)
php artisan shield:super-admin --user=2 --panel=admin

# 3. Reset cache
php artisan permission:cache-reset
```

Member tim login di `/admin/login` — **logout dulu** jika sebelumnya pernah login tanpa role.

### Cara B — Via Admin Panel (UI)

1. Login sebagai super admin
2. Buka **Users** → **Create** → isi name, email, password
3. Di field **Roles**, pilih `super_admin`
4. Save

Atau buat user tanpa role dulu, lalu jalankan `shield:super-admin --user=ID`.

### Cara C — Via Seeder (CI / staging)

Edit `database/seeders/SuperAdminSeeder.php`, tambahkan email tim:

```php
$superAdminEmails = [
    'admin@company.com',
    'dev@company.com',
];
```

Lalu:

```bash
php artisan db:seed --class=SuperAdminSeeder
php artisan permission:cache-reset
```

Default password seeder: `password123` — **ganti setelah login pertama**.

---

## Setup role Broker (panel terpisah)

Broker **bukan** user admin. Mereka pakai model `Broker` dan panel `/broker`.

| Aksi | Cara |
|------|------|
| Register broker (UI) | `/broker/register` |
| Register broker (API) | `POST /api/broker/register` |
| Role otomatis | `broker` (guard `broker`) |

Broker **tidak** otomatis bisa akses `/admin`. Itu panel berbeda.

Untuk assign role broker manual:

```bash
php artisan tinker
>>> $broker = App\Models\Broker::where('email', 'broker@example.com')->first();
>>> $broker->assignRole('broker');
```

---

## Mengelola permission (Filament Shield)

Setelah login super admin:

1. **Roles** → `/admin/shield/roles`
2. Buat/edit role → centang permission per resource (Questionnaire, Broker, User, dll.)
3. Assign role ke user lewat resource **Users**

### Regenerate permission (setelah tambah Resource Filament baru)

```bash
php artisan shield:generate --all --panel=admin --ignore-existing-policies
php artisan permission:cache-reset
```

Role `super_admin` akan menerima permission baru jika di-sync ulang:

```bash
php artisan tinker
>>> $role = Spatie\Permission\Models\Role::findByName('super_admin', 'web');
>>> $role->syncPermissions(Spatie\Permission\Models\Permission::where('guard_name', 'web')->get());
>>> app()[Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
```

---

## Troubleshooting

### Masih 403 setelah assign role?

1. **Logout** dari admin: `/admin/logout`
2. Login ulang (session lama tidak punya role baru)
3. Clear cache:
   ```bash
   php artisan permission:cache-reset
   php artisan cache:clear
   ```

### Cek role user

```bash
php artisan tinker --execute="
\$u = App\Models\User::where('email', 'EMAIL_KAMU')->first();
echo 'Roles: ' . \$u?->getRoleNames()->join(', ');
echo PHP_EOL . 'Can admin: ' . (\$u?->hasRole('super_admin') ? 'yes' : 'no');
"
```

### User punya role tapi menu Roles tidak muncul

- Pastikan permission sudah di-generate: `php artisan shield:generate --all --panel=admin`
- Pastikan role `super_admin` punya permission `view_any_role` (super admin via Shield biasanya punya semua permission)

### Register admin ditolak

Normal jika super admin sudah ada. Tambah user lewat **Cara A/B/C** di atas, bukan register publik.

---

## Rekomendasi production

1. **Nonaktifkan register admin** setelah bootstrap — di `AdminPanelProvider.php`:
   ```php
   // Hapus atau comment baris ini:
   // ->registration(AdminRegisterPage::class)
   ```
   Cukup pakai `->login()`.

2. **Jangan** assign role `broker` ke model `User` untuk akses admin — itu role guard `broker` untuk model `Broker`.

3. **Ganti password default** dari seeder.

4. **Backup database** sebelum `shield:generate` di production (command bisa mengubah policies).

5. Prohibit destructive Shield commands di production (opsional) — lihat [dokumentasi Shield](https://filamentphp.com/plugins/bezhansalleh-shield).

---

## Cheat sheet command

```bash
# Setup awal
php artisan migrate
php artisan db:seed --class=ShieldSeeder
php artisan shield:super-admin --user=1 --panel=admin
php artisan permission:cache-reset

# Tambah super admin
php artisan shield:super-admin --user=ID --panel=admin

# Generate permission setelah ada resource baru
php artisan shield:generate --all --panel=admin --ignore-existing-policies

# List user
php artisan tinker --execute="App\Models\User::with('roles')->get()->each(fn(\$u)=>print(\$u->email.' => '.\$u->getRoleNames()->join(', ').PHP_EOL));"
```

---

## File penting di codebase

| File | Fungsi |
|------|--------|
| `config/filament-shield.php` | Konfigurasi Shield (nama role `super_admin`, dll.) |
| `app/Models/User.php` | `canAccessPanel()` — gate akses admin |
| `app/Filament/Pages/Auth/AdminRegisterPage.php` | Register bootstrap (user pertama saja) |
| `database/seeders/ShieldSeeder.php` | Generate permission otomatis |
| `database/seeders/SuperAdminSeeder.php` | Seed user super admin |
| `app/Providers/Filament/AdminPanelProvider.php` | Panel admin + plugin Shield |

---

## Alur onboarding tim baru (checklist)

- [ ] Clone repo & setup `.env`
- [ ] `composer install` && `php artisan migrate`
- [ ] `php artisan db:seed --class=ShieldSeeder`
- [ ] Assign super admin ke 1 orang: `shield:super-admin --user=1 --panel=admin`
- [ ] Login `/admin` → verifikasi menu **Roles** ada
- [ ] Tambah anggota tim via **Users** resource atau `shield:super-admin`
- [ ] (Production) Nonaktifkan `/admin/register`
- [ ] Dokumentasikan kredensial ke tim secara aman (bukan via git)

Jika ada pertanyaan teknis, cek dulu bagian **Troubleshooting** atau jalankan command cek role di atas sebelum report bug.
