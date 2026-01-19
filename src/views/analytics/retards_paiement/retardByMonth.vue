<script setup>
import BarChart from "@/@core/libs/chartjs/components/BarChart";

import { ref } from 'vue';
import { useTheme } from "vuetify";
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

let colorChart1 = []
const vuetifyTheme = useTheme()

const data = ref({})

data.value = {
  labels:props.labels,
  datasets: [
    {
      label: 'Mois',
      data:props.data ,
      borderColor: "#304758",
      backgroundColor:"#BED1E6",
    },
  ],
}

const config = {
  type: 'bar',
  
  options: {
    responsive: true,
    maintainAspectRatio: true,
    plugins: {
      legend: {
        position: 'top',
      },
      title: {
        display: true,
        text: 'Chart.js Bar Chart',
      },
    },
    layout: {
      padding: { top: -55 },
    },
    scales: {
      r: {
        ticks: { display: true ,backdropColor: 'transparent' ,padding:"60" },
        pointLabels: {
          display: true,
          centerPointLabels: true,
          font: {
            size: 18,
          },
        },
      },
    },
  },
}

watch(()=>props.data , (newVal , oldVal) => { 
  data.value = {
    labels:props.labels,
    datasets: [
      {
        label: 'Dataset 1',
        data: newVal,
        borderColor: "#304758",
        backgroundColor:"#BED1E6",
      },
    ],
  }
})
</script>

<template>
  <BarChart
    height="100"
    :chart-data="data"
    :chart-options="config"
  />
</template>
