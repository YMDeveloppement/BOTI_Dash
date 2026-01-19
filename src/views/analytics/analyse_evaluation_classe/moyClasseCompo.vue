<script setup>
import { ref, watch } from "vue"
import VueApexCharts from "vue3-apexcharts"

const props = defineProps(['data', 'labels' , 'title'])


console.log(props.labels)

let series = ref(props.data)


watch(props, async (oldData, newData) => {
  console.log('props.data' ,props.data)
})

console.log({ "yy":[series.value, chartOptions.value] })
</script>


<template>
  <div>
    <h4>{{ props.data }}</h4>
    <h4>{{ props.labels }}</h4>
    <VueApexCharts  
      height="500"
      type="line"
      :series="props.data"
      :options="chartOptions"
    />
  </div>
</template>

