<script setup>
import ImgEmpty from "@/pages/components/ImgEmpty.vue"
import axiosIns from "@/plugins/axios"
import CrmInscriptions from "@/views/analytics/crm/CrmInscriptions.vue"
import CrmInscriptionsTotal from "@/views/analytics/crm/CrmInscriptionsTotal.vue"
import CrmSalesAreaCharts from "@/views/analytics/crm/CrmSalesAreaCharts.vue"
import CrmSalesRespoAreaCharts from "@/views/analytics/crm/CrmSalesRespoAreaCharts.vue"
import ApexChartDataScience from "@/views/charts/apex-chart/ApexChartDataScience.vue"
import NewCrm from "@/views/analytics/crm/NewCrm.vue"
import { ref, watch } from "vue"
import { useRouter } from 'vue-router'
import { endOfMonth, setMonth, startOfMonth, subMonths } from "date-fns"

let ResonsableTestCounts = ref([])
let ResonsableTestLabels = ref([])
let ResonsableTestData = ref([])
const actionCrmList = ref([])
let crmAppeles = 0
let crmEntretienseins = 0
let crmVisites = 0
let prospects = ref(0)
let prospectsEleves = ref(0)
const listStateTestAdmition = ref([])
let promotion = ref("")
let loaded = ref(false)
let statistics = []
let admissionData = []
let seriesLoaded = ref(false)
let series = ref([])
const days = ref([])
const testCount = ref([])
const testLabel = ref([])
const testTotal = ref(0)
let tableComparePromo = ref({ 'header': [], 'rows': [] })

let date = ref();
const startDate = new Date();
const endDate = new Date(new Date().setDate(startDate.getDate() + 7));

const presetRanges = ref([
  { label: "Aujourd'hui", range: [new Date(), new Date()] },
  {
    label: "Ce mois",
    range: [startOfMonth(new Date()), endOfMonth(new Date())],
  },
  {
    label: "Le mois dernier",
    range: [
      startOfMonth(subMonths(new Date(), 1)),
      endOfMonth(subMonths(new Date(), 1)),
    ],
  },
  {
    label: "Période",
    range: [startDate, endDate],
  },
])
watch(date, (newVal, oldVal) => {
  Object.values(date.value).forEach((element, index) => {
    const year = element.getFullYear();
    const month = String(element.getMonth() + 1).padStart(2, '0');
    const day = String(element.getDate()).padStart(2, '0');
    const formattedDate = `${year}-${month}-${day}`;
    date.value[index] = formattedDate
  });
  console.log(date.value)
})

const router = useRouter()

onMounted(() => {
  // const dt = new Date();  
  // const startDate = new Date(dt.getFullYear() ,  dt.getMonth(), 1);
  // const endDate = new Date(dt.getFullYear() ,  dt.getMonth() +1 , 0);

  // date.value = [startDate, endDate];
  seriesLoaded.value = false
  axiosIns
    .get("/getCrmData")
    .then(res => {
      if (res.data.authorised === false) {
        router.push("/")
      }

      // ######################## DEV #########################
      tableComparePromo.value.header = Object.values(res.data.prospect_compare.header)
      tableComparePromo.value.rows = Object.values(res.data.prospect_compare.data)
      console.log('tableComparePromo',tableComparePromo.value)
      // ######################################################
      
      promotion.value = res.data.promotion
      prospects.value = res.data.count_prospects
      prospectsEleves.value = res.data.count_prospects_eleves
      actionCrmList.value = Object.values(res.data.actionCrmList)
      console.log(actionCrmList.value, res.data.actionCrmList)
      days.value = res.data.days

      Object.entries(res.data.test_admission_by_result).forEach(ele => {
        testLabel.value.push(ele[0].charAt(0).toUpperCase() + ele[0].slice(1))
        testCount.value.push(ele[1])
        testTotal.value += ele[1]

      })
      ResonsableTestData.value = res.data.test_mission_by_ressponsable

      for (let i = 0; i < res.data.test_admissions_perday.length; i++) {
        admissionData.push(res.data.test_admissions_perday[i])
      }

      // ########################################
      series.value.push({
        "name": "Test d'admission",
        "data": admissionData,
      })
      console.log(series.value[0].data)
      setTimeout(() => {
        seriesLoaded.value = true
      })

      // ########################################
      for (let i = 0; i < ResonsableTestData.value.length; i++) {
        ResonsableTestCounts.value.push(Number(ResonsableTestData.value[i].count_test_admission))
        if (ResonsableTestData.value[i].responsable) {
          ResonsableTestLabels.value.push(ResonsableTestData.value[i].responsable)
        }
        else {
          ResonsableTestLabels.value.push('anonymos')
        }
      }

    })
    .catch(err => { })
  loaded.value = true
})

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
</script>

