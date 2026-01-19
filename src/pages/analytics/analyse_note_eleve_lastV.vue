<template>
  <VCard class="mb-6">
    <h3 class="pa-3 text-sr=tart mainTitle">
      Analyse des notes élèves
    </h3>
  </VCard>
  <VRow v-if="!openFilter" style=" margin:0px ;background: white; border-radius: 8px;">
    <VCol class="ma-0" cols="10" style="overflow: visible;  position: relative; z-index: 10000 !important">
      <div class="d-flex gap-2  ">

        <VSelect variant="solo" v-model="semestre" :items="semestres" placeholder="Semestre"
          style="position: relative; z-index: 10000 ; max-width:400px" />
        <div style="display: flex; flex-direction: column ;width: 400px ">
          <v-text-field @keyup="getElevesList" @click.stop="" v-model="searchEleve"
            placeholder="Recherche par nom , matricule ou code massar" variant="solo" clearable></v-text-field>
          <div v-if="allEleves && allEleves.length > 0" class="position-relative" style="z-index: 10000">
            <div class="mx-auto w-75 blockAllEleves ">
              <div style="max-height: 300px">
                <VCard class="mx-auto pa-4 " max-width="400px">
                  <h5 class="hoverList px-3 py-1" style="cursor: pointer;" v-for="(value, index) in allEleves"
                    :key="index" @click.stop="getEleveByInfo" :data-value="value['value']">{{ value['title'] }}</h5>
                </VCard>
              </div>
            </div>
          </div>
        </div>

      </div>

    </VCol>
    <VCol cols="2" class="d-flex ma-0 justify-end">
      <button @click.stop="() => (openFilter = !openFilter)">
        <VIcon size="xx-large" :icon="openFilter ? 'tabler-x' : 'tabler-caret-down'" />
      </button>
    </VCol>
  </VRow>

  <VCard class="mt-0">
    <div v-if="openFilter" class="pa-2">
      <div class="d-flex justify-end ">
        <button @click.stop="() => (openFilter = !openFilter)">
          <VIcon size="xx-large" :icon="openFilter ? 'tabler-x' : 'tabler-caret-down'" />
        </button>
      </div>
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

  <VCard class="mt-9">
    <VRow class="py-2 px-4  align-center">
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

      <v-alert v-if="showAlert" text="Eleve est introuvable" type="error"></v-alert>
    </VRow>
  </VCard>

  <!--  -->
  <VCard class="pa-4 mt-6">
    <VRow class="mb-3">
      <VCol cols="11"></VCol>
      <VCol cols="1" class="text-end">
        <VTooltip width="400px" location="start"
          text="Ce tableau récapitule les notes de l'élève pour toutes les matières et évaluations pour pouvoir analyser son évolution d\'un controle à autre">
          <template #activator="{ props }">
            <VIcon v-bind="props" size="28" icon="tabler-help">
            </VIcon>
          </template>
        </VTooltip>
      </VCol>
    </VRow>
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

            <v-chip v-if="index == row.length - 1" color="primary">
              {{ val }}
            </v-chip>
            <span v-else> {{ val }} </span>

            <span v-if="val != '-'">
              <VIcon v-if="index > 0 && index != row.length - 1"
                :icon="row[index] >= row[index - 1] ? 'tabler-trending-up' : 'tabler-trending-down'"
                :class="row[index] >= row[index - 1] ? 'hightColor' : 'lowColor'" />
            </span>
          </td>
          <td class="text-center font-weight-black">
            <small><sub class="colorMin text-subtitle-2 pt-2">{{ classeMoy.all[rowIndex].min }}</sub></small>
            <span class="mx-3 text-subtitle-1 font-weight-black">{{ classeMoy.all[rowIndex].moy }}</span>
            <small><sub class="colorMax text-subtitle-2 pt-2">{{ classeMoy.all[rowIndex].max }}</sub></small>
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
  <!--  -->
  <VCard class="pa-4 mt-4">
    <VRow v-if="loaded">
      <VCol cols="6" class="h-100" style="border-right: 1px solid gray">
        <VContainer class="d-flex justify-space-between">
          <h4>
            Moyenne générale de l'élève par unité : 
          </h4>
          <VTooltip width="400px" location="start" text="La moyenne de l'élève (sur les évaluations passées) par matières.
            Les évaluations pas encore passées ne sont pas prises en compte.">
            <template #activator="{ props }">
              <VIcon v-bind="props" size="28" icon="tabler-help">
              </VIcon>
            </template>
          </VTooltip>
        </VContainer>

        <div class="pt-2">
          <VueApexCharts v-if="loaded" height="400" type="radar" :series="series1" :options="chartOptions1" />
        </div>
      </VCol>
      <VCol cols="6" class="h-100">
        <VContainer class="d-flex justify-space-between">
          <h4>
            Moyenne d'élève par unité / évaluation :
          </h4>
          <VTooltip width="400px" location="start" text="La note de l'élève par matière et évaluation. Choisissez une évaluation sur le liste pour afficher les
          notes">
            <template #activator="{ props }">
              <VIcon v-bind="props" size="28" icon="tabler-help">
              </VIcon>
            </template>
          </VTooltip>
        </VContainer>
        <div style="width: 80%; margin: auto" class="py-3">
          <VSelect v-model="typeEval" :items="typeEvals" label="Evaluation" />
        </div>
        <div v-if="rendeRadar">
          <ChartRadarCC v-if="rendeRadar" :dataChart="series2" :labelsChart="chartOptions2" />
        </div>
      </VCol>
    </VRow>
  </VCard>
  <VCard class="mt-4 pa-6">
    <VRow>
      <VCol cols="6" sm="12">
        <h4>
          <!-- waiting -->
          Moyenne générale de l'élève par matiére : 
        </h4>
        <VTable v-if="loaded" class="text-no-wrap mt-10  tableVue" style="width: 100%; background-color: white" fixed-header
          height="400px" width="100%">
          <thead class="text-uppercase">
            <tr>
              <th v-for="(val, index) in [ 'Matiére' , 'CC1' , 'CC3' , 'CC3' , 'CC4' , 'Moy Eleve' , 'Moy Classe' , 'Min' , 'Max']" :key="index" class="text-center" :colspan="val">
                {{ val }}
              </th>
            </tr>

          </thead>
          <tbody v-if="true" class="text-center">
            <tr v-for="val in dataMatiere" >
              <td :colspan="val['is_unite'] == true ? 9 : 1" :class="val['is_unite'] == true ? 'tdbg': ''">{{ val[0] }}</td>
              <td v-if="!val['is_unite']">{{ val['1_0'] }}</td>
              <td v-if="!val['is_unite']">{{ val['1_1'] }}</td>
              <td v-if="!val['is_unite']">{{ val['1_2'] }}</td>
              <td v-if="!val['is_unite']">{{ val['1_3'] }}</td>
              <td v-if="!val['is_unite']">{{ val[1] }}</td>
              <td v-if="!val['is_unite']">{{ val['moy'] }}</td>
              <td v-if="!val['is_unite']">{{ val['max'] }}</td>
              <td v-if="!val['is_unite']">{{ val['min'] }}</td>
            </tr>
            <!-- <tr v-for="val in dataMatiere" v-if="Object.values(val).length > 1">
              <td>{{ val[0] }}</td>
              <td v-for="(item , index) in val"  v-if="index != 0">{{ item }}</td>              
            </tr> -->
          </tbody>
          <!-- <tfoot v-else>
            <tr>
              <td colspan="8" class="text-center text-body-1">
                Aucune donnée disponible, essayez de rechercher avec une période
              </td>
            </tr>
          </tfoot> -->
        </VTable>
      </VCol>
    </VRow>
  </VCard>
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
  <div>
    <AppreciationCompo :inscription="currentElv" :semester="semestre" :appreciations="appreciations"
      :global_apprc="global_apprc" :notes="table.body" :noteClasse="classeMoy.moys" :unites="uniteLabel"
      :moyGeneral="moyGeneral" :promo="promotion"></AppreciationCompo>
  </div>
