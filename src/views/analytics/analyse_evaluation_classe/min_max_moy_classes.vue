<script setup>
import axiosIns from "@/plugins/axios"
import { ref } from "vue"
import VueApexCharts from "vue3-apexcharts"

let loaded = ref(false)
let siteLoaded = ref(false)

// variable filter
let sites = ref([])
let site = ref(null)

let evaluations = ref([])
let evaluation = ref(null)

let semestres = ref([])
let semestre = ref(null)

let chartOptionsRadar = ref({})
let seriesRadar = ref({})

let chartOptions = ref({})
let series = ref({})

// table1
let table1 = ref({})
let uniteLabels = ref([])

let graphData = ref([])
let graphLabel = ref({})
let chartTitle1 = ref('')

//
let cycles = ref([])
let cycle = ref(null)

//
let niveaux = ref([])
let niveau = ref(null)
let showMinMaxUnite = ref(false)

let tabActive = ref(1)

function showTab(event) {
  tabActive.value = event.target.getAttribute('data-value')
}

onMounted(async () => {
  getSite()
  getCycle()
  min_max_moy_classes()
})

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

async function min_max_moy_classes() {
  axiosIns
    .get("/getClasseScoresUnite", {
      params: {
        site: site.value,
        niveau: niveau.value,
        semestre: semestre.value,
        evaluation: evaluation.value,
      },
    })
    .then(async res => {
      loaded.value = false

      // #########################################

      if (evaluations.value.length <= 0) {
        evaluations.value = res.data.evaluations
        evaluation.value = evaluations.value[0]["value"]
      }

      if (semestres.value.length <= 0) {
        semestres.value = res.data.semestres
        semestre.value = semestres.value[0]
      }

      // #########################################

      table1.value.headers = res.data.headers
      table1.value.body = res.data.body
      uniteLabels.value = res.data.uniteLabels

      // graph : Option / data
      chartTitle1.value = res.data.chartTitle

      chartOptions.value = {
        chart: {
          id: "bar-class-moy",

          zoom: {
            enabled: true,
          },
          toolbar: {
            show: true,
          },
        },
        plotOptions: {
          bar: {
            horizontal: false,
            borderRadius: 15,
            borderRadiusApplication: 'end',
          },
        },

        dataLabels: {
          enabled: false,
        },
        stroke: {
          show: true,
          width: 2,
          colors: ['transparent'],
        },
        xaxis: {
          categories: uniteLabels.value,
        },
        yaxis: {

        },
        fill: {
          opacity: 1,
        },
        legend: {
          position: 'top',
        },

      }

      series.value = res.data.graphClasse

      //RADAAAAAAAAAAAAAAAAAAAAAAAR
      chartOptionsRadar.value = {
        chart: {
          type: 'radar',
          dropShadow: {
            enabled: true,
            blur: 1,
            left: 1,
            top: 1,
          },
        },

        stroke: {
          width: 2,
          colors: ['#256e08']

        },
        fill: {
          opacity: 0.1,
          colors: ['#256e08']
        },
        markers: {
          size: 5,
          hover: {
            size: 10
          },
          colors:['#256e08']

        },
        yaxis: {
          stepSize: 20,
        },
        xaxis: {
          categories: uniteLabels.value,
        },
      }

      seriesRadar.value = res.data.graphClasse.map((ele) => [ele]);
      console.log(seriesRadar.value)
      loaded.value = true
    })
    .catch(err => {
      console.log(err)
    })
}
</script>

