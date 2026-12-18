# SEHATI — Master Development Governance

> **Smart Telehealth Kiosk Berbasis IoT untuk Skrining Kesehatan Mandiri di Posyandu Pedesaan**  
> Kelompok 2 · Inovasi Sistem Informasi dan Teknologi · S1 Sistem Informasi Universitas Airlangga

| Metadata | Nilai |
| --- | --- |
| File | `SEHATI_MASTER.md` |
| Document version | 1.3 |
| Document status | Final release reconciliation — lihat §51 |
| Last updated | 18 Desember 2026 (WIB) |
| Document owner | Kelompok 2 SEHATI; Valentino sebagai koordinator teknis backend |
| Repository | https://github.com/valentinokevin/SEHATI |
| Classification | Academic demonstration; synthetic data only |
| Implementation status | Protected Preview deployed; technical and live smoke PASS WITH QUALIFICATIONS — lihat §51 |

**Ketentuan penggunaan:** v1.2 mengoreksi PD-21 berdasarkan persetujuan Valentino pada 14 Desember 2026. Implementasi korektif F1.4 telah terintegrasi melalui PR #5 dan lulus local serta remote regression. §50 dan `docs/AUTHENTICATION_CONTRACT.md` menjelaskan kontrak terkini. §50.4 mencatat final repository integration dan otorisasi khusus owner. Bagian historis tetap menjadi bukti bertanggal, bukan instruksi login aktif. Pernyataan status pada v1.2 bersifat historis; status deployment terkini tercatat pada §51. Tidak ada klaim validasi klinis atau persetujuan individual anggota lain.

**Prioritas status terkini:** §51 mengoreksi status implementasi bertanggal pada bagian lama; spesifikasi dan gate historis tetap berlaku.

## Daftar isi

