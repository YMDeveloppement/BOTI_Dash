<template>
  <VCard class="mb-6">
    <h3 class="pa-3 text-sr=tart mainTitle">
      Analyse des notes élèves
    </h3>
  </VCard>
  <!-- affichage eleve and search -->
  <VCard class="mt-9">
    <VRow class="pa-5 align-center">
      <VCol cols="3" class="d-flex gap-4 align-center">
        <div class="img" v-if="identity.img != null && (identity.img != '/p/afwaj/assets/icons/no-user-woman.svg')">
          <v-avatar size="xx-large">
            <v-img alt="eleve" style="object-fit: cover;" :src="identity.img"></v-img>
          </v-avatar>
        </div>
        <div v-else>
          <v-avatar>
            <v-icon size="100" icon="tabler-user-circle">
            </v-icon>
          </v-avatar>
        </div>
        <div class="dataEleve">
          <h4>{{ eleveName }}</h4>
          <h4 class="text-caption"> {{ identity.classeLabel }} - {{ identity.massar }} </h4>
        </div>
      </VCol>
      <VCol cols="6">
        <p class="font-weight-black text-center mb-0 border-md rounded-lg pa-2">
          Ce tableau récapitule les notes de l'élève pour toutes les matières et évaluations pour pouvoir analyser son
          évolution d'un controle à autre
        </p>
      </VCol>
      <VCol cols="3" class="d-flex gap-2 justify-end font-weight-black">
        <VBtn style="background-color: white !important;  color:gray !important" @click="prev">
          <VIcon icon="tabler-chevron-left" />
        </VBtn>
        <VBtn style="background-color: white !important; color:gray !important" @click="next">
          <VIcon icon="tabler-chevron-right" />
        </VBtn>
      </VCol>
    </VRow>
    <!-- <h4 class="pa-3 text-center">
      Analyse des notes : {{ eleveName }}
    </h4> -->
  </VCard>

  <!--  Filter -->

  <VCard class="pa-3" style="overflow: visible;">
    <VRow class="border-b-lg" @click="() => (openFilter = !openFilter)">
      <VCol cols="3">
        <h3 class="d-flex align-center">
          <VIcon icon="tabler-filter-edit" class="font-weight-black" size="small" color="secondary" />
          <h3 class="pl-3">
            Filtre
          </h3>
        </h3>
      </VCol>
      <VCol cols="6" class="text-center d-flex gap-3 align-center justify-center ">
        <div style="display: flex; flex-direction: column ; min-width: 300px ">
          <v-text-field class="text-center" @keyup="getElevesList" @click.stop="" v-model="searchEleve"
            label="Recherche par nom , matricule ou code massar" variant="solo" clearable></v-text-field>
        </div>
        <VBtn v-if="loadInfo ? 'disabled' : ''">
          <VIcon size="28" icon="tabler-search" />
        </VBtn>
      </VCol>
      <VCol cols="3" class="d-flex justify-end">
        <button @click.stop="() => (openFilter = !openFilter)">
          <VIcon :icon="openFilter ? 'tabler-x' : 'tabler-plus'" />
        </button>
      </VCol>
      <v-alert v-if="showAlert" text="Eleve est introuvable" type="error"></v-alert>
    </VRow>

    <!--  -->
    <div v-if="openFilter">
      <VRow class="pt-5 justify-start">

        <VCol v-show="sites.length > 1">
          <VSelect v-model="site" :items="sites" label="Sites" clearable />
        </VCol>

        <VCol>
          <VSelect v-model="cycle" :items="cycles" label="Cycle" />
        </VCol>

        <VCol>
          <VSelect v-model="niveau" :items="niveaux" label="Niveau" />
        </VCol>

        <VCol>
          <VSelect v-model="classe" :items="classes" label="Classe" />
        </VCol>
      </VRow>
      <VRow class="justify-space-between">
        <VCol>
          <!-- <VSelect v-model="eleve" :items="eleves" label="Eleve" /> -->
          <v-autocomplete clearable v-model="eleve" :items="eleves" label="Eleve"></v-autocomplete>
        </VCol>
        <VCol>
          <VSelect v-model="semestre" :items="semestres" label="Semestre" />
        </VCol>
        <VCol cols="1" class="mr-2">
          <VBtn @click="note_moy_eleve">
            <VIcon size="28" icon="tabler-search" />
          </VBtn>
        </VCol>
      </VRow>
    </div>
  </VCard>
  <div v-if="allEleves" class="mx-auto w-75"
    style="width: 90% !important;  position: relative; overflow: auto  ;max-width: 400px ">
    <div style="max-height: 100px">
      <v-card class="mx-auto" max-width="400">
        <h5 v-if="allEleves" class="hoverList px-3 py-1" style="cursor: pointer;" v-for="(value, index) in allEleves"
          :key="index" @click.stop="getEleveByInfo" :data-value="value['value']">{{ value['title'] }}</h5>
      </v-card>
    </div>
  </div>
  <!-- Eleve  -->

  <!-- slider 1-->
  <v-card rounded="0" class="pa-4 mt-4">
    <v-window v-model="onboarding">
      <v-window-item :key="`card-1`">
        <VCard flat>
          <VTable v-if="loaded" class="text-no-wrap tableVue" style="width: 100%; background-color: white" fixed-header
            height="400px" width="100%">
            <thead class="text-uppercase">
              <tr>
                <th />
                <th v-for="(val, index) in table.header" :key="index" class="text-center" :colspan="val">
                  {{ val }}
                </th>
              </tr>
            </thead>
            <tbody v-if="table.body.length > 0">
              <tr v-for="(row, rowIndex) in table.body" :key="rowIndex">
                <td class="text-start font-weight-black">
                  {{ uniteLabel[rowIndex] }}
                </td>
                <td v-for="(val, index) in row" :key="index"
                  :class="(val == '-' ? ' noEvak ' : '') + ' text-center font-weight-black'">
                  {{ val }} <span v-if="val != '-'">
                    <VIcon :icon="uniteBase[rowIndex] <= val ? 'tabler-trending-up' : 'tabler-trending-down'"
                      :class="uniteBase[rowIndex] <= val ? 'hightColor' : 'lowColor'" />
                  </span>
                </td>
              </tr>
            </tbody>
            <tfoot v-else>
              <tr>
                <td colspan="8" class="text-center text-body-1">
                  Aucune donnée disponible, essayez de rechercher avec une période
                </td>
              </tr>
            </tfoot>
          </VTable>
          <div v-else class="pa-6 text-center">
            <VProgressCircular indeterminate />
          </div>
        </VCard>
      </v-window-item>
      <v-window-item :key="`card-2`">
        <VCard flat>
          <VRow v-if="loaded">
            <VCol cols="6" class="h-100 " style="border-right: 1px solid gray">
              <h4 class="text-start">
                Moyenne général d'élève par unité :
              </h4>
              <p class="w-75 mt-5 text-center mx-auto border-md rounded-lg pa-3">
                La moyenne de l'élève (sur les évaluations passées) par matières.
                Les évaluations pas encore passées ne sont pas prises en compte.

              </p>
              <div class="pt-2">
                <VueApexCharts height="400" type="radar" :series="series1" :options="chartOptions1" />
              </div>
            </VCol>
            <VCol cols="6" class="h-100">
              <h4 class="text-start">
                Moyenne d'élève par unité / évaluation :
              </h4>

              <p class="w-75 mt-5 text-center mx-auto border-md rounded-lg pa-3">
                La note de l'élève par matière et évaluation. Choisissez une évaluation sur le liste pour afficher les
                notes
              </p>
              <div style="width: 80%; margin: auto" class="py-3">
                <VSelect v-model="typeEval" :items="typeEvals" label="Evaluation" />
              </div>

              <div>
                <VueApexCharts id="chart" height="400" type="radar" :series="series2" :options="chartOptions2" />
              </div>
            </VCol>
          </VRow>
        </VCard>
      </v-window-item>
    </v-window>
  </v-card>
  <!--  -->

  <!-- chart table 1 -->

  <VCard class="mt-4 pa-6">
    <VRow v-if="loaded">
      <VCol cols="6" class="h-100" style="border-right: 1px solid gray">
        <h3 class="text-center">
          Absence par unité
        </h3>

        <div v-if="(absUnite + retardUnite) > 0">
          <VueApexCharts height="300" :options="chartOptionsLine1" :series="seriesLine1" />
        </div>
        <p v-else class="pa-10">

          Aucune absence (ou retard) n'est saisie durant cette période
        </p>
      </VCol>
      <VCol cols="6" class="h-100" style="border-right: 1px solid gray">
        <h3 class="text-center">
          Absence par mois
        </h3>
        <div v-if="(absMonth + retardMonth) > 0">
          <VueApexCharts height="300" :options="chartOptionsAbsMonth" :series="seriesAbsMonth" />
        </div>
        <p v-else class="pa-10">
          Aucune absence (ou retard) n'est saisie durant cette période
        </p>
      </VCol>
    </VRow>
  </VCard>
  <div v-if="loaded && eleve">
    <SectionDisciplineEleve :eleve="eleve" />
  </div>
