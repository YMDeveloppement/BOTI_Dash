<script setup>
import axiosIns from "@/plugins/axios"
import CaByMonth from "@/views/analytics/chiffre_affaire/caByMonth.vue"
import CaByService from "@/views/analytics/chiffre_affaire/caByService.vue"
import CaByNiveau from "@/views/analytics/chiffre_affaire/caByNiveau.vue"
import CaStatics from "@/views/analytics/chiffre_affaire/caStatics.vue"
import { onMounted, ref } from 'vue'

// filter data
const promos =ref([])
const niveaux =ref([])
const sites =ref([])
const listMonth =ref([])
const services =ref([])

const promo =ref("")
const site =ref("")
const mois =ref("")
const niveau =ref("")
const service =ref("")
const previous =ref(false)

// Api data 
const loaded = ref(false)

const caBySiteData = ref([])
const caBySiteLabels = ref([])
const commulBySiteData = ref([])
const newCommulBySiteData = ref([])
const commulBySiteLabels = ref([])
const siteBySiteData = ref([])
const siteBySiteLabels = ref([])
const caByServiceData = ref([])
const caByServiceLabels = ref([])
const caByCycleData = ref([])
const caByCycleLabels = ref([])
const caByNiveauData = ref([])
const caByNiveauLabels = ref([])


const eleveCount = ref(0)
const caMontant = ref(0)


onMounted(()=>{
  getFilterApi()
  chiffreAffairApi()
})

function getFilterApi(){
//   let link = '/getFilterRetard'
  axiosIns.get("/getFilterRetard").then(res => {
    console.log(res)
      
    promos.value = res.data.promos
    sites.value = res.data.sites
    niveaux.value = res.data.niveaux
    services.value = res.data.services
    listMonth.value = res.data.listMonth
  })
    
}
function chiffreAffairApi(){
  loaded.value =false

  //  let link = "/rapportChiffreAffaire" 
  axiosIns.get("/rapportChiffreAffaire" , {
    params: {
      site : site.value , 
      promo : promo.value , 
      mois : mois.value , 
      service : service.value,
      niveau : niveau.value,
      previous : previous.value,
    },
  }).then(res => {
    console.log(res)
    console.log(res.data)

    caBySiteData.value  = []
    caBySiteLabels.value  =  []
    commulBySiteData.value  = []
    commulBySiteLabels.value  =  []
    newCommulBySiteData.value = []
    siteBySiteData.value  = []
    siteBySiteLabels.value  =  []
    
    caByServiceData.value  = []
    caByServiceLabels.value  =  []
    
    caByCycleData.value  = []
    caByCycleLabels.value  =  []
    
    caByNiveauData.value  = []
    caByNiveauLabels.value  =  []

    eleveCount.value = 0
    caMontant.value = 0
    
    caMontant.value = res.data.ca.toLocaleString('fr')
    eleveCount.value = res.data.countEleve

    caBySiteData.value  = res.data.totalSites.data
    caBySiteLabels.value  =  res.data.totalSites.labels
    
    commulBySiteData.value  = res.data.totalSites.data
    commulBySiteLabels.value  =  res.data.totalSites.labels
    newCommulBySiteData.value = [
      Object.values(commulBySiteData.value) ,

      Object.values(caBySiteData.value) ,
      
    ]

    siteBySiteData.value  = res.data.totalAllSites.data
    siteBySiteLabels.value  =  res.data.totalAllSites.labels
    console.log('rzerzerazerazera' , siteBySiteData.value , siteBySiteLabels.value)
    caByServiceData.value  = res.data.totalAllServices.data
    caByServiceLabels.value  =  res.data.totalAllServices.labels

    caByCycleData.value  = res.data.totalCycle.data
    caByCycleLabels.value  =  res.data.totalCycle.labels
    
    caByNiveauData.value  = res.data.totalNiveau.data
    caByNiveauLabels.value  =  res.data.totalNiveau.labels
    loaded.value = true
  }).catch(error=>{
    console.log(error)
  })
}
</script>

