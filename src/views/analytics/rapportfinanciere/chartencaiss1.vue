<script setup>
import BarChart from "@/@core/libs/chartjs/components/BarChart"

import { getHorizontalBarChartConfig } from "@core/libs/chartjs/chartjsConfig"
import { ref } from 'vue'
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


let colorChart1 = ['#0c5ce5','#ffc107',"#20c997" ,"#17a2b8" ,"#7367f0" ,"#20c99730" ,"#82868b30"]
const vuetifyTheme = useTheme()

const chartOptions = computed(() =>
  getHorizontalBarChartConfig(vuetifyTheme.current.value,1000000),
)

const datasetsLocal = ref([])

let count = 0
let countColor = 0
for (let i in props.data) {
  
  datasetsLocal.value.push(
    {
      maxBarThickness: 15,
      label: props.labels[count++],
      backgroundColor: colorChart1[count],
      borderColor: "transparent",
      borderRadius: {
        topRight: 15,
        topLeft: 15,
      },
      data: props.data[i],
    },
  )
  countColor++
}


const data = ref( {
  labels:["Aujourd'hui","Hier","Avant hier"],
  datasets: datasetsLocal.value,
})

watch(()=>props.data , (newVal , oldVal) => {
  let count = 0
  let countColor = 0
  datasetsLocal.value = []
  for (let i in props.data) {
  
    datasetsLocal.value.push(
      {
        maxBarThickness: 15,
        label: props.labels[count++],
        backgroundColor: colorChart1[count],
        borderColor: "transparent",
        borderRadius: {
          topRight: 15,
          topLeft: 15,
        },
        data: newVal[i],
      },
    )
    countColor++
  }

  data.value = {
    labels:["Aujourd'hui","Hier","Avant hier"],
    datasets: datasetsLocal.value,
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
