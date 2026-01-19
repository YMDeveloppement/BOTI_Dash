<script setup>
import VueApexCharts from 'vue3-apexcharts'
let loaded = ref(false)

const props = defineProps(['colors', 'inscriptionByWeek'])

const colors = ref([])
colors.value = Object.values(props.colors)

const options = ref({
  chart: {
    type: 'bar',
    height: 700
  },
  plotOptions: {
    bar: {
      horizontal: true,
      columnWidth: '300px',
      dataLabels: {
        position: 'top',
      },
    }
  },

  stroke: {
    show: true,
    width: 1,
    colors: colors
  },
  tooltip: {
    shared: true,
    intersect: false
  },
  xaxis: {
    categories: props.levelInsLabels,
  },
})

const series = ref([{
  name: 'Inscriptions',
  data: props.inscriptionByWeek.ins
},{
  name: 'Réinscriptions',
  data: props.inscriptionByWeek.rein
}])

function setdata() {

  loaded.value = false

  options.value = {
    chart: {
      type: 'bar',
      height: 430
    },
    plotOptions: {
      bar: {
        horizontal: false,
        columnWidth: '100px',
        barHeight: '70%',
        dataLabels: {
          position: 'top',
        },
      }
    },
    dataLabels: {
      enabled: false,
      offsetX: -6,
      style: {
        fontSize: '12px',
        colors: colors
      }
    },
    stroke: {
      show: true,
      width: 1,
      colors: colors
    },
    tooltip: {
      shared: true,
      intersect: false
    },
    xaxis: {
      categories: props.inscriptionByWeek.days,
    },
  }

  series.value = [{
  name: 'Inscriptions',
  data: props.inscriptionByWeek.ins
},{
  name: 'Réinscriptions',
  data: props.inscriptionByWeek.rein
}]
  console.log()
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
    <VueApexCharts height="500" :options="options" :series="series" />
  </div>
</template>
