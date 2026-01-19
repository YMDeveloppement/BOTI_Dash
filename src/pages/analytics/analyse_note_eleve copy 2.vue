<template>
  <VCard class="mb-6">
    <h3 class="pa-3 text-start mainTitle">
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
            placeholder="Recherche par nom , matricule ou code massar" variant="solo" clearable>
          </v-text-field>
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
          <VSelect v-model="promo" :items="promotions" label="Promotion" />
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
          <v-autocomplete clearable v-model="eleve" :items="eleves" label="Eleve"
            :menu-props="{ nudgeTop: 110, maxHeight: '200px' }" dense></v-autocomplete>
        </VCol>
        <VCol>
          <VSelect v-model="semestre" :items="semestres" clearable label="Semestre" />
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
      <VCol cols="6" class="d-flex gap-4 align-center">
        <div class="img" v-if="identity.img != null && (identity.img != '/p/afwaj/assets/icons/no-user-woman.svg')">
          <v-avatar size="xx-large">
            <img alt="eleve" style="width: 100px;height:100px; border-radius: 50%; object-fit: cover;"
              :src="identity.img"></img>
          </v-avatar>
        </div>
        <div v-else>
          <v-avatar>
            <v-icon size="100" icon="tabler-user-circle">
            </v-icon>
          </v-avatar>
        </div>
        <div class="dataEleve">
          <h4></h4>
          <h4 class="text-caption">Nom : <a :href="fiche_eleve" target="_blank">{{ eleveName }}</a></h4>
          <h4 class="text-caption">Classe : {{ identity.classeLabel }}</h4>
          <h4 class="text-caption">Massar : {{ identity.massar }}</h4>
        </div>
      </VCol>
      <VCol cols="4"></VCol>
      <VCol cols="2">
        <!-- <VBtn @click="openIframe">Suivi discipline</VBtn> -->
        <PopUpDiscipline :linkFiche="fiche_discipline"></PopUpDiscipline>
      </VCol>
      <v-alert v-if="showAlert" text="Eleve est introuvable" type="error"></v-alert>
    </VRow>
  </VCard>

  <!--  -->
  <!--  -->
  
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
        <tr :style="[row['matiere'].length > 0 ? 'display:none' : '']"
          :data-matrs="row['matiere'].length > 0 ? convertAlias(row['target']) : ''"
          v-for="(row, rowIndex) in table.body" :key="rowIndex">
          <td class="text-start font-weight-black">
            <div>
              <span class="text-h6 font-weight-black">
                <button @click.capture="hideRows" class="chevronBtn" data-show="hidden"
                  :data-value="row['unite'].length > 0 ? convertAlias(row['unite']) : ''">
                  <VIcon v-show="row['unite'].length > 0" icon="tabler-chevron-right"></VIcon>{{ row['unite'] }}
                </button>
                <button @click.capture="hideRows" class="chevronBtn d-none" data-show="show"
                  :data-value="row['unite'].length > 0 ? convertAlias(row['unite']) : ''">
                  <VIcon v-show="row['unite'].length > 0" icon="tabler-chevron-down"></VIcon>{{ row['unite'] }}
                </button>
              </span>
              <span class="ml-5"> {{ row['matiere'] }} </span>
            </div>
          </td>

          <td v-for="(val, index) in row.evals" :key="index"
            :class="(val == '-' ? ' noEvak ' : '') + ' text-center font-weight-black'">
            <span> {{ val > 0 ? val : '-' }} </span>
            <span v-if="val != '-' && val > 0">
              <VIcon v-if="index > 0 && index != row.length - 1"
                :icon="row[index] >= row[index - 1] ? 'tabler-trending-up' : 'tabler-trending-down'"
                :class="row[index] >= row[index - 1] ? 'hightColor' : 'lowColor'" />
            </span>
          </td>

          <td>
            <v-chip color="primary">
              {{ row.moyElv }}
            </v-chip>
          </td>

          <td class="text-center font-weight-black">
            <small><sub class="colorMin text-subtitle-2 pt-2">{{ row.scores.min }}</sub></small>
            <span class="mx-3 text-subtitle-1 font-weight-black">{{ row.scores.moy }}</span>
            <small><sub class="colorMax text-subtitle-2 pt-2">{{ row.scores.max }}</sub></small>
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
  <!-- coding  -->
  <VCard class="pa-4 mt-4">
    <VRow v-if="loaded">
      <VCol cols="12" class="h-100" style="border-right: 1px solid gray">
        <VContainer class="d-flex justify-space-between">
          <h4>
            Moyenne générale de l'élève par discipline :
          </h4>
          <VTooltip width="400px" location="start" text="La moyenne de l'élève (sur les évaluations passées) par matières.
            Les évaluations pas encore passées ne sont pas prises en compte.">
            <template #activator="{ props }">
              <VIcon v-bind="props" size="28" icon="tabler-help">
              </VIcon>
            </template>
          </VTooltip>
        </VContainer>
        <div class="pt-2" v-if="loaded && seriesDiscipline && hasDisciplineUnite">
          <VueApexCharts height="400" type="radar" :series="seriesDiscipline" :options="chartOptionsDiscipline" />
        </div>
        <div v-else>
          <div class="d-flex align-center justify-center">
            <ImgEmpty style="height: 100px;"></ImgEmpty>
          </div>
          <div class="d-flex align-center justify-center">
            <h5>Merci d'affecter la discipline des unités pour avoir les moyennes </h5>
          </div>
        </div>
      </VCol>
    </VRow>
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
        <div v-if="loaded && rendeRadar">
          <ChartRadarCC v-if="rendeRadar" :dataChart="series2" :labelsChart="chartOptions2" />
        </div>
      </VCol>
    </VRow>
  </VCard>
  <!-- chart table 1 -->
  <VCard class="mt-4 pa-6">
    <VRow v-if="loaded">
      <VCol cols="6" class="h-100" style="border-right: 1px solid gray">
        <h3 class="text-center">
          Absence par matière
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
  <div v-if="loaded">
    <SectionDisciplineEleve :eleve="eleve" />
  </div>
  <div>
    <AppreciationCompo :inscription="currentElv" :semester="semestre" :appreciations="appreciations" :mention="mention"
      :mentions="mentions" :global_apprc="global_apprc" :notes="uniteMoys" :noteClasse="classeMoy.moys"
      :unites="uniteLabelKey" :moyGeneral="moyGeneral" :moyenGeneralSP="moyenGeneralSP" :promo="promotion">
    </AppreciationCompo>
  </div>
  <div>
    <CategorisationEleve :eleve="currentElv" :eleveName="eleveName" />

  </div>

  <div>
    <CompetenceEleve :showAddAction="showAddAction" :eleve="currentElv" />
  </div>
  <!--  -->
  <div>
    <TacheEleve :showAddAction="showAddAction" :eleve="currentElv" :eleveName="eleveName" />
  </div>
