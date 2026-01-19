<!-- eslint-disable sonarjs/no-unused-collection -->
<script setup>
import { getDonutChartConfig } from "@core/libs/apex-chart/lostObjectChart"
import Chart from "vue3-apexcharts"
import { useTheme } from "vuetify"

const props = defineProps({
  seriesValues: {
    type: null,
    required: true,
  },
  seriesLabels: {
    type: null,
    required: true,
  },
})



// const seriesLabels = ['Electronique', 'Fournitures scolaires', 'Vêtements', 'Les ustensiles', 'Accessoire ']

// const seriesValues = [18, 12, 28, 23, 32]

// console.log([ props.seriesLabels ,props.seriesValues])

const vuetifyTheme = useTheme()

const expenseRationChartConfig = computed(() => getDonutChartConfig(vuetifyTheme.current.value,props.seriesLabels, props.seriesValues))
</script>

<template>
  <Chart
    type="donut"
    height="410"
    :series="seriesValues"
    :options="expenseRationChartConfig"
  />
</template>
