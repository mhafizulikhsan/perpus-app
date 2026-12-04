
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ref, watch, onBeforeUnmount } from 'vue';
import axios from 'axios';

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

// ---------- Validasi realtime NIS/NIM (AJAX) ----------
// statusNis: '' (belum diperiksa), 'memeriksa', 'tersedia', 'terpakai', 'gagal'
const statusNis = ref('');

let timerNis = null;
let permintaanNis = null;

// Bertanya ke server: apakah NIS/NIM yang diketik sudah dipakai anggota lain?
async function periksaNis() {
    if (permintaanNis) {
        permintaanNis.abort();
    }
    permintaanNis = new AbortController();

    statusNis.value = 'memeriksa';

    try {
        const respons = await axios.get(route('members.cek-nis'), {
            params: {
                nis_nim: form.nis_nim.trim(),
            },
            signal: permintaanNis.signal,
        });

        // Server membalas {"tersedia": true} atau {"tersedia": false}
        statusNis.value = respons.data.tersedia ? 'tersedia' : 'terpakai';
    } catch (error) {
        if (axios.isCancel(error)) {
            return;
        }
        statusNis.value = 'gagal';
    }
}

// Dijalankan setiap kali isi kolom NIS/NIM berubah (debounce 500 ms)
watch(() => form.nis_nim, (nilai) => {
    clearTimeout(timerNis);

    if (!nilai || nilai.trim() === '') {
        if (permintaanNis) {
            permintaanNis.abort();
        }
        statusNis.value = '';
        return;
    }

    timerNis = setTimeout(periksaNis, 500);
});

onBeforeUnmount(() => {
    clearTimeout(timerNis);
    if (permintaanNis) {
        permintaanNis.abort();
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

                    <!-- Pesan hasil pemeriksaan realtime -->
                    <div v-if="statusNis === 'memeriksa'" class="mt-1 text-sm text-gray-500">
                        Memeriksa NIS/NIM...
                    </div>
                    <div v-else-if="statusNis === 'tersedia'" class="mt-1 text-sm text-green-700">
                        NIS/NIM ini tersedia.
                    </div>
                    <div v-else-if="statusNis === 'terpakai'" class="mt-1 text-sm text-red-600">
                        NIS/NIM ini sudah terdaftar. Gunakan nomor lain.
                    </div>
                    <div v-else-if="statusNis === 'gagal'" class="mt-1 text-sm text-yellow-700">
                        Pemeriksaan otomatis gagal. Anda tetap dapat menyimpan; server akan memeriksa ulang.
                    </div>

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
                        :disabled="form.processing || statusNis === 'terpakai'"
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