<template>
  <div>
    <VCard class=" mt-6 pa-6 w-100">
      <h3>Tableau de suivi des retards de paiement</h3>
    </VCard>

    <!-- //filter -->
    <VCard class=" mt-6 pa-6 w-100 ">
      <VRow>
        <VCol
          cols="2"
        >
          <VSelect
            v-model="site"
            clearable
            :items="sites"
            label="Sites"
          />
        </VCol>
        <VCol
          cols="2"
        >
          <VSelect
            v-model="promo"
            clearable
            :items="promos"
            label="Promotion"
          />
        </VCol>
        <VCol
          cols="2"
        >
          <VSelect
            v-model="niveau"
            clearable
            :items="niveaux"
            label="Niveaux"
          />
        </VCol>
        <VCol
          cols="3"
        >
          <VSelect
            v-model="service"
            clearable
            :items="services"
            label="Services"
          />
        </VCol>
        <VCol
          cols="2"
        >
          <div>
            <VSelect
              v-model="mois"
              clearable
              :items="listMonth"
              label="Mois"
            />
            <div>
              <VCheckbox
                v-model="previous"
                label="Inclure les mois précédents"
              />
            </div>
          </div>
        </VCol>
        <VCol
          cols="1"
        >
          <VBtn
            style="width: 100%"
            @click="chiffreAffairApi"
          >
            <VIcon
              size="28"
              icon="tabler-search"
            />
          </VBtn>
        </VCol>
      </VRow>
    </VCard>
    <!-- //filter -->

    <!-- //filter -->
    <VRow class="mt-4">
      <VCol cols="6">
        <VCard class=" d-flex justify-space-between">
          <div
            class=" w-25 d-flex align-center justify-center"
            style="background:#00d5ab;"
          >
            <VIcon
              color="white"
              class="font-weight-bold"
              size="40px"
              icon="tabler-school"
            />
          </div>
          <div class="pa-1 pl-6 w-75">
            <h2>{{ caMontant }} mad</h2> <!-- total -->
            <div class="text-body-2">
              Chiffre d'affaire prévisionnel sur la période  
            </div> <!-- total -->
          </div>
        </VCard>
      </VCol>

      <VCol cols="6">
        <VCard class=" d-flex justify-space-between">
          <div
            class=" w-25 d-flex align-center justify-center"
            style="background:#9267ff;"
          >
            <VIcon
              color="white"
              class="font-weight-bold"
              size="40px"
              icon="tabler-moneybag"
            />
          </div>
          <div class="pa-1 pl-6 w-75">
            <h2>{{ eleveCount }} Élèves </h2> <!-- total -->
            <div class="text-body-2">
              Élèves inscrits sites et services selectionnés
            </div> <!-- total -->
          </div>
        </VCard>
      </VCol>
    </VRow>
    <VRow v-if="loaded">
      <VCol cols="12">
        <VCard class="pa-2 mt-10">
          <VCardTitle>
            Chiffre d'affaire prévisionnel cumulé - tous les sites
          </VCardTitle>
          <VCardText>
            <CaStatics
              :data="newCommulBySiteData"
              :labels="commulBySiteLabels"
            />
          </VCardText>
        </VCard>
      </VCol>
    </VRow>
    <VRow v-if="loaded">    
      <VCol cols="6">
        <VCard class="heightCard pa-6">
          <VCardTitle>
            Chiffre d'affaire prévisionnel par mois - tous les sites
          </VCardTitle>
          <VCardText>
            <CaByMonth
              :data="caBySiteData"
              :labels="caBySiteLabels"
            />
          </VCardText>
        </VCard>
      </VCol>
      <VCol cols="6">
        <VCard
          class=" pa-2 heightCard"
          style="white-space: break-word !important;"
        >
          <VCardTitle>
            Chiffre d'affaire prévisionnel par Cycle- tous les sites
          </VCardTitle>
          <VCardText>
            <CaByService
              :data="caByCycleData"
              :labels="caByCycleLabels"
            />
          </VCardText>
        </VCard>
      </VCol>
      <VCol cols="6">
        <VCard class="pa-2">
          <VCardTitle>
            Chiffre d'affaire prévisionnel par site
          </VCardTitle>
          <VCardText>
            <CaByService
              :data="siteBySiteData"
              :labels="siteBySiteLabels"
            />
          </VCardText>
        </VCard>
      </VCol>
      <VCol cols="6">
        <VCard class="pa-2">
          <VCardTitle>
            Chiffre d'affaire prévisionnel par Niveau - tous les sites
          </VCardTitle>
          <VCardText>
            <CaByNiveau
              :data="caByNiveauData"
              :labels="caByNiveauLabels"
            />
          </VCardText>
        </VCard>
      </VCol>
      <VCol cols="12">
        <VCard
          class="pa-2"
          style="white-space: break-word !important;"
        >
          <VCardTitle>
            Chiffre d'affaire prévisionnel par service - tous les sites
          </VCardTitle>
          <VCardText>
            <CaByNiveau
              :data="caByServiceData"
              :labels="caByServiceLabels"
            />
          </VCardText>
        </VCard>
      </VCol>
    </VRow>
  </div>
</template>

<style scoped>
.heightCard{
  min-height: 450px !important;
  max-height: 450px !important;
}
</style>