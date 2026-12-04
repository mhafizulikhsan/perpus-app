
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

// Menerima data dari Controller
const props = defineProps({
    members: Object,
    search: String,
});

// Mengisi kotak pencarian dengan kata kunci sebelumnya
const keyword = ref(props.search ?? '');

// Fungsi pencarian anggota
function cari() {
    router.get('/members', {
        search: keyword.value,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
}

// Fungsi menghapus anggota
function hapus(id) {
    if (confirm('Yakin ingin menghapus anggota ini?')) {
        router.delete(route('members.destroy', id));
    }
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="p-4">

            <!-- Judul Halaman -->
            <h1 class="text-xl font-bold">
                Data Anggota
            </h1>

            <!-- Pesan Berhasil -->
            <div
                v-if="$page.props.flash?.success"
                class="my-2 text-green-700"
            >
                {{ $page.props.flash?.success }}
            </div>

            <!-- Tombol Tambah dan Pencarian -->
            <div class="my-3 flex items-center gap-3">

                <Link
                    href="/members/create"
                    class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700"
                >
                    + Tambah Anggota
                </Link>

                <input
                    v-model="keyword"
                    @keyup.enter="cari"
                    type="text"
                    placeholder="Cari nama atau NIS/NIM..."
                    class="rounded border px-3 py-2"
                >

                <button
                    @click="cari"
                    class="rounded bg-gray-700 px-4 py-2 text-white hover:bg-gray-800"
                >
                    Cari
                </button>

            </div>

            <!-- Tabel Data Anggota -->
            <div class="overflow-x-auto">
                <table class="w-full border-collapse">

                    <thead>
                        <tr class="bg-gray-100">
                            <th class="border px-3 py-2">Foto</th>
                            <th class="border px-3 py-2">NIS/NIM</th>
                            <th class="border px-3 py-2">Nama</th>
                            <th class="border px-3 py-2">No. HP</th>
                            <th class="border px-3 py-2">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="member in members.data"
                            :key="member.id"
                        >
                            <!-- Foto Anggota -->
                            <td class="border px-3 py-2">
                                <img
                                    v-if="member.foto"
                                    :src="`/storage/${member.foto}`"
                                    alt="Foto anggota"
                                    class="h-16 w-16 rounded object-cover"
                                >

                                <span v-else>-</span>
                            </td>

                            <!-- NIS/NIM -->
                            <td class="border px-3 py-2">
                                {{ member.nis_nim }}
                            </td>

                            <!-- Nama -->
                            <td class="border px-3 py-2">
                                {{ member.nama }}
                            </td>

                            <!-- Nomor HP -->
                            <td class="border px-3 py-2">
                                {{ member.no_hp }}
                            </td>

                            <!-- Tombol Aksi -->
                            <td class="border px-3 py-2 whitespace-nowrap">

                                <Link
                                    :href="`/members/${member.id}/edit`"
                                    class="mr-3 text-blue-600 hover:underline"
                                >
                                    Edit
                                </Link>

                                <button
                                    @click="hapus(member.id)"
                                    class="text-red-600 hover:underline"
                                >
                                    Hapus
                                </button>

                            </td>
                        </tr>

                        <!-- Jika Data Kosong -->
                        <tr v-if="members.data.length === 0">
                            <td
                                colspan="5"
                                class="border px-3 py-4 text-center"
                            >
                                Belum ada data anggota.
                            </td>
                        </tr>

                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="mt-4 flex flex-wrap gap-2">

                <template
                    v-for="link in members.links"
                    :key="link.label"
                >
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        v-html="link.label"
                        class="rounded border px-3 py-2 hover:bg-gray-100"
                        :class="{
                            'bg-blue-600 text-white': link.active
                        }"
                    />

                    <span
                        v-else
                        v-html="link.label"
                        class="rounded border px-3 py-2 text-gray-400"
                    />

                </template>

            </div>

        </div>
    </AuthenticatedLayout>
</template>
