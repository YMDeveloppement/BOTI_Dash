<script setup>
import axiosIns from "@/plugins/axios"
import CommunicationHead from "@/views/analytics/communication/CommunicationHead.vue"
import HelpdeskDonutChart from "@/views/analytics/helpdesk/HelpdeskDonutChart.vue"
import HelpdeskchartByClasse from "@/views/analytics/helpdesk/HelpdeskchartByClasse.vue"
import DemandeByRepo from "@/views/analytics/helpdesk/DemandeByRepo.vue"
import ListCollaborateur from "@/views/analytics/helpdesk/ListCollaborateur.vue"
import HeatmapByMonth from "@/views/analytics/helpdesk/HeatmapByMonth.vue"
import { endOfMonth, startOfMonth, subMonths } from "date-fns"
import { watch, ref } from "vue"
import { useRouter } from "vue-router"
import ImgEmpty from "@/pages/components/ImgEmpty.vue"

const router = useRouter()

let demandes = 0
let closed = 0
let not_treated = 0
let not_launched = 0
let dskDone = ref(0)
const dskNotIns = ref(0)
const isIns = ref(0)

let dskGenreLabel = ["Parents", "Enseignants"]
let dskGenreValue = []
let dskByClasse = []

const filter_natures = ref([])
const filter_nature = ref()
let sites = ref([])
let site = ref()
const closedCloture = ref()
const closedNotCloture = ref()

let demandes_by_cycles_labels = []
let demandes_by_cycles_values = []

let demandes_by_niveaux_labels = []
let demandes_by_niveaux_values = []

let demandes_by_nature_labels = []
let demandes_by_nature_values = []

const demandes_by_classes_labels = ref([])
const demandes_by_classes_traited = ref([])
const demandes_by_classes_in_progress = ref([])

const rubrique = ref(null);
const rubriques = ref([]);

const loaded = ref(false)

const date = ref(null)

const startDate = new Date()
const endDate = new Date(new Date().setDate(startDate.getDate() + 7))