</template>

<script setup>
import axiosIns from "@/plugins/axios"
import SectionDisciplineEleve from "@/views/analytics/analyse_note_eleve/section_discipline_eleve.vue"
import { onMounted, ref } from "vue"
import VueApexCharts from "vue3-apexcharts"
import { useRouter } from "vue-router"

// slider  
let length = ref(1)
let onboarding = ref(0)
// 
let eleveInfoSearch = ref(null)

let searchEleve = ref(null)
let identity = ref('')
let loaded = ref(false)
let filterLoaded = ref(false)

let sites = ref([])
let site = ref(null)

let cycles = ref([])
let cycle = ref(null)

//
let niveaux = ref([])
let niveau = ref(null)

let classes = ref([])
let classe = ref(null)

let eleves = ref([])
let eleve = ref(null)

let typeEvals = ref([])
let typeEval = ref(null)

let semestres = ref([])
let semestre = ref(null)

let openFilter = ref(false)

let table = ref({})

let chartOptions1 = ref(null)
let series1 = ref(null)

let chartOptions2 = ref(null)
let series2 = ref(null)

let chartOptionsLine1 = ref(null)
let seriesLine1 = ref(null)

let chartOptionsAbsMonth = ref(null)
let seriesAbsMonth = ref(null)

let uniteLabel = ref(null)

