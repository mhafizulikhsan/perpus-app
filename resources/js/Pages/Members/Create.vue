
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ref, onBeforeUnmount } from 'vue';

// Form data anggota
const form = useForm({
    nama: '',
    nis_nim: '',
    no_hp: '',
    foto: null,
});

// Pratinjau foto sebelum disimpan
const pratinjau = ref(null);

// Menyimpan URL sementara agar bisa dibersihkan
let urlFoto = null;

// Fungsi memilih foto
function pilihFoto(event) {
    const berkas = event.target.files[0];

    // Mengisi data foto
    form.foto = berkas ?? null;

    // Menghapus URL pratinjau sebelumnya
    if (urlFoto) {
        URL.revokeObjectURL(urlFoto);
        urlFoto = null;
    }

    // Membuat pratinjau foto baru
    if (berkas) {
        urlFoto = URL.createObjectURL(berkas);
        pratinjau.value = urlFoto;
    } else {
        pratinjau.value = null;
    }
}

// Membersihkan URL pratinjau ketika halaman ditutup
onBeforeUnmount(() => {
    if (urlFoto) {
        URL.revokeObjectURL(urlFoto);
    }
});

// Fungsi menyimpan data anggota
function submit() {
    form.post(route('members.store'));
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="p-4">

            <!-- Judul Halaman -->
            <h1 class="text-xl font-bold">
                Tambah Anggota
            </h1>

            <!-- Form Tambah Anggota -->
            <form
                @submit.prevent="submit"
                class="mt-3 max-w-lg space-y-4"
            >

                <!-- Nama -->
                <div>
                    <label class="mb-1 block font-medium">
                        Nama
                    </label>

                    <input
                        v-model="form.nama"
                        type="text"
                        placeholder="Masukkan nama anggota"
                        class="w-full rounded border px-3 py-2"
                    >

                    <div
                        v-if="form.errors.nama"
                        class="mt-1 text-sm text-red-600"
                    >
                        {{ form.errors.nama }}
                    </div>
                </div>

                <!-- NIS/NIM -->
                <div>
                    <label class="mb-1 block font-medium">
                        NIS/NIM
                    </label>

                    <input
                        v-model="form.nis_nim"
                        type="text"
                        placeholder="Masukkan NIS/NIM"
                        class="w-full rounded border px-3 py-2"
                    >

                    <div
                        v-if="form.errors.nis_nim"
                        class="mt-1 text-sm text-red-600"
                    >
                        {{ form.errors.nis_nim }}
                    </div>
                </div>

                <!-- Nomor HP -->
                <div>
                    <label class="mb-1 block font-medium">
                        No. HP
                    </label>

                    <input
                        v-model="form.no_hp"
                        type="text"
                        placeholder="Masukkan nomor HP"
                        class="w-full rounded border px-3 py-2"
                    >

                    <div
                        v-if="form.errors.no_hp"
                        class="mt-1 text-sm text-red-600"
                    >
                        {{ form.errors.no_hp }}
                    </div>
                </div>

                <!-- Upload Foto -->
                <div>
                    <label class="mb-1 block font-medium">
                        Foto (JPG/PNG, maksimal 2 MB)
                    </label>

                    <input
                        type="file"
                        accept="image/png, image/jpeg"
                        @change="pilihFoto"
                        class="w-full rounded border p-2"
                    >

                    <div
                        v-if="form.errors.foto"
                        class="mt-1 text-sm text-red-600"
                    >
                        {{ form.errors.foto }}
                    </div>

                    <!-- Pratinjau Foto -->
                    <div v-if="pratinjau" class="mt-3">
                        <p class="mb-2 text-sm font-medium">
                            Pratinjau Foto:
                        </p>

                        <img
                            :src="pratinjau"
                            alt="Pratinjau foto anggota"
                            class="h-32 w-32 rounded border object-cover"
                        >
                    </div>
                </div>

                <!-- Tombol Simpan -->
                <div class="flex gap-3">

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded bg-blue-600 px-5 py-2 text-white hover:bg-blue-700 disabled:opacity-50"
                    >
                        {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                    </button>

                    <Link
                        href="/members"
                        class="rounded bg-gray-500 px-5 py-2 text-white hover:bg-gray-600"
                    >
                        Kembali
                    </Link>

                </div>

            </form>
        </div>
    </AuthenticatedLayout>
</template>
