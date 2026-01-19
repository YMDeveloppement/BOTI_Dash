<script setup>
import axiosIns from "@/plugins/axios"
import EncaissDay from "@/views/analytics/rapportfinanciere/chartencaiss1.vue"
import EncaissMonth from "@/views/analytics/rapportfinanciere/chartencaissMonth.vue"
import DepenceChart1 from "@/views/analytics/rapportfinanciere/depenceChart1.vue"
import RetardChart from "@/views/analytics/rapportfinanciere/retardChart.vue"
import { useRouter } from 'vue-router'

const router = useRouter()

//check
const siteLoaded = ref(false)
const dataReturned = ref(true)

//filter
/* #### site #### */
const site1 = ref(null)
const site2 = ref(null)
const sites = ref([])

// #### mounths
const month = ref(null)
const months = ref([])
const previous = ref("")

//caisses
const caisse = ref(null)
const caisses = ref([])


//chart 1
const labelsChart1 = ref([])
const dataChart1 = ref({})

const labelsChart2 = ref([])
const dataChart2 = ref({})

const labelsChart3 = ref([])
const dataChart3 = ref({})
const allSites = ref({})

const labelsChart4 = ref([])
const dataChart4 = ref({})

const labelsChart5 = ref([])
const dataChart5 = ref([])
const dpalias1 = ref([])
const dataChart6 = ref([])
const labelsChart6 = ref([])


//check returned Data
const dataPart1 = ref(false)
const dataPart2 = ref(false)
const dataPart3 = ref(false)
const dataPart4 = ref(false)

const colors1= ['#409da5' ,"#ffe000", '#cbb5db' , "#2ce386"  ] 
const colors2= ["#20c997" ,"#17a2b8" ,"#7367f0" ,'#0c5ce5','#ffc107', "#20c99730" ,"#82868b30"]


//chart 2



onMounted( async() => {
  getSites()
  getFirstPart()
  getSecondPart()
  getdepencePart()
})


async function getFirstPart(){
  dataPart1.value = false
  let link ="/financier_avance_encaiss?site="+site1.value+"&caisse="+caisse.value
    
  axiosIns.get(link).then(res => {

    if (res.data.authorised === false) {
      // authorised.value = false
      router.push("/")
    }

    labelsChart1.value = []
    dataChart1.value = []
    labelsChart2.value = []
    dataChart2.value = []
    dataChart1.value = res.data.encaissDay.values
    labelsChart1.value = res.data.encaissDay.labels
    dataChart2.value = res.data.encaissMonth.values
    labelsChart2.value = res.data.encaissMonth.labels
    caisses.value = res.data.caisses
    dataPart1.value = true

  })

}

async function getSecondPart(){
  dataPart2.value = false
  
  let link ="/financier_avance_retard?site="+site2.value
  axiosIns.get(link).then(res => {
    if (res.data.authorised === false) {
      // authorised.value = false
      router.push("/")
    }
    labelsChart3.value = []
    dataChart3.value = []
    labelsChart4.value = []
    dataChart4.value = []
    allSites.value = []
    dataChart3.value = res.data.retard.values
    labelsChart3.value = res.data.retard.labels
    dataChart4.value = res.data.retardMonth.values
    labelsChart4.value = res.data.retardMonth.labels
    allSites.value = Object.values(res.data.retard.allSites)
    
    console.log("chart3" ,( dataChart3.value),labelsChart3.value ,(allSites.value))
    
  })
  dataPart2.value = true
}

