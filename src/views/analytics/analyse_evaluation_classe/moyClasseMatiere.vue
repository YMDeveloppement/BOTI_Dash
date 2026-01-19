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
let classesLabel = ref(null)

let graphLabel = ref({})
let graphData = ref({})
let semestres = ref([])
let semestre = ref(null)
let showBox = ref(false)
onMounted(async () => {
  getCycle()
  classe_moyenne_matiere()
})

//get getCycle
let getCycle = async () => {
  axiosIns
    .get("/getCyclePro")
    .then(res => {
      cycles.value = res.data.cycles
      cycle.value = cycles.value[0].value
      console.log(cycles.value)
    })
    .catch(err => {
      console.log(err)
    })
}
async function classe_moyenne_matiere() {
  axiosIns
    .get("/getClasseMoyUnite", {
      params: {
        niveau: niveau.value,
        semestre: semestre.value,
      },
    })
    .then(res => {

      if (semestres.value.length <= 0) {
        semestres.value = res.data.semestres
        semestre.value = semestres.value[0]
      }
      classesLabel.value = res.data.classesLabel
      graphLabel.value = res.data.uniteLabels
      graphData.value = res.data.allMoyByUnite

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
          size: 5,
          hover: {
            size: 10
          },
        },
        yaxis: {
          stepSize: 20,
        },
        xaxis: {
          categories: graphLabel.value,
        },
      }

      series.value = graphData.value
      console.log(series.value)
      // loaded.value = true
    })
    .catch(err => {
      console.log(err)
    })
  // series.value = res.data.graphData

  // console.log('series.value ',series.value)
}
watch(
  async () => niveau.value,
  async (first, second) => {
    if (first && second && first != second) {
      classe_moyenne_matiere()
    }
  },
)
watch(
  async () => semestre.value,
  async (first, second) => {
    if (first && second && first != second) {
      classe_moyenne_matiere()
    }
  },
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
  <VCard class="mt-5">
    <VRow>
      <VCol cols="12">
        <div class="pa-3 ">
          <!-- title -->
          <VRow>
            <VCol cols="11">
              <h4 class="text-start">
                Moyenne générale de la classe par unité
              </h4>
            </VCol>
            <VCol cols="1">
              <VIcon :icon="showBox ? 'tabler-chevron-compact-up' : 'tabler-chevron-compact-down'" color="secondary"
                @click="() => showBox = !showBox" />
            </VCol>
          </VRow>
        </div>
      </VCol>
    </VRow>

    <div v-if="showBox">
      <VRow class="pa-6 justify-end">
        <VCol cols="3">
          <VSelect v-if="true" v-model="cycle" :items="cycles" label="Cycle" />
        </VCol>
        <VCol cols="3">
          <VSelect v-if="true" v-model="niveau" :items="niveaux" label="Niveau" />
        </VCol>
        <!-- <VCol cols="3">
          <VSelect
            v-if="true"
            v-model="classe"
            :items="classes"
            label="Classe"
          />
        </VCol> -->
        <VCol cols="3">
          <VSelect v-if="true" v-model="semestre" :items="semestres" label="Semestre" />
        </VCol>
      </VRow>

      <VRow class="pa-3">
        <VCol v-for="(item, index) in series" :key="index" style="position: relative;" class="border-e-lg">
          <VueApexCharts height="400" type="radar" :series="series[index]" :options="chartOptions" />
          <h3 class="labelClasse"> {{ classesLabel[index] }} </h3>
        </VCol>
      </VRow>
    </div>
  </VCard>
</template>

<style scoped>
.borderGreen {
  border: 2px solid #4dc45d
}

.labelClasse {
  color: #0582CA;
  text-align: center;
  position: absolute;
  bottom: 15%;
  left: 50%;
  transform: translateX(-50%);
}
</style>