</template>

<script setup>
import axiosIns from "@/plugins/axios"
import AppreciationCompo from "@/views/analytics/analyse_note_eleve/appreciationCompo.vue"
import SectionDisciplineEleve from "@/views/analytics/analyse_note_eleve/section_discipline_eleve.vue"
import ChartRadarCC from "@/views/analytics/analyse_note_eleve/chartRadarCC.vue"
import { onMounted, ref, watch } from "vue"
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

let classeMoy = ref([])
let appreciations = ref([])
let global_apprc = ref(null)

let moyGeneral = ref(null)
let minMaxClasse = ref(null)

const router = useRouter()

const currentElv = ref(null)
const promotion = ref(null)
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

let rendeRadar = ref(false)

watch(
  typeEval,
  (first, second) => {
    rendeRadar.value = false
    series2.value = []
    series2.value = [{
      "name": 'notes',
      'data': Object.values(allEvalNote.value).length > 0 ? Object.values(allEvalNote.value[typeEval.value]) : [],
    }]
    rendeRadar.value = true
  },
)
// searche eleve watch
watch(searchEleve, (newVal, oldVal) => {
  loadInfo.value = false

  if (newVal == null) {
    allEleves.value = []
    loadInfo.value = true
  }
})

// --------------
onMounted(() => {
  getSite()
  getCycle()
  note_moy_eleve()
})

