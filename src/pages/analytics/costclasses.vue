<script setup>
import axiosIns from "@/plugins/axios"
import { computed, ref } from "vue"
import { useRouter } from "vue-router"
import { useTheme } from "vuetify"


let promotion = ""

let collaborateur = ref("")
let depenses = ref("")
let loaded = ref(false)

let sites = ref([])
let site = ref(null)

let cycles = ref([])
let cycle = ref(null)

let niveaux = ref([])
let niveau = ref(null)

let classes = ref([])
let classe = ref(null)

let costs = ref({ header: [], body: [] })
let caMensuel = ref(0)
let totalChargeSalaire = ref(0)
let isCostLoading = ref(false)

const router = useRouter()
const authorised= ref(true)


onMounted(async () => {
  await axiosIns
    .get("/costClasses")
    .then(res => {
      console.log("res")
      if(res.data.authorised === false){
        router.push("/")
        authorised.value = false        
      }
      
      cycles.value = res.data.cycles
      sites.value = res.data.sites
      costs.value = res.data.costs
      depenses.value = res.data.depenses
      collaborateur.value = res.data.collaborateur
      caMensuel.value = res.data.caMensuel
      totalChargeSalaire.value = res.data.totalChargeSalaire
      loaded.value = true
    })
    .catch(err => {
      console.log(err)
    })
})

const vuetifyTheme = useTheme()
const currentTheme = vuetifyTheme.current.value.colors

watch(cycle, async (newCycle, oldCycle) => {
  let link = "/filterNiveau?cycle=" + newCycle
  await axiosIns
    .get(link)
    .then(res => {
      niveaux.value = res.data.niveaux
      niveau.value = niveaux.value[0]["value"]
      loaded.value = true
    })
    .catch(err => {
      console.log(err)
    })
})

function searchCost() {
  isCostLoading.value = true
  console.log(cycle.value,site.value,niveau.value)
  axiosIns
    .get("/costClasses", {
      params: {
        cycle: cycle.value,
        site: site.value,
        niveau: niveau.value,
      },
    })
    .then(res => {
      costs.value = res.data.costs
      caMensuel.value = res.data.caMensuel
      depenses.value = res.data.depenses
      colaborateur.value = res.data.collaborateur
      totalChargeSalaire.value = res.data.totalChargeSalaire

    })
    .finally(() => {
      isCostLoading.value = false
    })
}

let exportExcelClass = computed(() => {
  return (
    axiosIns.defaults.baseURL +
      "exportcostClasses?site=" +
      site.value +
      "&cycle=" +
      cycle.value +
      "&niveau=" +
      niveau.value +
      "&exportExcel=" +
      "export"
  )

})
</script>

