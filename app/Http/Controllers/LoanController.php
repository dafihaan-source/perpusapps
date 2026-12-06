<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoanController extends Controller
{
    /**
     * Menampilkan daftar peminjaman.
     */
    public function index()
    {
        $loans = Loan::with(['member', 'book'])
            ->orderByDesc('id')
            ->paginate(10);

        return inertia('Loans/Index', [
            'loans' => $loans,
        ]);
    }

    /**
     * Menampilkan form peminjaman.
     */
    public function create()
    {
        $members = Member::orderBy('nama')->get(['id', 'nama', 'nis_nim']);
        $books = Book::where('stok', '>', 0)
            ->orderBy('judul')
            ->get(['id', 'kode_buku', 'judul', 'stok']);

        return inertia('Loans/Create', [
            'members' => $members,
            'books' => $books,
        ]);
    }

    /**
     * Menyimpan transaksi peminjaman.
     */
    public function store(Request $request)
    {
        // 1. Validasi input
        $validated = $request->validate([
            'member_id' => 'required|exists:members,id',
            'book_id' => 'required|exists:books,id',
        ], [
            'member_id.required' => 'Anggota wajib dipilih.',
            'member_id.exists' => 'Anggota yang dipilih tidak ditemukan.',
            'book_id.required' => 'Buku wajib dipilih.',
            'book_id.exists' => 'Buku yang dipilih tidak ditemukan.',
        ]);

        // 2. Cek batas maksimal 3 buku yang sedang dipinjam oleh anggota
        $activeLoansCount = Loan::where('member_id', $validated['member_id'])
            ->where('status', 'dipinjam')
            ->count();

        if ($activeLoansCount >= 3) {
            return back()->withErrors([
                'member_id' => 'Anggota ini sudah meminjam maksimal 3 buku yang belum dikembalikan.',
            ]);
        }

        // 3. Periksa stok buku di server (0 >= stok berarti stok habis)
        $book = Book::findOrFail($validated['book_id']);
        if (0 >= $book->stok) {
            return back()->withErrors([
                'book_id' => 'Stok buku ini sudah habis. Pilih buku lain.',
            ]);
        }

        // 4. Simpan peminjaman (jatuh tempo 14 hari) & kurangi stok
        DB::transaction(function () use ($validated, $book) {
            Loan::create([
                'member_id' => $validated['member_id'],
                'book_id' => $validated['book_id'],
                'tanggal_pinjam' => now()->toDateString(),
                'tanggal_kembali_rencana' => now()->addDays(14)->toDateString(),
                'status' => 'dipinjam',
            ]);

            $book->decrement('stok');
        });

        return redirect()->route('loans.index')
            ->with('success', 'Peminjaman berhasil disimpan. Stok buku berkurang 1.');
    }

    /**
     * Memproses pengembalian buku dan menghitung denda.
     * Parameter Loan $loan diisi otomatis oleh Laravel (route model binding).
     */
    public function kembalikan(Loan $loan)
    {
        // 1. Tolak jika buku ini sudah dikembalikan sebelumnya
        if ($loan->status === 'dikembalikan') {
            return back()->withErrors([
                'loan' => 'Buku ini sudah dikembalikan sebelumnya.',
            ]);
        }

        // 2. Hitung denda SEBELUM data diubah
        $hariTerlambat = $loan->hari_terlambat;
        $denda = $loan->perkiraan_denda;

        // 3. Ubah data peminjaman dan tambah stok sebagai satu kesatuan
        DB::transaction(function () use ($loan, $denda) {
            $loan->update([
                'status' => 'dikembalikan',
                'tanggal_kembali' => today()->toDateString(),
                'denda' => $denda,
            ]);

            $loan->book->increment('stok');
        });

        // 4. Susun pesan sukses (kalimat denda hanya jika ada)
        $pesan = 'Buku berhasil dikembalikan. Stok buku bertambah 1.';
        if ($denda > 0) {
            $pesan .= ' Terlambat '.$hariTerlambat.' hari, denda Rp'
                .number_format($denda, 0, ',', '.').'.';
        }

        // 5. Kembali ke halaman sebelumnya dengan pesan sukses
        return back()->with('success', $pesan);
    }
}