<script setup>
import { getColumnChartAbsencesTooltip } from "@core/libs/apex-chart/apexCharConfig"
import VueApexCharts from "vue3-apexcharts"
import { useTheme } from "vuetify"

const props = defineProps({
  elevescount: {
    type: null,
    required: true,
  },
  series: {
    type: null,
    required: true,
  },
  labels: {
    type: null,
    required: true,
  },
})

let colors = ["#57D38E", "#7367F0", "#0AD1E9", "#D25380", , "#8BAAAD"]
console.log(props.elevescount)

const vuetifyTheme = useTheme()

const chartConfig = computed(() =>
  getColumnChartAbsencesTooltip(
    vuetifyTheme.current.value,
    props.labels,
    colors, 
    props.elevescount,
  ),
)
</script>

<template>
  <VueApexCharts
    type="bar"
    height="400"
    :options="chartConfig"
    :series="props.series"
  />
</template>
