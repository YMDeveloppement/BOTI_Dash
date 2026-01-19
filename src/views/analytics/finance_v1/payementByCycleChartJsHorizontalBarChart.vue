<script setup>
import BarChart from "@/@core/libs/chartjs/components/BarChart"

import { getHorizontalBarChartConfig } from "@core/libs/chartjs/chartjsConfig"
import { ref, watch } from 'vue'
import { useTheme } from "vuetify"
 
const props = defineProps({
  colors: {
    type: null,
    required: true,
  },
  data: {
    type: null,
    required: true,
  },
  labels: {
    type: null,
    required: true,
  },
})

// console.log(props.data)
let allArr =[Array.from(props.data.encaisse),Array.from(props.data.ca) ,Array.from(props.data.realiser)].flat()
let maxValue = Math.max(...allArr) 
let colorChart1 = ['#0c5ce5','#ffc107',"#20c997"]

// console.log([Array.from(props.data.encaisse),Array.from(props.data.ca)])

const vuetifyTheme = useTheme()

const chartOptions = computed(() =>
  getHorizontalBarChartConfig(vuetifyTheme.current.value, maxValue ? maxValue : 50),
)

console.log(allArr)

const data = ref( {
  labels: props.labels,

  datasets: [
    {
      maxBarThickness: 15,
      label: "CA prévisionnel",
      backgroundColor: colorChart1[0],
      borderColor: "transparent",
      borderRadius: {
        topRight: 15,
        topLeft: 15,
      },
      data: props.data.ca,
    },
    {
      maxBarThickness: 15,
      label: "CA réalisé",
      backgroundColor: colorChart1[1],
      borderColor: "transparent",
      borderRadius: {
        topRight: 15,
        topLeft: 15,
      },
      data: props.data.realiser,
    },
    {
      maxBarThickness: 15,
      label: "Encaissé",
      backgroundColor: colorChart1[2],
      borderColor: "transparent",
      borderRadius: {
        topRight: 15,
        topLeft: 15,
      },
      data: props.data.encaisse,
    },
  ],
})

watch(()=>props.data , (newVal , oldVal) => {
    
  data.value = {
    labels: newVal.labels,

    datasets: [
      {
        maxBarThickness: 15,
        label: "CA prévisionnel",
        backgroundColor: colorChart1[0],
        borderColor: "transparent",
        borderRadius: {
          topRight: 15,
          topLeft: 15,
        },
        data: newVal.ca,
      },
      {
        maxBarThickness: 15,
        label: "CA réalisé",
        backgroundColor: colorChart1[1],
        borderColor: "transparent",
        borderRadius: {
          topRight: 15,
          topLeft: 15,
        },
        data: newVal.realiser,
      },
      {
        maxBarThickness: 15,
        label: "Encaissé",
        backgroundColor: colorChart1[2],
        borderColor: "transparent",
        borderRadius: {
          topRight: 15,
          topLeft: 15,
        },
        data: newVal.encaisse,
      },
    ],
  }
  
})
</script>

<template>
  <BarChart
    :height="400"
    :chart-data="data"
    :chart-options="chartOptions"
  />
</template>
