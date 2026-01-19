<script setup>
import axiosIns from "@/plugins/axios";
import { useRouter } from 'vue-router';

const router = useRouter()


const chequeEchus = ref(0)
const chequeAttent = ref(0)
const recouvrementNotTrait = ref(0)
const recouvrementToDay = ref(0)
const discountAttent = ref(0)
const discountThisMonth = ref(0)
const retardList = ref([])
const topDepenses = ref([])
const depenceList = ref([])
const dataPart4 = ref(false)


onMounted( async() => {
  getchequesRapport()
  async function  getchequesRapport(){
    dataPart4.value = false

    let link ="/financier_cheques_rapport"
    axiosIns.get(link).then(res => {
      if (res.data.authorised === false) {
      // authorised.value = false
        router.push("/")
      }
      chequeEchus.value = 0
      chequeAttent.value = 0
      recouvrementNotTrait.value = 0
      recouvrementToDay.value = 0
      discountAttent.value = 0
      discountThisMonth.value = 0
      retardList.value = []
      topDepenses.value = []
      depenceList.value = []

      chequeEchus.value =res.data.chequeEchus
      chequeAttent.value =res.data.chequeAttent
      recouvrementNotTrait.value =res.data.recouvrementNotTrait
      recouvrementToDay.value =res.data.recouvrementToDay
      discountAttent.value =res.data.discountAttent
      discountThisMonth.value =res.data.discountThisMonth
      retardList.value =res.data.topRetard
      topDepenses.value =res.data.topdepence
      depenceList.value =res.data.depenceList
      dataPart4.value = true
    })
  }
})
</script>

