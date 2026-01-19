

<script setup>
import axiosIns from "@/plugins/axios";
import RetardByMonth from "@/views/analytics/retards_paiement/retardByMonth.vue";
import RetartByNiveau from "@/views/analytics/retards_paiement/retartByNiveau.vue";
import { onMounted, ref } from 'vue';

// filter data
const promos =ref([])
const niveaux =ref([])
const sites =ref([])
const listMonth =ref([])
const services =ref([])

const promo =ref("")
const site =ref("")
const mois =ref("")
const service =ref("")

// Api data 
const loaded = ref(false)

const eleveCount = ref(0)
const retardMontant = ref(0)

const retardByMonthData = ref([])
const retardByMonthLabels = ref([])

const retardByNiveauData = ref([])
const retardByNiveauLabels = ref([])

const retardBySiteData = ref([])
const retardBySiteLabels = ref([])

const listRetard = ref([])

onMounted(()=>{
  getFilterApi()
  financeRetardApi()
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

// function financeRetardApi_old(){
//   let link = '/financeRetardApi'
//   axiosIns.get(link , {
//     params: {
//       site : site.value , 
//       promo : promo.value , 
//       mois : mois.value , 
//       service : service.value,
//     },
//   }).then(res => {
//     loaded.value = false

//     eleveCount.value =  res.data.eleveCount
//     retardMontant.value = res.data.retardMontant
    
//     // ###############
//     retardByMonthData.value = res.data.retardByMonth.montant
//     retardByMonthLabels.value = res.data.retardByMonth.mois

//     console.log("zzzzzzzzzzzzzzzzzz" ,(res.data.retardByMonth.montant),(res.data.retardByMonth.mois))
    
//     // ###############
//     retardByNiveauLabels.value = res.data.retardByNiveau.niveauLabels
//     retardByNiveauData.value = res.data.retardByNiveau.montantNiveaux

//     // ###############
//     retardBySiteLabels.value = res.data.retardBySite.siteLabels
//     retardBySiteData.value = res.data.retardBySite.montantSites
    
//     listRetard.value = res.data.listRetard
//     console.log('reste' , listRetard.value )
    
//     loaded.value = true
    
//     console.log(res.data)
//   })

// }

function financeRetardApi(){
  loaded.value = false
  let link = '/financeRetardApiTest'
  axiosIns.get(link , {
    params: {
      site : site.value , 
      promo : promo.value , 
      mois : mois.value , 
      service : service.value,
    },
  }).then(res => {
    loaded.value = false
    eleveCount.value = 0
    retardMontant.value = 0

    retardByMonthData.value = []
    retardByMonthLabels.value = []

    retardByNiveauData.value = []
    retardByNiveauLabels.value = []

    retardBySiteData.value = []
    retardBySiteLabels.value = []

    listRetard.value = []
    eleveCount.value =  res.data.total_inscriptions? res.data.total_inscriptions :0
    retardMontant.value =  new Intl.NumberFormat().format((res.data.global_total_a_payer/1000).toFixed(2))
    
    // // ###############
    retardByMonthLabels.value = res.data.byMonth.labels
    retardByMonthData.value = res.data.byMonth.totals

    // console.log("zzzzzzzzzzzzzzzzzz" ,(res.data.retardByMonth.montant),(res.data.retardByMonth.mois))
    
    // // ###############
    retardByNiveauLabels.value = res.data.byNiveau.labels
    retardByNiveauData.value = res.data.byNiveau.totals

    // // ###############
    retardBySiteLabels.value = res.data.bysite.labels
    retardBySiteData.value = res.data.bysite.totals

    listRetard.value = res.data.rows

    // console.log('reste' , listRetard.value )
    
    loaded.value = true
    
    console.log(res.data)
  })

}
</script>

<template>
  <div>
    <VCard class=" mt-6 pa-6 w-100">
      <h3>Tableau de suivi des retards de paiement</h3>
    </VCard>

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
          cols="3"
        >
          <VSelect
            v-model="promo"
            clearable
            :items="promos"
            label="Promotion"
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
          cols="3"
        >
          <VSelect
            v-model="mois"
            clearable
            :items="listMonth"
            label="Mois"
          />
        </VCol>
        <VCol
          cols="1"
        >
          <VBtn
            style="width: 100%"
            @click="financeRetardApi"
          >
            <VIcon
              size="28"
              icon="tabler-search"
            />
          </VBtn>
        </VCol>
      </VRow>
    </VCard>
    <VCard
      v-if="!loaded"
      class="mt-6 pa-6"
    >
      <div
        
        class="d-flex justify-center "
      >
        <VProgressCircular
          color="purple"
          size="24"
          indeterminate
        />
      </div>
    </VCard>
    <VCard class=" mt-6 pa-3 w-100 text-center">
      <h3>Situation des retards de paiement</h3>
    </VCard>
    <!-- {{{{{{{{{{{{{{{{{{{{{{{{{{ ########### }}}}}}}}}}}}}}}}}}}}}}}}}} -->
    <VRow class="mt-4">
      <VCol cols="6">
        <VCard class=" d-flex justify-space-between">
          <div
            class=" w-25 d-flex align-center justify-center"
            style="background:#ffc107;"
          >
            <VIcon
              color="white"
              class="font-weight-bold"
              size="40px"
              icon="tabler-school"
            />
          </div>
          <div class="pa-1 pl-6 w-75">
            <h2>{{ eleveCount }}</h2> <!-- total -->
            <div class="text-body-2">
              Elèves en retard de paiement à ce jour
            </div> <!-- total -->
          </div>
        </VCard>
      </VCol>

      <VCol cols="6">
        <VCard class=" d-flex justify-space-between">
          <div
            class=" w-25 d-flex align-center justify-center"
            style="background:#99a7ca;"
          >
            <VIcon
              color="white"
              class="font-weight-bold"
              size="40px"
              icon="tabler-moneybag"
            />
          </div>
          <div class="pa-1 pl-6 w-75">
            <h2>{{ retardMontant }} K mad</h2> <!-- total -->
            <div class="text-body-2">
              Montant total du retard de paiement 
            </div> <!-- total -->
          </div>
        </VCard>
      </VCol>
    </VRow>
    <!-- {{{{{{{{{{{{{{{{{{{{{{{{{{ ########### }}}}}}}}}}}}}}}}}}}}}}}}}} -->

    <VRow
      v-if="loaded && !mois"
      class="mt-4"
    >
      <VCol cols="12">
        <VCard class="pa-2  chart-container">
          <VCardTitle>
            Retards de paiements par mois - tous les sites
          </VCardTitle>
          <VCardText class="chart-container">
            <RetardByMonth
              :data="retardByMonthData"
              :labels="retardByMonthLabels"
            />
          </VCardText>
        </VCard>
      </VCol>
    </VRow>

    <VRow
      v-if="loaded"
      class="mt-4"
    >
      <VCol cols="6">
        <VCard
          class="pa-2"
          style="white-space: break-word !important;"
        >
          <VCardTitle>
            Repartition du retard de paiements à date - tous les sites
          </VCardTitle>
          <VCardText>
            <RetartByNiveau
              :data="retardByNiveauData"
              :labels="retardByNiveauLabels"
            />
          </VCardText>
        </VCard>
      </VCol>
      <VCol cols="6">
        <VCard class="pa-2">
          <VCardTitle>
            Repartition du retard de paiements par site
          </VCardTitle>
          <VCardText>
            <RetartByNiveau
              :data="retardBySiteData"
              :labels="retardBySiteLabels"
            />
          </VCardText>
        </VCard>
      </VCol>
    </VRow>
    <VCard class=" my-6 pa-3 w-100 text-center">
      <h3>Liste des retards de paiement</h3>
    </VCard>
    <VTable
      style="overflow:auto ; width: 100%"
      class="text-no-wrap invoice-list-table"
      height="470px" 
      fixed-header
    >
      <thead class="text-uppercase">
        <tr>
          <th
            scope="col"
            class="text-left"
          >
            Matricule
          </th>
          <th
            scope="col"
            class="text-left"
          >
            Elève
          </th>
          <th
            scope="col"
            class="text-left"
          >
            Parents
          </th>
          <th
            scope="col"
            class="text-left"
          >
            Classe
          </th>
          <th
            scope="col"
            class="text-left"
          >
            Détails des impayés
          </th>
          <th
            scope="col"
            class="text-left"
          >
            Montant
          </th>
          <th
            scope="col"
            class="text-left"
          >
            Dernière relance le
          </th>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="(item, index) in listRetard"
          :key="index"
        >
          <td>
            <span
              class="data-span"
            >
              {{ item.matricule }}
            </span>
          </td>
          <td>
            <span
              class="data-span"
            >
              {{ item.eleveNom }}
            </span>
          </td>
          <td>
            <div v-if="item.parent">
              <div
                v-for="(item1, index1) in item.parent"
                
                :key="index1"
              >
                <span
                  class="data-span"
                >
                  {{ item1.nom + " : " + item1.tel }}
                </span>
              </div>
            </div>
          </td>
          <td>
            <span
              class="data-span"
            >
              {{ item.classe }}
            </span>
          </td>
          <td>
            <span
              class="data-span"
            >
              {{ item.total_a_payer }}
            </span>
          </td>
          <td>
            <span
              v-for="(itemMois, indexMois) in item.mois"
              :key="indexMois"
              class="data-span"
            >
              <VAvatar
                color="primary"
                size="x-small"
              >
                {{ itemMois }}                
              </VAvatar>
            </span>
          </td>
          <td>
            <span
              class="data-span"
            >
              {{ item.recouvrement }}
            </span>
          </td>
        </tr>
      </tbody>
      <!--
        <tfoot v-if="listRetard.length ==0">
        <tr>
        <td
        colspan="8"
        class="text-center text-body-1"
        >
        Aucune donnée disponible
        </td>
        </tr>
        </tfoot> 
      -->
    </VTable>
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
  background-color: #706f6f4d;
  box-shadow: inset 0 0 1px rgba(0, 0, 0, 30%);
}

table tbody tr td:first-of-type {
  /* Your styles here */
  text-align: left !important;
}
</style>

<style scoped>
  .iconWidth{
    max-width: 20px;
    min-width: 20px;
  }
</style>

<style scpoed>
.chart-container {
  /* height: 400px;  */
  width: 100%; 
  position: relative; 
}
</style>