let eleveName = ref('')

let allEvalNote = ref([])

let loadInfo = ref(true)
let showAlert = ref(false)
let retardMonth = ref(0)
let absMonth = ref(0)
let retardUnite = ref(0)
let absUnite = ref(0)

let uniteBase = ref([])

const router = useRouter()

// fill in the filters
let getSite = async () => {
  axiosIns
    .get("/getSites")
    .then(res => {
      sites.value = res.data.sites
    })
    .catch(err => {
      console.log(err)
    })
}

let getCycle = async () => {
  axiosIns
    .get("/getCyclePro")
    .then(res => {
      cycles.value = res.data.cycles
      cycle.value = cycles.value[0].value

    })
    .catch(err => {
      console.log(err)
    })
}

// filter watch
watch(
  async () => cycle.value,
  async (first, second) => {
    if (first && second && first != second) {
      let link = "/filterNiveau?cycle=" + cycle.value
      await axiosIns
        .get(link)
        .then(res => {
          filterLoaded.value = false
          niveaux.value = res.data.niveaux
          niveau.value = niveaux.value[0].value
          filterLoaded.value = true
        })
        .catch(err => {
          console.log(err)
        })
    }
  },
)
watch(
  async () => niveau.value,
  async (first, second) => {
    if (first && second && first != second) {
      let link = "/filterClasseByNiveau?niveau=" + niveau.value
      await axiosIns
        .get(link)
        .then(res => {
          if (res.data.classes.length > 0) {
            classes.value = res.data.classes
            classe.value = res.data.classes[0].value
          } else {
            classes.value = []
            classe.value = null
            eleves.value = []
            eleve.value = null
          }
        })
        .catch(err => {
          console.log(err)
        })
    }
  },
)
watch(
  async () => classe.value,
  async (first, second) => {
    if (first && second && first != second) {
      let link = "/getElevesClasse?classe=" + classe.value
      await axiosIns
        .get(link)
        .then(res => {
          if (res.data.eleves.length > 0) {
            eleves.value = res.data.eleves
            eleve.value = res.data.eleves[0].value
          } else {
            eleves.value = []
            eleve.value = null

          }
        })
        .catch(err => {
          console.log(err)
        })
    }
  },
)
watch(
  async () => typeEval.value,
  async (first, second) => {
    if (first && second && first != second) {
      series2.value = [{
        "name": 'notes',
        'data': Object.values(allEvalNote.value).length > 0 ? Object.values(allEvalNote.value[typeEval.value]) : [],
      }]
    }
  },
)
// @change.stop="getElevesList"


