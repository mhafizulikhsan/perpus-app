<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ref, onBeforeUnmount } from 'vue';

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
                        :disabled="form.processing"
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
