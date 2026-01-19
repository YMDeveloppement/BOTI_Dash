<script setup>
import axiosIns from "@/plugins/axios"
import DepenceChart1 from "@/views/analytics/finance_v1/depenceChart1.vue"
import DepenceChart2 from "@/views/analytics/finance_v1/depenceChart2.vue"
import PayementByCycleChartJsHorizontalBarChart from "@/views/analytics/finance_v1/payementByCycleChartJsHorizontalBarChart.vue"
import PayementByMode from "@/views/analytics/finance_v1/payementByMode.vue"
import RetardByCycleChartJsHorizontalBarChart from "@/views/analytics/finance_v1/retardByCycleChartJsHorizontalBarChart.vue"
import StatePayementChart from "@/views/analytics/finance_v1/statePayementChart.vue"
import { useRouter } from 'vue-router'
import ImgEmpty from '../components/imgEmpty.vue'

const router = useRouter()

//check
const loaded = ref(false)
const siteLoaded = ref(false)
const dataReturned = ref(true)

//filter
/* #### site #### */
const site = ref(null)
const sites = ref([])

// #### mounths
const month = ref(null)
const months = ref([])
const previous = ref("")

//chart 1
const labels = ref([])
const labelsDepenseChart1 = ref([])
const dataDepenseBudgetChart1 = ref([])
const dataDepenseRealiserChart1 = ref([])
const dataChartdepence4 = ref({ "budget":dataDepenseBudgetChart1.value , "realiser" : dataDepenseRealiserChart1.value })

const labelsChart4 = ref(["Paiements","A encaisser"])
const dataChart4 = ref([])

const labelsModePayement = ref([])
const modePayement = ref([])

const totalCa = ref(0)
const totalRealiser = ref(0)
const totalEncaisse = ref(0)
const totalRetartd = ref(0)
const ca = ref([])
const realiser = ref([])
const encaisse = ref([])
const retard = ref([])

const dataChart1 = ref({})
const dataChart2 = ref({})

//chart 2
const colors = ref([
  { "color" : "#00cfe8", "backgroundColor" : "#00cfe830" },
  { "color" : "#6610f2", "backgroundColor" : "#6610f230" },
  { "color" : "#7367f0", "backgroundColor" : "#7367f030" },
  { "color" : "#ea5455", "backgroundColor" : "#ea545530" },
  { "color" : "#ff9f43", "backgroundColor" : "#ff9f4330" },
  { "color" : "#ffc107", "backgroundColor" : "#ffc10730" },
  { "color" : "#28c76f", "backgroundColor" : "#28c76f30" },
  { "color" : "#20c997", "backgroundColor" : "#20c99730" },
  { "color" : "#17a2b8", "backgroundColor" : "#17a2b830" },
  { "color" : "#7367f0", "backgroundColor" : "#7367f030" },
  { "color" : "#82868b", "backgroundColor" : "#82868b30" },
  { "color" : "#82868b", "backgroundColor" : "#82868b30" },
])

