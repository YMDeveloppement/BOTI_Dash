<script setup>
import PolarAreaChart from "@/@core/libs/chartjs/components/PolarAreaChart"
import { getPolarAreaChartConfig } from "@core/libs/chartjs/chartjsConfig"
import { onMounted, ref, watch } from 'vue'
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
const renderChart = ref(true)


const vuetifyTheme = useTheme()

const chartOptions = computed(() =>
  getPolarAreaChartConfig(vuetifyTheme.current.value),
)
const data = ref({})
onMounted(() => {
  renderChart.value = false

  data.value = {

    labels: props.labels,
    datasets: [
      {
        label: 'Dataset 1',
        data: props.data,
        borderColor: "transparent",
        backgroundColor: [
          '#3f51b5',
          '#2dcb73',
          '#03a9f4',
          '#2c2830',
          'rgb(54, 162, 235)',
        ],
      },
    ],


  }
  renderChart.value = true

})

renderChart.value = true

watch(props, (newVal, oldVal) => {
  renderChart.value = false
  data.value = {
    labels: props.labels,
    datasets: [
      {
        label: 'Dataset 1',
        data: props.data,
        borderColor: "transparent",
        backgroundColor: [
          '#00cfe8',
          '#6610f2',
          '#ffc107',
          '#ea5455',
          'rgb(54, 162, 235)',
        ],
      },

    ],
  }
  setTimeout(() => {
    console.log('testttt ', data.value)
    renderChart.value = true
  }, 500)

})
</script>

<template>
  <div v-if="renderChart">
    <PolarAreaChart v-if="renderChart" :height="500" :chart-data="data" :chart-options="chartOptions" />
  </div>
</template>