<template>


  <VRow>
    <!-- 👉 Congratulation John -->
    <VCol cols="12" md="5" lg="4">
      <CrmInscriptions v-if="loaded" pagename="Total des prospects" :promotion="promotion" :ins-count="prospects"
        :prospects-eleves="prospectsEleves" class="h-100" />
    </VCol>
    <VCol v-if="loaded" cols="12" md="7" lg="8">
      <CrmInscriptionsTotal class="h-100" :new-statistics="actionCrmList" :promotion="promotion" />
    </VCol>
  </VRow>
  <!-- ############################## New CRM ###################-->
  <VRow class="justify-end mt-4">
    <VCol cols="4">
      <VueDatePicker v-model="date" range :preset-ranges="presetRanges">
        <template #yearly="{ label, range, presetDateRange }">
          <span @click="presetDateRange(range)">{{ label }}</span>
        </template>
      </VueDatePicker>
    </VCol>
  </VRow>
  <NewCrm :periode="date" />
  <!-- ########################################################## -->
  <VRow>

    <!-- 👉 Ecommerce Transition -->

    <VCol v-if="false" cols="12" md="6">
      <VCard style="max-height: 500px">
        <VCardItem class="d-flex flex-wrap justify-space-between gap-4">
          <VCardTitle>Tests d'admission</VCardTitle>
        </VCardItem>
        <VCardText v-if="testTotal > 0">
          <CrmSalesAreaCharts style="max-height: 400px" :colors="chartJsCustomColors" :series-valueslist="testCount"
            :series-label="testLabel" />
        </VCardText>
        <VCardText v-else>
          <ImgEmpty style="max-height: 400px" />
        </VCardText>
      </VCard>
    </VCol>
    <VCol v-if="false" cols="12" md="6">
      <VCard>
        <VCardItem class="d-flex flex-wrap justify-space-between gap-4">
          <VCardTitle>Répartition des tests d'admission par responsable</VCardTitle>
        </VCardItem>
        <VCardText v-if="ResonsableTestCounts.length > 0" style="max-height: 500px">
          <CrmSalesRespoAreaCharts :colors="chartJsCustomColors" :series-labels="ResonsableTestLabels"
            :series-values="ResonsableTestCounts" style="max-height: 400px" />
        </VCardText>
        <VCardText v-else class="h-100">
          <ImgEmpty style="max-height: 400px" />
        </VCardText>
      </VCard>
    </VCol>
    <!-- 👉 Data Science -->
  </VRow>

  <VRow>

    <VCol v-if="loaded" class="mt-4" cols="12">
      <VCard>
        <VCardItem class="d-flex flex-wrap justify-space-between gap-4">
          <VCardTitle>Plannification des tests d'admission</VCardTitle>
        </VCardItem>

        <VCardText>
          <ApexChartDataScience v-if="seriesLoaded" :labels="days" :series="series" />
        </VCardText>
      </VCard>
    </VCol>

    <VCol cols="12" v-if="loaded">
      <VCard>
        <h2 class="text-center pa-3 mt-3">Comparaison entre promotions</h2>
        <VTable v-if="loaded" class=" my-4 text-no-wrap  pa-3" style="width: 100%" fixed-header max-height="60vh">
          <thead class="text-uppercase" >
            <tr style="background-color: #F4F4F4;">
              <th style="background-color: #F4F4F4;" v-for="(title, index) in tableComparePromo.header" :key="index" scope="col" class="text-left">
                {{ title }}
              </th>
            </tr>
          </thead>
          <tbody v-if="true">
            <tr v-for="(row, index) in tableComparePromo.rows" :key="index">
              <td v-for="(value, key) in row" :key="key" style="text-align: center">
                <span class="data-span" v-html="value" />
              </td>
            </tr>
          </tbody>
          <tfoot v-if="bodyData">
            <tr>
              <td colspan="8" class="text-center text-body-1">
                Il n y'a aucune classe dans ce niveau
              </td>
            </tr>
          </tfoot>
        </VTable>
      </VCard>
    </VCol>
    
    <VCol v-if="!loaded" cols="12" lg="12" style="position: relative; height: 80vh">
      <div class="loading">
        <div class="effect-1 effects" />
        <div class="effect-2 effects" />
        <div class="effect-3 effects" />
      </div>
    </VCol>
  </VRow>
</template>

<style lang="scss">
@use "@core/scss/template/libs/apex-chart.scss";

.cart-item {
  // flex: 1 1 25%; /* Adjust as needed */
  // padding: 10px;
  // border: 1px solid #ccc;
}
</style>
