<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';
// Chart.js: pustaka untuk menggambar grafik pada <canvas>.
// 'chart.js/auto' langsung mendaftarkan semua jenis grafik.
import Chart from 'chart.js/auto';

// Data dari komponen induk (Dashboard.vue)
const props = defineProps({
    // Teks sumbu X, contoh: ['Jul 2026', 'Agu 2026', ...]
    label: Array,
    // Angka tinggi batang, contoh: [3, 5, 2, ...]
    jumlah: Array,
    // Nama data, tampil saat kursor diarahkan ke batang
    judul: { type: String, default: 'Jumlah' },
});

// Penghubung ke elemen <canvas>
const kanvas = ref(null);

// Menyimpan objek grafik agar bisa dihapus ketika komponen dilepas
let grafik = null;

// Digambar SETELAH elemen <canvas> benar-benar ada di halaman
onMounted(() => {
    grafik = new Chart(kanvas.value, {
        // 'bar' = batang; ganti 'line' untuk grafik garis
        type: 'bar',
        data: {
            // Salin array agar Chart.js tidak berhadapan dengan objek reaktif Vue
            labels: [...props.label],
            datasets: [
                {
                    label: props.judul,
                    data: [...props.jumlah],
                    backgroundColor: '#3b82f6',
                },
            ],
        },
        options: {
            // Ukuran grafik mengikuti <div> pembungkusnya
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                // Hanya satu jenis data, legenda disembunyikan
                legend: { display: false },
            },
            scales: {
                y: {
                    beginAtZero: true,
                    // Angka bulat saja
                    ticks: { precision: 0 },
                },
            },
        },
    });
});

// Hapus grafik saat halaman ditinggalkan agar tidak error
onBeforeUnmount(() => {
    if (grafik) {
        grafik.destroy();
    }
});
</script>

<template>
    <!-- Tinggi 16rem; Chart.js menyesuaikan ukuran dengan div ini -->
    <div class="h-64">
        <canvas ref="kanvas"></canvas>
    </div>
</template>
