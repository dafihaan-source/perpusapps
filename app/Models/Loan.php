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

    // Aturan denda perpustakaan: Rp2.000 untuk setiap hari keterlambatan.
    // Disimpan sebagai konstanta agar angkanya hanya ditulis di SATU tempat.
    public const DENDA_PER_HARI = 2000;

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

    // Atribut virtual ini ikut dikirim ke Vue setiap kali data Loan
    // diubah menjadi JSON.
    protected $appends = ['hari_terlambat', 'perkiraan_denda'];

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * Atribut virtual: berapa hari peminjaman ini terlambat.
     * Dipanggil sebagai $loan->hari_terlambat
     */
    protected function hariTerlambat(): Attribute
    {
        return Attribute::make(get: function () {
            // Tanggal jatuh tempo, jam diset 00:00
            $jatuhTempo = Carbon::parse($this->tanggal_kembali_rencana)
                ->startOfDay();

            // Pembanding: tanggal kembali (jika sudah kembali) atau hari ini
            $acuan = $this->tanggal_kembali
                ? Carbon::parse($this->tanggal_kembali)->startOfDay()
                : today();

            // Belum melewati jatuh tempo = tidak terlambat
            if ($acuan->lessThanOrEqualTo($jatuhTempo)) {
                return 0;
            }

            // Selisih hari antara jatuh tempo dan acuan
            return (int) $jatuhTempo->diffInDays($acuan);
        });
    }

    /**
     * Atribut virtual: denda (rupiah) = hari terlambat x tarif per hari.
     * Dipanggil sebagai $loan->perkiraan_denda
     */
    protected function perkiraanDenda(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->hari_terlambat * self::DENDA_PER_HARI
        );
    }
}