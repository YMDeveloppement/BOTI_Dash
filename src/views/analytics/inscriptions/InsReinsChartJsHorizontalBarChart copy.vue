<script setup>
import { getLatestBarChartConfig } from "@core/libs/chartjs/chartjsConfig"
import BarChart from '@core/libs/chartjs/components/BarChart'
import { useTheme } from 'vuetify'

const props = defineProps({
  colors: {
    type: null,
    required: true,
  },
  levelInsLabels: {
    type: null,
    required: true,
  },
  levelInsCount: {
    type: null,
    required: true,
  },
  levelReinsCount: {
    type: null,
    required: true,
  },
})

let maxValueIns = 0
let maxValueReins = 0
let maxValue = 0
let loaded = ref(false)


const vuetifyTheme = useTheme()

// const chartOptions = computed(() => getHorizontalBarChartConfig(vuetifyTheme.current.value))
let chartOptions = computed(() => getLatestBarChartConfig(vuetifyTheme.current.value, maxValue ? maxValue : 100))

const data = ref({})
function setdata() {

  loaded.value = false

  maxValueIns = Math.max.apply(Math, props.levelInsCount)
  maxValueReins = Math.max.apply(Math, props.levelReinsCount)
  maxValue = Math.max.apply(Math, [maxValueIns, maxValueReins])
  chartOptions = computed(() => getLatestBarChartConfig(vuetifyTheme.current.value, maxValue ? maxValue : 100))
  data.value = {
    labels: props.levelInsLabels,

    datasets: [
      {
        maxBarThickness: 15,
        label: 'Inscriptions',
        backgroundColor: props.colors.warningShade,
        borderColor: 'transparent',
        borderRadius: {
          topRight: 15,
          topLeft: 15,
        },
        data: props.levelInsCount,
      },
      {
        maxBarThickness: 15,
        backgroundColor: props.colors.horizontalBarInfo,
        label: 'Reinscriptions',
        borderColor: 'transparent',
        borderRadius: {
          topRight: 15,
          topLeft: 15,
        },
        data: props.levelReinsCount,
      },
    ],
  }
  loaded.value = true

}
onMounted(() => {
  setdata()
})

watch(props, (newVal, oldVal) => {
  setdata()

})
</script>

<template>
  <div v-if="loaded">
    <BarChart  v-if="loaded" :height="400" :chart-data="data" :chart-options="chartOptions" />
  </div>
</template>
