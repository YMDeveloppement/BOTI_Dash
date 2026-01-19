<script setup>
import axiosIns from "@/plugins/axios"
import ComByCat from "@/views/analytics/communication/ComByCat.vue"
import CommunicationBestPub from "@/views/analytics/communication/CommunicationBestPub.vue"
import CommunicationBestRadial from "@/views/analytics/communication/CommunicationBestRadial.vue"
import CommunicationHead from "@/views/analytics/communication/CommunicationHead.vue"
import usFlag from "@images/icons/countries/us.png"
import { endOfMonth, startOfMonth, subMonths } from "date-fns"
import { useRouter } from 'vue-router'

let router = useRouter()

let albumsCount = 0
let messagesCount = 0
let devoirsCount = 0
let notesCount = 0
let ressCount = 0
let commentCount = 0
let reponsesCount = 0
let reclamationCount = 0
let simpleStatisticsCards = [
  {
    icon: "tabler-backpack",
    color: "#b5b5b5",
    title: reponsesCount,
    subTitle: "Réponses au questionnaire",
    stat: "1.28k",
    change: "-12.2%",
  },
  {
    icon: "tabler-message",
    color: "#2dcb73",
    title: commentCount,
    subTitle: "Commentaires",
    stat: "$4,673",
    change: "+25.2%",
  },
]
const loaded = ref(false)
const renderChart = ref(false)
const datepicker = ref(0)

let sites = ref([])
let site = ref()
const chartLabels = ref([])
const chartData = ref([])

let salesByCountries = []
const date = ref()
const startDate = new Date('2024-04-12')
const endDate = new Date(new Date().setDate(startDate.getDate() + 7))

// onCreated( async ()=>{
//   console.log("onCreated")
//   await axiosIns
//     .get("/isEnterTo?authType=dashboard_module.menu.comunication")
//     .then(res => {
//       console.log(res)
//       if(res.Auth === false){ 
//         route.push("/")
//       }
//     })
//     .catch(err => {
//       console.log(err)
//     })
// })
const changeValue = () => {
  console.log(date.value)
}

const getDate = (event, checkIn, checkOut) => {
  console.log(date)
  console.log(checkIn)
  console.log(checkOut)
}

