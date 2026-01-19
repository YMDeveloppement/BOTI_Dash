
<script setup>
import axiosIns from "@/plugins/axios"
import { onMounted, ref } from 'vue'
import VueApexCharts from "vue3-apexcharts"

let chartOptions = ref({})
let series = ref({})

// filter
let cycles = ref([])
let cycle = ref(null)

let niveaux = ref([])
let niveau = ref(null)

let classes = ref([])
let classe = ref(null)

let disciplines = ref([])
let discipline = ref(null)

onMounted(async () => {
  getCycle()
  classe_moyenne_discipline()
})

//get getCycle
let getCycle = async () => {
  axiosIns
    .get("/getCycle")
    .then(res => {
      cycles.value = res.data.cycles
      cycle.value = cycles.value[0].value
      console.log(cycles.value)
    })
    .catch(err => {
      console.log(err)
    })
}

async function classe_moyenne_discipline(){
  axiosIns
    .get("/classe_moyenne_discipline",{
      params:{
        classe : classe.value,
        discipline : discipline.value,
      },
    })
    .then(async res => {
      if(disciplines.value.length <= 0){
        disciplines.value = res.data.disciplines        
      }
      chartOptions.value = {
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
          categories: ['Français', 'Math', 'PC'],
        },
      }
      series.value = res.data.graphData
      
      // loaded.value = true
    })
    .catch(err => {
      console.log(err)
    })    

  series.value = res.data.graphData
  console.log('series.value ',series.value)
}

watch(
  async () => classe.value,
  async (first, second) => {
    if (first && second && first != second) {
      classe_moyenne_discipline()
    }},
)

// get Niveau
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

// get Classes
watch(
  async () => niveau.value,
  async (first, second) => {
    if (first && second && first != second) {
      let link = "/filterClasses?niveau=" + niveau.value
      await axiosIns
        .get(link)
        .then(res => {
          classes.value = res.data.classes
          classe.value = classes.value[0].value
        })
        .catch(err => {
          console.log(err)
        })
    }
  },
)
</script>

<template>
  <div class="pa-6">
    <h3>Moyenne de la classe par type de discipline : </h3>
    <VRow class="pt-4">
      <VCol cols="4">
        <VSelect
          v-if="true"
          v-model="cycle"
          :items="cycles"
          label="Cycle"
        />
      </VCol>
        <VCol cols="4">
          <VSelect
            v-if="true"
            v-model="niveau"
            :items="niveaux"
            label="Niveau"
          />
        </VCol>
      <VCol cols="4">
        <VSelect
          v-if="true"
          v-model="classe"
          :items="classes"
          label="Classe"
        />
      </VCol>
      <VCol cols="4">
        <VSelect
          v-if="true"
          v-model="discipline"
          :items="disciplines"
          label="Discipline"
        />
      </VCol>
      <VCol cols="4">
        <VBtn @click="classe_moyenne_discipline">
            <VIcon
              size="28"
              icon="tabler-search"
            />
          </VBtn>
      </VCol>
    </VRow>
    
    <VRow>
      <VCol>
        <VueApexCharts
          height="400"
          type="radar"
          :series="series"
          :options="chartOptions"
        />
      </VCol>
    </VRow>
  </div>
</template>