let allEleves = ref(null)

function getElevesList() {
  if (searchEleve.value.length > 0) {
    allEleves.value = null
    axiosIns
      .get("getEleveByInfo", {
        params: {
          info: searchEleve.value,
        },
      }).then((res) => {
        loadInfo.value = false

        if (searchEleve.value == res.data.info) {
          allEleves.value = res.data.inscriptions
        }
        loadInfo.value = true

        console.log(res.allEleves)
        // allEleves
      })
  }

}

function getEleveByInfo(event) {
  eleveInfoSearch.value = event.target.getAttribute('data-value')
  searchEleve.value = event.target.innerHTML
  if (eleveInfoSearch.value) {
    // loadInfo.value = false
    eleve.value = eleveInfoSearch.value
    note_moy_eleve()
    // loadInfo.value = true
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

let dataMatiere = ref({})

async function note_moy_eleve() {
  loaded.value = false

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
      currentElv.value = res.data.infoIns.inscriptionID
      moyGeneral.value = res.data.moyGeneral
      promotion.value = res.data.promotion
      // cycle.value = res.data.infoIns.cycle
      // niveau.value = res.data.infoIns.niveau
      // classe.value = res.data.infoIns.classe
      // eleve.value = res.data.infoIns.eleve
      // ##############################################
      // let dataMtr = res.data

      // dataMatiere.value.labels = Object.values(res.data.moyMatiere.unites).map((ele) => {
      //   return [ele.label].concat(Object.values(ele.matieres))
      // })
      
      dataMatiere.value = res.data.moyMatiere
      
      console.log(dataMatiere.value)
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
        colors: ['#FF4560', '#008af3'],

        markers: {
          size: 5,
          hover: {
            size: 10
          },
        },
        yaxis: {
          stepSize: 20,
        },
        xaxis: {
          categories: res.data.uniteLabel,
        },
      }
      
      series1.value = []

      series1.value = res.data.dataChart1
      // console.log('moy' , )

      classeMoy.value = {
        'moys': Object.values(res.data.maxMinMoyUnite).map((ele) => {
          return ele['moy']
        }),
        'all': res.data.maxMinMoyUnite
      }

      appreciations.value = res.data.appreciations
      global_apprc.value = res.data.global_apprc

      // ##############################################

      chartOptions2.value = res.data.uniteLabel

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
    }).finally(() => {
      loaded.value = true
    })


}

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

.colorMax {
  color: #2dcb73;
}

.colorMin {
  color: #ff6c6c;
}
.tdbg{
  background-color: #e3e3e359 !important;
}
.blockAllEleves {
  width: 100% !important;
  position: absolute;
  top: 0;
  left: 50%;
  transform: translate(-50%);
  z-index: 10000 !important;
  overflow: auto;
  max-width: 400px
}
</style>
