<script setup>
import axiosIns from "@/plugins/axios"
import LostObjectChart from '@/views/analytics/lostobject/LostObjectChart.vue'
import { ref, watch } from "vue"
import { useRouter } from 'vue-router'
import ImgEmpty from '../components/imgEmpty.vue'

const router = useRouter()


//data of site
const base_path = document
  .querySelector("meta[name=base_path]")

console.log(base_path)

const sites = ref([])
let selectedSite = ref()
const objectFound = ref(0)
const objectRendu = ref()
const objectAttent = ref()
const parentSuccess = ref()
const listingParent = ref()
const seriesLabelofLost = ref([])
const seriesValuesofLost = ref([])
const objectGroupBy = ref()
const foundLink = ref()
const loaded = ref(false)

const lostObjectType = {
  clothes: "tabler-shirt",
  watche: "tabler-device-watch-stats",
  fourniture: "tabler-notebook",
  spoon: "tabler-bowl-spoon",
  device: "tabler-devices",
}

const chartJsCustomColors = {
  white: "#fff",
  yellow: "#ffe802",
  primary: "#836af9",
  areaChartBlue: "#2c9aff",
  barChartYellow: "#ffcf5c",
  polarChartGrey: "#4f5d70",
  polarChartInfo: "#299aff",
  lineChartYellow: "#d4e157",
  polarChartGreen: "#28dac6",
  lineChartPrimary: "#9e69fd",
  lineChartWarning: "#ff9800",
  horizontalBarInfo: "#26c6da",
  polarChartWarning: "#ff8131",
  scatterChartGreen: "#28c76f",
  warningShade: "#ffbd1f",
  areaChartBlueLight: "#84d0ff",
  areaChartGreyLight: "#edf1f4",
  scatterChartWarning: "#ff9f43",
}

const listing = [
  {
    key: 0,
    type: "Fournitures scolaires",
    name: 'yassine MESBAHI',
    date: "2024/02/01",
  },
  {
    key: 0,
    type: "Vêtements",
    name: 'yassine MESBAHI',
    date: "2024/02/01",
  },
  {
    key: 0,
    type: "Electronique",
    name: 'yassine MESBAHI',
    date: "2024/02/01",
  },
  {
    key: 0,
    type: "Les ustensiles",
    name: 'yassine MESBAHI',
    date: "2024/02/01",
  },
]

watch(
  async () => selectedSite.value,
  async (newVs, oldVs) => {
    if (newVs != oldVs) {
      getData(selectedSite.value)
    }

  })

function getData(site) {
  loaded.value = false

  let getUrl = "lostobject/"
  if (site) {
    getUrl = "/lostobject?site=" + selectedSite.value
  }
  axiosIns
    .get(getUrl)
    .then(res => {

      if (res.data.authorised === false) {
        router.push("/")
      }
      seriesLabelofLost.value = []
      seriesValuesofLost.value = []
      objectFound.value = 0

      const allData = res.data

      objectRendu.value = allData.lostObjectRendu
      objectAttent.value = allData.lostObjectAttent
      foundLink.value = allData.linkFound

      // objectFound.value = parseInt(objectRendu.value) + parseInt(objectAttent.value)
      console.log("found", objectFound.value)
      parentSuccess.value = allData.parentSuccess
      listingParent.value = allData.objRenduParentList

      // sites.value = allData.sites;
      objectGroupBy.value = allData.lostObjectGroupBy
      console.log("aaaaaaa", seriesLabelofLost.value)
      objectGroupBy.value.forEach(element => {
        seriesLabelofLost.value.push(element.Label)
        seriesValuesofLost.value.push(parseInt(element.total))
        objectFound.value += parseInt(element.total)
      })
      console.log("found", objectFound.value)

    }).catch(err => {
      console.log(err)
    })

  loaded.value = true
}

async function getSites() {
  let res = await axiosIns
    .get('getSites')
  const allData = res.data

  sites.value = allData.sites
}


onMounted(async () => {
  getData()
  await getSites()
})
</script>