const presetRanges = ref([
  { label: "Aujourd’hui", range: [new Date(), new Date()] },
  {
    label: "Ce mois",
    range: [startOfMonth(new Date()), endOfMonth(new Date())],
  },
  {
    label: " Le mois précédent",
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


onMounted(async () => {
  renderChart.value = false

  await axiosIns
    .get("communication/")
    .then(res => {
      console.log(res.data.authorised)

      if (res.data.authorised === false) {
        router.push("/")
      }
      if(res.data.periode && res.data.periode.start && res.data.periode.end){
        date.value = [new Date(res.data.periode.start), new Date(res.data.periode.end)]
      }
      console.log([startDate, endDate])
      notesCount = res.data.posts
      devoirsCount = res.data.devoirs
      ressCount = res.data.ressources
      albumsCount = res.data.albums
      commentCount = res.data.comments
      reponsesCount = res.data.reponses
      messagesCount = res.data.messages
      reclamationCount = res.data.reclamation
      for (let i = 0; i < res.data.posts_orders.length; i++) {
        salesByCountries.push({
          avatarImg: usFlag,
          icon: "tabler-album",
          stats: res.data.posts_orders[i].Label,
          color: "#3f51b5",
          subtitle: "",
          profitLoss: res.data.posts_orders[i].post_count,
        })
      }
      chartLabels.value = ["Notes d'information", "Albums photo", 'Devoirs', 'Ressources']
      chartData.value = [notesCount, devoirsCount, albumsCount, ressCount]
      simpleStatisticsCards[0].title = reponsesCount
      simpleStatisticsCards[1].title = commentCount
      renderChart.value = true

    })
    .catch(err => {
      console.log(err)
    })


  loaded.value = true
})

watch(
  async () => date.value,
  async (first, second) => {
    if (first && second && first != second) {
      console.log(date.value)
      await axiosIns
        .get("communication?date=" + date.value)
        .then(res => {
          renderChart.value = false
          loaded.value = false
          notesCount = res.data.posts
          devoirsCount = res.data.devoirs
          ressCount = res.data.ressources
          albumsCount = res.data.albums
          commentCount = res.data.comments
          reponsesCount = res.data.reponses
          messagesCount = res.data.messages
          simpleStatisticsCards[0].title = reponsesCount
          simpleStatisticsCards[1].title = commentCount
          reclamationCount = res.data.reclamation
          salesByCountries = []
          for (let i = 0; i < res.data.posts_orders.length; i++) {
            salesByCountries.push({
              avatarImg: usFlag,
              icon: "tabler-album",
              stats: res.data.posts_orders[i].Label,
              color: "#3f51b5",
              subtitle: "",
              profitLoss: res.data.posts_orders[i].post_count,
            })
          }
          setTimeout(() => {
            chartLabels.value = ["Notes d'information", "Albums photo", 'Devoirs', 'Ressources']
            chartData.value = [notesCount, devoirsCount, albumsCount, ressCount]
            renderChart.value = true

          }, 500)
          loaded.value = true
        })
        .catch(err => {
          console.log(err)
        })
    }
  },
)

let simpleStatisticsDemoCards = [
  {
    icon: "tabler-chart-bar",
    color: "#3f51b5",
    title: "Total Sales",
    subTitle: "Last week",
    stat: "$4,673",
    change: "+25.2%",
  },
  {
    icon: "tabler-archive",
    // color: "#4caf50",
    color: "#2dcb73",
    title: "Total Sales",
    subTitle: "Last week",
    stat: "$4,673",
    change: "+25.2%",
  },
  {
    icon: "tabler-chart-pie-2",
    // color: "#f6b749",
    color: "#03a9f4",
    title: "Total Sales",
    subTitle: "Last week",
    stat: "$4,673",
    change: "+25.2%",
  },
  {
    icon: "tabler:align-box-bottom-right",
    color: "#2c2830",
    title: "Total Profit",
    subTitle: "Last week",
    stat: "1.28k",
    change: "-12.2%",
  },
  {
    icon: "tabler-messages",
    color: "#1e1a22",
    title: "Total Profit",
    subTitle: "Last week",
    stat: "1.28k",
    change: "-12.2%",
  },
  {
    icon: "tabler-question-circle",
    color: "#f6b749",
    title: "Total Profit",
    subTitle: "Last week",
    stat: "1.28k",
    change: "-12.2%",
  },
]

const dateCycle = ref(new Date().toISOString().slice(0, 10))
const dateCycleTo = ref(new Date().toISOString().slice(0, 10))

let changeDateCycle = async () => {
  await axiosIns
    .get("communication?date=" + dateCycle.value)
    .then(res => {
      loaded.value = false
      notesCount = res.data.posts
      devoirsCount = res.data.devoirs
      ressCount = res.data.ressources
      albumsCount = res.data.albums
      commentCount = res.data.comments
      reponsesCount = res.data.reponses
      simpleStatisticsCards[0].title = reponsesCount
      simpleStatisticsCards[1].title = commentCount
      messagesCount = res.data.messages
      reclamationCount = res.data.reclamation
      loaded.value = true
    })
    .catch(err => {
      console.log(err)
    })
}

// async function getSites(){
//   let res = await axiosIns
//     .get('getSites')
//   const getSites = res.data

//   sites.value = getSites.sites
//   console.log(sites.value.length )
// }
</script>

<template>
  <VRow>
    <VCol cols="12" md="12" class="d-flex justify-end">
      <VCol v-if="loaded" cols="12" md="6" sm="6" lg="6">
        <div v-if="false" class="date-picker-wrapper d-flex">
          <AppDateTimePicker v-model="dateCycle" range multiple picker-date prepend-inner-icon="tabler-calendar"
            density="compact" :config="{ position: 'auto right' }" @change="changeDateCycle" />
        </div>
        <VueDatePicker v-model="date" range :preset-ranges="presetRanges" @change="changeValue"
          @period-selected="getDate">
          <template #yearly="{ label, range, presetDateRange }">
            <span @click="presetDateRange(range)">{{ label }}</span>
          </template>
        </VueDatePicker>
      </VCol>
    </VCol>
    <!-- 👉 Congratulation John -->
    <VCol v-if="loaded" cols="12" lg="3" md="3" sm="6">
      <CommunicationHead cardname="Notes d'information" :data="notesCount" :color="simpleStatisticsDemoCards[0].color"
        :icon="simpleStatisticsDemoCards[0].icon" />
    </VCol>

    <VCol v-if="loaded" cols="12" md="3" sm="6" lg="3">
      <CommunicationHead cardname="Albums photo" :data="albumsCount" :color="simpleStatisticsDemoCards[1].color"
        :icon="simpleStatisticsDemoCards[1].icon" />
    </VCol>

    <VCol v-if="loaded" cols="12" md="3" sm="6" lg="3">
      <CommunicationHead cardname="Devoirs" :data="devoirsCount" :color="simpleStatisticsDemoCards[2].color"
        :icon="simpleStatisticsDemoCards[2].icon" />
    </VCol>

    <VCol v-if="loaded" cols="12" md="3" sm="6" lg="3">
      <CommunicationHead cardname="Ressources" :data="ressCount" :color="simpleStatisticsDemoCards[3].color"
        :icon="simpleStatisticsDemoCards[3].icon" />
    </VCol>
    <!-- 👉 Congratulation John -->
    <VCol v-if="loaded" cols="12" lg="3" md="3" sm="6">
      <CommunicationHead cardname="Messages" :data="messagesCount" :color="simpleStatisticsDemoCards[4].color"
        :icon="simpleStatisticsDemoCards[4].icon" />
    </VCol>
    <VCol v-if="loaded" cols="12" lg="3" md="3" sm="6">
      <CommunicationHead cardname="Demandes et réclamations" :data="reclamationCount"
        :color="simpleStatisticsDemoCards[5].color" :icon="simpleStatisticsDemoCards[5].icon" />
    </VCol>
    <VCol v-if="loaded" cols="12" lg="3" md="3" sm="6">
      <CommunicationHead :cardname="simpleStatisticsCards[0].subTitle" :data="simpleStatisticsCards[0].title"
        :color="simpleStatisticsCards[0].color" :icon="simpleStatisticsCards[0].icon" />
    </VCol>
    <VCol v-if="loaded" cols="12" lg="3" md="3" sm="6">
      <CommunicationHead :cardname="simpleStatisticsCards[1].subTitle" :data="simpleStatisticsCards[1].title"
        :color="simpleStatisticsCards[1].color" :icon="simpleStatisticsCards[1].icon" />
    </VCol>

    <VCol v-if="false" cols="12" lg="3" md="3" sm="6">
      <CommunicationBestRadial page-title="messages" page-desc="87% des messages répondus" :page-count="messagesCount"
        style="height: 100%" />
    </VCol>
    <VCol v-if="false" cols="12" lg="3" md="3" sm="6">
      <CommunicationBestRadial page-title="demandes & réclamations" page-desc="87% des demandes traités"
        :page-count="reclamationCount" style="height: 100%" />
    </VCol>
    <VCol v-if="false" cols="12" sm="6" md="4" lg="3">
      <VCard style="height: 100%; text-align: center">
        <VCardText>
          <VAvatar :color="simpleStatisticsCards[0].color" variant="tonal" size="42">
            <VIcon :icon="simpleStatisticsCards[0].icon" />
          </VAvatar>

          <h6 class="text-h5 mt-3">
            {{ simpleStatisticsCards[0].title }}
          </h6>
          <p class="text-md text-disabled mt-1 mb-0">
            {{ simpleStatisticsCards[0].subTitle }}
          </p>
        </VCardText>
      </VCard>
    </VCol>
    <VCol v-if="false" cols="12" sm="6" md="4" lg="3">
      <VCard style="height: 100%; text-align: center">
        <VCardText>
          <VAvatar :color="simpleStatisticsCards[1].color" variant="tonal" size="42">
            <VIcon :icon="simpleStatisticsCards[1].icon" />
          </VAvatar>

          <h6 class="text-h5 mt-3">
            {{ simpleStatisticsCards[1].title }}
          </h6>
          <p class="text-md text-disabled mt-1 mb-0">
            {{ simpleStatisticsCards[1].subTitle }}
          </p>
        </VCardText>
      </VCard>
    </VCol>

    <!-- 👉 Sales by Countries -->
    <VCol v-if="loaded" cols="12" sm="6" lg="6">
      <CommunicationBestPub :sales-by-countries="salesByCountries" />
    </VCol>
    <!-- 👉 Total Communication Par Categorie -->

    <VCol v-if="loaded " cols="12" sm="6" lg="6" >
      <VCard class="pa-6" style="height:100%">
        <VCardTitle>
          Total Communication par catégorie
        </VCardTitle>
        <VCardText class="pa-6">
          <ComByCat :labels="chartLabels" :data="chartData" />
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
  </VRow>
</template>

<style lang="scss">
@use "@core/scss/template/libs/apex-chart.scss";

.flat-picker-custom-style {
  block-size: 40px;
}

.flatpickr-input {
  block-size: 40px;
}
</style>