</template>

<script setup>
import axiosIns from "@/plugins/axios"
import AppreciationCompo from "@/views/analytics/analyse_note_eleve/appreciationCompo.vue"
import SectionDisciplineEleve from "@/views/analytics/analyse_note_eleve/section_discipline_eleve.vue"
import CategorisationEleve from "@/views/analytics/analyse_note_eleve/categorisation_eleve.vue"
import CompetenceEleve from "@/views/analytics/analyse_note_eleve/competence_eleve.vue"
import PopUpDiscipline from "@/views/analytics/analyse_note_eleve/popUpDiscipline.vue"
import TacheEleve from "@/views/analytics/analyse_note_eleve/tache_eleve.vue"
import ChartRadarCC from "@/views/analytics/analyse_note_eleve/chartRadarCC.vue"
import { onMounted, ref, watch } from "vue"
import VueApexCharts from "vue3-apexcharts"
import { useRouter } from "vue-router"
import ImgEmpty from "@/pages/components/ImgEmpty.vue"

// slider  
let length = ref(1)
let onboarding = ref(0)
// 

let fiche_discipline = ref()

let eleveInfoSearch = ref(null)
let fiche_eleve = ref("#")

let searchEleve = ref(null)
let identity = ref('')
let loaded = ref(false)
let filterLoaded = ref(false)

let sites = ref([])
let site = ref(null)

let cycles = ref([])
let cycle = ref(null)

let mentions = ref([])
let mention = ref(null)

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