- [51. Final release reconciliation](#sec-51)

- [50. Authentication Refinement — F1.4 (14 Desember 2026)](#sec-50)

- [1. Tata kelola dokumen dan cara penggunaan](#sec-01)
- [2. Identitas proyek](#sec-02)
- [3. Sumber acuan, prioritas keputusan dan rekonsiliasi](#sec-03)
- [4. Final technology stack](#sec-04)
- [5. Prinsip arsitektur sistem](#sec-05)
- [6. Struktur repository](#sec-06)
- [7. Pembagian kerja anggota](#sec-07)
- [8. GitHub collaboration rules](#sec-08)
- [9. Ruang lingkup dan batasan proyek](#sec-09)
- [10. Role dan access control](#sec-10)
- [11. Authentication dan session management](#sec-11)
- [12. Registrasi, scan KTP, dan Dukcapil](#sec-12)
- [13. Patient profile dan data pendukung](#sec-13)
- [14. Kiosk management](#sec-14)
- [15. Alur pemeriksaan kesehatan](#sec-15)
- [16. IoT measurement rules](#sec-16)
- [17. Validasi kualitas pengukuran dan noise](#sec-17)
- [18. Early Warning System (EWS)](#sec-18)
- [19. Penanganan EWS merah dan bantuan segera](#sec-19)
- [20. Jadwal screening dan konsultasi dokter](#sec-20)
- [21. Telemedicine](#sec-21)
- [22. Peninjauan dokter](#sec-22)
- [23. Resep digital](#sec-23)
- [24. Riwayat kesehatan digital](#sec-24)
- [25. Offline mode dan sinkronisasi](#sec-25)
- [26. Integrasi RME dan SATUSEHAT](#sec-26)
- [27. Standardisasi status sistem](#sec-27)
- [28. Database architecture](#sec-28)
- [29. Master dummy data](#sec-29)
- [30. Frontend design governance](#sec-30)
- [31. Pemetaan prototype ke implementasi](#sec-31)
- [32. Sembilan skenario proses utama](#sec-32)
- [33. Frontend-backend integration contract](#sec-33)
- [34. Security dan privacy rules](#sec-34)
- [35. Coding standards](#sec-35)
- [36. Environment dan deployment governance](#sec-36)
- [37. Testing dan quality assurance](#sec-37)
- [38. Roadmap pengembangan](#sec-38)
- [39. Definition of Done](#sec-39)
- [40. Dokumentasi proyek](#sec-40)
- [41. Change management, keputusan final dan gate validasi](#sec-41)
- [42. Aturan penggunaan AI oleh seluruh anggota](#sec-42)
- [43. Glosarium, checklist persetujuan dan pengoperasian dokumen](#sec-43)
- [44. Business Rule Register](#sec-44)
- [45. Boilerplate final dan handoff pengembangan](#sec-45)

---

<a id="sec-01"></a>

## 1. Tata kelola dokumen dan cara penggunaan

**Tujuan.** Single Source of Truth pengembangan bersama. Versi 1.2 mengoreksi identifier autentikasi Warga sesuai keputusan owner. Implementasi dan pengujian lokal F1.4 telah selesai sampai F1.4.6, dengan acceptance teknis owner tercatat pada F1.4.7; integrasi repository masih pending. Status Tested locally tidak sama dengan Merged atau Deployed.

**Cara membaca:** `Approved` = keputusan desain yang ditetapkan; `Pending Validation` = bukti pengujian belum tersedia, bukan pilihan desain yang belum ditentukan; `Superseded` = historis/tidak berlaku. EWS tetap simulasi akademik. Kontrak dan schema awal menjadi baseline; perlu review perubahan melalui PR, bukan diubah sepihak.

**Urutan bekerja:** baca master → cek fase dan task ID → gunakan kontrak → implementasi → uji → review PR → catat bukti. Boilerplate pada §45 disiapkan sekarang; gate F0 belum lulus sebelum instalasi, build, database dan deployment spike berhasil.

> **PERINGATAN:** SEHATI adalah demonstrasi akademik dengan data sintetis. Bukan alat diagnosis, layanan kesehatan nyata, atau pengganti tenaga kesehatan. Semua halaman medis dan resep harus memuat label simulasi yang jelas.

---

<a id="sec-02"></a>

## 2. Identitas proyek

- Nama proyek: SEHATI.
- Nama lengkap: Smart Telehealth Kiosk Berbasis IoT untuk Skrining Kesehatan Mandiri di Posyandu Pedesaan.
- Mata kuliah: Inovasi Sistem Informasi dan Teknologi (ISIT).
- Program studi: S1 Sistem Informasi.
- Fakultas: Fakultas Sains dan Teknologi.
- Universitas: Universitas Airlangga.
- Kelompok: 2.
- Tahun: 2026.
- Jenis proyek: Full-stack web application dengan simulasi perangkat IoT dan layanan kesehatan.
- Target akhir: Website fungsional yang terintegrasi dan berhasil di-deploy sehingga dapat diakses melalui internet.
- Bahasa antarmuka: Bahasa Indonesia.
- Bahasa penamaan kode: Bahasa Inggris.
- Zona waktu operasional: Asia/Jakarta (WIB).
- Repository: https://github.com/valentinokevin/SEHATI

Anggota kelompok:

1. Valentino Kevin Iversen — Backend.
2. Rahmadevi Shetyaning Utamy — Frontend Warga.
3. Isyana Azhara Fajrizqi — Frontend Dokter dan Kader.

Valentino Kevin Iversen bertanggung jawab terhadap seluruh backend dan integrasi. Rahmadevi bertanggung jawab terhadap revisi prototype/frontend Warga; Isyana terhadap revisi prototype/frontend Dokter dan Kader.

Pembagian personal tersebut ditetapkan secara eksplisit pada instruksi terbaru dan berlaku untuk seluruh RTM, roadmap, branch, serta folder.

Catatan publikasi: repository terdeteksi public. NIM sengaja tidak disalin ke versi repository publik; pastikan persetujuan anggota untuk publikasi nama sebelum push. Jangan menambah data pribadi lain.

---

<a id="sec-03"></a>

## 3. Sumber acuan, prioritas keputusan dan rekonsiliasi

### 3.1 Register sumber

| ID | Sumber | Hasil pemeriksaan / status |
| --- | --- | --- |
| SRC-01 | Brief Master Prompt — SEHATI Project Development Governance, 10 Desember 2026 | Dibaca lengkap; keputusan terbaru dan baseline stack. |
| SRC-02 | `Kel02_UTS_ISIT-2.docx`, Kelompok 2, 2026 | Dibaca langsung; Bab II–IV, terutama Tabel 3.4–3.9. Tabel 3.6 (24 baris) dan 3.7 (11 baris) ditranskripsikan dari sel DOCX. |
| SRC-03 | [Figma SEHATI](https://www.figma.com/design/q21e7PqcBcqnHca648pDFZ/Untitled), Page `0:1` Prototype SEHATI | Metadata aktual diperiksa 10 Desember 2026: 30 Warga, 4 Kader, 13 Dokter, serta modal informasi simulasi. Verifikasi kode dan judul frame, bukan uji interaksi. Metadata beberapa layer hanya bernama Text; isi visual lengkap dan token warna belum diverifikasi. Pemeriksaan terarah W18K/W18M menemukan 148/95 dan 185/115; D07 memuat label alergi penisilin/amoksisilin dan resep simulasi. |
| SRC-04 | Figma Page `92:670` SEHATI — PROTOTYPE FINAL (9 PROSES) | Metadata aktual P01–P09 dan urutan frame diperiksa. |
| SRC-05 | Pembahasan terdahulu ISIT Semester 5 dan prompt revisi prototype | Konteks yang dapat ditemukan: konsistensi data/terminologi, OCR + verifikasi identitas, jadwal, resep oleh dokter. Tidak semua percakapan historis atau iterasi desain berhasil diperiksa secara lengkap. |
| SRC-06 | [GitHub SEHATI](https://github.com/valentinokevin/SEHATI) | Metadata repository diperiksa 10 Desember 2026: public, default branch `main`, size 0 KB, izin push/admin dilaporkan tersedia. Pencarian branch mengembalikan daftar kosong; belum ada commit yang diverifikasi. Keberhasilan push belum diuji; tidak ada perubahan repository. |
| SRC-07 | Boilerplate FastAPI terdahulu | Pembahasan terdahulu menyebut FastAPI/SQLAlchemy/PostgreSQL dan hasil tes lama; artefak source code tidak ditemukan dalam sumber yang diperiksa. Jangan membawa hasil tes atau endpoint lama sebagai bukti implementasi Laravel. |
| SRC-08 | Dokumentasi teknis resmi (§36.1) | Pemeriksaan kompatibilitas tingkat dokumentasi, bukan smoke test runtime. |
| SRC-09 | Instruksi terbaru Valentino, 10 Desember 2026 | Pembagian personal final, mandat keputusan teknis AI, permintaan boilerplate keseluruhan. |

### 3.2 Urutan prioritas

1. Keputusan terbaru yang telah ditetapkan eksplisit oleh kelompok.
2. Revisi terbaru prototype dan kebutuhan sistem.
3. Proposal UTS SEHATI.
4. Prototype Figma terbaru.
5. Pembahasan, prototype dan boilerplate lama.
6. Rekomendasi teknis AI.

FastAPI bukan stack utama. Ketika terjadi konflik, buat keputusan bernomor, jangan ubah aturan atau sumber secara diam-diam.

### 3.3 Register konflik dan penanganan

| ID | Konflik / temuan | Penanganan |
| --- | --- | --- |
| CF-01 | Fixture hijau 120/80 mmHg melanggar batas diastolik ≥80 (Tabel 3.6). | Jangan ubah threshold; fixture final 118/76 (PD-16). P02 tetap harus diuji terhadap seluruh aturan. |
| CF-02 | Proposal mendesain gateway lokal dengan EWS offline; Laravel monolith online belum membuktikan kemampuan itu. | Backend adalah canonical engine. Bantuan segera harus dapat ditampilkan lokal; full offline EWS tidak diklaim. PD-17 menetapkan MVP online-only dan gate sinkronisasi F7. |
| CF-03 | Prototype awal memakai identifikasi NIK dan dapat memperlihatkan profil; revisi memerlukan scan dan verifikasi. | OCR dan mock verification terpisah; NIK saja bukan autentikasi. Revisi W03/W04/W28 tanpa membuat halaman baru tanpa persetujuan. |
| CF-04 | Konsultasi langsung di mockup vs screening pagi dan konsultasi sore. | Jadwal terbaru mengikat. Tombol konsultasi sekarang hanya jika tersedia dan sah. Review asynchronous terpisah. |
| CF-05 | Prototype dapat memperlihatkan obat sebagai hasil pemeriksaan; resep hanya dari dokter. | UI menunggu status ISSUED; data sensor tidak pernah mengisi obat. |
| CF-06 | Kode Page 1 W18H/K/M vs Page 2 W18-H/K/M; Page 2 W13-14 vs Page 1 W13. | Gunakan W18H, W18K, W18M dan W13 sebagai canonical code RTM. Alias dicatat, bukan halaman tambahan. |
| CF-07 | Proposal Bab IV menyebut lima perangkat ukur, sementara Bab II–III dan brief menetapkan empat perangkat IoT utama. | Tinggi/panjang badan adalah parameter pendukung (dapat diukur terpisah), bukan output timbangan yang diasumsikan. |
| CF-08 | Batas dewasa ≥180/≥120 berbeda dari remaja >180/>120. | Pertahankan operator proposal per profil. Jangan menyamaratakan. |
| CF-09 | Runtime Vercel PHP bukan dukungan native Laravel. | Tetap target Vercel, gate Fase 0; fallback hosting hanya dengan keputusan kelompok. |
| CF-10 | Riwayat lama menyebut FastAPI dan tes lama. | Superseded; mulai validasi baru untuk Laravel. |
| CF-11 | Repo kosong secara metadata vs struktur target. | Struktur hanya target, belum menyatakan folder tersedia. |
| CF-12 | Aturan kuning bersyarat tanpa pemicu merah vs kebutuhan menyimpan semua temuan. | Simpan kecocokan parameter dan eligibility sebagai temuan; merah tetap prioritas, catat bila syarat warna kuning tidak terpenuhi secara global. Jangan menghilangkan temuan tambahan. Detail evaluasi PD-15. |

### 3.4 Empat revisi baseline

- REV-01: konsistensi identitas, tanggal, nilai, istilah EWS dan status antarframe.
- REV-02: scan KTP, OCR, verifikasi mock Dukcapil, registrasi baru/lama; jalur wali tetap tersedia.
- REV-03: screening 08.00–12.00, jeda 12.00–13.00, konsultasi 13.00–16.00 dengan slot 30 menit dan pencegahan bentrok.
- REV-04: resep digital hanya oleh dokter melalui peninjauan; tidak ada terapi otomatis.

Pengelompokan REV di atas merupakan rekonsiliasi dari brief dan konteks revisi yang tersedia, bukan klaim bahwa setiap perubahan sudah diterapkan ke Figma.

---

<a id="sec-04"></a>

## 4. Final technology stack

Technology stack berikut telah ditetapkan sebagai baseline final dan tidak boleh diganti sepihak.

| Layer | Technology |
|---|---|
| Frontend markup | HTML5 |
| Frontend styling | CSS3 |
| Frontend scripting | Vanilla JavaScript ES6+ |
| UI framework | Bootstrap 5.3 |
| Template engine | Laravel Blade |
| Asset bundler | Vite |
| Backend framework | Laravel 13 |
| Backend language | PHP 8.4 |
| Database engine | PostgreSQL |
| Cloud database hosting | Neon |
| ORM | Laravel Eloquent |
| Database migration | Laravel Migration |
| Dummy data | Laravel Seeder dan Factory |
| Web authentication | Laravel Session Authentication |
| API authentication | Laravel Sanctum |
| Authorization | Laravel Middleware dan Policies |
| Architecture | Modular Monolith — MVC + Service Layer |
| API architecture | REST API |
| API communication | JSON dan Fetch API |
| API testing | Postman |
| Automated testing | PHPUnit |
| Dependency management | Composer dan npm |
| Version control | Git |
| Source code repository | GitHub |
| Application deployment | Vercel |
| Frontend deployment | Vercel melalui aplikasi Laravel yang sama |
| Backend deployment | Vercel melalui aplikasi Laravel yang sama |
| Development environment | Visual Studio Code sebagai rekomendasi |

Ketentuan tambahan:

- Frontend dan backend berada dalam satu project Laravel.
- Tidak membuat aplikasi frontend dan backend terpisah.
- Tidak menggunakan React, Vue.js, Tailwind CSS, FastAPI, Express.js, atau framework tambahan tanpa persetujuan.
- Tidak menggunakan MySQL atau Supabase sebagai database utama.
- Tidak menggunakan dua sistem autentikasi yang berbeda.
- Tidak menggunakan microservices.
- Tidak mewajibkan Redis, Kubernetes, WebSocket, atau infrastruktur kompleks.
- Vite digunakan untuk mengelola dan melakukan build aset frontend, bukan sebagai framework frontend.
- Chart.js dapat digunakan jika diperlukan dan disepakati.
- Docker bersifat opsional untuk pengembangan dan pengujian lokal.
- Library tambahan hanya digunakan jika memiliki kebutuhan yang jelas dan kompatibel dengan deployment.

Gunakan versi dependency yang kompatibel dan dokumentasi resmi terbaru.

Lakukan validasi kompatibilitas Laravel 13, PHP 8.4, PostgreSQL, Vite, dan Vercel pada Fase 0.

Vercel merupakan target deployment yang sudah dipilih, tetapi kompatibilitas runtime PHP dan konfigurasi Laravel belum terbukti pada repository SEHATI. Jangan menganggap Laravel mendapat dukungan deployment native yang sama seperti Next.js.

Apabila terdapat kendala deployment yang tidak dapat diselesaikan secara wajar, dokumentasikan masalah tersebut dan ajukan alternatif hosting Laravel untuk mendapatkan persetujuan kelompok. Jangan mengganti platform deployment secara sepihak.

---

<a id="sec-05"></a>

## 5. Prinsip arsitektur sistem

Gunakan Modular Monolith dengan pola MVC dan Service Layer.

Alur utama aplikasi:

Browser → Laravel Route → Controller → Service → Eloquent Model → PostgreSQL Neon.

Untuk halaman server-rendered:

Database → Eloquent Model → Service → Controller → Blade → HTML pada Browser.

Untuk fitur dinamis:

JavaScript Fetch API → Laravel API Endpoint → Controller → Service → Database → JSON Response → Pembaruan tampilan.

Terapkan prinsip berikut:

- View bertanggung jawab terhadap presentasi.
- Controller menangani request dan response.
- Form Request menangani validasi input.
- Service menangani business logic.
- Model menangani entitas dan relasi database.
- Middleware menangani autentikasi serta pembatasan akses umum.
- Policy menangani otorisasi terhadap resource tertentu.
- Database menjaga integritas, relasi, constraint, dan transaksi.
- Business logic tidak ditulis ulang di JavaScript atau Blade.
- Frontend tidak mengakses Neon secara langsung.
- Laravel menjadi satu-satunya backend aplikasi dan sumber kebenaran business logic.
- Jangan membuat abstraksi berlebihan yang menyulitkan pemula.

### 5.1 Diagram arsitektur target

```mermaid
flowchart LR
  B[Browser Warga Kader Dokter] -->|HTTPS session CSRF| R[Laravel Web Routes]
  I[IoT Simulator] -->|HTTPS token Sanctum| A[API v1]
  B -->|Fetch JSON| A
  R --> C[Controllers]
  A --> C
  C --> S[Services dan Policies]
  S --> M[Eloquent Models]
  M --> N[(PostgreSQL Neon)]
  S --> X[Mock adapters: Dukcapil OCR Video RME]
  C --> V[Blade dan aset Vite]
  V --> B
```

Diagram menggambarkan target online monolith, bukan infrastruktur yang sudah berjalan. Adapter video/OCR dapat diganti setelah validasi; mekanisme penyimpanan lokal dibatasi pada strategi §41 PD-17/27. Pengambilan data tidak langsung dari Neon oleh browser.

---

<a id="sec-06"></a>

## 6. Struktur repository

Gunakan satu repository dan satu project Laravel pada root repository.

Struktur target:

```text
SEHATI/
├── app/
│   ├── Enums/
│   ├── Exceptions/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Web/
│   │   │   └── Api/V1/
│   │   ├── Middleware/
│   │   ├── Requests/
│   │   └── Resources/
│   ├── Models/
│   ├── Services/
│   │   ├── Auth/
│   │   ├── Identity/
│   │   ├── Patient/
│   │   ├── Kiosk/
│   │   ├── Screening/
│   │   ├── IoT/
│   │   ├── EWS/
│   │   ├── Appointment/
│   │   ├── Telemedicine/
│   │   ├── Clinical/
│   │   ├── Emergency/
│   │   ├── MedicalHistory/
│   │   └── Synchronization/
│   ├── Integrations/
│   │   ├── Dukcapil/
│   │   ├── OCR/
│   │   ├── Video/
│   │   └── RME/
│   ├── Policies/
│   └── Providers/
├── bootstrap/
├── config/
├── database/
│   ├── migrations/
│   ├── factories/
│   └── seeders/
├── resources/
│   ├── views/
│   │   ├── layouts/
│   │   ├── components/
│   │   ├── auth/
│   │   ├── warga/
│   │   ├── kader/
│   │   ├── dokter/
│   │   └── errors/
│   ├── css/
│   └── js/
├── public/
│   ├── images/
│   └── icons/
├── routes/
│   ├── web.php
│   ├── api.php
│   └── console.php
├── storage/
├── tests/
│   ├── Feature/
│   └── Unit/
├── docs/
├── .github/
│   └── workflows/
├── .env.example
├── .gitignore
├── artisan
├── composer.json
├── composer.lock
├── package.json
├── package-lock.json
├── vite.config.js
├── phpunit.xml
├── vercel.json
├── README.md
└── SEHATI_MASTER.md
```

Struktur tersebut merupakan target organisasi repository. Folder hanya dibuat apabila dibutuhkan oleh implementasi.

Konfigurasi `vercel.json` dan struktur entry point deployment harus disesuaikan dengan runtime PHP yang benar-benar berhasil diuji.

---

<a id="sec-07"></a>

## 7. Pembagian kerja anggota

Terdapat tiga bidang pekerjaan.

### A. Frontend Warga — Rahmadevi Shetyaning Utamy (FE-A)

Cakupan pekerjaan:

- Revisi prototype 30 halaman Warga (termasuk interaksi permintaan bantuan kader, bukan halaman Kader).
- Layout halaman kios.
- Registrasi dan identifikasi warga.
- Scan KTP.
- Konfirmasi profil.
- Keluhan dan persetujuan pemeriksaan.
- Tampilan panduan perangkat.
- Tampilan hasil pengukuran.
- Penanganan gangguan perangkat.
- Hasil EWS.
- Bantuan kader.
- Pilihan dan jadwal konsultasi.
- Riwayat kesehatan.
- Interaksi JavaScript dengan backend.

### B. Frontend Dokter dan Kader — Isyana Azhara Fajrizqi (FE-B)

Cakupan pekerjaan:

- Revisi prototype 13 halaman Portal Dokter dan 4 halaman Kader.
- Aktivasi kios K01, bantuan K03, penutupan K04, input manual K05.
- Login dokter.
- Dashboard dokter.
- Antrean pemeriksaan.
- Detail pasien.
- Hasil EWS.
- Peninjauan pemeriksaan.
- Form arahan dokter.
- Form resep digital.
- Jadwal konsultasi.
- Video call.
- Rujukan.
- Riwayat dan resume pasien.
- Profil dokter.

### C. Backend — Valentino Kevin Iversen

Cakupan pekerjaan:

- Inisialisasi Laravel.
- Database architecture.
- ERD.
- Migration, Model, Factory, dan Seeder.
- Authentication dan Authorization.
- Web Routes dan API Routes.
- Controller, Form Request, Service, dan Policy.
- Business logic seluruh fitur.
- IoT simulation dan pengolahan data.
- EWS engine.
- Identity verification.
- Appointment management.
- Clinical services.
- Medical history.
- Audit log.
- Security.
- API documentation.
- Automated testing.
- Integrasi frontend-backend.
- Deployment dan final validation.

Pembagian final: FE-A = Rahmadevi (Warga, 30 frame); FE-B = Isyana (Dokter 13 + Kader 4 frame); BE = Valentino. Shared layout, route, config dan kontrak dikoordinasikan oleh Valentino.

Frontend terutama mengerjakan `resources/` dan aset publik.

Backend terutama mengerjakan `app/`, `database/`, `routes/`, `config/`, dan `tests/`.

Perubahan pada shared layout, dependency, route, database schema, API contract, dan konfigurasi deployment harus dikoordinasikan.

---

<a id="sec-08"></a>

## 8. GitHub collaboration rules

Tetapkan workflow GitHub yang sederhana dan aman bagi tiga anggota pemula.

Usulan branch:

```text
main
feature/backend
feature/frontend-warga
feature/frontend-dokter-kader
```

Aturan wajib:

1. Branch `main` menjadi branch stabil dan target deployment.
2. Setiap anggota bekerja pada branch masing-masing.
3. Perubahan besar masuk melalui Pull Request.
4. Jangan melakukan force push ke branch bersama.
5. Jangan menghapus pekerjaan anggota lain.
6. Jangan melakukan commit langsung ke main tanpa kesepakatan.
7. Lakukan sinkronisasi branch sebelum memulai pekerjaan baru.
8. Selesaikan merge conflict dengan anggota yang bertanggung jawab terhadap file tersebut.
9. Jangan melakukan perubahan schema atau API contract secara sepihak.
10. Commit harus fokus pada satu kelompok perubahan.
11. Jangan menyimpan `.env`, password, token, credential, API key, atau data pribadi asli.
12. Commit `composer.lock` dan `package-lock.json` agar dependency konsisten.
13. Jangan commit folder `vendor/` dan `node_modules/`.
14. Jangan menjalankan perintah destruktif terhadap database bersama atau deployment tanpa persetujuan.

Gunakan Conventional Commits secara sederhana:

- `feat:` fitur baru.
- `fix:` perbaikan bug.
- `refactor:` perbaikan struktur kode.
- `docs:` dokumentasi.
- `test:` pengujian.
- `chore:` konfigurasi dan pemeliharaan.
- `style:` perubahan tampilan atau formatting tanpa mengubah business logic.

Sebelum memulai perubahan repository, periksa status repository GitHub dan persetujuan kelompok.

Commit hanya setelah persetujuan dokumen dan kewenangan terverifikasi; catat keberhasilan atau kegagalan aktual.

---

<a id="sec-09"></a>

## 9. Ruang lingkup dan batasan proyek

Empat fitur utama SEHATI berdasarkan proposal adalah:

1. Pemeriksaan Kesehatan Berbasis IoT.
2. Riwayat Kesehatan Digital.
3. Early Warning System (EWS).
4. Telemedicine.

Fitur pendukung mencakup pengelolaan identitas, scan KTP, pengelolaan kios, validasi pengukuran, bantuan kader, penjadwalan konsultasi, peninjauan dokter, resep digital, rujukan, sinkronisasi, dan pengelolaan hak akses.

Website harus berfungsi sebagai demonstrasi digital dari konsep kios kesehatan yang dirancang.

Batasan wajib:

- Proyek merupakan demonstrasi akademik.
- Seluruh data pasien, identitas, dokter, kader, perangkat, dan hasil pemeriksaan harus sintetis.
- Jangan menggunakan NIK atau foto KTP asli.
- Jangan menggunakan data kesehatan asli.
- Jangan mengklaim perangkat telah terkalibrasi, tersertifikasi, atau terintegrasi secara nyata apabila belum diuji.
- Jangan mengklaim EWS telah tervalidasi secara klinis.
- Jangan mengubah SEHATI menjadi sistem diagnosis otomatis.
- Tidak menggunakan machine learning atau generative AI untuk menentukan terapi maupun resep.
- Jangan mengklaim terhubung dengan Dukcapil, SATUSEHAT, rumah sakit, apotek, atau RME nyata apabila hanya menggunakan simulator.
- Fungsi dummy harus tetap memiliki alur, validasi, penyimpanan, dan respons yang benar.
- Website harus menampilkan keterangan bahwa layanan merupakan simulasi dan bukan layanan medis nyata.

Bedakan dengan jelas:

- Fitur yang berfungsi nyata sebagai aplikasi website.
- Fitur yang menggunakan data simulasi.
- Integrasi eksternal yang menggunakan mock adapter.
- Fitur yang masih dalam pengembangan.
- Fitur yang belum diimplementasikan.

Data dummy tidak berarti semua tombol boleh sekadar menampilkan alert atau berpindah halaman tanpa menjalankan fungsi yang sesuai.

---

<a id="sec-10"></a>

## 10. Role dan access control

Terdapat tiga role utama pengguna:

- `WARGA`
- `KADER`
- `DOKTER`

Identitas teknis perangkat IoT dapat menggunakan kredensial API tersendiri tanpa menjadi role manusia keempat.

### WARGA

Hak akses:

- Melakukan registrasi atau identifikasi.
- Mengonfirmasi profil.
- Melakukan pemeriksaan.
- Memberikan persetujuan.
- Mengisi keluhan.
- Melihat hasil pemeriksaan sendiri.
- Meminta bantuan.
- Memilih jadwal konsultasi.
- Melihat arahan dan resep yang diterbitkan dokter.
- Melihat riwayat kesehatan sendiri.
- Memperbarui data profil yang diizinkan.

Pembatasan:

- Tidak dapat melihat data warga lain.
- Tidak dapat mengubah hasil pengukuran yang telah tersimpan.
- Tidak dapat mengubah hasil EWS.
- Tidak dapat menerbitkan resep.
- Tidak dapat mengubah status peninjauan dokter.
- Tidak dapat mengakses Portal Dokter.

### KADER

Hak akses:

- Mengaktifkan dan menutup sesi kios.
- Memeriksa kesiapan perangkat.
- Membantu identifikasi dan registrasi warga.
- Mendampingi pemeriksaan.
- Membantu pengukuran ulang.
- Memasukkan hasil pengukuran manual sesuai kewenangan.
- Menangani permintaan bantuan.
- Membantu penjadwalan.
- Melakukan koordinasi tindak lanjut.

Pembatasan:

- Hanya mengakses kios dan data sesuai lokasi serta kebutuhan pendampingan.
- Tidak dapat menerbitkan resep.
- Tidak dapat menetapkan diagnosis.
- Tidak dapat mengganti hasil EWS secara sepihak.
- Tidak dapat mengakses seluruh riwayat warga tanpa kewenangan.

### DOKTER

Hak akses:

- Mengakses dashboard.
- Melihat antrean pasien yang ditangani.
- Meninjau hasil EWS.
- Melihat profil, keluhan, pengukuran, dan riwayat yang relevan.
- Memberikan arahan.
- Menerbitkan resep digital dummy.
- Menangani konsultasi.
- Menetapkan tindak lanjut dan rujukan.
- Melihat catatan pemeriksaan dalam cakupan kewenangannya.

Pembatasan:

- Tidak dapat mengakses pasien di luar cakupan penugasan.
- Tidak dapat menghapus atau menimpa hasil EWS historis.
- Tidak dapat menghapus hasil sensor asli.
- Tidak dapat menerbitkan resep atas nama dokter lain.

Seluruh pembatasan wajib diterapkan di backend menggunakan Middleware dan Policies, bukan sekadar menyembunyikan tombol frontend.

### 10.1 Matriks otorisasi

Keterangan: ✓ = diizinkan dalam scope; S = terbatas sesuai sesi/penugasan dan kebutuhan; — = ditolak. Otorisasi API dan web sama. Perangkat bukan role manusia.

| Aksi | WARGA | KADER | DOKTER | Scope / policy |
| --- | --- | --- | --- | --- |
| Registrasi dan konfirmasi profil | ✓ | S | — | Diri/wali atau kader kios aktif |
| Ubah profil yang diizinkan | ✓ | S | — | Diri; kader mendampingi sesuai izin; identitas resmi dibatasi |
| Aktivasi / tutup kios | — | ✓ | — | Kios yang ditugaskan |
| Mulai screening / consent | ✓ | S | — | Warga/sesi dan persetujuan yang sah |
| Kirim pengukuran manual | — | ✓ | — | Kader yang mendampingi, audit; hasil asli immutable |
| Lihat hasil EWS | ✓ | S | S | Diri/sesi/penugasan |
| Ubah EWS otomatis | — | — | — | Hanya engine membuat assessment baru |
| Minta bantuan | ✓ | ✓ | S | Sesi atau kasus terkait |
| Tangani bantuan | — | ✓ | S | Lokasi/penugasan |
| Booking atau batal konsultasi | ✓ | S | S | Warga sendiri; kader membantu; perubahan dokter sesuai kewenangan yang disetujui |
| Akses konsultasi | ✓ | S | ✓ | Appointment terkait; kader dukungan operasional, bukan peserta klinis default |
| Review dan arahan | — | — | ✓ | Pasien ditugaskan |
| Terbitkan / koreksi resep | — | — | ✓ | Dokter pemilik resep; audit |
| Rujukan klinis | — | — | ✓ | Dokter penanggung jawab |
| Riwayat kesehatan | ✓ | S | S | Warga autentikasi ulang; kader hanya data yang perlu untuk sesi; dokter penugasan |
| Profil dokter | — | — | ✓ | Milik sendiri |
| Akses audit penuh | — | — | — | Belum ada role administratif; akses teknis terbatas, PD-25 |

---

<a id="sec-11"></a>

## 11. Authentication dan session management

Gunakan Laravel Session Authentication untuk website Blade dengan satu guard `web`. Warga masuk menggunakan NIK sintetis 16 digit + password; Dokter dan Kader menggunakan email sintetis + password. NIK adalah identifier, bukan rahasia atau bukti autentikasi. Login email tidak diizinkan untuk WARGA setelah koreksi diterapkan. Lihat §50 dan PD-21.

Gunakan Laravel Sanctum untuk API yang membutuhkan token, terutama akses perangkat atau simulator IoT.

Aturan:

- Password wajib di-hash.
- Session warga tidak boleh tertukar dengan session kader atau dokter.
- Identitas pengguna ditentukan backend.
- Jangan mempercayai role yang dikirim frontend.
- Lindungi request yang menggunakan session dengan CSRF protection.
- Login memiliki validasi, pembatasan percobaan lintas route, respons kegagalan generik, perlindungan terhadap enumerasi akun dan session regeneration. Jangan flash/log NIK atau password.
- Logout membersihkan session yang relevan.
- NIK saja bukan autentikasi untuk membuka riwayat kesehatan.
- Scan KTP saja bukan bukti kewenangan untuk mengakses seluruh catatan kesehatan.
- Pada kios bersama, identitas dan data warga harus dibersihkan dari tampilan setelah sesi selesai.
- Gunakan password akun aktif untuk autentikasi kembali ketika warga membuka riwayat kesehatan (proof 300 detik; idle session 900 detik).
- Session kader dapat tetap aktif selama operasional kios tanpa membiarkan session warga sebelumnya tetap terbuka.

Untuk deployment Vercel, gunakan session yang disimpan pada database atau penyimpanan eksternal yang sesuai, bukan mengandalkan filesystem lokal permanen.

---

<a id="sec-12"></a>

## 12. Registrasi, scan KTP, dan Dukcapil

Ketentuan ini merupakan revisi terbaru yang wajib diterapkan.

Alur registrasi:

1. Warga memilih identifikasi atau registrasi.
2. Sistem menampilkan penjelasan penggunaan data identitas.
3. Warga atau kader memberikan persetujuan yang sesuai.
4. Kamera atau fitur upload digunakan untuk membaca gambar KTP sintetis.
5. OCR mengekstraksi data identitas.
6. Backend melakukan validasi format.
7. Backend mengirimkan permintaan verifikasi ke Dukcapil Provider Adapter.
8. Provider mengembalikan status verifikasi.
9. Backend memeriksa apakah warga telah terdaftar.
10. Warga lama masuk dengan NIK + password sebelum konfirmasi profil; verifikasi identitas tidak menggantikan login.
11. Warga baru diarahkan ke pelengkapan profil, pembuatan dan konfirmasi password setelah verifikasi sah. Jalur pra-login terbatas pada F2 dengan konteks kios sah, persetujuan, dan transaksi verifikasi yang berumur pendek.
12. Backend menyimpan akun dan profil beridentitas unik secara atomik. Email sintetis internal tidak diminta dari Warga. Login NIK hanya berlaku untuk profil yang terhubung ke akun WARGA. Jangan otomatis login hanya karena OCR/verifikasi berhasil.

Pisahkan tiga proses berikut:

- OCR: pembacaan data dari gambar.
- Identity verification: pencocokan dengan provider.
- Registration: pembuatan data warga pada SEHATI.

OCR yang berhasil tidak otomatis berarti identitas telah diverifikasi oleh pemerintah.

Untuk implementasi akademik:

- Gunakan Mock Dukcapil API yang benar-benar memberikan respons berdasarkan fixture sintetis.
- Sediakan skenario berhasil, tidak ditemukan, data tidak cocok, OCR gagal, timeout, dan provider tidak tersedia.
- Jangan membuat seluruh permintaan selalu berhasil.
- Jangan membuat endpoint resmi Dukcapil fiktif.
- Sediakan interface atau adapter agar integrasi resmi dapat ditambahkan apabila memiliki akses.
- Gunakan OCR yang kompatibel dengan Laravel dan Vercel. MVP menggunakan fixture OCR sintetis melalui mock adapter berlabel. OCR nyata merupakan enhancement, bukan syarat MVP.
- Apabila OCR nyata belum berhasil, beri label secara jelas bahwa pembacaan masih berupa simulasi.

Aturan identitas tambahan:

- Satu identitas tidak boleh menghasilkan profil duplikat.
- Data hasil verifikasi memiliki masa berlaku yang ditetapkan dan didokumentasikan.
- Data sensitif tidak boleh dicatat dalam log biasa.
- Hindari penyimpanan gambar KTP setelah kebutuhan verifikasi selesai.
- Data identitas yang sudah diverifikasi tidak boleh diubah sembarangan.
- Perubahan riwayat kesehatan, alergi, obat rutin, atau informasi pendamping dibedakan dari perubahan identitas resmi.

SEHATI juga melayani bayi dan anak yang belum memiliki KTP. Jangan menjadikan kepemilikan KTP sebagai satu-satunya syarat akses.

Siapkan jalur identifikasi alternatif melalui wali atau petugas dengan ID warga tersendiri. Jangan menyamakan identitas anak dengan identitas wali.

Jalur anak/wali menggunakan ID anak sendiri, wali terautentikasi dan relasi terverifikasi kader; lihat PD-05. Implementasi dan uji otorisasi F2 tetap wajib.

---

<a id="sec-13"></a>

## 13. Patient profile dan data pendukung

Profil warga harus mencakup kebutuhan yang relevan dari proposal.

Kelompok data:

**Identitas:**

- Patient ID.
- Nama.
- Tanggal lahir.
- Usia yang dihitung dari tanggal lahir dan waktu kunjungan.
- Jenis kelamin.
- Informasi wali apabila diperlukan.
- Identitas sintetis yang telah diverifikasi.

**Data kesehatan:**

- Keluhan saat ini.
- Awal dan durasi keluhan.
- Tingkat keparahan.
- Perubahan kondisi.
- Gejala penyerta.
- Tanda bahaya.
- Riwayat penyakit.
- Riwayat pemeriksaan.
- Obat rutin.
- Alergi.
- Kondisi khusus.
- Kehamilan dan masa setelah persalinan apabila relevan.
- Target oksigen individual apabila relevan.
- Pengamatan kader.

Aturan:

- Umur tidak ditulis sebagai angka permanen yang terus digunakan tanpa perhitungan ulang.
- Umur dihitung sesuai tanggal pemeriksaan.
- Tidak semua data memengaruhi EWS dengan cara yang sama.
- Identitas dan persetujuan tidak menentukan warna EWS.
- Riwayat obat dan alergi menjadi konteks dokter, bukan sumber resep otomatis.
- Data yang tidak diketahui dibedakan dari jawaban tidak.
- Jangan mengisi data yang hilang dengan asumsi.

---

<a id="sec-14"></a>

## 14. Kiosk management

Kios memiliki identitas dan lokasi yang jelas.

Fitur:

- Aktivasi kios oleh kader.
- Status operasional.
- Status kesiapan perangkat.
- Status koneksi.
- Sesi screening.
- Sesi konsultasi.
- Permintaan bantuan.
- Penutupan kios.

Aturan:

- Kesiapan perangkat berbeda dari kesiapan jaringan.
- Kios hanya memiliki satu sesi penggunaan aktif pada satu waktu.
- Screening dan konsultasi video melalui kios tidak boleh berlangsung bersamaan.
- Penutupan kios tidak boleh menghilangkan data pemeriksaan yang belum disimpan.
- Sesi tidak boleh diambil alih oleh pengguna baru tanpa penyelesaian atau handover yang tercatat.
- Status perangkat dummy harus diberi label simulasi.
- Permintaan bantuan segera tetap tersedia tanpa bergantung pada jam operasional rutin.
- Jangan menggunakan status online sebagai bukti bahwa seluruh perangkat berfungsi.

Pisahkan status kios, status perangkat, status penggunaan, dan status jaringan.

---

<a id="sec-15"></a>

## 15. Alur pemeriksaan kesehatan

Gunakan alur utama berikut sebagai baseline:

1. Aktivasi kios oleh kader.
2. Beranda warga.
3. Pemilihan status warga.
4. Login NIK + password bagi warga terdaftar, atau registrasi terverifikasi lalu login bagi warga baru; jalur anak melalui wali sah.
5. Konfirmasi profil sesuai otorisasi; akses kesehatan tidak dibuka sebelum autentikasi dan scope terpenuhi.
6. Pengisian keluhan dan pemeriksaan tanda bahaya.
7. Persetujuan pemeriksaan.
8. Pemilihan profil dan rencana pengukuran.
9. Pengukuran tekanan darah.
10. Pengukuran SpO₂ dan denyut nadi.
11. Pengukuran suhu.
12. Pengukuran berat badan serta tinggi atau panjang badan sesuai kebutuhan.
13. Validasi kelengkapan dan kualitas.
14. Pengukuran ulang atau bantuan kader jika diperlukan.
15. Pemrosesan EWS.
16. Penampilan hasil pemeriksaan.
17. Bantuan segera apabila terdapat pemicu merah.
18. Penyimpanan dan sinkronisasi.
19. Peninjauan dokter sesuai kebutuhan.
20. Pilihan konsultasi terjadwal.
21. Arahan dan resep apabila diterbitkan dokter.
22. Penyimpanan riwayat.
23. Penyelesaian serta pembersihan sesi.

Aturan penting:

- Tidak semua profil warga harus menjalani seluruh parameter.
- Tanda bahaya diperiksa sejak awal dan sepanjang sesi.
- Bantuan segera tidak menunggu kelengkapan sensor, persetujuan pemeriksaan rutin, sinkronisasi, atau konsultasi terjadwal.
- Pengolahan data kesehatan rutin dilakukan setelah persetujuan yang sesuai.
- Keluhan yang dikumpulkan sebelum persetujuan rutin dapat ditampung sementara tanpa menyimpan data kesehatan secara permanen.
- Sesi penggunaan kios untuk screening harus dilepas sebelum sesi konsultasi berikutnya.
- Akhir sesi screening berbeda dari akhir keseluruhan tindak lanjut kesehatan.
- Semua catatan terkait satu pemeriksaan menggunakan Visit ID yang sama.

---

<a id="sec-16"></a>

## 16. IoT measurement rules

Empat jenis perangkat utama:

| Perangkat | Parameter | Satuan |
|---|---|---|
| Tensimeter digital | Sistolik dan diastolik | mmHg |
| Pulse oximeter | SpO₂ | % |
| Pulse oximeter | Denyut nadi | bpm |
| Termometer | Suhu | °C |
| Timbangan digital | Berat badan | kg |

Tinggi atau panjang badan:

- Menggunakan satuan cm.
- Dapat berasal dari input manual atau perangkat yang sesuai.
- Merupakan parameter pendukung.
- Jangan mengklaim tinggi badan dihasilkan oleh timbangan apabila perangkat tidak mendukungnya.

IMT merupakan parameter turunan:

IMT = berat badan (kg) / tinggi badan (m)².

Aturan:

- IMT dihitung oleh backend.
- IMT tidak dihitung jika data yang diperlukan belum tersedia.
- Anak menggunakan acuan antropometri sesuai usia dan jenis kelamin.
- Acuan IMT dewasa pada proposal digunakan mulai usia 20 tahun.
- Kehamilan dan kondisi khusus membutuhkan penilaian yang sesuai.
- Tidak menambahkan pemeriksaan gula darah atau proteinuria sebagai hasil perangkat IoT utama.
- Pemeriksaan tambahan yang sudah tercatat pada prototype dibedakan sebagai data eksternal atau input petugas.

Setiap hasil pengukuran harus menyimpan:

- Measurement ID atau Event ID.
- Visit ID.
- Jenis parameter.
- Nilai.
- Satuan.
- Waktu pengukuran.
- Sumber pengukuran.
- Device ID jika relevan.
- Metode pengukuran.
- Status kualitas.
- Alasan kesalahan apabila ada.
- Referensi hasil sebelumnya jika merupakan pengukuran ulang.

Sumber data minimal dibedakan menjadi:

- `IOT`
- `MANUAL`
- `SIMULATED`
- `EXTERNAL`, jika kebutuhan data eksternal diterapkan.

Untuk tahap akademik, gunakan IoT simulator yang mengirimkan data melalui endpoint Laravel dan mengikuti alur validasi yang sama dengan rancangan perangkat nyata.

Frontend tidak boleh menghasilkan angka pemeriksaan secara acak lalu menganggapnya sebagai hasil sensor nyata.

---

<a id="sec-17"></a>

## 17. Validasi kualitas pengukuran dan noise

Sistem harus membedakan hasil pengukuran abnormal dengan hasil pengukuran tidak valid.

Aturan:

- Periksa format, satuan, kelengkapan, identitas kunjungan, dan sumber data.
- Nilai yang tidak masuk akal secara struktural harus ditolak atau ditandai.
- SpO₂ di atas 100% merupakan contoh data yang tidak valid.
- Nilai abnormal yang valid tidak boleh langsung dianggap sebagai noise.
- Kualitas sinyal yang buruk meminta pengukuran ulang.
- Kode kesalahan perangkat harus ditangani.
- Hasil gagal tidak diubah menjadi nol.
- Data kosong tidak diisi dengan rata-rata atau hasil kunjungan lama.
- Pengukuran ulang menghasilkan catatan baru.
- Hasil awal tidak ditimpa atau dihapus.
- Pengulangan tidak dilakukan tanpa batas.
- Apabila gagal berulang, catat parameter sebagai tidak dapat dinilai dan arahkan bantuan kader.
- Data wajib yang belum tersedia menahan pemberian status hijau.
- Data yang tidak diwajibkan profil diberi status tidak diperlukan, bukan normal.

Tetapkan maksimum 2 pengulangan setelah percobaan pertama, timeout 30 detik per percobaan; escalation kader setelah gagal. Konfigurasi terpusat; uji pada F3.

---

<a id="sec-18"></a>

## 18. Early Warning System (EWS)

EWS adalah sistem peringatan dini berbasis aturan yang menilai data pengukuran dan data pendukung.

EWS bukan:

- Sistem diagnosis otomatis.
- Machine learning classifier.
- Generative AI.
- Penjumlahan skor tanpa dasar.
- Sistem pembuat resep.
- Pengganti dokter.

Gunakan terminologi yang konsisten:

| Kategori | Label antarmuka |
|---|---|
| GREEN | Hijau — Pemeriksaan Rutin |
| YELLOW | Kuning — Perlu Peninjauan Dokter |
| RED | Merah — Memerlukan Bantuan Segera |

### 18.1 Logika utama

- Evaluasi setiap variabel yang valid secara terpisah.
- Gunakan aturan yang sesuai dengan usia dan kondisi khusus.
- Evaluasi kombinasi variabel hanya apabila memiliki dasar dari proposal.
- Simpan seluruh pemicu yang ditemukan.
- Tentukan prioritas berdasarkan RED > YELLOW > GREEN.
- Jangan menggunakan rata-rata warna atau voting.
- Tampilkan alasan utama dan seluruh temuan tambahan.
- Temuan kuning tetap ditampilkan meskipun hasil keseluruhan merah.
- Tanda bahaya dapat menghasilkan merah sebelum seluruh pengukuran selesai.
- Status hijau hanya boleh diberikan jika data wajib lengkap, valid, tidak ada pemicu kuning atau merah, serta tidak terdapat kekhawatiran petugas yang belum terselesaikan.
- Jika belum dapat dinilai, gunakan status kelengkapan atau evaluasi tersendiri. Jangan menciptakan warna triase keempat tanpa persetujuan.

### 18.2 Decision table EWS — baseline simulasi

Seluruh 35 baris dari proposal (24 Tabel 3.6, 11 Tabel 3.7) ditranskripsikan langsung. Kolom **Kondisi sumber** dan **Respons sumber** mempertahankan isi sel proposal; kolom usia, operator, threshold dan pengecualian adalah normalisasi teknis untuk review, bukan perluasan aturan. SBP = sistolik, DBP = diastolik, P95 = persentil ke-95. Versi `1.0-demo` adalah label katalog dokumentasi, bukan versi klinis yang disahkan. Dua baris dengan tanda — merupakan konteks pengukuran, bukan kategori EWS. Semua aturan hanya untuk simulasi. **Jangan gunakan untuk layanan medis nyata.**

| Rule ID | Parameter | Usia | Kondisi khusus | Operator | Threshold | Pengecualian / guard | Status | Kondisi sumber / alasan | Respons sumber | Sumber | Validasi klinis | Versi |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| EWS-36-01 | Tekanan darah | ≥18 tahun | Tidak hamil | ≥ OR ≥ | SBP 180 / DBP 120 mmHg | Tanda bahaya: bantuan darurat; tanpa gejala ulang ≥1 menit, jangan menunda bantuan | Merah | Dewasa ≥18 tahun, tidak hamil: sistolik ≥180 atau diastolik ≥120 mmHg. | Bila disertai tanda bahaya, aktifkan bantuan darurat. Tanpa gejala, ulangi setelah ≥1 menit dan hubungi tenaga kesehatan segera jika tetap tinggi. | SRC-02 Tabel 3.6 baris 1 | Belum tervalidasi klinis | 1.0-demo |
| EWS-36-02 | Tekanan darah | Dewasa | Tidak hamil | ≤ dan <; OR | 130 ≤ SBP <180; 80 ≤ DBP <120 mmHg | Tanpa pemicu merah | Kuning | Dewasa tidak hamil: 130 ≤ sistolik <180 atau 80 ≤ diastolik <120 mmHg, tanpa pemicu merah. | Perlu peninjauan tekanan darah. Nilai ≥140 sistolik atau ≥90 diastolik menambah alasan evaluasi, satu pembacaan tidak menetapkan diagnosis. | SRC-02 Tabel 3.6 baris 2 | Belum tervalidasi klinis | 1.0-demo |
| EWS-36-03 | Tekanan darah | Dewasa | Tidak hamil | < OR < | SBP 90 / DBP 60 mmHg | Tanpa tanda bahaya | Kuning | Dewasa tidak hamil: sistolik <90 atau diastolik <60 mmHg, tanpa tanda bahaya. | Tinjau keluhan dan kondisi pengguna. Pembacaan rendah dapat terjadi tanpa gangguan, penurunan respons atau perburukan memicu bantuan segera. | SRC-02 Tabel 3.6 baris 3 | Belum tervalidasi klinis | 1.0-demo |
| EWS-36-04 | Tekanan darah | 1–<13 tahun | Persentil sesuai umur, jenis kelamin, tinggi | > OR > | SBP atau DBP > P95 + 30 mmHg | Referensi dan konfirmasi petugas diperlukan | Merah | Anak 1–<13 tahun: sistolik atau diastolik >30 mmHg di atas persentil ke-95 yang sesuai. | Perlu penilaian segera. Persentil dihitung menurut umur, jenis kelamin, dan tinggi badan, konfirmasi dilakukan petugas. | SRC-02 Tabel 3.6 baris 4 | Belum tervalidasi klinis | 1.0-demo |
| EWS-36-05 | Tekanan darah | 1–<13 tahun | Skrining pediatrik | Mencapai | Ambang tabel skrining pediatrik | Tanpa pemicu merah; <1 tahun penilaian petugas | Kuning | Anak 1–<13 tahun: hasil mencapai ambang skrining pediatrik, tanpa pemicu merah. | Gunakan tabel umur, jenis kelamin, dan tinggi badan untuk evaluasi. Petugas memverifikasi hasil. Bayi <1 tahun memakai penilaian petugas. | SRC-02 Tabel 3.6 baris 5 | Belum tervalidasi klinis | 1.0-demo |
| EWS-36-06 | Tekanan darah | 13–17 tahun | Remaja | > OR > | SBP 180 / DBP 120 mmHg | Tanda bahaya dapat memicu merah di nilai lebih rendah | Merah | Remaja 13–17 tahun: sistolik >180 atau diastolik >120 mmHg. | Memerlukan penilaian segera, termasuk bila belum ada keluhan. Gejala bahaya dapat memicu merah pada nilai yang lebih rendah. | SRC-02 Tabel 3.6 baris 6 | Belum tervalidasi klinis | 1.0-demo |
| EWS-36-07 | Tekanan darah | 13–17 tahun | Remaja | ≥ OR ≥ | SBP 130 / DBP 80 mmHg | Tanpa pemicu merah | Kuning | Remaja 13–17 tahun: sistolik ≥130 atau diastolik ≥80 mmHg, tanpa pemicu merah. | Tinjau menurut klasifikasi remaja, ≥140 atau ≥90 memerlukan evaluasi lebih lanjut. Nilai yang mendekati batas sangat tinggi ditinjau segera. | SRC-02 Tabel 3.6 baris 7 | Belum tervalidasi klinis | 1.0-demo |
| EWS-36-08 | Tekanan darah | Sesuai profil | Kehamilan | ≥ OR ≥ | SBP 160 / DBP 110 mmHg | Jalur obstetri | Merah | Kehamilan: sistolik ≥160 atau diastolik ≥110 mmHg. | Memerlukan penilaian segera dengan jalur obstetri, tanpa menunggu ambang dewasa umum. | SRC-02 Tabel 3.6 baris 8 | Belum tervalidasi klinis | 1.0-demo |
| EWS-36-09 | Tekanan darah | Sesuai profil | Kehamilan | ≤ dan <; OR | 140 ≤ SBP <160; 90 ≤ DBP <110 mmHg | Tanpa tanda bahaya | Kuning | Kehamilan: 140 ≤ sistolik <160 atau 90 ≤ diastolik <110 mmHg, tanpa tanda bahaya. | Hubungkan dengan bidan atau dokter untuk penilaian segera pada layanan, bukan sekadar kontrol rutin. Warna mengikuti rancangan prioritas SEHATI. | SRC-02 Tabel 3.6 baris 9 | Belum tervalidasi klinis | 1.0-demo |
| EWS-36-10 | Denyut nadi | ≥12 tahun | Profil sesuai | < OR > | 60 / 130 bpm | Adaptasi IITT; kondisi khusus ditinjau | Merah | Usia ≥12 tahun: nadi <60 atau >130 bpm. | Tanda vital berisiko memerlukan penilaian segera. Pemetaan seluruh rentang ini menjadi merah adalah adaptasi SEHATI dari IITT. | SRC-02 Tabel 3.6 baris 10 | Belum tervalidasi klinis | 1.0-demo |
| EWS-36-11 | Denyut nadi | <1 tahun | Anak | < OR ≥ | 90 / 180 bpm | Bayi baru lahir penilaian petugas | Merah | Anak <1 tahun: nadi <90 atau ≥180 bpm. | Gunakan acuan usia, kualitas sinyal, dan kondisi anak. Batas atas inklusif dipakai sebagai usulan pengamanan prototipe. | SRC-02 Tabel 3.6 baris 11 | Belum tervalidasi klinis | 1.0-demo |
| EWS-36-12 | Denyut nadi | 1–<5 tahun | Anak | < OR ≥ | 80 / 160 bpm | Profil sesuai | Merah | Anak 1–<5 tahun: nadi <80 atau ≥160 bpm. | Prioritaskan penilaian petugas. Angka nadi anak tidak dibandingkan dengan ambang dewasa. | SRC-02 Tabel 3.6 baris 12 | Belum tervalidasi klinis | 1.0-demo |
| EWS-36-13 | Denyut nadi | 5–<12 tahun | Anak | < OR ≥ | 70 / 140 bpm | Profil sesuai | Merah | Anak 5–<12 tahun: nadi <70 atau ≥140 bpm. | Prioritaskan penilaian petugas dengan mempertimbangkan keadaan saat pengukuran. | SRC-02 Tabel 3.6 baris 13 | Belum tervalidasi klinis | 1.0-demo |
| EWS-36-14 | Denyut nadi | Dewasa | Istirahat | > dan ≤ | 100 < nadi ≤130 bpm | Tanpa pemicu merah | Kuning | Dewasa saat istirahat: nadi >100 sampai 130 bpm, tanpa pemicu merah. | Tinjau aktivitas, keluhan, obat, dan hasil pengulangan. Pemetaan kuning merupakan usulan peninjauan, bukan diagnosis aritmia. | SRC-02 Tabel 3.6 baris 14 | Belum tervalidasi klinis | 1.0-demo |
| EWS-36-15 | SpO₂ | Profil sesuai | Tanpa target individual | < | 92% | Bayi baru lahir/target individual perlu petugas | Merah | SpO₂ <92% pada profil pemeriksaan yang sesuai dan tanpa target oksigen individual. | Memerlukan penilaian segera. Gunakan probe sesuai usia, penilaian bayi baru lahir dan target individual dikonfirmasi petugas. | SRC-02 Tabel 3.6 baris 15 | Belum tervalidasi klinis | 1.0-demo |
| EWS-36-16 | SpO₂ | Profil sesuai | Tanpa target individual | ≤ dan < | 92% ≤ SpO₂ <95% | Tanpa pemicu merah | Kuning | 92% ≤ SpO₂ <95%, tanpa pemicu merah dan tanpa target individual. | Usulan peninjauan pembacaan rendah. Nilai umum orang sehat bukan ambang tunggal bagi semua kondisi. | SRC-02 Tabel 3.6 baris 16 | Belum tervalidasi klinis | 1.0-demo |
| EWS-36-17 | Suhu | Profil sesuai | Metode sesuai | < | 36 °C | Periksa metode dan kondisi | Merah | Suhu <36 °C dengan metode yang sesuai. | Tanda vital berisiko memerlukan penilaian segera. Periksa metode dan kondisi pengguna tanpa menunda bantuan. | SRC-02 Tabel 3.6 baris 17 | Belum tervalidasi klinis | 1.0-demo |
| EWS-36-18 | Suhu | Profil sesuai | Metode sesuai | > | 39 °C | Periksa metode dan kondisi | Merah | Suhu >39 °C dengan metode yang sesuai. | Memerlukan penilaian segera menurut rancangan. Warna ini tidak menetapkan penyebab demam. | SRC-02 Tabel 3.6 baris 18 | Belum tervalidasi klinis | 1.0-demo |
| EWS-36-19 | Suhu | <3 bulan | Bayi | ≥ | 38 °C | Metode sesuai | Merah | Bayi <3 bulan: suhu ≥38 °C. | Aktifkan penilaian medis segera. Demam pada bayi memerlukan batas usia khusus. | SRC-02 Tabel 3.6 baris 19 | Belum tervalidasi klinis | 1.0-demo |
| EWS-36-20 | Suhu | 3–6 bulan | Bayi | ≥ | 39 °C | Usia 3–6 bulan mengikuti sumber; konfirmasi petugas untuk batas yang tidak jelas | Merah | Bayi usia 3–6 bulan: suhu ≥39 °C. | Minta penilaian segera, pemetaan merah merupakan pilihan desain untuk mempercepat kontak petugas. | SRC-02 Tabel 3.6 baris 20 | Belum tervalidasi klinis | 1.0-demo |
| EWS-36-21 | Suhu | Profil sesuai | Hamil atau dalam setahun pascapersalinan | ≥ | 38 °C | Jalur maternal | Merah | Selama kehamilan atau dalam setahun setelah persalinan: suhu ≥38 °C. | Demam menjadi tanda bahaya maternal yang memerlukan penilaian segera. | SRC-02 Tabel 3.6 baris 21 | Belum tervalidasi klinis | 1.0-demo |
| EWS-36-22 | Suhu | Profil sesuai | Demam | ≥ dan ≤ | 38 ≤ suhu ≤39 °C | Tidak memenuhi aturan merah usia/keluhan | Kuning | Suhu ≥38 sampai 39 °C dan tidak memenuhi aturan merah berdasarkan usia atau keluhan. | Perlu peninjauan demam dan gejala penyerta. Pemicu usia bayi selalu diperiksa lebih dahulu. | SRC-02 Tabel 3.6 baris 22 | Belum tervalidasi klinis | 1.0-demo |
| EWS-36-23 | Berat badan | Semua | Alat sesuai usia/kemampuan | Tersedia | kg | Tidak menentukan warna langsung | — | Nilai kilogram tersedia dari timbangan yang sesuai usia dan kemampuan pengguna. | Berat digunakan dalam penilaian antropometri. Satu batas kilogram tidak menentukan warna untuk semua orang. | SRC-02 Tabel 3.6 baris 23 | Belum tervalidasi klinis | 1.0-demo |
| EWS-36-24 | Panjang atau tinggi badan | Semua | Metode, sumber, tanggal tersedia | Tersedia | cm | Tidak menentukan warna langsung | — | Nilai sentimeter tersedia beserta metode, sumber, dan tanggal ukur. | Menjadi masukan antropometri dan acuan tekanan darah anak. Nilai ini tidak langsung diberi warna EWS. | SRC-02 Tabel 3.6 baris 24 | Belum tervalidasi klinis | 1.0-demo |
| EWS-37-01 | Kesadaran | Semua | Observasi | Boolean | Tidak responsif | Tidak menunggu sensor | Merah | Pengguna tidak responsif. | Aktifkan bantuan segera berdasarkan pengamatan, meskipun pengukuran belum lengkap. | SRC-02 Tabel 3.7 baris 1 | Belum tervalidasi klinis | 1.0-demo |
| EWS-37-02 | Keluhan pernapasan | Semua | Keluhan/observasi | OR | Kesulitan bernapas berat; kebiruan sentral | Tidak menunggu SpO₂ | Merah | Kesulitan bernapas berat atau kebiruan sentral. | Respons tidak menunggu angka SpO₂. Pengamatan petugas tetap digunakan. | SRC-02 Tabel 3.7 baris 2 | Belum tervalidasi klinis | 1.0-demo |
| EWS-37-03 | Kejang | Semua | Observasi | Boolean | Kejang aktif | Tidak menunggu sensor | Merah | Kejang aktif. | Jalankan bantuan segera sesuai SOP mitra. | SRC-02 Tabel 3.7 baris 3 | Belum tervalidasi klinis | 1.0-demo |
| EWS-37-04 | Perdarahan | Semua | Observasi | Boolean | Perdarahan banyak | Tidak menunggu sensor | Merah | Perdarahan banyak. | Dahulukan penilaian dan bantuan tanpa menunggu seluruh hasil sensor. | SRC-02 Tabel 3.7 baris 4 | Belum tervalidasi klinis | 1.0-demo |
| EWS-37-05 | Umur dan keluhan | >50 tahun | Keluhan akut | AND (OR) | Umur >50 AND (nyeri dada akut OR nyeri perut akut) | Usia muda tidak membatalkan tanda bahaya lain | Merah | Umur >50 tahun DAN (nyeri dada akut ATAU nyeri perut akut). | Kombinasi mempunyai dasar klinis. Umur lebih muda tidak membatalkan tanda bahaya lain. | SRC-02 Tabel 3.7 baris 5 | Belum tervalidasi klinis | 1.0-demo |
| EWS-37-06 | Keluhan kehamilan atau setelah persalinan | Profil sesuai | Hamil atau dalam setahun pascapersalinan | OR; AND konteks | Sakit kepala berat menetap; perubahan penglihatan; perdarahan banyak | Contoh tanda bahaya, daftar klinis belum lengkap | Merah | Tanda bahaya seperti sakit kepala berat menetap, perubahan penglihatan, atau perdarahan banyak selama kehamilan atau dalam setahun setelah persalinan. | Hubungkan dengan layanan maternal segera. Riwayat kehamilan tidak berhenti diperhatikan setelah persalinan. | SRC-02 Tabel 3.7 baris 6 | Belum tervalidasi klinis | 1.0-demo |
| EWS-37-07 | IMT dewasa | ≥20 tahun | Tidak hamil | < OR ≥ | 18,5 / 25 kg/m² | Tanpa pemicu mendesak | Kuning | Usia ≥20 tahun, tidak hamil: IMT <18,5 atau ≥25 kg/m², tanpa pemicu mendesak. | Peninjauan gizi direncanakan sesuai hasil. Angka IMT sendiri tidak menyatakan keadaan darurat. | SRC-02 Tabel 3.7 baris 7 | Belum tervalidasi klinis | 1.0-demo |
| EWS-37-08 | IMT menurut umur | 5–19 tahun | Acuan umur dan jenis kelamin | < OR > | −2 / +1 SD | Referensi wajib | Kuning | Usia 5–19 tahun: z-score IMT menurut umur <−2 atau >+1 SD. | Gunakan acuan umur dan jenis kelamin. Derajat penyimpangan serta gejala menentukan urgensi peninjauan. | SRC-02 Tabel 3.7 baris 8 | Belum tervalidasi klinis | 1.0-demo |
| EWS-37-09 | Pertumbuhan anak | <5 tahun | Kurva WHO | Memerlukan peninjauan | Indikator pertumbuhan sesuai kurva | Referensi/petugas wajib; tanpa kategori IMT dewasa | Kuning | Usia <5 tahun: indikator panjang/tinggi, berat, atau pertumbuhan memerlukan peninjauan menurut kurva WHO. | Petugas menilai indikator sesuai umur, jenis kelamin, dan metode ukur, jangan memakai kategori IMT dewasa. | SRC-02 Tabel 3.7 baris 9 | Belum tervalidasi klinis | 1.0-demo |
| EWS-37-10 | Keluhan atau riwayat | Semua | Keluhan/riwayat | OR | Belum terjelaskan; memburuk; kebutuhan kontrol belum ditangani | Tanpa pemicu merah; naikkan prioritas jika perlu bantuan | Kuning | Keluhan belum terjelaskan, kondisi memburuk, atau kebutuhan kontrol yang belum ditangani, tanpa pemicu merah. | Tinjauan manusia tetap tersedia untuk temuan yang belum tercakup aturan, prioritas dinaikkan jika kondisi memerlukan bantuan segera. | SRC-02 Tabel 3.7 baris 10 | Belum tervalidasi klinis | 1.0-demo |
| EWS-37-11 | Keseluruhan penilaian | Semua | Penilaian lengkap sesuai profil | AND NOT | Tidak ada pemicu merah/kuning atau kekhawatiran petugas | Kualitas memadai; konfirmasi jalur khusus | Hijau | Penilaian lengkap sesuai profil dan tidak ada pemicu merah, kuning, atau kekhawatiran petugas. | Tindak lanjut rutin sesuai layanan. Konfirmasi petugas tetap dilakukan pada jalur usia atau kondisi khusus. Satu hasil sensor yang baik belum cukup. | SRC-02 Tabel 3.7 baris 11 | Belum tervalidasi klinis | 1.0-demo |

Catatan implementasi:

- Batas numerik asli tidak boleh diubah untuk menyesuaikan fixture. Jika interpretasi usia, operator atau referensi tidak pasti, simpan `not_evaluable` pada status evaluasi terpisah dan arahkan ke petugas. Neonatal, target oksigen individual, pediatrik, dan antropometri memerlukan referensi yang sah. Jangan membuat tabel persentil sendiri.
- Penilaian tanda bahaya diprioritaskan dan tidak menunggu sensor. Untuk pemicu tekanan darah merah tanpa gejala, ulang sesuai aturan sumber tanpa menunda bantuan apabila ada tanda bahaya. Jangan menurunkan hasil historis otomatis.
- Batas inklusif suhu 39 °C pada rentang kuning umum tetap tunduk pada aturan merah bayi/maternal. Makna akhir rentang 3–6 bulan perlu disepakati dalam PD-14/15; jangan mengubah sumber.
- Simpan `matched` per rule dan konteks pengecualian; temuan tambahan tetap ditampilkan walau warna keseluruhan merah. Hijau bukan default; nilai hilang, referensi tidak tersedia, atau kekhawatiran belum selesai menahan hijau.
- Test boundary: untuk setiap nilai batas, uji tepat pada nilai, sedikit di bawah, dan sedikit di atas dengan precision sesuai satuan; uji kedua operand OR sendiri dan bersama, AND semua kombinasi, profil salah, data kosong, kualitas invalid, target individual dan prioritas bersamaan. Test EWS per rule menggunakan ID di atas.

### 18.3 Pengaruh atribut non-IoT

Dokumentasikan secara khusus dampak seluruh atribut non-IoT.

- Umur memilih kelompok aturan.
- Jenis kelamin memilih acuan yang memang memerlukannya.
- Kehamilan dan masa setelah persalinan memilih jalur pemeriksaan khusus.
- Riwayat penyakit memberikan konteks evaluasi.
- Obat rutin dan alergi menjadi konteks peninjauan dokter.
- Keluhan tertentu dapat langsung memicu peringatan.
- Tingkat keparahan tidak otomatis menjadi merah tanpa aturan yang mendukung.
- Tanda bahaya dapat menghasilkan merah meskipun sensor belum lengkap.
- Identitas, NIK, ID kunjungan, dan persetujuan tidak memengaruhi warna EWS.

Contoh pemicu tanda bahaya dari proposal:

- Pengguna tidak responsif.
- Kesulitan bernapas berat atau kebiruan sentral.
- Kejang aktif.
- Perdarahan banyak.
- Umur di atas 50 tahun dan nyeri dada akut atau nyeri perut akut.
- Tanda bahaya maternal sesuai ketentuan proposal.

Pertahankan konteks dan kombinasi syarat sesuai sumber.

### 18.4 Output EWS

Output backend minimal mencakup:

- Visit ID.
- EWS assessment ID.
- Overall level.
- Findings atau daftar pemicu.
- Parameter terkait.
- Rule ID.
- Alasan peringatan.
- Missing data.
- Data quality.
- Required follow-up.
- Rule version.
- Waktu evaluasi.
- Penanda clinical validation.

Simpan hasil EWS historis. Apabila terdapat pengukuran baru atau koreksi yang sah, buat assessment baru tanpa menghilangkan hasil sebelumnya.

Penilaian dokter disimpan terpisah dan tidak menimpa hasil otomatis.

---

<a id="sec-19"></a>

## 19. Penanganan EWS merah dan bantuan segera

Aturan:

- Peringatan merah tampil segera.
- Jangan menunggu seluruh hasil sensor.
- Jangan menunggu jaringan internet.
- Jangan menunggu peninjauan dokter.
- Jangan meminta warga menunggu slot konsultasi sore sebagai respons utama terhadap tanda bahaya.
- Sediakan akses bantuan kader.
- Catat waktu, alasan, status, dan tindak lanjut bantuan.
- Rujukan dan keputusan medis berada pada tenaga kesehatan yang berwenang.
- Jangan mengklaim telah menghubungi ambulans, IGD, atau fasilitas kesehatan nyata apabila masih simulasi.

Untuk demo website, tampilkan respons darurat yang jelas dan konsisten dengan proposal, tanpa memberikan diagnosis otomatis atau menyatakan bahwa pertolongan nyata telah dikirimkan.

**Guard offline (rancangan, PD-17):** tampilkan kontrol bantuan lokal yang tetap dapat dipakai tanpa panggilan server (misalnya instruksi memanggil kader secara langsung); jangan menyatakan permintaan tercatat/terkirim sebelum ada konfirmasi. Jika halaman belum pernah dimuat atau rule engine server tidak terjangkau, tidak boleh mengklaim evaluasi otomatis offline. Gate Fase 4/7 menguji mode yang benar-benar tersedia; jika offline EWS belum dibangun, catat deviasi terhadap konsep proposal dan batas demonstrasi.

---

<a id="sec-20"></a>

## 20. Jadwal screening dan konsultasi dokter

Ketentuan ini merupakan revisi terbaru yang telah ditetapkan.

### 20.1 Jam operasional

Gunakan zona waktu Asia/Jakarta (WIB).

| Waktu | Layanan |
|---|---|
| 08.00–12.00 | Screening |
| 12.00–13.00 | Jeda dan pergantian sesi layanan |
| 13.00–16.00 | Konsultasi dokter melalui kios |

Screening rutin hanya dapat dimulai mulai pukul 08.00 dan sebelum pukul 12.00.

Konsultasi melalui kios hanya dapat dijadwalkan pada slot yang telah tersedia.

### 20.2 Slot konsultasi

Durasi setiap konsultasi adalah 30 menit.

Enam slot harian:

1. 13.00–13.30.
2. 13.30–14.00.
3. 14.00–14.30.
4. 14.30–15.00.
5. 15.00–15.30.
6. 15.30–16.00.

Kapasitas teoritis adalah enam sesi per kios dan dokter yang tersedia dalam satu hari.

Hari operasional mingguan, hari libur, dan ketersediaan dokter perlu ditetapkan secara terpisah. Jangan menganggap dokter selalu tersedia setiap hari.

### 20.3 Pencegahan bentrok

Backend wajib mencegah:

- Screening dan konsultasi pada kios yang sama secara bersamaan.
- Dua konsultasi pada dokter yang sama dalam slot yang sama.
- Dua konsultasi pada kios yang sama dalam slot yang sama.
- Dua reservasi yang bertumpang tindih untuk warga yang sama.
- Pemesanan di luar jam layanan.
- Pemesanan slot yang sudah terisi.
- Penggunaan kios oleh pengguna lain ketika sesi masih aktif.

Gunakan database transaction, constraint, dan locking yang sesuai dengan PostgreSQL.

Pengecekan frontend saja tidak cukup.

Aturan pemesanan:

- Slot tersedia harus berasal dari backend.
- Frontend tidak menentukan sendiri bahwa slot masih kosong.
- Backend menghitung waktu selesai berdasarkan durasi 30 menit.
- Backend melakukan pengecekan ulang ketika booking dikonfirmasi.
- Jika terjadi konflik, kembalikan respons konflik dan muat ulang daftar slot.
- Pembatalan yang sah dapat membuka kembali slot sesuai status booking.
- Sesi screening harus ditutup atau di-handover sebelum kios digunakan untuk konsultasi.
- Screening yang belum selesai pada pukul 12.00 tidak boleh dihapus paksa.
- Kader harus menyelesaikan atau menangani sesi yang masih aktif.
- Konsultasi tidak boleh dimulai jika kios masih digunakan.
- Simpan catatan keterlambatan atau konflik.

Target screening 20 menit + buffer 5 menit (bukan batas penghentian paksa), hari Senin–Jumat jika kalender tersedia, pembatalan warga hingga 30 menit sebelum slot, no-show dicatat setelah 10 menit oleh kader/dokter. PD-06/07/08; uji F5.

Peninjauan hasil oleh dokter secara asynchronous dibedakan dari konsultasi video melalui kios. Jangan menyamakan semua aktivitas dokter dengan jadwal penggunaan kios.

Jadwal tidak membatasi penanganan tanda bahaya.

Baseline teknis untuk mencegah race condition (Approved design): materialisasi slot WIB ke timestamp UTC, gunakan transaksi dan lock baris slot/resource secara deterministik, lalu lakukan constraint reservasi dokter, kios, dan warga pada status aktif. Gunakan interval setengah terbuka `[start_at, end_at)` agar slot berurutan tidak bertabrakan. Uji dua koneksi PostgreSQL yang memesan secara bersamaan; salah satu harus menerima 409. Jangan hanya memakai pemeriksaan sebelum insert. Detail schema/lock PD-11/12.

---

<a id="sec-21"></a>

## 21. Telemedicine

Telemedicine mencakup:

1. Peninjauan hasil pemeriksaan oleh dokter.
2. Pemberian arahan.
3. Penerbitan resep apabila diperlukan.
4. Pilihan konsultasi video call.
5. Tindak lanjut atau rujukan.

Aturan:

- Konsultasi video merupakan pilihan warga.
- Tidak semua pemeriksaan membutuhkan video call.
- Jangan menjanjikan dokter selalu tersedia.
- Konsultasi melalui kios mengikuti slot 30 menit yang telah ditetapkan.
- Tombol konsultasi sekarang hanya boleh tersedia jika memang memenuhi ketentuan jadwal, ketersediaan dokter, dan penggunaan kios.
- Informasi ketersediaan harus berasal dari backend.
- Warga dapat meninggalkan kios setelah screening dan kembali sesuai jadwal konsultasi.
- Hubungkan konsultasi dengan Visit ID.
- Simpan status jadwal dan catatan konsultasi.
- Pisahkan status review dokter dari status video call.

Implementasi video call nyata dapat menggunakan provider yang kompatibel dengan deployment apabila waktu dan kemampuan kelompok memungkinkan.

Jika belum diimplementasikan, gunakan simulasi sesi konsultasi dengan label yang jelas dan jangan menampilkan video palsu sebagai koneksi dokter nyata.

---

<a id="sec-22"></a>

## 22. Peninjauan dokter

Portal Dokter harus menampilkan:

- Ringkasan antrean.
- Prioritas EWS.
- Identitas pasien sesuai kewenangan.
- Hasil pengukuran.
- Kualitas data.
- Keluhan.
- Riwayat penyakit.
- Obat rutin.
- Alergi.
- Riwayat pemeriksaan.
- Status sinkronisasi.
- Status peninjauan.
- Jadwal konsultasi.

Aturan:

- Antrean memprioritaskan merah sebelum kuning sesuai konteks tindak lanjut.
- Dokter hanya mengakses pasien yang ditugaskan.
- Dokter dapat memulai review.
- Dokter memasukkan arahan secara manual.
- Dokter menentukan tindak lanjut.
- Dokter dapat menyatakan perlunya penilaian langsung atau rujukan.
- Dokter dapat memperbarui arahan dengan catatan dan waktu yang dapat ditelusuri.
- Hasil EWS otomatis tidak ditimpa oleh hasil review dokter.
- Penilaian dokter dan hasil EWS memiliki provenance masing-masing.

---

<a id="sec-23"></a>

## 23. Resep digital

Ini merupakan revisi terbaru yang wajib diterapkan.

**Resep obat hanya boleh diterbitkan oleh dokter.**

Aturan mutlak:

- EWS tidak membuat resep.
- Generative AI tidak membuat resep.
- Model tidak merekomendasikan obat secara otomatis.
- Kader tidak menerbitkan resep.
- Warga tidak menerbitkan resep.
- Frontend tidak menerbitkan resep tanpa validasi backend.
- Jangan mengisi obat, dosis, atau instruksi terapi berdasarkan hasil sensor secara otomatis.
- Jangan mewajibkan setiap pemeriksaan menghasilkan resep.

Alur:

1. Dokter membuka hasil pemeriksaan pasien yang ditugaskan.
2. Dokter melakukan peninjauan.
3. Dokter memilih apakah resep diperlukan.
4. Dokter mengisi formulir resep secara manual.
5. Backend memvalidasi data dan kewenangan dokter.
6. Dokter memberikan konfirmasi penerbitan.
7. Backend menyimpan resep dengan identitas dokter.
8. Warga melihat resep yang telah diterbitkan.
9. Resep masuk riwayat pemeriksaan.

Data resep minimal mencakup:

- Prescription ID.
- Patient ID atau referensi pasien.
- Visit ID.
- Review ID jika sesuai desain.
- Doctor ID.
- Daftar item obat yang ditulis dokter.
- Instruksi yang ditulis dokter.
- Status.
- Waktu penerbitan.

Pembatalan dan koreksi resep harus memiliki jejak audit.

Semua resep menggunakan data sintetis dan harus diberi label **Simulasi Resep Digital Dokter — Tidak untuk Penebusan**.

---

<a id="sec-24"></a>

## 24. Riwayat kesehatan digital

Riwayat harus menghubungkan seluruh informasi melalui Patient ID dan Visit ID.

Informasi:

- Tanggal pemeriksaan.
- Lokasi kios.
- Hasil pengukuran.
- Status kualitas.
- Hasil EWS.
- Alasan peringatan.
- Peninjauan dokter.
- Arahan dokter.
- Resep apabila ada.
- Konsultasi apabila ada.
- Bantuan dan rujukan.
- Status tindak lanjut.
- Status sinkronisasi.

Aturan:

- Warga hanya melihat riwayat sendiri.
- Dokter melihat riwayat yang berada dalam kewenangannya.
- Data kunjungan yang berbeda tidak boleh tercampur.
- Riwayat tidak boleh mengubah tanggal pengukuran asli.
- Perubahan data harus dapat ditelusuri.
- Data lama tetap dipertahankan sesuai kebijakan retensi yang disepakati.
- Jangan menampilkan hasil pemeriksaan terdahulu sebagai hasil sensor terbaru.

---

<a id="sec-25"></a>

## 25. Offline mode dan sinkronisasi

Proposal SEHATI memperhatikan kemungkinan koneksi internet yang tidak stabil.

Bedakan:

- Data telah tersimpan lokal.
- Data menunggu pengiriman.
- Data sedang dikirim.
- Data telah diterima server.
- Data gagal dikirim.

Rancangan sinkronisasi:

- Setiap kunjungan dan pengukuran memiliki identitas unik.
- Data pengiriman ulang menggunakan ID yang sama.
- Gunakan idempotency agar retry tidak menghasilkan duplikasi.
- Pertahankan waktu pengambilan asli.
- Simpan waktu penerimaan server secara terpisah.
- Catat status dan alasan kegagalan.
- Lakukan pengiriman ulang secara terkendali ketika koneksi kembali.

Jangan mengandalkan filesystem lokal permanen Vercel.

Penyimpanan lokal pada browser atau gateway simulasi merupakan pendekatan yang perlu divalidasi dari sisi keamanan, keterbatasan implementasi, dan pembersihan data pada kios bersama.

Apabila website hanya menampilkan status offline tanpa benar-benar menyimpan dan mengirim ulang data, nyatakan bahwa fitur tersebut masih simulasi UI.

MVP online-first; bantuan lokal statis, tidak ada klaim EWS offline. Implementasi queue F7 sesuai PD-17.

---

<a id="sec-26"></a>

## 26. Integrasi RME dan SATUSEHAT

Gunakan adapter integrasi untuk rancangan pertukaran data.

Pemetaan konseptual dari proposal:

- Patient untuk identitas warga.
- Encounter untuk kunjungan.
- Observation untuk hasil pemeriksaan.
- Device atau metadata untuk sumber pengukuran jika didukung.

Aturan:

- Gunakan mock adapter terlebih dahulu.
- Jangan mengirim data pasien asli.
- Jangan mengklaim integrasi resmi tanpa akses dan pengujian.
- Status diterima server SEHATI berbeda dari status diterima sistem RME.
- Jangan menampilkan status sinkronisasi berhasil sebelum terdapat respons yang sesuai.
- Payload, format, serta autentikasi integrasi resmi hanya ditetapkan berdasarkan dokumentasi resmi dan akses yang sah.

---

<a id="sec-27"></a>

## 27. Standardisasi status sistem

Jangan menggunakan satu field status untuk seluruh aspek pemeriksaan.

Dokumentasikan state machine terpisah untuk:

| Domain | Contoh status |
|---|---|
| Identity verification | Pending, Verified, Failed, Expired |
| Kiosk | Inactive, Active, Maintenance |
| Device readiness | Ready, Disconnected, Error |
| Screening session | Pending, In Progress, Completed, Cancelled |
| Measurement quality | Valid, Retry Required, Unavailable |
| Data completeness | Complete, Incomplete |
| EWS | Green, Yellow, Red |
| Synchronization | Pending, Synced, Failed |
| Doctor review | Pending, In Review, Completed |
| Appointment | Booked, In Progress, Completed, Cancelled |
| Prescription | Draft, Issued, Cancelled |
| Emergency assistance | Requested, Acknowledged, Resolved |
| RME transfer | Not Sent, Pending, Accepted, Failed |

Nama enum baseline dan transisi ditetapkan di §27.1; implementasi bertahap.

Untuk setiap status, definisikan:

- Arti status.
- Kondisi awal.
- Transisi yang diperbolehkan.
- Role yang dapat melakukan transisi.
- Kondisi yang menyebabkan perubahan.
- Respons apabila transisi tidak valid.
- Label yang ditampilkan frontend.

Gunakan satu enum backend sebagai sumber kebenaran.

Frontend tidak boleh membuat enum berbeda yang memiliki makna bertentangan.

### 27.1 State machine baseline final (PD-12)

Huruf kapital di bawah adalah enum baseline; frontend mengambil label dan allowed actions dari backend. Setiap panah adalah transisi yang ditetapkan, selain itu tolak 409 jika state tidak cocok; 403 jika actor tidak berwenang, 422 untuk input invalid. Label Indonesia ditulis berurutan sesuai daftar enum. Pembaruan dilakukan secara atomik dan dicatat bila relevan. Implementasi transisi dan tests dilakukan sesuai fase.

| Domain | Initial | Transisi yang diperbolehkan / pemicu | Actor | Label UI |
| --- | --- | --- | --- | --- |
| Identity verification | PENDING | PENDING → VERIFIED / FAILED (respons provider); VERIFIED → EXPIRED (masa berlaku); FAILED/EXPIRED → PENDING (request baru) | Service verifikasi; warga/kader mulai ulang | Menunggu, terverifikasi, gagal, kedaluwarsa |
| Kiosk | INACTIVE | INACTIVE → ACTIVE (aktivasi); ACTIVE → INACTIVE (tidak ada sesi aktif/handover); INACTIVE ↔ MAINTENANCE | Kader sesuai lokasi | Nonaktif, aktif, pemeliharaan |
| Device readiness | DISCONNECTED | DISCONNECTED ↔ READY; READY/DISCONNECTED → ERROR; ERROR → READY/DISCONNECTED setelah pemeriksaan | Simulator/service, kader konfirmasi | Terputus, siap, gangguan |
| Connectivity | UNKNOWN | UNKNOWN/ONLINE/OFFLINE saling berubah berdasarkan observasi | Service/client status koneksi | Belum diketahui, terhubung, offline |
| Kiosk occupancy | FREE | FREE → SCREENING / CONSULTATION (reserve); SCREENING/CONSULTATION → FREE (selesai/handover tercatat) | Service dengan lock; kader/dokter sesuai sesi | Kosong, screening, konsultasi |
| Screening | PENDING | PENDING → IN_PROGRESS → COMPLETED; PENDING/IN_PROGRESS → CANCELLED (alasan dan data dipertahankan) | Warga/kader/service | Menunggu, berlangsung, selesai, dibatalkan |
| Measurement quality | RETRY_REQUIRED | Penilaian event → VALID / RETRY_REQUIRED / UNAVAILABLE; hasil ulang event baru, bukan overwrite | Service, kader sesuai hak | Perlu ulang, memadai, tidak dapat dinilai |
| Completeness | INCOMPLETE | INCOMPLETE ↔ COMPLETE bila data/rencana berubah; rekam snapshot historis | Service | Belum lengkap, lengkap |
| EWS evaluation | NOT_EVALUATED | NOT_EVALUATED → PARTIAL / EVALUATED; PARTIAL → EVALUATED; assessment baru jika perubahan | EWS service | Belum dinilai, sebagian, sudah dinilai |
| EWS level | null | Assessment baru → RED/YELLOW/GREEN jika rule memenuhi; null bila belum ada level yang sah; tidak overwrite | EWS service | Belum dapat dinilai (status, bukan warna), merah, kuning, hijau |
| Synchronization | LOCAL_SAVED | LOCAL_SAVED → PENDING → SENDING → SYNCED / FAILED; FAILED → PENDING setelah retry sah | Sync service | Tersimpan lokal, menunggu, mengirim, diterima server, gagal |
| Doctor review | PENDING | PENDING → IN_REVIEW → COMPLETED; koreksi sebagai revisi baru dengan audit | Dokter ditugaskan | Menunggu, ditinjau, selesai |
| Appointment | BOOKED | BOOKED → IN_PROGRESS → COMPLETED; BOOKED → CANCELLED; BOOKED → NO_SHOW setelah 10 menit (kader/dokter, audit) | Warga/kader sesuai hak booking, dokter/service untuk sesi | Dipesan, berlangsung, selesai, dibatalkan, tidak hadir |
| Prescription | DRAFT | DRAFT → ISSUED (dokter konfirmasi); DRAFT/ISSUED → CANCELLED (alasan); koreksi sebagai versi baru | Dokter berwenang | Draf, diterbitkan, dibatalkan |
| Emergency assistance | REQUESTED | REQUESTED → ACKNOWLEDGED → RESOLVED (catat tindak lanjut) | Warga/kader/service request; kader/dokter tangani sesuai scope | Diminta, diterima, ditangani |
| RME transfer | NOT_SENT | NOT_SENT → PENDING → ACCEPTED / FAILED; FAILED → PENDING | Mock adapter/service | Belum dikirim, menunggu, diterima mock RME, gagal |

---

<a id="sec-28"></a>

## 28. Database architecture

Gunakan PostgreSQL melalui Neon sebagai database utama.

Rancang database berdasarkan kebutuhan fitur, bukan berdasarkan jumlah halaman prototype.

Kelompok entitas yang perlu dievaluasi:

- Users.
- Patient Profiles.
- Doctor Profiles.
- Kader Profiles atau penugasan kader.
- Kiosks.
- Devices.
- Kiosk Sessions.
- Identity Verifications.
- Patient Guardians.
- Patient Health Profiles.
- Consents.
- Visits.
- Visit Symptoms.
- Measurements.
- EWS Assessments.
- EWS Findings.
- Doctor Reviews.
- Appointments.
- Resource Locks atau mekanisme reservasi setara.
- Consultation Records.
- Prescriptions.
- Prescription Items.
- Assistance Requests.
- Referrals.
- Synchronization Records.
- Audit Logs.

Daftar entitas tersebut belum merupakan schema final. Lakukan normalisasi dan evaluasi kebutuhan agar tabel tidak berlebihan.

Aturan database:

- Gunakan penamaan tabel dan kolom `snake_case`.
- Gunakan primary key yang konsisten.
- Rekomendasikan strategi ID yang sederhana tetapi mendukung sinkronisasi dan idempotency.
- Gunakan foreign key dan constraint.
- Hindari duplikasi profil pasien.
- Gunakan unique constraint untuk data yang membutuhkan keunikan.
- Gunakan index untuk pencarian dan relasi penting.
- Simpan waktu secara konsisten, direkomendasikan UTC, dengan penyajian jam operasional dalam WIB.
- Gunakan tipe numeric yang sesuai untuk hasil pengukuran.
- Hindari field yang menyimpan angka sekaligus satuan dalam satu string.
- Gunakan null untuk data yang memang belum tersedia, bukan nol sebagai placeholder.
- Gunakan transaksi untuk operasi terkait yang harus berhasil bersama.
- Hindari menghapus data historis secara tidak sengaja.
- Perubahan schema wajib melalui Migration.

Jangan membuat atau mengubah tabel cloud secara manual tanpa migration yang sesuai.

Buat ERD dan data dictionary sebagai dokumen turunan setelah rancangan disetujui.

### 28.1 ERD konseptual baseline (Approved design; bukan bukti migration selesai)

```mermaid
erDiagram
  USERS ||--o| PATIENT_PROFILES : owns
  USERS ||--o| DOCTOR_PROFILES : owns
  USERS ||--o{ KADER_ASSIGNMENTS : assigned
  KIOSKS ||--o{ KADER_ASSIGNMENTS : covers
  KIOSKS ||--o{ DEVICES : contains
  KIOSKS ||--o{ KIOSK_SESSIONS : hosts
  PATIENT_PROFILES ||--o{ PATIENT_GUARDIANS : has
  PATIENT_PROFILES ||--o{ VISITS : has
  PATIENT_PROFILES ||--o{ IDENTITY_VERIFICATIONS : verifies
  PATIENT_PROFILES ||--o{ PATIENT_HEALTH_PROFILES : versions
  VISITS ||--o{ CONSENTS : records
  VISITS ||--o{ VISIT_SYMPTOMS : records
  VISITS ||--o{ MEASUREMENTS : contains
  VISITS ||--o{ EWS_ASSESSMENTS : evaluates
  EWS_ASSESSMENTS ||--o{ EWS_FINDINGS : contains
  VISITS ||--o{ DOCTOR_REVIEWS : reviewed
  DOCTOR_PROFILES ||--o{ DOCTOR_REVIEWS : writes
  VISITS ||--o{ APPOINTMENTS : schedules
  KIOSKS ||--o{ APPOINTMENTS : reserves
  DOCTOR_PROFILES ||--o{ APPOINTMENTS : serves
  APPOINTMENTS ||--o{ CONSULTATION_RECORDS : documents
  VISITS ||--o{ PRESCRIPTIONS : has
  DOCTOR_REVIEWS ||--o{ PRESCRIPTIONS : supports
  PRESCRIPTIONS ||--o{ PRESCRIPTION_ITEMS : includes
  VISITS ||--o{ ASSISTANCE_REQUESTS : requests
  VISITS ||--o{ REFERRALS : may_have
  VISITS ||--o{ SYNCHRONIZATION_RECORDS : tracks
```

Rancangan relasi perlu dievaluasi pada Fase 1; pasien anak dapat memiliki profil tanpa akun login sendiri, akses melalui relasi wali yang sah. Identitas verification yang belum cocok profil memerlukan relasi nullable atau staged record. Pertimbangkan UUID untuk event/visit yang dibentuk offline, unique idempotency key, dan primary key lain yang konsisten. Event yang dikirim ulang dengan key sama dan payload berbeda tidak boleh overwrite; tolak konflik. Audit log mencatat actor, target, aksi, timestamp, correlation ID dan ringkasan aman, bukan data sensitif mentah. Jadwal, status sesi dan relasi penugasan dokter perlu constraint khusus. Rancangan data dictionary lengkap merupakan deliverable Fase 1.

---

<a id="sec-29"></a>

## 29. Master dummy data

Seluruh anggota harus menggunakan sumber data dummy yang konsisten.

Sediakan Laravel Seeder dan Factory sebagai sumber utama, bukan hardcoded data yang berbeda pada setiap halaman.

### Skenario A — Siti Aminah, EWS Kuning

Baseline data prototype:

- Nama: Siti Aminah.
- Tanggal lahir: 12 Mei 1968.
- Usia saat kunjungan referensi: 58 tahun.
- Tanggal pemeriksaan referensi: 8 Oktober 2026.
- Jenis kelamin: Perempuan.
- Lokasi: Kios Anjungan, Dusun Citarum.
- Tekanan darah: 148/95 mmHg.
- SpO₂: 96%.
- Denyut nadi: 105 bpm.
- Suhu: 36,8 °C.
- Berat badan: 62,4 kg.
- Tinggi badan: 156 cm.
- IMT sekitar 25,6 kg/m².
- Riwayat hipertensi sebagai riwayat yang sudah tercatat, bukan diagnosis baru EWS.
- Obat rutin tercatat dalam fixture revisi terdahulu: Amlodipine 5 mg; alergi tercatat: penisilin (termasuk amoksisilin). Ini data sintetis riwayat, bukan instruksi penggunaan obat atau resep baru. Verifikasi ulang konsistensi antarframe sebelum seeding.
- Hasil EWS: Kuning.

### Skenario B — Sugeno, EWS Merah

Baseline data prototype:

- Nama: Sugeno.
- Usia referensi: 64 tahun.
- Jenis kelamin: Laki-laki.
- Lokasi: Kios Mekarwangi.
- Tekanan darah: 185/115 mmHg.
- SpO₂: 89%.
- Denyut nadi: 112 bpm.
- Berat badan: 40,4 kg.
- Tinggi badan: 156 cm.
- IMT sekitar 16,6 kg/m².
- Keluhan: Nyeri dada menjalar, keringat dingin, dan sesak napas.
- Suhu tidak tersedia jika belum terdapat data yang disepakati.
- Hasil EWS: Merah.

### Skenario C — Warga EWS Hijau

Gunakan fixture hijau yang terpisah dari Siti Aminah dan Sugeno.

Baseline pengukuran simulasi:

- Tekanan darah final fixture: 118/76 mmHg (120/80 dari prototype lama dipakai sebagai regression test kuning).
- SpO₂: 98%.
- Nadi: 78 bpm.
- Suhu: 36,5 °C.
- Berat badan: 55 kg.
- Tinggi badan: 158 cm.
- IMT sekitar 22,0 kg/m².

**Konflik yang telah diselesaikan pada tingkat desain:** pada Tabel 3.6 proposal, diastolik ≥80 mmHg dapat memicu kuning untuk dewasa tidak hamil. Dengan demikian, fixture 120/80 tidak boleh langsung ditetapkan sebagai hijau.

Koreksi fixture ditetapkan 118/76 mmHg. P02 harus memiliki profil nonhamil dewasa yang lengkap dan semua hasil valid; hijau hanya setelah evaluasi rule engine. Data asli 120/80 menjadi kasus uji batas kuning.

Jangan mengubah threshold EWS agar menyesuaikan data demo.

### Dokter mitra

Baseline:

- Nama: dr. Farhan Ramadhan, Sp.PD.
- Fasilitas kesehatan simulasi: Puskesmas Kecamatan Citarum Raya.

Pertahankan konsistensi identitas, gelar, dan profil di seluruh halaman.

### Ketentuan dummy data

- Seluruh identitas harus sintetis.
- Gunakan nomor identitas dummy yang tidak berasal dari warga nyata.
- Jangan menggunakan password asli.
- Data demo harus berasal dari Seeder atau fixture bersama.
- Jangan hardcode ID database pada tampilan.
- Usia dihitung berdasarkan tanggal lahir dan tanggal pemeriksaan.
- Data historis prototype tetap dapat memakai tanggal referensi.
- Booking aktif menggunakan tanggal yang sesuai waktu demo atau test clock yang dikonfigurasi.
- Jangan hardcode seluruh sistem pada tanggal 8 Oktober 2026.
- Pastikan satu Visit ID menampilkan nilai yang sama pada dashboard, hasil screening, detail dokter, dan riwayat.
- Jangan mengarang hasil peninjauan atau resep yang belum diterbitkan dalam alur demo.

---

<a id="sec-30"></a>

## 30. Frontend design governance

Gunakan prototype Figma terbaru sebagai sumber desain.

Aturan:

- Pertahankan identitas visual SEHATI.
- Pertahankan tema hijau kebiruan.
- Gunakan Bootstrap 5.3 sebagai UI framework.
- Gunakan CSS custom untuk mengikuti prototype.
- Gunakan shared layout dan reusable Blade components.
- Gunakan Blade partial jika komponen digunakan berulang.
- Tetapkan warna, typography, spacing, border radius, ikon, dan status badge secara terpusat.
- Jangan mencampurkan desain antaranggota tanpa kesepakatan.
- Jangan membuat halaman redundan.
- Gunakan bahasa Indonesia yang sederhana.
- Sediakan ukuran tombol yang sesuai penggunaan kios touchscreen.
- Perhatikan kontras, keterbacaan, aksesibilitas, dan navigasi.
- Jangan mengandalkan warna saja untuk menjelaskan EWS.
- Sediakan loading, empty state, validation error, network error, success state, dan confirmation state.
- Gunakan `@vite` untuk aset yang dikelola Vite.
- Gunakan Blade escaping yang aman.
- Jangan menyimpan kredensial backend pada JavaScript.
- Jangan menulis ulang aturan EWS atau penjadwalan di frontend.

Gunakan layout yang sesuai untuk layar kios dan dashboard dokter. Responsivitas desktop, tablet, atau perangkat lain ditetapkan berdasarkan kebutuhan penggunaan.

Jangan menambah fitur atau halaman baru tanpa alasan kebutuhan dan koordinasi.

---

<a id="sec-31"></a>

## 31. Pemetaan prototype ke implementasi

Requirement Traceability Matrix berikut menggunakan 47 frame unik yang diverifikasi melalui metadata Figma Page 1. `FE-A` = Rahmadevi (Warga), `FE-B` = Isyana (Dokter dan Kader), `BE` = Valentino. Kode `REQ-*` dan `TC-*` stabil untuk pelacakan. Nama route, Blade, Controller, Service dan API adalah **baseline desain final**, belum bukti implementasi; prefix semua endpoint dinamis `/api/v1` (ditulis relatif di tabel). `§` merujuk domain business rules pada §44. Satu route dapat menerima parameter jenis pengukuran; level hasil berasal dari assessment backend, bukan input/URL. Jangan buat file duplikat. `TC-*` menguji render, aksi utama, validasi/otorisasi, dan state terkait, dengan bukti hasil. Status Scaffold berarti shell tersedia; implementasi business logic Not Started; metadata tidak membuktikan fitur berfungsi.

| Requirement ID | Figma code / node | Nama aktual Page 1 | Role | Fitur | Rule section / ID range | Blade view (baseline) | Named route (baseline) | Controller | Service module | API / web | Entitas | Test case | Status | Owner |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| REQ-W01 | W01 (`116:238`) | Beranda SEHATI | WARGA | Kiosk | §14: BR-KIOSK-001–017; §20: BR-SCHEDULE-001–021 | resources/views/warga/home.blade.php | warga.home | Web/HomeController | Kiosk | Web form / GET Blade | Kiosks | P01,P02,P08; TC-W01 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W02 | W02 (`116:489`) | Pilih Status Pengguna | WARGA | Identity | §12: BR-IDENT-001–018 | resources/views/warga/identity/choose.blade.php | warga.identity.choose | Web/IdentityController | Identity | Web form / GET Blade | Kiosk Sessions | P01,P02; TC-W02 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W03 | W03 (`116:541`) | Identifikasi Warga | WARGA | Identity | §11: BR-AUTH-001–013; §12: BR-IDENT-001–018 | resources/views/warga/identity/identify.blade.php | warga.identity.identify | Web/IdentityController | Identity | POST /identity/verifications | Identity Verifications, Patient Profiles | P01; TC-W03 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W04 | W04 (`116:687`) | Registrasi Baru | WARGA | Identity | §12: BR-IDENT-001–018; §13: BR-PATIENT-001–028 | resources/views/warga/identity/register.blade.php | warga.identity.register | Web/IdentityController | Identity | POST /patients | Patient Profiles, Patient Guardians | P02; TC-W04 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W05 | W05 (`116:844`) | Konfirmasi Profil | WARGA | Patient | §12: BR-IDENT-001–018; §13: BR-PATIENT-001–028 | resources/views/warga/profile/confirm.blade.php | warga.profile.confirm | Web/PatientController | Patient | Web form / GET Blade | Patient Profiles | P01,P02; TC-W05 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W06 | W06 (`116:988`) | Keluhan dan Bahaya | WARGA | Screening | §13: BR-PATIENT-001–028; §15: BR-SCREEN-001–008; §18: BR-EWS-001–044; §19: BR-EMERGENCY-001–009 | resources/views/warga/screening/symptoms.blade.php | warga.screening.symptoms | Web/ScreeningController | Screening/EWS | POST /visits/{visit}/symptoms | Visit Symptoms | P01,P02,P03; TC-W06 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W07 | W07 (`116:1141`) | Persetujuan | WARGA | Screening | §15: BR-SCREEN-001–008 | resources/views/warga/screening/consent.blade.php | warga.screening.consent | Web/ScreeningController | Screening | Web form / GET Blade | Consents | P01,P02; TC-W07 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W08 | W08 (`116:1233`) | Persiapan Pengukuran | WARGA | Screening | §15: BR-SCREEN-001–008; §16: BR-IOT-001–027 | resources/views/warga/screening/plan.blade.php | warga.screening.plan | Web/ScreeningController | Screening | Web form / GET Blade | Visits, Devices | P01,P02; TC-W08 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W10 | W10 (`116:1439`) | Tensimeter | WARGA | Screening | §16: BR-IOT-001–027; §17: BR-QUALITY-001–014 | resources/views/warga/screening/measurement.blade.php | warga.screening.measurement | Web/MeasurementController | IoT | GET /visits/{visit}/measurements | Measurements | P01,P02; TC-W10 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W11 | W11 (`116:1674`) | Oksimeter | WARGA | Screening | §16: BR-IOT-001–027; §17: BR-QUALITY-001–014 | resources/views/warga/screening/measurement.blade.php | warga.screening.measurement | Web/MeasurementController | IoT | GET /visits/{visit}/measurements | Measurements | P01,P02,P09; TC-W11 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W12 | W12 (`116:1912`) | Termometer | WARGA | Screening | §16: BR-IOT-001–027; §17: BR-QUALITY-001–014 | resources/views/warga/screening/measurement.blade.php | warga.screening.measurement | Web/MeasurementController | IoT | GET /visits/{visit}/measurements | Measurements | P01,P02; TC-W12 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W13 | W13 (`116:2163`) | Berat dan Tinggi | WARGA | Screening | §16: BR-IOT-001–027; §17: BR-QUALITY-001–014 | resources/views/warga/screening/measurement.blade.php | warga.screening.measurement | Web/MeasurementController | IoT | GET /visits/{visit}/measurements | Measurements | P01,P02; TC-W13 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W15 | W15 (`116:2461`) | Validasi Hasil | WARGA | Screening | §17: BR-QUALITY-001–014 | resources/views/warga/screening/validate.blade.php | warga.screening.validate | Web/MeasurementController | Screening | GET /visits/{visit}/validation | Measurements, Visits | P01,P02,P09; TC-W15 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W16 | W16 (`116:2683`) | Kendala Sensor | WARGA | Screening | §17: BR-QUALITY-001–014; §19: BR-EMERGENCY-001–009 | resources/views/warga/screening/error.blade.php | warga.screening.error | Web/MeasurementController | IoT | Web form / GET Blade | Measurements, Assistance Requests | P09; TC-W16 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W17 | W17 (`116:2906`) | Pemrosesan EWS | WARGA | EWS | §18: BR-EWS-001–044 | resources/views/warga/ews/processing.blade.php | warga.ews.processing | Web/EwsController | EWS | GET /visits/{visit}/ews | EWS Assessments, EWS Findings | P01,P02,P09; TC-W17 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W18H | W18H (`116:3115`) | EWS Hijau | WARGA | EWS | §18: BR-EWS-001–044 | resources/views/warga/ews/result.blade.php | warga.ews.result | Web/EwsController | EWS | Web form / GET Blade | EWS Assessments, EWS Findings | P02; TC-W18H | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W18K | W18K (`116:3431`) | EWS Kuning | WARGA | EWS | §18: BR-EWS-001–044; §22: BR-REVIEW-001–022 | resources/views/warga/ews/result.blade.php | warga.ews.result | Web/EwsController | EWS | Web form / GET Blade | EWS Assessments, EWS Findings | P01,P04,P09; TC-W18K | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W18M | W18M (`116:3745`) | EWS Merah | WARGA | EWS | §18: BR-EWS-001–044; §19: BR-EMERGENCY-001–009 | resources/views/warga/ews/result.blade.php | warga.ews.result | Web/EwsController | EWS | Web form / GET Blade | EWS Assessments, EWS Findings | P03; TC-W18M | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W20 | W20 (`116:4080`) | Bantuan Darurat | WARGA | Emergency | §19: BR-EMERGENCY-001–009 | resources/views/warga/emergency/help.blade.php | warga.emergency.help | Web/EmergencyController | Emergency | POST /visits/{visit}/assistance | Assistance Requests | P03; TC-W20 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W21 | W21 (`116:4340`) | Status Penyimpanan | WARGA | Synchronization | §25: BR-SYNC-001–013; §26: BR-RME-001–010 | resources/views/warga/sync/status.blade.php | warga.sync.status | Web/SyncController | Synchronization | GET /visits/{visit}/sync | Synchronization Records | P01,P02; TC-W21 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W22 | W22 (`116:4565`) | Status Dokter | WARGA | Clinical | §21: BR-TELE-001–010; §22: BR-REVIEW-001–022 | resources/views/warga/review/status.blade.php | warga.review.status | Web/ReviewController | Clinical | GET /visits/{visit}/review | Doctor Reviews | P01,P04; TC-W22 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W23 | W23 (`116:4891`) | Pilihan Konsultasi | WARGA | Appointment | §20: BR-SCHEDULE-001–021; §21: BR-TELE-001–010 | resources/views/warga/telemedicine/choose.blade.php | warga.telemedicine.choose | Web/AppointmentController | Appointment | Web form / GET Blade | Appointments | P04; TC-W23 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W24 | W24 (`116:5164`) | Jadwal Konsultasi | WARGA | Appointment | §20: BR-SCHEDULE-001–021 | resources/views/warga/appointment/slots.blade.php | warga.appointment.slots | Web/AppointmentController | Appointment | GET /slots; POST /appointments | Appointments, Resource Locks | P04; TC-W24 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W25 | W25 (`116:5550`) | Video Warga | WARGA | Telemedicine | §21: BR-TELE-001–010 | resources/views/warga/telemedicine/session.blade.php | warga.telemedicine.session | Web/ConsultationController | Telemedicine | GET /appointments/{appointment}/session | Appointments, Consultation Records | P04,P06; TC-W25 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W26 | W26 (`116:5856`) | Arahan Dokter | WARGA | Clinical | §22: BR-REVIEW-001–022; §23: BR-RX-001–018 | resources/views/warga/review/instructions.blade.php | warga.review.instructions | Web/ReviewController | Clinical | Web form / GET Blade | Doctor Reviews, Prescriptions | P04,P05; TC-W26 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W27 | W27 (`116:6243`) | Pemeriksaan Selesai | WARGA | Screening | §11: BR-AUTH-001–013; §14: BR-KIOSK-001–017; §15: BR-SCREEN-001–008 | resources/views/warga/screening/finish.blade.php | warga.screening.finish | Web/ScreeningController | Kiosk | Web form / GET Blade | Kiosk Sessions, Visits | P01,P02,P04; TC-W27 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W28 | W28 (`116:6527`) | Verifikasi Riwayat | WARGA | MedicalHistory | §11: BR-AUTH-001–013; §24: BR-HISTORY-001–020 | resources/views/warga/history/verify.blade.php | warga.history.verify | Web/HistoryController | Auth | Web form / GET Blade | Users, Patient Profiles | P08; TC-W28 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W29 | W29 (`116:6545`) | Akun dan Riwayat | WARGA | MedicalHistory | §24: BR-HISTORY-001–020 | resources/views/warga/history/index.blade.php | warga.history.index | Web/HistoryController | MedicalHistory | Web form / GET Blade | Visits | P08; TC-W29 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W30 | W30 (`116:6843`) | Detail Kunjungan | WARGA | MedicalHistory | §24: BR-HISTORY-001–020 | resources/views/warga/history/show.blade.php | warga.history.show | Web/HistoryController | MedicalHistory | Web form / GET Blade | Visits, EWS Assessments, Doctor Reviews | P08; TC-W30 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-W31 | W31 (`116:6887`) | Edit Profil Warga | WARGA | Patient | §12: BR-IDENT-001–018; §13: BR-PATIENT-001–028; §24: BR-HISTORY-001–020 | resources/views/warga/profile/edit.blade.php | warga.profile.edit | Web/PatientController | Patient | Web form / GET Blade | Patient Profiles, Patient Health Profiles | P08; TC-W31 | Scaffold — business logic Not Started | FE-A + BE |
| REQ-K01 | K01 (`116:261`) | Aktivasi Sesi Kader | KADER | Kiosk | §11: BR-AUTH-001–013; §14: BR-KIOSK-001–017; §20: BR-SCHEDULE-001–021 | resources/views/kader/kiosk/activate.blade.php | kader.kiosk.activate | Web/KioskController | Kiosk | Web form / GET Blade | Kiosks, Devices, Kiosk Sessions | P01; TC-K01 | Scaffold — business logic Not Started | FE-B + BE |
| REQ-K03 | K03 (`116:6910`) | Bantuan Kader | KADER | Emergency | §14: BR-KIOSK-001–017; §19: BR-EMERGENCY-001–009 | resources/views/kader/assistance/show.blade.php | kader.assistance.show | Web/AssistanceController | Emergency | GET /kiosks/{kiosk}/assistance | Assistance Requests | P03,P09; TC-K03 | Scaffold — business logic Not Started | FE-B + BE |
| REQ-K04 | K04 (`116:6929`) | Tutup Sesi Kader | KADER | Kiosk | §11: BR-AUTH-001–013; §14: BR-KIOSK-001–017 | resources/views/kader/kiosk/close.blade.php | kader.kiosk.close | Web/KioskController | Kiosk | Web form / GET Blade | Kiosk Sessions | P01,P09; TC-K04 | Scaffold — business logic Not Started | FE-B + BE |
| REQ-K05 | K05 (`116:6948`) | Input Manual | KADER | Screening | §16: BR-IOT-001–027; §17: BR-QUALITY-001–014 | resources/views/kader/measurement/manual.blade.php | kader.measurement.manual | Web/MeasurementController | IoT | POST /visits/{visit}/manual-measurements | Measurements, Audit Logs | P09; TC-K05 | Scaffold — business logic Not Started | FE-B + BE |
| REQ-D01 | D01 (`116:7048`) | Login Dokter | DOKTER | Auth | §10: BR-ACCESS-001–044; §11: BR-AUTH-001–013 | resources/views/dokter/login.blade.php | dokter.login | Web/AuthController | Auth | Web form / GET Blade | Users | P05,P06,P07; TC-D01 | Scaffold — business logic Not Started | FE-B + BE |
| REQ-D02 | D02 (`116:7148`) | Dashboard Dokter | DOKTER | Clinical | §22: BR-REVIEW-001–022 | resources/views/dokter/dashboard.blade.php | dokter.dashboard | Web/DashboardController | Clinical | Web form / GET Blade | Visits, Doctor Reviews, Appointments | P05,P06,P07; TC-D02 | Scaffold — business logic Not Started | FE-B + BE |
| REQ-D03 | D03 (`116:7292`) | Pesan Masuk | DOKTER | Clinical | §22: BR-REVIEW-001–022 | resources/views/dokter/queue/index.blade.php | dokter.queue.index | Web/ReviewController | Clinical | GET /doctor/queue | Visits, EWS Assessments, Doctor Reviews | P05,P07; TC-D03 | Scaffold — business logic Not Started | FE-B + BE |
| REQ-D04 | D04 (`116:7647`) | Detail Kuning | DOKTER | Clinical | §18: BR-EWS-001–044; §22: BR-REVIEW-001–022 | resources/views/dokter/queue/show.blade.php | dokter.queue.show | Web/ReviewController | Clinical | Web form / GET Blade | Visits, EWS Findings | P05; TC-D04 | Scaffold — business logic Not Started | FE-B + BE |
| REQ-D05 | D05 (`116:7879`) | Detail Merah | DOKTER | Clinical | §19: BR-EMERGENCY-001–009; §22: BR-REVIEW-001–022 | resources/views/dokter/queue/show.blade.php | dokter.queue.show | Web/ReviewController | Clinical | Web form / GET Blade | Visits, EWS Findings, Assistance Requests | P07; TC-D05 | Scaffold — business logic Not Started | FE-B + BE |
| REQ-D06 | D06 (`116:8098`) | Peninjauan Dokter | DOKTER | Clinical | §22: BR-REVIEW-001–022 | resources/views/dokter/review/edit.blade.php | dokter.review.edit | Web/ReviewController | Clinical | Web form / GET Blade | Doctor Reviews | P05,P06,P07; TC-D06 | Scaffold — business logic Not Started | FE-B + BE |
| REQ-D07 | D07 (`116:8145`) | Resep Digital | DOKTER | Clinical | §23: BR-RX-001–018 | resources/views/dokter/prescription/edit.blade.php | dokter.prescription.edit | Web/PrescriptionController | Clinical | Web form / GET Blade | Prescriptions, Prescription Items | P05,P06; TC-D07 | Scaffold — business logic Not Started | FE-B + BE |
| REQ-D08 | D08 (`116:8186`) | Jadwal Dokter | DOKTER | Appointment | §20: BR-SCHEDULE-001–021; §21: BR-TELE-001–010 | resources/views/dokter/appointment/index.blade.php | dokter.appointment.index | Web/AppointmentController | Appointment | GET /doctor/appointments | Appointments | P06; TC-D08 | Scaffold — business logic Not Started | FE-B + BE |
| REQ-D09 | D09 (`116:8228`) | Video Call Dokter | DOKTER | Telemedicine | §21: BR-TELE-001–010 | resources/views/dokter/telemedicine/session.blade.php | dokter.telemedicine.session | Web/ConsultationController | Telemedicine | GET /appointments/{appointment}/session | Appointments, Consultation Records | P06; TC-D09 | Scaffold — business logic Not Started | FE-B + BE |
| REQ-D10 | D10 (`116:8265`) | Koordinasi Rujukan | DOKTER | Clinical | §19: BR-EMERGENCY-001–009; §22: BR-REVIEW-001–022 | resources/views/dokter/referral/edit.blade.php | dokter.referral.edit | Web/ReferralController | Clinical | Web form / GET Blade | Referrals | P07; TC-D10 | Scaffold — business logic Not Started | FE-B + BE |
| REQ-D11 | D11 (`116:8312`) | Riwayat Pasien | DOKTER | MedicalHistory | §24: BR-HISTORY-001–020 | resources/views/dokter/history/index.blade.php | dokter.history.index | Web/HistoryController | MedicalHistory | Web form / GET Blade | Patient Profiles, Visits | P05; TC-D11 | Scaffold — business logic Not Started | FE-B + BE |
| REQ-D12 | D12 (`116:8558`) | Resume Kunjungan | DOKTER | MedicalHistory | §24: BR-HISTORY-001–020 | resources/views/dokter/history/show.blade.php | dokter.history.show | Web/HistoryController | MedicalHistory | Web form / GET Blade | Visits, Doctor Reviews, Prescriptions | P05; TC-D12 | Scaffold — business logic Not Started | FE-B + BE |
| REQ-D13 | D13 (`116:8602`) | Edit Profil Dokter | DOKTER | Clinical | §10: BR-ACCESS-001–044; §34: BR-SECURITY-001–028 | resources/views/dokter/profile/edit.blade.php | dokter.profile.edit | Web/DoctorProfileController | Clinical | Web form / GET Blade | Doctor Profiles | P05; TC-D13 | Scaffold — business logic Not Started | FE-B + BE |

**Alias dan revisi:** W18-H/W18-K/W18-M pada Page 2 = W18H/W18K/W18M; W13-14 = W13. Modal `123:580` P1-MODAL::Informasi Aksi Simulasi merupakan komponen bersama, bukan halaman ke-48. W03/W04 perlu revisi scan KTP, W24/D08 penjadwalan, W26/D07 resep; W01/W28 akses riwayat dan identifikasi ulang. W21 dan K04 harus diuji walau tidak menjadi frame eksplisit pada alur P01 Page 2. Penambahan halaman atau perubahan desain substantif memerlukan persetujuan.

BR range merujuk kelompok aturan domain pada §44, bukan berarti semua rule berlaku pada setiap screen; untuk tiap task, BE/FE memilih rule yang relevan dan mencantumkan ID spesifik pada test case. Semua layar juga tunduk pada BR-AUTH, BR-ACCESS, BR-SECURITY dan BR-UI sesuai role dan konteks.

---

<a id="sec-32"></a>

## 32. Sembilan skenario proses utama

Urutan berikut diverifikasi terhadap nama dan frame Page 2. Alias diselaraskan ke Page 1; alur di bawah adalah skenario demo, bukan kebebasan melompati guard. Operasi penyimpanan, penguncian sesi, izin akses dan audit tetap berlaku walau tidak memiliki frame eksplisit. Semua skenario belum dijalankan.

| ID / judul Figma | Urutan frame | Prasyarat | Acceptance end-to-end | Status |
| --- | --- | --- | --- | --- |
| P01 — Pemeriksaan Warga Terdaftar — EWS Kuning | K01 → W01 → W02 → W03 → W05 → W06 → W07 → W08 → W10 → W11 → W12 → W13 → W15 → W17 → W18K → W22 → W27 | Siti; data valid dan consent | Visit tunggal; EWS kuning dari BP/nadi/IMT; review pending; simpan; sesi dilepas. | Not Started |
| P02 — Registrasi Warga Baru — EWS Hijau | W01 → W02 → W04 → W05 → W06 → W07 → W08 → W10 → W11 → W12 → W13 → W15 → W17 → W18H → W27 | Warga sintetis baru; fixture hijau PD-16 | OCR/mock verifikasi, profil unik, data lengkap; 120/80 tidak lulus hijau; koreksi disetujui sebelum lulus. | Not Started |
| P03 — Penanganan EWS Merah — Bantuan Segera | W18M → W20 → K03 | Sugeno atau tanda bahaya dini | Merah walau suhu kosong; bantuan tidak menunggu booking/sync; temuan tambahan tersimpan. | Not Started |
| P04 — Telemedicine Warga — Jadwal & Konsultasi | W18K → W22 → W23 → W24 → W25 → W26 → W27 → W01 | Visit Siti; slot tersedia | Slot sah WIB, booking atomik, sesi screening dilepas; simulasi video berlabel; arahan hanya jika terbit. | Not Started |
| P05 — Dokter — Peninjauan & Resep Digital | D01 → D02 → D03 → D04 → D06 → D07 → D11 → D12 | Dokter ditugaskan | Review terpisah; resep manual opsional; issue menyimpan doctor ID; riwayat sama. | Not Started |
| P06 — Dokter — Konsultasi Video | D01 → D02 → D08 → D09 → D06 → D07 | Appointment P04 | Hanya slot dan dokter sah; catatan konsultasi; resep opsional, bukan otomatis. | Not Started |
| P07 — Dokter — Triase Merah & Koordinasi Rujukan | D01 → D02 → D03 → D05 → D10 → D06 | Kasus merah ditugaskan | Prioritas merah; rujukan mock dengan audit; EWS tidak ditimpa. | Not Started |
| P08 — Warga — Riwayat Pemeriksaan & Edit Profil | W01 → W28 → W29 → W30 → W29 → W31 | Warga yang memiliki visit | Autentikasi ulang; akses orang lain ditolak; profil yang diizinkan saja berubah. | Not Started |
| P09 — Kader — Sensor Gagal & Input Manual | W11 → W16 → K03 → K05 → W15 → W17 → W18K | Sensor gagal; kader ditugaskan | Event gagal tidak ditimpa; manual valid dan provenance; EWS hasil backend; retry/idempotency. | Not Started |

---

<a id="sec-33"></a>

## 33. Frontend-backend integration contract

Walaupun frontend dan backend berada dalam satu Laravel project, tetap buat kontrak integrasi.

Gunakan:

- Web routes untuk halaman Blade.
- Named routes untuk navigasi dan form.
- Controller untuk menyiapkan data Blade.
- API routes untuk kebutuhan dinamis, perangkat IoT, polling, dan integrasi.
- Prefix `/api/v1` untuk API yang digunakan bersama.
- JSON response untuk request API.

Dokumentasikan kontrak setiap fitur:

- Route name.
- HTTP method.
- URL.
- Role.
- Input.
- Validation.
- Response.
- Struktur data yang diberikan ke Blade.
- Error response.
- Status code.
- Business rules.
- Contoh penggunaan dari JavaScript atau Blade.

Gunakan satu standar response yang disepakati dan kompatibel dengan Laravel. Jangan mengubah seluruh format response bawaan secara tidak perlu.

Status code utama:

- 200: Berhasil.
- 201: Resource berhasil dibuat.
- 401: Belum terautentikasi.
- 403: Tidak memiliki kewenangan.
- 404: Resource tidak ditemukan.
- 409: Konflik jadwal atau state.
- 422: Validasi gagal.
- 429: Terlalu banyak request.
- 500: Kesalahan internal.
- 503: Layanan terkait tidak tersedia.

Kontrak baseline §33.1 digunakan; kontrak web login korektif §50 dan `docs/AUTHENTICATION_CONTRACT.md` berlaku setelah acceptance. Detail resource/field diperbarui lewat PR sebelum implementasi terkait.

Jangan menganggap endpoint FastAPI lama otomatis menjadi endpoint Laravel final.

Sediakan dokumentasi OpenAPI atau format API contract yang setara serta Postman Collection.

### 33.1 Kontrak awal dan contoh data (Approved baseline)

Kontrak ini baseline untuk menyelaraskan FE/BE. Gunakan session cookie + CSRF untuk Blade dan Fetch same-origin; token Sanctum terbatas pada klien teknis. Jangan menyimpan token perangkat di browser warga. Endpoint JSON same-origin manusia dipasang di `routes/web.php` dengan prefix `/api/v1` serta session dan CSRF. Endpoint teknis di `routes/api.php` dengan Sanctum. Jangan mematikan CSRF untuk kemudahan demo.

| Fitur / kandidat endpoint /api/v1 | Actor | Input minimum | Output / validasi | Error utama |
| --- | --- | --- | --- | --- |
| POST /identity/verifications | Warga/kader sesi sah | fixture image atau fixture ID; consent | verification_id, status, masked profile; format/scope, provider outcome | 422, 429, 503 |
| POST /patients | Warga/kader | verification_id, profile, guardian jika sesuai | patient_id; verification masih berlaku; uniqueness; wali terpisah | 409, 422 |
| POST /visits | Warga/kader | kiosk_id, patient_id, consent reference | visit_id, plan; jam, occupancy, profile | 409, 422 |
| POST /iot/measurements | Device scoped token | event_id, visit_id, parameter, value, unit, measured_at, device_id, quality | event_id, accepted/duplicate; scope, unit, time, idempotency | 401, 403, 409, 422 |
| POST /visits/{visit}/manual-measurements | Kader | parameter, value, unit, method, reason, prior event | event_id; audit, permission | 403, 409, 422 |
| GET /visits/{visit}/ews | Warga/kader/dokter sesuai scope | Visit ID | level nullable, evaluation_status, findings, missing_data, rule_version | 403, 404 |
| POST /visits/{visit}/assistance | Warga/kader | reason, event_id | request_id/status; no dependency on booking | 409, 503 |
| GET /slots | Warga/kader | date, kiosk, doctor/availability | slot_id, start_at, end_at, available; WIB | 422, 503 |
| POST /appointments | Warga/kader | visit_id, slot_id | appointment_id; locking, slot recheck | 409, 422 |
| GET /appointments/{appointment}/session | Warga/dokter scoped | appointment ID | state, join eligibility, simulated flag | 403, 409 |
| GET /doctor/queue | Dokter | filter status, pagination | assigned visits, priority, review status | 403, 422 |
| POST /doctor/visits/{visit}/reviews | Dokter | instructions, follow_up, review revision | review_id/status; assigned scope | 403, 409, 422 |
| POST /doctor/visits/{visit}/prescriptions | Dokter | review_id, items, explicit confirmation | prescription_id/status; review, actor, audit | 403, 409, 422 |
| GET /visits/{visit}/sync | Actor scoped | visit_id | server state and RME state separately | 403, 404 |
| POST /sync/events | Scoped simulator/gateway | event_id, visit_id, version, payload, original timestamp | accepted/duplicate/conflict; hash or version check | 409, 422, 503 |

Contoh bentuk response konseptual (bukan source code, bukan data medis nyata):

```json
{
  "data": {
    "visit_id": "DEMO-VISIT-01",
    "overall_level": null,
    "evaluation_status": "PARTIAL",
    "findings": [],
    "missing_data": ["temperature"],
    "rule_version": "1.0-demo",
    "clinical_validation": false,
    "simulated": true
  }
}
```

Gunakan Laravel validation error `message` dan `errors` untuk 422; respons konflik 409 harus memuat pesan yang aman dan instruksi refresh/retry. Jangan mengirim stack trace. Format sukses di atas baseline; kontrak aktual per endpoint mendefinisikan jenis field, nullable, enum, authorization, named routes dan Blade view model (`visit`, `measurements`, `assessment`, `allowedActions` sebagai usulan), serta contoh Fetch/form. Validasi perubahan melalui Postman dan Feature tests sebelum FE mengandalkan kontrak.

---

<a id="sec-34"></a>

## 34. Security dan privacy rules

Terapkan prinsip security yang proporsional untuk proyek akademik.

- HTTPS pada deployment.
- Authentication.
- Authorization.
- Password hashing.
- CSRF protection.
- Input validation.
- SQL injection protection melalui parameter binding dan Eloquent.
- XSS protection.
- Rate limiting.
- Pembatasan ukuran serta jenis upload.
- Pembatasan akses terhadap data per pasien.
- Perlindungan IDOR.
- Environment variables.
- Audit log.
- Error handling yang tidak membocorkan data sensitif.

Khusus Neon:

- Koneksi menggunakan SSL/TLS.
- Kredensial database hanya berada di backend.
- Frontend tidak mengakses connection string.
- Jangan membagikan password database melalui repository.
- Gunakan credential dengan kewenangan yang sesuai.
- Pisahkan database atau branch database pengembangan, testing, dan deployment.
- Jangan menjalankan automated testing terhadap database deployment.

Khusus Vercel:

- Gunakan environment variables dari dashboard.
- Gunakan `APP_DEBUG=false` pada deployment.
- Lindungi `APP_KEY`.
- Gunakan secure session configuration.
- Jangan mencatat password, token, NIK, foto identitas, atau isi catatan kesehatan ke log publik.

Audit log mencatat aktivitas penting seperti registrasi, akses relevan, perubahan profil, pengukuran manual, perubahan jadwal, review, penerbitan resep, pembatalan, dan rujukan.

Jangan menggunakan data asli meskipun proteksi teknis sudah tersedia.

---

<a id="sec-35"></a>

## 35. Coding standards

Gunakan standar berikut:

| Aspek | Standar |
|---|---|
| Nama class PHP | PascalCase |
| Nama method | camelCase |
| Nama variable PHP/JS | camelCase |
| Nama tabel database | snake_case |
| Nama kolom database | snake_case |
| Nama enum case | UPPER_SNAKE_CASE |
| Nama file Blade | Konsisten menggunakan lowercase |
| Nama route | Dot notation |
| Pesan antarmuka | Bahasa Indonesia |
| Nama fungsi dan kode | Bahasa Inggris |
| PHP formatting | Laravel Pint / PSR-12 yang sesuai |
| Pengelolaan dependency | Composer dan npm |

Aturan:

- Gunakan penamaan yang deskriptif.
- Gunakan Form Request untuk validasi yang kompleks.
- Gunakan Eloquent Relationship.
- Pisahkan business logic penting ke Service.
- Hindari Controller yang terlalu besar.
- Hindari duplikasi fungsi.
- Jangan hardcode jam layanan di banyak file.
- Jangan hardcode threshold EWS di Blade.
- Gunakan konfigurasi dan rule definitions terpusat.
- Tambahkan komentar untuk keputusan yang tidak jelas, bukan setiap baris kode.
- Gunakan error handling yang konsisten.
- Jangan mengubah format file anggota lain tanpa kebutuhan.
- Jangan menambah dependency tanpa alasan.

Kode harus dapat dipahami mahasiswa pemula, tetapi tetap terstruktur dan dapat dipelihara.

---

<a id="sec-36"></a>

## 36. Environment dan deployment governance

Gunakan tiga lingkungan:

1. Local development.
2. Testing atau preview.
3. Production demonstration.

Database masing-masing harus terisolasi secara memadai.

Gunakan Neon sebagai hosting PostgreSQL.

Gunakan Vercel sebagai target hosting aplikasi Laravel frontend dan backend.

Konfigurasi yang harus didokumentasikan:

- Versi PHP.
- Versi Composer.
- Versi Node.js yang kompatibel dengan Vite.
- Ekstensi PHP yang diperlukan, termasuk `pdo_pgsql`.
- Database connection.
- SSL mode.
- Environment variables.
- Laravel APP_KEY.
- Session driver.
- Cache driver.
- Build command.
- PHP runtime.
- Entry point.
- Static asset handling.
- Vite production build.
- Database migration.
- Seeder data dummy.
- Error handling.
- Health check.

Aturan deployment:

- Uji aplikasi Laravel sederhana pada Vercel sejak Fase 0.
- Uji Blade rendering.
- Uji route.
- Uji production asset build.
- Uji koneksi Neon.
- Uji migration pada database development.
- Uji login dan session antar-request.
- Uji kemampuan upload atau OCR yang dibutuhkan.
- Uji API JSON.
- Uji batas runtime dan penyimpanan sementara.
- Jangan mengandalkan background worker yang selalu berjalan apabila runtime tidak mendukungnya.
- Jangan mengandalkan filesystem lokal permanen.
- Jangan menjalankan migration pada setiap request.
- Jalankan migration sebagai proses release yang terkendali.
- Jangan menjalankan `migrate:fresh` pada database bersama atau deployment.
- Jangan melakukan seeding destruktif pada database deployment.
- Gunakan satu deployment stabil untuk aplikasi Laravel yang sama.

Pastikan hasil deployment dapat diakses melalui URL HTTPS dan seluruh sembilan skenario bisnis dapat diuji.

### 36.1 Validasi dokumentasi teknis (10 Desember 2026)

- [Laravel 13 release notes](https://laravel.com/php/docs/13.x/releases): minimum PHP 8.3, sehingga PHP 8.4 kompatibel di tingkat persyaratan framework. [Laravel deployment](https://laravel.com/php/docs/deployment) menjelaskan persyaratan server dan entry point; verifikasi ekstensi PHP aktual, termasuk PDO PostgreSQL.
- [Laravel Vite](https://laravel.com/php/docs/13.x/vite): integrasi bundling aset Blade; pilih Node sesuai versi Vite dan lockfile yang dipasang, bukan menebak versi. [Sanctum](https://laravel.com/php/docs/sanctum): mendukung cookie/session dan API token; tidak memerlukan autentikasi terpisah untuk manusia.
- [Vercel runtimes](https://vercel.com/docs/functions/runtimes) dan [runtime configuration](https://vercel.com/docs/functions/configuring-functions/runtime): PHP memakai community runtime `vercel-php`, bukan runtime Laravel native. Versi PHP dan ekstensi runtime, build Composer, routing, session, upload serta timeout harus dibuktikan. Jangan menyalin versi contoh konfigurasi tanpa uji.
- [Neon documentation](https://neon.com/docs): PostgreSQL melalui koneksi TLS; endpoint pooled dapat dievaluasi untuk koneksi pendek aplikasi serverless. Uji direct connection untuk migration dan pooled connection untuk request sesuai kompatibilitas transaksi. Kuota aktual akun belum diperiksa.

**Gate teknis:** catat `php -v`, `php -m`, `composer --version`, `node -v`, `npm -v`, hasil build, smoke test HTTP, koneksi PostgreSQL, dan log aman. Jika runtime tidak menyediakan PHP 8.4 atau `pdo_pgsql`, dokumentasikan blocker; evaluasi hosting Laravel alternatif (misalnya Laravel Cloud atau layanan PHP yang mendukung versi tersebut) sebagai Proposed, bukan penggantian otomatis. Jangan melanjutkan pembangunan fitur yang mengandalkan deployment sebelum gate teratasi.

### 36.2 Matriks lingkungan (rancangan)

| Lingkungan | DB | Session/cache | Release |
| --- | --- | --- | --- |
| Local | PostgreSQL development terisolasi | Database session; cache database atau sesuai konfigurasi uji | Git feature branch; data sintetis |
| Testing/preview | DB testing/preview terpisah | Driver yang sama dengan target jika memungkinkan | PR; PHPUnit dan Postman; smoke test |
| Production demo | Neon branch/project khusus demo | Database session; cache yang kompatibel | main setelah approval; controlled migration dan seed non-destruktif |

Jangan menyimpan secret di Markdown, screenshot, atau PR. `.env.example` hanya key dan placeholder; nilai aktual melalui dashboard/environment. Rekomendasi database session wajib diuji lintas invocation; `APP_KEY` konsisten pada satu lingkungan. Vercel tidak diasumsikan sebagai worker daemon atau disk permanen.

---

<a id="sec-37"></a>

## 37. Testing dan quality assurance

Gunakan PHPUnit untuk automated testing dan Postman untuk pengujian API.

Jenis pengujian:

- Unit testing.
- Feature testing.
- Database testing.
- Authentication testing.
- Authorization testing.
- API testing.
- Integration testing.
- End-to-end scenario testing.
- Deployment smoke testing.

Minimal test case wajib:

### Authentication

- Login valid.
- Login gagal.
- Logout.
- Akses tanpa autentikasi.
- Akses role yang salah.
- Akses data pasien lain.
- Pembersihan session warga pada kios bersama.

### Registrasi

- Scan berhasil.
- OCR gagal.
- Identitas dummy ditemukan.
- Identitas tidak ditemukan.
- Data tidak cocok.
- Provider tidak tersedia.
- Registrasi baru.
- Identitas duplikat.
- Pengguna lama.
- Jalur pendamping atau wali.

### Screening dan IoT

- Sesi pemeriksaan berhasil.
- Pemeriksaan tanpa persetujuan ditolak untuk proses rutin.
- Pengiriman data valid.
- Satuan tidak sesuai.
- Data hilang.
- Data abnormal yang valid.
- Gangguan sensor.
- Pengukuran ulang.
- Input manual oleh kader.
- Input manual tanpa kewenangan.
- Duplikasi pengiriman data.
- Kios sedang digunakan pengguna lain.

### EWS

- Skenario hijau dengan seluruh data valid.
- Skenario kuning.
- Skenario merah.
- Kombinasi beberapa pemicu.
- Merah dari data non-IoT.
- Merah meskipun sensor belum lengkap.
- Data belum lengkap tidak menghasilkan hijau.
- Pengguna dengan kondisi khusus.
- Data referensi pediatrik tidak tersedia.
- Pengujian batas setiap threshold.
- Hasil sebelumnya tetap dapat ditelusuri.

### Appointment

- Screening di luar jam layanan ditolak.
- Slot konsultasi valid.
- Slot di luar jam layanan ditolak.
- Durasi 30 menit.
- Slot terisi.
- Double booking dokter.
- Double booking kios.
- Jadwal warga bertabrakan.
- Dua pemesanan simultan.
- Pembatalan.
- Kios masih digunakan screening ketika konsultasi akan dimulai.
- Penanganan merah tidak terhalang jadwal.

### Clinical services

- Dokter yang ditugaskan dapat melakukan review.
- Dokter yang tidak ditugaskan ditolak.
- Kader tidak dapat menerbitkan resep.
- Warga tidak dapat menerbitkan resep.
- Resep hanya diterbitkan setelah proses review yang sesuai.
- Resep memiliki Doctor ID.
- Hasil EWS tetap tersimpan setelah review.
- Riwayat menampilkan resep yang benar-benar diterbitkan.
- Rujukan dan bantuan memiliki status yang dapat ditelusuri.

### Deployment

- Website dapat diakses.
- HTTPS berfungsi.
- Blade berhasil dirender.
- CSS dan JavaScript berhasil dimuat.
- Login berhasil.
- Database Neon dapat diakses.
- API berfungsi.
- Session bertahan sesuai konfigurasi.
- Data tersimpan secara benar.
- Tidak ada credential yang terekspos.
- Sembilan skenario demo dapat dijalankan.

Pengujian SQLite jika digunakan secara lokal tidak menggantikan pengujian PostgreSQL untuk constraint, transaction, dan concurrency.

Jangan menandai pengujian berhasil apabila belum benar-benar dijalankan.

### 37.1 Format evidence pengujian

| Test ID | Requirement / BR | Environment / commit | Fixture | Expected | Actual | Result | Evidence |
| --- | --- | --- | --- | --- | --- | --- | --- |
| TC-W03 | REQ-W03 / BR-IDENT | Belum dijalankan | Identitas sintetis valid | Verifikasi mock sukses dan profil masked | — | Not Started | — |
| TC-EWS-36-01 | EWS-36-01 | Belum dijalankan | Nilai tepat batas dan operand OR | Sesuai rule simulasi | — | Not Started | — |
| TC-BOOK-CONCURRENT | §20 / BR-SCHEDULE | Belum dijalankan | Dua booking slot yang sama | Satu sukses, satu 409 | — | Not Started | — |
| TC-P01–TC-P09 | §32 | Belum dijalankan | Fixture sesuai skenario | Acceptance §32 | — | Not Started | — |

Untuk setiap `REQ-*` di RTM, buat test `TC-*` sesuai role dan aksi; setiap rule EWS punya test boundary atau test predicate, serta test negative/guard. Catat output aktual, bukan hanya screenshot navigasi. CI dapat menjalankan PHPUnit dan build aset pada branch/PR setelah konfigurasi; uji concurrency pada PostgreSQL terpisah. Jangan menyimpan secrets di evidence.

---

<a id="sec-38"></a>

## 38. Roadmap pengembangan

Roadmap ini merupakan rencana kerja; master desain selesai, kerangka kode tersedia, tetapi semua gate teknis belum lulus. §45 mencatat status aktual. Fase 0 merupakan gate sebelum implementasi luas. Fase 1–7 dapat berjalan paralel dengan desain FE menggunakan kontrak per modul yang disepakati; F8/F9 adalah gate integrasi dan release. Semua task memiliki acceptance dan bukti uji; catatan perubahan dimasukkan ke decision log/PR. Tidak ada tanggal deadline yang diasumsikan.

### 38.1 Fase 0 — Project Initialization

**Tujuan:** Menyepakati baseline dan membuktikan stack dapat berjalan.

**Prasyarat:** Master final berdasarkan mandat Valentino; verifikasi repository dan gate teknis PD-29.

| Task ID | Subfase / pekerjaan | Owner | Deliverable dan acceptance criteria | Checklist pengujian / bukti | Status | Catatan perubahan |
| --- | --- | --- | --- | --- | --- | --- |
| F0.1 | Review master, register keputusan dan pembagian | Kelompok | Master disetujui, GitHub status dan branch dicatat | Approval dan no secret | Approved — desain; bukti Git belum | — |
| F0.2 | Laravel/PHP, Blade, Bootstrap, Vite, lockfiles, shared layout | BE + FE | Aplikasi minimal lokal, build asset sukses | PHP extensions, npm build, render | In Progress — scaffold | — |
| F0.3 | Neon dev dan Vercel spike | BE | HTTPS, JSON, Blade, login/session, pdo_pgsql, upload limit dan migration teruji | Smoke test F0, bukti runtime | Not Started | — |
| F0.4 | Workflow Git, coding standards, kontrak awal, design tokens | BE + FE | Branch/PR, shared components dan API draft disepakati | PR dry-run, route/asset check | Not Started | — |

- [ ] Gate F0: semua acceptance dan pengujian relevan lulus, bukti tercatat, perubahan direview dan keputusan terkait ditutup atau deviasi disetujui.

### 38.2 Fase 1 — Database & Authentication

**Tujuan:** Membangun foundation data dan akses.

**Prasyarat:** F0 gate; PD-05/11/12/21/22.

| Task ID | Subfase / pekerjaan | Owner | Deliverable dan acceptance criteria | Checklist pengujian / bukti | Status | Catatan perubahan |
| --- | --- | --- | --- | --- | --- | --- |
| F1.1 | ERD, data dictionary dan status | BE | Entity, FK, constraints, assignment dan enum disetujui | Review cardinality, schema | Not Started | — |
| F1.2 | Migration, model, relationship, factory, seeder | BE | PostgreSQL terisolasi; fixture reproducible; green fixture 118/76 ditetapkan | Migration up/down di DB test, duplicate constraints | Not Started | — |
| F1.3 | Session auth, Sanctum, Middleware/Policy | BE + FE | Role scoped, reauth history, kiosk cleanup | Login/logout, 401/403/IDOR, CSRF, token scope | Historical baseline tested locally | See docs/F1_ACCEPTANCE.md; gate remains open |
| F1.4 | Authentication Refinement | BE + FE-A | NIK + password Warga; staff unchanged; no unnecessary DDL | Role/login, fixture, session/security, regression and CI | Tested locally — final integration pending | §50; F1.4.1–6 complete locally; docs/F1_4_6_SECURITY.md |

- [ ] Gate F1: semua acceptance dan pengujian relevan lulus, bukti tercatat, perubahan direview dan keputusan terkait ditutup atau deviasi disetujui.

### 38.3 Fase 2 — Identity & Patient Management

**Tujuan:** Identifikasi dan profil warga dengan mock provider.

**Prasyarat:** F1; PD-03/05/10/21.

| Task ID | Subfase / pekerjaan | Owner | Deliverable dan acceptance criteria | Checklist pengujian / bukti | Status | Catatan perubahan |
| --- | --- | --- | --- | --- | --- | --- |
| F2.1 | OCR dan Mock Dukcapil adapter | BE + FE | Success/fail/mismatch/timeout fixture; label mock | Scan, validation, provider 503 | Not Started | — |
| F2.2 | Registrasi baru/lama, wali, profil | BE + FE | Unique identity dan child ID terpisah; audit | Duplicate, wrong role, expiry, guardian | Not Started | — |
| F2.3 | Keluhan, data riwayat dan consent identitas | BE + FE | Unknown tidak dianggap no; data resmi dibatasi | Validation, privacy, profile update | Not Started | — |

- [ ] Gate F2: semua acceptance dan pengujian relevan lulus, bukti tercatat, perubahan direview dan keputusan terkait ditutup atau deviasi disetujui.

### 38.4 Fase 3 — Screening & IoT

**Tujuan:** Membentuk sesi dan menerima pengukuran yang dapat ditelusuri.

**Prasyarat:** F1/F2; PD-07/09/26.

| Task ID | Subfase / pekerjaan | Owner | Deliverable dan acceptance criteria | Checklist pengujian / bukti | Status | Catatan perubahan |
| --- | --- | --- | --- | --- | --- | --- |
| F3.1 | Kiosk activation, occupancy, visit/consent | BE + FE | Satu sesi; jam layanan; guard consent dan handover | Conflict, outside hours, no consent | Not Started | — |
| F3.2 | IoT simulator, event ingestion, measurement quality | BE + FE | Metadata/satuan/visit ID dan idempotency; tidak ada data acak FE | Valid, invalid, duplicate, missing | Not Started | — |
| F3.3 | Retry, input manual, bantuan kader | BE + FE | Catatan lama immutable; bounded retry dan audit | P09, unauthorized manual, device error | Not Started | — |

- [ ] Gate F3: semua acceptance dan pengujian relevan lulus, bukti tercatat, perubahan direview dan keputusan terkait ditutup atau deviasi disetujui.

### 38.5 Fase 4 — EWS & Emergency

**Tujuan:** Menilai semua temuan dan bantuan segera.

**Prasyarat:** F3; PD-13/14/15/16/26/27.

| Task ID | Subfase / pekerjaan | Owner | Deliverable dan acceptance criteria | Checklist pengujian / bukti | Status | Catatan perubahan |
| --- | --- | --- | --- | --- | --- | --- |
| F4.1 | Decision table, profile rules, versioning | BE | 35 baris termapping; referensi hilang tidak memberi hijau | Boundary, OR/AND, wrong profile | Not Started | — |
| F4.2 | Engine dan hasil EWS | BE + FE | RED > YELLOW > GREEN, semua temuan, history | P01/P02/P03; incomplete/no green | Not Started | — |
| F4.3 | Emergency assistance dan offline fallback | BE + FE | Bantuan tidak menunggu jaringan/jadwal; label simulasi | Red early, disconnect, no false dispatch | Not Started | — |

- [ ] Gate F4: semua acceptance dan pengujian relevan lulus, bukti tercatat, perubahan direview dan keputusan terkait ditutup atau deviasi disetujui.

### 38.6 Fase 5 — Appointment & Telemedicine

**Tujuan:** Reservasi aman dan konsultasi terjadwal.

**Prasyarat:** F3/F4; PD-04/06/07/08/11.

| Task ID | Subfase / pekerjaan | Owner | Deliverable dan acceptance criteria | Checklist pengujian / bukti | Status | Catatan perubahan |
| --- | --- | --- | --- | --- | --- | --- |
| F5.1 | Jam, slot, availability | BE + FE | Enam slot 30 menit jika availability; WIB | 08/12/13/16 boundaries; holidays | Not Started | — |
| F5.2 | Booking transaction/locking, cancel | BE | Tidak ada overlap dokter/kios/warga; satu request kalah 409 | Concurrency PostgreSQL, cancellation | Not Started | — |
| F5.3 | Consultation records dan video | BE + FE | Sesi sah, screening dilepas, mock label | P04/P06, out-of-slot, occupied kiosk | Not Started | — |

- [ ] Gate F5: semua acceptance dan pengujian relevan lulus, bukti tercatat, perubahan direview dan keputusan terkait ditutup atau deviasi disetujui.

### 38.7 Fase 6 — Doctor & Clinical Services

**Tujuan:** Review, arahan, resep, dan rujukan sesuai wewenang.

**Prasyarat:** F4/F5; PD-22.

| Task ID | Subfase / pekerjaan | Owner | Deliverable dan acceptance criteria | Checklist pengujian / bukti | Status | Catatan perubahan |
| --- | --- | --- | --- | --- | --- | --- |
| F6.1 | Dashboard dan queue scoped | BE + FE | Merah prioritas; scope penugasan | Unauthorized detail, queue sort | Not Started | — |
| F6.2 | Review dan arahan | BE + FE | Catatan dokter terpisah dari EWS | P05, correction audit | Not Started | — |
| F6.3 | Resep dan rujukan | BE + FE | Dokter saja, explicit issue, opsional, mock referral | P05/P07, 403 role, audit | Not Started | — |

- [ ] Gate F6: semua acceptance dan pengujian relevan lulus, bukti tercatat, perubahan direview dan keputusan terkait ditutup atau deviasi disetujui.

### 38.8 Fase 7 — Medical History & Synchronization

**Tujuan:** Menjaga riwayat, audit, dan data yang dikirim ulang.

**Prasyarat:** F2–F6; PD-17/18/20/25/27.

| Task ID | Subfase / pekerjaan | Owner | Deliverable dan acceptance criteria | Checklist pengujian / bukti | Status | Catatan perubahan |
| --- | --- | --- | --- | --- | --- | --- |
| F7.1 | Riwayat, resume dan audit | BE + FE | Patient/Visit ID konsisten, reauth, history immutable | P08, IDOR, changes tracked | Not Started | — |
| F7.2 | Idempotent sync/local queue | BE + FE | Waktu asli, retry tidak menggandakan, no false success | Disconnect/reconnect, replay conflict | Not Started | — |
| F7.3 | Mock RME mapping | BE | Patient/Encounter/Observation, status transfer terpisah | Accepted/failed/retry, no real transmission | Not Started | — |

- [ ] Gate F7: semua acceptance dan pengujian relevan lulus, bukti tercatat, perubahan direview dan keputusan terkait ditutup atau deviasi disetujui.

### 38.9 Fase 8 — Frontend Integration & Testing

**Tujuan:** Mengintegrasikan 47 frame dan sembilan skenario.

**Prasyarat:** F1–F7 modul siap; PD-23/24/28.

| Task ID | Subfase / pekerjaan | Owner | Deliverable dan acceptance criteria | Checklist pengujian / bukti | Status | Catatan perubahan |
| --- | --- | --- | --- | --- | --- | --- |
| F8.1 | Blade, Fetch, design system, revisi Figma | FE + BE | 47 frame termapping; loading/error/empty; empat revisi | RTM TC-W/K/D, responsive/accessibility | Not Started | — |
| F8.2 | End-to-end dan regression | BE + FE | P01–P09 lulus aktual; DB dan UI konsisten | PHPUnit, Postman, manual walkthrough | Not Started | — |
| F8.3 | Bug fixing dan review | Kelompok | Tidak ada blocker kritis dan PR approved | Regression, checklist DoD | Not Started | — |

- [ ] Gate F8: semua acceptance dan pengujian relevan lulus, bukti tercatat, perubahan direview dan keputusan terkait ditutup atau deviasi disetujui.

### 38.10 Fase 9 — Deployment & Final Validation

**Tujuan:** Merilis aplikasi demo HTTPS yang dapat diuji.

**Prasyarat:** F8 lulus; PD-02/19/29 ditutup.

| Task ID | Subfase / pekerjaan | Owner | Deliverable dan acceptance criteria | Checklist pengujian / bukti | Status | Catatan perubahan |
| --- | --- | --- | --- | --- | --- | --- |
| F9.1 | Neon demo, Vercel config dan release migration | BE | Release terkontrol, APP_DEBUG false, session aman | Smoke test, no secrets, migration safe | Not Started | — |
| F9.2 | Final validation 9 skenario pada URL demo | Kelompok | P01–P09 diuji dan bukti tercatat; demo label | Smoke, role access, data fixture | Not Started | — |
| F9.3 | Dokumentasi, handover dan demo | Kelompok | README, master, docs turunan, decision log dan keterbatasan aktual | Final checklist, review, rollback plan | Not Started | — |

- [ ] Gate F9: semua acceptance dan pengujian relevan lulus, bukti tercatat, perubahan direview dan keputusan terkait ditutup atau deviasi disetujui.


---

<a id="sec-39"></a>

## 39. Definition of Done

Sebuah fitur dianggap selesai apabila:

- Business rule telah terpenuhi.
- Database schema sesuai.
- Backend implementation tersedia.
- Validasi tersedia.
- Authentication dan Authorization sesuai.
- Frontend terintegrasi.
- Empty, loading, error, dan success state ditangani.
- Data dummy konsisten.
- Pengujian berhasil.
- Tidak merusak fitur lain.
- Dokumentasi diperbarui.
- Perubahan telah direview.
- Tidak terdapat credential atau data asli.
- Dapat dijalankan pada lingkungan target.

Status mock dan simulasi harus dicantumkan secara eksplisit.

Bedakan status:

- Not Started.
- In Progress.
- Implemented.
- Tested.
- Integrated.
- Approved.
- Deployed.
- Blocked.

Jangan menyamakan Implemented dengan Deployed.

---

<a id="sec-40"></a>

## 40. Dokumentasi proyek

Gunakan dokumen berikut sebagai rancangan dokumentasi bersama:

```text
SEHATI/
├── README.md
├── SEHATI_MASTER.md
└── docs/
    ├── ARCHITECTURE.md
    ├── DATABASE_SCHEMA.md
    ├── DATA_DICTIONARY.md
    ├── API_CONTRACT.md
    ├── FRONTEND_GUIDELINES.md
    ├── BUSINESS_RULES.md
    ├── EWS_RULES.md
    ├── TESTING_GUIDE.md
    ├── DEPLOYMENT_GUIDE.md
    ├── ROADMAP.md
    ├── DECISION_LOG.md
    └── CHANGELOG.md
```

`SEHATI_MASTER.md` adalah dokumen pertama; dokumen turunan mengikuti gate fase terkait.

Dokumen turunan dibuat secara bertahap sesuai fase pengembangan.

`SEHATI_MASTER.md` tetap menjadi sumber utama keputusan bersama.

Dokumen turunan tidak boleh memiliki aturan yang bertentangan dengan master.

Jika terjadi perubahan aturan, update master, decision log, dokumen terkait, source code, dan test case yang terdampak.

---

<a id="sec-41"></a>

## 41. Change management, keputusan final dan gate validasi

Buat mekanisme pencatatan keputusan.

Setiap perubahan penting memiliki:

- Decision ID.
- Tanggal.
- Deskripsi keputusan.
- Alasan.
- Sumber.
- Dampak frontend.
- Dampak backend.
- Dampak database.
- Dampak pengujian.
- Status persetujuan.

Bedakan status keputusan:

- Approved.
- Proposed.
- Pending Validation.
- Rejected.
- Superseded.

### 41.1 Register keputusan final dan validasi (PD IDs dipertahankan)

Semua 29 pilihan desain telah diputuskan melalui mandat terbaru. Kolom terakhir menunjukkan bukti teknis/klinis yang masih dibutuhkan, bukan penundaan keputusan desain. BE = Valentino; FE-A = Rahmadevi; FE-B = Isyana.

| ID | Topik | Gate | Keputusan final | Status bukti |
| --- | --- | --- | --- | --- |
| PD-01 | Pembagian frontend | F0 | Rahmadevi Warga (30); Isyana Kader + Dokter (17); Valentino BE. | Closed — Approved design |
| PD-02 | Vercel PHP | F0 | Vercel tetap target; lakukan preview spike PHP 8.4 + pdo_pgsql + Blade/Vite/session. Jangan aktifkan deploy sampai lulus. Jika gagal, ajukan hosting alternatif Laravel; bukan perubahan sepihak. | Validation required |
| PD-03 | OCR | F2 | Mock OCR berbasis fixture ID/gambar sintetis; no real KTP. Mock Dukcapil memberi success/not found/mismatch/fail/timeout. OCR nyata optional setelah MVP. | Approved; implement/test |
| PD-04 | Video | F5 | Simulasi stateful jadwal/join/end/catatan, label Simulasi; tanpa provider video nyata. | Approved; implement/test |
| PD-05 | Anak/wali | F2 | ID anak UUID terpisah; wali akun WARGA terautentikasi; kader mencatat relasi dan persetujuan; deny akses sampai relasi valid. Tidak gunakan NIK wali untuk anak. | Approved; implement/test |
| PD-06 | Hari layanan | F5 | Senin–Jumat WIB sebagai default demo, kalender kios/dokter wajib tersedia; hari libur/absen override tutup. | Approved; implement/test |
| PD-07 | Screening & buffer | F3/F5 | Target 20 menit + 5 menit buffer. Tidak paksa hapus sesi jam 12. Handover wajib sebelum konsultasi. | Approved; implement/test |
| PD-08 | Cancel/no-show | F5 | Warga cancel sampai 30 menit sebelum slot; kader/dokter dapat cancel dengan alasan/audit; setelah 10 menit tanpa hadir petugas menandai NO_SHOW, release resource; tanpa auto-clinical action. | Approved; implement/test |
| PD-09 | Retry & timeout | F3 | 2 kali retry setelah awal, 30 detik tiap percobaan; setelah gagal status UNAVAILABLE + bantuan kader; hasil abnormal valid bukan noise. | Approved; implement/test |
| PD-10 | TTL identitas | F2 | 15 menit untuk verification transaction; hasil verifikasi bukan bukti login. NIK tersimpan hanya identifier akun sesuai PD-21, password tetap wajib. Ulang verifikasi jika expired. | Approved; implement/test |
| PD-11 | ID dan lock | F1/F5 | Bigint untuk user/kiosk; UUID untuk patient/visit/event/appointment; slot tetap 30 menit, transaction + unique partial index untuk active doctor/kiosk/patient slot, row lock kios saat sesi; concurrency PostgreSQL. | Approved; implement/test |
| PD-12 | Enum/state | F1 | Gunakan §27.1 dengan NO_SHOW dan enum app/Enums; state transition via service. | Approved; implement/test |
| PD-13 | Rule version | F4 | 1.0-demo immutable specification; simpan versi dan snapshot assessment/findings. Perubahan menaikkan versi dan regression test. | Approved; implement/test |
| PD-14 | Pediatrik | F4 | Tidak memasukkan kurva fiktif. Bila referensi terverifikasi tidak tersedia, jalur penilaian petugas; required missing menahan hijau; tidak gunakan ambang dewasa. | Approved scope; clinical/reference validation required |
| PD-15 | Validasi EWS | F4 | Seluruh 35 baris menjadi spesifikasi simulasi, clinical_validation=false; review klinis dibutuhkan sebelum penggunaan nyata, tidak menghalangi demo sintetis. | Clinical validation not performed |
| PD-16 | Fixture hijau | F1/F4 | 118/76 mmHg; 120/80 menjadi uji kuning; tidak mengubah threshold. | Approved; test P02 |
| PD-17 | Offline sync | F7 | MVP online-first. Saat offline tampilkan bantuan lokal statis dan status belum dikirim. Target F7 IndexedDB untuk event sintetis saja dengan UUID, queue/retry/idempotency, cleanup setelah ACK dan akhir sesi; no full offline EWS. | Approved; offline validation required |
| PD-18 | Retensi | F1/F7 | Catatan sintetis selama proyek hingga 90 hari setelah demo akhir, purge terkontrol dan audit; tidak simpan foto KTP; browser queue dihapus setelah ACK, handover aman bila belum ACK. | Approved; implement/test |
| PD-19 | Kuota hosting | F0/F9 | Gunakan plan gratis jika cukup, cek dashboard actual account dan batas runtime/build/storage; tidak berlangganan otomatis. | Account/runtime validation required |
| PD-20 | Integrasi eksternal | F2/F7 | Mock Dukcapil/RME/SATUSEHAT saja, no actual personal data/API; response mock accepted/failure. | Approved scope; no official access |
| PD-21 | Auth kios | F1/F1.4/F2 | Satu Laravel web session: Warga NIK sintetis 16 digit + password; Dokter/Kader email + password. NIK saja, OCR atau verifikasi Dukcapil bukan autentikasi. Browser profile Warga/Kader terpisah; logout/cleanup, reauth password history 5 menit; idle 15 menit; Sanctum hanya perangkat terotorisasi. | Owner accepted 14 Des 2026; implemented and tested locally; remote CI and integration pending |
| PD-22 | Penugasan | F1/F6 | Dokter explicit doctor_user_id per visit; kader lokasi melalui kader_assignments + sesi aktif; deny by default. | Approved; implement/test |
| PD-23 | Design system | F0/F8 | Bootstrap 5.3, teal #0e766e, dark #164e4a, bg #f2f8f7 sebagai token awal; layar kios touch 44px minimum, responsif; kedua FE menyesuaikan Figma tanpa mengubah struktur. | Approved; visual validation required |
| PD-24 | Kontrak | F0–F7 | Named route RTM, JSON same-origin di web middleware /api/v1; technical API di api.php Sanctum; 501 untuk belum diimplementasi; contract review per modul. | Approved baseline; integration tests required |
| PD-25 | Audit | F1/F9 | Tidak tambah role manusia. Audit actor, action, resource ID, timestamp, metadata minimal; akses teknis terbatas BE, no sensitive content. | Approved; implement/test |
| PD-26 | Profil pemeriksaan | F3/F4 | Demo utama dewasa nonhamil: SBP/DBP, SpO2, pulse, suhu, berat, tinggi, keluhan dan kondisi. Anak/hamil/kondisi khusus gunakan rencana profil dan petugas; incomplete tidak hijau. | Approved; profile validation required |
| PD-27 | Red saat offline | F0/F7 | Tampilkan pesan bantuan lokal tanpa menunggu jaringan; jangan menyatakan bantuan terkirim, jangan hitung EWS offline; sinkronisasi hanya setelah ACK. | Approved; failure testing required |
| PD-28 | Fixture detail | F1 | Gunakan fixture sintetis terpusat P01/P02/P03. Obat rutin Siti dan DOB Sugeno tidak ditebak; null/unknown, alergi penisilin/amoksisilin sesuai frame D07 setelah keterkaitan pasien diverifikasi. | Approved scope; fixture verification required |
| PD-29 | Approval dan repo | F0 | Baseline desain final atas mandat Valentino; file siap diberikan. Verifikasi branch, izin publikasi nama, lockfiles dan review tim sebelum push; tidak melakukan commit otomatis. | Approved design; Git validation required |

### 41.2 Decision log awal

| ID | Tanggal | Keputusan | Sumber / alasan | Dampak FE | Dampak BE | Dampak DB | Dampak pengujian | Status |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| DEC-01 | 2026-12-10 | Stack monolith Laravel 13 PHP 8.4 Blade Bootstrap 5.3 Vite | SRC-01; baseline terbaru | Satu repo; shared layout | MVC/service; session dan Sanctum | PostgreSQL Neon | Gate F0; unit/feature | Approved |
| DEC-02 | 2026-12-10 | Neon PostgreSQL dan Vercel sebagai target | SRC-01; baseline terbaru | Deploy satu app | Runtime belum diuji | DB terisolasi | Smoke test F0/F9 | Approved |
| DEC-03 | 2026-12-10 | Valentino backend; dua anggota frontend | SRC-01; baseline terbaru | FE-A Rahmadevi; FE-B Isyana | BE owner | Migration koordinasi | PR review | Approved |
| DEC-04 | 2026-12-10 | OCR + mock Dukcapil dan registrasi terpisah | SRC-01/05; baseline terbaru | W03/W04 | Adapter; dedup | Verification/patient | OCR gagal, timeout, duplicate | Approved |
| DEC-05 | 2026-12-10 | Jam layanan dan slot 30 menit WIB | SRC-01; baseline terbaru | W24/D08 | Booking lock | Appointment constraints | Concurrency dan boundaries | Approved |
| DEC-06 | 2026-12-10 | Resep hanya dokter; tidak otomatis | SRC-01/02; baseline terbaru | D07/W26 | Policy, review | Prescription/audit | Role denial; issue | Approved |
| DEC-07 | 2026-12-10 | EWS prioritas dan rules proposal sebagai simulasi | SRC-01/02; baseline terbaru | W18/D04/D05 | Versioned rule engine | Assessments/findings | 35 baris dan boundary | Approved |
| DEC-08 | 2026-12-10 | Data sintetis, mock label, tiga role | SRC-01/02; baseline terbaru | Label simulasi | Scope policies | Fixture only | IDOR, privacy | Approved |
| DEC-09 | 2026-12-10 | Single source of truth dan change management | SRC-01; baseline terbaru | Kontrak bersama | Tidak mengubah sepihak | Migration terpusat | PR + regression | Approved |
| DEC-10 | 2026-12-10 | FastAPI lama bukan stack utama | SRC-01/05; baseline terbaru | Blade, bukan app terpisah | Laravel bukan Python | Tidak adopsi schema lama otomatis | Tes Laravel baru | Approved |
| DEC-11 | 2026-12-10 | Implementasi FastAPI sebagai baseline | SRC-01; digantikan Laravel | Tidak berlaku | Tidak berlaku | Tidak berlaku | Hasil lama bukan bukti | Superseded |
| DEC-12 | 2026-12-10 | Koreksi BP fixture hijau 118/76 | CF-01; PD-16 | Revisi frame | Fixture baru | Seeder | P02 dan batas 80 | Approved |
| DEC-13 | 2026-12-10 | RTM, route, enum, ERD dan task ID dalam master | Rancangan teknis AI; PD-11/12/24 | Review view/route | Review kontrak | Review ERD | Traceability | Approved design |
| DEC-14 | 2026-12-10 | Pembagian Rahmadevi Warga, Isyana Dokter/Kader; Valentino BE | SRC-09 | Owner RTM dan branch | Integrasi BE | Tidak mengubah DB | Review PR | Approved |
| DEC-15 | 2026-12-10 | 29 pilihan desain ditetapkan sesuai register §41.1 | SRC-09 | Mock, token, status | Kontrak dan gate | Baseline ID/lock | Test belum lulus | Approved design |
| DEC-16 | 2026-12-10 | Boilerplate Laravel satu repo, 47 screen IDs / 41 shared routes | SRC-09 | Shell Blade | Auth, scaffold API, migrations awal | Core foundation | Static checks; runtime blocked | Approved design |

Setiap keputusan baru: buat ID berikutnya; tanggal, alasan, sumber, dampak, approver dan bukti (PR/commit/test); update dokumen turunan dan master; tidak boleh mengubah keputusan Approved tanpa persetujuan. Keputusan `Approved` berasal dari brief dan mandat terbaru; bukan bukti pengujian runtime atau klinis.

---

<a id="sec-42"></a>

## 42. Aturan penggunaan AI oleh seluruh anggota

Setiap anggota yang menggunakan ChatGPT, GitHub Copilot, Codex, atau AI coding assistant lainnya wajib memberikan `SEHATI_MASTER.md` sebagai konteks sebelum meminta pembuatan atau revisi kode.

AI wajib:

1. Membaca master document terlebih dahulu.
2. Memeriksa kode dan struktur repository yang sudah ada.
3. Mempertahankan technology stack final.
4. Mempertahankan business rules yang telah ditetapkan.
5. Tidak mengubah schema atau API contract sepihak.
6. Tidak mengganti nama field yang sudah disepakati tanpa alasan.
7. Tidak membuat modul duplikat.
8. Tidak menulis ulang seluruh project untuk perubahan kecil.
9. Tidak menghapus pekerjaan anggota lain.
10. Tidak menambah framework tanpa persetujuan.
11. Tidak membuat credential fiktif yang dianggap aktif.
12. Tidak mengklaim pengujian berhasil tanpa menjalankannya.
13. Tidak mengklaim integrasi resmi jika masih mock.
14. Tidak menggunakan data warga asli.
15. Menyebutkan file yang dibuat atau diubah.
16. Menjelaskan perubahan dan dampaknya.
17. Menyediakan langkah validasi.
18. Mencatat keputusan baru yang belum disetujui.
19. Memastikan backward compatibility atau mendokumentasikan breaking changes.
20. Memprioritaskan solusi yang mudah dipahami pemula.

Setiap sesi pengembangan harus merujuk pada fase, task ID, serta aturan master yang berkaitan.

---

<a id="sec-43"></a>

## 43. Glosarium, checklist persetujuan dan pengoperasian dokumen

| Istilah | Definisi |
| --- | --- |
| Visit ID | Identitas satu pemeriksaan; mengikat measurement, EWS, review, resep dan tindak lanjut. |
| Patient ID | Identitas unik warga; berbeda dari NIK dan identitas wali. |
| Kiosk session | Penggunaan fisik/logis kios; tidak sama dengan seluruh lifecycle visit. |
| EWS | Early Warning System; prioritas peringatan berbasis aturan simulasi, bukan diagnosis. |
| Fixture | Data sintetis deterministik untuk demo dan test. |
| Mock adapter | Pengganti integrasi eksternal yang memberikan respons terstruktur tanpa akses nyata. |
| Idempotency | Pengiriman ulang event yang sama tidak menimbulkan catatan ganda. |
| Provenance | Asal, waktu, sumber, metode, dan actor yang dapat ditelusuri. |
| RTM | Requirement Traceability Matrix: hubungan requirement, desain, implementasi dan test. |
| Gate | Syarat yang harus dipenuhi sebelum fase dinyatakan selesai. |
| Policy | Otorisasi resource tertentu oleh actor tertentu. |
| SSR | Server-rendered HTML melalui Blade. |
| P95/z-score | Acuan statistik sesuai referensi usia/kondisi, bukan dataset pelatihan. |
| RME | Rekam Medis Elektronik; integrasi tahap akademik berupa mock. |

### 43.1 Checklist persetujuan awal

- [x] Stack, pembagian, keputusan desain dan master baseline ditetapkan melalui mandat Valentino.
- [ ] Ketiga anggota meninjau handoff dan konfirmasi izin publikasi nama.
- [x] Koreksi fixture hijau 118/76 ditetapkan; perubahan Figma dan P02 tetap perlu uji.
- [ ] Konfirmasi repository dan workflow Git; dokumen siap di root setelah approval.
- [ ] Setujui prioritas PD Fase 0, khususnya Vercel, OCR, offline dan pemisahan session.
- [x] FE-A Rahmadevi, FE-B Isyana.
- [ ] Instal dependencies, buat lockfiles asli, test, review lalu commit melalui alur Git.

### 43.2 Change history

| Versi | Tanggal | Status | Perubahan |
| --- | --- | --- | --- |
| 1.0 | 2026-12-10 | Superseded | Konsolidasi proposal, Figma, RTM, aturan EWS. |
| 1.1 | 2026-12-10 | Final Development Baseline | Pembagian FE final, 29 keputusan desain, fixture hijau, boilerplate Laravel; runtime belum teruji, tidak ada commit. |


---

<a id="sec-44"></a>

## 44. Business Rule Register

Register berisi **419 ID business rule / requirement**: 326 aturan operasional/teknis dan 93 kebutuhan field, tampilan, atau kontrak data. ID adalah unit pelacakan dokumentasi, bukan jumlah fungsi terimplementasi atau klaim bahwa seluruh entri merupakan aturan bisnis atomik. EWS memiliki 35 ID decision table terpisah di §18.2, tidak dihitung ulang dalam jumlah ini. Domain sumber pada RTM mengacu ke section dan kelompok ID berikut. Jika entri register historis menyebut opsi/keputusan belum final, §41.1 versi 1.2 dan §50 menetapkan pilihan korektif yang berlaku setelah acceptance. Semua status implementasi tetap terpisah. Status implementasi seluruh BR belum diuji.

| BR ID | Section | Konteks | Jenis | Ketentuan | Sumber | Status keputusan |
| --- | --- | --- | --- | --- | --- | --- |
| BR-SCOPE-001 | §9 | Batasan wajib | Aturan operasional/teknis | Proyek merupakan demonstrasi akademik. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCOPE-002 | §9 | Batasan wajib | Aturan operasional/teknis | Seluruh data pasien, identitas, dokter, kader, perangkat, dan hasil pemeriksaan harus sintetis. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCOPE-003 | §9 | Batasan wajib | Aturan operasional/teknis | Jangan menggunakan NIK atau foto KTP asli. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCOPE-004 | §9 | Batasan wajib | Aturan operasional/teknis | Jangan menggunakan data kesehatan asli. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCOPE-005 | §9 | Batasan wajib | Aturan operasional/teknis | Jangan mengklaim perangkat telah terkalibrasi, tersertifikasi, atau terintegrasi secara nyata apabila belum diuji. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCOPE-006 | §9 | Batasan wajib | Aturan operasional/teknis | Jangan mengklaim EWS telah tervalidasi secara klinis. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCOPE-007 | §9 | Batasan wajib | Aturan operasional/teknis | Jangan mengubah SEHATI menjadi sistem diagnosis otomatis. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCOPE-008 | §9 | Batasan wajib | Aturan operasional/teknis | Tidak menggunakan machine learning atau generative AI untuk menentukan terapi maupun resep. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCOPE-009 | §9 | Batasan wajib | Aturan operasional/teknis | Jangan mengklaim terhubung dengan Dukcapil, SATUSEHAT, rumah sakit, apotek, atau RME nyata apabila hanya menggunakan simulator. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCOPE-010 | §9 | Batasan wajib | Aturan operasional/teknis | Fungsi dummy harus tetap memiliki alur, validasi, penyimpanan, dan respons yang benar. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCOPE-011 | §9 | Batasan wajib | Aturan operasional/teknis | Website harus menampilkan keterangan bahwa layanan merupakan simulasi dan bukan layanan medis nyata. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCOPE-012 | §9 | Bedakan dengan jelas | Aturan operasional/teknis | Fitur yang berfungsi nyata sebagai aplikasi website. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCOPE-013 | §9 | Bedakan dengan jelas | Aturan operasional/teknis | Fitur yang menggunakan data simulasi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCOPE-014 | §9 | Bedakan dengan jelas | Aturan operasional/teknis | Integrasi eksternal yang menggunakan mock adapter. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCOPE-015 | §9 | Bedakan dengan jelas | Aturan operasional/teknis | Fitur yang masih dalam pengembangan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCOPE-016 | §9 | Bedakan dengan jelas | Aturan operasional/teknis | Fitur yang belum diimplementasikan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-001 | §10 | WARGA — Hak akses | Aturan operasional/teknis | Melakukan registrasi atau identifikasi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-002 | §10 | WARGA — Hak akses | Aturan operasional/teknis | Mengonfirmasi profil. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-003 | §10 | WARGA — Hak akses | Aturan operasional/teknis | Melakukan pemeriksaan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-004 | §10 | WARGA — Hak akses | Aturan operasional/teknis | Memberikan persetujuan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-005 | §10 | WARGA — Hak akses | Aturan operasional/teknis | Mengisi keluhan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-006 | §10 | WARGA — Hak akses | Aturan operasional/teknis | Melihat hasil pemeriksaan sendiri. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-007 | §10 | WARGA — Hak akses | Aturan operasional/teknis | Meminta bantuan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-008 | §10 | WARGA — Hak akses | Aturan operasional/teknis | Memilih jadwal konsultasi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-009 | §10 | WARGA — Hak akses | Aturan operasional/teknis | Melihat arahan dan resep yang diterbitkan dokter. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-010 | §10 | WARGA — Hak akses | Aturan operasional/teknis | Melihat riwayat kesehatan sendiri. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-011 | §10 | WARGA — Hak akses | Aturan operasional/teknis | Memperbarui data profil yang diizinkan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-012 | §10 | WARGA — Pembatasan | Aturan operasional/teknis | Tidak dapat melihat data warga lain. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-013 | §10 | WARGA — Pembatasan | Aturan operasional/teknis | Tidak dapat mengubah hasil pengukuran yang telah tersimpan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-014 | §10 | WARGA — Pembatasan | Aturan operasional/teknis | Tidak dapat mengubah hasil EWS. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-015 | §10 | WARGA — Pembatasan | Aturan operasional/teknis | Tidak dapat menerbitkan resep. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-016 | §10 | WARGA — Pembatasan | Aturan operasional/teknis | Tidak dapat mengubah status peninjauan dokter. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-017 | §10 | WARGA — Pembatasan | Aturan operasional/teknis | Tidak dapat mengakses Portal Dokter. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-018 | §10 | KADER — Hak akses | Aturan operasional/teknis | Mengaktifkan dan menutup sesi kios. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-019 | §10 | KADER — Hak akses | Aturan operasional/teknis | Memeriksa kesiapan perangkat. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-020 | §10 | KADER — Hak akses | Aturan operasional/teknis | Membantu identifikasi dan registrasi warga. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-021 | §10 | KADER — Hak akses | Aturan operasional/teknis | Mendampingi pemeriksaan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-022 | §10 | KADER — Hak akses | Aturan operasional/teknis | Membantu pengukuran ulang. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-023 | §10 | KADER — Hak akses | Aturan operasional/teknis | Memasukkan hasil pengukuran manual sesuai kewenangan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-024 | §10 | KADER — Hak akses | Aturan operasional/teknis | Menangani permintaan bantuan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-025 | §10 | KADER — Hak akses | Aturan operasional/teknis | Membantu penjadwalan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-026 | §10 | KADER — Hak akses | Aturan operasional/teknis | Melakukan koordinasi tindak lanjut. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-027 | §10 | KADER — Pembatasan | Aturan operasional/teknis | Hanya mengakses kios dan data sesuai lokasi serta kebutuhan pendampingan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-028 | §10 | KADER — Pembatasan | Aturan operasional/teknis | Tidak dapat menerbitkan resep. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-029 | §10 | KADER — Pembatasan | Aturan operasional/teknis | Tidak dapat menetapkan diagnosis. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-030 | §10 | KADER — Pembatasan | Aturan operasional/teknis | Tidak dapat mengganti hasil EWS secara sepihak. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-031 | §10 | KADER — Pembatasan | Aturan operasional/teknis | Tidak dapat mengakses seluruh riwayat warga tanpa kewenangan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-032 | §10 | DOKTER — Hak akses | Aturan operasional/teknis | Mengakses dashboard. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-033 | §10 | DOKTER — Hak akses | Aturan operasional/teknis | Melihat antrean pasien yang ditangani. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-034 | §10 | DOKTER — Hak akses | Aturan operasional/teknis | Meninjau hasil EWS. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-035 | §10 | DOKTER — Hak akses | Aturan operasional/teknis | Melihat profil, keluhan, pengukuran, dan riwayat yang relevan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-036 | §10 | DOKTER — Hak akses | Aturan operasional/teknis | Memberikan arahan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-037 | §10 | DOKTER — Hak akses | Aturan operasional/teknis | Menerbitkan resep digital dummy. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-038 | §10 | DOKTER — Hak akses | Aturan operasional/teknis | Menangani konsultasi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-039 | §10 | DOKTER — Hak akses | Aturan operasional/teknis | Menetapkan tindak lanjut dan rujukan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-040 | §10 | DOKTER — Hak akses | Aturan operasional/teknis | Melihat catatan pemeriksaan dalam cakupan kewenangannya. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-041 | §10 | DOKTER — Pembatasan | Aturan operasional/teknis | Tidak dapat mengakses pasien di luar cakupan penugasan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-042 | §10 | DOKTER — Pembatasan | Aturan operasional/teknis | Tidak dapat menghapus atau menimpa hasil EWS historis. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-043 | §10 | DOKTER — Pembatasan | Aturan operasional/teknis | Tidak dapat menghapus hasil sensor asli. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-ACCESS-044 | §10 | DOKTER — Pembatasan | Aturan operasional/teknis | Tidak dapat menerbitkan resep atas nama dokter lain. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-AUTH-001 | §11 | Aturan | Aturan operasional/teknis | Password wajib di-hash. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-AUTH-002 | §11 | Aturan | Aturan operasional/teknis | Session warga tidak boleh tertukar dengan session kader atau dokter. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-AUTH-003 | §11 | Aturan | Aturan operasional/teknis | Identitas pengguna ditentukan backend. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-AUTH-004 | §11 | Aturan | Aturan operasional/teknis | Jangan mempercayai role yang dikirim frontend. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-AUTH-005 | §11 | Aturan | Aturan operasional/teknis | Lindungi request yang menggunakan session dengan CSRF protection. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-AUTH-006 | §11 | Aturan | Aturan operasional/teknis | Login memiliki validasi dan pembatasan percobaan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-AUTH-007 | §11 | Aturan | Aturan operasional/teknis | Logout membersihkan session yang relevan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-AUTH-008 | §11 | Aturan | Aturan operasional/teknis | NIK hanya identifier login Warga; password wajib. Riwayat memerlukan autentikasi ulang dengan password akun aktif. | PD-21 v1.2; §50 | Implemented and tested locally |
| BR-AUTH-009 | §11 | Aturan | Aturan operasional/teknis | Scan KTP saja bukan bukti kewenangan untuk mengakses seluruh catatan kesehatan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-AUTH-010 | §11 | Aturan | Aturan operasional/teknis | Pada kios bersama, identitas dan data warga harus dibersihkan dari tampilan setelah sesi selesai. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-AUTH-011 | §11 | Aturan | Aturan operasional/teknis | Gunakan autentikasi kembali ketika warga membuka riwayat kesehatan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-AUTH-012 | §11 | Aturan | Aturan operasional/teknis | Session kader dapat tetap aktif selama operasional kios tanpa membiarkan session warga sebelumnya tetap terbuka. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-AUTH-013 | §11 | Session | Aturan operasional/teknis | Gunakan satu Session Authentication untuk Blade; Sanctum untuk token perangkat; database session target Vercel. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-AUTH-014 | §50 | Identifier | Aturan teknis | WARGA NIK sintetis 16 digit + password; KADER/DOKTER email + password; larang bypass antar-route. | PD-21 v1.2 | Implemented and tested locally |
| BR-AUTH-015 | §50 | Privacy | Aturan teknis | Jangan flash/log NIK atau password; respons login gagal generik; rate limit bersama lintas route. | PD-21 v1.2 | Verified in local test scope; timing and infrastructure logging limitations remain |
| BR-AUTH-016 | §50 | Registration | Aturan teknis | Pra-login terbatas F2; registrasi atomik akun/profil; transaksi verifikasi sah dan wali terotorisasi; tidak auto-login berdasarkan OCR. | PD-05/10/21 v1.2 | F2 pending |
| BR-IDENT-001 | §12 | Pisahkan tiga proses berikut | Aturan operasional/teknis | OCR: pembacaan data dari gambar. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IDENT-002 | §12 | Pisahkan tiga proses berikut | Aturan operasional/teknis | Identity verification: pencocokan dengan provider. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IDENT-003 | §12 | Pisahkan tiga proses berikut | Aturan operasional/teknis | Registration: pembuatan data warga pada SEHATI. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IDENT-004 | §12 | Untuk implementasi akademik | Aturan operasional/teknis | Gunakan Mock Dukcapil API yang benar-benar memberikan respons berdasarkan fixture sintetis. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IDENT-005 | §12 | Untuk implementasi akademik | Aturan operasional/teknis | Sediakan skenario berhasil, tidak ditemukan, data tidak cocok, OCR gagal, timeout, dan provider tidak tersedia. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IDENT-006 | §12 | Untuk implementasi akademik | Aturan operasional/teknis | Jangan membuat seluruh permintaan selalu berhasil. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IDENT-007 | §12 | Untuk implementasi akademik | Aturan operasional/teknis | Jangan membuat endpoint resmi Dukcapil fiktif. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IDENT-008 | §12 | Untuk implementasi akademik | Aturan operasional/teknis | Sediakan interface atau adapter agar integrasi resmi dapat ditambahkan apabila memiliki akses. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IDENT-009 | §12 | Untuk implementasi akademik | Aturan operasional/teknis | Gunakan OCR yang kompatibel dengan Laravel dan Vercel. MVP menggunakan fixture OCR sintetis melalui mock adapter berlabel. OCR nyata merupakan enhancement, bukan syarat MVP. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IDENT-010 | §12 | Untuk implementasi akademik | Aturan operasional/teknis | Apabila OCR nyata belum berhasil, beri label secara jelas bahwa pembacaan masih berupa simulasi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IDENT-011 | §12 | Aturan identitas tambahan | Aturan operasional/teknis | Satu identitas tidak boleh menghasilkan profil duplikat. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IDENT-012 | §12 | Aturan identitas tambahan | Aturan operasional/teknis | Data hasil verifikasi memiliki masa berlaku yang ditetapkan dan didokumentasikan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IDENT-013 | §12 | Aturan identitas tambahan | Aturan operasional/teknis | Data sensitif tidak boleh dicatat dalam log biasa. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IDENT-014 | §12 | Aturan identitas tambahan | Aturan operasional/teknis | Hindari penyimpanan gambar KTP setelah kebutuhan verifikasi selesai. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IDENT-015 | §12 | Aturan identitas tambahan | Aturan operasional/teknis | Data identitas yang sudah diverifikasi tidak boleh diubah sembarangan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IDENT-016 | §12 | Aturan identitas tambahan | Aturan operasional/teknis | Perubahan riwayat kesehatan, alergi, obat rutin, atau informasi pendamping dibedakan dari perubahan identitas resmi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IDENT-017 | §12 | Jalur anak | Aturan operasional/teknis | Anak memiliki ID sendiri; jalur alternatif wali/petugas, mekanisme PD-05. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IDENT-018 | §12 | Verifikasi | Aturan operasional/teknis | OCR berhasil bukan identitas terverifikasi; respons mock fixture tidak selalu berhasil. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-001 | §13 | Identitas — Kelompok data | Data/kontrak | Patient ID. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-002 | §13 | Identitas — Kelompok data | Data/kontrak | Nama. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-003 | §13 | Identitas — Kelompok data | Data/kontrak | Tanggal lahir. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-004 | §13 | Identitas — Kelompok data | Data/kontrak | Usia yang dihitung dari tanggal lahir dan waktu kunjungan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-005 | §13 | Identitas — Kelompok data | Data/kontrak | Jenis kelamin. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-006 | §13 | Identitas — Kelompok data | Data/kontrak | Informasi wali apabila diperlukan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-007 | §13 | Identitas — Kelompok data | Data/kontrak | Identitas sintetis yang telah diverifikasi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-008 | §13 | Data kesehatan — Kelompok data | Data/kontrak | Keluhan saat ini. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-009 | §13 | Data kesehatan — Kelompok data | Data/kontrak | Awal dan durasi keluhan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-010 | §13 | Data kesehatan — Kelompok data | Data/kontrak | Tingkat keparahan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-011 | §13 | Data kesehatan — Kelompok data | Data/kontrak | Perubahan kondisi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-012 | §13 | Data kesehatan — Kelompok data | Data/kontrak | Gejala penyerta. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-013 | §13 | Data kesehatan — Kelompok data | Data/kontrak | Tanda bahaya. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-014 | §13 | Data kesehatan — Kelompok data | Data/kontrak | Riwayat penyakit. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-015 | §13 | Data kesehatan — Kelompok data | Data/kontrak | Riwayat pemeriksaan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-016 | §13 | Data kesehatan — Kelompok data | Data/kontrak | Obat rutin. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-017 | §13 | Data kesehatan — Kelompok data | Data/kontrak | Alergi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-018 | §13 | Data kesehatan — Kelompok data | Data/kontrak | Kondisi khusus. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-019 | §13 | Data kesehatan — Kelompok data | Data/kontrak | Kehamilan dan masa setelah persalinan apabila relevan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-020 | §13 | Data kesehatan — Kelompok data | Data/kontrak | Target oksigen individual apabila relevan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-021 | §13 | Data kesehatan — Kelompok data | Data/kontrak | Pengamatan kader. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-022 | §13 | Aturan | Aturan operasional/teknis | Umur tidak ditulis sebagai angka permanen yang terus digunakan tanpa perhitungan ulang. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-023 | §13 | Aturan | Aturan operasional/teknis | Umur dihitung sesuai tanggal pemeriksaan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-024 | §13 | Aturan | Aturan operasional/teknis | Tidak semua data memengaruhi EWS dengan cara yang sama. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-025 | §13 | Aturan | Aturan operasional/teknis | Identitas dan persetujuan tidak menentukan warna EWS. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-026 | §13 | Aturan | Aturan operasional/teknis | Riwayat obat dan alergi menjadi konteks dokter, bukan sumber resep otomatis. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-027 | §13 | Aturan | Aturan operasional/teknis | Data yang tidak diketahui dibedakan dari jawaban tidak. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-PATIENT-028 | §13 | Aturan | Aturan operasional/teknis | Jangan mengisi data yang hilang dengan asumsi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-KIOSK-001 | §14 | Fitur | Aturan operasional/teknis | Aktivasi kios oleh kader. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-KIOSK-002 | §14 | Fitur | Aturan operasional/teknis | Status operasional. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-KIOSK-003 | §14 | Fitur | Aturan operasional/teknis | Status kesiapan perangkat. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-KIOSK-004 | §14 | Fitur | Aturan operasional/teknis | Status koneksi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-KIOSK-005 | §14 | Fitur | Aturan operasional/teknis | Sesi screening. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-KIOSK-006 | §14 | Fitur | Aturan operasional/teknis | Sesi konsultasi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-KIOSK-007 | §14 | Fitur | Aturan operasional/teknis | Permintaan bantuan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-KIOSK-008 | §14 | Fitur | Aturan operasional/teknis | Penutupan kios. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-KIOSK-009 | §14 | Aturan | Aturan operasional/teknis | Kesiapan perangkat berbeda dari kesiapan jaringan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-KIOSK-010 | §14 | Aturan | Aturan operasional/teknis | Kios hanya memiliki satu sesi penggunaan aktif pada satu waktu. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-KIOSK-011 | §14 | Aturan | Aturan operasional/teknis | Screening dan konsultasi video melalui kios tidak boleh berlangsung bersamaan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-KIOSK-012 | §14 | Aturan | Aturan operasional/teknis | Penutupan kios tidak boleh menghilangkan data pemeriksaan yang belum disimpan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-KIOSK-013 | §14 | Aturan | Aturan operasional/teknis | Sesi tidak boleh diambil alih oleh pengguna baru tanpa penyelesaian atau handover yang tercatat. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-KIOSK-014 | §14 | Aturan | Aturan operasional/teknis | Status perangkat dummy harus diberi label simulasi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-KIOSK-015 | §14 | Aturan | Aturan operasional/teknis | Permintaan bantuan segera tetap tersedia tanpa bergantung pada jam operasional rutin. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-KIOSK-016 | §14 | Aturan | Aturan operasional/teknis | Jangan menggunakan status online sebagai bukti bahwa seluruh perangkat berfungsi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-KIOSK-017 | §14 | Kesiapan | Aturan operasional/teknis | Pisahkan status kios, perangkat, occupancy dan jaringan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCREEN-001 | §15 | Aturan penting | Aturan operasional/teknis | Tidak semua profil warga harus menjalani seluruh parameter. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCREEN-002 | §15 | Aturan penting | Aturan operasional/teknis | Tanda bahaya diperiksa sejak awal dan sepanjang sesi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCREEN-003 | §15 | Aturan penting | Aturan operasional/teknis | Bantuan segera tidak menunggu kelengkapan sensor, persetujuan pemeriksaan rutin, sinkronisasi, atau konsultasi terjadwal. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCREEN-004 | §15 | Aturan penting | Aturan operasional/teknis | Pengolahan data kesehatan rutin dilakukan setelah persetujuan yang sesuai. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCREEN-005 | §15 | Aturan penting | Aturan operasional/teknis | Keluhan yang dikumpulkan sebelum persetujuan rutin dapat ditampung sementara tanpa menyimpan data kesehatan secara permanen. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCREEN-006 | §15 | Aturan penting | Aturan operasional/teknis | Sesi penggunaan kios untuk screening harus dilepas sebelum sesi konsultasi berikutnya. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCREEN-007 | §15 | Aturan penting | Aturan operasional/teknis | Akhir sesi screening berbeda dari akhir keseluruhan tindak lanjut kesehatan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCREEN-008 | §15 | Aturan penting | Aturan operasional/teknis | Semua catatan terkait satu pemeriksaan menggunakan Visit ID yang sama. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-001 | §16 | Tinggi atau panjang badan | Aturan operasional/teknis | Menggunakan satuan cm. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-002 | §16 | Tinggi atau panjang badan | Aturan operasional/teknis | Dapat berasal dari input manual atau perangkat yang sesuai. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-003 | §16 | Tinggi atau panjang badan | Aturan operasional/teknis | Merupakan parameter pendukung. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-004 | §16 | Tinggi atau panjang badan | Aturan operasional/teknis | Jangan mengklaim tinggi badan dihasilkan oleh timbangan apabila perangkat tidak mendukungnya. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-005 | §16 | Aturan | Aturan operasional/teknis | IMT dihitung oleh backend. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-006 | §16 | Aturan | Aturan operasional/teknis | IMT tidak dihitung jika data yang diperlukan belum tersedia. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-007 | §16 | Aturan | Aturan operasional/teknis | Anak menggunakan acuan antropometri sesuai usia dan jenis kelamin. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-008 | §16 | Aturan | Aturan operasional/teknis | Acuan IMT dewasa pada proposal digunakan mulai usia 20 tahun. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-009 | §16 | Aturan | Aturan operasional/teknis | Kehamilan dan kondisi khusus membutuhkan penilaian yang sesuai. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-010 | §16 | Aturan | Aturan operasional/teknis | Tidak menambahkan pemeriksaan gula darah atau proteinuria sebagai hasil perangkat IoT utama. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-011 | §16 | Aturan | Aturan operasional/teknis | Pemeriksaan tambahan yang sudah tercatat pada prototype dibedakan sebagai data eksternal atau input petugas. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-012 | §16 | Setiap hasil pengukuran harus menyimpan | Data/kontrak | Measurement ID atau Event ID. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-013 | §16 | Setiap hasil pengukuran harus menyimpan | Data/kontrak | Visit ID. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-014 | §16 | Setiap hasil pengukuran harus menyimpan | Data/kontrak | Jenis parameter. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-015 | §16 | Setiap hasil pengukuran harus menyimpan | Data/kontrak | Nilai. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-016 | §16 | Setiap hasil pengukuran harus menyimpan | Data/kontrak | Satuan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-017 | §16 | Setiap hasil pengukuran harus menyimpan | Data/kontrak | Waktu pengukuran. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-018 | §16 | Setiap hasil pengukuran harus menyimpan | Data/kontrak | Sumber pengukuran. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-019 | §16 | Setiap hasil pengukuran harus menyimpan | Data/kontrak | Device ID jika relevan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-020 | §16 | Setiap hasil pengukuran harus menyimpan | Data/kontrak | Metode pengukuran. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-021 | §16 | Setiap hasil pengukuran harus menyimpan | Data/kontrak | Status kualitas. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-022 | §16 | Setiap hasil pengukuran harus menyimpan | Data/kontrak | Alasan kesalahan apabila ada. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-023 | §16 | Setiap hasil pengukuran harus menyimpan | Data/kontrak | Referensi hasil sebelumnya jika merupakan pengukuran ulang. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-024 | §16 | Sumber data minimal dibedakan menjadi | Aturan operasional/teknis | `IOT` | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-025 | §16 | Sumber data minimal dibedakan menjadi | Aturan operasional/teknis | `MANUAL` | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-026 | §16 | Sumber data minimal dibedakan menjadi | Aturan operasional/teknis | `SIMULATED` | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-IOT-027 | §16 | Sumber data minimal dibedakan menjadi | Aturan operasional/teknis | `EXTERNAL`, jika kebutuhan data eksternal diterapkan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-QUALITY-001 | §17 | Aturan | Aturan operasional/teknis | Periksa format, satuan, kelengkapan, identitas kunjungan, dan sumber data. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-QUALITY-002 | §17 | Aturan | Aturan operasional/teknis | Nilai yang tidak masuk akal secara struktural harus ditolak atau ditandai. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-QUALITY-003 | §17 | Aturan | Aturan operasional/teknis | SpO₂ di atas 100% merupakan contoh data yang tidak valid. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-QUALITY-004 | §17 | Aturan | Aturan operasional/teknis | Nilai abnormal yang valid tidak boleh langsung dianggap sebagai noise. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-QUALITY-005 | §17 | Aturan | Aturan operasional/teknis | Kualitas sinyal yang buruk meminta pengukuran ulang. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-QUALITY-006 | §17 | Aturan | Aturan operasional/teknis | Kode kesalahan perangkat harus ditangani. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-QUALITY-007 | §17 | Aturan | Aturan operasional/teknis | Hasil gagal tidak diubah menjadi nol. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-QUALITY-008 | §17 | Aturan | Aturan operasional/teknis | Data kosong tidak diisi dengan rata-rata atau hasil kunjungan lama. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-QUALITY-009 | §17 | Aturan | Aturan operasional/teknis | Pengukuran ulang menghasilkan catatan baru. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-QUALITY-010 | §17 | Aturan | Aturan operasional/teknis | Hasil awal tidak ditimpa atau dihapus. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-QUALITY-011 | §17 | Aturan | Aturan operasional/teknis | Pengulangan tidak dilakukan tanpa batas. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-QUALITY-012 | §17 | Aturan | Aturan operasional/teknis | Apabila gagal berulang, catat parameter sebagai tidak dapat dinilai dan arahkan bantuan kader. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-QUALITY-013 | §17 | Aturan | Aturan operasional/teknis | Data wajib yang belum tersedia menahan pemberian status hijau. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-QUALITY-014 | §17 | Aturan | Aturan operasional/teknis | Data yang tidak diwajibkan profil diberi status tidak diperlukan, bukan normal. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-001 | §18 | EWS bukan | Aturan operasional/teknis | Sistem diagnosis otomatis. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-002 | §18 | EWS bukan | Aturan operasional/teknis | Machine learning classifier. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-003 | §18 | EWS bukan | Aturan operasional/teknis | Generative AI. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-004 | §18 | EWS bukan | Aturan operasional/teknis | Penjumlahan skor tanpa dasar. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-005 | §18 | EWS bukan | Aturan operasional/teknis | Sistem pembuat resep. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-006 | §18 | EWS bukan | Aturan operasional/teknis | Pengganti dokter. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-007 | §18 | Logika utama | Aturan operasional/teknis | Evaluasi setiap variabel yang valid secara terpisah. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-008 | §18 | Logika utama | Aturan operasional/teknis | Gunakan aturan yang sesuai dengan usia dan kondisi khusus. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-009 | §18 | Logika utama | Aturan operasional/teknis | Evaluasi kombinasi variabel hanya apabila memiliki dasar dari proposal. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-010 | §18 | Logika utama | Aturan operasional/teknis | Simpan seluruh pemicu yang ditemukan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-011 | §18 | Logika utama | Aturan operasional/teknis | Tentukan prioritas berdasarkan RED > YELLOW > GREEN. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-012 | §18 | Logika utama | Aturan operasional/teknis | Jangan menggunakan rata-rata warna atau voting. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-013 | §18 | Logika utama | Aturan operasional/teknis | Tampilkan alasan utama dan seluruh temuan tambahan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-014 | §18 | Logika utama | Aturan operasional/teknis | Temuan kuning tetap ditampilkan meskipun hasil keseluruhan merah. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-015 | §18 | Logika utama | Aturan operasional/teknis | Tanda bahaya dapat menghasilkan merah sebelum seluruh pengukuran selesai. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-016 | §18 | Logika utama | Aturan operasional/teknis | Status hijau hanya boleh diberikan jika data wajib lengkap, valid, tidak ada pemicu kuning atau merah, serta tidak terdapat kekhawatiran petugas yang belum terselesaikan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-017 | §18 | Logika utama | Aturan operasional/teknis | Jika belum dapat dinilai, gunakan status kelengkapan atau evaluasi tersendiri. Jangan menciptakan warna triase keempat tanpa persetujuan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-018 | §18 | Untuk aturan anak yang membutuhkan persentil tekanan darah, z-score, atau tabel referensi pertumbuhan | Aturan operasional/teknis | Jangan mengarang tabel referensi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-019 | §18 | Untuk aturan anak yang membutuhkan persentil tekanan darah, z-score, atau tabel referensi pertumbuhan | Aturan operasional/teknis | Jangan menggunakan threshold dewasa sebagai pengganti. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-020 | §18 | Untuk aturan anak yang membutuhkan persentil tekanan darah, z-score, atau tabel referensi pertumbuhan | Aturan operasional/teknis | Jika referensi belum tersedia, tandai sebagai kebutuhan penilaian petugas. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-021 | §18 | Untuk aturan anak yang membutuhkan persentil tekanan darah, z-score, atau tabel referensi pertumbuhan | Aturan operasional/teknis | Jangan memberikan hijau otomatis apabila penilaian wajib belum dapat diselesaikan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-022 | §18 | Pengaruh atribut non-IoT | Aturan operasional/teknis | Umur memilih kelompok aturan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-023 | §18 | Pengaruh atribut non-IoT | Aturan operasional/teknis | Jenis kelamin memilih acuan yang memang memerlukannya. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-024 | §18 | Pengaruh atribut non-IoT | Aturan operasional/teknis | Kehamilan dan masa setelah persalinan memilih jalur pemeriksaan khusus. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-025 | §18 | Pengaruh atribut non-IoT | Aturan operasional/teknis | Riwayat penyakit memberikan konteks evaluasi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-026 | §18 | Pengaruh atribut non-IoT | Aturan operasional/teknis | Obat rutin dan alergi menjadi konteks peninjauan dokter. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-027 | §18 | Pengaruh atribut non-IoT | Aturan operasional/teknis | Keluhan tertentu dapat langsung memicu peringatan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-028 | §18 | Pengaruh atribut non-IoT | Aturan operasional/teknis | Tingkat keparahan tidak otomatis menjadi merah tanpa aturan yang mendukung. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-029 | §18 | Pengaruh atribut non-IoT | Aturan operasional/teknis | Tanda bahaya dapat menghasilkan merah meskipun sensor belum lengkap. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-030 | §18 | Pengaruh atribut non-IoT | Aturan operasional/teknis | Identitas, NIK, ID kunjungan, dan persetujuan tidak memengaruhi warna EWS. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-031 | §18 | Output backend minimal mencakup | Data/kontrak | Visit ID. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-032 | §18 | Output backend minimal mencakup | Data/kontrak | EWS assessment ID. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-033 | §18 | Output backend minimal mencakup | Data/kontrak | Overall level. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-034 | §18 | Output backend minimal mencakup | Data/kontrak | Findings atau daftar pemicu. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-035 | §18 | Output backend minimal mencakup | Data/kontrak | Parameter terkait. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-036 | §18 | Output backend minimal mencakup | Data/kontrak | Rule ID. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-037 | §18 | Output backend minimal mencakup | Data/kontrak | Alasan peringatan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-038 | §18 | Output backend minimal mencakup | Data/kontrak | Missing data. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-039 | §18 | Output backend minimal mencakup | Data/kontrak | Data quality. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-040 | §18 | Output backend minimal mencakup | Data/kontrak | Required follow-up. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-041 | §18 | Output backend minimal mencakup | Data/kontrak | Rule version. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-042 | §18 | Output backend minimal mencakup | Data/kontrak | Waktu evaluasi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-043 | §18 | Output backend minimal mencakup | Data/kontrak | Penanda clinical validation. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EWS-044 | §18 | Katalog | Aturan operasional/teknis | Tabel 3.6 dan 3.7 proposal sumber threshold; simpan versi dan historical assessment. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EMERGENCY-001 | §19 | Aturan | Aturan operasional/teknis | Peringatan merah tampil segera. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EMERGENCY-002 | §19 | Aturan | Aturan operasional/teknis | Jangan menunggu seluruh hasil sensor. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EMERGENCY-003 | §19 | Aturan | Aturan operasional/teknis | Jangan menunggu jaringan internet. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EMERGENCY-004 | §19 | Aturan | Aturan operasional/teknis | Jangan menunggu peninjauan dokter. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EMERGENCY-005 | §19 | Aturan | Aturan operasional/teknis | Jangan meminta warga menunggu slot konsultasi sore sebagai respons utama terhadap tanda bahaya. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EMERGENCY-006 | §19 | Aturan | Aturan operasional/teknis | Sediakan akses bantuan kader. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EMERGENCY-007 | §19 | Aturan | Aturan operasional/teknis | Catat waktu, alasan, status, dan tindak lanjut bantuan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EMERGENCY-008 | §19 | Aturan | Aturan operasional/teknis | Rujukan dan keputusan medis berada pada tenaga kesehatan yang berwenang. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-EMERGENCY-009 | §19 | Aturan | Aturan operasional/teknis | Jangan mengklaim telah menghubungi ambulans, IGD, atau fasilitas kesehatan nyata apabila masih simulasi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCHEDULE-001 | §20 | Backend wajib mencegah | Aturan operasional/teknis | Screening dan konsultasi pada kios yang sama secara bersamaan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCHEDULE-002 | §20 | Backend wajib mencegah | Aturan operasional/teknis | Dua konsultasi pada dokter yang sama dalam slot yang sama. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCHEDULE-003 | §20 | Backend wajib mencegah | Aturan operasional/teknis | Dua konsultasi pada kios yang sama dalam slot yang sama. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCHEDULE-004 | §20 | Backend wajib mencegah | Aturan operasional/teknis | Dua reservasi yang bertumpang tindih untuk warga yang sama. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCHEDULE-005 | §20 | Backend wajib mencegah | Aturan operasional/teknis | Pemesanan di luar jam layanan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCHEDULE-006 | §20 | Backend wajib mencegah | Aturan operasional/teknis | Pemesanan slot yang sudah terisi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCHEDULE-007 | §20 | Backend wajib mencegah | Aturan operasional/teknis | Penggunaan kios oleh pengguna lain ketika sesi masih aktif. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCHEDULE-008 | §20 | Aturan pemesanan | Aturan operasional/teknis | Slot tersedia harus berasal dari backend. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCHEDULE-009 | §20 | Aturan pemesanan | Aturan operasional/teknis | Frontend tidak menentukan sendiri bahwa slot masih kosong. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCHEDULE-010 | §20 | Aturan pemesanan | Aturan operasional/teknis | Backend menghitung waktu selesai berdasarkan durasi 30 menit. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCHEDULE-011 | §20 | Aturan pemesanan | Aturan operasional/teknis | Backend melakukan pengecekan ulang ketika booking dikonfirmasi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCHEDULE-012 | §20 | Aturan pemesanan | Aturan operasional/teknis | Jika terjadi konflik, kembalikan respons konflik dan muat ulang daftar slot. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCHEDULE-013 | §20 | Aturan pemesanan | Aturan operasional/teknis | Pembatalan yang sah dapat membuka kembali slot sesuai status booking. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCHEDULE-014 | §20 | Aturan pemesanan | Aturan operasional/teknis | Sesi screening harus ditutup atau di-handover sebelum kios digunakan untuk konsultasi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCHEDULE-015 | §20 | Aturan pemesanan | Aturan operasional/teknis | Screening yang belum selesai pada pukul 12.00 tidak boleh dihapus paksa. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCHEDULE-016 | §20 | Aturan pemesanan | Aturan operasional/teknis | Kader harus menyelesaikan atau menangani sesi yang masih aktif. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCHEDULE-017 | §20 | Aturan pemesanan | Aturan operasional/teknis | Konsultasi tidak boleh dimulai jika kios masih digunakan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCHEDULE-018 | §20 | Aturan pemesanan | Aturan operasional/teknis | Simpan catatan keterlambatan atau konflik. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCHEDULE-019 | §20 | Jam | Aturan operasional/teknis | Screening mulai 08.00 dan sebelum 12.00 WIB; jeda 12–13; konsultasi 13–16. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCHEDULE-020 | §20 | Slot | Aturan operasional/teknis | Durasi 30 menit; enam slot teoritis per kios/dokter tersedia; hari operasional pending. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SCHEDULE-021 | §20 | Asynchronous | Aturan operasional/teknis | Review asynchronous berbeda dari sesi konsultasi; jadwal tidak membatasi bantuan tanda bahaya. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-TELE-001 | §21 | Aturan | Aturan operasional/teknis | Konsultasi video merupakan pilihan warga. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-TELE-002 | §21 | Aturan | Aturan operasional/teknis | Tidak semua pemeriksaan membutuhkan video call. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-TELE-003 | §21 | Aturan | Aturan operasional/teknis | Jangan menjanjikan dokter selalu tersedia. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-TELE-004 | §21 | Aturan | Aturan operasional/teknis | Konsultasi melalui kios mengikuti slot 30 menit yang telah ditetapkan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-TELE-005 | §21 | Aturan | Aturan operasional/teknis | Tombol konsultasi sekarang hanya boleh tersedia jika memang memenuhi ketentuan jadwal, ketersediaan dokter, dan penggunaan kios. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-TELE-006 | §21 | Aturan | Aturan operasional/teknis | Informasi ketersediaan harus berasal dari backend. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-TELE-007 | §21 | Aturan | Aturan operasional/teknis | Warga dapat meninggalkan kios setelah screening dan kembali sesuai jadwal konsultasi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-TELE-008 | §21 | Aturan | Aturan operasional/teknis | Hubungkan konsultasi dengan Visit ID. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-TELE-009 | §21 | Aturan | Aturan operasional/teknis | Simpan status jadwal dan catatan konsultasi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-TELE-010 | §21 | Aturan | Aturan operasional/teknis | Pisahkan status review dokter dari status video call. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-REVIEW-001 | §22 | Portal Dokter harus menampilkan | Data/kontrak | Ringkasan antrean. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-REVIEW-002 | §22 | Portal Dokter harus menampilkan | Data/kontrak | Prioritas EWS. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-REVIEW-003 | §22 | Portal Dokter harus menampilkan | Data/kontrak | Identitas pasien sesuai kewenangan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-REVIEW-004 | §22 | Portal Dokter harus menampilkan | Data/kontrak | Hasil pengukuran. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-REVIEW-005 | §22 | Portal Dokter harus menampilkan | Data/kontrak | Kualitas data. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-REVIEW-006 | §22 | Portal Dokter harus menampilkan | Data/kontrak | Keluhan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-REVIEW-007 | §22 | Portal Dokter harus menampilkan | Data/kontrak | Riwayat penyakit. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-REVIEW-008 | §22 | Portal Dokter harus menampilkan | Data/kontrak | Obat rutin. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-REVIEW-009 | §22 | Portal Dokter harus menampilkan | Data/kontrak | Alergi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-REVIEW-010 | §22 | Portal Dokter harus menampilkan | Data/kontrak | Riwayat pemeriksaan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-REVIEW-011 | §22 | Portal Dokter harus menampilkan | Data/kontrak | Status sinkronisasi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-REVIEW-012 | §22 | Portal Dokter harus menampilkan | Data/kontrak | Status peninjauan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-REVIEW-013 | §22 | Portal Dokter harus menampilkan | Data/kontrak | Jadwal konsultasi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-REVIEW-014 | §22 | Aturan | Aturan operasional/teknis | Antrean memprioritaskan merah sebelum kuning sesuai konteks tindak lanjut. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-REVIEW-015 | §22 | Aturan | Aturan operasional/teknis | Dokter hanya mengakses pasien yang ditugaskan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-REVIEW-016 | §22 | Aturan | Aturan operasional/teknis | Dokter dapat memulai review. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-REVIEW-017 | §22 | Aturan | Aturan operasional/teknis | Dokter memasukkan arahan secara manual. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-REVIEW-018 | §22 | Aturan | Aturan operasional/teknis | Dokter menentukan tindak lanjut. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-REVIEW-019 | §22 | Aturan | Aturan operasional/teknis | Dokter dapat menyatakan perlunya penilaian langsung atau rujukan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-REVIEW-020 | §22 | Aturan | Aturan operasional/teknis | Dokter dapat memperbarui arahan dengan catatan dan waktu yang dapat ditelusuri. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-REVIEW-021 | §22 | Aturan | Aturan operasional/teknis | Hasil EWS otomatis tidak ditimpa oleh hasil review dokter. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-REVIEW-022 | §22 | Aturan | Aturan operasional/teknis | Penilaian dokter dan hasil EWS memiliki provenance masing-masing. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RX-001 | §23 | Aturan mutlak | Aturan operasional/teknis | EWS tidak membuat resep. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RX-002 | §23 | Aturan mutlak | Aturan operasional/teknis | Generative AI tidak membuat resep. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RX-003 | §23 | Aturan mutlak | Aturan operasional/teknis | Model tidak merekomendasikan obat secara otomatis. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RX-004 | §23 | Aturan mutlak | Aturan operasional/teknis | Kader tidak menerbitkan resep. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RX-005 | §23 | Aturan mutlak | Aturan operasional/teknis | Warga tidak menerbitkan resep. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RX-006 | §23 | Aturan mutlak | Aturan operasional/teknis | Frontend tidak menerbitkan resep tanpa validasi backend. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RX-007 | §23 | Aturan mutlak | Aturan operasional/teknis | Jangan mengisi obat, dosis, atau instruksi terapi berdasarkan hasil sensor secara otomatis. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RX-008 | §23 | Aturan mutlak | Aturan operasional/teknis | Jangan mewajibkan setiap pemeriksaan menghasilkan resep. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RX-009 | §23 | Data resep minimal mencakup | Data/kontrak | Prescription ID. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RX-010 | §23 | Data resep minimal mencakup | Data/kontrak | Patient ID atau referensi pasien. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RX-011 | §23 | Data resep minimal mencakup | Data/kontrak | Visit ID. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RX-012 | §23 | Data resep minimal mencakup | Data/kontrak | Review ID jika sesuai desain. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RX-013 | §23 | Data resep minimal mencakup | Data/kontrak | Doctor ID. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RX-014 | §23 | Data resep minimal mencakup | Data/kontrak | Daftar item obat yang ditulis dokter. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RX-015 | §23 | Data resep minimal mencakup | Data/kontrak | Instruksi yang ditulis dokter. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RX-016 | §23 | Data resep minimal mencakup | Data/kontrak | Status. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RX-017 | §23 | Data resep minimal mencakup | Data/kontrak | Waktu penerbitan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RX-018 | §23 | Penerbitan | Aturan operasional/teknis | Resep hanya dokter, konfirmasi explicit, tersimpan dengan Doctor ID, label simulasi tidak untuk penebusan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-HISTORY-001 | §24 | Informasi | Data/kontrak | Tanggal pemeriksaan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-HISTORY-002 | §24 | Informasi | Data/kontrak | Lokasi kios. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-HISTORY-003 | §24 | Informasi | Data/kontrak | Hasil pengukuran. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-HISTORY-004 | §24 | Informasi | Data/kontrak | Status kualitas. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-HISTORY-005 | §24 | Informasi | Data/kontrak | Hasil EWS. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-HISTORY-006 | §24 | Informasi | Data/kontrak | Alasan peringatan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-HISTORY-007 | §24 | Informasi | Data/kontrak | Peninjauan dokter. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-HISTORY-008 | §24 | Informasi | Data/kontrak | Arahan dokter. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-HISTORY-009 | §24 | Informasi | Data/kontrak | Resep apabila ada. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-HISTORY-010 | §24 | Informasi | Data/kontrak | Konsultasi apabila ada. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-HISTORY-011 | §24 | Informasi | Data/kontrak | Bantuan dan rujukan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-HISTORY-012 | §24 | Informasi | Data/kontrak | Status tindak lanjut. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-HISTORY-013 | §24 | Informasi | Data/kontrak | Status sinkronisasi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-HISTORY-014 | §24 | Aturan | Aturan operasional/teknis | Warga hanya melihat riwayat sendiri. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-HISTORY-015 | §24 | Aturan | Aturan operasional/teknis | Dokter melihat riwayat yang berada dalam kewenangannya. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-HISTORY-016 | §24 | Aturan | Aturan operasional/teknis | Data kunjungan yang berbeda tidak boleh tercampur. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-HISTORY-017 | §24 | Aturan | Aturan operasional/teknis | Riwayat tidak boleh mengubah tanggal pengukuran asli. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-HISTORY-018 | §24 | Aturan | Aturan operasional/teknis | Perubahan data harus dapat ditelusuri. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-HISTORY-019 | §24 | Aturan | Aturan operasional/teknis | Data lama tetap dipertahankan sesuai kebijakan retensi yang disepakati. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-HISTORY-020 | §24 | Aturan | Aturan operasional/teknis | Jangan menampilkan hasil pemeriksaan terdahulu sebagai hasil sensor terbaru. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SYNC-001 | §25 | Bedakan | Aturan operasional/teknis | Data telah tersimpan lokal. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SYNC-002 | §25 | Bedakan | Aturan operasional/teknis | Data menunggu pengiriman. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SYNC-003 | §25 | Bedakan | Aturan operasional/teknis | Data sedang dikirim. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SYNC-004 | §25 | Bedakan | Aturan operasional/teknis | Data telah diterima server. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SYNC-005 | §25 | Bedakan | Aturan operasional/teknis | Data gagal dikirim. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SYNC-006 | §25 | Rancangan sinkronisasi | Aturan operasional/teknis | Setiap kunjungan dan pengukuran memiliki identitas unik. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SYNC-007 | §25 | Rancangan sinkronisasi | Aturan operasional/teknis | Data pengiriman ulang menggunakan ID yang sama. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SYNC-008 | §25 | Rancangan sinkronisasi | Aturan operasional/teknis | Gunakan idempotency agar retry tidak menghasilkan duplikasi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SYNC-009 | §25 | Rancangan sinkronisasi | Aturan operasional/teknis | Pertahankan waktu pengambilan asli. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SYNC-010 | §25 | Rancangan sinkronisasi | Aturan operasional/teknis | Simpan waktu penerimaan server secara terpisah. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SYNC-011 | §25 | Rancangan sinkronisasi | Aturan operasional/teknis | Catat status dan alasan kegagalan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SYNC-012 | §25 | Rancangan sinkronisasi | Aturan operasional/teknis | Lakukan pengiriman ulang secara terkendali ketika koneksi kembali. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SYNC-013 | §25 | Offline | Aturan operasional/teknis | Tidak mengklaim EWS offline jika engine hanya server; status offline UI bukan penyimpanan nyata. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RME-001 | §26 | Pemetaan konseptual dari proposal | Aturan operasional/teknis | Patient untuk identitas warga. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RME-002 | §26 | Pemetaan konseptual dari proposal | Aturan operasional/teknis | Encounter untuk kunjungan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RME-003 | §26 | Pemetaan konseptual dari proposal | Aturan operasional/teknis | Observation untuk hasil pemeriksaan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RME-004 | §26 | Pemetaan konseptual dari proposal | Aturan operasional/teknis | Device atau metadata untuk sumber pengukuran jika didukung. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RME-005 | §26 | Aturan | Aturan operasional/teknis | Gunakan mock adapter terlebih dahulu. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RME-006 | §26 | Aturan | Aturan operasional/teknis | Jangan mengirim data pasien asli. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RME-007 | §26 | Aturan | Aturan operasional/teknis | Jangan mengklaim integrasi resmi tanpa akses dan pengujian. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RME-008 | §26 | Aturan | Aturan operasional/teknis | Status diterima server SEHATI berbeda dari status diterima sistem RME. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RME-009 | §26 | Aturan | Aturan operasional/teknis | Jangan menampilkan status sinkronisasi berhasil sebelum terdapat respons yang sesuai. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-RME-010 | §26 | Aturan | Aturan operasional/teknis | Payload, format, serta autentikasi integrasi resmi hanya ditetapkan berdasarkan dokumentasi resmi dan akses yang sah. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-UI-001 | §30 | Aturan | Aturan operasional/teknis | Pertahankan identitas visual SEHATI. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-UI-002 | §30 | Aturan | Aturan operasional/teknis | Pertahankan tema hijau kebiruan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-UI-003 | §30 | Aturan | Aturan operasional/teknis | Gunakan Bootstrap 5.3 sebagai UI framework. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-UI-004 | §30 | Aturan | Aturan operasional/teknis | Gunakan CSS custom untuk mengikuti prototype. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-UI-005 | §30 | Aturan | Aturan operasional/teknis | Gunakan shared layout dan reusable Blade components. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-UI-006 | §30 | Aturan | Aturan operasional/teknis | Gunakan Blade partial jika komponen digunakan berulang. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-UI-007 | §30 | Aturan | Aturan operasional/teknis | Tetapkan warna, typography, spacing, border radius, ikon, dan status badge secara terpusat. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-UI-008 | §30 | Aturan | Aturan operasional/teknis | Jangan mencampurkan desain antaranggota tanpa kesepakatan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-UI-009 | §30 | Aturan | Aturan operasional/teknis | Jangan membuat halaman redundan. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-UI-010 | §30 | Aturan | Aturan operasional/teknis | Gunakan bahasa Indonesia yang sederhana. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-UI-011 | §30 | Aturan | Aturan operasional/teknis | Sediakan ukuran tombol yang sesuai penggunaan kios touchscreen. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-UI-012 | §30 | Aturan | Aturan operasional/teknis | Perhatikan kontras, keterbacaan, aksesibilitas, dan navigasi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-UI-013 | §30 | Aturan | Aturan operasional/teknis | Jangan mengandalkan warna saja untuk menjelaskan EWS. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-UI-014 | §30 | Aturan | Aturan operasional/teknis | Sediakan loading, empty state, validation error, network error, success state, dan confirmation state. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-UI-015 | §30 | Aturan | Aturan operasional/teknis | Gunakan `@vite` untuk aset yang dikelola Vite. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-UI-016 | §30 | Aturan | Aturan operasional/teknis | Gunakan Blade escaping yang aman. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-UI-017 | §30 | Aturan | Aturan operasional/teknis | Jangan menyimpan kredensial backend pada JavaScript. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-UI-018 | §30 | Aturan | Aturan operasional/teknis | Jangan menulis ulang aturan EWS atau penjadwalan di frontend. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-API-001 | §33 | Gunakan | Aturan operasional/teknis | Web routes untuk halaman Blade. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-API-002 | §33 | Gunakan | Aturan operasional/teknis | Named routes untuk navigasi dan form. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-API-003 | §33 | Gunakan | Aturan operasional/teknis | Controller untuk menyiapkan data Blade. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-API-004 | §33 | Gunakan | Aturan operasional/teknis | API routes untuk kebutuhan dinamis, perangkat IoT, polling, dan integrasi. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-API-005 | §33 | Gunakan | Aturan operasional/teknis | Prefix `/api/v1` untuk API yang digunakan bersama. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-API-006 | §33 | Gunakan | Aturan operasional/teknis | JSON response untuk request API. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-API-007 | §33 | Dokumentasikan kontrak setiap fitur | Data/kontrak | Route name. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-API-008 | §33 | Dokumentasikan kontrak setiap fitur | Data/kontrak | HTTP method. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-API-009 | §33 | Dokumentasikan kontrak setiap fitur | Data/kontrak | URL. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-API-010 | §33 | Dokumentasikan kontrak setiap fitur | Data/kontrak | Role. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-API-011 | §33 | Dokumentasikan kontrak setiap fitur | Data/kontrak | Input. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-API-012 | §33 | Dokumentasikan kontrak setiap fitur | Data/kontrak | Validation. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-API-013 | §33 | Dokumentasikan kontrak setiap fitur | Data/kontrak | Response. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-API-014 | §33 | Dokumentasikan kontrak setiap fitur | Data/kontrak | Struktur data yang diberikan ke Blade. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-API-015 | §33 | Dokumentasikan kontrak setiap fitur | Data/kontrak | Error response. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-API-016 | §33 | Dokumentasikan kontrak setiap fitur | Data/kontrak | Status code. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-API-017 | §33 | Dokumentasikan kontrak setiap fitur | Data/kontrak | Business rules. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-API-018 | §33 | Dokumentasikan kontrak setiap fitur | Data/kontrak | Contoh penggunaan dari JavaScript atau Blade. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-001 | §34 | Ketentuan | Aturan operasional/teknis | HTTPS pada deployment. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-002 | §34 | Ketentuan | Aturan operasional/teknis | Authentication. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-003 | §34 | Ketentuan | Aturan operasional/teknis | Authorization. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-004 | §34 | Ketentuan | Aturan operasional/teknis | Password hashing. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-005 | §34 | Ketentuan | Aturan operasional/teknis | CSRF protection. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-006 | §34 | Ketentuan | Aturan operasional/teknis | Input validation. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-007 | §34 | Ketentuan | Aturan operasional/teknis | SQL injection protection melalui parameter binding dan Eloquent. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-008 | §34 | Ketentuan | Aturan operasional/teknis | XSS protection. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-009 | §34 | Ketentuan | Aturan operasional/teknis | Rate limiting. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-010 | §34 | Ketentuan | Aturan operasional/teknis | Pembatasan ukuran serta jenis upload. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-011 | §34 | Ketentuan | Aturan operasional/teknis | Pembatasan akses terhadap data per pasien. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-012 | §34 | Ketentuan | Aturan operasional/teknis | Perlindungan IDOR. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-013 | §34 | Ketentuan | Aturan operasional/teknis | Environment variables. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-014 | §34 | Ketentuan | Aturan operasional/teknis | Audit log. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-015 | §34 | Ketentuan | Aturan operasional/teknis | Error handling yang tidak membocorkan data sensitif. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-016 | §34 | Khusus Neon | Aturan operasional/teknis | Koneksi menggunakan SSL/TLS. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-017 | §34 | Khusus Neon | Aturan operasional/teknis | Kredensial database hanya berada di backend. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-018 | §34 | Khusus Neon | Aturan operasional/teknis | Frontend tidak mengakses connection string. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-019 | §34 | Khusus Neon | Aturan operasional/teknis | Jangan membagikan password database melalui repository. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-020 | §34 | Khusus Neon | Aturan operasional/teknis | Gunakan credential dengan kewenangan yang sesuai. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-021 | §34 | Khusus Neon | Aturan operasional/teknis | Pisahkan database atau branch database pengembangan, testing, dan deployment. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-022 | §34 | Khusus Neon | Aturan operasional/teknis | Jangan menjalankan automated testing terhadap database deployment. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-023 | §34 | Khusus Vercel | Aturan operasional/teknis | Gunakan environment variables dari dashboard. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-024 | §34 | Khusus Vercel | Aturan operasional/teknis | Gunakan `APP_DEBUG=false` pada deployment. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-025 | §34 | Khusus Vercel | Aturan operasional/teknis | Lindungi `APP_KEY`. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-026 | §34 | Khusus Vercel | Aturan operasional/teknis | Gunakan secure session configuration. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-027 | §34 | Khusus Vercel | Aturan operasional/teknis | Jangan mencatat password, token, NIK, foto identitas, atau isi catatan kesehatan ke log publik. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |
| BR-SECURITY-028 | §34 | Data | Aturan operasional/teknis | Data asli dilarang meskipun security tersedia. | SRC-01; SRC-02 jika relevan | Baseline; keputusan final dan gate mengikuti §41 |


---
<a id="sec-45"></a>

## 45. Boilerplate final dan handoff pengembangan

**Package:** `SEHATI_Boilerplate_v1.1.zip` berisi satu project `SEHATI/` dengan `SEHATI_MASTER.md` yang identik dengan file standalone. Ini fondasi seluruh modul, bukan aplikasi kesehatan selesai. Tidak ada instalasi Laravel aktual atau deploy pada saat penyusunan; dependensi ditentukan di manifest, belum di-resolve.

### 45.1 Kepemilikan folder dan branch

| Owner | Branch | Folder utama | Frame |
| --- | --- | --- | --- |
| Rahmadevi | `feature/frontend-warga` | `resources/views/warga`, `resources/css/warga`, `resources/js/warga` | W01–W31, 30 frame unik |
| Isyana | `feature/frontend-dokter-kader` | `resources/views/dokter`, `resources/views/kader`, CSS/JS role terkait | D01–D13, K01/K03/K04/K05 (17 frame) |
| Valentino | `feature/backend` | `app`, `database`, `routes`, `config`, `tests`, `docs`, shared layout dan dependency | Semua backend + integrasi |

### 45.2 Isi boilerplate dan batas implementasi

| Area | File / deliverable | Status |
| --- | --- | --- |
| Laravel foundation | artisan, bootstrap/app.php, public/index.php, composer.json, config | Source scaffold; perlu install/run |
| Assets | package.json, vite.config.js, Bootstrap, app.css, app.js, Fetch helper | Source scaffold; build belum diuji |
| UI | 47 screen IDs, 41 route/view unik, shared Blade layout, role shells | Kerangka UI, bukan replika Figma final |
| Auth | User, LoginRequest, AuthController, middleware Role, VisitPolicy awal | Source tersedia; login/role tests belum dijalankan; kader resource deny until implemented |
| DB | 2 migrations, 10 tabel fondasi, 4 Eloquent models, UserFactory, local seeder | Migration belum dijalankan; entitas lain dirancang di §28 dan fase terkait |
| Domains | 13 service directories, 4 mock adapter directories, slot candidate helper | Struktur dan helper; fitur bisnis belum diimplementasi |
| EWS | database/fixtures/ews_rules.json (35 baris), scenarios.json | Spesifikasi dan expected outcomes, bukan rule engine executable; tidak tervalidasi klinis |
| API | 21 endpoint stub + bootstrap health, Postman collection | Stubs mengembalikan 501, tidak memberikan fake success; tidak mengakses pasien |
| Testing | PHPUnit test source, CI PostgreSQL, docs/VALIDATION.md | Lint dan consistency check terpisah; PHPUnit belum berjalan |
| Deployment | docs/DEPLOYMENT_GUIDE.md | Vercel tetap target; konfigurasi aktif belum dibuat sampai spike |

### 45.3 Langkah kerja

1. Valentino mengekstrak package ke clone kosong (jangan overwrite repo berisi pekerjaan anggota), instal PHP 8.4 dengan pdo_pgsql dan ekstensi Laravel, Composer 2, Node 22.12+, npm.
2. Jalankan `composer install`, `npm install`, salin `.env.example` menjadi `.env`, `php artisan key:generate`. Isi database development, bukan production; atur `SEHATI_DEMO_PASSWORD` minimal 12 karakter, jangan commit.
3. `php artisan migrate`, `php artisan db:seed`, `npm run build`, `php artisan serve`. Buka http://127.0.0.1:8000. Instruksi login pada baseline historis ini menggunakan email sintetis semua role. Setelah F1.4 lulus, Warga memakai NIK katalog lokal + password dan petugas tetap email; lihat §50.
4. Jalankan `php artisan sehati:check`, `php artisan route:list`, PHPUnit di PostgreSQL test terisolasi, lalu lakukan Vercel preview spike. Commit lockfiles asli setelah resolve dan bukti test; jangan mengarang lockfile.
5. Setelah baseline teruji, merge melalui PR, anggota clone/pull main dan membuat branch masing-masing. FE dapat mengerjakan layout dari shell sambil BE mengembangkan modul sesuai kontrak. Jangan menganggap placeholder sebagai fitur selesai.

### 45.4 Evidence gate

- [x] Pembagian kerja dan 29 keputusan desain ditetapkan; RTM diselaraskan.
- [x] Boilerplate source dan struktur file dibuat.
- [ ] Composer/npm install, Vite build, Laravel bootstrap dan PHPUnit.
- [ ] PostgreSQL Neon connection/migration, concurrency, role scope dan session.
- [ ] Vercel PHP runtime preview dan smoke test.
- [ ] Implementasi EWS, mock integrations, booking, riwayat dan sembilan skenario P01–P09.
- [ ] Perubahan visual Figma dan review tim.
- [ ] Commit/push GitHub melalui review.

Tidak boleh menyatakan semua sudah divalidasi secara teknis atau klinis hanya karena keputusan desain diselesaikan. Lihat `docs/VALIDATION.md` untuk pemeriksaan aktual.


---

## 46. Register aktualisasi fondasi dan Preview (11 Desember 2026)

Addendum ini memperbarui status bukti teknis historis pada §36, §38, §41 (PD-02), dan §45 tanpa mengubah 29 keputusan desain, kebutuhan klinis, RTM, atau pembagian tim. Pernyataan "belum diuji" pada boilerplate sebelumnya berlaku pada tanggal penyusunan paket, bukan status hasil spike saat ini.

### 46.1 Keputusan deployment terverifikasi

- PD-02: Vercel dipertahankan untuk Preview akademik dengan PHP community runtime `vercel-php@0.8.0`. Gate kelayakan fondasi Preview lulus; bukan persetujuan Production atau validasi klinis.
- PHP 8.4, Laravel 13.46, Node 22 (`^22.12.0`), Composer 2, lockfiles, Blade/Bootstrap/Vite dan PDO PostgreSQL telah digunakan pada fondasi. Entrypoint serverless `api/index.php` terpisah dari local `public/index.php`; static output `dist-vercel/static` dibuat dari allowlist Vite. Panduan aktual: `docs/DEPLOYMENT_GUIDE.md`.
- Local development `sehati_dev`, isolated local test DB `sehati_test`, Preview `sehati_preview`, reserved Production `neondb`. Preview menggunakan pooled Neon, TLS verify-full/system, restricted app role; migration melalui direct connection dan authorized role. Session/cache database, queue sync, temporary filesystem. Jangan menjalankan migration pada request atau menaruh secret di Vite.
- Clean Preview disetujui pada CP-04.9.7 (12/12). CP-04.10.1–.4 selesai: 13 deployment historis dihapus, satu Ready Preview dipertahankan, Production kosong, automation bypass dicabut, targeted expired diagnostic cache dihapus, sembilan backup lokal tetap dipertahankan. CP-04.10.5–.6 menunggu penerapan dokumen dan acceptance akhir.

### 46.2 Status bukti dan batasan

| Area | Status aktual |
| --- | --- |
| Composer/npm, Laravel bootstrap, Vite build | Validated |
| PHPUnit lokal | 12 tests / 90 assertions PASS |
| Neon migration dan role scope | Validated untuk fondasi; development/preview 11 public tables termasuk migrations, 3 synthetic users, 0 patient/visit |
| Preview PHP runtime, Blade/assets, JSON health | Validated |
| Session dan auth/RBAC | Validated; final auth 28/28, RBAC/request 18/18 |
| Upload/temp storage, DB timeout, pooled TLS/cache | Validated pada spike dengan batasan; tidak mengklaim workflow bisnis selesai |
| Security post-cleanup | 29/29 PASS; standard protection aktif; tidak ada automation bypass, shareable link atau exception |
| Resource | Vercel Hobby/Neon Free memadai untuk pengujian yang diamati; bukan jaminan kapasitas |
| Concurrency/booking locking, EWS, OCR, integrasi, P01–P09, klinis | Tetap pending sesuai fase implementasi |
| GitHub/CI dan B.8 handover | Pending; lokal belum diinisialisasi Git saat audit |

Tidak ada perubahan keputusan desain. Tidak ada data pasien nyata. Batasan serverless, cross-region latency, dan production branch protection yang belum aktif tetap tercatat. Rincian evidence dan residual risk: `docs/VALIDATION.md`. Jangan mengubah checklist fitur klinis menjadi selesai hanya karena fondasi Preview lulus.


---

## 47. Register final review fondasi — 11 Desember 2026 (B.8.6)

Register ini menjadi status bukti terbaru untuk §38.1, §45.4 dan §46; status lama dipertahankan sebagai riwayat, bukan pekerjaan yang harus diulang. Tidak mengubah requirement, 29 keputusan desain, RTM, kontrak API, atau pembagian tim.

| Subfase | Status pada penyusunan register | Bukti |
| --- | --- | --- |
| B.1–B.6 | Selesai | Workspace, environment, dependencies, Neon, local app dan tests telah diterima |
| B.7 | Selesai 100% | CP-04.10.5 dokumentasi 15/15; CP-04.10.6 acceptance 15/15 disetujui Valentino; PD-02 diterima untuk Preview akademik |
| B.8.1 | PASS | 176 baseline → 179 source; 165 unchanged, 11 modified, 3 added, 0 deleted/unexpected/unsafe; gate 12/12 |
| B.8.2 | PASS | 176/176 SHA-256 dan 24/24 tambahan; 10 folder arsip lokal dipertahankan |
| B.8.3 | PASS | PHP packages 106/106 cocok lockfile, extensions 14/14, konfigurasi 17/17, audit Composer/npm nol temuan |
| B.8.4 | PASS (scope teknis) | 45/45; 181 kandidat Git + 3 aset dipindai; 4 nilai secret lokal/backup dibandingkan, 0 exact/pattern findings |
| B.8.5 | PASS | 69 PHP lint, 4 JS syntax, isolation 13/13, PHPUnit 12 tests / 90 assertions, environment preservation 6/6 |
| B.8.6 | Menunggu pemasangan dan verifikasi dokumen ini | Dokumentasi terbaru |
| B.8.7–B.8.8 | Pending | Team readiness, izin publikasi, acceptance akhir |
| C / GitHub | Pending | Init, commit, push, branch/PR, actual CI |

Fase B resmi 7/8 (87,5%); B.8 5/8 (62,5%) pada saat penyusunan. F0.2 terverifikasi untuk fondasi; F0.3 terverifikasi untuk scope spike; F0.1 masih membutuhkan bukti Git dan izin publikasi, F0.4 membutuhkan kesepakatan tim dan verifikasi workflow Git. Gate F0 master belum ditutup.

### 47.1 Baseline dan batasan handover

- Preview diterima: `sehati-1ui4s5omy`, satu Ready deployment, tanpa Production deployment; Standard Protection aktif, automation bypass dicabut. Neon tiga branch dipertahankan, Production kosong dan belum branch-protected. Hanya data sintetis.
- PHP 8.4.28 lokal, Composer 2.9.5, Node 22.24.0, npm 10.9.9, Laravel 13.46.0, Sanctum 4.5.0, Pint 1.32.3, PHPUnit 12.5.48, Bootstrap 5.3.9, Vite 8.4.2; lockfiles menjadi sumber versi dependency.
- Backup sebagian hanya memiliki fingerprint saat ini; full restore belum diuji. Secret scan terbatas pada file/pola/nilai yang diperiksa; tidak mencakup secret Preview yang tersimpan di Vercel, encoding arbitrer, atau izin publikasi identitas. Ulangi pemeriksaan kandidat aktual sebelum commit setelah perubahan dokumen.
- Test lokal bukan bukti CI GitHub. Belum ada commit/push, load/concurrency test, validasi klinis, atau penyelesaian P01–P09 dan modul bisnis.
- README dan TESTING_GUIDE diperbarui untuk onboarding dengan lockfiles; setiap anggota memakai DB development miliknya atau environment terisolasi yang disetujui. Jangan membagikan credential owner/Preview atau menjalankan migration/seeding pada database bersama tanpa persetujuan.


---

## 48. Baseline resmi pengembangan dan persiapan GitHub — 11 Desember 2026

Register ini memperbarui status §47 tanpa mengubah requirement, RTM, PD-01–PD-29, kontrak, atau ownership. Fase B diterima 100% berdasarkan konfirmasi project owner; Gate F0 tetap terbuka sampai persyaratan kolaborasi GitHub tervalidasi.

| Milestone | Status dan bukti |
| --- | --- |
| B.8.6 | PASS, 25/25; lima dokumen terpasang dan hash diverifikasi |
| B.8.7 | PASS, 10/10; owner mengonfirmasi team agreement 6/6 termasuk persetujuan publikasi nama ketiga anggota |
| B.8.8 / B.8 / B | Accepted 100%; owner menyetujui final checklist 20/20, residual limitations dan carry-forward checks |
| C.1 | PASS, 10/10; repository public valentinokevin/SEHATI, default branch setting main, remote kosong saat pemeriksaan, owner/admin terverifikasi |
| C.2.1 | PASS, preflight 4/4 dan initialization 11/11; local main belum memiliki commit; origin HTTPS benar; noreply author dikonfigurasi khusus repository; GIT_ASKPASS diisolasi hanya pada subprocess saat initialization recovery |
| C.2.2 | PASS, 11/11 untuk konfigurasi; upstream SHA 3/3, environment consistency 13/13, security settings 8/8 berdasarkan konfirmasi owner dan screenshot email privacy; eksekusi CI belum diuji |
| C.2.3 | Dokumentasi ini disiapkan untuk freeze; pemasangan dan verifikasi hash pending |
| C.2.4–C.2.7 | Pending: final inventory, staging, staged secret/privacy audit, acceptance |
| C.3–C.8 | Pending: initial commit/push, CI run, governance, feature branches, collaborator onboarding, final acceptance |

### 48.1 Baseline pengembangan dan batas publikasi

- Fase B 8/8 selesai; C.1 selesai dan C.2.1–C.2.2 selesai. Main lokal telah diinisialisasi, tetapi belum ada commit, staged file, push, atau feature branch. Default branch setting remote bukan bukti branch aktual. Autentikasi push terminal belum terbukti oleh akses baca public.
- Branch yang direncanakan tetap `main`, `feature/backend`, `feature/frontend-warga`, `feature/frontend-dokter-kader`. Persetujuan tim sudah diterima melalui owner; setup perangkat kedua anggota frontend dan akses collaborator masih pending.
- Workflow `.github/workflows/ci.yml` menggunakan `contents: read`, checkout tanpa persist credentials, timeout 15 menit, tiga action pins full-length SHA, PHP 8.4, Node 22, PostgreSQL 16 disposable. Migration hanya setelah pemeriksaan config dan identitas DB. CI tidak memerlukan Neon credentials. Lihat TESTING_GUIDE dan VALIDATION untuk prosedur dan bukti.
- Owner mengonfirmasi mandatory SHA pinning, approval seluruh external contributors, default read-only contents/packages, larangan Actions create/approve PR, retention 90 hari dan allow all actions. Screenshot menunjukkan email privacy serta block command-line pushes exposing private email aktif. Jangan memasukkan alamat email pribadi, token, NIM, data pasien, backup atau runtime artifacts ke repository.
- Target inventory setelah CI dan dokumentasi: 179 source files, 162 unchanged, 14 approved modified (termasuk lima dokumen operasional dan CI), tiga approved added, nol deleted terhadap baseline 176 file. Ini target, bukan hasil C.2.4. Dua belas folder backup/arsip telah dipertahankan sebelum freeze; backup baru dibuat saat pemasangan.
- Final staging audit wajib terhadap isi index aktual, termasuk dokumen yang berubah sesudah B.8.4. Nama anggota yang disetujui boleh dipublikasikan; persetujuan nama bukan izin memublikasikan informasi pribadi lainnya.
- Baseline Preview tetap diterima untuk demonstrasi akademik, bukan Production atau klinis. Tidak ada perubahan Vercel/Neon pada C.1–C.2.2. Seluruh residual limitations pada §46–47 tetap berlaku; CI aktual, end-to-end business workflows, P01–P09, concurrency/load, validasi EWS/klinis belum selesai.

---

<a id="sec-49"></a>

## 49. Team Onboarding & Development Handoff — 11 Desember 2026

> **Catatan status F1.4:** bagian ini mempertahankan snapshot onboarding historis. Jumlah migration, instruksi login dan perintah setup harus disesuaikan dengan branch serta environment aktual. Untuk kandidat F1.4, lihat §50 dan `docs/F1_4_6_SECURITY.md`. Database test lokal telah diverifikasi memiliki 32 application tables dan delapan migration. Jangan menganggap snapshot ini sebagai instruksi untuk migration atau seeding database bersama.

**Mulai dari bagian ini jika Anda baru bergabung.** Bagian 49 adalah panduan operasional terbaru; status historis pada metadata awal, §43–48, README dan dokumen testing dibaca berdasarkan tanggalnya. Keputusan desain §41, kebutuhan, RTM, kontrak API, EWS, screen mapping dan pembagian kerja tetap berlaku, dengan koreksi autentikasi §50. Addendum ini tidak mengganti spesifikasi atau mengubah source code aplikasi.

### 49.1 Status baseline aktual dan batasan

| Milestone | Status / evidence |
| --- | --- |
| Fase B | Accepted 100% (§48) |
| C.1–C.2 | Selesai; freeze 25/25, source integrity 20/20, staging 40/40; 181 staged files; staged audit 15/15, empat nilai secret dibandingkan, nol temuan dalam cakupan pemeriksaan; owner menyetujui publikasi 5/5 |
| C.3 | Initial root commit `ef9d92dedc9a6b6cb56f295a24749d5fad4c874c`; 181 file; tree `991a1a1315f60db7e88c9ca8a72c2d59f8aa8953`; push dan author privacy terverifikasi |
| C.4 | CI pertama gagal pada guard alamat PostgreSQL container, bukan hasil uji login; recovery commit `71065307762d8e134ec12195c4a2e57d99c2fd35` mengubah CI dan AuthenticationTest saja; local regression 12/90 PASS; [CI Run #2](https://github.com/valentinokevin/SEHATI/actions/runs/48728020239) success, 12 tests / 90 assertions, 2 migrations, database isolation PASS |
| C.5 | Ruleset awal SEHATI Main Protection Active diterima berdasarkan validasi owner; screenshot branch menunjukkan ikon protection. Owner kemudian mengonfirmasi pembentukan konfigurasi dua ruleset (lihat §49.7). Enforcement PR aktual dan detail konfigurasi revisi belum diverifikasi independen |
| C.6 | Tiga feature branch dibuat dari `7106530`; keempat branch identik saat verifikasi, check status 1/1 pada screenshot owner |
| C.7.1 | Dua invitation dikirim; keduanya masih Pending Invite pada screenshot terakhir |
| C.7.2–C.7.5 | Pending: penerimaan invitation, akses tulis, setup perangkat, runtime, collaboration acceptance |
| C.8 / F0 | Pending; Fase C 6/8 (75%) saat addendum disusun |

Repository public: https://github.com/valentinokevin/SEHATI. Tidak perlu menerima undangan untuk sekadar clone public, tetapi wajib menerima undangan sebelum kolaborasi write/PR sesuai workflow tim. Saat ini fondasi teruji, bukan aplikasi medis selesai. API stub 501, UI shell, EWS executable, integrasi, booking, P01–P09, concurrency/load dan validasi klinis tetap mengikuti gate fase implementasi. Preview akademik tetap terproteksi; Production tidak diaktifkan. Warning Node.js 20 pada dua action pins tercatat sebagai maintenance, bukan kegagalan CI. Tidak ada perubahan Neon/Vercel melalui addendum ini. Audit secret terbatas cakupannya.

Addendum ini disiapkan sebagai dokumen distribusi tim berdasarkan file master pada commit recovery. Sebelum addendum masuk `main` melalui PR, salinan di repository masih berakhir pada §48. Setelah merge, gunakan versi terbaru di repository; jangan menimpa pekerjaan anggota dengan ZIP boilerplate lama. Catat acceptance baru berdasarkan bukti, bukan berdasarkan instruksi ini.

### 49.2 Akun, branch, dan batas tanggung jawab

| Anggota | GitHub | Branch | Kepemilikan utama |
| --- | --- | --- | --- |
| Valentino Kevin Iversen (BE, koordinator) | `valentinokevin` | `feature/backend` | `app/`, `database/`, `routes/`, `config/`, `tests/`, `docs/`, shared layout, dependency, CI/deployment; seluruh backend dan integrasi |
| Rahmadevi Shetyaning Utamy (FE-A) | `rhmaadevii` | `feature/frontend-warga` | `resources/views/warga/`, `resources/css/warga/`, `resources/js/warga/`; 30 frame unik Warga W01–W31 |
| Isyana Azhara Fajrizqi (FE-B) | `isyanafajrzqi-hue` | `feature/frontend-dokter-kader` | `resources/views/dokter/`, `resources/views/kader/`, CSS/JS role terkait; 13 frame Dokter D01–D13 dan 4 frame Kader K01/K03/K04/K05 |

Total 47 frame, 41 route/view unik. Lihat §7, §31, §45.1 dan `docs/SCREEN_MAP.json`. Folder CSS/JS role yang belum ada boleh ditambahkan dalam scope sendiri. Aset publik harus role-scoped dan disepakati bila shared. Batas ownership adalah kesepakatan tim, bukan pembatasan akses tulis per folder/branch yang otomatis diberlakukan oleh GitHub. Perubahan shared layout, komponen bersama, route, dependency, API/schema, CI, atau konfigurasi lintas role memerlukan koordinasi Valentino. Jangan mengubah file anggota lain untuk mengatasi masalah integrasi secara sepihak.

### 49.3 Langkah 1 — Akun dan tools

1. Login GitHub dengan akun masing-masing, aktifkan email privacy dan salin alamat noreply milik sendiri dari https://github.com/settings/emails. Jangan gunakan identitas Valentino untuk commit anggota. Aktifkan opsi block command line pushes exposing private email.
2. Terima undangan pada https://github.com/valentinokevin/SEHATI/invitations atau notification/email GitHub. Laporkan ke owner jika akun salah atau undangan tidak terlihat. Owner memverifikasi dua collaborator aktif, bukan sekadar invitation terkirim.
3. Instal Git, VS Code, PHP **8.4.x** CLI, Composer 2, Node **22.x minimal 22.12.0**, npm, dan PostgreSQL 16 lokal. Versi lockfile tidak diubah. PHP harus memiliki `pdo_pgsql`, `pgsql` bila tersedia, mbstring, dom, xml, curl, zip serta ekstensi yang disyaratkan Composer/Laravel (antara lain ctype, fileinfo, filter, hash, openssl, pcre, PDO, session, tokenizer). Periksa PHP CLI yang benar, bukan hanya versi PHP pada web server.

| Platform | Cara setup tools |
| --- | --- |
| macOS | Gunakan Homebrew atau installer resmi yang kompatibel. Jika memakai Homebrew, formula versi `php@8.4`, `node@22`, `postgresql@16`, `composer`, dan `git`; tambahkan bin formula versi ke PATH sesuai petunjuk instalasi. Jalankan service PostgreSQL 16 milik sendiri. Jangan mengubah service/cluster PostgreSQL yang telah dipakai proyek lain. |
| Windows | Gunakan Git for Windows, PHP 8.4 CLI Windows (aktifkan ekstensi pada `php.ini` yang ditunjukkan `php --ini`), Composer installer yang menunjuk PHP tersebut, Node.js 22, dan PostgreSQL 16 installer. Tambahkan direktori bin yang diperlukan ke PATH; buka ulang terminal PowerShell atau Git Bash. Untuk PowerShell yang membatasi npm.ps1 gunakan `npm.cmd` sebagai pengganti `npm`, tanpa melonggarkan kebijakan sistem secara global. |

Verifikasi (berlaku untuk kedua OS):

```bash
git --version
php -v
php --ini
php -m
composer --version
node --version
npm --version
psql --version
```

Gunakan dokumentasi resmi bila perlu: https://git-scm.com/ ; https://www.php.net/downloads.php ; https://getcomposer.org/download/ ; https://nodejs.org/ ; https://www.postgresql.org/download/ ; https://code.visualstudio.com/ . Jika versi atau extension belum sesuai, hentikan setup dan perbaiki; jangan bypass platform requirements atau meng-upgrade lockfile agar install lolos. Versi baseline owner tercatat pada §47.1.

### 49.4 Langkah 2 — Clone, branch, dan dependency

Jalankan hanya di lokasi yang belum berisi folder SEHATI. Mac: `cd ~/Documents`; Windows PowerShell: `Set-Location (Join-Path $HOME 'Documents')` (atau folder kerja pilihan jika Documents berbeda). Jalankan **salah satu** blok sesuai anggota, bukan semuanya.

**Rahmadevi:**

```bash
git clone --branch feature/frontend-warga https://github.com/valentinokevin/SEHATI.git
cd SEHATI
```

**Isyana:**

```bash
git clone --branch feature/frontend-dokter-kader https://github.com/valentinokevin/SEHATI.git
cd SEHATI
```

**Valentino:** workspace sudah tersedia; jangan clone/overwrite ulang. Dari root yang bersih, `git fetch origin`, lalu `git switch --track origin/feature/backend` jika branch lokal belum ada; jika sudah ada, `git switch feature/backend`. Pastikan worktree bersih dan sinkron sebelum mulai.

Setiap anggota mengatur Git khusus repository dengan nama dan noreply sendiri (ganti placeholder sebelum menjalankan):

```bash
git config --local user.name "NAMA LENGKAP SENDIRI"
git config --local user.email "ALAMAT NOREPLY SENDIRI"
git remote -v
git branch -vv
git status --short --branch
git rev-parse HEAD
composer install --no-interaction --prefer-dist
composer check-platform-reqs
npm ci --include=dev
```

Stop jika salah branch, remote berbeda, dependency gagal, atau ada perubahan yang tidak diketahui. Jangan memakai `composer update`, `npm update`, `npm audit fix --force`, `--ignore-platform-reqs`, atau memodifikasi lockfiles tanpa koordinasi. Clone setelah ada commit onboarding baru boleh memiliki HEAD yang lebih baru dari `7106530`; verifikasi baseline tetap ancestor dengan `git merge-base --is-ancestor 71065307762d8e134ec12195c4a2e57d99c2fd35 HEAD` (exit code 0 berarti ancestor). Jika sudah memiliki clone, gunakan `git fetch origin` dan cek branch/working tree, jangan clone ulang atau force reset.

### 49.5 Langkah 3 — Database development independen dan .env

**Default onboarding FE:** PostgreSQL 16 native lokal pada laptop masing-masing, database `sehati_dev`, role khusus `sehati_dev_app`, tanpa Neon/Vercel credentials. Nama ini dapat sama di laptop berbeda karena server terpisah. Jangan memakai database owner, Preview, Production, atau server bersama. Jika diperlukan Neon development, minta backend owner menyiapkan branch/role yang terisolasi dan mengirim credential lewat kanal privat yang disetujui; TLS minimal `require`, gunakan direct connection untuk migration. Instruksi lokal berikut tidak berlaku otomatis untuk Neon.

Pada cluster PostgreSQL lokal yang baru, masuk `psql` sebagai administrator **lokal** milik sendiri (mis. `psql -h 127.0.0.1 -p 5432 -U postgres -d postgres`; pada Homebrew role admin awal bisa berupa nama user macOS). Pastikan cluster memang lokal dan tidak dipakai proyek lain. Buat role/database berikut hanya jika belum ada; jika sudah ada, verifikasi ownership dan data, jangan drop/reset.

```sql
CREATE ROLE sehati_dev_app LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION;
\password sehati_dev_app
CREATE DATABASE sehati_dev OWNER sehati_dev_app;
\q
```

`\password` adalah perintah interaktif psql, bukan SQL biasa; pilih password unik, jangan tampilkan ke chat. Jika role/database sudah ada, gunakan database dedicated yang disetujui dan cocokkan preflight, bukan membuat ulang atau mengambil alih. Pada Windows bisa memakai SQL Shell (psql) atau pgAdmin dengan langkah ekuivalen. Tidak ada keharusan membagikan password admin kepada anggota lain.

Salin template **hanya jika .env belum ada**.

macOS / Git Bash:

```bash
test ! -e .env && test ! -L .env && cp .env.example .env
```

Windows PowerShell:

```powershell
if (-not (Test-Path -LiteralPath .env)) { Copy-Item .env.example .env }
```

Edit `.env` melalui editor lokal. Pertahankan konfigurasi template lainnya, isi berikut dengan nilai pribadi, jangan menyalin placeholder literal sebagai password:

```dotenv
APP_ENV=local
APP_DEBUG=false
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=sehati_dev
DB_USERNAME=sehati_dev_app
DB_PASSWORD="<password role lokal milik sendiri>"
DB_SSLMODE=prefer
DB_SSLROOTCERT=null
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
SEHATI_DEMO_PASSWORD="<password demo sintetis unik minimal 12 karakter>"
```

`DB_URL` harus tidak terisi, `.env.local`, `.env.testing` dan config cache tidak boleh menimpa target. Jangan menyalin `.env` owner atau menjalankan `vercel env pull`. Jangan gunakan password testing pada development. Pada macOS/Git Bash `chmod 600 .env`; Windows gunakan ACL user lokal yang sesuai. Hanya pada `.env` baru dengan APP_KEY kosong jalankan `php artisan key:generate`. Jangan regenerasi key environment yang telah berjalan. Verifikasi `git check-ignore .env` menampilkan `.env`; `git ls-files -- .env` harus kosong. `php artisan sehati:check` memeriksa runtime, **bukan** identitas database.

**Preflight wajib sebelum migration dan seeding:** simpan helper PHP berikut di luar repository (mis. `../sehati-db-check.php`), jalankan dari root SEHATI. Ini bukan bagian source project dan tidak boleh di-commit. Helper membaca konfigurasi Laravel efektif, hanya menjalankan SELECT, tidak mencetak password. Argumen `dev` dipakai untuk setup lokal; argumen `test` memakai environment test yang dipaksa sesuai PHPUnit. Apabila gagal, jangan lanjut ke migration/seed/test. Pastikan `.env` ada dan tidak mengandung nilai yang berasal dari server deployment.

```php
<?php
$mode = $argv[1] ?? '';
if (!in_array($mode, ['dev', 'test'], true) || !is_file('.env')
    || is_link('.env') || file_exists('.env.local') || is_link('.env.local')
    || file_exists('.env.testing') || is_link('.env.testing')
    || file_exists('bootstrap/cache/config.php') || is_link('bootstrap/cache/config.php')) {
    fwrite(STDERR, "STOP: mode atau environment override tidak aman.\n"); exit(1);
}
if ($mode === 'test') {
    // Ambil nilai sintetis dari konfigurasi test yang sudah di-review.
    $xml = simplexml_load_file('phpunit.xml');
    if (!$xml) { exit(1); }
    $expected = ['APP_ENV'=>'testing','APP_DEBUG'=>'false','DB_CONNECTION'=>'pgsql',
        'DB_HOST'=>'127.0.0.1','DB_PORT'=>'5432','DB_DATABASE'=>'sehati_test',
        'DB_USERNAME'=>'postgres','DB_PASSWORD'=>'sehati_ci_only','DB_URL'=>'',
        'DB_SSLMODE'=>'disable','SESSION_DRIVER'=>'array','CACHE_STORE'=>'array',
        'QUEUE_CONNECTION'=>'sync'];
    $actual = [];
    foreach ($xml->php->env as $e) {
        if ((string)$e['force'] === 'true') { $actual[(string)$e['name']] = (string)$e['value']; }
    }
    foreach ($expected as $k => $v) {
        if (!array_key_exists($k, $actual) || $actual[$k] !== $v) { exit(1); }
        putenv("$k=$v"); $_ENV[$k] = $v; $_SERVER[$k] = $v;
    }
    if (getenv('GITHUB_ACTIONS') === 'true' || getenv('SEHATI_CI_DB_SERVER_ADDR')) { exit(1); }
}
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
try {
    $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $db = $mode === 'dev' ? 'sehati_dev' : 'sehati_test';
    $role = $mode === 'dev' ? 'sehati_dev_app' : 'postgres';
    $c = config('database.connections.pgsql');
    if (!app()->environment($mode === 'dev' ? 'local' : 'testing')
        || config('app.debug') !== false || config('database.default') !== 'pgsql'
        || $c['host'] !== '127.0.0.1' || (string)$c['port'] !== '5432'
        || $c['database'] !== $db || $c['username'] !== $role || !empty($c['url'])) { exit(1); }
    if ($mode === 'test' && ($c['sslmode'] !== 'disable' || config('session.driver') !== 'array'
        || config('cache.default') !== 'array' || config('queue.default') !== 'sync')) { exit(1); }
    $r = \Illuminate\Support\Facades\DB::selectOne('SELECT current_database() AS db, current_user AS role, host(inet_server_addr()) AS addr, inet_server_port() AS port');
    if ($r->db !== $db || $r->role !== $role || $r->addr !== '127.0.0.1' || (int)$r->port !== 5432) { exit(1); }
    if ($mode === 'test' && \Illuminate\Support\Facades\Schema::hasTable('users')
        && \Illuminate\Support\Facades\DB::table('users')->count() !== 0) { exit(1); }
    echo "PASS: $mode, $db, $role, 127.0.0.1:5432\n";
} catch (\Throwable $e) { fwrite(STDERR, "STOP: database preflight gagal; periksa konfigurasi secara privat.\n"); exit(1); }
```

Catatan: **wajib melihat teks PASS yang tepat**, bukan hanya exit code. Jangan menjalankan perintah mutasi jika pesan PASS tidak muncul. Jalankan `php ../sehati-db-check.php dev`. Untuk fresh workspace pastikan database dev memang kosong/dedicated sebelum migration. Jangan mengubah environment di sela preflight dan migration.

### 49.6 Langkah 4 — Jalankan aplikasi dan validasi lokal

Setelah preflight dev benar dan database dedicated disetujui:

```bash
php artisan migrate
php artisan db:seed
npm run build
php artisan sehati:check
php artisan route:list
php artisan serve --host=127.0.0.1 --port=8000
```

Jalankan berurutan; berhenti jika ada error. Jangan menjalankan `migrate:fresh`, `migrate:reset`, `db:wipe`, truncate, atau seeding terhadap database bersama. Seeder hanya local/testing, membuat tiga user sintetis baru jika belum ada, tidak mengganti password user lama. Buka http://127.0.0.1:8000. Instruksi historis baseline sebelum F1.4: login dengan password demo lokal dan email sintetis tiga role. Setelah F1.4 lulus, gunakan NIK katalog lokal untuk Warga dan `kader@example.test` / `dokter@example.test` untuk petugas; lihat §50. Jangan menggunakan identitas asli. Periksa halaman masing-masing role, guest redirect, dan aset tanpa error browser. Untuk hot reload, gunakan terminal kedua `npm run dev` (lokal saja); gunakan `npm run build` lagi sebelum review. Jangan expose dev server ke internet. Tampilan shell dan respons 501 pada API yang belum diimplementasikan masih wajar; jangan memalsukan data sukses.

**Isolated regression (jika menjalankan PHPUnit lokal):** gunakan PostgreSQL 16 lokal disposable `sehati_test` pada 127.0.0.1:5432, role `postgres`, password test-only yang ditetapkan `phpunit.xml`. Jangan reset password administrator yang sudah digunakan; apabila role/port/password berbenturan, koordinasikan instance test terisolasi yang sesuai baseline dengan backend owner. Jangan mengubah `phpunit.xml` untuk menunjuk development, shared DB, Neon atau Preview. Jangan menjalankan seeder demo pada test DB. Buat database test kosong pada instance yang disetujui, ownership `postgres`; migration test harus menggunakan 13 environment testing dari `phpunit.xml`, bukan sekadar `php artisan migrate --env=testing` (PHPUnit overrides hanya berlaku dalam proses test). Owner dapat membantu provisioning sesuai `docs/TESTING_GUIDE.md`. Sebelum PHPUnit pastikan dua migration test tersedia, `php ../sehati-db-check.php test` menampilkan PASS dan user kosong. Jalankan:

```bash
php vendor/bin/phpunit --testdox
php ../sehati-db-check.php test
```

Target baseline 12 tests / 90 assertions; users test tetap 0, `.env` dan `phpunit.xml` tidak berubah. Jika belum memiliki test DB sesuai baseline, tandai local regression pending, gunakan CI pada branch/PR untuk verifikasi dan minta BE membantu; jangan mematikan guard. CI memverifikasi alamat internal PostgreSQL container secara dinamis (tidak mengasumsikan 172.18.0.2 selalu sama). Local guard tetap loopback. Test coverage fondasi tidak berarti seluruh business flow telah tervalidasi.

### 49.7 Langkah 5 — Workflow pengembangan dan Pull Request

- Mulai sesi dengan membaca §49, §41, §42, task fase dan screen IDs terkait, `docs/FRONTEND_GUIDELINES.md`, `docs/SCREEN_MAP.json`, `docs/API_CONTRACT.md`, dan `docs/SCHEMA_BASELINE.md`. Figma gunakan tautan resmi pada §3. UI Blade/Bootstrap 5.3/Vanilla JS mengikuti teal tokens, bahasa Indonesia, escaping Blade, CSRF, dan data scoped dari backend. Jangan mengganti warna EWS berdasarkan pilihan frontend; jangan menyisipkan fake API success, NIK atau data kesehatan asli.
- Pada branch sendiri yang bersih, `git fetch origin`, `git pull --ff-only`, lalu `git merge origin/main` bila perlu; selesaikan konflik bersama owner file, jangan force push. Selalu periksa branch sebelum mengedit. Jika merge gagal atau worktree tidak bersih, berhenti dan koordinasi.
- Ubah file yang sesuai ownership, uji lokal, lihat diff dan stage hanya file yang telah diperiksa. Contoh FE-A (sesuaikan file yang benar-benar diubah):

```bash
git status --short --branch
git diff
git add -- resources/views/warga/home.blade.php
git diff --cached --check
git diff --cached --stat
git diff --cached
git commit -m "feat(warga): refine kiosk home layout"
git push origin feature/frontend-warga
```

FE-B dan BE gunakan branch serta file milik masing-masing. Jangan `git add .` tanpa review. Jangan kirim output yang mengandung credential. Gunakan Conventional Commits sesuai §8. Setelah push, buka Pull Request base `main`, compare branch sendiri, masukkan task ID, screen IDs, ringkasan perubahan, file/shared contract yang terdampak, bukti testing, screenshot UI bila relevan, dan keterbatasan. Semua anggota termasuk owner wajib menggunakan PR, menyelesaikan diskusi, memastikan status check `test` lulus dan branch up to date. Berdasarkan konfigurasi dua ruleset yang dikonfirmasi owner: `SEHATI Main Protection` aktif pada default branch, tanpa bypass, required approvals 0, tetap mewajibkan PR dan CI serta melarang penghapusan dan force push main. `SEHATI Peer Review` aktif pada default branch, mewajibkan satu approval dari reviewer lain dan dismiss stale approvals; bypass `Repository admin` hanya untuk Pull Requests. Owner dapat merge PR sendiri melalui bypass khusus peer review, bukan self-approval, dan tetap tunduk pada ruleset utama. Anggota frontend tetap membutuhkan minimal satu approval dari anggota lain yang berwenang. Detail pengaturan revisi dan enforcement harus dibuktikan melalui PR aktual; jangan bypass CI, mengubah ruleset untuk meloloskan PR, atau push langsung ke main. Jangan mencoba menguji enforcement dengan push destruktif ke main. Setelah merge, sinkronkan branch sendiri; jangan hapus tiga branch kerja permanen. Owner mengoordinasikan merge dan deployment; jangan mengaktifkan auto-deployment production atau menghubungkan credential pribadi.

### 49.8 Master prompt untuk AI coding assistant (copy-paste)

Gunakan teks berikut **bersama file master ini** pada awal setiap sesi; ganti placeholder, berikan akses source repo/hasil inspeksi sesuai kebutuhan. Jangan upload `.env`, dump database, backup, token, screenshot credential, atau data nyata. AI yang tidak dapat mengakses repo harus meminta file relevan, bukan mengarang source code.

```text
Anda membantu pengembangan SEHATI, demonstrasi akademik Smart Telehealth Kiosk.
Baca SEHATI_MASTER.md secara utuh; §49 adalah onboarding/status terbaru,
§41 register keputusan final, §42 aturan AI, dan §7/§45 ownership.
Nama saya: [nama sendiri]. Role: [FE-A / FE-B / BE].
Branch kerja: [branch yang ditetapkan]. Fase/task ID: [isi].
Screen ID / requirement ID / target pekerjaan: [isi].
Periksa branch, git status dan source code aktual sebelum mengusulkan perubahan.
Pertahankan PHP 8.4/Laravel 13, PostgreSQL, Blade, Bootstrap, Vanilla JS, Vite;
ikuti lockfile, Figma, SCREEN_MAP, API contract, schema baseline, EWS dan RTM.
Kerjakan hanya scope milik saya, koordinasikan shared file atau perubahan kontrak.
Jangan buat fake success pada stub 501, diagnosis/keputusan medis nyata,
credential aktif palsu, atau gunakan data pasien asli. Jangan baca atau cetak secret.
Jangan overwrite project, ubah .env owner, reset shared DB, force push, push main,
merge PR, mengubah Neon/Vercel, atau menambah dependency tanpa persetujuan.
Berikan rencana pendek, file yang diubah, implementasi fokus, dan perintah
validasi yang dapat dijalankan. Jangan klaim PASS tanpa output nyata.
Tunjukkan perubahan yang belum disetujui, blocker, dan bukti untuk review PR.
Gabungkan langkah yang aman, tetapi hentikan proses pada kegagalan checkpoint.
```

### 49.9 Checklist C.7 dan bukti yang dikirim ke owner

Setiap anggota mengirimkan ringkasan berikut (teks atau screenshot terpotong, tanpa email pribadi, password, connection string, APP_KEY, token, NIK, catatan medis). Tidak diperlukan mengirim `.env` atau seluruh log terminal. GitHub public clone saja bukan bukti akses tulis. Owner memverifikasi permission collaborator setelah undangan diterima, dan PR aktual akan menguji enforcement. Bukti runtime dari satu laptop tidak menggantikan bukti laptop lainnya.

| Bukti | Rahmadevi | Isyana |
| --- | --- | --- |
| C.7.2 Invite accepted / write permission terverifikasi | Pending | Pending |
| OS dan versi PHP/Composer/Node/npm/PostgreSQL/Git | Pending | Pending |
| C.7.3 Clone + composer install + npm ci + local env/key | Pending | Pending |
| Dedicated DB preflight, migrations, synthetic seeder | Pending | Pending |
| C.7.4 Branch tracking + build + runtime/role smoke test | Pending | Pending |
| Local regression (jika tersedia) / CI evidence | Pending | Pending |
| C.7.5 Pemahaman scope, Git/PR, keamanan, AI prompt; acceptance owner | Pending | Pending |

Minimal ringkasan: nama, OS, username GitHub, invitation accepted, branch, commit SHA, hasil `git status --short --branch`, versi tools, hasil build, PASS preflight DB (tanpa credentials), migration/seed, halaman role dapat dibuka, hasil test/CI atau blocker. Setelah C.7 diterima, C.8 menguji collaboration workflow dan gate F0 berdasarkan bukti aktual; jangan mengklaim selesai sebelum review owner.

### 49.10 Pengendalian dokumen

Owner menyimpan addendum ini pada `SEHATI_MASTER.md` melalui branch `feature/backend` dan PR ke `main`. Owner dapat menggunakan bypass khusus peer review sesuai §49.7 tanpa menunggu collaborator reviewer, tetapi wajib lulus CI dan seluruh aturan utama. Verifikasi diff hanya menambah §49 terhadap blob master yang terverifikasi pada `7106530`; cek secret/privacy sebelum commit dan pastikan tidak ada pekerjaan lain yang tertimpa. Gunakan salinan ini untuk onboarding segera; setelah merge, anggota sync `main` ke branch kerja melalui workflow §49.7 dan gunakan master di repository sebagai acuan terbaru. Isi §1–48 dipertahankan byte-for-byte; addendum ini tidak mengesahkan perubahan requirement atau menutup gate. Change record: tambahan panduan onboarding dan pembaruan status C.2–C.7.1 (11 Desember 2026); pemasangan pada repo, C.7.2–C.8 dan F0 masih pending.


---

<a id="sec-50"></a>

## 50. Authentication Refinement — F1.4 (14 Desember 2026)

**Authority:** Valentino approved Warga NIK + password, staff email + password and history reauth password. PD-21 v1.1 is superseded for identifier choice. The corrective implementation has passed full local and remote regression and was merged through PR #5 under the owner-authorized peer-review exception in §50.4. See `docs/AUTHENTICATION_CONTRACT.md` and `docs/F1_4_6_SECURITY.md`.

**Audit baseline:** GitHub main `c56e5642d658baaf1bcd45bcf59150d81421cbad`; backend branch 12 behind, Warga 13 behind. Neon development `sehati_dev` read-only: two of eight repository migrations installed, 11 tables including migrations, one account per role, zero patient profiles. Default `neondb` on development empty. These are dated snapshots, not instructions to migrate cloud. See `docs/F1_4_2_GOVERNANCE.md` for impact and `docs/AUTHENTICATION_CONTRACT.md` for normative detailed route, input, fixture and test contract once accepted.

- Reuse `patient_profiles.synthetic_identity` unique nullable string and linked `users.id` with role WARGA; only synthetic 16-digit catalog identities eligible. Retain unique internal synthetic email and existing password hashes. No schema redesign or historical migration edits.
- New web routes GET/POST `/warga/login`, named `warga.login`/`warga.login.store`; existing GET/POST `/login` staff only. Existing history password confirmation, role middleware, policy and device guard preserved.
- Registration and guardian flow F2; no public patient API or full profile access before login. UI W02/W03/W04/W28 coordinated with FE-A, D01 and Kader unchanged except shared compatibility.
- Protect login with CSRF, shared five attempts/minute IP rate limit, generic failures, no raw NIK/password flash or logs, session rotation, 900s idle, 300s history proof.
- Branch `fix/warga-nik-auth` from latest reviewed main after acceptance and deployment-trigger review; no force push, no cloud migration, no direct main commit.

| Checkpoint | Deliverable | Status |
|---|---|---|
| F1.4.1 | Change Impact Analysis | Read-only audit completed |
| F1.4.2 | Governance & Contract Revision | Implemented, reconciled and owner accepted |
| F1.4.3 | Database & Fixture Adjustment | Complete locally |
| F1.4.4 | Authentication Implementation | Complete locally |
| F1.4.5 | Frontend Integration | Local functional acceptance; final Figma and kiosk gates open |
| F1.4.6 | Security & Regression Testing | Complete locally; 156 automated tests PASS |
| F1.4.7 | Final Review & Merge | Repository integration PASS; recovery planning complete; documentation closure subject to PR and CI |

No previous gate is marked PASS solely by this revision. Keep §46–49 as historical evidence. Existing RTM screen IDs and business-rule IDs are preserved; add route inventory and test mappings during implementation, not fake screens or executed results.

### 50.1 Local implementation acceptance — 14 Desember 2026

F1.4.1–F1.4.6 telah selesai dalam cakupan implementasi dan
pengujian lokal. Evidence utama tersedia pada
`docs/F1_4_6_SECURITY.md`.

| Verification | Actual local result |
|---|---|
| PHP regression | 128 tests / 13,948 assertions — PASS |
| JavaScript regression | 28 tests — PASS |
| Combined automated tests | 156/156 — PASS |
| Application routes | 71 |
| Human JSON endpoints | 19 |
| Technical POST endpoints | 2 |
| Isolated test database | 32 tables / 8 migrations |
| Residual test records | 0 |
| Production asset build | PASS |
| Migration and dependency changes | None |

Warga menggunakan NIK sintetis 16 digit + password;
Kader dan Dokter tetap menggunakan email + password.
Satu human web guard dipertahankan. NIK, OCR dan Mock
Dukcapil verification bukan autentikasi mandiri.

Password history reauthentication, CSRF, session rotation,
idle expiry, role authorization dan technical bearer
separation tetap berlaku.

### 50.2 Outstanding acceptance and F2 adaptation

- Owner acceptance atas rincian teknis dan residual timing
  limitation telah diberikan untuk demonstrasi akademik sintetis.
  Lihat §50.3.
- Remote CI dan merge ke main selesai melalui PR #5; lihat keputusan khusus owner pada §50.4.
- Final Figma, physical kiosk, cross-browser integration,
  HTTPS, infrastructure logging dan cloud database
  validation tetap merupakan acceptance gates terpisah.
- Tidak ada domain API yang diaktifkan melalui F1.4.
- Registrasi F2 memerlukan rekonsiliasi identity catalog,
  restricted pre-login architecture, guardian linkage dan
  penyelesaian circular dependency akun/profil.
- Backup F2 tetap dipertahankan pada
  `backup/f2-2-2-before-nik-auth` commit
  `1c58078f8f96eb185b3edd337a6b829f168b7a80`.
- Tidak ada persetujuan deployment, penggunaan identitas asli,
  shared database writes atau penutupan formal gate F0/F1.

Current contracts: `docs/AUTHENTICATION_CONTRACT.md`
dan `docs/API_CONTRACT.md`.

### 50.3 Formal owner acceptance — 14 Desember 2026

Accepted by Valentino, Backend and Integration Coordinator.

| ID | Acceptance scope | Decision |
|---|---|---|
| OA-01 | PD-21 v1.2 authentication design | Accepted |
| OA-02 | Technical refinements AR-04–07 and AR-10–12 | Accepted |
| OA-03 | 156 combined automated tests as local evidence | Accepted |
| OA-04 | Residual authentication timing limitation | Accepted for synthetic academic demonstration only |
| OA-05 | Outstanding production, clinical, frontend and formal gates | Retained |
| OA-06 | F2 backup preservation and deferred adaptation | Accepted |
| OA-07 | PR, remote CI and peer approval requirements | Accepted |

Owner confirmation:

> Saya menerima seluruh tujuh poin Owner Acceptance F1.4
> (OA-01–OA-07) dalam cakupan implementasi dan pengujian lokal.
> Production deployment, shared database writes, dan merge tanpa
> CI serta peer review tidak diotorisasi. Lanjutkan Step 60
> — Local Security Checkpoint Commit.

This acceptance authorizes the local checkpoint commit.
It does not authorize deployment, shared database writes,
unreviewed merge, F2 activation or formal F0/F1 gate closure.
Remote CI and peer approval remain mandatory.


### 50.4 Final repository integration — 14 Desember 2026

#### Repository acceptance

| Verification | Actual result |
|---|---|
| Pull request | #5 — merged |
| Corrective candidate | `24e767eefc03d6befe6dccac26ad174ae0653144` |
| Accepted main | `a40b47c2d44ede01ff66988110b98aa198bf6c27` |
| Merge method | Merge commit |
| Merge conflicts | 0 |
| Proposed PR files | 55 |
| Source difference after merge | 0 files |
| Local main synchronization | Fast-forward completed |
| Permanent branches | Preserved |

The accepted main and tested integration candidate share
the same Git tree:

`aeaef70575f2f37cc0b3b69d050d4379e12e48e0`

#### Remote CI acceptance

| Execution | Run ID | Result |
|---|---|---|
| Corrective branch push | 49315468634 | PASS |
| Pull request #5 | 49315837287 | PASS |
| Post-merge main | 49317257845 | PASS |

Each remote execution passed 128 PHP tests, 13,951 assertions
and 28 JavaScript tests. The local checkpoint passed 128 PHP
tests, 13,948 assertions and 28 JavaScript tests.

The JavaScript regression gate, asset build and isolated
PostgreSQL verification passed. SEC-CI-01 is resolved within
the verified repository CI scope.

#### Owner review exception

The earlier OA-07 acceptance and local integration record
required peer approval for PR #5 without bypass.

Before merge, Valentino explicitly authorized the owner
peer-review exception provided by §49.7.

The AI-assisted technical review was documented in the
PR conversation. It was not independent peer approval
or a GitHub APPROVE review.

Evidence:
https://github.com/valentinokevin/SEHATI/pull/5#issuecomment-7703494508

Main Protection remained active without bypass.
Only the separate Peer Review ruleset exception was exercised.
Required CI, mergeability, branch synchronization and review
thread checks were retained.

For subsequent owner PRs, §49.7 remains applicable.
Frontend contributors still require independent peer approval.
No self-approval, direct main push or ruleset weakening.

#### Remaining obligations

- F2 recovery execution under the separately approved recovery contract.
- Six integration backlog items in `docs/F1_4_7_INTEGRATION.md`.
- Four F2 compatibility findings COMPAT-G01 through COMPAT-G04.
- Preserved local F2 checkpoint:
  `1c58078f8f96eb185b3edd337a6b829f168b7a80`.
- Formal F0/F1 acceptance, final Figma, physical kiosk,
  cross-browser, infrastructure and production validation.

Repository integration does not authorize F2 activation,
clinical use, production deployment or shared database writes.

### 50.5 F2 recovery planning — 14 Desember 2026

Static source compatibility review completed against
accepted main and preserved F2 checkpoint.

All 62 F2 changed files have been classified:

- 14 reuse candidates.
- 35 adaptation candidates.
- 6 shared-file reconciliations.
- 7 historical documentation files.

The recovery register, proposed enrollment architecture,
synthetic identity mapping, security boundaries and
R0–R7 acceptance sequence are recorded in:

`docs/F2_RECOVERY_ADAPTATION_PLAN.md`

This plan does not establish F2 runtime compatibility.
The proposed catalog extensions and enrollment design
require explicit approval before implementation.

The original F2 checkpoint remains unchanged.

Resume F2.2.3 only after recovery and actual regression
acceptance of F2.1.2–F2.2.2.

Formal F0/F1 gates, production deployment, clinical
validation and shared database writes remain unauthorized.

### 50.6 F1.4 closure criteria

F1.4 implementation and repository integration were accepted
through PR #5 and successful post-merge main CI.

The documentation-only closure becomes effective after
this reconciliation and recovery plan are merged through
a reviewed PR with successful required and post-merge CI.

F2 recovery execution requires a separately approved
catalog and enrollment architecture. No runtime acceptance
of the preserved F2 implementation is claimed.

Formal F0/F1, production, clinical and remaining frontend
acceptance gates are not closed by this record.

<a id="sec-51"></a>

## 51. Final release reconciliation — 18 Desember 2026

Status: **PASS WITH QUALIFICATIONS — protected academic Preview**. Feature freeze ditetapkan pada baseline aplikasi berikut. Rekonsiliasi ini disetujui owner untuk pengajuan PR dokumentasi; bukan perubahan kontrak bisnis atau penutupan otomatis gate historis.

| Parameter | Nilai |
|---|---|
| Repository | https://github.com/valentinokevin/SEHATI |
| Branch | main |
| Candidate PR #21 | `7b3e60ed074323c3d9def6fe88404900f926ab03` |
| Release merge | `9df6e85d550c70e9ff4c58bdd7373398efb1a24d` |
| Preview | https://sehati-h0ci023l2-sehati1.vercel.app |
| Deployment | `dpl_3gj59zJFR3MRAfk6qJY3MXFNsiXb`, Ready, 18 Desember 2026 12:41:43 WIB |
| CI | [push](https://github.com/valentinokevin/SEHATI/actions/runs/50230569209), [PR](https://github.com/valentinokevin/SEHATI/actions/runs/50230575331), [main](https://github.com/valentinokevin/SEHATI/actions/runs/50232615715): success |

### 51.1 Rekonsiliasi fase

| Fase | Status aktual | Batas bukti |
|---|---|---|
| F0 | Formal closure belum dikonfirmasi | Tidak ditutup retroaktif |
| F1 | Foundation dan authentication refinement terintegrasi | Formal gate historis tetap perlu rekonsiliasi |
| F2 | Recovery, identity, guardian dan simulated IoT terintegrasi | Tidak membuktikan perangkat fisik |
| F3 | Screening terintegrasi; P01 lokal PASS | Full live screening pending |
| F4 | EWS implemented and merged | Bukan validasi klinis |
| F5 | Appointment implemented and merged | Full live scenario pending |
| F6 | Telemedicine implemented and merged | Full live scenario pending |
| F7 | History, sync, mock RME merged | Bukan integrasi RME nyata |
| F8 | Technical integration PASS WITH QUALIFICATIONS | 47 frame dipetakan; 14 rendered scenarios lokal PASS; visual/responsive/accessibility dan rekonsiliasi P08 belum ditutup formal |
| F9.1 | Preview release PASS | Neon Preview, protected Vercel, TLS dan runtime smoke |
| F9.2 | Live smoke PASS WITH QUALIFICATIONS | 10/10 dilaporkan owner; P01–P09 live belum lengkap |
| Dokumentasi final | Disetujui owner untuk pengajuan PR | Merge dokumentasi dan handover anggota belum dikonfirmasi |

### 51.2 Critical integration fix

PR #21 menambahkan panel K01 untuk membaca status kios, aktivasi/penutupan, reservasi identitas Warga existing, pembatalan dan handoff. Kontrak backend, CSRF dan role authorization dipertahankan. JavaScript regression 29/29, build dan Blade PASS. P01 WebKit/PostgreSQL PASS termasuk cancellation, re-reservation, screening hingga EWS dan cleanup. Race condition pada test diperbaiki dengan menunggu refresh selesai. Owner exception peer review dicatat pada PR; tiga CI sukses. Tidak ada perubahan schema atau dependency dalam PR ini.

### 51.3 Live verification dan batasan

Vercel inspect: Ready, target Preview, PHP lambda 44.05 MB, build 18 detik. Curl tanpa autentikasi: HTTP 302, TLS verification 0, 0.431930 detik (bukan latency API). Local main clean dan SHA cocok. Owner melaporkan 10/10 smoke: login Kader/Warga/Dokter, status backend, registry/authorization, time-window, close/INACTIVE, activate/ACTIVE dan technical verification. Screenshot K01 menunjukkan lima perangkat simulasi dan status skrining ditutup setelah tengah hari. ONLINE adalah observasi tersimpan, bukan koneksi fisik real-time.

Jam aktivasi Senin–Jumat 08.00–16.00 WIB; penerimaan skrining 08.00–12.00 WIB, tunduk kalender layanan. Manual identifier dan interrupted reservation recovery masih bounded. Full live P01–P09, formal F8, keputusan PD yang belum memiliki bukti closure, dan persetujuan anggota tetap terbuka. Tidak ada otorisasi Production, data nyata, validasi klinis, atau bypass keamanan. Deployment selesai pukul 12:41:43 WIB.

### 51.4 Pengendalian release

Feature freeze berlaku pada source aplikasi; perubahan dokumentasi melalui review terpisah. Dokumen pendamping: `docs/SEHATI_FINAL_HANDOVER.md`. Tidak perlu rerun CI lokal, migrasi, provisioning atau redeploy untuk sekadar membaca dokumentasi. Jika dokumen dimasukkan ke repository, ikuti gate PR yang berlaku. Gate F9 formal tidak dicentang sampai acceptance yang tersisa atau deviasi resmi disetujui.