<template>
  <div v-if="authorised==true">
    <VCard
      style="height: 100px; padding: 10px"
      class="mb-3 sticky-nav"
    >
      <VRow class="align-items-center">
        <VCol
          v-if="loaded"
          cols="5"
          md="5"
          sm="2"
        >
          <h2 class="text-h5 pl-3">
            Rentabilité des classes
          </h2>
        </VCol>

        <VCol
          v-if="loaded"
          cols="2"
          md="2"
          sm="2"
        >
          <VSelect
            v-model="site"
            :items="sites"
            item-title="label"
            item-value="id"
            label="Sites"
          />
        </VCol>

        <VCol
          v-if="loaded"
          cols="12"
          md="2"
        >
          <VSelect
            v-model="cycle"
            :items="cycles"
            item-title="label"
            item-value="id"
            label="Cycles"
            @change="getNiveaux"
          />
        </VCol>

        <VCol
          v-if="loaded"
          cols="12"
          md="2"
        >
          <VSelect
            v-model="niveau"
            :items="niveaux"
            label="Niveaux"
          />
        </VCol>

        <VCol
          v-if="loaded"
          cols="1"
          md="1"
          sm="1"
        >
          <VBtn
            @click="searchCost"
          >
            <VIcon
              size="28"
              icon="tabler-search"
            />
          </VBtn>
        </VCol>
      </VRow>
    </VCard>
    <VCard
      style="height: 100px; padding: 10px"
      class="mb-3 sticky-nav"
    >
      <VRow class="d-flex flex-row-reverse pa-5">
        <VBtn
          link
          :href="depenses"
          target="_blank"
          class="ml-5 bgGold"
        >
          Suivi des dépenses &emsp;
          <VIcon
            size="28"
            icon="tabler-businessplan"
          />
        </VBtn>


        <VBtn
          link
          class="bgInfo"
          :href="collaborateur"
          target="_blank"
        >
          Paramétrage des salaires &emsp;
          <VIcon
            size="28"
            icon="tabler-user"
          />
        </VBtn>
      </VRow>
    </VCard>

    <VCard
      v-if="loaded"
      style="padding: 10px"
      class="mb-3 sticky-nav mt-3"
    >
      <VRow
        v-if="isCostLoading"
        class="align-items-center"
      >
        <VCol
          cols="12"
          lg="12"
          style="position: relative; height: 50vh"
        >
          <div class="loading">
            <div class="effect-1 effects" />
            <div class="effect-2 effects" />
            <div class="effect-3 effects" />
          </div>
        </VCol>
      </VRow>

      <VTable
        v-if="!isCostLoading "
        class="text-no-wrap invoice-list-table"
        height="500px"
        fixed-header
      >
        <thead class="text-uppercase">
          <tr>
            <th
              colspan="1"
              class="text-center"
            />
            <th
              colspan="1"
              class="text-center"
            />
            <th
              colspan="1"
              class="text-center"
            />
            <th
              colspan="1"
              class="text-center"
            />
            <th
              colspan="3"
              class="text-center"
            >
              Charges salariales
            </th>
            <th
              colspan="1"
              class="text-center"
            />
            <th
              colspan="3"
              class="text-center"
            >
              Dépenses
            </th>
            <th
              colspan="1"
              class="text-center"
            />
          </tr>
          <tr>
            <th
              v-for="(title, index) in costs.header"
              :key="index"
              scope="col"
              class="text-center sticky-column"
            >
              {{ title }}
            </th>
          </tr>
        </thead>
        <tbody>
          <tr
            v-for="(classe, index) in costs.body"
            :key="index"
          >
            <td
              v-for="(value, key) in classe"
              :key="key"
              style="text-align: center"
            >
              <span v-html="value" />
            </td>
          </tr>
        </tbody> 
        <tfoot v-show="costs.body.length == 0">
          <tr>
            <td
              colspan="8"
              class="text-center text-body-1 text-error"
            >
              Aucune donnée disponible, essayez de rechercher avec un niveau
            </td>
          </tr>
        </tfoot>
      </VTable>
      <VCard
        v-if="costs.body.length > 0 && authorised"
        class=" v-btn v-btn--elevated v-theme--dark bg-success v-btn--density-default v-btn--size-default v-btn--variant-elevated text-center w-25 export"
      >
        <a
          :href="exportExcelClass"
        >
          <VIcon
            size="28"
            icon="tabler-file-spreadsheet"
            class="text-white"
          />
        </a>
      </VCard>
    </VCard>

    <VCard
      v-if="false && loaded && !isCostLoading"
      style="padding: 50px"
      class="mb-3 sticky-nav mt-3 p-4"
    >
      <VRow class="align-items-center p-2">
        <div
          class="d-flex"
          style="width: 100%; justify-content: space-evenly"
        >
          <span class="font-bold"> CA mensuel = {{ caMensuel }} </span>
          <span class="font-bold">
            Total Charges salariales = {{ totalChargeSalaire }}
          </span>
        </div>
      </VRow>
    </VCard>
  </div>
</template>

<style  scoped>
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
  background-color: #e9e9e9;
  box-shadow: inset 0 0 1px rgba(0, 0, 0, 30%);
}
th {
  border: 0.25px solid #ccc5c5 !important;
}
td {
  border: 0.25px solid #ccc5c5 !important;
}

table thead tr th:first-of-type {
  /* Your styles here */
  position: sticky;
  left: 0;
  background-color: white; /* Ensure background color to avoid overlap issues */
  z-index: 2323 !important; /* Make sure it stays above other columns */
}
table tbody tr td:first-of-type {
  /* Your styles here */
  margin: 30px;
  position: sticky;
  left: 0;
  background-color: #2f3349;
  z-index: 2320 !important; /* Make sure it stays above other columns */
}
.export{
  margin: 30px;
  position: sticky;
  left: 100%;
  bottom: 0;
  background-color: #2f3349;
  z-index: 2323 !important;
  width: min-content;
  padding: 5px;
  text-decoration: none;
  color: white ;
}
.bgGold{
  background-color: #cfb315 !important;
}
.bgInfo{
  background-color: #29B6F6 !important;
}
</style>

<style lang="scss" scoped>
@use "@core/scss/template/libs/apex-chart.scss";
</style>