let openFilter = ref(true)

let table = ref({})

let chartOptions1 = ref(null)
let series1 = ref(null)

let chartOptions2 = ref(null)
let series2 = ref([])

let chartOptionsLine1 = ref(null)
let seriesLine1 = ref(null)

let chartOptionsAbsMonth = ref(null)
let seriesAbsMonth = ref(null)

let uniteLabel = ref(null)
let uniteLabelKey = ref(null)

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
let moyenGeneralSP = ref(null)
let minMaxClasse = ref(null)

let seriesDiscipline = ref([])
let chartOptionsDiscipline = ref({})

let hasDisciplineUnite = ref(false)

const router = useRouter()

const currentElv = ref(null)
let promotions = ref([])
let promo = ref([])
const promotion = ref(null)

let getPromotions = async () => {
  axiosIns
    .get("/getPromotions")
    .then(res => {
      promotions.value = res.data.promotions
      promo.value = res.data.promo_actuelle
    })
    .catch(err => {
      console.log(err)
    })
}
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
function debounce(func, delay) {
  let timer;
  return function (...args) {
    clearTimeout(timer);
    timer = setTimeout(() => {
      func.apply(this, args);
    }, delay)
  };
}
// filter watch
watch(
  async () => promo.value,
  (first, second) => {
    getClassesNiveau()
  },
)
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
async function getClassesNiveau() {
  let link = "/filterClasseByNiveau?niveau=" + niveau.value
  if (promo.value) {
    link = "/filterClasseByNiveau?niveau=" + niveau.value + '&promotion=' + promo.value
  }
  classes.value = []
  classe.value = null
  eleves.value = []
  eleve.value = null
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
watch(
  async () => niveau.value,
  (first, second) => {
    if (first && second && first != second) {
      getClassesNiveau()

    }
  },
)
watch(
  async () => classe.value,
  async (first, second) => {
    if (first && second && first != second) {
      let link = "/getElevesClasse?classe=" + classe.value
      if (promo.value) {
        link = "/getElevesClasse?classe=" + classe.value + '&promotion=' + promo.value
      }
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
    if (first != second) {
      rendeRadar.value = false
      getEvalClasse()
      rendeRadar.value = true
    }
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
  getPromotions()
  getCycle()
  note_moy_eleve()
})

let allEleves = ref(null)

// function getElevesList() {
// console.log(searchEleve.value)

function openIframe() {

}


// }
const getElevesList = debounce(function () {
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

        // allEleves
      })
  }
}, 500);
function getEleveByInfo(event) {
  eleveInfoSearch.value = event.target.getAttribute('data-value')
  searchEleve.value = event.target.innerHTML
  if (eleveInfoSearch.value) {
    // loadInfo.value = false
    eleve.value = eleveInfoSearch.value
    note_moy_eleve()
    // loadInfo.value = true
  } else {
    showAlert.value = true
    setTimeout(() => {
      showAlert.value = false
    }, 1000)
  }
  allEleves.value = null

}
const authorised = ref(false)

let dataMatiere = ref({})
let uniteMoys = ref([])

