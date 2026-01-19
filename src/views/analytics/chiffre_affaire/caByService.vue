<!-- eslint-disable sonarjs/no-unused-collection -->
<script setup>
import { getDonutChartConfigProNumerFormat } from '@core/libs/apex-chart/donutConfig';
import { ref, watch } from 'vue';
import VueApexCharts from 'vue3-apexcharts';
import { useTheme } from 'vuetify';


const props = defineProps({
  data: {
    type: null,
    required: true,
  },
  labels: {
    type: null,
    required: true,
  },
})

const mychart = ref()
const loaded = ref(true)
const vuetifyTheme = useTheme()

const sum = ref(props.data.reduce((x,y)=>x+y))

console.log("sum.value" + sum.value)

const data = ref(props.data)
const labels = ref(props.labels)

const expenseRationChartConfig = computed(() => getDonutChartConfigProNumerFormat(vuetifyTheme.current.value , labels.value ))


console.log('oooooooo',[data.value  , labels.value ])

watch(()=>props.data , (newVal , oldVal) => {
  loaded.value = false
  loaded.value = true
  
})
</script>

<template>
  <VueApexCharts
    v-if="loaded == true"
    ref="mychart"
    type="donut"
    height="410"
    :options="expenseRationChartConfig"
    :series="props.data"
  />
</template>
