<script setup>
import axiosIns from "@/plugins/axios"
import { onMounted, ref, watch } from 'vue'
import VueApexCharts from "vue3-apexcharts"
import ImgEmpty from "@/pages/components/ImgEmpty.vue"

let props = defineProps(['eleve'])

let loaded = ref(true)

let chartOptions = ref([])
let series = ref([])

// ###
let chartOptionsMonth = ref([])
let seriesMonth = ref([])

onMounted(() => {
  getData()
})

watch(
  async () => props.eleve,
  async (first, second) => {
    if (first && second && first != second) {
      getData()
    }
  },
)

let seriesEmpty = ref(false)
function getData() {

  chartOptions.value = []
  series.value = []

  if (props.eleve) {
    // console.log(props.eleve)
    let link = "/dicipline_eleve_note?eleve=" + props.eleve
    axiosIns
      .get(link)
      .then(res => {
        loaded.value = false
        chartOptions.value = {

chart: {
  height: 350,
  type: 'bar',
},
plotOptions: {
  bar: {
    borderRadius: 10,
    columnWidth: '50%',
  },
},
dataLabels: {
  enabled: false,
},
stroke: {
  width: 0,
},
grid: {
  row: {
    colors: ['#fff', '#f2f2f2'],
  },
},
xaxis: {
  labels: {
    rotate: -45,
  },
  categories: res.data.chartLabels,
},
fill: {
  type: 'gradient',
  gradient: {
    shade: 'light',
    type: "horizontal",
    shadeIntensity: 0.25,
    gradientToColors: undefined,
    inverseColors: true,
    opacityFrom: 0.85,
    opacityTo: 0.85,
    stops: [50, 0, 100],
  },
},
},
       
          series.value = Object.values(res.data.chartData)
          // series.value = [
          //   {
          //     name: "Discipline par unité",
          //     data: [
          //       104,
          //       62,
          //       5,
          //       -5,
          //       18,
          //       34
          //     ]
          //   }
          // ]
        console.log('cehck now',
          series.value,
        )
        // series.value =  [{
        //     name: 'Inflation',
        //     data: [2.3, 3.1, 4.0]
        //   }]
        // console.log(series.value)
        // ################### By Month  ################
        chartOptionsMonth.value = {

          chart: {
            height: 350,
            type: 'bar',
          },
          plotOptions: {
            bar: {
              borderRadius: 10,
              columnWidth: '50%',
            },
          },
          dataLabels: {
            enabled: false,
          },
          stroke: {
            width: 0,
          },
          grid: {
            row: {
              colors: ['#fff', '#f2f2f2'],
            },
          },
          xaxis: {
            labels: {
              rotate: -45,
            },
            categories: res.data.chartLabelsMonth,
          },
          fill: {
            type: 'gradient',
            gradient: {
              shade: 'light',
              type: "horizontal",
              shadeIntensity: 0.25,
              gradientToColors: undefined,
              inverseColors: true,
              opacityFrom: 0.85,
              opacityTo: 0.85,
              stops: [50, 0, 100],
            },
          },
        },
        seriesMonth.value = res.data.chartDataMonth
        // console.log("length seriesMonth", seriesMonth.value)

        if (seriesMonth.value.length > 0) {

          let ddt = Object.values(seriesMonth.value)

          // console.log("length seriesMonth", ddt)
          if (ddt.length == 0 || ddt.reduce((partialSum, a) => partialSum + a, 0) == 0) {
            // console.log("length seriesMonth", seriesMonth.value)            
            seriesMonth.value = []
          }
        }


        loaded.value = true
        // }


      })
      .catch(err => {
        console.log(err)
      })
  }
}

</script>

<template>
  <VCard class="mt-4 pa-6">
    <h2 class="text-center py-3 mb-6" style="border-bottom: 1px solid #dbd1d1;">
      Analyse de la discipline de l'élève sur la période :
    </h2>
    <VRow>
      <VCol cols="6" style="border-right: 1px solid #dbd1d1;">
        <h3 class="text-center ">
          Action discipline par matière :
        </h3>
        <div v-if="loaded && series && series.length > 0">
          <VueApexCharts height="300"  :options="chartOptions" :series="series" />
        </div>
        <div v-else class="d-flex justify-center flex-column" style="height: 300px !important; ">
          <h3 class="text-center py-4" style="color:#938686">
            L'élève n'a aucune action disciplinaire
          </h3>
          <ImgEmpty style="max-height:200px"> </ImgEmpty>
        </div>
      </VCol>
      
      <!-- By Month -->
      
      <VCol cols="6" style="border-right: 1px solid #dbd1d1;">
        <h3 class="text-center ">
          Action discipline par mois :
        </h3>
        <div v-if="loaded && seriesMonth.length > 0">
          <VueApexCharts height="300" :options="chartOptionsMonth" :series="seriesMonth" />
        </div>
        <div v-else class="d-flex justify-center flex-column" style="height: 300px !important; ">
          <h3 class="text-center py-4 " style="color:#938686">
            L'élève n'a aucune action disciplinaire
          </h3>
          <ImgEmpty style="max-height:200px"> </ImgEmpty>

        </div>
      </VCol>
    </VRow>
  </VCard>
</template>