function getEvalClasse() {
  axiosIns
    .get("getClasseCC", {
      params: {
        eleve: eleve.value,
        semestre: semestre.value,
        evaluation: typeEval.value,
      },
    })
    .then(res => {
      series2.value = [
        {
          "name": 'Moyenne classe',
          'data': Object.values(res.data.moyennes).length > 0 ? Object.values(res.data.moyennes).map((ele) => { return isNaN(ele) ? 0 : parseFloat(ele) }) : [],
        }
        ,
        {
          "name": 'Moyenne élève',
          'data': Object.values(allEvalNote.value).length > 0 ? Object.values(allEvalNote.value[typeEval.value]).map((ele) => { return isNaN(ele) ? 0 : ele }) : [],
        }
      ]

    })
}
let showAddAction = ref(false)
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
        semestre.value = res.data.semestreActuall
        console.log(semestre.value, res.data.semestreActuall)
      }

      if (typeEvals.value.length <= 0) {

        typeEvals.value = res.data.evaluations
        typeEval.value = res.data.evaluations[0].value

      }

      mentions.value = res.data.mentions
      mention.value = res.data.mention

      fiche_discipline.value = res.data.fiche_discipline
      fiche_eleve.value = res.data.fiche_eleve
      uniteBase.value = res.data.uniteBase

      eleveName.value = res.data.eleveName
      table.value.header = res.data.tableHeader
      table.value.body = res.data.table
      uniteLabel.value = res.data.uniteLabel
      uniteLabelKey.value = res.data.uniteLabelKey
      uniteMoys.value = res.data.uniteMoys

      if (semestre.value != null && Object.values(res.data.uniteMoys).length > 0) {
        showAddAction.value = true
      } else {
        showAddAction.value = false

      }
      console.log('showAddAction', showAddAction.value)
      allEvalNote.value = res.data.evalNote
      identity.value = res.data.identity
      currentElv.value = res.data.infoIns.inscriptionID
      moyGeneral.value = res.data.moyGeneral
      moyenGeneralSP.value = res.data.moyenGeneralSP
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
      chartOptionsDiscipline.value = {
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
          categories: res.data.unite_discipline_chart.labels,
        },
      }

      series1.value = []
      series1.value = res.data.dataChart1

      seriesDiscipline.value = []
      seriesDiscipline.value = res.data.unite_discipline_chart.series

      if (seriesDiscipline.value.length > 0) {
        if (seriesDiscipline.value[0].data.length > 0) {
          hasDisciplineUnite.value = true
        } else {
          hasDisciplineUnite.value = false
        }
      }
      classeMoy.value = {
        'moys': {},
        'all': res.data.maxMinMoyUnite
      }
      console.log('classeMoy', classeMoy.value)

      for (let [key, value] of Object.entries(res.data.uniteLabelKey)) {
        classeMoy.value.moys[key] = res.data.maxMinMoyUnite[key].moy
      }
      // classeMoy.value = {
      //   'moys': Object.values(res.data.maxMinMoyUnite).map((ele) => {
      //     return ele['moy']
      //   }),
      //   'all': res.data.maxMinMoyUnite
      // }
      console.log('classeMoy', classeMoy.value)
      appreciations.value = res.data.appreciations
      global_apprc.value = res.data.global_apprc

      // ##############################################

      chartOptions2.value = res.data.uniteLabel
      getEvalClasse()

      // series2.value = [{
      //   "name": 'notes classe',
      //   'data': Object.values(allEvalNote.value).length > 0 ? Object.values(allEvalNote.value[typeEval.value]).map((ele) => { return isNaN(ele) ? 0 : ele }) : [],
      // }]
      // series2.value = [{
      //   "name": 'notes élève',
      //   'data': Object.values(allEvalNote.value).length > 0 ? Object.values(allEvalNote.value[typeEval.value]).map((ele) => { return isNaN(ele) ? 0 : ele }) : [],
      // }]>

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

      loaded.value = true
    }).catch(err => {
      console.log(err)
    }).finally(() => {
      loaded.value = true
    })
}


function convertAlias(label) {
  if (label) {
    let alias = label.toLowerCase();
    alias = label.replace(/ /g, '+')
    return alias

  }
  return label
}
function hideRows(event) {
  let curTarget = event.currentTarget.dataset.value
  // let btn = event.currentTarget.dataset.show 
  // let btnDown = document.querySelector(`button[data-show="show"]`)
  // let btnLeft = document.querySelector(`button[data-show="hidden"]`)
  // console.log(btn)
  // if( btn == 'hidden'){
  //   console.log('hidden')
  //   btnDown.style.display= 'contents'
  //   btnLeft.style.display= 'none'
  // }else if(btn == 'show'){
  //   console.log('show')
  //   btnDown.style.display= 'none'
  //   btnLeft.style.display= 'contents'
  // }
  // console.log(event.currentTarget)
  let targetRows = document.querySelectorAll(`tr[data-matrs="${curTarget}"]`);
  targetRows.forEach(tr => {
    if (tr.style.display != 'none') {
      tr.style.display = 'none'
    } else {
      tr.style.display = 'table-row'
    }
    // console.log(tr); // This logs each <tr> that matches
  });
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

.tdbg {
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

.chevronBtn {
  border: none;
  outline: none;
}
</style>
