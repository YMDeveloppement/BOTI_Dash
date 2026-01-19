<script setup>
import axiosIns from "@/plugins/axios"
import { endOfMonth, startOfMonth, subMonths } from "date-fns"
import { ref } from "vue"
import { useRouter } from "vue-router"
import { useTheme } from "vuetify"
import { fr } from 'date-fns/locale'
import Vue3Datatable from "@bhplugin/vue3-datatable";
import "@bhplugin/vue3-datatable/dist/style.css";



const router = useRouter()
let loaded = ref(false)
const authorised = ref(true)
let loadedAll = ref(false)
//filter
let cycles = ref([])
let cycle = ref(null)

let niveaux = ref([])
let niveau = ref(null)

let unites = ref([])
let unite = ref(null)

let newEns = ref()
//
let sites = ref([])
let site = ref(null)
let siteLoaded = ref(false)
let activities = ref({ header: [], body: [] })

let headerExcel = ref({})
let rowsExcel = ref([])
let rowsExcelEnd = ref([])
const date = ref(null)
const startDate = new Date()
const endDate = new Date(new Date().setDate(startDate.getDate() + 7))

let enseignantIDs = ref([])

let isLoading = ref(true)

const presetRanges = ref([
  { label: "Aujourd'hui", range: [new Date(), new Date()] },
  {
    label: "Ce mois",
    range: [startOfMonth(new Date()), endOfMonth(new Date())],
  },
  {
    label: "Le mois dernier",
    range: [
      startOfMonth(subMonths(new Date(), 1)),
      endOfMonth(subMonths(new Date(), 1)),
    ],
  },
  {
    label: "Période",
    range: [startDate, endDate],
  },
])

let getCycle = async () => {
  axiosIns
    .get("/getCycle")
    .then(res => {
      cycles.value = res.data.cycles
    })
    .catch(err => {
      console.log(err)
    })
}

onMounted(async () => {
  loaded.value = false
  getSite()
  getCycle()
  loaded.value = true
})

let indexEnd = ref(0)
let currentEns = ref(null)
async function getEnseignants() {

  indexEnd.value = 0
  isLoading.value = false
  let dataRes = await axiosIns
    .get("/enseignantsActivities", {
      params: {
        site: site.value,
        date: date.value,
        cycle: cycle.value,
        niveau: niveau.value,
      },
    })

  enseignantIDs.value = dataRes.data.allEnseignants
  activities.value = dataRes.data.activities
  rowsExcel.value = dataRes.data.rowsExcel
  currentEns.value = enseignantIDs.value[indexEnd.value]
  headerExcel.value = dataRes.data.excelHeader
  console.log(headerExcel.value)
  testVal.value = dataRes.data.excelHeader
  isLoading.value = true

}
let showExcel =ref(false)
async function getNewData() {
  showExcel.value = false
  let dataRes = await axiosIns
    .get("/enseignantsActivities", {
      params: {
        site: site.value,
        date: date.value,
        cycle: cycle.value,
        niveau: niveau.value,
        enseignant: currentEns.value
      },
    })
  enseignantIDs.value = dataRes.data.allEnseignants
  activities.value.body[currentEns.value] = dataRes.data.activities.body[currentEns.value]
  if (rowsExcel.value[currentEns.value] != undefined) {
    rowsExcel.value[currentEns.value] = dataRes.data.rowsExcel[currentEns.value]
  } else {
    rowsExcel.value = Object.values(rowsExcel.value)
    rowsExcelEnd.value = rowsExcel.value
  }
  console.log('excel ======> ', rowsExcel.value[currentEns.value])
  console.log(rowsExcel.value)
  valTB1Excel.value = Object.values(rowsExcel.value)
  if (indexEnd.value in enseignantIDs.value) {
    indexEnd.value++
    currentEns.value = enseignantIDs.value[indexEnd.value]
    getNewData()
  }else{
    showExcel.value = true
  }

}



const vuetifyTheme = useTheme()
const currentTheme = vuetifyTheme.current.value.colors

let exportPdf = () => {
  window.print()
}
function exportExcel() {
  console.log(headerExcel.value)
  console.log(rowsExcel.value['32'])
}
function getSite() {
  axiosIns
    .get("/getSites")
    .then(res => {
      sites.value = res.data.sites
    })
    .catch(err => {
      console.log(err)
    })
    .finally(() => {
    })
}

async function searchEnseignantsActivities() {
  if (!cycle.value)
    return
  await getEnseignants()
  await getNewData()
}

watch(cycle, async (newCycle, oldCycle) => {
  let link = "/filterNiveau?cycle=" + newCycle
  niveaux.value = []
  niveau.value = []
  if (newCycle) {
    await axiosIns
      .get(link)
      .then(res => {
        niveaux.value = res.data.niveaux
        niveau.value = niveaux.value[0].value
        loaded.value = true
      })
      .catch(err => {
        console.log(err)
      })
  }
})

const formatDateToString = dates => {
  let returnedDates = ""
  if (dates) {
    for (let i = 0; i < dates.length; i++) {
      if (dates[i]) {
        const dateToChange = new Date(dates[i])

        returnedDates += "&date[]=" + dateToChange.toISOString()
      }
    }
  }

  return returnedDates
}
let testVal = ref();