<template>
  <div>
    <VRow>
      <VCol v-if="sites.length > 1">
        <div class="d-flex flex-row justify-end ms-16 ">
          <div class="w-25">
            <VSelect v-model="selectedSite" label="Sites" :items="sites" class="w-10" clearable />
          </div>
        </div>
      </VCol>
    </VRow>
    <div v-if="loaded">
      <VRow class="mt-6">
        <VCol>
          <VCard cols="3" :style="{borderBottom: '5px solid #f6b749'}">
            <VCardItem>
              <VCardTitle class="text-h4 mb-4 ">
                <div class="d-flex justify-space-between align-center">
                  <span>{{ objectFound }}</span>
                  <span>
                    <VAvatar color="#f6b749" variant="tonal" size="42">
                      <VIcon size="28" icon="tabler-jacket" />
                    </VAvatar>
                  </span>
                </div>
              </VCardTitle>
              <VCardTitle class="text-h5 pt-4">
                Objets trouvés
              </VCardTitle>
            </VCardItem>
          </VCard>
        </VCol>
        <VCol>
          <VCard cols="3" :style="{borderBottom: '5px solid #35DC08'}">
            <VCardItem>
              <VCardTitle class="text-h4 mb-4 ">
                <div class="d-flex justify-space-between align-center">
                  <span>{{ objectRendu }}</span>
                  <span>
                    <VAvatar color="#35DC08" variant="tonal" size="42">
                      <VIcon size="28" icon="tabler-circle-check-filled" />
                    </VAvatar>
                  </span>
                </div>
              </VCardTitle>
              <VCardTitle class="text-h5 pt-4">
                Objets récupérés
              </VCardTitle>
            </VCardItem>
          </VCard>
        </VCol>
        <VCol>
          <VCard cols="3" :style="{borderBottom: '5px solid #00abfb'}">
            <VCardItem>
              <VCardTitle class="text-h4 mb-4 ">
                <div class="d-flex justify-space-between align-center" >
                  <span>{{ objectAttent }}</span>
                  <span>
                    <VAvatar color="#00abfb" variant="tonal" size="42">
                      <VIcon size="28" icon="tabler-hourglass-high" />
                    </VAvatar>
                  </span>
                </div>
              </VCardTitle>
              <VCardTitle class="text-h5 pt-4">
                En attente de récupération
              </VCardTitle>
            </VCardItem>
          </VCard>
        </VCol>
        <VCol>
          <VCard cols="3" :style="{borderBottom: '5px solid #35D5E2'}">
            <VCardItem>
              <VCardTitle class="text-h4 mb-4 ">
                <div class="d-flex justify-space-between align-center">
                  <span>{{ parentSuccess }}</span>
                  <span>
                    <VAvatar color="#35D5E2" variant="tonal" size="42">
                      <VIcon size="28" icon="tabler-mood-check" />
                    </VAvatar>
                  </span>
                </div>
              </VCardTitle>
              <VCardTitle class="text-h5 pt-4">
                Parents Satisfaits
              </VCardTitle>
            </VCardItem>
          </VCard>
        </VCol>
      </VRow>
      <VRow class="mt-5">
        <VCol class="heightCard">
          <VCard cols="6" class="heightCard">
            <VCardItem>
              <VCardTitle class="text-h5 pb-5">
                Objets perdus par catégorie
              </VCardTitle>
              <VCardText>
                <LostObjectChart v-if="seriesValuesofLost.length > 0" :colors="chartJsCustomColors"
                  :series-values="seriesValuesofLost" :series-labels="seriesLabelofLost" />
                <div v-else style="height: 382px">
                  <ImgEmpty />
                </div>
              </VCardText>
            </VCardItem>
          </VCard>
        </VCol>
        <VCol>
          <VCard cols="6" class="heightCard">
            <VCardItem>
              <VCardTitle class="text-h5 pb-5">
                Dérniers objets récupérés
              </VCardTitle>
              <div v-if="listingParent && listingParent.length > 0 ? true : false" class="mt-3 ">
                <div class="scrool2">
                  <VRow v-for="item in listingParent" :key="item" class="align-center">
                    <VCol cols="1">
                      <span>
                        <VAvatar color="#35DC08" variant="tonal" size="42">

                          <VIcon size="28" :icon="item.icon" />
                        </VAvatar>
                      </span>
                    </VCol>
                    <VCol cols="4" class="white ">
                      {{ item.Type }}
                    </VCol>
                    <VCol cols="4">
                      {{ item.Parent }}
                    </VCol>
                    <VCol cols="3">
                      {{ item.Date }}
                    </VCol>
                  </VRow>
                </div>
                <VRow>
                  <VCol cols="12" class="d-flex justify-center pt-7">
                    <VBtn link :href="foundLink" target="_blank">
                      Afficher plus &emsp;
                      <VIcon size="28" icon="tabler-trending-up" />
                    </VBtn>
                  </VCol>
                </VRow>
              </div>

              <div v-else style="height: 382px">
                <ImgEmpty />
              </div>
            </VCardItem>
          </VCard>
        </VCol>
      </VRow>
    </div>
    <div v-else class="d-flex align-center justify-center pa-5">
      <v-progress-circular color="primary" indeterminate></v-progress-circular>
    </div>
  </div>
</template>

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
  background-color: #e9e9e9;
  box-shadow: inset 0 0 1px rgba(0, 0, 0, 30%);
}
</style>

<style scoped>
.w-0 {
  width: 25%;
}

.heightCard {
  height: 550px !important;
}

.scrool {
  overflow-y: auto;
  overflow-x: auto;
  height: 450px !important;
}

.scrool2 {
  overflow-y: auto;
  overflow-x: auto;
  height: 400px !important;
}

* {
  scrollbar-width: none;
  scrollbar-color: rgb(54, 54, 54) rgb(150, 149, 148);
}

/* Works on Chrome, Edge, and Safari */
*::-webkit-scrollbar {
  width: 12px;
}

*::-webkit-scrollbar-track {
  background: rgb(109, 108, 105);
}

*::-webkit-scrollbar-thumb {
  background-color: blue;
  border-radius: 20px !important;
  border: 3px solid rgb(95, 95, 95) !important;
}
</style>