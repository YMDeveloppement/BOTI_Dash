<template>

    <VueApexCharts v-if="loaded" height="400px" type="pie" :options="chart_options" :series="props.series">
    </VueApexCharts>

</template>

<script setup>
import { onMounted, watch } from 'vue';
import VueApexCharts from 'vue3-apexcharts'

let props = defineProps(['series', 'labels', 'colors', 'height'])
let loaded = ref(false)

let chart_options = ref({
    labels: [],
    responsive: [{
        breakpoint: 480,
        options: {
            chart: {
            },
            legend: {
                show: false,
                position: 'bottom'
            }
        }
    }],

    colors: ['#2c9aff', '#ffcf5c', '#4f5d70', '#105694', '#d4e157', '#28dac6', '#9e69fd', '#ff9800', '#26c6da', '#ff8131', '#28c76f', '#ff1f1f', '#84d0ff', '#edf1f4', '#ff9f43']
})
let chart_series = ref([])

onMounted(() => {
    loaded.value = true
})

watch( () => {

    loaded.value = false
    chart_options.value.labels = props.labels
    if(props.colors){
        chart_options.value.colors = props.colors         
    }
    console.log(props.series , props.labels)
    setTimeout(() => {
        loaded.value = true

    });
})
</script>