<template>
  <div>
    <VCard class="mt-6 pa-3 text-h5 text-center">
      Alertes / Notifications
    </VCard>
    <VRow class="mt-3 d-flex">
      <VCol cols="6">
        <VCol cols="12">
          <VCard class="mt-6 pa-3 text-center">
            Chèques et effets échus
          </VCard>
          <VRow class="mt-3 d-flex align-center">
            <VCol
              cols="6"
            >
              <VCard class="heightSmalCart pa-3 d-flex flex-column justify-center align-center">
                <div class=" mb-3">
                  <VAvatar
                    style="background:#C9190B30;color:#C9190B"
                    size="40"
                    icon="tabler-receipt-off"
                  />
                </div>
                <div>
                  <span class="pr-1 text-h5  "> {{ chequeEchus }} </span>
                </div>
                <div class="pt-3 text-center">
                  Chèques échus non déposés
                </div>
              </VCard>
            </VCol>
            <VCol
              cols="6"
            >
              <VCard class="heightSmalCart pa-3 d-flex flex-column justify-center align-center">
                <div class=" mb-3">
                  <VAvatar
                    style="background:#A2D9D9; color:#009596"
                    size="40"
                    icon="tabler-receipt-2"
                  />
                </div>
                <div>
                  <span class="pr-1 text-h5  "> {{ chequeAttent }} </span>
                </div>
                <div class="pt-3 text-center">
                  Chèques déposés en attente d'encaissement
                </div>
              </VCard>
            </VCol>
          </VRow>
        </VCol>
        <VCol cols="12">
          <VCard class="mt-6 pa-3 text-center">
            Remises en attente de validation
          </VCard>
          <VRow class="mt-3 d-flex align-center">
            <VCol
              cols="6"
            >
              <VCard class="heightSmalCart pa-3 d-flex flex-column justify-center align-center">
                <div class=" mb-3">
                  <VAvatar
                    style="background:#B2B0EA20;color:#5752D1"
                    size="40"
                    icon="tabler-message"
                  />
                </div>
                <div>
                  <span class="pr-1 text-h5  "> {{ recouvrementNotTrait }} </span>
                </div>
                <div class="pt-3 text-center">
                  Actions de recouvrement plannifiées non traitées
                </div>
              </VCard>
            </VCol>
            <VCol
              cols="6"
            >
              <VCard class="heightSmalCart pa-3 d-flex flex-column justify-center align-center">
                <div class=" mb-3">
                  <VAvatar
                    style="background:#F4B67830;color:#EF9234"
                    size="40"
                    icon="tabler-mail-forward"
                  />
                </div>
                <div>
                  <span class="pr-1 text-h5  "> {{ recouvrementToDay }} </span>
                </div>
                <div class="pt-3 text-center">
                  Actions de recouvrement réalisées aujourd'hui 
                </div>
              </VCard>
            </VCol>
          </VRow>
        </VCol>
        <VCol cols="12">
          <VCard class="mt-6 pa-3 text-center">
            Remises accordées
          </VCard>
          <VRow class="mt-3 d-flex align-center">
            <VCol
              cols="6"
            >
              <VCard class="heightSmalCart pa-3 d-flex flex-column justify-center align-center">
                <div class=" mb-3">
                  <VAvatar
                    style="background:#00cfe830;color:#00cfe8"
                    size="40"
                    icon="tabler-discount"
                  />
                </div>
                <div>
                  <span class="pr-1 text-h5"> {{ discountThisMonth}} </span>
                </div>
                <div class="pt-3 text-center">
                  Remises autorisées accordées ce mois
                </div>
              </VCard>
            </VCol>
            <VCol
              cols="6"
            >
              <VCard class="heightSmalCart pa-3 d-flex flex-column justify-center align-center">
                <div class=" mb-3">
                  <VAvatar
                    style="background:#6A6E7330;color:#6A6E73"
                    size="40"
                    icon="tabler-brand-days-counter"
                  />
                </div>
                <div>
                  <span class="pr-1 text-h5  "> {{ discountAttent  }} </span>
                </div>
                <div class="pt-3 text-center">
                  Remises en attente de validation
                </div>
              </VCard>
            </VCol>
          </VRow>
        </VCol>
      </VCol>
      <VCol cols="6">
        <VCol
          cols="12"
        >
          <VCard class="mt-6 mb-6 pa-3 text-center">
            Top des retards de paiement
          </VCard>
          <VTable
            v-if="dataPart4"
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
                  Elève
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
                  Montant
                </th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="(item, index) in retardList"
                :key="index"
              >
                <td>
                  <span
                    class="data-span"
                  >
                    {{ item.Nom }}
                  </span>
                </td>
                <td>
                  <span
                    class="data-span"
                  >
                    {{ item.label }}
                  </span>
                </td>
                <td>
                  <span
                    class="data-span"
                  >
                    {{ item.rest }} dh
                  </span>
                </td>
              </tr>
            </tbody>
            <tfoot v-if="retardList.length ==0">
              <tr>
                <td
                  colspan="8"
                  class="text-center text-body-1"
                >
                  Aucune donnée disponible
                </td>
              </tr>
            </tfoot>
          </VTable>
          <VCol cols="12">
            <VCard class="mt-6 mb-6 pa-3 text-center">
              Top de dépenses (rubrique)
            </VCard>
            <VTable
              v-if="dataPart4"
              style="overflow:auto ; width: 100%"
              class="text-no-wrap invoice-list-table"
              height="200px" 
              fixed-header
            >
              <thead class="text-uppercase">
                <tr>
                  <th
                    scope="col"
                    class="text-left"
                  >
                    Catégorie
                  </th>
                  <th
                    scope="col"
                    class="text-left"
                  >
                    Montant
                  </th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="(item, index) in topDepenses"
                  :key="index"
                >
                  <td>
                    <span
                      class="data-span"
                    >
                      {{ item.label }}
                    </span>
                  </td>
                  <td>
                    <span
                      class="data-span"
                    >
                      {{ item.total }} dh
                    </span>
                  </td>
                </tr>
              </tbody>
              <tfoot v-if="topDepenses.length == 0">
                <tr>
                  <td
                    colspan="8"
                    class="text-center text-body-1"
                  >
                    Aucune donnée disponible
                  </td>
                </tr>
              </tfoot>
            </VTable>
          </VCol>
        </VCol>
      </vcol>
    </VRow>
    <VRow>
      <VCol cols="12">
        <VCol cols="12">
          <VCard class="mt-6 mb-6 pa-3 text-center">
            Dernières dépenses
          </VCard>
          <VTable
            v-if="dataPart4"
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
                  Libellé
                </th>
                <th
                  scope="col"
                  class="text-left"
                >
                  Catégorie
                </th>
                <th
                  scope="col"
                  class="text-left"
                >
                  Montant
                </th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="(item, index) in depenceList"
                :key="index"
              >
                <td>
                  <span
                    class="data-span"
                  >
                    {{ item.motif }}
                  </span>
                </td>
                <td>
                  <span
                    class="data-span"
                  >
                    {{ item.label }} 
                  </span>
                </td>
                <td>
                  <span
                    class="data-span"
                  >
                    {{ item.montant }} dh
                  </span>
                </td>
              </tr>
            </tbody>
            <tfoot v-if="depenceList.length==0">
              <tr>
                <td
                  colspan="8"
                  class="text-center text-body-1"
                >
                  Aucune donnée disponible
                </td>
              </tr>
            </tfoot>
          </VTable>
        </VCol>
      </VCol>
    </VRow>
  </div>
</template>

<style scoped>
  .heightTable{
    min-height: 400px !important;
    max-height: 400px !important;
  }
  .heightSmalCart{
    min-height: 170px !important;
    max-height: 170px !important;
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
