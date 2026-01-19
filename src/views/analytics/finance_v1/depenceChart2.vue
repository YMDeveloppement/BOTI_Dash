<!-- eslint-disable sonarjs/no-unused-collection -->
<script setup>
import { getDonutChartConfigPro } from '@core/libs/apex-chart/donutConfig'
import VueApexCharts from 'vue3-apexcharts'
import { useTheme } from 'vuetify'
import ImgEmpty from '../../../pages/components/imgEmpty.vue'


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

let dataset  = Object.values(props.data)
const sumDataSet = dataset.reduce((partialSum, a) => partialSum + a, 0)

console.log(sumDataSet)

const numberArray = dataset.map(Number)

console.log(dataset)


// dataset = Object.values(dataset)

// let  data  =[]

// // foreach()

// // console.log(Object.values(dataset))
// // dataset.foreach( ele =>{

// //   console.log(parseInt(ele))
// // })

// for(let i=0 ; i < dataset.length ; i++){
//   console.log(1)
//   // data.push(parseInt(dataset[i]))
  
// }


const vuetifyTheme = useTheme()
const expenseRationChartConfig = computed(() => getDonutChartConfigPro(vuetifyTheme.current.value ,props.labels ))
</script>

<template>
  <VueApexCharts
    v-if="sumDataSet"
    type="donut"
    height="410"
    :options="expenseRationChartConfig"
    :series="numberArray"
  />
  <div
    v-else
    style="height: 382px"
  >
    <ImgEmpty />
  </div>
</template>
