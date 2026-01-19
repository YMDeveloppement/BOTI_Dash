<script setup>
import axiosIns from "@/plugins/axios"
import DisciplinesBarsChart from "@/views/analytics/disciplines/DisciplinesBarsChart.vue"
import DisciplinesChartJsHorizontalBarChart from "@/views/analytics/disciplines/DisciplinesChartJsHorizontalBarChart.vue"
import ApexNoteChartDataScience from "@/views/charts/apex-chart/ApexNoteChartDataScience.vue"
import DisciplinesNegatif from "@/views/analytics/disciplines/disciplinesNegatif.vue"
import ImgEmpty from "@/pages/components/ImgEmpty.vue"

import { endOfMonth, startOfMonth, subMonths } from "date-fns"
import { useRouter } from 'vue-router'

let loadedActions = ref(false)
let loadedInterventions = ref(false)


const date = ref(null)
const startDate = new Date()
const endDate = new Date(new Date().setDate(startDate.getDate() + 7))

const presetRanges = ref([
  { label: "Today", range: [new Date(), new Date()] },
  {
    label: "This month",
    range: [startOfMonth(new Date()), endOfMonth(new Date())],
  },
  {
    label: "Last month",
    range: [
      startOfMonth(subMonths(new Date(), 1)),
      endOfMonth(subMonths(new Date(), 1)),
    ],
  },
  {
    label: "Periode",
    range: [startDate, endDate],
  },
])

let disciplines = ref([])
//######################################## dev ###############################################

//########################### vars ###########################
let router = useRouter()

let cycles = ref([])
let cycle = ref(null)

let sites = ref([])
let site = ref(null)

let niveaux = ref([])
let niveau = ref(null)

let actions = ref([])
let action = ref(null)

let interventions = ref([])
let intervention = ref(null)

// 
let hasAutorisation = ref(false)
let filterLoaded = ref(false)
let activeProgress = ref(false)
let loaded = ref(false)
let action_render = ref(false)
let intervention_render = ref(false)

// 
let by_classe = ref({ 'data': [], 'labels': {} })
let by_enseignants = ref({ 'data': [], 'labels': {} })
let by_actions = ref({ 'data': [], 'labels': {} })
let by_classe_typeAction = ref({ 'data': [], 'labels': {} })
let classe_typeAction_data = ref([])
let by_classe_typeInterv = ref({ 'data': [], 'labels': {} })
let classe_typeInterv_data = ref([])
//########################### methods ###########################

async function getSites() {
  let res = await axiosIns
    .get('getSites')
  const getSites = res.data
  sites.value = getSites.sites
}

async function getCycle() {
  niveaux.value = []
  axiosIns
    .get("/getCycle")
    .then(res => {
      cycles.value = res.data.cycles
    })
    .catch(err => {
      console.log(err)
    })
}

function init() {

  filterLoaded.value = false
  axiosIns
    .get("/pageAutorisation/disciplines").then((res) => {
      if (res.data.authorised === false) {
        router.push("/")
      } else {
        hasAutorisation.value = true
      }
    })
  getSites()
  getCycle()
  filterLoaded.value = true

}

function getData() {
  if (cycle.value) {

    activeProgress.value = true
    loaded.value = false
    axiosIns
      .get("/disiplines", {
        params: {
          date: date.value,
          site: site.value,
          cycle: cycle.value,
          niveau: niveau.value
        }
      })
      .then(res => {
        if (res.data.authorised === false) {
          router.push("/")
        } else {
          hasAutorisation.value = true
        }
        // ##################### dev #######################

        // --- 
        by_classe.value.data = [{
          name: 'Actions de discipline',
          data: Object.values(res.data.by_classe.data)
        }]

        by_classe.value.labels = res.data.by_classe.labels

        // --- 
        by_enseignants.value.data = [{
          name: 'Actions de discipline',
          data: Object.values(res.data.by_enseignants.data)
        }]

        by_enseignants.value.labels = res.data.by_enseignants.labels

        // --- 
        by_actions.value.data = [
          {
            name: 'Actions de discipline',
            data: Object.values(res.data.by_actions.data)
          }
        ]

        by_actions.value.labels = res.data.by_actions.labels

        // --- 
        actions.value = res.data.actions
        interventions.value = res.data.interventions
        // --- 
        classe_typeAction_data.value = res.data.by_classe_typeAction
        classe_typeInterv_data.value = res.data.by_classe_typeInterv
        // ############################################
        console.log(
          actions.value,
          interventions.value,
        )
        // ############################################
        loaded.value = true
        activeProgress.value = false

      })
      .catch(err => {
        console.log(err)
      })
  }

}