const presetRanges = ref([
  { label: "Today", range: [new Date(), new Date()] },
  {
    label: "This month",
    range: [startOfMonth(new Date()), endOfMonth(new Date())],
  },
  {
    label: "Last month",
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
let toggleNiveauCycle = ref('cycle')

let dataChartRespo = ref([])
let demandeByRespo = ref([])
watch(toggleNiveauCycle, () => {
  console.log(toggleNiveauCycle)
})



onMounted(async () => {
  getSites()
  getrubriques()
  getHeatMapData()
  axiosIns
    .get("helpdesk/")
    .then(res => {
      if (res.data.authorised === false) {
        router.push("/")
      }

      demandes = res.data.demandes
      not_treated = res.data.not_traited
      not_launched = res.data.not_launched
      closed = res.data.closed
      dskDone.value = res.data.dskDone
      dskByClasse = res.data.dskByClasse
      dskNotIns.value = 0
      isIns.value = 0

      closedCloture.value = res.data.closedTrait
      closedNotCloture.value = res.data.closedNotTrait

      // filter_natures.value = []

      demandes_by_cycles_labels = []
      demandes_by_cycles_values = []

      demandes_by_nature_labels = []
      demandes_by_nature_values = []

      demandes_by_niveaux_labels = []
      demandes_by_niveaux_values = []

      // filter
      // filter_natures.value = res.data.filter_natures

      // demandes_by_cycles_labels = res.data.demandes_by_cycles.labels
      demandes_by_cycles_labels = res.data.demandes_by_cycles && res.data.demandes_by_cycles.labels ? Object.values(res.data.demandes_by_cycles.labels) : []
      demandes_by_cycles_values = res.data.demandes_by_cycles.values

      demandes_by_niveaux_labels = res.data.demandes_by_niveaux && res.data.demandes_by_niveaux.labels ? Object.values(res.data.demandes_by_niveaux.labels) : []
      demandes_by_niveaux_values = res.data.demandes_by_niveaux.values

      demandes_by_nature_labels = res.data.demandes_by_natures && res.data.demandes_by_natures.labels ? Object.values(res.data.demandes_by_natures.labels) : []
      demandes_by_nature_values = res.data.demandes_by_natures.values

      dskNotIns.value = parseInt(res.data.notIns)
      demandes_by_niveaux_values.forEach(element => {
        isIns.value += element
      })
      let arr = [isIns.value, dskNotIns.value]
      arr.forEach((ele) => {
        if(ele > 0 ){
          dskGenreValue.push(ele)
        } 
      })

      demandes_by_classes_labels.value = res.data.demandes_by_classes.labels
      demandes_by_classes_traited.value = res.data.demandes_by_classes.traited
      demandes_by_classes_in_progress.value =
        res.data.demandes_by_classes.in_progress
      console.log(demandes_by_classes_labels)

      dataChartRespo.value = res.data.demandeByRespoChart
      demandeByRespo.value = res.data.demandeByRespo

      loaded.value = true
    })
    .catch(err => {
      console.log(err)
    })
})

let heatMapData = ref({})
let heatMapDataTotal = ref(0)

function getHeatMapData() {
  console.log('fn getHeatMapData ==> ', filter_nature.value)
  const dateFormated = formatDateToString(date.value)
  axiosIns
    .get(
      "helpdesk_byMonth?date=" +
      dateFormated +
      "&site=" +
      site.value +
      "&rubrique=" +
      rubrique.value +
      "&nature=" +
      filter_nature.value
    )
    .then(res => {
      heatMapData.value.data = res.data.chartData
      heatMapData.value.labels = res.data.monthsLabel
      heatMapDataTotal.value = res.data.total
      console.log(heatMapDataTotal.value)
      console.log("ss", heatMapData.value)
    }).catch(err => {
      console.log(err)
    })
}
async function getData() {


  loaded.value = false

  getHeatMapData()
  console.log(filter_nature.value)
  const dateFormated = formatDateToString(date.value)

  await axiosIns
    .get(
      "helpdesk?date=" +
      dateFormated +
      "&site=" +
      site.value +
      "&rubrique=" +
      rubrique.value +
      "&nature=" +
      filter_nature.value,
    )
    .then(res => {

      demandes = res.data.demandes
      not_treated = res.data.not_traited
      not_launched = res.data.not_launched
      closed = res.data.closed
      dskDone.value = res.data.dskDone
      dskByClasse = res.data.dskByClasse
      dskNotIns.value = 0
      isIns.value = 0
      closedCloture.value = res.data.closedTrait
      closedNotCloture.value = res.data.closedNotTrait
      demandes_by_cycles_labels = []
      demandes_by_cycles_values = []

      demandes_by_nature_labels = []
      demandes_by_nature_values = []

      demandes_by_niveaux_labels = []
      demandes_by_niveaux_values = []
      dskGenreValue = []

      demandes_by_classes_labels.value = []
      demandes_by_classes_traited.value = []
      demandes_by_classes_in_progress.value = []

      demandes_by_cycles_labels = res.data.demandes_by_cycles && res.data.demandes_by_cycles.labels ? Object.values(res.data.demandes_by_cycles.labels) : []
      demandes_by_cycles_values = res.data.demandes_by_cycles.values

      demandes_by_niveaux_labels = res.data.demandes_by_niveaux && res.data.demandes_by_niveaux.labels ? Object.values(res.data.demandes_by_niveaux.labels) : []
      demandes_by_niveaux_values = res.data.demandes_by_niveaux.values


      demandes_by_nature_labels = res.data.demandes_by_natures && res.data.demandes_by_natures.labels ? Object.values(res.data.demandes_by_natures.labels) : []
      demandes_by_nature_values = res.data.demandes_by_natures.values

      demandes_by_nature_labels = res.data.demandes_by_natures.labels
      demandes_by_nature_values = res.data.demandes_by_natures.values
      console.log(demandes_by_nature_values)
      dskNotIns.value = parseInt(res.data.notIns)
      Object.values(demandes_by_niveaux_values).forEach(element => {
        isIns.value += element
      })

      let arr = [isIns.value, dskNotIns.value]
      arr.forEach((ele) => {
        if(ele > 0 ){
          dskGenreValue.push(ele)
        } 
      })
      

      console.log(dskGenreValue)
      demandes_by_classes_labels.value =
        res.data.demandes_by_classes.labels
      demandes_by_classes_traited.value =
        res.data.demandes_by_classes.traited
      demandes_by_classes_in_progress.value =
        res.data.demandes_by_classes.in_progress

      dataChartRespo.value = res.data.demandeByRespoChart
      demandeByRespo.value = res.data.demandeByRespo

    })
    .catch(err => {
      console.log(err)
    })

  loaded.value = true

}

const formatDateToString = dates => {
  let returnedDates = ""
  if (dates) {
    for (let i = 0; i < dates.length; i++) {
      if (dates[i]) {
        const dateToChange = new Date(dates[i])

        returnedDates += "&date[]=" + dateToChange.toISOString()
      }
    }
  }
  return returnedDates
}

let simpleStatisticsDemoCards = [
  {
    icon: "tabler-message-forward",
    color: "#3f51b5",
    title: "Total Sales",
    subTitle: "Last week",
    stat: "$4,673",
    change: "+25.2%",
  },
  {
    icon: "tabler-chart-pie-2",
    color: "#4caf50",
    title: "Total Sales",
    subTitle: "Last week",
    stat: "$4,673",
    change: "+25.2%",
  },
  {
    icon: "tabler:align-box-bottom-right",
    color: "#ef6969",
    title: "Total Sales",
    subTitle: "Last week",
    stat: "$4,673",
    change: "+25.2%",
  },
  {
    icon: "tabler-archive",
    color: "#03a9f4",
    title: "Total Profit",
    subTitle: "Last week",
    stat: "1.28k",
    change: "-12.2%",
  },
]

watch(rubrique, (newVal, oldVal) => {
  if (newVal != oldVal) {
    // if (newVal.value == null) {
    filter_natures.value = []
    filter_nature.value = []

    axiosIns
      .get('dsk_nature_by_rubrique?rubrique=' + rubrique.value).then((res) => {
        filter_natures.value = res.data.dsk_natures
        filter_nature.value = Object.values(res.data.dsk_natures).length > 0 ? res.data.dsk_natures[0].value : []

      })
  }
})

async function getSites() {
  let res = await axiosIns.get("getSites")
  const getSites = res.data
  sites.value = getSites.sites
}

async function getrubriques() {
  let res = await axiosIns.get("dsk_rubriques")
  rubriques.value = res.data.dsk_rubriques
}
</script>

<template>
  <VRow>
    <VCol cols="12" md="12" class="d-flex justify-end">
      <VCol v-if="sites.length > 1" cols="2">
        <VSelect v-model="site" clearable :items="sites" label="Sites" />
      </VCol>
      <!-- <VCol cols="3">
        <VSelect v-model="rubrique" clearable :items="rubriques" label="Rubrique" />
      </VCol> -->

      <VCol cols="3">
        <VSelect v-model="rubrique" clearable :items="rubriques" label="Rubrique" />
      </VCol>

      <VCol cols="3">
        <VSelect v-model="filter_nature" clearable :items="filter_natures" label="Nature" />
      </VCol>

      <VCol cols="3">
        <VueDatePicker v-model="date" range :preset-ranges="presetRanges">
          <template #yearly="{ label, range, presetDateRange }">
            <span @click="presetDateRange(range)">{{ label }}</span>
          </template>
        </VueDatePicker>
      </VCol>

      <VCol cols="1">
        <VBtn :loading="!loaded" style="width: 100%" @click="getData">
          <VIcon size="28" icon="tabler-search" />
        </VBtn>
      </VCol>
    </VCol>
  </VRow>
  <VCard v-if="!loaded" class="pa-6 d-flex align-center justify-center">
    <v-progress-circular indeterminate></v-progress-circular>
  </VCard>
  <!-- 👉 Congratulation John -->
  <VRow class="pa-3">
    <VCol v-if="loaded" cols="12" lg="3" md="3" sm="6">
      <VCard height="100%" :style="{ borderBottom: '5px solid' + (simpleStatisticsDemoCards[0].color) }">
        <VCardText>
          <div style="height:100px" class="d-flex flex-column justify-space-between">
            <div class="d-flex justify-space-between">
              <span class="text-h4 bg-dark text-bolder d-flex align-center justify-space-between"
                style="font-size: 20px">
                <span>
                  {{ demandes }}
                </span>

                <VChip append-icon="mdi-check-outline" class="greenChip ml-3 font-weight-bold" color="orange">
                  {{ dskDone }} Traitées
                </VChip>
              </span>
              <VAvatar :color="simpleStatisticsDemoCards[0].color" variant="tonal" size="42">
                <VIcon :icon="simpleStatisticsDemoCards[0].icon" />
              </VAvatar>
            </div>
            <div class="d-flex align-end justify-space-between mt-4">
              <h6 class="text-h6">
                Toutes les demandes
              </h6>
            </div>
          </div>
        </VCardText>
      </VCard>
    </VCol>

    <!-- <VCol v-if="loaded" cols="12" md="3" sm="6" lg="3">

      <VCard height="100%" :style="{ borderBottom: '5px solid'  }">
        <VCardText>
          <div style="height:100px" class="d-flex flex-column justify-space-between">
            <div class="d-flex justify-space-between">
              <span class="text-h4 bg-dark text-bolder" style="font-size: 20px">{{ demandes }}
                
              </span>
              <VAvatar :color="simpleStatisticsDemoCards[0].color" variant="tonal" size="42">
                <VIcon :icon="simpleStatisticsDemoCards[0].icon" />
              </VAvatar>
            </div>
            <div class="d-flex align-end justify-space-between mt-4">
              <h6 class="text-h6">
                  Toutes les demandes 
              </h6>
            </div>
          </div>
        </VCardText>
      </VCard>
    </VCol> -->


    <VCol v-if="loaded" cols="12" md="3" sm="6" lg="3">
      <CommunicationHead cardname="Nouvelles demandes" :data="not_launched" :color="simpleStatisticsDemoCards[1].color"
        :icon="simpleStatisticsDemoCards[1].icon" />
    </VCol>

    <VCol v-if="loaded" cols="12" md="3" sm="6" lg="3">
      <CommunicationHead cardname="En cours de traitement" :data="not_treated"
        :color="simpleStatisticsDemoCards[2].color" :icon="simpleStatisticsDemoCards[2].icon" />
    </VCol>

    <VCol v-if="loaded" cols="12" md="3" sm="6" lg="3">
      <VCard height="100%" :style="{ borderBottom: '5px solid' + (simpleStatisticsDemoCards[3].color) }">
        <VCardText>
          <div style="height:100px" class="d-flex flex-column justify-space-between">
            <div class="d-flex justify-space-between">
              <span class="text-h4 bg-dark text-bolder d-flex align-center justify-space-between"
                style="font-size: 20px">
                <span>
                  {{ closed }}
                </span>
              </span>
              <VAvatar :color="simpleStatisticsDemoCards[3].color" variant="tonal" size="42">
                <VIcon :icon="simpleStatisticsDemoCards[3].icon" />
              </VAvatar>
            </div>
            <div class="d-flex align-center justify-space-between mt-4">
              <h6 class="text-h6">
                Cloturée
              </h6>
              <div>
                <VTooltip text="Demandes cloturées sans traitées">
                  <template #activator="{ props }">
                    <VChip v-bind="props" append-icon="mdi-check-outline" class="greenChip ml-3 font-weight-bold">
                      {{ closedCloture }}
                    </VChip>
                  </template>
                </VTooltip>
                <VTooltip text="Demandes cloturées et traitées">
                  <template #activator="{ props }">
                    <VChip v-bind="props" append-icon="mdi-alpha-x-circle" class="redChip ml-3 font-weight-bold">
                      {{ closedNotCloture }}
                    </VChip>
                  </template>
                </VTooltip>
              </div>
            </div>
          </div>
        </VCardText>
      </VCard>
    </VCol>
  </VRow>

  <VRow class="pa-3" v-if="loaded">
    <VCol cols="8">
      <ListCollaborateur :dataTable="demandeByRespo"> </ListCollaborateur>
    </VCol>
    <VCol cols="4">
      <VCard title="Pourcentage par responsable">
        <DemandeByRepo style="height: 500px" v-if="loaded && dataChartRespo.data.length" :data="dataChartRespo.data"
          :labels="dataChartRespo.labels">
        </DemandeByRepo>
        <div v-else>
          <ImgEmpty height="200px" />
          <h4 class="pa-4 text-center">N'existe aucune demande par responsable ! </h4>
        </div>
      </VCard>
    </VCol>
  </VRow>
  <VRow v-if="loaded">
    <VCol cols="12" md="6">
      <VCard class="pa-5" height="100%">
        <div class="d-flex align-center justify-space-between">
          <h3 class="font-weight-medium">Demandes par cycle / niveau</h3>
          <div class="d-flex align-center justify-end gap-3">
            <VBtn :class="toggleNiveauCycle == 'cycle' ? 'activeNC' : 'toggling'"
              @click="() => toggleNiveauCycle = 'cycle'">
              Cycle
            </VBtn>
            <VBtn :class="toggleNiveauCycle == 'niveau' ? 'activeNC' : 'toggling'"
              @click="() => toggleNiveauCycle = 'niveau'">
              Niveau
            </VBtn>
          </div>
        </div>

        <VContainer v-if="toggleNiveauCycle == 'cycle'">
          <HelpdeskDonutChart v-if="demandes_by_cycles_labels.length > 0" :colors="chartJsCustomColors"
            :values="demandes_by_cycles_values" :labels="demandes_by_cycles_labels" />
          <div v-else>
            <ImgEmpty height="200px" />
            <h4 class="pa-4 text-center">N'existe aucune demande par cycle ! </h4>
          </div>
        </VContainer>
        <VContainer v-if="toggleNiveauCycle == 'niveau'">
          <HelpdeskDonutChart v-if="demandes_by_niveaux_labels.length > 0" :colors="chartJsCustomColors"
            :values="demandes_by_niveaux_values" :labels="demandes_by_niveaux_labels" />
          <div v-else>
            <ImgEmpty height="200px" />
            <h4 class="pa-4 text-center">N'existe aucune demande par niveau ! </h4>
          </div>
        </VContainer>
      </VCard>
    </VCol>
    <VCol cols="12" md="6" v-if="true">
      <HeatmapByMonth v-if="loaded" :total="heatMapDataTotal" :chartData="heatMapData.data"
        :chartLabels="heatMapData.label"></HeatmapByMonth>
    </VCol>

  </VRow>

  <VRow v-if="loaded">
    <VCol cols="12" md="6" v-if="false">
      <VCard>
        <VCardItem class="d-flex flex-wrap justify-space-between gap-4">
          <VCardTitle>Demandes par niveau</VCardTitle>
        </VCardItem>
        <VCardText>
          <HelpdeskDonutChart v-if="demandes_by_niveaux_labels.length > 0" :colors="chartJsCustomColors"
            :values="demandes_by_niveaux_values" :labels="demandes_by_niveaux_labels" />
          <div v-else>
            <ImgEmpty height="200px" />
            <h4 class="pa-4 text-center">N'existe aucune demande ! </h4>
          </div>
        </VCardText>
      </VCard>
    </VCol>
    <!-- #################################################### -->
    <VCol cols="12" md="6">
      <VCard>
        <VCardItem class="d-flex flex-wrap justify-space-between gap-4">
          <VCardTitle>Source des demandes</VCardTitle>
        </VCardItem>
        <VCardText>
          <HelpdeskDonutChart v-if="dskGenreValue.length > 0" :colors="chartJsCustomColors" :values="dskGenreValue"
            :labels="dskGenreLabel" />
          <div v-else style="height: 382px">
            <ImgEmpty />
          </div>
        </VCardText>
      </VCard>
    </VCol>


    <VCol cols="12" md="6">
      <VCard>
        <VCardItem class="d-flex flex-wrap justify-space-between gap-4">
          <VCardTitle>Demandes par nature </VCardTitle>
        </VCardItem>
        <VCardText>
          <HelpdeskDonutChart v-if="demandes_by_nature_labels.length > 0" :colors="chartJsCustomColors"
            :values="demandes_by_nature_values" :labels="demandes_by_nature_labels" />
          <div v-else style="height: 382px">
            <ImgEmpty />
          </div>
        </VCardText>
      </VCard>
    </VCol>
    <VCol v-if="
      loaded &&
      demandes_by_classes_labels.length > 0 &&
      demandes_by_classes_traited.length > 0 &&
      demandes_by_classes_in_progress.length > 0
    " cols="12" md="12">
      <VCarousel progress="primary" hide-delimiters>
        <VCarouselItem v-for="(classeData, i) in dskByClasse" :key="i">
          <VSheet>
            <VCard v-if="
              loaded &&
              classeData.label.length > 0 &&
              classeData.process.length > 0 &&
              classeData.traites.length > 0
            " class="pa-10">
              <VCardItem class="d-flex w-100">
                <VCardTitle class="d-flex justify-space-between w-100">
                  <span class="w-100" style="margin-right: 350px">Demandes par classes</span>
                  <span class="w-100">Niveau {{ i }}</span>
                </VCardTitle>
              </VCardItem>
              <VCardText>
                <HelpdeskchartByClasse :traited="classeData.traites" :in-progress="classeData.process"
                  :labels="classeData.label" :colors="chartJsCustomColors" :loaded="loaded" />
              </VCardText>
            </VCard>
            <div v-else>
              <ImgEmpty />
            </div>
          </VSheet>
        </VCarouselItem>
      </VCarousel>
    </VCol>
  </VRow>

</template>

<style scoped>
.greenChip {
  background-color: rgba(68, 224, 73, 0.884);
  color: rgb(255, 255, 255);
}

.redChip {
  background-color: rgba(235, 61, 61, 0.884);
  color: rgb(255, 255, 255);
}

.toggling {
  background-color: white !important;
  color: black !important;
}

.activeNC {
  background-color: #1867c0 !important;
  color: white !important;
}
</style>

<style lang="scss">
@use "@core/scss/template/libs/apex-chart.scss";

.flat-picker-custom-style {
  block-size: 40px;
}

.flatpickr-input {
  block-size: 40px;
}
</style>
