<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';
// 'chart.js/auto' langsung mendaftarkan semua jenis grafik
import Chart from 'chart.js/auto';

// Data yang diterima dari komponen induk (Dashboard.vue)
const props = defineProps({
    label: Array,
    jumlah: Array,
    judul: { type: String, default: 'Jumlah' },
});

// Penghubung ke elemen <canvas>
const kanvas = ref(null);

// Menyimpan objek grafik agar bisa dihapus saat komponen dilepas
let grafik = null;

onMounted(() => {
    grafik = new Chart(kanvas.value, {
        // Jenis grafik: 'bar' = batang. Ganti 'line' untuk grafik garis.
        type: 'bar',
        data: {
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
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0 },
                },
            },
        },
    });
});

onBeforeUnmount(() => {
    if (grafik) {
        grafik.destroy();
    }
});
</script>

<template>
    <div class="h-64">
        <canvas ref="kanvas"></canvas>
    </div>
</template>