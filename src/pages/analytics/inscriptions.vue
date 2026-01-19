<script setup>
import axiosIns from "@/plugins/axios"
import CrmInsByPeriodHor from "@/views/analytics/crm/CrmInsByPeriodHor.vue"
import InsByLevelChartJsHorizontalBarChart from "@/views/analytics/inscriptions/InsByLevelChartJsHorizontalBarChart.vue"
import InsChartJsBarChart from "@/views/analytics/inscriptions/InsChartJsBarChart.vue"
import InsChartJsPolarAreaChart from "@/views/analytics/inscriptions/InsChartJsPolarAreaChart.vue"
import InsReinsChartJsHorizontalBarChart from "@/views/analytics/inscriptions/InsReinsChartJsHorizontalBarChart.vue"
import InsReinsChartJsVerticalBarChart from "@/views/analytics/inscriptions/InsReinsChartJsVerticalBarChart.vue"
import InsReinsComparaison from "@/views/analytics/inscriptions/InsReinsComparaison.vue"
import InscriptionsCountCharts from "@/views/analytics/inscriptions/InscriptionsCountCharts.vue"
import ProspectsCountCharts from "@/views/analytics/inscriptions/ProspectsCountCharts.vue"
import ReinsInsTotalCountCharts from "@/views/analytics/inscriptions/ReinsInsTotalCountCharts.vue"
import ReinscriptionsCountCharts from "@/views/analytics/inscriptions/ReinscriptionsCountCharts.vue"
import ErrorAutorisation from "@/pages/analytics/errorAutorisation.vue"
import { useRouter } from 'vue-router'
import ImgEmpty from "@/pages/components/ImgEmpty.vue"

const router = useRouter()

const chartJsCustomColors = {
  polarChartInfo: "#299aff",
  scatterChartGreen: "#28c76f",
  white: "#fff",
  primary: "#836af9",
  areaChartBlue: "#2c9aff",
  barChartYellow: "#ffcf5c",
  polarChartGrey: "#4f5d70",
  yellow: "#ffe802",
  lineChartYellow: "#d4e157",
  polarChartGreen: "#28dac6",
  lineChartPrimary: "#9e69fd",
  lineChartWarning: "#ff9800",
  horizontalBarInfo: "#26c6da",
  polarChartWarning: "#ff8131",
  warningShade: "#ffbd1f",
  areaChartBlueLight: "#84d0ff",
  areaChartGreyLight: "#edf1f4",
  scatterChartWarning: "#ff9f43",
}

const inscriptionsreinscriptionsCount = ref(0)
const selectedPromo = ref()
const promotions = ref([])
const promotion = ref("")
const reinscriptionsPourcentage = ref(0)
const last_promotion = ref("")
const inscriptionsCount = ref(0)
const loaded = ref(false)
const reinscriptionsCount = ref(0)
const reinscriptionsTPourcentage = ref(0)
const pourcentage = ref("")
const prospects = ref(0)
const departs = ref(0)
let data_anl = []
let data_anl_2 = []
let seriesValues = ref([])
let level_reins_count = ref([])
let level_ins_count = ref([])
let level_ins_labels = ref([])
let levels_ins_labels = []
let levels_ins_count = ref([])
let level_ins_labels_com = [""]
let ins_count_com = ref([])
let reins_count_com = ref([])
let sites = ref([])
let site = ref()
const promo_actl = ref("")
const promo_preced = ref("")
let levels_ins_labelsWithcount = ref([])
let titleCompare = ref("")
// ############################################
let total_inscriptions = ref(0)
// ############################################
let dataSates = ref({})
let compareLastYear = ref({})
let inscription_by_week = ref([])
let weeks = []
let ins = []
let reins = []

let hasAutorisation = ref(true)

function checkAutorisation() {
  axiosIns
    .get("checkAutorisation/")
    .then(res => {
      if (res.data.authorised) {
        hasAutorisation.value = true
        router.push("/analytics/" + res.data.authorised)
      } else {
        hasAutorisation.value = false
        // setTimeout(() => {
        //   hasAutorisation.value = false
        //   window.location.href = document
        //     .querySelector("meta[name=school]")
        //     .getAttribute("content")
        // }, 4000)
      }
    }).catch(err => {
      console.log(err)
    })
}



