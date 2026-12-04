<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;

class DashboardController extends Controller
{
    /**
     * Menyiapkan angka ringkasan dan data grafik untuk halaman Dashboard.
     */
    public function index()
    {
        // ---- Bagian 1: angka untuk kartu ringkasan ----
        $totalBuku = Book::count();
        $totalStok = (int) Book::sum('stok');
        $totalAnggota = Member::count();

        // Peminjaman yang belum dikembalikan (tanggal_kembali masih kosong)
        $sedangDipinjam = Loan::whereNull('tanggal_kembali')->count();

        // Dari yang belum dikembalikan, yang jatuh temponya sebelum hari ini
        $terlambat = Loan::whereNull('tanggal_kembali')
            ->where('tanggal_kembali_rencana', '<', today()->toDateString())
            ->count();

        // Jumlah seluruh denda yang tercatat
        $totalDenda = (int) Loan::sum('denda');

        // ---- Bagian 2: data grafik peminjaman 6 bulan terakhir ----
        $namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
            'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        $label = [];
        $jumlah = [];

        // 5 bulan lalu, ..., bulan lalu, bulan ini (terlama di kiri)
        for ($i = 5; $i >= 0; $i--) {
            // Tanggal 1 pada bulan ke-$i sebelum bulan ini
            $awal = today()->startOfMonth()->subMonths($i);
            // Hari terakhir bulan yang sama
            $akhir = $awal->copy()->endOfMonth();

            $label[] = $namaBulan[$awal->month - 1].' '.$awal->year;

            // Batas akhir memakai jam 23:59:59 agar peminjaman pada hari
            // terakhir bulan (yang tersimpan dengan jam) tetap terhitung.
            $jumlah[] = Loan::whereBetween('tanggal_pinjam', [
                $awal->toDateString(),
                $akhir->toDateTimeString(),
            ])->count();
        }

        // ---- Bagian 3: kirim ke Dashboard.vue ----
        return inertia('Dashboard', [
            'statistik' => [
                'total_buku' => $totalBuku,
                'total_stok' => $totalStok,
                'total_anggota' => $totalAnggota,
                'sedang_dipinjam' => $sedangDipinjam,
                'terlambat' => $terlambat,
                'total_denda' => $totalDenda,
            ],
            'grafik' => [
                'label' => $label,
                'jumlah' => $jumlah,
            ],
        ]);
    }
}
