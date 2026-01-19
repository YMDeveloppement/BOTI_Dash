<script setup>
import { getLineBarConfig } from '@core/libs/apex-chart/donutConfig';
import { ref, watch } from 'vue';
import VueApexCharts from 'vue3-apexcharts';
import { useTheme } from 'vuetify';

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

console.log('analiixxxxxxxxxxxxxxxxiiiiis',Object.values(props.data[1]))

const mychart = ref()
const loaded = ref(false)
const vuetifyTheme = useTheme()

const series =  [{
  name: 'Commul Colonne',
  type: 'column',
  data: Object.values(props.data[0]),
}, {
  name: 'Commul ligne',
  type: 'line',
  data: Object.values(props.data[1]),
}]


const data = ref(Object.values(props.data) )
const labels = ref(props.labels)
const expenseRationChartConfig = computed(() => getLineBarConfig(vuetifyTheme.current.value , labels.value))

console.log('analiiiiiiis',[data.value , series ])
console.log("yasiiiiiiiiiiiine")

watch(()=>props.data , (newVal , oldVal) => {
  loaded.value = false
  loaded.value = true

})
loaded.value = true
</script>

<template>
  <VueApexCharts
    v-if="props.data.length> 0"
    ref="mychart"
    type="line"
    height="350"
    :options="expenseRationChartConfig"
    :series="series"
  />
</template>


