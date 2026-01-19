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
  alias: {
    type: null,
    required: true,
  },
})


let colorChart1 = ["#20c997" ,"#17a2b8" ,"#7367f0" ,'#0c5ce5','#ffc107', "#20c99730" ,"#82868b30"]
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
  labels:props.alias,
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
    labels:props.alias,
    datasets: datasetsLocal.value,
  }


})
</script>

<template>
  <!-- v-if="datasetsLocal.length" -->
  <BarChart
    :height="400"
    :chart-data="data"
    :chart-options="chartOptions"
  />
  <!--
    <div
    v-else
    style="height: 382px"
    >
    <ImgEmpty />
    <div class="text-center">
    il n'ya aucune dépenses fait 
    </div>
    </div> 
  -->
</template>
