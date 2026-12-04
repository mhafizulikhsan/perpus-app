<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ref, watch, onBeforeUnmount } from 'vue';
import axios from 'axios';

// 'member' diterima dari MemberController@edit, berisi data lama anggota ini
const props = defineProps({
    member: Object,
});

const form = useForm({
    _method: 'put', // "menyamar" sebagai PUT (method spoofing), karena PHP tidak membaca berkas dari permintaan PUT
    nama: props.member.nama,
    nis_nim: props.member.nis_nim,
    no_hp: props.member.no_hp,
    foto: null, // tetap null apabila pengguna tidak memilih foto baru
});

// Pratinjau foto baru sebelum disimpan
const pratinjau = ref(null);
let urlFoto = null;

function pilihFoto(event) {
    const berkas = event.target.files[0];
    form.foto = berkas ?? null;

    if (urlFoto) {
        URL.revokeObjectURL(urlFoto);
        urlFoto = null;
    }

    if (berkas) {
        urlFoto = URL.createObjectURL(berkas);
        pratinjau.value = urlFoto;
    } else {
        pratinjau.value = null;
    }
}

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
                // abaikan = id anggota ini sendiri, agar NIS/NIM miliknya tidak dianggap bentrok
                abaikan: props.member.id,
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

function submit() {
    // Dikirim dengan POST (bukan PUT); Laravel membaca _method: 'put' lalu meneruskannya ke method update()
    form.post(route('members.update', props.member.id));
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="p-4">
            <h1 class="text-xl font-bold">Edit Anggota</h1>

            <form @submit.prevent="submit" class="mt-3 max-w-lg space-y-4">
                <!-- Nama -->
                <div>
                    <label class="mb-1 block font-medium">Nama</label>
                    <input
                        v-model="form.nama"
                        type="text"
                        class="w-full rounded border px-3 py-2"
                    >
                    <div v-if="form.errors.nama" class="mt-1 text-sm text-red-600">
                        {{ form.errors.nama }}
                    </div>
                </div>

                <!-- NIS/NIM -->
                <div>
                    <label class="mb-1 block font-medium">NIS/NIM</label>
                    <input
                        v-model="form.nis_nim"
                        type="text"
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

                    <div v-if="form.errors.nis_nim" class="mt-1 text-sm text-red-600">
                        {{ form.errors.nis_nim }}
                    </div>
                </div>

                <!-- No. HP -->
                <div>
                    <label class="mb-1 block font-medium">No. HP</label>
                    <input
                        v-model="form.no_hp"
                        type="text"
                        class="w-full rounded border px-3 py-2"
                    >
                    <div v-if="form.errors.no_hp" class="mt-1 text-sm text-red-600">
                        {{ form.errors.no_hp }}
                    </div>
                </div>

                <!-- Foto saat ini -->
                <div>
                    <label class="mb-1 block font-medium">Foto Saat Ini</label>
                    <img
                        v-if="member.foto"
                        :src="`/storage/${member.foto}`"
                        alt="Foto saat ini"
                        class="h-32 w-32 rounded border object-cover"
                    >
                    <span v-else>Belum ada foto</span>
                </div>

                <!-- Ganti foto -->
                <div>
                    <label class="mb-1 block font-medium">
                        Ganti Foto (kosongkan jika tidak ingin mengganti)
                    </label>
                    <input
                        type="file"
                        accept="image/png, image/jpeg"
                        @change="pilihFoto"
                        class="w-full rounded border p-2"
                    >
                    <div v-if="form.errors.foto" class="mt-1 text-sm text-red-600">
                        {{ form.errors.foto }}
                    </div>
                    <img
                        v-if="pratinjau"
                        :src="pratinjau"
                        alt="Pratinjau foto baru"
                        class="mt-2 h-32 w-32 rounded border object-cover"
                    >
                </div>

                <div class="flex gap-3">
                    <button
                        type="submit"
                        :disabled="form.processing || statusNis === 'terpakai'"
                        class="rounded bg-blue-600 px-5 py-2 text-white hover:bg-blue-700 disabled:opacity-50"
                    >
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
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
