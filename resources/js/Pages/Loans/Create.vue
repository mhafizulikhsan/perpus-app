<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';

// 'members' dan 'books' diterima dari LoanController@create,
// dipakai untuk mengisi pilihan pada dua dropdown
defineProps({
    members: Array,
    books: Array,
});

// Hanya dua isian yang dipilih petugas; tanggal pinjam dan jatuh tempo diisi otomatis oleh server
const form = useForm({
    member_id: '',
    book_id: '',
});

function submit() {
    // Mengirim data ke route loans.store, yaitu method store() pada LoanController
    form.post(route('loans.store'));
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="p-4">
            <h1 class="text-xl font-bold">Pinjam Buku</h1>

            <form @submit.prevent="submit" class="mt-3 max-w-lg space-y-3">
                <div>
                    <label class="mb-1 block font-medium">Anggota</label>

                    <!-- v-model pada select menyimpan value dari option yang dipilih (id anggota) -->
                    <select v-model="form.member_id" class="w-full rounded border px-3 py-2">
                        <option value="" disabled>-- Pilih anggota --</option>
                        <!-- value = id yang dikirim ke server; tulisan di antara tag = yang dibaca petugas -->
                        <option v-for="member in members" :key="member.id" :value="member.id">
                            {{ member.nama }} ({{ member.nis_nim }})
                        </option>
                    </select>
                    <div v-if="form.errors.member_id" class="mt-1 text-sm text-red-600">
                        {{ form.errors.member_id }}
                    </div>
                </div>

                <div>
                    <label class="mb-1 block font-medium">Buku</label>

                    <select v-model="form.book_id" class="w-full rounded border px-3 py-2">
                        <option value="" disabled>-- Pilih buku --</option>
                        <option v-for="book in books" :key="book.id" :value="book.id">
                            {{ book.judul }} (stok: {{ book.stok }})
                        </option>
                    </select>
                    <div v-if="form.errors.book_id" class="mt-1 text-sm text-red-600">
                        {{ form.errors.book_id }}
                    </div>

                    <!-- Pemberitahuan jika semua buku stoknya habis -->
                    <div v-if="books.length === 0" class="mt-1 text-sm text-yellow-700">
                        Belum ada buku dengan stok tersedia.
                    </div>
                </div>

                <p class="text-gray-500">
                    Tanggal pinjam adalah hari ini. Jatuh tempo otomatis 7 hari setelah tanggal pinjam.
                </p>

                <div class="flex gap-3">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded bg-blue-600 px-5 py-2 text-white hover:bg-blue-700 disabled:opacity-50"
                    >
                        Simpan Peminjaman
                    </button>

                    <Link
                        href="/loans"
                        class="rounded bg-gray-500 px-5 py-2 text-white hover:bg-gray-600"
                    >
                        Kembali
                    </Link>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
