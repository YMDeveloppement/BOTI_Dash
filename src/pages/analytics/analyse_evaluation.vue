<script setup>
import axiosIns from "@/plugins/axios"
import { ref } from "vue"
import { useRouter } from "vue-router"

const router = useRouter()
let loaded = ref(false)
const authorised = ref(false)
let siteLoaded = ref(false)

let loadedT1 = ref(false)
let loadedT2 = ref(false)
let loadedT3 = ref(false)

// variable filter
let sites = ref([])
let site = ref(null)
let site_ens = ref(null)

let evaluations = ref([])
let evaluation = ref(null)

let semestres = ref([])
let semestreT3 = ref(null)
let semestre = ref(null)

let table1 = ref({})

let cycles_eval = ref([])
let cycle_eval = ref(null)

let cycles = ref([])
let cycle = ref(null)
let niveaux = ref([])
let niveauxP1 = ref([])
let niveau = ref(null)
let niveauP1 = ref(null)

let classes = ref([])
let classe = ref(null)

let table2 = ref({})
let table3 = ref({})

let colspans = ref([])
let helpsText = ref([])
let classeNoteShow = ref(null)
// #################### staring ####################
onMounted(async () => {
  getSite()
  getCycle()
  getClasseEvaluation()
  getUniteEvaluation()
  getEnsEvaluation()
  loaded.value = true
})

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
let getCycle = async () => {
  axiosIns
    .get("/getCyclePro")
    .then(res => {
      cycles.value = res.data.cycles
      cycles_eval.value = res.data.cycles
      setTimeout(() => {
        cycle_eval.value = res.data.cycles[0].value
      }, 500)

    })
    .catch(err => {
      console.log(err)
    })
}

// #################### searching ####################
async function getClasseEvaluation() {
  loadedT1.value = false

  axiosIns
    .get("/analyseEvaluation", {
      params: {
        site: site.value,
        evauationType: evaluation.value,
        semestre: semestre.value,
        cycle: cycle_eval.value,
        niveau: niveauP1.value,

      },
    })
    .then(res => {

      if (res.data.authorised === false) {
        authorised.value = false
        router.push("/")
      }

      // cycles_eval.value = res.data.cycles

      // if (!cycles_eval.value) {
      // }
      colspans.value = res.data.colspans
      classeNoteShow.value = res.data.classeNoteShow ? Object.values(res.data.classeNoteShow) : []

      console.log(classeNoteShow.value)
      if (semestres.value && semestres.value.length == 0) {
        semestres.value = res.data.semestres
      }
      evaluations.value = res.data.evaluations
      if (!semestre.value) {
        semestre.value = res.data.semestreActive
        semestreT3.value = res.data.semestreActive
      }
      table1.value.headers = res.data.headers
      table1.value.body = res.data.body
      helpsText.value = res.data.helpsText

      authorised.value = true

      // loaded.value = true
    })
    .catch(err => {
      console.log(err)
    }).finally(() => {
      loadedT1.value = true

    })
}

function getT1() {
  getClasseEvaluation()
  getUniteEvaluation()
}

async function getEnsEvaluation() {
  loadedT2.value = false
  axiosIns
    .get("/enseignantsEvaluation", {
      params: {
        site: site_ens.value,
        cycle: cycle.value,
        niveau: niveau.value,
        classe: classe.value,
        semestre: semestreT3.value,
      },
    })
    .then(res => {
      if (res.data.authorised === false) {
        authorised.value = false
        router.push("/")
      }
      table2.value.headers = res.data.headers
      table2.value.body = res.data.enseignants

      authorised.value = true
    })
    .catch(err => {
      console.log(err)
    }).finally(() => {
      loadedT2.value = true

    })
}
async function getUniteEvaluation() {
  loadedT3.value = false
  axiosIns
    .get("/uniteEvaluation", {
      params: {
        site: site.value,
        evauationType: evaluation.value,
        semestre: semestre.value,
        cycle: cycle_eval.value,
        niveau: niveauP1.value,
      },
    })
    .then(res => {
      if (res.data.authorised === false) {
        authorised.value = false
        router.push("/")
      }

      table3.value.headers = res.data.headers
      table3.value.body = res.data.body

      authorised.value = true
    })
    .catch(err => {
      console.log(err)
    }).finally(() => {
      loadedT3.value = true

    })
}

