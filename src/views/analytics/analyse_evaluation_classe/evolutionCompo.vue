<template>
  <VCard>
    <VRow>
      <VCol cols="12">
        <div class="pa-3 ">
          <!-- title -->
          <VRow>
            <VCol cols="11">
              <h4 class="text-start">
                Evolution du niveau de la classe 
              </h4>
            </VCol>
            <VCol cols="1">
              <VIcon
                :icon="showBox ? 'tabler-chevron-compact-up' : 'tabler-chevron-compact-down' "
                color="secondary"
                @click="() => showBox = !showBox "
              />
            </VCol>
          </VRow>
        </div>
      </VCol>
    </VRow>
    <div v-if="showBox">
      <div class="mt-4 pa-4">
        <VRow class="justify-end">
          <VCol cols="3">
            <VSelect
              v-if="true"
              v-model="cycle"
              :items="cycles"
              label="Cycle"
            />
          </VCol>
          <VCol cols="3">
            <VSelect
              v-if="true"
              v-model="niveau"
              :items="niveaux"
              label="Niveau"
            />
          </VCol>
          <VCol cols="3">
            <VSelect
              v-if="true"
              v-model="classe"
              :items="classes"
              label="Classe"
            />
          </VCol>
          <VCol cols="3">
            <VSelect
              v-if="true"
              v-model="semestre"
              :items="semestres"
              label="Semestre"
            />
          </VCol>
          <VCol cols="1">
            <VBtn @click="getEvolutionClasse">
              <VIcon
                size="28"
                icon="tabler-search"
              />
            </VBtn>
          </VCol>
        </VRow>
      </div>

      <VCard
        v-if="loadedData"
        class="mt-6 pa-6"
      >
        <VRow>
          <VTable
            class="text-no-wrap"
            style="width: 100%"
            fixed-header
            height="400px"
          >
            <thead class="text-uppercase">
              <tr>
                <th />
                <th
                  v-for="(val, index) in table.header"
                  :key="index"
                  class="border text-center"
                >
                  {{ val }}
                </th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="(row, rowIndex) in table.body"
                :key="rowIndex"
              >
                <td>{{ unitesLabel[rowIndex] }}</td>
                <td
                  v-for="(val, index) in row"
                  :key="index"
                  class="text-center border"
                >
                  {{ val }}
                </td>
              </tr>
            </tbody>
          </VTable>
        </VRow>
      </VCard>
    </div>
  </VCard>
</template>

<script setup>
import axiosIns from "@/plugins/axios"
import { onMounted, ref } from 'vue'

// filter
let cycles = ref([])
let cycle = ref(null)

let niveaux = ref([])
let niveau = ref(null)

let classes = ref([])
let classe = ref(null)
let loadedData = ref(false)
let semestres = ref([])
let semestre = ref(null)

//data Table
let table = ref({})
let unitesLabel =ref([])
let showBox =ref(false)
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

onMounted(()=>{
  getCycle()
  getEvolutionClasse()
})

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


async function getEvolutionClasse(){
  axiosIns
    .get("/getEvolutionClasse",{
      params:{
        classe : classe.value,
        semestre : semestre.value,
      },
    })
    .then(async res => {
      console.log('load' , res.data)
      if (semestres.value.length <= 0) {
        semestres.value = res.data.semestres
        semestre.value = semestres.value[0]        
      }
      
      loadedData.value =false
      table.value.body = res.data.body
      table.value.header = res.data.headers
      unitesLabel.value =res.data.unitesLabel
      loadedData.value = true
    })
    .catch(err => {
      console.log(err)
    })    

}
</script>

<style scoped>
.borderRed {
  border:2px solid #f04444
}
</style>