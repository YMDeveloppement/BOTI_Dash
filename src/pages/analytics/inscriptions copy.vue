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

const router = useRouter()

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
let seriesValues = []
let level_reins_count = []
let level_ins_count = []
let level_ins_labels = []
let levels_ins_labels = []
let levels_ins_count = []
let level_ins_labels_com = [""]
let ins_count_com = ref([])
let reins_count_com = ref([])
let sites = ref([])
let site = ref()
const promo_actl = ref("")
const promo_preced = ref("")
let levels_ins_labelsWithcount = []
let titleCompare = ""
// ############################################
let total_inscriptions = ref(0)
// ############################################
let dataSates = {
  labels: ["Inscriptions", "Ré-inscriptions"],
  datasets: [
    {

      borderWidth: 0,

      data: data_anl,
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

let compareLastYear = {
  labels: ["Effectif", "réinscriptions"],
  datasets: [
    {
      borderWidth: 0,
      data: data_anl_2,
      backgroundColor: [
        chartJsCustomColors.areaChartBlueLight,
        chartJsCustomColors.lineChartWarning,
        chartJsCustomColors.horizontalBarInfo,
        chartJsCustomColors.polarChartGreen,
      ],
    },
  ],
}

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
let lastPromotion = ref(null)

function getData(){
  loaded.value = false
  axiosIns
    .get("inscriptions/")
    .then(res => {

      inscriptionsCount.value = res.data.insc

      for (let i = 0; i < res.data.days.length; i++) {
        weeks.push(res.data.days[i])
        ins.push(res.data.ins[i])
        reins.push(res.data.rein[i])
      }

      promotion.value = res.data.promotion
      lastPromotion.value = res.data.lastPromotion
      inscriptionsreinscriptionsCount.value = res.data.total

      promo_actl.value = res.data.last_promotion ? ((res.data.last_promotion.split("/")[0].substring(2) + "/" + res.data.last_promotion.split("/")[1].substring(2))) : null
      promo_preced.value = ((res.data.promotion.split("/")[0].substring(2) + "/" + res.data.promotion.split("/")[1].substring(2)))
      titleCompare = "Effectif (" + promo_actl.value + ") et réinscriptions (" + promo_preced.value + ")"
      
      reinscriptionsPourcentage.value = res.data.pourcentage
      last_promotion.value = res.data.last_promotion
      reinscriptionsCount.value = res.data.count_reinscriptions

      departs.value = res.data.departs
      prospects.value = res.data.leads
      pourcentage.value = res.data.pourcentage_prospet
      data_anl.push(res.data.insCount, res.data.reinsCount)
      ins_count_com.value.push(res.data.insLastYearCount)
      reins_count_com.value.push(res.data.reinsCount)
      data_anl_2.push(res.data.reinsCount, res.data.insLastYearCount)
      compareLastYear = {
        labels: ["réinscriptions", "Effectif"],
        datasets: [
          {
            borderWidth: 0,
            data: data_anl_2,
            backgroundColor: [
              chartJsCustomColors.areaChartBlueLight,
              chartJsCustomColors.lineChartWarning,
              chartJsCustomColors.horizontalBarInfo,
              chartJsCustomColors.polarChartGreen,
            ],
          },
        ],
      }

      seriesValues.push(
        res.data.cycles[0].inscriptions + res.data.cycles[0].reinscriptions,
      )
      seriesValues.push(
        res.data.cycles[1].inscriptions + res.data.cycles[1].reinscriptions,
      )
      seriesValues.push(
        res.data.cycles[2].inscriptions + res.data.cycles[2].reinscriptions,
      )
      seriesValues.push(
        res.data.cycles[3].inscriptions + res.data.cycles[3].reinscriptions,
      )

      res.data.ins_level.forEach(element => {
        level_ins_count.push(element)

      })
      res.data.reins_level.forEach(element => {
        level_reins_count.push(element)

      })
      res.data.label_level.forEach(element => {
        level_ins_labels.push(element)

      })

      Object.values(res.data.all_levels).forEach(element => {
        levels_ins_count.push(element)

      })
      level_ins_labels.forEach((element, index) => {

        levels_ins_labelsWithcount.push(element + "(" + levels_ins_count[index] + ")")

      })

      levels_ins_labels = level_ins_labels
      loaded.value = true

      selectedPromo.value = res.data.promo_actl

    })
    .catch(err => {
      console.log(err)
    }).finally(()=>{
      loaded.value = true

    })

}


onMounted(async () => {
  getPromotions()
  getSites()
  checkAutorisation()
  getData()
})


watch(


  async () => selectedPromo.value,
  async (first, second) => {
    if (first && second && first != second) {
      let link = "/inscriptions_?promo=" + selectedPromo.value + "&site=" + site.value
      await axiosIns
        .get(link)
        .then(res => {
          loaded.value = false
          data_anl_2 = []

          // sites = []
          data_anl = []
          ins_count_com.value = []
          reins_count_com.value = []
          seriesValues = []
          level_ins_labels = []
          level_ins_count = []
          level_reins_count = []
          levels_ins_labels = []
          levels_ins_count = []
          weeks = []
          ins = []
          reins = []
          levels_ins_labelsWithcount = []

          departs.value = res.data.departs
          inscriptionsCount.value = 0
          inscriptionsreinscriptionsCount.value = 0

          inscriptionsCount.value = res.data.insc

          // for (let i = 0; i < res.data.sites.length; i++) {
          //   sites.push(res.data.sites[i].text)
          // }
          promo_actl.value = ((res.data.last_promotion.split("/")[0].substring(2) + "/" + res.data.last_promotion.split("/")[1].substring(2)))
          promo_preced.value = ((res.data.promotion.split("/")[0].substring(2) + "/" + res.data.promotion.split("/")[1].substring(2)))
          titleCompare = "Effectif (" + promo_actl.value + ") et réinscriptions (" + promo_preced.value + ")"
          for (let i = 0; i < res.data.days.length; i++) {
            weeks.push(res.data.days[i])
            ins.push(res.data.ins[i])
            reins.push(res.data.rein[i])
          }

          inscriptionsreinscriptionsCount.value = res.data.total
          promotion.value = res.data.promotion
          reinscriptionsPourcentage.value = res.data.pourcentage
          last_promotion.value = res.data.last_promotion
          reinscriptionsCount.value = res.data.count_reinscriptions
          prospects.value = res.data.leads
          pourcentage.value = res.data.pourcentage_prospet

          data_anl.push(res.data.insCount, res.data.reinsCount)

          data_anl_2.push(res.data.count_reinscriptions, res.data.insLastYearCount)
          compareLastYear = {
            labels: ["réinscriptions", "Effectif"],
            datasets: [
              {
                borderWidth: 0,
                data: data_anl_2,
                backgroundColor: [
                  chartJsCustomColors.areaChartBlueLight,
                  chartJsCustomColors.lineChartWarning,
                  chartJsCustomColors.horizontalBarInfo,
                  chartJsCustomColors.polarChartGreen,
                ],
              },
            ],
          }
          console.log("éééééééééé", compareLastYear)
          dataSates = {
            labels: ["Inscriptions", "Ré-inscriptions"],
            datasets: [
              {
                borderWidth: 0,
                label: "Population (millions)",

                data: data_anl,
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

          ins_count_com.value.push(res.data.insLastYearCount)
          reins_count_com.value.push(res.data.reinsCount)
          seriesValues.push(
            res.data.cycles[0].inscriptions + res.data.cycles[0].reinscriptions,
          )
          seriesValues.push(
            res.data.cycles[1].inscriptions + res.data.cycles[1].reinscriptions,
          )
          seriesValues.push(
            res.data.cycles[2].inscriptions + res.data.cycles[2].reinscriptions,
          )
          seriesValues.push(
            res.data.cycles[3].inscriptions + res.data.cycles[3].reinscriptions,
          )

          res.data.ins_level.forEach(element => {
            level_ins_count.push(element)

          })
          res.data.reins_level.forEach(element => {
            level_reins_count.push(element)

          })
          res.data.label_level.forEach(element => {
            level_ins_labels.push(element)

          })

          Object.values(res.data.all_levels).forEach(element => {
            levels_ins_count.push(element)

          })

          level_ins_labels.forEach((element, index) => {

            levels_ins_labelsWithcount.push(element + "(" + levels_ins_count[index] + ")")

          })
          console.log(level_ins_labels)
          levels_ins_labels = level_ins_labels
        })
        .catch(err => {
          console.log(err)
        })
      loaded.value = true
    }
  },
)

watch(
  async () => site.value,
  async (first, second) => {
    if (first && second && first != second) {
      let link = "/inscriptions_?promo=" + selectedPromo.value + "&site=" + site.value
      await axiosIns
        .get(link)
        .then(res => {
          loaded.value = false
          data_anl_2 = []

          // sites = []  
          data_anl = []
          ins_count_com.value = []
          reins_count_com.value = []
          seriesValues = []
          level_ins_labels = []
          level_ins_count = []
          level_reins_count = []
          levels_ins_labels = []
          levels_ins_count = []
          weeks = []
          ins = []
          reins = []
          levels_ins_labelsWithcount = []
          promo_actl.value = ((res.data.last_promotion.split("/")[0].substring(2) + "/" + res.data.last_promotion.split("/")[1].substring(2)))
          promo_preced.value = ((res.data.promotion.split("/")[0].substring(2) + "/" + res.data.promotion.split("/")[1].substring(2)))
          titleCompare = "Effectif (" + promo_actl.value + ") et réinscriptions (" + promo_preced.value + ")"
          departs.value = res.data.departs
          inscriptionsCount.value = 0
          reinscriptionsCount.value = 0
          inscriptionsreinscriptionsCount.value = 0

          inscriptionsCount.value = res.data.insc

          // for (let i = 0; i < res.data.sites.length; i++) {
          //   sites.push(res.data.sites[i].text)
          // }

          for (let i = 0; i < res.data.days.length; i++) {
            weeks.push(res.data.days[i])
            ins.push(res.data.ins[i])
            reins.push(res.data.rein[i])
          }

          inscriptionsreinscriptionsCount.value = res.data.total
          promotion.value = res.data.promotion
          reinscriptionsPourcentage.value = res.data.pourcentage
          last_promotion.value = res.data.last_promotion
          reinscriptionsCount.value = res.data.count_reinscriptions
          prospects.value = res.data.leads
          pourcentage.value = res.data.pourcentage_prospet

          data_anl_2.push(res.data.reinsCount, res.data.insLastYearCount)
          compareLastYear = {
            labels: ["réinscriptions", "Effectif"],
            datasets: [
              {
                borderWidth: 0,
                data: data_anl_2,
                backgroundColor: [
                  chartJsCustomColors.areaChartBlueLight,
                  chartJsCustomColors.lineChartWarning,
                  chartJsCustomColors.horizontalBarInfo,
                  chartJsCustomColors.polarChartGreen,
                ],
              },
            ],
          }
          console.log("zzzzzzzzzzz", compareLastYear)
          data_anl.push(res.data.insCount, res.data.reinsCount)

          dataSates = {
            labels: ["Inscriptions", "Ré-inscriptions"],
            datasets: [
              {
                borderWidth: 0,
                label: "Population (millions)",

                data: data_anl,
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

          ins_count_com.value.push(res.data.insLastYearCount)
          reins_count_com.value.push(res.data.reinsCount)
          seriesValues.push(
            res.data.cycles[0].inscriptions + res.data.cycles[0].reinscriptions,
          )
          seriesValues.push(
            res.data.cycles[1].inscriptions + res.data.cycles[1].reinscriptions,
          )
          seriesValues.push(
            res.data.cycles[2].inscriptions + res.data.cycles[2].reinscriptions,
          )
          seriesValues.push(
            res.data.cycles[3].inscriptions + res.data.cycles[3].reinscriptions,
          )


          res.data.ins_level.forEach(element => {
            level_ins_count.push(element)

          })
          res.data.reins_level.forEach(element => {
            level_reins_count.push(element)

          })
          res.data.label_level.forEach(element => {
            level_ins_labels.push(element)

          })

          Object.values(res.data.all_levels).forEach(element => {

            levels_ins_count.push(element)

          })

          level_ins_labels.forEach((element, index) => {

            levels_ins_labelsWithcount.push(element + "(" + levels_ins_count[index] + ")")

          })

          levels_ins_labels = level_ins_labels

        })
        .catch(err => {
          console.log(err)
        })
      console.log('levels_ins_labels', levels_ins_labels)
      loaded.value = true
    }
  },
)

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
  console.log(sites.value)
}
</script>

<template>
  <VRow v-if="hasAutorisation">
    <VCol v-if="loaded" cols="12" md="12" class="d-flex justify-end">
      <VCol v-if="loaded" cols="12" md="4" sm="6" lg="3">
        <VSelect v-model="site" clearable :items="sites" label="Sites" />
      </VCol>
      <VCol v-if="loaded" cols="12" md="4" sm="6" lg="3">
        <VSelect v-model="selectedPromo" :items="promotions" label="Promotion" />
      </VCol>
    </VCol>
    <!-- ################## dev ################ -->
    <VCol v-if="true" cols="12" md="4" sm="6" lg="3">
      <ReinsInsTotalCountCharts :inscriptionsreinscriptions-count="inscriptionsreinscriptionsCount"
        :promotion="promotion" :last-promotion="last_promotion"
        :reinscriptions-pourcentage="reinscriptionsPourcentage" />
    </VCol>
    <!-- ######################################## -->

    <!-- <VCol v-if="loaded" cols="12" md="4" sm="6" lg="3">
      <InscriptionsCountCharts :promotion="promotion" :inscriptions-count="inscriptionsCount" />
    </VCol>

    <VCol v-if="loaded" cols="12" md="4" sm="6" lg="3">
      <ReinscriptionsCountCharts :promotion="promotion" :reinscriptions-count="reinscriptionsCount" />
    </VCol>

    <VCol v-if="loaded" cols="12" md="4" sm="6" lg="3">
      <ProspectsCountCharts :promotion="promotion" :prospects="prospects" :pourcentage="pourcentage"
        :departs="departs" />
    </VCol> -->
    <!-- 👉 Average Skills Polar Area Chart -->
    <div v-if="false">
      <VCol v-if="loaded" cols="12" md="6">
        <VCard title="Comparaison des nouvelles inscriptions et réinscriptions">
          <VCardText style="height: 450px">
            <InsChartJsPolarAreaChart v-if="dataSates" :dataanl="dataSates" :colors="chartJsCustomColors" />
            <div v-else style="height: 382px">
              <ImgEmpty />
            </div>
          </VCardText>
        </VCard>
      </VCol>
      <VCol v-if="loaded" cols="12" md="6">
        <VCard :title="titleCompare">
          <VCardText style="height: 450px">
            <InsChartJsPolarAreaChart v-if="compareLastYear" :dataanl="compareLastYear" :colors="chartJsCustomColors" />
            <div v-else style="height: 382px">
              <ImgEmpty />
            </div>
          </VCardText>
        </VCard>
      </VCol>

      <!-- 👉 Latest Statistics -->
      <VCol v-if="loaded" cols="12" md="6">
        <VCard>
          <VCardItem class="d-flex flex-wrap justify-space-between gap-4">
            <VCardTitle>Effectif par Cycle</VCardTitle>
          </VCardItem>
          <VCardText>
            <InsChartJsBarChart v-if="seriesValues" :colors="chartJsCustomColors" :series-values="seriesValues"
              style="height: 400px" />
            <div v-else style="height: 382px">
              <ImgEmpty />
            </div>
          </VCardText>
        </VCard>
      </VCol>

      <!-- 👉 Balance Horizontal Bar Chart -->
      <VCol v-if="loaded" cols="12" md="6">
        <VCard>
          <VCardItem class="d-flex flex-wrap justify-space-between gap-4">
            <VCardTitle>Nouvelles inscriptions et réinscriptions par niveau</VCardTitle>
          </VCardItem>
          <VCardText>
            <InsReinsChartJsHorizontalBarChart v-if="level_ins_labels.length > 0" :colors="chartJsCustomColors"
              :level-ins-count="level_ins_count" :level-reins-count="level_reins_count"
              :level-ins-labels="level_ins_labels" style="height: 400px" />
            <div v-else style="height: 382px">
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
            <InsByLevelChartJsHorizontalBarChart v-if="levels_ins_labels.length > 0" :colors="chartJsCustomColors"
              :level-ins-count="levels_ins_count" :level-ins-labels="levels_ins_labelsWithcount"
              style="height: 500px" />
            <div v-else style="height: 382px">
              <ImgEmpty />
            </div>
          </VCardText>
        </VCard>
      </VCol>
      <!-- 👉 Balance Horizontal Bar Chart -->
      <VCol v-if="false" cols="12" md="12">
        <VCard>
          <VCardItem class="d-flex flex-wrap justify-space-between gap-4">
            <VCardTitle>
              Effectif (22/23) et réinscriptions (23/24)
            </VCardTitle>
          </VCardItem>
          <VCardText>
            <InsReinsComparaison v-if="level_ins_labels_com.length > 0" :colors="chartJsCustomColors"
              :ins-count="ins_count_com" :reins-count="reins_count_com" :level-ins-labels="level_ins_labels_com" />
            <div v-else style="height: 382px">
              <ImgEmpty />
            </div>
          </VCardText>
        </VCard>
      </VCol>
      <!-- 👉 Latest Statistics -->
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
      <VCol v-if="loaded" cols="12">
        <VCard title="Inscriptions et réinscriptions par semaine">
          <VCardText>
            <CrmInsByPeriodHor v-if="weeks.length > 0" :colors="chartJsCustomColors" :weeks="weeks" :ins="ins"
              :reins="reins" />
            <div v-else style="height: 382px">
              <ImgEmpty />
            </div>
          </VCardText>
        </VCard>
      </VCol>

      <VCol v-if="!loaded" cols="12" lg="12" style="position: relative; height: 80vh">
        <div class="loading">
          <div class="effect-1 effects" />
          <div class="effect-2 effects" />
          <div class="effect-3 effects" />
        </div>
      </VCol>
    </div>
  </VRow>
  <div v-else>
    <ErrorAutorisation></ErrorAutorisation>
  </div>

</template>
