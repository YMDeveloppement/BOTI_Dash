<script setup>
import { ref, watch } from 'vue'
import VueApexCharts from "vue3-apexcharts"
import ImgEmpty from '../../../pages/components/imgEmpty.vue'

const props = defineProps(['data', 'labels'])


let chartData = ref([])
let chartOptions = ref({})

chartData.value = props.data ? props.data.map((ele) => { return parseInt(ele) }) : []
chartOptions.value = {
    chart: {
        type: 'pie',
    },
    labels: props.labels,
    legend: {
        show: Boolean,
        position: 'bottom',
    },
    responsive: [{
        breakpoint: 480,
        options: {
            chart: {
                width: 200
            },
            legend: {
                show: Boolean,
                position: 'bottom',
            }
        }
    }]
}

watch(props, (newVal, oldVal) => {
    chartData.value = props.data
    chartOptions.value = {
        chart: {
            type: 'pie',
        },
        labels: props.labels,
        responsive: [{
            breakpoint: 480,
            options: {
                chart: {
                    width: 200
                },
                legend: {
                    position: 'bottom'
                }
            }
        }]
    }
})
</script>

<template>
    <div v-if="chartData.length > 0">
        <VueApexCharts height="500px" :series="chartData" :options="chartOptions" />
    </div>
    <div v-else>
        <ImgEmpty />
        <h5>Aucune demande affecter au responsables</h5>
    </div>
</template>