// Niveau has classes

onMounted(() => {
  init()
})

watch(cycle, (newVal, oldVal) => {
  if (newVal != oldVal) {
    niveaux.value = []
    let link = "/filterNiveauByCycle_?cycle=" + cycle.value
    axiosIns
      .get(link)
      .then(res => {
        niveaux.value = res.data.niveaux
        console.log(Object.values(niveaux.value).length)
        if (Object.values(niveaux.value).length > 0) {
          niveau.value = niveaux.value[0].value
        }
      })
      .catch(err => {
        console.log(err)
      })
  }

}
)
watch(action, (newVal, oldVal) => {
  action_render.value = false
  let dt = classe_typeAction_data.value[action.value]
  // let by_classe_typeAction = ref({ 'data': [], 'labels': {} })
  by_classe_typeAction.value.data = [
    {
      name: 'Type action de discipline par classes',
      data: Object.values(dt.data)
    }
  ]
  by_classe_typeAction.value.labels = dt.labels
  console.log(dt)
  setTimeout(() => {
    action_render.value = true

  }, 100)


}
)
watch(intervention, (newVal, oldVal) => {
  intervention_render.value = false
  let dt = classe_typeInterv_data.value[intervention.value]
  // let by_classe_typeAction = ref({ 'data': [], 'labels': {} })
  by_classe_typeInterv.value.data = [
    {
      name: 'Type Intervention par classes',
      data: Object.values(dt.data)
    }
  ]
  by_classe_typeInterv.value.labels = dt.labels
  console.log(dt)
  setTimeout(() => {
    intervention_render.value = true

  }, 100)


}
)

// #######################################################################################
</script>