<template>
  <VCard class="mt-5">

    <VRow>
      <VCol cols="12">
        <div class="pa-3 ">
          <!-- title -->
          <VRow>
            <VCol cols="11">
              <h4 class="text-start">
                Comparaison des notes des unités entre classes :
              </h4>
            </VCol>
            <VCol cols="1">
              <VIcon :icon="showMinMaxUnite ? 'tabler-chevron-compact-up' : 'tabler-chevron-compact-down'"
                color="secondary" @click="() => showMinMaxUnite = !showMinMaxUnite" />
            </VCol>
          </VRow>
        </div>
      </VCol>
    </VRow>

    <div v-if="showMinMaxUnite">
      <div class="mt-6 pa-6 align-items-center">
        <VRow class="justify-end">
          <VCol v-if="siteLoaded && sites.length > 1" cols="12" md="2">
            <VSelect v-model="site" :items="sites" label="Site" />
          </VCol>
          <VCol v-if="loaded" cols="12" md="3">
            <VSelect v-model="cycle" :items="cycles" label="Cycles" />
          </VCol>
          <VCol v-if="loaded" cols="12" md="2">
            <VSelect v-model="niveau" :items="niveaux" label="Niveaux" />
          </VCol>
          <VCol v-if="loaded" cols="12" md="3">
            <VSelect v-model="evaluation" :items="evaluations" label="Evaluation" clearable />
          </VCol>
          <VCol v-if="loaded" cols="12" md="3">
            <VSelect v-model="semestre" :items="semestres" label="Semestre" clearable />
          </VCol>
          <VCol v-if="loaded" cols="12" md="1">
            <VBtn style="width: 100%" @click="min_max_moy_classes">
              <VIcon size="24" icon="tabler-search" />
            </VBtn>
          </VCol>
        </VRow>
      </div>
      <!-- filter -->
      <VCard v-if="loaded" class="mt-6 pa-6">
        <div class="d-flex gap-3 justify-center">
          <v-btn style="background-color: transparent !important;">
            <p data-value='1'
              :class="(tabActive == 1 ? 'borderActive ' : ' ') + 'text-subtitle-1 pointer font-weight-black ma-0'"
              @click="showTab">Tableau de données</p>
          </v-btn>
          <v-btn style="background-color: transparent !important;">
            <p data-value='2'
              :class="(tabActive == 2 ? 'borderActive ' : ' ') + 'text-subtitle-1 pointer font-weight-black ma-0'"
              @click="showTab">Analyse en graphique 1 </p>
          </v-btn>
          <v-btn style="background-color: transparent !important;">
            <p data-value='3'
              :class="(tabActive == 3 ? 'borderActive ' : ' ') + 'text-subtitle-1 pointer font-weight-black ma-0'"
              @click="showTab">Analyse en graphique 2</p>
          </v-btn>
        </div>
        <VRow class="mt-4" v-show="tabActive == 1">
          <VTable v-if="loaded" class="text-no-wrap invoice-list-table" style="width: 100%" fixed-header height="400px">
            <thead class="text-uppercase">
              <tr>
                <th />
                <th v-for="(val, index) in table1.headers" :key="index" class="border text-center">
                  {{ val }}
                </th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(row, rowIndex) in table1.body" :key="rowIndex">
                <td class="text-center border">
                  {{ uniteLabels[rowIndex] }}
                </td>
                <td v-for="(val, index) in row" :key="index" class="text-center border">
                  <!-- <div class="d-flex justify-center align-center gap-4">
                    <span style="font-size:1.3rem;font-weight:900 ; color:black">{{ val.moy}}</span>
                    <div style="justify-self: end;">
                      <small class="colorMax " style="font-size: 1rem;font-weight:900">{{ val.min }}</small>
                      <v-icon icon="tabler-arrow-right"></v-icon>
                      <small class="colorMin" style="font-size: larger;font-weight:900">{{ val.max }}</small>
                    </div>
                  </div> -->
                  <VRow>
                    <VCol cols="7" class="text-end" style="font-size:1.3rem;font-weight:900 ; color:black">{{ val.moy }}
                    </VCol>
                    <VCol cols="5" class="d-flex align-center justify-end">
                      <small class="colorMax " style="font-size: 1rem;font-weight:900">{{ val.min }}</small>
                      <v-icon icon="tabler-arrow-right"></v-icon>
                      <small class="colorMin" style="font-size: larger;font-weight:900">{{ val.max }}</small>
                    </VCol>
                  </VRow>
                </td>
              </tr>
            </tbody>
          </VTable>
          <div v-else class="pa-6 text-center">
            <h4>
              Ce niveau ne contient aucune classe (choisissez un autre niveau)
            </h4>
          </div>
        </VRow>
      </VCard>
      <VRow v-if="loaded && tabActive == 2">
        <VCol cols="12">
          <VCard class="mt-5 pa-2">
            <VueApexCharts height="400" type="bar" :options="chartOptions" :series="series" />
          </VCard>
        </VCol>
      </VRow>
      <VRow v-if="loaded && tabActive == 3" class="pa-3" no-gutters>
        <VCol v-for="(item, index) in seriesRadar" :key="index" class="border-e-lg">
          <VueApexCharts height="400" type="radar" :series="seriesRadar[index]" :options="chartOptionsRadar" />
          <h3 class="labelClasse"> {{ table1.headers[index] }} </h3>
        </VCol>
      </VRow>
    </div>
  </VCard>
</template>



<style scoped>
.v-table {}

table tbody tr:nth-child(even) {
  background-color: #545a7a50 !important;
  /* Your styles here */
}

.apexcharts-title-text {
  font-size: 3em;
}

.borderGold {
  border: 2px solid gold
}


.borderActive {
  /* border-bottom:  3px solid #2196f3 ; */
  font-weight: bold;
  color: #2196f3;
}

.colorMax {
  color: #256e08;
}

.colorMin {
  color: #b40606;
}

.labelClasse {
  color: #256e08;
  text-align: center;
  position: absolute;
  bottom: 15%;
  left: 50%;
  transform: translateX(-50%);
}
</style>