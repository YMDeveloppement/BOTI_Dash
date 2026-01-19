<script setup>
import axiosIns from "@/plugins/axios"
import { endOfMonth, startOfMonth, subMonths } from "date-fns"
import { onMounted } from 'vue'

let cycles = ref([])
let cycle = ref(null)

//
let niveaux = ref([])
let niveau = ref(null)
let dataExport = ref({})
let classes = ref([])
let classe = ref(null)

let loaded = ref(false)

//
const datepicker = ref(0)
const date = ref()
const startDate = new Date()
const endDate = new Date(new Date().setDate(startDate.getDate() + 7))

// dateTime 

const getDate = (event, checkIn, checkOut) => {
  console.log(date)
  console.log(checkIn)
  console.log(checkOut)
}

const presetRanges = ref([
  { label: "Aujourd’hui", range: [new Date(), new Date()] },
  {
    label: "Ce mois",
    range: [startOfMonth(new Date()), endOfMonth(new Date())],
  },
  {
    label: " Le mois précédent",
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

let table = ref({body:[] , header:[]})
onMounted(() => {
  getCycle()
  absenceClasse()
})

function absenceClasse() {
  loaded.value = false

  axiosIns
    .get("/getAbsenceClasse", {
      params: {
        cycle: cycle.value,
        niveau: niveau.value,
        date: date.value,
      },
    })
    .then(res => {
      if (res.data.authorised === false) {
        authorised.value = false
        router.push("/")
      }

      console.log(date.value)
      table.value.header = res.data.header
      table.value.body = res.data.body
      dataExport.value = JSON.stringify(res.data.body)
      console.log("table ", table)
    })
    .catch(err => {
      console.log(err)
    })
    loaded.value = true

}

let getCycle = async () => {
  axiosIns
    .get("/getCycle")
    .then(res => {
      cycles.value = res.data.cycles
      cycle.value = cycles.value[0].value
      siteLoaded.value = true
    })
    .catch(err => {
      console.log(err)
    })
}

watch(
  async () => cycle.value,
  async (first, second) => {
    if (first && second && first != second) {
      let link = "/filterNiveau?cycle=" + cycle.value
      await axiosIns
        .get(link)
        .then(res => {
          niveaux.value = res.data.niveaux
          niveau.value = null
          if (niveaux.value.lenght > 0) {
            niveau.value = niveaux.value[0].value
          }

        })
        .catch(err => {
          console.log(err)
        })
    }
  },
)

let exportExcel = computed(() => {
  let dt = JSON.stringify({ 'date': date.value, 'body': dataExport.value })
  console.log(dt)
  return (
    axiosIns.defaults.baseURL +
    "exportAbsenceClasse?body=" + dt
    // "exportAbsenceClasse?body=" +
    // dataExport.value+'date=' + ( date.value )
  )
})
</script>

<template>
  <div>
    <VRow>
      <VCol cols="12">
        <VCard class="pa-3">
          <h2>Tableau de direction de suivi des absences</h2>
        </VCard>
      </VCol>
    </VRow>

    <!-- ###################################################### -->

    <VRow class="pa-3 mt-5 justify-end">
      <VCol cols="12" md="3">
        <VSelect v-model="cycle" :items="cycles" label="Cycle" />
      </VCol>
      <VCol cols="12" md="3">
        <VSelect v-model="niveau" :items="niveaux" label="Niveau" clearable />
      </VCol>
      <VCol md="3">
        <VueDatePicker v-model="date" range :preset-ranges="presetRanges" @period-selected="getDate">
          <template #yearly="{ label, range, presetDateRange }">
            <span @click="presetDateRange(range)">{{ label }}</span>
          </template>
        </VueDatePicker>
      </VCol>
      <VCol cols="1">
        <VBtn @click="absenceClasse">
          <VIcon v-if="loaded" size="28" icon="tabler-search" />
          <v-progress-circular v-else color="primary" indeterminate></v-progress-circular>
        </VBtn>
      </VCol>
    </VRow>
    <VRow class="d-flex justify-end">
      <a class="mr-6 mt-3 v-btn v-btn--elevated v-theme--dark bg-success v-btn--density-default v-btn--size-default v-btn--variant-elevated text-center"
        :href="exportExcel">
        Export excel
      </a>
    </VRow>
    <!-- ###################################################### -->
    <VCard class="mt-6 pa-6">
      <VRow>
        <VTable v-if="loaded" class="text-no-wrap" style="width: 100%" fixed-header height="400px">
          <thead class="text-uppercase">
            <tr v-if="table.header.length">
              <th v-for="(val, index) in table.header" :key="index" class="border text-center">
                {{ val }}
              </th>
            </tr>
          </thead>
          <tbody v-if="table.body.length > 0">
            <tr v-for="(row, rowIndex) in table.body" :key="rowIndex">
              <td v-for="(val, index) in row" :key="index"
                :class="!isNaN(val) ? 'text-center border number' : 'text-center border'" style="font-weight:900">
                {{ val }}
              </td>
            </tr>
          </tbody>
          <tfoot v-else>
            <tr>
              <td colspan="8" class="text-center text-body-1">
                Aucune donnée disponible, essayez de rechercher avec un autre cycle ou niveau
              </td>
            </tr>
          </tfoot>
        </VTable>

      </VRow>
    </VCard>
  </div>
</template>

<style scoped>
.number {
  font-size: larger !important
}
</style>