onMounted(() => {
  getSites()
  axiosIns.get("/rapportFinancier").then(res => {
    if (res.data.authorised === false) {
      // authorised.value = false
      router.push("/")
    }
    
    // console.log(res.data.depence)
    labels.value = res.data.cycles

    labelsModePayement.value = res.data.payementModeData.titles
    modePayement.value = res.data.payementModeData.values

    ca.value = res.data.caByCycle
    realiser.value = res.data.realiserByCycle
    encaisse.value = res.data.encaisseByCycle
    
    let retartdValue = []

    for(let i=0 ; i < realiser.value.length ; i++){
      // console.log("ca" ,ca.value[i] - realiser.value[i])
      retartdValue.push( ca.value[i] - realiser.value[i]) 
      retard.value = retartdValue
    }
    
    dataChart1.value = { "ca":ca.value  , "encaisse" : encaisse.value , "realiser":realiser.value }
    dataChart2.value = { "ca":ca.value , "retard" : retard.value }
    
    // console.log(dataChart1.value)
    // console.log('nnnnnn',ca.value,realiser.value,encaisse.value,retard.value)

    totalCa.value = new Intl.NumberFormat().format((res.data.ca).toFixed(2))
    totalRealiser.value = new Intl.NumberFormat().format((res.data.realiser).toFixed(2))
    totalEncaisse.value = new Intl.NumberFormat().format((res.data.encaisse).toFixed(2))
    totalRetartd.value = new Intl.NumberFormat().format((res.data.rest).toFixed(2))
    
    // totalCa.value = res.data.ca
    // totalRealiser.value = res.data.realiser
    // totalEncaisse.value = res.data.encaisse
    // totalRetartd.value = res.data.rest

    console.log([(res.data.encaisse * 1000) , ((res.data.realiser * 1000) - (res.data.encaisse * 1000))])
    dataChart4.value = [(res.data.encaisse * 1000) , ((res.data.realiser * 1000) - (res.data.encaisse * 1000))]
    
    // depense
    
    labelsDepenseChart1.value = res.data.depence.Label
    dataDepenseRealiserChart1.value = (res.data.depence.Montant)
    dataDepenseBudgetChart1.value = res.data.depence.Budget
    dataChartdepence4.value = { "budget":dataDepenseBudgetChart1.value , "realiser" : dataDepenseRealiserChart1.value }

    // console.log("nnnn",res.data.depence)
    // ########################

    months.value = res.data.months
    loaded.value = true

  })
})
function clearFields(){
  labels.value = []
  labelsDepenseChart1.value = []
  dataDepenseBudgetChart1.value = []
  dataDepenseRealiserChart1.value = []
  dataChartdepence4.value = { "budget":dataDepenseBudgetChart1.value , "realiser" : dataDepenseRealiserChart1.value }

  labelsChart4.value = ["Paiements","A encaisser"]
  dataChart4.value = []

  labelsModePayement.value = []
  modePayement.value = []

  totalCa.value = 0
  totalRealiser.value = 0
  totalEncaisse.value = 0
  totalRetartd.value = 0
  ca.value = []
  realiser.value = []
  encaisse.value = []
  retard.value = []

  dataChart1.value = {}
  dataChart2.value = {}
}

function getApi(){

  let link = "/rapportFinancier?site="+site.value+"&month="+month.value+"&previous="+previous.value
  axiosIns.get(link).then(res => {
    if (res.data.authorised === false) {
      authorised.value = false
      router.push("/")
    }

    clearFields()

    labels.value = res.data.cycles

    labelsModePayement.value = res.data.payementModeData.titles
    modePayement.value = res.data.payementModeData.values

    // console.log('set new val' , modePayement.value)
    ca.value = res.data.caByCycle
    realiser.value = res.data.realiserByCycle
    encaisse.value = res.data.encaisseByCycle
    
    let retartdValue = []

    for(let i=0 ; i < realiser.value.length ; i++){
      // console.log("ca" ,ca.value[i] - realiser.value[i])
      retartdValue.push( ca.value[i] - realiser.value[i]) 
      retard.value = retartdValue
    }
    
    dataChart1.value = { "ca":ca.value  , "encaisse" : encaisse.value , "realiser":realiser.value }
    dataChart2.value = { "ca":ca.value , "retard" : retard.value }
    
    // console.log(dataChart1.value)
    // console.log('nnnnnn',ca.value,realiser.value,encaisse.value,retard.value)
    dataChart4.value = [(res.data.encaisse * 1000) , ((res.data.realiser * 1000) - (res.data.encaisse * 1000) )]

    totalCa.value = new Intl.NumberFormat().format((res.data.ca).toFixed(2))
    totalRealiser.value = new Intl.NumberFormat().format((res.data.realiser).toFixed(2))
    totalEncaisse.value = new Intl.NumberFormat().format((res.data.encaisse).toFixed(2))
    totalRetartd.value = new Intl.NumberFormat().format((res.data.rest).toFixed(2))
    
    // totalCa.value = res.data.ca
    // totalRealiser.value = res.data.realiser
    // totalEncaisse.value = res.data.encaisse
    // totalRetartd.value = res.data.rest

    // console.log([totalCa.value,totalRealiser.value,totalEncaisse.value,totalRetartd.value])
    
    // depense
    
    labelsDepenseChart1.value = res.data.depence.Label
    dataDepenseRealiserChart1.value = (res.data.depence.Montant)
    dataDepenseBudgetChart1.value = res.data.depence.Budget
    dataChartdepence4.value = { "budget":dataDepenseBudgetChart1.value , "realiser" : dataDepenseRealiserChart1.value }

    // console.log("nnnn",res.data.depence)
    // ########################

    months.value = res.data.months
    loaded.value = true

  })
}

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
</script>

