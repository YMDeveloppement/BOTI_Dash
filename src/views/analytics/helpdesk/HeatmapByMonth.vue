<script setup>
import { onMounted, ref } from "vue";
import VueApexCharts from "vue3-apexcharts"
import ImgEmpty from "@/pages/components/ImgEmpty.vue"

const props = defineProps(['chartData', 'total', 'chartLabels'])
let loaded = ref(false)
let chartData = ref([])
let chartOption = ref([])
let total = ref(0)


onMounted(() => {
    loaded.value = false
    total.value = props.total
    chartData.value = props.chartData
    chartOption.value = {
        chart: {
            height: 350,
            type: "heatmap"
        },
        plotOptions: {
            heatmap: {
                colorScale: {
                    ranges: [
                        {
                            from: 0,
                            to: 0,
                            color: "#FFFFFF",
                            name: "faible"
                        },
                        {
                            from: 1,
                            to: 5,
                            color: "#8ECAE6",
                            name: "faible"
                        },
                        {
                            from: 6,
                            to: 10,
                            color: "#219EBC",
                            name: "moyen"
                        },
                        {
                            from: 11,
                            color: "#023047",
                            name: "élevé"
                        },
                    ]
                }
            }
        },
        colors: ["#023047"],
        dataLabels: {
            enabled: true
        },

    }

    loaded.value = true
})

watch(props, (newVal, oldVal) => {
    loaded.value = false

    chartData.value = props.chartData
    total.value = props.total

    chartOption.value = {
        chart: {
            height: 350,
            type: "heatmap"
        },
        plotOptions: {
            heatmap: {
                colorScale: {
                    ranges: [
                        {
                            from: 0,
                            to: 0,
                            color: "#FFFFFF",
                            name: "faible"
                        },
                        {
                            from: 1,
                            to: 5,
                            color: "#8ECAE6",
                            name: "faible"
                        },
                        {
                            from: 6,
                            to: 10,
                            color: "#219EBC",
                            name: "moyen"
                        },
                        {
                            from: 11,
                            color: "#023047",
                            name: "élevé"
                        },
                    ]
                }
            }
        },
        colors: ["#023047"],
        dataLabels: {
            enabled: true
        },

    }
    setTimeout(() => {
        loaded.value = true

    }, 100)

    console.log(chartData.value, loaded.value)
})

</script>

<template>
    <VCard style="height: 100%;" title="La densité des demandes par mois">
        <div v-if="loaded && total > 0" class="pa-4">
            <VueApexCharts v-if="loaded" height="410" :options="chartOption" :series="chartData" />
        </div>
        <div v-else>
            <ImgEmpty height="200px" />
            <h4 class="pa-4 text-center">N'existe aucune demande par cycle !</h4>
        </div>
    </VCard>

</template>