// --------------
onMounted(() => {
  getSite()
  getCycle()
  note_moy_eleve()
})

let allEleves = ref([])
let selectedEleve = ref(null)
function getElevesList() {
  if (searchEleve.value.length > 0) {
    allEleves.value = null
    axiosIns
      .get("getEleveByInfo", {
        params: {
          info: searchEleve.value,
        },
      }).then((res) => {
        if (searchEleve.value == res.data.info) {
          allEleves.value = res.data.inscriptions
        }
        console.log(res.allEleves)
        // allEleves
      })
  }

}

watch(
  async () => searchEleve.value,
  async (first, second) => {
    if (first && second && first != second) {
      if (first.length < 1) {
        allEleves.value = null
      }
    }
  },
)

function getEleveByInfo(event) {
  eleveInfoSearch.value = event.target.getAttribute('data-value')
  console.log()
  if (eleveInfoSearch.value) {
    loadInfo.value = false
    eleve.value = eleveInfoSearch.value
    note_moy_eleve()
    loadInfo.value = true
  } else {
    console.log()
    showAlert.value = true
    setTimeout(() => {
      showAlert.value = false
    }, 1000)
  }
  allEleves.value = null

}
const authorised = ref(false)

async function note_moy_eleve() {
  chartOptionsLine1.value = []
  seriesLine1.value = []
  chartOptionsAbsMonth.value = []
  seriesAbsMonth.value = []
  await axiosIns
    .get("note_moy_eleve", {
      params: {
        eleve: eleve.value,
        semestre: semestre.value,
      },
    })
    .then(res => {
      if (res.data.authorised === false) {
        authorised.value = false
        router.push("/")
      }
      loaded.value = false
      if (semestres.value.length <= 0) {
        semestres.value = res.data.semestres
        semestre.value = semestres.value[0]
      }
      if (typeEvals.value.length <= 0) {

        typeEvals.value = res.data.evaluations
        typeEval.value = res.data.evaluations[0].value

      }

      uniteBase.value = res.data.uniteBase

      eleveName.value = res.data.eleveName
      table.value.header = res.data.tableHeader
      table.value.body = res.data.table
      uniteLabel.value = res.data.uniteLabel

      allEvalNote.value = res.data.evalNote
      identity.value = res.data.identity
      // ##############################################
      chartOptions1.value = {
        chart: {
          type: "radar",
          dropShadow: {
            enabled: true,
            blur: 1,
            left: 1,
            top: 1,
          },
        },

        stroke: {
          width: 2,
        },
        fill: {
          opacity: 0.1,
        },
        markers: {
          size: 0,
        },
        yaxis: {
          stepSize: 20,
        },
        xaxis: {
          categories: res.data.uniteLabel,
        },
      }
      series1.value = res.data.dataChart1

      // ##############################################

      chartOptions2.value = {
        chart: {
          type: "radar",
          dropShadow: {
            enabled: true,
            blur: 1,
            left: 1,
            top: 1,
          },
        },

        stroke: {
          width: 2,
        },
        fill: {
          opacity: 0.1,
        },
        markers: {
          size: 0,
        },
        yaxis: {
          stepSize: 20,
        },
        xaxis: {
          categories: res.data.uniteLabel,
        },
      }

      series2.value = [{
        "name": 'notes',
        'data': Object.values(allEvalNote.value).length > 0 ? Object.values(allEvalNote.value[typeEval.value]) : [],
      }]
      console.log(series2.value)

      // #######################
      chartOptionsLine1.value = {
        chart: {
          type: "bar",
          height: 350,
        },
        plotOptions: {
          bar: {
            horizontal: false,
            columnWidth: "55%",
            borderRadius: 5,
            borderRadiusApplication: "end",
          },
        },
        dataLabels: {
          enabled: false,
        },
        stroke: {
          show: true,
          width: 2,
          colors: ["transparent"],
        },
        xaxis: {
          categories: res.data.uniteLabel,
        },
        yaxis: {
          title: {
          },
        },
        fill: {
          opacity: 1,
        },
        tooltip: {
          enabled: true,

        },

      }
      seriesLine1.value = res.data.absenceRetard

      // #######################
      chartOptionsAbsMonth.value = {
        chart: {
          type: "bar",
          height: 350,
        },
        plotOptions: {
          bar: {
            horizontal: false,
            columnWidth: "55%",
            borderRadius: 5,
            borderRadiusApplication: "end",
          },
        },
        dataLabels: {
          enabled: false,
        },
        stroke: {
          show: true,
          width: 2,
          colors: ["transparent"],
        },
        xaxis: {
          categories: res.data.chartLabelsMonth,
        },
        fill: {
          opacity: 1,
        },
        tooltip: {
          enabled: true,

        },
      }
      seriesAbsMonth.value = res.data.chartDataMonth
      console.log('absMonth', seriesAbsMonth.value)
      absMonth.value = seriesAbsMonth.value[0].data.reduce((old, ele) => {
        return old + ele
      })
      retardMonth.value = seriesAbsMonth.value[1].data.reduce((old, ele) => {
        return old + ele
      })
      absUnite.value = seriesLine1.value[0].data.reduce((old, ele) => {
        return old + ele
      })
      retardUnite.value = seriesLine1.value[1].data.reduce((old, ele) => {
        return old + ele
      })
      console.log('absMonth', absMonth.value, retardMonth.value)
      loaded.value = true

    })
    .catch(err => {
      console.log(err)
    })
}

function next() {
  onboarding.value = onboarding.value + 1 > length.value
    ? 0
    : onboarding.value + 1
}

function prev() {
  onboarding.value = onboarding.value - 1 < 0
    ? length.value
    : onboarding.value - 1
}

// var chart = new ApexCharts(document.querySelector("#chart"), options);
// chart.render();

// // To programmatically export the chart with a custom file name
// chart.dataURI().then(function(uri) {
//   var link = document.createElement('a');
//   link.href = uri;
//   link.download = 'your_custom_image_name.png'; // Custom file name for the image
//   link.click();
// });

</script>

<style scoped>
.mainTitle {
  background-color: #8f87ee !important;
  color: white !important;
}

.table {
  background: transparent;
}

.noEvak {
  background: rgb(233, 233, 233);
}


.hoverList:hover {
  background-color: rgb(194, 191, 191);
}

.hightColor {
  color: green
}

.lowColor {
  color: red
}
</style>
