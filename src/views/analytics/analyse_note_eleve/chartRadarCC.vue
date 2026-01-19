<script setup>
import VueApexCharts from "vue3-apexcharts"
import { ref } from "vue";
const props = defineProps(['dataChart', 'labelsChart'])
let rendeRadar = ref(false)

let dataChart = ref([])
let optionChart = ref([])

dataChart.value = props.dataChart ? props.dataChart : []
optionChart.value = {
    chart: {
        type: "radar",
        dropShadow: {
            enabled: true,
            blur: 1,
            left: 1,
            top: 1,
        },
    },

    stroke: {
        width: 2,

    },
    fill: {
        opacity: 0.1,

    },
        colors: ['#f6b749' , '#008af3'],

    markers: {
        size: 5,
        hover: {
            size: 10
        },
    },
    yaxis: {
        stepSize: 20,
    },
    xaxis: {
        categories: props.labelsChart,
    },
}
rendeRadar.value = true

console.log('dataChart', dataChart.value)

watch(props, (newVal, oldVal) => {
    rendeRadar.value = false

    dataChart.value = []
    optionChart.value = []
    optionChart.value = {
        chart: {
            type: "radar",
            dropShadow: {
                enabled: true,
                blur: 1,
                left: 1,
                top: 1,
            },
        },

        stroke: {
            width: 2,

        },
        fill: {
            opacity: 0.1,

        },
        colors: ['#008af3' , '#f6b749'],

        markers: {
            size: 5,
            hover: {
                size: 10
            },
        },
        yaxis: {
            stepSize: 20,
        },
        xaxis: {
            categories: props.labelsChart,
        },
    }
    dataChart.value = props.dataChart
    rendeRadar.value = true

    console.log('dataChart1', dataChart.value)
})

</script>

<template v-if="rendeRadar && props.dataChart.length>0">
    <div v-if="rendeRadar && props.dataChart.length>0">
        <VueApexCharts v-if="rendeRadar" :series="dataChart" :options="optionChart" />
    </div>
</template>