// #############
let cycleLabels = ref([])
let compareExist = ref(false)
function getData(link = "inscriptions/") {
  loaded.value = false
  axiosIns
    .get(link)
    .then(res => {

      // inscriptionsCount.value = res.data.insc

      // for (let i = 0; i < res.data.days.length; i++) {
      //   weeks.push(res.data.days[i])
      //   ins.push(res.data.ins[i])
      //   reins.push(res.data.rein[i])
      // }

      promotion.value = res.data.promotion
      last_promotion.value = res.data.last_pormo
      inscriptionsreinscriptionsCount.value = res.data.total
      reinscriptionsPourcentage.value = res.data.poucentage_evolution
      inscriptionsCount.value = res.data.inscriptions
      reinscriptionsCount.value = res.data.reinscriptons
      prospects.value = res.data.nonreinscrit
      pourcentage.value = res.data.poucentage_degat
      departs.value = res.data.departs
      //  ####### chart 1 ####### 
      dataSates.value = {
        labels: ["Inscriptions", "Ré-inscriptions"],
        datasets: [
          {
            borderWidth: 0,
            data: [inscriptionsCount.value, reinscriptionsCount.value],
            backgroundColor: [
              chartJsCustomColors.primary,
              chartJsCustomColors.yellow,
              chartJsCustomColors.polarChartWarning,
              chartJsCustomColors.polarChartInfo,
              chartJsCustomColors.polarChartGrey,
              chartJsCustomColors.polarChartGreen,
            ],
          },
        ],
      }

      //  ####### chart 2 ####### 
      compareExist.value = false

      if (res.data.inscription_last_promo != 0 || reinscriptionsCount.value != 0) {
        compareExist.value = true
      }

      compareLastYear.value = {
        labels: ["Effectif", "réinscriptions"],
        datasets: [
          {
            borderWidth: 0,
            data: [res.data.inscription_last_promo, reinscriptionsCount.value],
            backgroundColor: [
              chartJsCustomColors.areaChartBlueLight,
              chartJsCustomColors.lineChartWarning,
              chartJsCustomColors.horizontalBarInfo,
              chartJsCustomColors.polarChartGreen,
            ],
          },
        ],
      }
      console.log("compareLastYear", compareLastYear.value)
      titleCompare.value = "Effectif (" + last_promotion.value.label + ") réinscriptions (" + promotion.value.label + ")"

      //  ####### chart 3 ##############
      seriesValues.value = Object.values(res.data.ins_by_cycle)
      cycleLabels.value = Object.values(res.data.cycleLabels)

      //  ####### chart 4 ##############
      level_ins_labels.value = Object.values(res.data.comparelevels.labels)
      level_reins_count.value = Object.values(res.data.comparelevels.level_reins_count)
      level_ins_count.value = Object.values(res.data.comparelevels.level_ins_count)
      
      //  ############# chart 5 ##########
      levels_ins_count.value = Object.values(res.data.totalBylevels['data'])
      levels_ins_labelsWithcount.value = Object.values(res.data.totalBylevels['labels'])
      console.log(levels_ins_labelsWithcount.value)
      //  ############# chart 6 ##########
      inscription_by_week.value = res.data.inscription_by_week
      console.log('inscription_by_week', inscription_by_week.value)
    })
    .catch(err => {
      console.log(err)
    }).finally(() => {
      loaded.value = true
    })

}

let filterLoaded = ref(false)
onMounted(async () => {
  getPromotions()
  getSites()
  checkAutorisation()
  filterLoaded.value = true
  getData()
})
watch(selectedPromo, (first, second) => {
  let link = "/inscriptions?promo=" + selectedPromo.value + "&site=" + site.value
  getData(link)

})
watch(site, (first, second) => {
  let link = "/inscriptions?promo=" + selectedPromo.value + "&site=" + site.value
  getData(link)
})


async function getPromotions() {

  let res = await axiosIns
    .get('getPromotions')
  const allData = res.data

  promotions.value = allData.promotions
}
async function getSites() {
  let res = await axiosIns
    .get('getSites')
  const getSites = res.data
  sites.value = getSites.sites
}
</script>

