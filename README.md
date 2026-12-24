# Pictniq Land — Profil & Dokumentasi Repository

<div align="center">
  <p><b>Selamat datang di repository Deprian Putra Janova</b></p>
  <p>Web wisata &amp; sistem pemesanan tiket berbasis CRUD (HTML, CSS, PHP, MySQL)</p>
  <p>
    <a href="http://depictniqland.ifree.page" target="_blank">
      <img src="https://img.shields.io/badge/Live%20Website-depictniqland.ifree.page-ff5722?style=for-the-badge" alt="Live Website">
    </a>
    <a href="https://youtu.be/GANTI_LINK_YOUTUBE_KAMU" target="_blank">
      <img src="https://img.shields.io/badge/Dokumentasi-YouTube-cc0000?style=for-the-badge&logo=youtube&logoColor=white" alt="Video Dokumentasi YouTube">
    </a>
  </p>
</div>

---

## 👨‍💻 Identitas Mahasiswa
- **Nama:** Deprian Putra Janova
- **NPM:** 2514101046
- **Email:** deprian022@gmail.com

---

## 🔗 Tautan Penting
- **Website Live (InfinityFree):** [http://depictniqland.ifree.page](http://depictniqland.ifree.page)
- **Video Dokumentasi YouTube:** [Tonton Dokumentasi Pictniq Land](https://youtu.be/GANTI_LINK_YOUTUBE_KAMU)

---

## ✨ Fitur Utama
- **Beranda (`index.html`)**: *Header* brand, banner visual, dan navigasi aktif antarhalaman.
- **Tentang Kami (`about.html`)**: Profil kawasan wisata, jam operasional, dan peta lokasi dengan penanda area.
- **Landmark Dunia (`landmark.html`)**: Daftar destinasi ikonik dengan fitur filter zona.
- **Galeri Foto (`gallery.html`)**: Grid dokumentasi foto dengan tampilan *lightbox*.
- **Tiket & Jam Buka (`tiket.php`)**: Sinkronisasi paket (Reguler, Piknik VIP, Keluarga), kalkulasi harga + *add-on*, modal QR simulasi, konfirmasi pembayaran (*Lunas*), serta CRUD penuh (`Create`, `Read`, `Update`, `Delete`) ke MySQL.
- **REST/JSON Endpoint (`api/orders.php`)**: Mendukung pengujian koneksi (`?test=1`) dan operasi data pesanan.

---

## 🗄️ Konfigurasi Database (Live)
- **Host:** `sql210.infinityfree.com`
- **Database:** `if0_43767402_pictniq`
- **Tabel Utama:** `orders`

> Catatan keamanan: Jangan menyimpan kredensial sensitif secara terbuka di repository publik; gunakan konfigurasi terpisah/variabel lingkungan bila proyek dikembangkan lebih lanjut.

---

## 📂 Struktur Repository
```text
📦 2514101046
 ┣ 📂 Pengembangan Aplikasi Berbasis Web (PABW)/
 ┃  ┗ 📂 Tugas Pertemuan 3 Membuat User Interface/
 ┃     ┣ 📂 api/
 ┃     ┃  ┣ 📜 db.php
 ┃     ┃  ┗ 📜 orders.php
 ┃     ┣ 📂 img/
 ┃     ┣ 📜 about.html
 ┃     ┣ 📜 gallery.html
 ┃     ┣ 📜 index.html
 ┃     ┣ 📜 landmark.html
 ┃     ┣ 📜 style.css
 ┃     ┗ 📜 tiket.php
 ┗ 📜 README.md
