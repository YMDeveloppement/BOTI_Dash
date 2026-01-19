<script setup>
import axiosIns from "@/plugins/axios";
import { endOfMonth, startOfMonth, subMonths } from "date-fns";
import { useTheme } from "vuetify";
import { useRouter } from 'vue-router'
let router = useRouter()
//check
const loaded = ref(false)
const siteLoaded = ref(false)
const dataReturned = ref(true)

//filter
const site = ref(null)
const sites = ref([])

//links
//counts Part
const listCountGrouped = ref([])
const listCount = ref()
const linkCollabs = ref("")

//
const header = ref([])
const bodyData = ref([])

//datePicker
const date = ref(null)
const startDate = new Date()
const endDate = new Date(new Date().setDate(startDate.getDate() + 7))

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

//themes
const vuetifyTheme = useTheme()
const currentTheme = vuetifyTheme.current.value.colors

onMounted(async () => {
  getSites()
  axiosIns.get("/explCollaborateur").then(res => {
    if (res.data.authorised === false) {
      router.push("/")
    }
    header.value = res.data.header
    bodyData.value = res.data.rows
    listCountGrouped.value = res.data.listCounts.countsByRole
    linkCollabs.value = res.data.links.linkCollabs
    console.log(listCountGrouped.value)
    listCount.value = res.data.listCounts.totalCollabs
    loaded.value = true
  })
})

async function getSites() {
  axiosIns
    .get("/getSites")
    .then(res => {
      let getData = res.data
      sites.value = getData.sites
      siteLoaded.value = true
    })
    .catch(err => {
      console.log(err)
    })
}

// watch for sites
function getApi() {
  loaded.value = false
  let link = "/explCollaborateur?site=" + site.value + "&date=" + date.value
  axiosIns
    .get(link)
    .then(res => {
      if (res.data.authorised === false) {
        router.push("/")
      }
      listCountGrouped.value = []
      listCount.value = 0
      linkCollabs.value = ""
      bodyData.value = []
      dataReturned.value = false
      header.value = res.data.header
      bodyData.value = res.data.rows
      listCountGrouped.value = res.data.listCounts.countsByRole
      listCount.value = res.data.listCounts.totalCollabs
      linkCollabs.value = res.data.links.linkCollabs

      loaded.value = true
      dataReturned.value = true
    })
    .catch(err => {
      console.log(err)
    }).finally(()=>{
  loaded.value = true

    })
}
</script>