let valTB1Excel = ref([

]);


</script>

<template>
  <div v-if="authorised == true">
    <Row v-if="loaded" id="navbar-filter" style="z-index: 1; overflow: inherit; height: 100px; padding: 10px"
      class="mb-3 sticky-nav">
      <VRow class="align-items-center" style="justify-content: end">
        <VCol cols="12">
          <h2 class="text-h5">
            Exploitation de la plateforme par les enseignants
          </h2>
        </VCol>
        <VCol cols="2">
          <VSelect v-if="sites.length > 1" v-model="site" :items="sites" label="Sites" clearable />
        </VCol>
        <VCol cols="12" md="3">
          <VSelect v-model="cycle" clearable :items="cycles" label="Cycles" />
        </VCol>
        <VCol cols="12" md="3">
          <VSelect v-model="niveau" clearable :items="niveaux" label="Niveaux" />
        </VCol>
        <VCol cols="3">
          <VueDatePicker :locale="fr" v-model="date" range :preset-ranges="presetRanges">
            <template #yearly="{ label, range, presetDateRange }">
              <span @click="presetDateRange(range)">{{ label }}</span>
            </template>
          </VueDatePicker>
        </VCol>
        <VCol cols="1">
          <VBtn :loading="loadedAll" style="width: 100%" @click="searchEnseignantsActivities">
            <VIcon size="28" icon="tabler-search" />
          </VBtn>
        </VCol>
      </VRow>
    </Row>
    <VRow v-show="!loadedAll" class="align-items-center" style="justify-content: end">
      <VCol cols="1">
        <button
          class="v-btn v-btn--elevated v-theme--dark bg-primary v-btn--density-default v-btn--size-default v-btn--variant-elevated w-100"
          @click="exportPdf">
          <VIcon size="28" icon="tabler-printer" />
        </button>
      </VCol>
      <div v-if="!loadedAll && showExcel">

        <VCol cols="1">
          <button
            class="v-btn v-btn--elevated v-theme--dark bg-success v-btn--density-default v-btn--size-default v-btn--variant-elevated w-100">
            <download-excel :data="valTB1Excel" :fields="testVal">
              <VIcon size="28" icon="tabler-file-spreadsheet" />
            </download-excel>
          </button>
        </VCol>
      </div>
      <!-- 👉 Create invoice -->
    </VRow>


    <VCard style="padding: 10px" class="mb-3 sticky-nav mt-3">
      <VRow v-if="!isLoading" class="align-items-center">
        <VCol cols="12" lg="12" style="position: relative; height: 50vh">
          <div class="loading">
            <div class="effect-1 effects" />
            <div class="effect-2 effects" />
            <div class="effect-3 effects" />
          </div>
        </VCol>
      </VRow>
      <v-progress-linear v-show="loadedAll" color="primary" indeterminate></v-progress-linear>
      <div v-if="!cycle">
        <h4 class="text-center text-h6 pa-4"
          style="display: flex ; align-items: center; justify-content: center;height : 300px">
          Essayez de rechercher avec cycle pour avoir des données !
        </h4>
      </div>
      <VTable v-if="cycle && isLoading" class="text-no-wrap invoice-list-table" style="width: 100%" fixed-header
        height="700px">
        <thead class="text-uppercase">
          <tr>
            <th v-for="(title, index) in activities.header" :key="index" scope="col" class="text-left">
              {{ title }}
            </th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(enseignant, index) in activities.body" :key="index">
            <td v-for="(value, key) in enseignant" :key="key" style="text-align: center">
              <span v-if="key == 'absences_saisies' && value == ''">
                <v-progress-linear color="primary" indeterminate></v-progress-linear>
              </span>
              <span v-else v-html="value" />
            </td>
          </tr>
        </tbody>
        <tfoot v-show="cycle && loadedAll == false && activities.body.length == 0">
          <tr v-show="loadedAll == false">
            <td colspan="8" class="text-center text-body-1">
              Aucune donnée disponible, essayez de rechercher avec une période
            </td>
          </tr>
        </tfoot>
      </VTable>

      <div v-show="loadedAll == true && isLoading">
        <div class="loading">
          <div class="effect-1 effects" />
          <div class="effect-2 effects" />
          <div class="effect-3 effects" />
        </div>
      </div>



    </VCard>

  </div>
</template>

<style scoped>
table tbody tr:nth-child(even) {
  background-color: #545a7a50 !important;
  /* Your styles here */
}
</style>

<style>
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

table tbody tr td:first-of-type {
  /* Your styles here */
  text-align: left !important;
}
</style>

<style lang="scss" scoped>
@use "@core/scss/template/libs/apex-chart.scss";

#navbar-filter {
  display: flex;
  align-items: center;
}

@media print {
  #navbar-filter {
    display: none !important;
  }

  .invoice-list-table {
    overflow: auto;
    block-size: 100%;
  }

  .print {
    display: none !important;
  }
}
</style>
