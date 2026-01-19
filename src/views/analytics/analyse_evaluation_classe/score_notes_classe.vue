<script setup>
import axiosIns from "@/plugins/axios"
import { ref } from "vue"
import VueApexCharts from "vue3-apexcharts"

let loaded = ref(false)
let siteLoaded = ref(false)
let tabActive = ref(1)

// variable filter
let sites = ref([])
let site = ref(null)

let evaluations = ref([])
let evaluation = ref(null)

let semestres = ref([])
let semestre = ref(null)

let chartOptions = ref({})
let series = ref({})

// table1
let table1 = ref({})
let labelstable = ref([])
let graphData = ref([])
let graphLabel = ref({})

//
let cycles = ref([])
let cycle = ref(null)

//
let niveaux = ref([])
let niveau = ref(null)
let showScoreClasse = ref(false)

let showMoyClasse = ref(true)

function showTab(event) {
  tabActive.value = event.target.getAttribute('data-value')
}

onMounted(async () => {
  getSite()
  getCycle()
  getClasseScores()
})

// filter watch
watch(
  async () => cycle.value,
  async (first, second) => {
    if (first && second && first != second) {
      let link = "/filterNiveau?cycle=" + cycle.value
      await axiosIns
        .get(link)
        .then(res => {
          niveaux.value = res.data.niveaux
          niveau.value = niveaux.value[0].value
        })
        .catch(err => {
          console.log(err)
        })
    }
  },
)

let getCycle = async () => {
  axiosIns
    .get("/getCyclePro")
    .then(res => {
      cycles.value = res.data.cycles
      cycle.value = cycles.value[0].value
      siteLoaded.value = true
    })
    .catch(err => {
      console.log(err)
    })
}
let getSite = async () => {
  axiosIns
    .get("/getSites")
    .then(res => {
      sites.value = res.data.sites
      siteLoaded.value = true
    })
    .catch(err => {
      console.log(err)
    })
}

let label = ref()
let componentKey = ref(0)

async function getClasseScores() {
  axiosIns
    .get("/getClasseScores", {
      params: {
        site: site.value,
        niveau: niveau.value,
        semestre: semestre.value,
        evaluation: evaluation.value,
      },
    })
    .then(async res => {
      // #########################################
      if (evaluations.value.length <= 0) {
        evaluations.value = res.data.evaluations
        evaluation.value = evaluations.value[0]['value']
      }

      if (semestres.value.length <= 0) {
        semestres.value = res.data.semestres
        semestre.value = semestres.value[0]
      }

      loaded.value = false
      table1.value.headers = res.data.headers
      table1.value.body = res.data.body

      labelstable.value = res.data.labelstable
      console.log(labelstable)

      graphLabel.value = res.data.graphtb1.labels
      graphData.value = res.data.graphtb1.data


      // #########################################

      chartOptions.value = {
        chart: {
          height: 350,
          type: 'line',
          dropShadow: {
            enabled: true,
            color: '#000',
            top: 18,
            left: 7,
            blur: 10,
            opacity: 0.5
          },
          zoom: {
            enabled: false
          },
          toolbar: {
            show: false
          }
        },
        colors: ['#548C2F', '#00A6FB' , '#DD2D4A'],
        dataLabels: {
          enabled: true,
        },
        stroke: {
          curve: 'smooth'
        },
        title: {
          text: 'Average High & Low Temperature',
          align: 'left'
        },
        grid: {
          borderColor: '#e7e7e7',
          row: {
            colors: ['#f3f3f3', 'transparent'], // takes an array which will be repeated on columns
            opacity: 0.5
          },
        },
        markers: {
          size: 1
        },
        xaxis: {
          categories: graphLabel,
        },
        legend: {
          position: 'top',
          horizontalAlign: 'right',
          floating: true,
          offsetY: -25,
          offsetX: -5
        }
      }

      series.value = graphData.value
      loaded.value = true
    })
    .catch(err => {
      console.log(err)
    })
}
</script>