<template>
  <div v-if="hasAutorisation">

    <VRow>
      <VCol v-if="filterLoaded" cols="12" md="12" class="d-flex justify-end">
        <VCol v-if="filterLoaded && sites.length > 1 " cols="12" md="4" sm="6" lg="3">
          <VSelect v-model="site" clearable :items="sites" label="Sites" />
        </VCol>
        <VCol v-if="filterLoaded" cols="12" md="4" sm="6" lg="3">
          <VSelect v-model="selectedPromo" :items="promotions" label="Promotion" />
        </VCol>
      </VCol>
    </VRow>
    <VRow>
      <VCol cols="12" class="mt-5">
        <div v-if="!loaded" class="d-flex align-center justify-center">
          <v-progress-circular :size="30" color="primary" indeterminate></v-progress-circular>
        </div>
      </VCol>
    </VRow>
    <VRow v-if="loaded">
      <!-- ################## dev ################ -->
      <VCol v-if="true" cols="12" md="4" sm="6" lg="3">
        <ReinsInsTotalCountCharts :inscriptionsreinscriptions-count="inscriptionsreinscriptionsCount"
          :promotion="promotion" :last-promotion="last_promotion"
          :reinscriptions-pourcentage="reinscriptionsPourcentage" />
      </VCol>
      <!-- ######################################## -->
      <VCol v-if="loaded" cols="12" md="4" sm="6" lg="3">
        <InscriptionsCountCharts :promotion="promotion" :inscriptions-count="inscriptionsCount" />
      </VCol>

      <VCol v-if="loaded" cols="12" md="4" sm="6" lg="3">
        <ReinscriptionsCountCharts :promotion="promotion" :reinscriptions-count="reinscriptionsCount" />
      </VCol>
      <VCol v-if="loaded" cols="12" md="4" sm="6" lg="3">
        <ProspectsCountCharts :promotion="promotion" :prospects="prospects" :pourcentage="pourcentage"
          :departs="departs" />
      </VCol>

      <!-- 👉 Average Skills Polar Area Chart -->



      <!--  -->
      <VCol v-if="loaded" cols="12" md="6">
        <VCard style="height: 500px" title="Comparaison des nouvelles inscriptions et réinscriptions">
          <VCardText>
            <InsChartJsPolarAreaChart v-if="dataSates" :dataanl="dataSates" :colors="chartJsCustomColors" />
            <div v-else style="height: 382px">
              <ImgEmpty />
            </div>
          </VCardText>
        </VCard>
      </VCol>



      <!-- Effectif (2021/2022) réinscriptions (2024/2025)-->
      <VCol v-if="loaded" cols="12" md="6">
        <VCard style="height: 500px" :title="titleCompare">
          <VCardText v-if="compareExist">
            <InsChartJsPolarAreaChart v-if="compareExist" :dataanl="compareLastYear" :colors="chartJsCustomColors" />
          </VCardText>
          <VCardText v-else>
            <ImgEmpty style="height: 300px" />
          </VCardText>
        </VCard>
      </VCol>



      <!-- 👉 Latest Statistics -->
      <VCol v-if="loaded" cols="12" md="12">
        <VCard>
          <VCardItem class="d-flex flex-wrap justify-space-between gap-4">
            <VCardTitle>Effectif par Cycle</VCardTitle>
          </VCardItem>
          <VCardText>
            <InsChartJsBarChart v-if="loaded && seriesValues && cycleLabels" :colors="chartJsCustomColors"
              :cycle-labels="cycleLabels" :series-values="seriesValues" style="height: 400px" />
            <div v-else style="height: 450px">
              <ImgEmpty />
            </div>
          </VCardText>
        </VCard>
      </VCol>


      <!-- 👉 Balance Horizontal Bar Chart -->
      <VCol v-if="loaded" cols="12" md="12">
        <VCard>
          <VCardItem class="d-flex flex-wrap justify-space-between gap-4">
            <VCardTitle>Nouvelles inscriptions et réinscriptions par niveau</VCardTitle>
          </VCardItem>
          <VCardText>
            <InsReinsChartJsHorizontalBarChart v-if="loaded" :colors="chartJsCustomColors"
              :level-ins-count="level_ins_count" :level-reins-count="level_reins_count"
              :level-ins-labels="level_ins_labels" style="height: 500px" />
            <div v-else style="height: 450px">
              <ImgEmpty />
            </div>
          </VCardText>
        </VCard>
      </VCol>

      <!-- 👉 Balance Horizontal Bar Chart -->
      <VCol v-if="loaded" cols="12" md="12">
        <VCard>
          <VCardItem class="d-flex flex-wrap justify-space-between gap-4">
            <VCardTitle>Total des effectifs par niveaux </VCardTitle>
          </VCardItem>
          <VCardText>
            <InsByLevelChartJsHorizontalBarChart v-if="levels_ins_count.length > 0"
              :colors="chartJsCustomColors" :level-ins-count="levels_ins_count"
              :level-ins-labels="levels_ins_labelsWithcount" style="height: 500px" />
            <div v-else style="height: 382px">
              <ImgEmpty />
            </div>
          </VCardText>
        </VCard>
      </VCol>



      <!-- 👉 Latest Statistics -->


      <VCol cols="12">
        <VCard title="Inscriptions et réinscriptions par semaine">
          <VCardText v-if="loaded">
            <CrmInsByPeriodHor :colors="chartJsCustomColors" :inscription-by-week="inscription_by_week" />
          </VCardText>
          <VCardText v-else style="height: 382px">
            <ImgEmpty />
          </VCardText>
        </VCard>
      </VCol>

        <VCol v-if="loaded" cols="12" md="12">
          <VCard>
            <VCardItem class="d-flex flex-wrap justify-space-between gap-4">
              <VCardTitle>
                Inscriptions et réinscriptions pour les 30 derniers jours
              </VCardTitle>
            </VCardItem>
            <VCardText>
              <InsReinsChartJsVerticalBarChart :promo="selectedPromo" :site="site" :colors="chartJsCustomColors" />
            </VCardText>
          </VCard>
        </VCol>
        <!-- 👉 Statistics Line Chart  -->
      <div v-if="false">

        <VCol v-if="!loaded" cols="12" lg="12" style="position: relative; height: 80vh">
          <div class="loading">
            <div class="effect-1 effects" />
            <div class="effect-2 effects" />
            <div class="effect-3 effects" />
          </div>
        </VCol>
      </div>
    </VRow>
  </div>

  <div v-else>
    <ErrorAutorisation></ErrorAutorisation>
  </div>

</template>
