<?php

namespace Database\Seeders;

use App\Models\AlbumGaleri;
use App\Models\Berita;
use App\Models\DokumenUnduhan;
use App\Models\Dosen;
use App\Models\HalamanCms;
use App\Models\Lowongan;
use App\Models\MataKuliahRps;
use App\Models\Pengumuman;
use App\Models\Prestasi;
use App\Models\SiteConfig;
use App\Models\StrukturOrganisasi;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Admin & Super Admin (password ter-hash bcrypt oleh User model cast)
        User::updateOrCreate(
            ['email' => 'kaprodi.ts@unmeka.ac.id'],
            [
                'name' => 'Aep Saepuloh, ST., MT.',
                'password' => 'super123',
                'peran' => 'Super Admin',
                'status' => 'Aktif',
            ]
        );
        User::updateOrCreate(
            ['email' => 'admin@unmeka.ac.id'],
            [
                'name' => 'Admin Program Studi',
                'password' => 'admin123',
                'peran' => 'Admin',
                'status' => 'Aktif',
            ]
        );

        // 2. Berita
        if (Berita::count() === 0) {
            foreach ([
                [
                    'judul' => 'Borong Juara! Tim Bola Voli UNMEKA Sandingkan Gelar Juara 1 Putra dan Putri di GAMA CUP UGM 2026',
                    'kategori' => 'Prestasi',
                    'tanggal' => '2026-10-09',
                    'ringkas' => 'Tim bola voli UNMEKA meraih juara 1 kategori putra dan putri pada GAMA CUP UGM 2026.',
                    'isi' => "Tim bola voli Universitas Nusa Megarkencana meraih juara 1 pada kategori putra maupun putri dalam ajang GAMA CUP UGM 2026 di Yogyakarta.\n\nLandung Ramadani dinobatkan sebagai MVP Putra Terbaik dan Siti Rachmi sebagai MVP Putri Terbaik.\n\nSumber: unmeka.ac.id/berita/gama-cup-ugm-2026.",
                    'gambar' => 'berita/gama-cup-2026-juara.webp',
                    'thumb' => 'berita/gama-cup-2026-thumb.jpg',
                    'galeri' => [
                        ['berita/gama-cup-2026-mvp-putra.webp', 'Landung Ramadani, MVP Putra Terbaik'],
                        ['berita/gama-cup-2026-mvp-putri.webp', 'Siti Rachmi, MVP Putri Terbaik'],
                    ],
                    'status' => 'Aktif',
                ],
                [
                    'judul' => 'Menyemai Semangat di Lapangan: Tim Voli Universitas Nusa Megarkencana Ukir Prestasi di GAMACUP 2024',
                    'kategori' => 'Kegiatan',
                    'tanggal' => '2024-09-17',
                    'ringkas' => 'Tim bola voli UNMEKA mengikuti kompetisi GAMACUP 2024.',
                    'isi' => "Tim bola voli UNMEKA mengikuti kompetisi GAMACUP 2024.\n\nSumber: unmeka.ac.id.",
                    'gambar' => 'web/article-01.jpg',
                    'status' => 'Aktif',
                ],
                [
                    'judul' => 'Pembekalan dan Pelepasan Mahasiswa MBKM Kampus Mengajar Angkatan 8 Tahun 2024 di Universitas Nusa Megarkencana',
                    'kategori' => 'Kegiatan',
                    'tanggal' => '2024-09-02',
                    'ringkas' => 'UNMEKA melepas mahasiswa peserta program MBKM Kampus Mengajar angkatan 8.',
                    'isi' => "UNMEKA menggelar acara pelepasan mahasiswa peserta program MBKM Kampus Mengajar angkatan 8.\n\nSumber: unmeka.ac.id.",
                    'gambar' => 'web/article-02.jpg',
                    'status' => 'Aktif',
                ],
                [
                    'judul' => 'STIE Nusa Megarkencana Resmi Bertransformasi Menjadi Universitas Nusa Megarkencana',
                    'kategori' => 'Kampus',
                    'tanggal' => '2024-08-22',
                    'ringkas' => 'STIE Nusa Megarkencana bertransformasi menjadi Universitas Nusa Megarkencana berdasarkan SK Mendikbudristek Nomor 502/E/O/2024.',
                    'isi' => "Melalui Surat Keputusan Menteri Pendidikan, Kebudayaan, Riset, dan Teknologi Nomor 502/E/O/2024 tertanggal 23 Juli 2024, STIE Nusa Megarkencana memperoleh izin perubahan bentuk menjadi Universitas Nusa Megarkencana (UNMEKA).\n\nUNMEKA kini memiliki dua fakultas, yaitu Fakultas Ekonomi dan Bisnis serta Fakultas Teknik dan Informatika. Program Studi Teknik Sipil berada di Fakultas Teknik dan Informatika.",
                    'gambar' => 'web/article-03.jpg',
                    'status' => 'Aktif',
                ],
            ] as $row) {
                Berita::create($row);
            }
        }

        // 3. Pengumuman
        if (Pengumuman::count() === 0) {
            foreach ([
                ['judul' => 'Jadwal pengisian KRS semester genap', 'kategori' => 'KRS', 'tanggal' => '2026-11-02', 'penting' => true, 'isi' => "Pengisian Kartu Rencana Studi (KRS) semester genap dilakukan melalui sistem akademik sesuai jadwal pada kalender akademik.\nMahasiswa diharapkan berkonsultasi dengan dosen pembimbing akademik sebelum mengisi KRS.", 'contoh' => true, 'status' => 'Aktif'],
                ['judul' => 'Batas pengumpulan proposal tugas akhir', 'kategori' => 'Tugas Akhir', 'tanggal' => '2026-10-28', 'penting' => false, 'isi' => "Mahasiswa yang akan mengambil tugas akhir mengumpulkan proposal kepada koordinator tugas akhir program studi.\nFormat proposal mengikuti pedoman tugas akhir yang tersedia di halaman Unduhan.", 'contoh' => true, 'status' => 'Aktif'],
                ['judul' => 'Kuliah lapangan mata kuliah Ilmu Ukur Tanah', 'kategori' => 'Akademik', 'tanggal' => '2026-10-20', 'penting' => false, 'isi' => 'Kuliah lapangan dilaksanakan di area kampus. Mahasiswa membawa perlengkapan pengukuran sesuai arahan dosen pengampu.', 'contoh' => true, 'status' => 'Aktif'],
                ['judul' => 'Pembukaan pendaftaran mahasiswa baru 2026', 'kategori' => 'PMB', 'tanggal' => '2026-10-10', 'penting' => false, 'isi' => 'Pendaftaran mahasiswa baru dibuka melalui enam jalur. Informasi lengkap tersedia di halaman Pendaftaran.', 'contoh' => true, 'status' => 'Aktif'],
            ] as $row) {
                Pengumuman::create($row);
            }
        }

        // 4. Lowongan
        if (Lowongan::count() === 0) {
            foreach ([
                ['posisi' => 'Drafter Struktur', 'instansi' => 'Konsultan perencana struktur', 'jenis' => 'Kerja', 'lokasi' => 'Yogyakarta', 'batas' => '2026-12-30', 'tanggal' => '2026-11-02', 'ringkas' => 'Menyusun gambar kerja struktur beton bertulang dan baja menggunakan AutoCAD dan Revit.', 'syarat' => "Lulusan S1 Teknik Sipil\nMenguasai AutoCAD; Revit menjadi nilai tambah\nMampu membaca gambar struktur", 'tautan' => '', 'contoh' => true, 'status' => 'Aktif'],
                ['posisi' => 'Magang Pelaksana Lapangan', 'instansi' => 'Kontraktor bangunan gedung', 'jenis' => 'Magang', 'lokasi' => 'Sleman', 'batas' => '2026-11-30', 'tanggal' => '2026-10-28', 'ringkas' => 'Membantu pengawasan pekerjaan struktur di proyek gedung bertingkat selama tiga bulan.', 'syarat' => "Mahasiswa Teknik Sipil minimal semester 5\nBersedia bekerja di lapangan\nMemahami dasar K3 konstruksi", 'tautan' => '', 'contoh' => true, 'status' => 'Aktif'],
                ['posisi' => 'Estimator Biaya (Quantity Surveyor)', 'instansi' => 'Perusahaan jasa konstruksi', 'jenis' => 'Kerja', 'lokasi' => 'Yogyakarta', 'batas' => '2027-01-10', 'tanggal' => '2026-10-20', 'ringkas' => 'Menghitung volume pekerjaan, menyusun RAB, dan memantau biaya proyek.', 'syarat' => "Lulusan S1 Teknik Sipil\nMenguasai Microsoft Excel dan analisa harga satuan\nTeliti dan mampu bekerja dalam tim", 'tautan' => '', 'contoh' => true, 'status' => 'Aktif'],
                ['posisi' => 'Magang Surveyor Pemetaan', 'instansi' => 'Konsultan survei dan pemetaan', 'jenis' => 'Magang', 'lokasi' => 'Bantul', 'batas' => '2026-12-20', 'tanggal' => '2026-10-15', 'ringkas' => 'Membantu pengukuran topografi menggunakan total station dan pengolahan data pengukuran.', 'syarat' => "Mahasiswa Teknik Sipil minimal semester 4\nTelah lulus mata kuliah Ilmu Ukur Tanah", 'tautan' => '', 'contoh' => true, 'status' => 'Aktif'],
            ] as $row) {
                Lowongan::create($row);
            }
        }

        // 5. Album Galeri
        if (AlbumGaleri::count() === 0) {
            foreach ([
                [
                    'judul' => 'GAMA CUP UGM 2026', 'kategori' => 'Kegiatan', 'tanggal' => '2026-10-09',
                    'ket' => 'Tim bola voli UNMEKA meraih juara 1 kategori putra dan putri pada GAMA CUP UGM 2026.',
                    'foto' => [
                        ['berita/gama-cup-2026-juara.webp', 'Tim bola voli UNMEKA juara GAMA CUP UGM 2026'],
                        ['berita/gama-cup-2026-mvp-putra.webp', 'Landung Ramadani, MVP Putra Terbaik'],
                        ['berita/gama-cup-2026-mvp-putri.webp', 'Siti Rachmi, MVP Putri Terbaik'],
                    ],
                    'status' => 'Aktif',
                ],
                ['judul' => 'GAMACUP 2024', 'kategori' => 'Kegiatan', 'tanggal' => '2024-09-17', 'ket' => 'Tim bola voli UNMEKA mengikuti kompetisi GAMACUP 2024.', 'foto' => [['web/article-01.jpg', 'Tim bola voli UNMEKA pada GAMACUP 2024']], 'status' => 'Aktif'],
                ['judul' => 'Pembekalan dan Pelepasan MBKM Kampus Mengajar Angkatan 8', 'kategori' => 'Kegiatan', 'tanggal' => '2024-09-02', 'ket' => '', 'foto' => [['web/article-02.jpg', 'Pembekalan dan pelepasan mahasiswa MBKM Kampus Mengajar Angkatan 8']], 'status' => 'Aktif'],
                ['judul' => 'Peresmian Universitas Nusa Megarkencana', 'kategori' => 'Kegiatan', 'tanggal' => '2024-08-22', 'ket' => 'STIE Nusa Megarkencana bertransformasi menjadi Universitas Nusa Megarkencana.', 'foto' => [['web/article-03.jpg', 'Penyerahan surat keputusan perubahan bentuk menjadi universitas']], 'status' => 'Aktif'],
                ['judul' => 'Pelepasan MBKM Kampus Mengajar 7', 'kategori' => 'Kegiatan', 'tanggal' => null, 'ket' => '', 'foto' => [['web/article-04.jpg', 'Pelepasan mahasiswa program MBKM Kampus Mengajar 7']], 'status' => 'Aktif'],
                ['judul' => 'Sidang Terbuka Wisuda', 'kategori' => 'Kegiatan', 'tanggal' => null, 'ket' => '', 'foto' => [['web/article-05.jpg', 'Sidang terbuka wisuda']], 'status' => 'Aktif'],
                [
                    'judul' => 'Lingkungan Kampus', 'kategori' => 'Fasilitas', 'tanggal' => null,
                    'ket' => 'Gedung dan suasana kampus Universitas Nusa Megarkencana.',
                    'foto' => [
                        ['web/home-pic-1.jpg', 'Mahasiswa di depan gedung Universitas Nusa Megarkencana'],
                        ['slider-2.jpg', 'Diskusi mahasiswa di lingkungan kampus'],
                        ['web/home-pic-2.jpg', 'Kegiatan mahasiswa di halaman kampus'],
                        ['slider-3.jpg', 'Belajar bersama'],
                    ],
                    'status' => 'Aktif',
                ],
            ] as $row) {
                AlbumGaleri::create($row);
            }
        }

        // 6. Dosen
        if (Dosen::count() === 0) {
            foreach ([
                ['nama' => 'Aep Saepuloh, ST., MT', 'jabatan' => 'Ketua Program Studi', 'bidang' => 'Teknik Sipil', 'nidn' => '', 'pendidikan' => 'Magister Teknik (M.T.)', 'email' => '', 'fokus' => '', 'status' => 'Aktif'],
                ['nama' => 'Ade Suhendar Sutisna, ST., MT', 'jabatan' => 'Dosen Tetap', 'bidang' => 'Teknik Sipil', 'nidn' => '', 'pendidikan' => 'Magister Teknik (M.T.)', 'email' => '', 'fokus' => '', 'status' => 'Aktif'],
                ['nama' => 'Nur Fatihah, ST., MT', 'jabatan' => 'Dosen Tetap', 'bidang' => 'Teknik Sipil', 'nidn' => '', 'pendidikan' => 'Magister Teknik (M.T.)', 'email' => '', 'fokus' => '', 'status' => 'Aktif'],
                ['nama' => 'Alma Hastari Salsabila, ST., MT', 'jabatan' => 'Dosen Tetap', 'bidang' => 'Teknik Sipil', 'nidn' => '', 'pendidikan' => 'Magister Teknik (M.T.)', 'email' => '', 'fokus' => '', 'status' => 'Aktif'],
                ['nama' => 'Sutrisno, ST., MT', 'jabatan' => 'Dosen Tetap', 'bidang' => 'Teknik Sipil', 'nidn' => '', 'pendidikan' => 'Magister Teknik (M.T.)', 'email' => '', 'fokus' => '', 'status' => 'Aktif'],
            ] as $row) {
                Dosen::create($row);
            }
        }

        // 7. Struktur Organisasi
        if (StrukturOrganisasi::count() === 0) {
            foreach ([
                ['level' => '1 - Rektorat', 'jabatan' => 'Rektor', 'nama' => 'Dr. Misdiyono, SE., MM., MIKom', 'utama' => false, 'urutan' => 1],
                ['level' => '2 - Fakultas', 'jabatan' => 'Dekan Fakultas Teknik dan Informatika', 'nama' => 'Dr. Dyah Anggraini, SKom., MEngSc., MMSI., MIKom., PhD', 'utama' => false, 'urutan' => 2],
                ['level' => '3 - Ketua Prodi', 'jabatan' => 'Ketua Program Studi', 'nama' => 'Aep Saepuloh, ST., MT', 'utama' => true, 'urutan' => 3],
                ['level' => '4 - Sekretaris / Koordinator', 'jabatan' => 'Sekretaris Program Studi', 'nama' => 'Menunggu data', 'utama' => false, 'urutan' => 4],
                ['level' => '5 - Dosen & Laboratorium', 'jabatan' => 'Dosen Tetap', 'nama' => 'Ade Suhendar Sutisna, ST., MT', 'utama' => false, 'urutan' => 5],
                ['level' => '5 - Dosen & Laboratorium', 'jabatan' => 'Dosen Tetap', 'nama' => 'Nur Fatihah, ST., MT', 'utama' => false, 'urutan' => 6],
                ['level' => '5 - Dosen & Laboratorium', 'jabatan' => 'Dosen Tetap', 'nama' => 'Alma Hastari Salsabila, ST., MT', 'utama' => false, 'urutan' => 7],
                ['level' => '5 - Dosen & Laboratorium', 'jabatan' => 'Dosen Tetap', 'nama' => 'Sutrisno, ST., MT', 'utama' => false, 'urutan' => 8],
            ] as $row) {
                StrukturOrganisasi::create($row);
            }
        }

        // 8. 50 Mata Kuliah & RPS
        if (MataKuliahRps::count() === 0) {
            $kurikulum = [
                1 => [['Matematika Teknik I', 3], ['Fisika Dasar', 3], ['Kimia Dasar', 2], ['Gambar Teknik', 3], ['Pengantar Teknik Sipil', 2], ['Bahasa Indonesia', 2], ['Pendidikan Pancasila', 2], ['Bahasa Inggris', 2]],
                2 => [['Matematika Teknik II', 3], ['Statika', 3], ['Mekanika Bahan', 3], ['Ilmu Ukur Tanah', 3], ['Teknologi Bahan Konstruksi', 3], ['Komputer & CAD', 3], ['Pendidikan Agama', 2]],
                3 => [['Analisis Struktur I', 3], ['Mekanika Fluida', 3], ['Mekanika Tanah I', 3], ['Teknik Transportasi', 3], ['Statistika & Probabilitas', 3], ['Survei & Pemetaan', 3], ['Kewarganegaraan', 2]],
                4 => [['Analisis Struktur II', 3], ['Hidrolika', 3], ['Mekanika Tanah II', 3], ['Rekayasa Lalu Lintas', 3], ['Struktur Beton I', 3], ['Struktur Baja I', 3], ['Metode Numerik', 2]],
                5 => [['Struktur Beton II', 3], ['Struktur Baja II', 3], ['Rekayasa Pondasi', 3], ['Hidrologi', 3], ['Perancangan Jalan', 3], ['Manajemen Konstruksi', 3], ['Dinamika Struktur', 2]],
                6 => [['Rekayasa Gempa', 3], ['Bangunan Air', 3], ['Perkerasan Jalan', 3], ['Estimasi Biaya', 3], ['Rekayasa Lingkungan', 2], ['BIM untuk Teknik Sipil', 3], ['Metodologi Penelitian', 2]],
                7 => [['Kerja Praktik', 3], ['Kuliah Kerja Nyata', 3], ['Mata Kuliah Pilihan I', 3], ['Mata Kuliah Pilihan II', 3], ['Etika Profesi & K3', 2], ['Kewirausahaan', 2]],
                8 => [['Tugas Akhir', 6]],
            ];
            $contohRps = [
                'Bahasa Indonesia' => ['kode' => 'TS101', 'url' => 'assets/docs/contoh-rps-bahasa-indonesia.pdf'],
                'Statika' => ['kode' => 'TS202', 'url' => 'assets/docs/contoh-rps-statika.pdf'],
            ];
            foreach ($kurikulum as $smt => $list) {
                foreach ($list as [$nama, $sks]) {
                    $bidang = match (true) {
                        (bool) preg_match('/struktur|statika|mekanika bahan|gempa|dinamika|bim/i', $nama) => 'Struktur',
                        (bool) preg_match('/mekanika tanah|pondasi/i', $nama) => 'Geoteknik',
                        (bool) preg_match('/transportasi|lalu lintas|jalan|perkerasan/i', $nama) => 'Transportasi',
                        (bool) preg_match('/fluida|hidrolika|hidrologi|bangunan air|lingkungan/i', $nama) => 'Keairan',
                        (bool) preg_match('/manajemen|biaya|k3|kewirausahaan/i', $nama) => 'Manajemen Konstruksi',
                        default => 'Umum',
                    };
                    $jenis = preg_match('/pilihan/i', $nama) ? 'Pilihan' : 'Wajib';
                    $c = $contohRps[$nama] ?? null;
                    MataKuliahRps::create([
                        'kode' => $c['kode'] ?? '',
                        'nama' => $nama,
                        'semester' => $smt,
                        'sks' => $sks,
                        'bidang' => $bidang,
                        'jenis' => $jenis,
                        'prasyarat' => '',
                        'url' => $c['url'] ?? '',
                        'contoh' => (bool) $c,
                    ]);
                }
            }
        }

        // 9. Dokumen Unduhan
        if (DokumenUnduhan::count() === 0) {
            foreach ([
                ['kat' => 'Akademik', 'judul' => 'Kalender Akademik', 'ket' => 'Jadwal registrasi, perkuliahan, ujian, dan libur akademik', 'url' => 'https://unmeka.ac.id/page/kalender-akademik', 'jenis' => 'Tautan', 'contoh' => false],
                ['kat' => 'Akademik', 'judul' => 'Buku Pedoman Akademik', 'ket' => 'Aturan akademik, sistem kredit, dan evaluasi studi', 'url' => '', 'jenis' => 'PDF', 'contoh' => true],
                ['kat' => 'Akademik', 'judul' => 'Struktur Kurikulum Teknik Sipil', 'ket' => 'Daftar mata kuliah per semester beserta SKS', 'url' => '', 'jenis' => 'PDF', 'contoh' => true],
                ['kat' => 'Tugas Akhir', 'judul' => 'Pedoman Penulisan Tugas Akhir', 'ket' => 'Format penulisan, sistematika, dan tata cara sidang', 'url' => '', 'jenis' => 'PDF', 'contoh' => true],
                ['kat' => 'Tugas Akhir', 'judul' => 'Formulir Pengajuan Judul Tugas Akhir', 'ket' => 'Diisi bersama calon dosen pembimbing', 'url' => '', 'jenis' => 'DOCX', 'contoh' => true],
                ['kat' => 'Formulir', 'judul' => 'Formulir Kerja Praktik', 'ket' => 'Pengajuan kerja praktik ke instansi atau perusahaan', 'url' => '', 'jenis' => 'DOCX', 'contoh' => true],
                ['kat' => 'Formulir', 'judul' => 'Formulir Cuti Akademik', 'ket' => 'Pengajuan cuti studi satu semester', 'url' => '', 'jenis' => 'DOCX', 'contoh' => true],
                ['kat' => 'Akreditasi', 'judul' => 'Sertifikat Akreditasi Program Studi', 'ket' => 'Status akreditasi Baik', 'url' => '', 'jenis' => 'PDF', 'contoh' => true],
            ] as $row) {
                DokumenUnduhan::create($row);
            }
        }

        // 10. Prestasi
        if (Prestasi::count() === 0) {
            foreach ([
                ['tahun' => 2026, 'juara' => 'Juara 1', 'lomba' => 'GAMA CUP UGM 2026, Bola Voli Putra', 'tim' => 'Tim Bola Voli UNMEKA', 'foto' => 'berita/gama-cup-2026-juara.webp'],
                ['tahun' => 2026, 'juara' => 'Juara 1', 'lomba' => 'GAMA CUP UGM 2026, Bola Voli Putri', 'tim' => 'Tim Bola Voli UNMEKA', 'foto' => 'berita/gama-cup-2026-juara.webp'],
                ['tahun' => 2026, 'juara' => 'MVP Putra Terbaik', 'lomba' => 'GAMA CUP UGM 2026', 'tim' => 'Landung Ramadani', 'foto' => 'berita/gama-cup-2026-mvp-putra.webp'],
                ['tahun' => 2026, 'juara' => 'MVP Putri Terbaik', 'lomba' => 'GAMA CUP UGM 2026', 'tim' => 'Siti Rachmi', 'foto' => 'berita/gama-cup-2026-mvp-putri.webp'],
            ] as $row) {
                Prestasi::create($row);
            }
        }

        // 11. Halaman CMS bawaan
        if (HalamanCms::count() === 0) {
            foreach ([
                ['bawaan' => true, 'tujuan' => 'profil.html', 'judul' => 'Profil Program Studi', 'bagian' => 'Profil', 'status' => 'Terbit', 'ringkas' => 'Gambaran umum Program Studi S1 Teknik Sipil UNMEKA.', 'isi' => "Program Studi Teknik Sipil mempersiapkan lulusan yang mampu merencanakan, merancang, dan membangun infrastruktur. Pembelajaran memadukan teori dengan praktik lapangan untuk menghasilkan solusi inovatif bagi pembangunan berkelanjutan.\n\nUniversitas Nusa Megarkencana (UNMEKA) adalah perguruan tinggi swasta di Yogyakarta yang bernaung di bawah Yayasan Pendidikan Nusa Megarkencana. Berawal dari STIE Nusa Megarkencana, institusi ini memperoleh izin perubahan bentuk menjadi universitas pada 23 Juli 2024 dan kini memiliki dua fakultas dengan lima program studi sarjana.\n\nTeknik Sipil merupakan salah satu dari tiga program studi di Fakultas Teknik dan Informatika, bersama Sistem Informasi dan Informatika.", 'diubah' => '2026-11-03'],
                ['bawaan' => true, 'tujuan' => 'profil.html#visi-misi', 'judul' => 'Visi dan Misi', 'bagian' => 'Profil', 'status' => 'Terbit', 'ringkas' => 'Arah pengembangan dan visi Program Studi Teknik Sipil UNMEKA.', 'isi' => 'Pada tahun 2028, Program Studi Teknik Sipil Universitas Nusa Megarkencana menjadi Program Studi yang berorientasi global dan berkontribusi dalam pembangunan berkelanjutan melalui tata kelola dan tri dharma perguruan tinggi yang adaptif, transformatif, dan inovatif.', 'diubah' => '2026-11-03'],
                ['bawaan' => true, 'tujuan' => 'akademik.html', 'judul' => 'Kurikulum', 'bagian' => 'Akademik', 'status' => 'Terbit', 'ringkas' => 'Bidang kajian dan sebaran mata kuliah per semester.', 'isi' => 'Bidang kajian dan sebaran mata kuliah Program Studi Teknik Sipil.', 'diubah' => '2026-11-03'],
                ['bawaan' => true, 'tujuan' => 'fasilitas.html', 'judul' => 'Fasilitas', 'bagian' => 'Fasilitas', 'status' => 'Terbit', 'ringkas' => 'Sarana praktikum, perpustakaan, dan lingkungan belajar di kampus UNMEKA Yogyakarta.', 'isi' => 'Sarana praktikum, perpustakaan, dan lingkungan belajar di kampus UNMEKA Yogyakarta.', 'diubah' => '2026-11-03'],
            ] as $row) {
                HalamanCms::create($row);
            }
        }

        // 12. Pengaturan Website & Konfigurasi Halaman
        SiteConfig::firstOrCreate(
            ['key' => 'admin_pengaturan'],
            ['value' => [
                'prodi' => 'Teknik Sipil',
                'fakultas' => 'Fakultas Teknik dan Informatika',
                'kaprodi' => 'Aep Saepuloh, ST., MT',
                'akreditasi' => 'Baik',
                'telp' => '(0274) 518 987',
                'email' => 'mail@unmeka.ac.id',
                'wa' => '',
                'daftar' => 'https://pendaftaran.unmeka.ac.id/',
                'alamat' => 'Jl. A.M. Sangaji No.49, Cokrodiningratan, Kec. Jetis, Kota Yogyakarta, DIY 55233',
            ]]
        );
    }
}
