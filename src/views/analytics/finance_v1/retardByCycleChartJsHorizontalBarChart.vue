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
let allArr =[Array.from(props.data.retard),Array.from(props.data.ca)].flat()
let maxValue = Math.max(...allArr) 
let colorChart2 = ['#0c5ce5','#EA5455']

// console.log([Array.from(props.data.encaisse),Array.from(props.data.ca)])

const vuetifyTheme = useTheme()

const chartOptions = computed(() =>
  getHorizontalBarChartConfig(vuetifyTheme.current.value, maxValue ? maxValue : 50),
)

const data = ref({
  labels: props.labels,

  datasets: [
    {
      maxBarThickness: 15,
      label: "CA prévisionnel",
      backgroundColor: colorChart2[0],
      borderColor: "transparent",
      borderRadius: {
        topRight: 15,
        topLeft: 15,
      },
      data: props.data.ca,
    },
    {
      maxBarThickness: 15,
      label: "Reliquat",
      backgroundColor: colorChart2[1],
      borderColor: "transparent",
      borderRadius: {
        topRight: 15,
        topLeft: 15,
      },
      data: props.data.retard,
    },
  ],
})

watch(()=>props.data , (newVal , oldVal) => {
    
  data.value = {
    abels: props.labels,

    datasets: [
      {
        maxBarThickness: 15,
        label: "CA prévisionnel",
        backgroundColor: colorChart2[0],
        borderColor: "transparent",
        borderRadius: {
          topRight: 15,
          topLeft: 15,
        },
        data: props.data.ca,
      },
      {
        maxBarThickness: 15,
        label: "Reliquat",
        backgroundColor: colorChart2[1],
        borderColor: "transparent",
        borderRadius: {
          topRight: 15,
          topLeft: 15,
        },
        data: props.data.retard,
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
