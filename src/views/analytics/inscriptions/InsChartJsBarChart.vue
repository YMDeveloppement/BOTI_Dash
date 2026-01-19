<!-- eslint-disable sonarjs/no-unused-collection -->
<script setup>
import { getDonutChartConfig } from '@core/libs/apex-chart/donutConfig'
import { onMounted } from 'vue'
import VueApexCharts from 'vue3-apexcharts'
import { useTheme } from 'vuetify'

let loaded = ref(false)
const props = defineProps({
  seriesValues: {
    type: null,
    required: true,
  },
  cycleLabels: {
    type: null,
    required: true,
  },
})
const donutColors = [
  '#fdd835',
  '#00d4bd',
  '#826bf8',
  '#ffa1a1',
  // series4: '#32baff',
]

const vuetifyTheme = useTheme()
// const expenseRationChartConfig = computed(() => getDonutChartConfig(vuetifyTheme.current.value, null ,props.cycleLabels ))
const options = ref({
  labels: [],
  chart: {
    type: 'donut',
  },
  colors: [donutColors],
  responsive: [{
    breakpoint: 480,
    options: {
      chart: {
        width: 200
      },
      legend: {
        position: 'bottom'
      }
    }
  }]
})

const seriesValues = ref([])

function setdata(){
  loaded.value = false
  seriesValues.value = props.seriesValues
  options.value = {
    chart: {
      type: 'donut',
    },
    plotOptions: {
      pie: {
        donut: {
          labels: {
            show: true,
            name: {
              fontSize: '1.5rem',
            },

            value: {
              fontSize: '1.5rem',
              color: 'black',
              formatter: val => `${parseInt(val, 10)}`,
            },
    
            total: {
              show: true,
              fontSize: '1.5rem',
              label: 'Total',
              color: 'black',
            },
          },
        },
      },
    },
    labels: props.cycleLabels,
    responsive: [{
      breakpoint: 480,
      options: {
        chart: {
          width: 200
        },
        legend: {
          position: 'bottom'
        }
      }
    }]
  }
  loaded.value = true
}
onMounted(()=>{
  setdata()
})

watch(props, (newVal, oldVal) => {
setdata()

})
</script>

<template>
  <div v-if="loaded">
    <VueApexCharts  type="donut" height="400" :options="options" :series="props.seriesValues" />
  </div>
</template>