async function getdepencePart(){
  dataPart3.value = false

  let link ="/financier_avance_depence"
  axiosIns.get(link).then(res => {
    if (res.data.authorised === false) {
      // authorised.value = false
      router.push("/")
    }
    labelsChart5.value = []
    dataChart5.value = []
    labelsChart6.value = []
    dataChart6.value = []
    dpalias1.value = []

    dataChart5.value = res.data.depenceDays.values
    labelsChart5.value = res.data.depenceDays.labels
    dataChart6.value = res.data.depenseMonth.values
    labelsChart6.value = res.data.depenseMonth.labels
    dpalias1.value = ["Aujourd'hui" ,"Hier","Avant hier"]
    dataPart3.value = true
    console.log("chartddddddd3" ,( dataChart6.value),labelsChart6.value ,(dpalias1.value))
    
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
    <VCard class=" pa-6 d-flex justify-start align-center">
      <VIcon
        color="#20c997"
        size="50"
        icon="tabler-chart-infographic"
      />
      <h2 class="pa-4 text-center">
        Rapport financière avancé
      </h2>
    </VCard>
    <!-- ###################Part 1################## -->
    <!-- //filter 1 -->
    <VCard class="text-center pa-3 mt-6">
      <VRow>
        <VCol
          cols="3"
          md="3"
          sm="4"
        >
          <div>
            <VSelect
              v-if="sites.length>0"
              v-model="site1"
              clearable
              :items="sites"
              label="Sites"
            />
          </div>
        </VCol>
        <VCol
          cols="3"
          md="3"
          sm="2"
        >
          <div>
            <VSelect
              v-model="caisse"
              clearable
              :items="caisses"
              label="Caisses"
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
            @click="getFirstPart"
          >
            <VIcon
              v-if="dataPart1"
              size="24"
              icon="tabler-search"
            />
            

          <!-- Rechercher -->
          </VBtn>
        </VCol>
      </VRow>
    </VCard>
    <VCard
      class="mt-6 pa-6"
    >
      <h2 class="text-center">
        Situation actuelle
      </h2>
      <div
        v-if="!dataPart1"
        class="d-flex justify-center pa-6"
      >
        <VProgressCircular
          color="purple"
          size="24"
          indeterminate
        />
      </div>
      <VRow
        class="mt-3"
      >
        <VCol
          cols="6"
        >
          <VCard
            class="heightCard"
          > 
            <VCardTitle class="py-6">
              Encaissements par jour
            </VCardTitle>
            <VCardText>
              <EncaissDay
                :data="dataChart1"
                :labels="labelsChart1"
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
              <EncaissMonth
                :data="dataChart2"
                :labels="labelsChart2"
              />
            </VCardText>
          </VCard>
        </VCol>
      </VRow>
    </VCard>
    <!-- ###################Part 2################## -->
    <VCard
      v-if="dataPart1"
      class="mt-6 pa-4"
    >
      <VRow class="d-flex justify-start">
        <VCol
          cols="3"
          md="3"
          sm="4"
        >
          <div>
            <VSelect
              v-if="sites.length>0"
              v-model="site2"
              clearable
              :items="sites"
              label="Sites"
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
            @click="getSecondPart"
          >
            <VIcon
              v-if="dataPart1"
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
    <VCard
      class="mt-6 pa-6"
    >
      <!-- ###################Part 2################## -->
      <h2 class="text-center">
        Situation des retards de paiement
      </h2>
      <div
        v-if="!dataPart2"
        class="d-flex justify-center pa-6"
      >
        <VProgressCircular
          color="purple"
          size="24"
          indeterminate
        />
      </div>
      <VRow
        class="mt-4"
      >
        <VCol cols="6">
          <VCard
            class="heightCard"
          > 
            <VCardTitle class="py-6">
              Retard de paiement global sur l'année
            </VCardTitle>
            <VCardText>
              <RetardChart
                :data="dataChart3"
                :labels="labelsChart3"
                :alias="allSites"
                :colors="colors1"
              />
            </VCardText>
          </VCard>
        </VCol>
        <VCol cols="6">
          <VCard
            class="heightCard"
          > 
            <VCardTitle class="py-6">
              Retards de paiement du mois
            </VCardTitle>
            <VCardText>
              <RetardChart
                :data="dataChart4"
                :labels="labelsChart4"
                :alias="allSites"
                :colors="colors2"
              />
            </VCardText>
          </VCard>
        </VCol>
      </VRow>
    </VCard>
    <!-- ###################Part 3################## -->
    <VCard
      class="mt-6 pa-6"
    >
      <h2 class="text-center my-6">
        Situation des dépenses
      </h2>
      <VRow
        class="mt-4"
      >
        <VCol cols="6">
          <VCard
            class="heightCard"
          > 
            <VCardTitle class="py-6">
              Dépenses par jour
            </VCardTitle>
            <VCardText>
              <DepenceChart1
                :data="dataChart5"
                :labels="labelsChart5"
                :alias="dpalias1"
              />
            </VCardText>
          </VCard>
        </VCol>

        <VCol cols="6">
          <VCard
            class="heightCard"
          > 
            <VCardTitle class="py-6">
              Dépenses par mois
            </VCardTitle>
            <VCardText>
              <DepenceChart1
                :data="dataChart6"
                :labels="labelsChart6"
                :alias="dpalias1"
              />
            </VCardText>
          </VCard>
        </VCol>
      </VRow>
    </VCard>
  </div>
</template>

<style scoped>
  .heightCard{
    min-height: 500px !important;
    max-height: 500px !important;
  }
  .heightSmalCart{
    min-height: 170px !important;
    max-height: 170px !important;
  }
</style>

