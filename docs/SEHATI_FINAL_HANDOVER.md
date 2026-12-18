# SEHATI — Final Technical Handover

18 Desember 2026 | Academic demonstration — synthetic data only

Dokumentasi disetujui owner untuk pengajuan PR. Penerimaan handover oleh masing-masing anggota belum dikonfirmasi.

## Release baseline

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

## Arsitektur dan operasi

Browser (Blade, Bootstrap, JavaScript, Vite) → Laravel 13/PHP 8.4 pada Vercel → Neon PostgreSQL Preview. Session dan cache menggunakan database; queue sync. Runtime menggunakan role database terbatas, bukan owner. TLS database diverifikasi, debug dinonaktifkan, session terenkripsi dan cookie secure. PostgreSQL Preview 18.7 berbeda dari CI 16. Akses dan konfigurasi rahasia dikelola melalui platform oleh owner; jangan menyimpan kredensial dalam repository.

## Tanggung jawab

Valentino: koordinasi backend, release dan akses platform. Rahmadevi: frontend Warga. Isyana: frontend Kader/Dokter. Akses Preview tetap terlindungi; jangan menonaktifkan proteksi untuk membagikan aplikasi.

## Maintenance dan troubleshooting

- HTTP 302 tanpa autentikasi: sesuai redirect protection; gunakan browser berizin.
- HTTP 401/419: login ulang atau refresh sesi; jangan bypass CSRF.
- Reservasi tidak tersedia: periksa assignment, status ACTIVE/FREE, kalender dan jam layanan.
- Handoff terputus: gunakan pembatalan/pemulihan yang sah; jangan mengedit database langsung.
- HTTP 5xx: periksa log platform melalui akses berizin tanpa menyalin rahasia atau payload identitas.
- Perubahan aplikasi memerlukan branch, review, required CI, merge, post-merge CI dan release Preview yang diotorisasi.

## Rollback dan recovery

Owner dapat memeriksa riwayat deployment pada dashboard Vercel untuk memilih baseline sebelumnya. Verifikasi kompatibilitas schema dan akses sebelum rollback. PR #21 tidak mengubah schema. Rollback aplikasi berbeda dari pemulihan database; verifikasi keberadaan dan retensi backup melalui platform sebelum recovery. Jangan restore otomatis atau menghapus transaksi. Catat insiden, SHA, keputusan dan hasil verifikasi. Tidak ada rollback yang dilakukan dalam handover ini.

## Acceptance dan keterbatasan

PR #21 menambahkan panel K01 untuk membaca status kios, aktivasi/penutupan, reservasi identitas Warga existing, pembatalan dan handoff. Kontrak backend, CSRF dan role authorization dipertahankan. JavaScript regression 29/29, build dan Blade PASS. P01 WebKit/PostgreSQL PASS termasuk cancellation, re-reservation, screening hingga EWS dan cleanup. Race condition pada test diperbaiki dengan menunggu refresh selesai. Owner exception peer review dicatat pada PR; tiga CI sukses. Tidak ada perubahan schema atau dependency dalam PR ini.

### Live verification dan batasan

Vercel inspect: Ready, target Preview, PHP lambda 44.05 MB, build 18 detik. Curl tanpa autentikasi: HTTP 302, TLS verification 0, 0.431930 detik (bukan latency API). Local main clean dan SHA cocok. Owner melaporkan 10/10 smoke: login Kader/Warga/Dokter, status backend, registry/authorization, time-window, close/INACTIVE, activate/ACTIVE dan technical verification. Screenshot K01 menunjukkan lima perangkat simulasi dan status skrining ditutup setelah tengah hari. ONLINE adalah observasi tersimpan, bukan koneksi fisik real-time.

Jam aktivasi Senin–Jumat 08.00–16.00 WIB; penerimaan skrining 08.00–12.00 WIB, tunduk kalender layanan. Manual identifier dan interrupted reservation recovery masih bounded. Full live P01–P09, formal F8, keputusan PD yang belum memiliki bukti closure, dan persetujuan anggota tetap terbuka. Tidak ada otorisasi Production, data nyata, validasi klinis, atau bypass keamanan. Deployment selesai pukul 12:41:43 WIB.

## Checklist serah terima

- [ ] Verifikasi akses anggota melalui platform.
- [ ] Konfirmasi penerimaan handover dan pengujian role masing-masing.
- [ ] Jadwalkan full live P01–P09 sesuai kalender layanan.
- [ ] Rekonsiliasi formal F8 dan keputusan PD yang masih terbuka.
- [ ] Selesaikan review dan merge PR dokumentasi sesuai gate.
