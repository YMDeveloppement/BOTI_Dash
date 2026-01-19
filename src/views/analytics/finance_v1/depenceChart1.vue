<script setup>
import BarChart from "@/@core/libs/chartjs/components/BarChart"
import { getHorizontalBarChartConfig } from "@core/libs/chartjs/chartjsConfig"
import { useTheme } from "vuetify"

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

console.log("ddddddd" , [props.data.budget , props.data.realiser ])

let allArr =[Array.from(props.data.budget),Array.from(props.data.realiser)].flat()
let maxValue = Math.max(...allArr) 
let colorChart2 = ['#0c5ce5','#28c76f']

// console.log([Array.from(props.data.encaisse),Array.from(props.data.ca)])

const vuetifyTheme = useTheme()

console.log(vuetifyTheme.current.value)

const chartOptions = computed(() =>
  getHorizontalBarChartConfig(vuetifyTheme.current.value, maxValue ? maxValue : 50),
)

const data = {
  labels: props.labels,

  datasets: [
    {
      maxBarThickness: 15,
      label: "Budget",
      backgroundColor: colorChart2[0],
      borderColor: "transparent",
      borderRadius: {
        topRight: 15,
        topLeft: 15,
      },
      data: props.data.budget,
    },
    {
      maxBarThickness: 15,
      label: "Réalisé",
      backgroundColor: colorChart2[1],
      borderColor: "transparent",
      borderRadius: {
        topRight: 15,
        topLeft: 15,
      },
      data: props.data.realiser,
    },
  ],
}
</script>

<template>
  <BarChart
    :height="400"
    :chart-data="data"
    :chart-options="chartOptions"
  />
</template>