<template>
  <VCard class="mt-9">
    <VRow>
      <VCol cols="12">
        <div class="pa-3 ">
          <!-- title -->
          <VRow>
            <VCol cols="11">
              <h4 class="text-start">
                Notes min,max et moy par classe
              </h4>
            </VCol>
            <VCol cols="1">
              <VIcon :icon="showScoreClasse ? 'tabler-chevron-compact-up' : 'tabler-chevron-compact-down'"
                color="secondary" @click="() => showScoreClasse = !showScoreClasse" />
            </VCol>
          </VRow>
        </div>
      </VCol>
    </VRow>
    <div v-if="showScoreClasse" class="boxData pa-2">
      <div class="pa-6 align-items-center ">
        <!-- filter -->
        <VRow class="justify-end">
          <VCol v-if="siteLoaded && sites.length > 1" cols="12" md="3">
            <VSelect v-model="site" :items="sites" label="Site" />
          </VCol>
          <VCol v-if="loaded" cols="12" md="2">
            <VSelect v-model="cycle" :items="cycles" label="Cycles" />
          </VCol>
          <VCol v-if="loaded" cols="12" md="3">
            <VSelect v-model="niveau" :items="niveaux" label="Niveaux" />
          </VCol>
          <VCol v-if="loaded" cols="12" md="3">
            <VSelect v-model="evaluation" :items="evaluations" label="Evaluation" clearable />
          </VCol>
          <VCol v-if="loaded" cols="12" md="3">
            <VSelect v-model="semestre" :items="semestres" label="Semestre" clearable />
          </VCol>
          <VCol v-if="loaded" cols="12" md="1">
            <VBtn style="width: 100%" @click="getClasseScores">
              <VIcon size="24" icon="tabler-search" />
            </VBtn>
          </VCol>
        </VRow>
      </div>
      <!-- filter -->
      <div class="d-flex gap-3 justify-center">
        <v-btn style="background-color: transparent !important;">
          <p data-value='1'
            :class="(tabActive == 1 ? 'borderActive ' : ' ') + 'text-subtitle-1 pointer font-weight-black ma-0'"
            @click="showTab">Tableau de données</p>
        </v-btn>
        <v-btn style="background-color: transparent !important;">
          <p data-value='2'
            :class="(tabActive == 2 ? 'borderActive ' : ' ') + 'text-subtitle-1 pointer font-weight-black ma-0'"
            @click="showTab">Analyse en graphique</p>
        </v-btn>
      </div>
      <VCard class="mt-3 pa-6" v-show="tabActive == 1">
        <VRow>
          <VTable v-if="loaded" class="text-no-wrap" style="width: 100%" fixed-header height="max-content">
            <thead class="text-uppercase">
              <tr>
                <th v-for="(val, index) in table1.headers" :key="index" class="border text-center">
                  {{ val }}
                </th>
              </tr>
            </thead>
            <tbody v-if="table1.body">
              <tr v-for="(row, rowIndex) in table1.body" :key="rowIndex">
                <td class="text-center border font-weight-black" v-html="labelstable[rowIndex]">
                </td>
                <td v-for="(val, index) in row" :key="index"
                  :class="index == 0 ? 'font-weight-black text-center border' : 'text-center border'">
                  {{ val }}
                </td>
              </tr>
            </tbody>
          </VTable>
          <div v-else class="pa-6 text-center w-100">
            <h4>
              Ce niveau ne contient aucune classe (choisissez un autre niveau)
            </h4>
          </div>
        </VRow>
      </VCard>

      <VRow v-show="tabActive == 2">
        <VCol cols="12">
          <VCard v-if="loaded" class="mt-5 pa-2">
            <VueApexCharts v-if="series.length > 0" height="300" type="line" :series="series" :options="chartOptions" />
            <div v-else class="pa-6 text-center">
              <h4>
                Ce niveau ne contient aucune classe (choisissez un autre niveau)
              </h4>
            </div>
          </VCard>
          <VCard v-else class="pa-6 text-center">
            <VProgressCircular indeterminate />
          </VCard>
        </VCol>
      </VRow>

    </div>
  </VCard>
</template>

<style scoped>
.boxData {
  margin-top: 0 !important;
  border-radius: 0 0 10px 10px;
}

.borderMain {
  border: 2px solid #a9a3ec
}


.borderActive {
  /* border-bottom:  3px solid #2196f3 ; */
  font-weight: bold;
  color: #2196f3;
}
</style>