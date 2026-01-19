<template>
  <VCard class="mb-6">
    <h1 class="pa-3 text-center mainTitle">
      Analyse des notes élèves
    </h1>
  </VCard>
    
    
  <!--  Filter -->
  
  <VCard class="pa-3">
    <VRow @click="() => (openFilter = !openFilter)">
      <VCol cols="11">
        <h3 class="d-flex align-center">
          <VIcon
            icon="tabler-filter-edit"
            class="font-weight-black"
            size="small"
            color="secondary"
          />
          <h3 class="pl-3">
            Filtre
          </h3>
        </h3>
      </VCol>
      <VCol
        cols="1"
        class="d-flex justify-end"
      >
        <Button @click.stop="() => (openFilter = !openFilter)">
          <VIcon :icon="openFilter ? 'tabler-x' : 'tabler-plus'" />
        </Button>
      </VCol>
    </VRow>
  
    <!--  -->
    <div v-if="openFilter">
      <VRow class="pt-5 justify-start">
        <VCol v-show="sites.length > 1">
          <VSelect
            v-model="site"
            :items="sites"
            label="Sites"
            clearable
          />
        </VCol>
  
        <VCol>
          <VSelect
            v-model="cycle"
            :items="cycles"
            label="Cycle"
          />
        </VCol>
  
        <VCol>
          <VSelect
            v-model="niveau"
            :items="niveaux"
            label="Niveau"
          />
        </VCol>
  
        <VCol>
          <VSelect
            v-model="classe"
            :items="classes"
            label="Classe"
          />
        </VCol>
      </VRow>
      <VRow class="justify-space-between">
        <VCol>
          <VSelect
            v-model="eleve"
            :items="eleves"
            label="Eleve"
          />
        </VCol>
        <VCol>
          <VSelect
            v-model="semestre"
            :items="semestres"
            label="Semestre"
          />
        </VCol>
        <VCol
          cols="1"
          class="mr-2"
        >
          <VBtn @click="note_moy_eleve">
            <VIcon
              size="28"
              icon="tabler-search"
            />
          </VBtn>
        </VCol>
      </VRow>
    </div>
  </VCard>
  <!-- Eleve  -->
  <VCard class=" mt-9">
    <h4 class="pa-3 text-center">
      Analyse des notes  : 
    </h4>
  </VCard>
  <!--  -->
  <VCard class="pa-4 mt-4">
    <VTable
      v-if="loaded"
      class="text-no-wrap tableVue"
      style="width: 100%; background-color: white"
      fixed-header
      height="400px"
      width="100%"
    >
      <thead class="text-uppercase">
        <tr>
          <th />
          <th
            v-for="(val, index) in table.header"
            :key="index"
            class="text-center"
            :colspan="val"
          >
            {{ val }}
          </th>
        </tr>
      </thead>
      <tbody v-if="table.body.length > 0">
        <tr
          v-for="(row, rowIndex) in table.body"
          :key="rowIndex"
        >
          <td class="text-start">
            {{ uniteLabel[rowIndex] }}
          </td>
          <td
            v-for="(val, index) in row"
            :key="index"
            class="text-center"
            v-html="val"
          />
        </tr>
      </tbody>
      <tfoot v-else>
        <tr>
          <td
            colspan="8"
            class="text-center text-body-1"
          >
            Aucune donnée disponible, essayez de rechercher avec une période
          </td>
        </tr>
      </tfoot>
    </VTable>
    <div
      v-else
      class="pa-6 text-center"
    >
      <VProgressCircular indeterminate />
    </div>
  </VCard>
  <!-- chart table 1 -->
  
  <VCard class="mt-4 pa-6">
    <VRow v-if="loaded">
      <VCol
        cols="6"
        class="h-100"
        style="border-right: 1px solid gray;"
      >
        <h3 class="text-center">
          Moyenne général d'élève par unité
        </h3>
          
        <div>
          <VueApexCharts
            height="400"
            type="radar"
            :series="series1"
            :options="chartOptions1"
          />
        </div>
      </VCol>
      <VCol
        cols="6"
        class="h-100"
      >
        <h3 class="text-center">
          Moyenne d'élève par unité / évaluation
        </h3>
        <div
          style="width: 80%;margin: auto;"
          class="py-3"
        >
          <VSelect
            v-model="typeEval"
            :items="typeEvals"
            label="Evaluation"
            clearable
          />
        </div>
        <div>
          <VueApexCharts
            height="400"
            type="radar"
            :series="series2"
            :options="chartOptions2"
          />
        </div>
      </VCol>
    </VRow>
  </VCard>
</template>
  
<script setup>
import axiosIns from "@/plugins/axios"
import { onMounted, ref } from "vue"
import VueApexCharts from "vue3-apexcharts"
  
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
  
let uniteLabel = ref(null)
  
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
    .get("/getCycle")
    .then(res => {
      cycles.value = res.data.cycles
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
          classes.value = res.data.classes
          classe.value = res.data.classes[0].value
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
          eleves.value = res.data.eleves
          eleve.value = res.data.eleves[0]
        })
        .catch(err => {
          console.log(err)
        })
    }
  },
)
  
// --------------
onMounted(() => {
  getSite()
  getCycle()
  note_moy_eleve()
})
  
async function note_moy_eleve() {
  await axiosIns
    .get("note_moy_eleve")
    .then(res => {
      loaded.value = false
      if (semestres.value.length <= 0) {
        semestres.value = res.data.semestres
        semestre.value = semestres.value[0]
  
        typeEvals.value = res.data.evaluations
          
        typeEval.value = res.data.evaluations[0]
  
        table.value.header = res.data.tableHeader
        table.value.body = res.data.table
        uniteLabel.value = res.data.uniteLabel
        console.log(table.value)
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
  
        series2.value = res.data.dataChart1
      }
      loaded.value = true
    })
    .catch(err => {
      console.log(err)
    })
}
</script>
  
  <style scoped>
  .mainTitle {
    background-color: #8f87ee !important;
    color: white !important;
  }
  </style>
  