<template>
  <VCard style="
        padding: 10px;
        overflow: visible;
        z-index: 1;
        width: 100%;
      " class="mb-3 sticky-nav d-flex justify-space-around pa-10">
    <VRow>
      <VCol cols="6">
        <h3>Analyse des exploitations pour les collaborateurs :</h3>
      </VCol>
      <VCol cols="2">
        <div>
          <VSelect v-if="sites.length > 1" v-model="site" :items="sites" label="Sites" clearable />
        </div>
      </VCol>
      <VCol cols="3">
        <VueDatePicker v-model="date" range :preset-ranges="presetRanges" style="max-width : 300px">
          <template #yearly="{ label, range, presetDateRange }">
            <span @click="presetDateRange(range)">{{ label }}</span>
          </template>
        </VueDatePicker>
      </VCol>
      <VCol cols="12" sm="1">
        <VBtn style="width: 100%" @click="getApi">
          <VIcon v-if="dataReturned" size="24" icon="tabler-search" />
          <VProgressCircular v-else color="purple" size="24" indeterminate />

          <!-- Rechercher -->
        </VBtn>
      </VCol>
    </VRow>
  </VCard>
  <div v-if="loaded">

    <!-- fitere classe  -->

    <VRow>
      <VCol cols="4" class="d-flex flex-column justify-space-between ">
        <VCard class="px-3 pt-3 pb-2">
          <VCardTitle>
            <span>Total des collaborateurs </span>
          </VCardTitle>
          <VCardText class="py-2">
            <div class="d-flex align-center py-2">
              <VAvatar size="40" icon="tabler-users-group" class="text-h6 iconCollab" />
              <h6 class="text-h5 pl-5">
                {{ listCount }} <span class="text-h6">collaborateurs</span>
              </h6>
            </div>
            <div class="py-2">
              <VBtn :href="linkCollabs" target="_blank">
                <VIcon size="24" icon="tabler-trending-up" />
                <span class="pl-2 text-body-1 text-white">Voir la liste</span>
              </VBtn>
            </div>
          </VCardText>
        </VCard>
      </VCol>


      <VCol cols="8">
        <!-- ///////////////////// -->
        <VCard class="px-3 pt-3">
          <!-- ///////////////////// -->
          <VCardTitle>
            Total des collaborateurs par role
          </VCardTitle>
          <VCardText>
            <VRow class="d-flex py-6">
              <VSheet class="mx-auto" max-width="100%">
                <VSlideGroup show-arrows>
                  <VSlideGroupItem v-for="(item, index) in listCountGrouped" :key="index"
                    v-slot="{ isSelected, toggle }">
                    <div class="d-flex align-center px-6 ">
                      <VAvatar size="40" class="text-h4" :color="item.color.backgroundColor">
                        <VIcon :icon="item.icon" :color="item.color.color" />
                      </VAvatar>
                      <span class="pa-2 text-body-2">
                        <div class="text-h6">{{ item.value }}</div>
                        <div>{{ item.label }}</div>
                      </span>
                    </div>
                  </VSlideGroupItem>
                </VSlideGroup>
              </VSheet>
            </VRow>
          </VCardText>
          <VCardText />
        </VCard>
      </VCol>
    </VRow>
    <!-- Tables -->
    <VCard style="padding: 10px" class="mb-3 sticky-nav mt-3">
      <VRow v-if="!loaded" class="align-items-center">
        <VCol cols="12" lg="12" style="position: relative; height: 50vh">
          <div class="loading">
            <div class="effect-1 effects" />
            <div class="effect-2 effects" />
            <div class="effect-3 effects" />
          </div>
        </VCol>
      </VRow>
      <VTable v-if="loaded" class="text-no-wrap invoice-list-table" style="width: 100%" fixed-header height="60vh">
        <thead class="text-uppercase">
          <tr>
            <th v-for="(title, index) in header" :key="index" scope="col" class="text-left">
              {{ title }}
            </th>
          </tr>
        </thead>
        <tbody v-if="bodyData.length > 0">
          <tr v-for="(collab, index) in bodyData" :key="index">
            <td v-for="(value, key) in collab" :key="key" style="text-align: center">
              <span v-if="value > 0" class="data-span text-h6 font-weight-black" v-html="value" />
              <span v-else class="data-span" v-html="value" />
            </td>
          </tr>
        </tbody>
        <tfoot v-if="bodyData.length < 1">
          <tr>
            <td colspan="8" class="text-center text-body-1">
              Il n y'a aucun collaborateur
            </td>
          </tr>
        </tfoot>
      </VTable>
    </VCard>
  </div>
  <div v-else class="w-100 d-flex align-center justify-center">
    <v-progress-circular color="primary" indeterminate></v-progress-circular>
  </div>

</template>

<style lang="scss" scoped>
@use "@core/scss/template/libs/apex-chart.scss";
</style>

<style scoped>
.iconCollab {
  background-color: rgba(115, 103, 240, .16);
  color: #7367f0;
}

table tbody tr:nth-child(even) {
  background-color: #545a7a50 !important;
  /* Your styles here */
}
</style>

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
  background-color: #706f6f4d;
  box-shadow: inset 0 0 1px rgba(0, 0, 0, 30%);
}

table tbody tr td:first-of-type {
  /* Your styles here */
  text-align: left !important;
}
</style>

<style lang="scss" scoped>
@use "@core/scss/template/libs/apex-chart.scss";

#navbar-filter {
  display: flex;
  align-items: center;
}

@media print {
  #navbar-filter {
    display: none !important;
  }

  .invoice-list-table {
    overflow: auto;
    block-size: 100%;
  }

  .print {
    display: none !important;
  }
}
</style>
