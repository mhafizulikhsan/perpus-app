<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MemberController extends Controller
{
    // Menampilkan daftar anggota dan fitur pencarian
    public function index(Request $request)
    {
        // Mencari anggota berdasarkan nama atau NIS/NIM
        $members = Member::when($request->search, function ($query, $search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nis_nim', 'like', "%{$search}%");
            });
        })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // Mengirim data ke halaman Inertia
        return inertia('Members/Index', [
            'members' => $members,
            'search' => $request->search,
        ]);
    }

    /**
     * Endpoint JSON untuk live search anggota (dipanggil oleh Axios).
     */
    public function search(Request $request)
    {
        $kataKunci = $request->query('q', '');

        // nama ATAU nis_nim yang cocok, maksimal 10 baris
        $members = Member::where(function ($query) use ($kataKunci) {
            $query->where('nama', 'like', "%{$kataKunci}%")
                  ->orWhere('nis_nim', 'like', "%{$kataKunci}%");
        })
            ->latest()
            ->limit(10)
            ->get(['id', 'nama', 'nis_nim', 'no_hp', 'foto']);

        return response()->json($members);
    }

    /**
     * Endpoint JSON untuk validasi realtime: apakah NIS/NIM masih tersedia?
     */
    public function cekNis(Request $request)
    {
        $nisNim = $request->query('nis_nim', '');

        // abaikan = id anggota yang sedang diedit (kosong pada form tambah)
        $abaikanId = $request->query('abaikan');

        $sudahDipakai = Member::where('nis_nim', $nisNim)
            ->when($abaikanId, function ($query, $id) {
                $query->where('id', '!=', $id);
            })
            ->exists();

        return response()->json([
            'tersedia' => ! $sudahDipakai,
        ]);
    }

    // Menampilkan halaman tambah anggota
    public function create()
    {
        return inertia('Members/Create');
    }

    // Menyimpan data anggota baru
    public function store(Request $request)
    {
        // 1. Validasi data anggota dan foto
        $validated = $request->validate([
            'nama' => 'required|max:255',
            'nis_nim' => 'required|max:50|unique:members,nis_nim',
            'no_hp' => 'nullable|max:20',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        // 2. Menyimpan foto ke storage
        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')
                ->store('members', 'public');
        }

        // 3. Menyimpan data anggota ke database
        Member::create($validated);

        // 4. Kembali ke daftar anggota
        return redirect()
            ->route('members.index')
            ->with('success', 'Anggota berhasil ditambahkan.');
    }

    // Menampilkan detail anggota
    public function show(Member $member)
    {
        // Halaman detail tidak dipakai; arahkan ke form edit
        return redirect()->route('members.edit', $member);
    }

    // Menampilkan halaman edit anggota
    public function edit(Member $member)
    {
        return inertia('Members/Edit', [
            'member' => $member,
        ]);
    }

    // Memperbarui data anggota
    public function update(Request $request, Member $member)
    {
        // 1. Validasi data anggota
        $validated = $request->validate([
            'nama' => 'required|max:255',
            'nis_nim' => 'required|max:50|unique:members,nis_nim,' . $member->id,
            'no_hp' => 'nullable|max:20',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        // 2. Memeriksa apakah ada foto baru
        if ($request->hasFile('foto')) {

            // Menghapus foto lama jika tersedia
            if ($member->foto) {
                Storage::disk('public')->delete($member->foto);
            }

            // Menyimpan foto baru
            $validated['foto'] = $request->file('foto')
                ->store('members', 'public');

        } else {
            // Mempertahankan foto lama
            unset($validated['foto']);
        }

        // 3. Memperbarui data anggota
        $member->update($validated);

        // 4. Kembali ke daftar anggota
        return redirect()
            ->route('members.index')
            ->with('success', 'Anggota berhasil diperbarui.');
    }

    // Menghapus data anggota
    public function destroy(Member $member)
    {
        // 1. Menghapus foto dari storage jika tersedia
        if ($member->foto) {
            Storage::disk('public')->delete($member->foto);
        }

        // 2. Menghapus data anggota dari database
        $member->delete();

        // 3. Kembali ke daftar anggota
        return redirect()
            ->route('members.index')
            ->with('success', 'Anggota berhasil dihapus.');
    }
}
