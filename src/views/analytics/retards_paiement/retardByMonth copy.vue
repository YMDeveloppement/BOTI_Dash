<!-- eslint-disable sonarjs/no-unused-collection -->
<script setup>
//import { getBarColumnChartConfig } from '@core/libs/apex-chart/apexCharConfig';
import { onMounted, ref, watch } from 'vue';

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
const vuetifyTheme = useTheme()
const expenseRationChartConfig = computed(() => getBarColumnChartConfig(vuetifyTheme.current.value , (labels.value) ))
const loaded = ref(false)

loaded.value = false

const series = [20685, 17600, 20000, 21900, 26300, 41450, 43900, 58450, 76450, 118000, 348250]
const labels = ['Frais Annuels', 'Septembre', 'Octobre', 'Novembre', 'Décembre', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin']


// onMounted(()=>{
//   console.log("dataAtLoad" , Object.values(props.data))
//   series.value = [20685, 17600, 20000, 21900, 26300, 41450, 43900, 58450, 76450, 118000, 348250] 
//   console.log("data.value" , data.value)
//   labels.value = Object.values(props.labels)
//   console.log('beffot',[data.value , labels.value])
//   loaded.value = true
// })

// // console.log('oooooooo',[Object.values(data.value)  , Object.values(labels.value) ])

// watch(()=>props.data , (newVal , oldVal) => {
//   loaded.value = false
//   console.log('oooooooo',[Object.values(series.value)  , Object.values(labels.value) ])
//   series.value = [20685, 17600, 20000, 21900, 26300, 41450, 43900, 58450, 76450, 118000, 348250] 
//   loaded.value = true
// })
</script>

<template>
  <VueApexCharts
    ref="mychart"
    height="410"
    :options="expenseRationChartConfig"
    :series="series"
  />
</template>
