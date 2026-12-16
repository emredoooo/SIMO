# SIMO — Sistem Informasi Manajemen Optik (Alfa Optik)

Aplikasi manajemen optik **Mobile-First PWA** untuk operasional kasir lewat HP, pantauan owner realtime (Android/iOS/Desktop), manajemen 3 gudang (Pulung Kencana, Penawartama, Gudang Rumah Owner), matriks lensa stok SPH/CYL, komisi sales freelance & pegawai, serta bot WhatsApp otomatis berbasis **Node.js Baileys**.

- **Desain UI/UX Figma (Approved Biru `#014AAD` & Logo OA `#FF1616`):**  
  https://www.figma.com/design/7Msy9wRZaFGalFJHAchw1s

---

## Tech Stack
- **Backend & Web App (PWA):** PHP 8.2+ / Laravel 12 (Blade + Tailwind CSS CDN + Alpine.js, Mobile-First Bottom Nav + Desktop Sidebar)
- **Database:** MySQL 8.0 + phpMyAdmin (`http://localhost:8081`)
- **WhatsApp Bot Mini-Service:** Node.js (`wa-bot/`) menggunakan `@whiskeysockets/baileys` + anti-ban queue + fallback `wa.me`
- **Server Produksi:** Linux VM di Proxmox + Docker Compose (`app`, `nginx`, `db`, `phpmyadmin`, `wa-bot`, `cloudflared`) + Cloudflare Tunnel

---

## Alur Kerja GitHub Harian (PC ↔ Laptop ↔ PC Kantor ↔ VM Proxmox)

Setiap selesai bekerja di satu perangkat, selalu push ke GitHub agar perangkat lain tinggal `pull`:

### 1. Pertama kali upload dari PC awal
```bash
git init
git add .
git commit -m "feat: initial SIMO Alfa Optik Phase 1 MVP"
git branch -M main
git remote add origin https://github.com/emredoooo/SIMO.git
git push -u origin main
```

### 2. Mulai kerja di perangkat baru (Laptop / PC Kantor)
```bash
git clone https://github.com/emredoooo/SIMO.git
cd SIMO
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
```
Untuk menyalakan bot WhatsApp lokal:
```bash
cd wa-bot
cp .env.example .env
npm install
npm start
```

### 3. Rutinitas Harian Sebelum & Sesudah Coding
- **Sebelum mulai coding:**
  ```bash
  git pull origin main
  ```
- **Setelah selesai coding / sebelum pindah perangkat:**
  ```bash
  git status
  git add .
  git commit -m "feat/fix: ringkasan perubahan hari ini"
  git push origin main
  ```
> **Catatan:** File `.env` dan folder sesi login WA (`wa-bot/auth_info/`) sengaja di-ignore oleh `.gitignore` agar kredensial server tidak ikut ter-push ke GitHub.

---

## Quick Start Lokal (Laragon / Herd / PHP 8.2+)
1. Copy `.env.example` ke `.env`, sesuaikan konfigurasi database (`DB_CONNECTION=mysql` atau `pgsql`).
2. Jalankan:
   ```bash
   composer install
   php artisan key:generate
   php artisan migrate --seed
   php artisan serve
   ```
3. Jalankan scheduler pengingat kontrol 6 bulan (opsional di lokal):
   ```bash
   php artisan schedule:work
   ```
4. Untuk menjalankan test unit `wa-bot` (tanpa perlu koneksi WhatsApp asli):
   ```bash
   cd wa-bot
   node --test test/bot.test.js
   ```

---

## Deployment Produksi (Proxmox Linux VM + Docker + Cloudflare Tunnel)
1. Clone repo ke VM Ubuntu/Debian di Proxmox.
2. Siapkan `.env` dari `.env.example` (atur `DB_HOST=db`, `DB_CONNECTION=mysql`, `DB_PORT=3306`, `WA_BOT_URL=http://wa-bot:3001`, `WA_BOT_API_KEY` yang kuat).
3. Jalankan stack:
   ```bash
   docker compose up -d --build
   docker compose exec app php artisan key:generate
   docker compose exec app php artisan migrate --seed
   ```
4. Arahkan Cloudflare Tunnel (`cloudflared`) ke `http://nginx:80` (atau tambahkan token tunnel di `.env` jika memakai service `cloudflared` di `docker-compose.yml`).
5. Setup cron harian di VM Proxmox untuk backup database otomatis menggunakan `docker/backup-db.sh`:
   ```bash
   0 2 * * * /path/to/simo-alfaoptik/docker/backup-db.sh >> /var/log/simo-backup.log 2>&1
   ```

---

## Akun Demo Hasil Seeder (`php artisan db:seed`)
Semua akun demo menggunakan password: **`password`**

| Peran | Email | Cabang |
|---|---|---|
| Owner | `owner@alfaoptik.id` | Semua Cabang & Gudang |
| Kepala Toko | `rina@alfaoptik.id` | Pulung Kencana |
| Staff Toko | `dedi@alfaoptik.id` | Pulung Kencana |
| Kepala Toko | `sari@alfaoptik.id` | Penawartama |
| Staff Toko | `anton@alfaoptik.id` | Penawartama |