watch(
  async () => cycle_eval.value,
  async (first, second) => {
    niveauP1.value = null
    if (first && second && first != second) {
      console.log('niveauxP1', cycle_eval.value)
      let link = "/filterNiveau?cycle=" + cycle_eval.value
      await axiosIns
        .get(link)
        .then(res => {
          niveauxP1.value = res.data.niveaux
          // niveauP1.value = niveaux.value[0].value
          // niveauP1.value = niveauxP1.value && niveauxP1.value.length > 0 ? niveaux.value[0] : null
        })
        .catch(err => {
          console.log(err)
        })
    }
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
          niveaux.value = res.data.niveaux
          niveau.value = niveaux.value && niveaux.value.length > 0 ? niveaux.value[0].value : null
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
      classe.value = null
      let link = "/filterClasseByNiveau?niveau=" + niveau.value
      await axiosIns
        .get(link)
        .then(res => {
          classes.value = res.data.classes

          classe.value = res.data.classes[0].value
        })
        .catch(err => {
          console.log(err)
        })
    }
  },
)
</script>

<template>
  <div>
    <!-- filters 1 -->
    <!-- ################################ Part Classes ################################################################################################################# -->
    <VCard class="pa-6">
      <!-- title -->

      <VRow>
        <VCol cols="12">
          <h2 class="text-h5">
            Analyse des évaluations
          </h2>
        </VCol>
      </VRow>
      <VRow class="mt-3" justify="end">
        <VCol v-if="siteLoaded && sites.length > 1" cols="3">
          <VSelect v-model="site" clearable :items="sites" label="Sites" />
        </VCol>
        <VCol cols="3">
          <VSelect v-if="loaded" v-model="cycle_eval" :items="cycles_eval" label="Cycle" />
        </VCol>
        <VCol cols="3">
          <VSelect v-if="loaded" v-model="niveauP1" clearable :items="niveauxP1" label="Niveau" />
        </VCol>
        <VCol cols="3">
          <VSelect v-if="loaded" v-model="evaluation" clearable :items="evaluations" label="Evaluation" />
        </VCol>
        <VCol cols="3">
          <VSelect v-if="loaded" v-model="semestre" :items="semestres" label="Semestre" />
        </VCol>
        <VCol cols="1">
          <VBtn @click="getT1">
            <VIcon size="28" icon="tabler-search" />
          </VBtn>
        </VCol>
      </VRow>
    </VCard>
    <!-- T1 -->
    <VRow>
      <VCol cols="12">
        <VCard class="pa-4 mt-5">
          <h2 class="text-h6 text-center">
            Complétude des notes
          </h2>
        </VCard>
      </VCol>
    </VRow>
    <VRow class="mt-5">
      <VCol cols="12">
        <VCard>
          <VTable v-if="loadedT1" class="text-no-wrap tableVue" style="width: 100%; background-color: white"
            fixed-header height="700px" width="100%">
            <thead class="text-uppercase" style="background-color: white !important ; ">
              <tr style="background-color: white !important">
                <th v-for="(val, index) in table1.headers" :key="index" class="text-center ">
                  <div class="d-flex justify-center align-center ">
                    <span class="pr-2">{{ val }}</span>
                    <VTooltip v-if="index > 0" location="start" :text="helpsText[index - 1]">
                      <template v-slot:activator="{ props }">
                        <span v-bind="props">

                          <svg width="28px" height="28px" viewBox="0 0 24 24" fill="none"
                            xmlns="http://www.w3.org/2000/svg">
                            <g id="SVGRepo_bgCarrier" stroke-width="0"></g>
                            <g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g>
                            <g id="SVGRepo_iconCarrier">
                              <path fill-rule="evenodd" clip-rule="evenodd"
                                d="M12 19.5C16.1421 19.5 19.5 16.1421 19.5 12C19.5 7.85786 16.1421 4.5 12 4.5C7.85786 4.5 4.5 7.85786 4.5 12C4.5 16.1421 7.85786 19.5 12 19.5ZM12 21C16.9706 21 21 16.9706 21 12C21 7.02944 16.9706 3 12 3C7.02944 3 3 7.02944 3 12C3 16.9706 7.02944 21 12 21ZM12.75 15V16.5H11.25V15H12.75ZM10.5 10.4318C10.5 9.66263 11.1497 9 12 9C12.8503 9 13.5 9.66263 13.5 10.4318C13.5 10.739 13.3151 11.1031 12.9076 11.5159C12.5126 11.9161 12.0104 12.2593 11.5928 12.5292L11.25 12.7509V14.25H12.75V13.5623C13.1312 13.303 13.5828 12.9671 13.9752 12.5696C14.4818 12.0564 15 11.3296 15 10.4318C15 8.79103 13.6349 7.5 12 7.5C10.3651 7.5 9 8.79103 9 10.4318H10.5Z"
                                fill="#000000"></path>
                            </g>
                          </svg>
                        </span>                        
                      </template>
                    </VTooltip>
                  </div>
                </th>
              </tr>
            </thead>
            <tbody v-if="table1.body.length > 0">
              <tr v-for="(row, rowIndex) in table1.body" :key="rowIndex">
                <template v-for="(val, index) in row" :key="index">
                  <td v-if="index == 1 && colspans.hasOwnProperty(rowIndex)"
                    :style="isNaN(val) == false ? 'color: black; font-weight: 900  ;font-size:1rem' : 'color: black; font-weight: 900'"
                    :class="val.value != '' || val == '0'
                      ? 'border text-start '
                      : 'text-center'
                      " v-html="val" :rowspan="colspans[rowIndex]" />

                  <td v-else-if="classeNoteShow.indexOf(rowIndex) > -1 && index != 1"
                    :style="isNaN(val) == false ? 'color: black; font-weight: 900  ;font-size:1rem' : 'color: black; font-weight: 900'"
                    :class="val.value != '' || val == '0'
                      ? 'border text-start '
                      : 'text-center'
                      " v-html="val" />

                  <td v-else-if="classeNoteShow.indexOf(rowIndex) == -1"
                    :style="isNaN(val) == false ? 'color: black; font-weight: 900  ;font-size:1rem' : 'color: black; font-weight: 900'"
                    :class="val.value != '' || val == '0'
                      ? 'border text-start '
                      : 'text-center'
                      " v-html="val" />
                </template>

              </tr>
            </tbody>
            <tfoot v-else>
              <tr>
                <td colspan="8" class="text-center text-body-1">
                  Aucune donnée disponible, essayez de rechercher avec une
                  période
                </td>
              </tr>
            </tfoot>
          </VTable>
          <div v-if="!loadedT1" class="pa-6 text-center">
            <VProgressCircular indeterminate />
          </div>
        </VCard>
      </VCol>
    </VRow>
    <!-- ################################ Part Unites ################################################################################################################# -->
    <VRow>
      <VCol cols="12">
        <VCard class="pa-4 mt-5">
          <h2 class="text-h6 text-center">
            Contrôle en attente de notes
          </h2>
        </VCard>
      </VCol>
    </VRow>
    <VRow class="mt-5">
      <VCol cols="12">
        <VCard v-if="table3.body">
          <VTable v-if="loadedT3" class="text-no-wrap tableVue tscroll" style="width: 100%; background-color: white ;"
            fixed-header height="700px" width="100%">
            <thead class="text-uppercase">
              <tr>
                <th v-for="(val, index) in table3.headers" :key="index" class="text-center"
                  :style="index == 0 ? 'z-index: 1000 !important' : ''">
                  {{ val }}
                </th>
              </tr>
            </thead>
            <tbody v-if="table3.body.length > 0">
              <tr v-for="(row, rowIndex) in table3.body" :key="rowIndex">
                <td v-for="(val, index) in row" :key="index" :class="val.length > 1 ? 'border text-center' : 'text-center'
                  "
                  :style="'color: black; font-weight: 900;' + (val.split('/')[0] == val.split('/')[1] ? 'font-size:1.1rem ;color : green ' + (parseInt(val) <= 0 ? ' ;color : red ' : '') : '')"
                  v-html="val" />
              </tr>
            </tbody>
            <tfoot v-else>
              <tr>
                <td colspan="8" class="text-center text-body-1">
                  Aucune donnée disponible, essayez de rechercher avec une
                  période
                </td>
              </tr>
            </tfoot>
          </VTable>
          <div v-if="!loadedT3" class="pa-6 text-center">
            <VProgressCircular indeterminate />
          </div>
        </VCard>
      </VCol>
    </VRow>
    <!-- ################################ Part Enseignants ################################################################################################################# -->

    <VCard class="mt-6 pa-6">
      <VRow class="align-items-center" justify="end">
        <VCol v-if="loadedT2 && sites.length > 1" cols="12" md="3">
          <VSelect v-model="site_ens" :items="sites" label="Site" />
        </VCol>
        <VCol v-if="loadedT2" cols="12" md="3">
          <VSelect v-model="cycle" :items="cycles" label="Cycles" />
        </VCol>
        <VCol v-if="loadedT2" cols="12" md="3">
          <VSelect v-model="niveau" :items="niveaux" label="Niveaux" />
        </VCol>
        <VCol v-if="loadedT2" cols="12" md="2">
          <VSelect v-model="classe" :items="classes" label="Classes" clearable />
        </VCol>
        <VCol v-if="loadedT2" cols="12" md="2">
          <VSelect v-model="semestreT3" :items="semestres" label="Semestre" clearable />
        </VCol>
        <VCol v-if="loadedT2" cols="12" md="1">
          <VBtn style="width: 100%" @click="getEnsEvaluation">
            <VIcon size="24" icon="tabler-search" />
          </VBtn>
        </VCol>
      </VRow>
    </VCard>
    <VRow>
      <VCol cols="12">
        <VCard class="pa-4 mt-5">
          <h2 class="text-h6 text-center">
            Contrôles par Enseigants
          </h2>
        </VCard>
      </VCol>
    </VRow>
    <VRow class="mt-5">
      <VCol cols="12">
        <VCard>
          <VTable v-if="loadedT2" class="text-no-wrap tableVue table" style="width: 100%; background-color: white"
            fixed-header height="700px" width="100%">
            <thead class="text-uppercase">
              <tr>              
                <th v-for="(val, index) in table2.headers" :key="index" class="text-center">
                  <div class="d-flex justify-center align-center ">
                    <span class="pr-2">{{ val }}</span>
                    <VTooltip v-if="index > 0" location="start" :text="helpsText[index - 1]">
                      <template v-slot:activator="{ props }">
                        <span v-bind="props">

                          <svg width="28px" height="28px" viewBox="0 0 24 24" fill="none"
                            xmlns="http://www.w3.org/2000/svg">
                            <g id="SVGRepo_bgCarrier" stroke-width="0"></g>
                            <g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g>
                            <g id="SVGRepo_iconCarrier">
                              <path fill-rule="evenodd" clip-rule="evenodd"
                                d="M12 19.5C16.1421 19.5 19.5 16.1421 19.5 12C19.5 7.85786 16.1421 4.5 12 4.5C7.85786 4.5 4.5 7.85786 4.5 12C4.5 16.1421 7.85786 19.5 12 19.5ZM12 21C16.9706 21 21 16.9706 21 12C21 7.02944 16.9706 3 12 3C7.02944 3 3 7.02944 3 12C3 16.9706 7.02944 21 12 21ZM12.75 15V16.5H11.25V15H12.75ZM10.5 10.4318C10.5 9.66263 11.1497 9 12 9C12.8503 9 13.5 9.66263 13.5 10.4318C13.5 10.739 13.3151 11.1031 12.9076 11.5159C12.5126 11.9161 12.0104 12.2593 11.5928 12.5292L11.25 12.7509V14.25H12.75V13.5623C13.1312 13.303 13.5828 12.9671 13.9752 12.5696C14.4818 12.0564 15 11.3296 15 10.4318C15 8.79103 13.6349 7.5 12 7.5C10.3651 7.5 9 8.79103 9 10.4318H10.5Z"
                                fill="#000000"></path>
                            </g>
                          </svg>
                        </span>
                        <!-- <VIcon v-bind="props" size="28" icon="tabler-help">
                        </VIcon> -->

                      </template>
                    </VTooltip>
                  </div>
                </th>
              </tr>
            </thead>
            <tbody  v-if="loadedT2 && table2.body.length > 0">
              <tr v-for="(row, rowIndex) in table2.body" :key="rowIndex">
                <td v-for="(val, index) in row" :key="index" class="border text-center"
                  :style="'color: black; font-weight: 900;' + (isNaN(val) == false || val.indexOf('%') > 0 ? 'font-size:1rem' + (parseInt(val) <= 0 ? ' ;color : red ' : (val == '100%' ? ' ;color : green ' : '')) : '')">
                  {{ val }}
                </td>
              </tr>
            </tbody>
            <tfoot v-else>
              <tr>
                <td colspan="8" class="text-center text-body-1">
                  Aucune donnée disponible, essayez de rechercher avec une
                  période
                </td>
              </tr>
            </tfoot>
          </VTable>
          <div v-else class="pa-6 text-center">
            <VProgressCircular indeterminate />
          </div>
        </VCard>
      </VCol>
    </VRow>
  </div>
</template>

<style>
th {
  border: 0.5px solid #efefef !important;
  background-color: #aee1f1 !important 

}

td.border {
  border: 0.5px solid #efefef !important;
}

*::-webkit-scrollbar-track {
  border-radius: 10px;
  background-color: #2f3349;
  box-shadow: inset 0 0 1px rgba(0, 0, 0, 30%);
  width: auto;
}

*::-webkit-scrollbar {
  background-color: #2f3349;
  height: 6px;
  inline-size: 6px;
  width: 6px;
}

*::-webkit-scrollbar-thumb {
  border-radius: 10px;
  background-color: #706f6f4d;
  box-shadow: inset 0 0 1px rgba(0, 0, 0, 30%);
}

th:first-child,
td:first-child {
  position: sticky;
  left: 0;
  background-color: #ffffff;
}

td,
th {
  background-color: #ffffff;

  /* border-bottom: dashed #888 1px; */
}

</style>
