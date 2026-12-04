<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Link, router } from '@inertiajs/vue3';

// 'loans' diterima dari LoanController@index (peminjaman + anggota + buku)
defineProps({
    loans: Object,
});

// true selama permintaan pengembalian dikirim; mencegah tombol tertekan dua kali
const memproses = ref(false);

// Mengubah angka 5000 menjadi teks "Rp5.000"
function formatRupiah(angka) {
    return 'Rp' + Number(angka).toLocaleString('id-ID');
}

// Kolom tanggal bisa berupa "2026-12-05 00:00:00"; tampilkan 10 karakter pertama
function tanggal(nilai) {
    return nilai ? String(nilai).slice(0, 10) : '-';
}

// Dipanggil saat tombol "Kembalikan" ditekan
function kembalikan(loan) {
    if (!confirm('Proses pengembalian buku "' + loan.book.judul + '"?')) {
        return;
    }

    // PATCH ke route loans.kembalikan dengan id peminjaman
    router.patch(route('loans.kembalikan', loan.id), {}, {
        preserveScroll: true,
        onStart: () => { memproses.value = true; },
        onFinish: () => { memproses.value = false; },
    });
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="p-4">
            <h1 class="text-xl font-bold">Data Peminjaman</h1>

            <!-- Pesan sukses dari session -->
            <div v-if="$page.props.flash?.success" class="my-2 text-green-700">
                {{ $page.props.flash.success }}
            </div>

            <!-- Pesan error dari back()->withErrors(['loan' => ...]) -->
            <div v-if="$page.props.errors?.loan" class="my-2 text-red-600">
                {{ $page.props.errors.loan }}
            </div>

            <div class="my-3">
                <Link
                    href="/loans/create"
                    class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700"
                >
                    + Pinjam Buku
                </Link>
            </div>

            <div class="overflow-x-auto">
                <table class="border-collapse">
                    <thead>
                        <tr class="bg-gray-100">
                            <th class="border px-3 py-2">Anggota</th>
                            <th class="border px-3 py-2">Buku</th>
                            <th class="border px-3 py-2">Tanggal Pinjam</th>
                            <th class="border px-3 py-2">Jatuh Tempo</th>
                            <th class="border px-3 py-2">Tanggal Kembali</th>
                            <th class="border px-3 py-2">Status</th>
                            <th class="border px-3 py-2">Denda</th>
                            <th class="border px-3 py-2">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr v-for="loan in loans.data" :key="loan.id">
                            <td class="border px-3 py-2">{{ loan.member?.nama ?? '-' }}</td>
                            <td class="border px-3 py-2">{{ loan.book?.judul ?? '-' }}</td>
                            <td class="border whitespace-nowrap px-3 py-2">{{ tanggal(loan.tanggal_pinjam) }}</td>
                            <td class="border whitespace-nowrap px-3 py-2">{{ tanggal(loan.tanggal_kembali_rencana) }}</td>
                            <td class="border whitespace-nowrap px-3 py-2">{{ tanggal(loan.tanggal_kembali) }}</td>
                            <td class="border px-3 py-2">
                                <!-- Kuning jika dipinjam, hijau jika dikembalikan -->
                                <span :class="loan.status === 'dipinjam' ? 'text-yellow-700' : 'text-green-700'">
                                    {{ loan.status }}
                                </span>
                            </td>
                            <td class="border px-3 py-2">
                                <!-- Kasus 1: sudah dikembalikan, denda yang tersimpan -->
                                <span v-if="loan.status === 'dikembalikan'">
                                    {{ formatRupiah(loan.denda) }}
                                </span>
                                <!-- Kasus 2: masih dipinjam dan terlambat -->
                                <span v-else-if="loan.hari_terlambat > 0" class="text-red-600">
                                    Terlambat {{ loan.hari_terlambat }} hari
                                    ({{ formatRupiah(loan.perkiraan_denda) }})
                                </span>
                                <!-- Kasus 3: masih dipinjam, belum terlambat -->
                                <span v-else>-</span>
                            </td>
                            <td class="border px-3 py-2">
                                <!-- Tombol hanya untuk peminjaman yang belum dikembalikan -->
                                <button
                                    v-if="loan.status === 'dipinjam'"
                                    type="button"
                                    :disabled="memproses"
                                    class="text-blue-700 underline"
                                    @click="kembalikan(loan)"
                                >
                                    Kembalikan
                                </button>
                                <span v-else>-</span>
                            </td>
                        </tr>

                        <tr v-if="loans.data.length === 0">
                            <td colspan="8" class="border px-3 py-2">
                                Belum ada data peminjaman.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Tautan paginasi -->
            <div class="mt-3 flex gap-3">
                <template v-for="link in loans.links" :key="link.label">
                    <Link v-if="link.url" :href="link.url" v-html="link.label" />
                    <span v-else v-html="link.label" class="text-gray-400" />
                </template>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
