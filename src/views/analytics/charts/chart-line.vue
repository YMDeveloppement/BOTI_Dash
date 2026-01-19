<template>
    <VueApexCharts v-if="loaded" height="400px" :options="chart_options" :series="props.series">
    </VueApexCharts>

</template>

<script setup>
import { onMounted, watch } from 'vue';
import VueApexCharts from 'vue3-apexcharts'

let props = defineProps(['series', 'labels', 'colors', 'height'])
let loaded = ref(false)

let chart_options = ref({
    chart: {
        height: 350,
        type: 'line',
        dropShadow: {
            enabled: true,
            color: '#000',
            top: 18,
            left: 7,
            blur: 10,
            opacity: 0.5
        },
        zoom: {
            enabled: false
        },
        toolbar: {
            show: false
        }
    },
    colors: ['#77B6EA', '#545454'],
    dataLabels: {
        enabled: true,
    },
    stroke: {
        curve: 'smooth'
    },
    title: {
        text: ' ',
        align: 'left'
    },
    grid: {
        borderColor: '#e7e7e7',
        row: {
            colors: ['#f3f3f3', 'transparent'], // takes an array which will be repeated on columns
            opacity: 0.5
        },
    },
    markers: {
        size: 1
    },
    xaxis: {
        categories:[],
        title: {
            text: ' '
        }
    },
    yaxis: {
        title: {
            text: 'Total des depenses'
        },
        min: 0,
    },
    legend: {
        position: 'top',
        horizontalAlign: 'right',
        floating: true,
        offsetY: -25,
        offsetX: -5
    }
})
let chart_series = ref([])

onMounted(() => {
    loaded.value = true
})

watch( () => {

    loaded.value = false
    chart_options.value.xaxis.categories = props.labels

    setTimeout(() => {
        loaded.value = true

    });
})
</script>