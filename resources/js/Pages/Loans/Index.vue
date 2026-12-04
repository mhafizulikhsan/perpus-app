<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Link } from '@inertiajs/vue3';

// 'loans' diterima dari LoanController@index, berisi data peminjaman
// beserta anggota (loan.member) dan buku (loan.book) yang terkait
defineProps({
    loans: Object,
});

// Kolom tanggal berupa teks "2026-12-05 00:00:00"; tampilkan 10 karakter pertama
function tanggal(nilai) {
    return nilai ? String(nilai).slice(0, 10) : '-';
}

// Tabel loans tidak punya kolom status: jika tanggal_kembali masih kosong,
// berarti buku masih dipinjam
function status(loan) {
    return loan.tanggal_kembali ? 'dikembalikan' : 'dipinjam';
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="p-4">
            <h1 class="text-xl font-bold">Data Peminjaman</h1>

            <!-- Flash message: pesan sukses dari session -->
            <div v-if="$page.props.flash?.success" class="my-2 text-green-700">
                {{ $page.props.flash.success }}
            </div>

            <div class="my-3">
                <!-- Link menuju form peminjaman, diarahkan ke Loans/Create.vue -->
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
                            <th class="border px-3 py-2">Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <!-- loans.data berisi daftar peminjaman untuk halaman ini -->
                        <tr v-for="loan in loans.data" :key="loan.id">
                            <!-- Tersedia karena LoanController memanggil with(['member', 'book']) -->
                            <td class="border px-3 py-2">{{ loan.member?.nama ?? '-' }}</td>
                            <td class="border px-3 py-2">{{ loan.book?.judul ?? '-' }}</td>
                            <td class="border px-3 py-2">{{ tanggal(loan.tanggal_pinjam) }}</td>
                            <td class="border px-3 py-2">{{ tanggal(loan.tanggal_kembali_rencana) }}</td>
                            <td class="border px-3 py-2">
                                <!-- Kuning jika masih dipinjam, hijau jika sudah kembali -->
                                <span
                                    :class="status(loan) === 'dipinjam' ? 'text-yellow-700' : 'text-green-700'"
                                >
                                    {{ status(loan) }}
                                </span>
                            </td>
                        </tr>

                        <!-- Pesan jika belum ada data peminjaman -->
                        <tr v-if="loans.data.length === 0">
                            <td colspan="5" class="border px-3 py-2">Belum ada data peminjaman.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Tautan paginasi, pola yang sama dengan halaman Buku dan Anggota -->
            <div class="mt-3 flex gap-3">
                <template v-for="link in loans.links" :key="link.label">
                    <Link v-if="link.url" :href="link.url" v-html="link.label" />
                    <span v-else v-html="link.label" class="text-gray-400" />
                </template>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
