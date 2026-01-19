<!-- eslint-disable sonarjs/no-unused-collection -->
<script setup>
import { getDonutCrmChartConfig } from '@/@core/libs/apex-chart/donutCrmConfig'
import VueApexCharts from 'vue3-apexcharts'
import { useTheme } from 'vuetify'

const props = defineProps({
  seriesValueslist: {
    type: null,
    required: true,
  },
  seriesLabel: {
    type: null,
    required: true,
  },
})

let seriesLabels = Object.values(props.seriesLabel)

const vuetifyTheme = useTheme()
const expenseRationChartConfig = computed(() => getDonutCrmChartConfig(vuetifyTheme.current.value , seriesLabels))

const loaded = ref(false)
let seriesValues = Object.values(props.seriesValueslist)
loaded.value = true
</script>

<template>
  <VueApexCharts
    v-if="seriesValues.length > 0 && loaded"
    type="donut"
    height="410"
    :options="expenseRationChartConfig"
    :series="seriesValues"
  />
</template>