<template>
  <div>
    <VCard class=" pa-6">
      <VRow class="d-flex justify-end">
        <VCol
          cols="3"
          md="3"
          sm="4"
        >
          <div>
            <VSelect
              v-if="sites.length>1"
              v-model="site"
              clearable
              :items="sites"
              label="Sites"
            />
          </div>
        </VCol>
        <VCol
          cols="3"
          md="3"
          sm="4"
        >
          <div>
            <VSelect
              v-model="month"
              clearable
              :items="months"
              label="Mois"
            />
          </div>
          <div>
            <VCheckbox
              v-model="previous"
              label="Inclure les mois précédents"
            />
          </div>
        </VCol>
        <VCol
          cols="1"
          md="1"
          sm="2"
        >
          <VBtn
            style="width: 100%"
            @click="getApi"
          >
            <VIcon
              v-if="dataReturned"
              size="24"
              icon="tabler-search"
            />
            <VProgressCircular
              v-else
              color="purple"
              size="24"
              indeterminate
            />

          <!-- Rechercher -->
          </VBtn>
        </VCol>
      </VRow>
    </VCard>

    <VCard class="text-center pa-3 mt-6">
      <h2>Situation actuelle</h2>
    </VCard>
    <VRow class="mt-3">
      <VCol cols="3">
        <VCard class="pa-3 d-flex flex-column justify-center align-center">
          <div class=" mb-3">
            <VAvatar
              style="background:#00cfe830"
              size="55"
            >
              <h3 style="color:#00cfe8">
                CA
              </h3>
            </VAvatar>
          </div>
          <div>
            <span class="pr-1 text-h4 ">{{ totalCa }}</span>
            <span class="font-weight-bold">Kmad </span>
          </div>
          <div class="pt-3">
            CA prévisionnel sur l'année
          </div>
        </VCard>
      </VCol>
      <VCol cols="3">
        <VCard class="pa-3 d-flex flex-column justify-center align-center">
          <div class=" mb-3">
            <VAvatar
              size="55"
              color="#ffc10730"
            >
              <VIcon
                class="text-color-gold"
                icon="tabler-brand-cashapp"
              />
            </VAvatar>
          </div>
          <div>
            <span class="text-h4 pr-1">{{ totalRealiser }}</span>
            <span class="font-weight-bold">Kmad</span>
          </div>
          <div class="pt-3">
            CA réalisé
          </div>
        </VCard>
      </VCol>
      <VCol cols="3">
        <VCard class="pa-3 d-flex flex-column justify-center align-center">
          <div class=" mb-3">
            <VAvatar
              size="55"
              color="#20c99730"
            >
              <VIcon
                class="text-color-green"
                icon="tabler-moneybag"
              />
            </VAvatar>
          </div>
          <div>
            <span class="text-h4 pr-1">{{ totalEncaisse }}</span>
            <span class="font-weight-bold">Kmad </span>
          </div>
          <div class="pt-3">
            Encaissés
          </div>
        </VCard>
      </VCol>
      <VCol cols="3">
        <VCard class="pa-3 d-flex flex-column justify-center align-center">
          <div class=" mb-3">
            <VAvatar
              color="#EA545530"
              size="55"
            >
              <VIcon
                class="text-color-red"
                icon="tabler-currency-real"
              />
            </VAvatar>
          </div>
          <div>
            <span class="text-h4 pr-1">{{ totalRetartd }}</span>
            <span class="font-weight-bold">Kmad </span>
          </div>
          <div class="pt-3">
            Retard de paiement à ce jour
          </div>
        </VCard>
      </VCol>
    </VRow>
    <VCard
      v-if="loaded == false "
      class="d-flex mt-5 align-center justify-center pa-5"
    >
      <VProgressCircular
        color="purple"
        size="24"
        indeterminate
      />
    </VCard>
    <VCard class="text-center pa-3 mt-6">
      <h2>Situation des encaissements et retards</h2>
    </VCard>
    <VRow
      v-if="loaded && labels.length >0"
      class="mt-3"
    >
      <VCol
        cols="6"
      >
        <VCard class="heightCard">
          <VCardTitle class="py-6">
            Encaissements par cycle Vs chiffre d'affaire
          </VCardTitle>
          <VCardText>
            <PayementByCycleChartJsHorizontalBarChart
              :data="dataChart1"
              :labels="labels"
              :colors="colorChart1"
            />  
          </VCardText>
        </VCard>
      </VCol>
      <VCol cols="6">
        <VCard class="heightCard">
          <VCardTitle class="py-6">
            Retards de paiements par cycle
          </VCardTitle>
          <VCardText>
            <RetardByCycleChartJsHorizontalBarChart
              :data="dataChart2"
              :labels="labels"
              :colors="colorChart2"
            />  
          </VCardText>
        </VCard>
      </VCol>
    </VRow>
    <VRow
      v-if="loaded && labels.length >0"
      class="mt-3"
    >
      <VCol
        v-if="loaded && labels.length >0"
        cols="6"
      >
        <VCard class="heightCard">
          <VCardTitle class="py-6">
            Répartition des Paiements par moyen
          </VCardTitle>
          <VCardText style="max-height: 400px;">
            <PayementByMode
              v-if="modePayement.length > 0"
              :data="modePayement"
              :labels="labelsModePayement"
            />
            <div
              v-else
              style="height: 382px"
            >
              <ImgEmpty />
            </div>
          </VCardText>
        </VCard>
      </VCol>
      <VCol cols="6">
        <VCard class="heightCard">
          <VCardTitle class="py-6">
            Suivi des encaissements
          </VCardTitle>
          <VCardText style=" height:400px !important">
            <StatePayementChart
              :data="dataChart4"
              :labels="labelsChart4"
            />
          </VCardText>
        </VCard>
      </VCol>
    </VRow>
    <VCard class="text-center pa-3 mt-6">
      <h2>Situation des dépenses</h2>
    </VCard>
    <VRow
      v-if="loaded && labels.length >0"
      class="mt-3"
    >
      <VCol cols="6">
        <VCard class="heightCard">
          <VCardTitle class="py-6">
            Répartition des Paiements par moyen
          </VCardTitle>
          <VCardText style="max-height: 400px;">
            <DepenceChart1
              v-if="dataChartdepence4.length>0"
              :data="dataChartdepence4"
              :labels="labelsDepenseChart1"
            /> 
            <div
              v-else
              style="height: 382px"
            >
              <ImgEmpty />
            </div>
          </VCardText>
        </VCard>
      </VCol>
      <VCol cols="6">
        <VCard class="heightCard">
          <VCardTitle class="py-6">
            Dépenses par catégoires
          </VCardTitle>
          <VCardText style=" height:400px !important">
            <DepenceChart2
              v-if="dataDepenseRealiserChart1.length>0"
              :data="dataDepenseRealiserChart1"
              :labels="labelsDepenseChart1"
            />
            <div
              v-else
              style="height: 382px"
            >
              <ImgEmpty />
            </div>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>

  </div>
</template>

<style scoped>
  .heightCard{
    min-height: 500px !important;
    max-height: 500px !important;
  }
</style>