<?php

namespace App\Models;

// Carbon: kelas bantu Laravel untuk menghitung tanggal (selisih hari, dll.)
use Illuminate\Support\Carbon;
// Attribute: dipakai untuk membuat "atribut virtual" (accessor) pada model
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Loan extends Model
{
    use HasFactory;

    // Aturan denda perpustakaan: Rp1.000 untuk setiap hari keterlambatan.
    // Disimpan sebagai konstanta agar angkanya hanya ditulis di SATU tempat.
    public const DENDA_PER_HARI = 1000;

    // Kolom yang boleh diisi lewat create() dan update().
    protected $fillable = [
        'book_id',
        'member_id',
        'tanggal_pinjam',
        'tanggal_kembali_rencana',
        'tanggal_kembali',
        'status',
        'denda',
    ];

    // Atribut virtual yang ikut dikirim ke Vue (tidak disimpan di database).
    // status: tabel loans tidak punya kolom status; "dikembalikan" jika
    // tanggal_kembali terisi, selain itu "dipinjam".
    protected $appends = ['status', 'hari_terlambat', 'perkiraan_denda'];

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * Atribut virtual: status peminjaman, dihitung dari tanggal_kembali.
     * Dipanggil sebagai $loan->status.
     */
    protected function status(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->tanggal_kembali ? 'dikembalikan' : 'dipinjam'
        );
    }

    /**
     * Atribut virtual: berapa hari peminjaman ini terlambat.
     * Dipanggil sebagai $loan->hari_terlambat.
     */
    protected function hariTerlambat(): Attribute
    {
        return Attribute::make(get: function () {
            // Tanggal jatuh tempo, jam 00:00 agar selisih dalam hari penuh
            $jatuhTempo = Carbon::parse($this->tanggal_kembali_rencana)
                ->startOfDay();

            // Sudah kembali: pakai tanggal kembali. Belum: pakai hari ini
            // (denda masih "berjalan").
            $acuan = $this->tanggal_kembali
                ? Carbon::parse($this->tanggal_kembali)->startOfDay()
                : today();

            // Belum melewati jatuh tempo berarti tidak terlambat
            if ($acuan->lessThanOrEqualTo($jatuhTempo)) {
                return 0;
            }

            // (int) membuang desimal karena Carbon 3 mengembalikan pecahan
            return (int) $jatuhTempo->diffInDays($acuan);
        });
    }

    /**
     * Atribut virtual: denda (rupiah) = hari terlambat x tarif per hari.
     * Dipanggil sebagai $loan->perkiraan_denda.
     */
    protected function perkiraanDenda(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->hari_terlambat * self::DENDA_PER_HARI
        );
    }
}
