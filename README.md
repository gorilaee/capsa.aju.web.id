# Capsa Banting Web Game

Game kartu Capsa Banting real-time 4 pemain berbasis web yang dirancang agar ringan dan kompatibel untuk di-deploy ke **cPanel shared hosting (tanpa akses SSH)**.

---

## Fitur Utama & Milestones
- **Milestone 1 (Database, Lobby & Room Management)**:
  - Multi-Database Support: Mendukung **PostgreSQL** dan **MySQL** (untuk production cPanel), serta **JSON/Mock storage otomatis** (untuk pengujian lokal tanpa memerlukan driver database tambahan).
  - Room Creation & Join: Buat room unik, tautan undangan otomatis, dan maksimal 4 pemain per room.
- **Milestone 2 (Game Engine & Ready Workflow)**:
  - Shuffling & 13-Card Dealing: Pembagian 52 kartu teracak adil ke masing-masing pemain.
  - Starting Player Rule: Deteksi otomatis pemain yang memegang kartu **3 Wajik (3D)** untuk memulai ronde pertama.
  - Host & Ready Status: Tombol siap (Ready) untuk setiap pemain, dan tombol mulai permainan eksklusif untuk Host.
- **Milestone 3 (In-Game UI, Card Validation, Scoring & Leaderboard)**:
  - Rules Engine: Validasi kombinasi kartu (Single, Pair, Three of a Kind, Straight, Flush, Full House, Four of a Kind, Straight Flush).
  - Turn Management: Mainkan kartu (`Play`) yang mengalahkan meja atau lewat (`Pass`).
  - Real-time Polling & Leaderboard: Sinkronisasi meja permainan real-time, pencatatan kemenangan, dan papan skor akhir ronde.

---

## Cara Menjalankan Secara Lokal (Local Testing)

1. **Persyaratan**:
   - PHP 7.4+ atau PHP 8.3+ (sudah terpasang di mesin Anda).

2. **Jalankan Built-in Web Server PHP**:
   Gunakan **absolute path** (jalur absolut) pada flag `-t` agar PHP membaca direktori root dengan benar:
   ```bash
   php7.4 -S localhost:8000 -t /root/workspaces/ai/apps-by-ai/capsa-online
   ```
   *(Atau menggunakan perintah dinamis `pwd`:)*
   ```bash
   php7.4 -S localhost:8000 -t $(pwd)
   ```

3. **Buka di Browser**:
   - Buka `http://localhost:8000`
   - Masukkan nama panggilan dan klik **"Buat Room Baru"**.
   - Salin tautan undangan dan buka di tab/browser lain untuk simulasi bermain bersama teman.

---

## Cara Deploy ke cPanel Shared Hosting (PostgreSQL / MySQL)

1. **Upload Berkas via cPanel File Manager**:
   - Upload seluruh berkas proyek ke `public_html/` di cPanel Anda.

2. **Siapkan Database di cPanel**:
   - **Jika menggunakan PostgreSQL (Direkomendasikan untuk cPanel Anda)**: Buat database PostgreSQL di cPanel PostgreSQL Database Wizard. Jalankan migrasi menggunakan script SQL di `migrations/schema-pgsql.sql`.
   - **Jika menggunakan MySQL**: Buat database MySQL di cPanel, lalu jalankan script SQL di `migrations/schema-mysql.sql`.

3. **Sesuaikan Konfigurasi (`db.php`)**:
   Buka `db.php` di cPanel File Manager dan sesuaikan kredensial database Anda:
   ```php
   $DB_DRIVER = 'pgsql'; // Ubah ke 'mysql' jika menggunakan database MySQL
   $DB_HOST   = 'localhost';
   $DB_PORT   = '5432'; // 5432 untuk PostgreSQL, 3306 untuk MySQL
   $DB_USER   = 'cpanel_db_user';
   $DB_PASS   = 'cpanel_db_password';
   $DB_NAME   = 'cpanel_db_name';
   ```

4. **Selesai!** Game siap diakses melalui domain Anda.