<template>
  <div v-if="hasAutorisation">
    <VRow v-if="filterLoaded">
      <!-- <VCard style="height: 100px; padding: 10px" class="mb-3 sticky-nav"> -->
      <!-- 👉 Congratulation John -->
      <VCol v-if="sites && sites.length > 1" cols="12" md="2">
        <VSelect v-model="site" :items="sites" label="Sites" clearable />
      </VCol>
      <VCol v-if="cycles" cols="12" md="3">
        <VSelect v-model="cycle" :items="cycles" label="Cycles" />
      </VCol>
      <VCol v-if="niveaux" cols="12" md="3">
        <VSelect v-model="niveau" :items="niveaux" label="Niveaux" clearable />
      </VCol>
      <!-- </VCard> -->
      <VCol cols="12" md="3">
        <VueDatePicker v-model="date" range :preset-ranges="presetRanges">
          <template #yearly="{ label, range, presetDateRange }">
            <span @click="presetDateRange(range)">{{ label }}</span>
          </template>
        </VueDatePicker>
      </VCol>
      <VCol cols="2" md="1">
        <VBtn style="width: 100%" @click="getData()">
          <VIcon icon="tabler-search"></VIcon>
        </VBtn>
      </VCol>
    </VRow>

    <VRow class="pa-2">
      <VCol v-if="cycle && activeProgress" cols="12" md="12" class="d-flex align-center justify-center">
        <v-progress-circular :size="30" color="primary" indeterminate></v-progress-circular>
      </VCol>
    </VRow>

    <div v-if="cycle && loaded && !activeProgress">
      <VRow>
        <VCol v-if="loaded" cols="12" md="12">
          <VCard>
            <VCardItem class="d-flex flex-wrap justify-space-between gap-4">
              <VCardTitle>Répartition par classes</VCardTitle>
            </VCardItem>
            <DisciplinesNegatif v-if="loaded && by_classe.labels.length > 0" :series="by_classe.data"
              :labels-options="by_classe.labels"></DisciplinesNegatif>
            <div v-else>
              <ImgEmpty style="height: 382px" />
              <h3 class="text-center  pb-4">Aucune classe dans ce niveau ou les valeurs sont zéro!</h3>
            </div>
          </VCard>
        </VCol>
      </VRow>
      <VRow>

        <VCol v-if="loaded" cols="12" md="12">
          <VCard>
            <VCardItem class="d-flex flex-wrap justify-space-between gap-4">
              <VCardTitle>Répartition par actions de discipline</VCardTitle>
            </VCardItem>
            <DisciplinesNegatif v-if="loaded && by_actions.labels.length > 0" :series="by_actions.data"
              :labels-options="by_actions.labels"></DisciplinesNegatif>
            <div v-else>
              <ImgEmpty style="height: 382px" />
              <h3 class="text-center  pb-4">Aucune classe dans ce niveau ou les valeurs sont zéro !</h3>
            </div>
          </VCard>
        </VCol>
      </VRow>
      <VRow>
        <VCol v-if="loaded" cols="12" md="12">
          <VCard>
            <VCardItem class="d-flex flex-wrap justify-space-between gap-4">
              <VCardTitle>Répartition par enseignants</VCardTitle>
            </VCardItem>
            <DisciplinesNegatif v-if="loaded && by_enseignants.labels.length > 0" :series="by_enseignants.data"
              :labels-options="by_enseignants.labels"></DisciplinesNegatif>
            <div v-else>
              <ImgEmpty style="height: 382px" />
              <h3 class="text-center  pb-4">Aucune classe dans ce niveau ou les valeurs sont zéro!</h3>
            </div>
          </VCard>
        </VCol>
      </VRow>

      <!-- ####################################### -->
      <VRow class="pa-4">
        <VCol v-if="loaded" cols="6" md="6">
          
          <VCard class="mt-5">
            <VCardItem>
              <VCardTitle>Type action de discipline par classes</VCardTitle>
            </VCardItem>

            <VRow class="pa-4">
              <VCol md="4"></VCol>
              <VCol v-if="filterLoaded" md="8">
                <VSelect v-model="action" :items="actions" label="Actions" />
              </VCol>
            </VRow>

            <DisciplinesNegatif v-if="action_render && by_classe_typeAction.labels.length > 0"
              :series="by_classe_typeAction.data" :labels-options="by_classe_typeAction.labels" :orientation="true"></DisciplinesNegatif>
            <div v-else>
              <ImgEmpty style="height: 382px" />
              <h3 class="text-center  pb-4">Aucune classe dans ce niveau ou les valeurs sont zéro!</h3>
            </div>
          </VCard>
        </VCol>
        <VCol v-if="loaded" cols="6" md="6">
          <VCard class="mt-5">
            <VCardItem>
              <VCardTitle>Type Intervention par classes</VCardTitle>
            </VCardItem>

            <VRow class="pa-4">
              <VCol md="4"></VCol>
              <VCol v-if="filterLoaded" md="8">
                <VSelect v-model="intervention" :items="interventions" label="Interventions" />
              </VCol>
            </VRow>

            <DisciplinesNegatif v-if="intervention_render && by_classe_typeInterv.labels.length > 0"
              :series="by_classe_typeInterv.data" :labels-options="by_classe_typeInterv.labels" :orientation="true"></DisciplinesNegatif>
            <div v-else>
              <ImgEmpty style="height: 382px" />
              <h3 class="text-center  pb-4">Aucune classe dans ce niveau ou les valeurs sont zéro!</h3>
            </div>
          </VCard>
        </VCol>
      </VRow>






    </div>
    <div v-else>
      <VCard class="mt-4 pa-4">
        <ImgEmpty style="height: 382px" />
        <h2 class="text-center  py-4">Merci de selectioner au moins le cycle </h2>
      </VCard>
    </div>
  </div>
</template>

<style lang="scss">
@use "@core/scss/template/libs/apex-chart.scss";

.flat-picker-custom-style {
  block-size: 40px;
}

.flatpickr-input {
  block-size: 40px;
}
</style>
