<!-- eslint-disable sonarjs/no-unused-collection -->
<script setup>
import { getDonutCrmChartConfig } from '@/@core/libs/apex-chart/donutCrmAdmissionConfig'
import { defineProps } from 'vue'
import VueApexCharts from 'vue3-apexcharts'
import { useTheme } from 'vuetify'

const props = defineProps({
  seriesLabels:{
    type:null,
    default:null,
  },
  seriesValues:{
    type:null,
    default:null,
  },
})

const vuetifyTheme = useTheme()
const expenseRationChartConfig = computed(() => getDonutCrmChartConfig(vuetifyTheme.current.value, props.seriesLabels))
</script>

<template>
  <VueApexCharts
    type="donut"
    height="410"
    :options="expenseRationChartConfig"
    :series="props.seriesValues"
  />
</template>
