

<script setup>
import PolarAreaChart from "@/@core/libs/chartjs/components/PolarAreaChart"
import { getPolarAreaChartConfig } from "@core/libs/chartjs/chartjsConfig"
import { ref,watch } from 'vue'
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


const vuetifyTheme = useTheme()

const chartOptions = computed(() =>
  getPolarAreaChartConfig(vuetifyTheme.current.value ),
)

const data = ref({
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
})

watch(()=>props.data , (newVal , oldVal) => {
  console.log(newVal)
  data.value = {
    labels: props.labels,
    datasets: [
      {
        label: 'Dataset 1',
        data: newVal,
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
    
})
</script>

<template>
  <PolarAreaChart 
    :height="400"
    :chart-data="data"
    :chart-options="chartOptions"
  />
</template>