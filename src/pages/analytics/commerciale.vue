<script setup>
import axiosIns from "@/plugins/axios"
import { computed } from "vue"
import { useRouter } from "vue-router"

const suivi = ref("")
const objectif = ref("")
const searchQuery = ref("")
let site = ref()
let sites = ref([])
const selectedStatus = ref()
const rowPerPage = ref(10)
const currentPage = ref(1)
const totalPage = ref(1)
const totalprmotionsEffectifs = ref(0)
const prmotionsEffectifs = ref([])
const promotions = ref([{ current_promotion: {}, ouvert_promotion: {} }])
let linkSchool = ref("")
const selectedRows = ref([])
let loaded = ref(false)
const router = useRouter()

const check_config = ref(false)
const link_program = ref("#")

onMounted(async () => {
  getSites()
  axiosIns
    .get("/promotionsAffectifs")
    .then(res => {
      if (res.data.authorised === false) {
        router.push("/")
      }
      loaded.value = false

      check_config.value = res.data.check_config
      link_program.value = res.data.link_program
      promotions.value = res.data.promotions
      console.log(promotions.value)
      totalprmotionsEffectifs.value = res.data.cycle_niveaux_length
      prmotionsEffectifs.value = res.data.cycle_niveaux
      linkSchool.value = res.data.link
      console.log(res.data)
      objectif.value = res.data.links.objectif
      suivi.value = res.data.links.suivi
      loaded.value = true
    })
    .catch(err => {
      console.log(err)
    })
})

watch(
  async () => site.value,
  async (first, second) => {
    await axiosIns
      .get("/promotionsAffectifs?site=" + site.value)
      .then(res => {
        loaded.value = false

        check_config.value = res.data.check_config
        link_program.value = res.data.link_program
        promotions.value = res.data.promotions
        totalprmotionsEffectifs.value = res.data.cycle_niveaux_length
        prmotionsEffectifs.value = res.data.cycle_niveaux
        linkSchool.value = res.data.link
        objectif.value = res.data.links.objectif
        suivi.value = res.data.links.suivi
        loaded.value = true
      })
      .catch(err => {
        console.log(err)
      })

    await getSites()
  },
)

async function getSites() {
  let res = await axiosIns.get("getSites")
  const getSites = res.data

  sites.value = getSites.sites
  if (sites.value.length > 0 && site.value == null) {
    site.value = sites.value[0].value
  }
  console.log(sites.value.length)
}

// 👉 Computing pagination data
const paginationData = computed(() => {
  if (loaded) {
    const firstIndex = totalprmotionsEffectifs.value
      ? (currentPage.value - 1) * rowPerPage.value + 1
      : 0

    const lastIndex =
      totalprmotionsEffectifs.value +
      (currentPage.value - 1) * rowPerPage.value

    // return `Showing ${firstIndex} to ${lastIndex} of ${totalprmotionsEffectifs.value} entries`;
  }
})

watchEffect(() => {
  if (currentPage.value > totalPage.value) currentPage.value = totalPage.value
})


let exportExcel = computed(() => {
  return (
    axiosIns.defaults.baseURL +
    "promotionsAffectifs?site=" +
    site.value +
    "&exportExcel=" +
    "export"
  )
})
</script>

<template>


  <div v-if="
    loaded &&
    promotions.current_promotion.id != promotions.ouvert_promotion.id
  ">
    <VCard v-if="prmotionsEffectifs" id="invoice-list">
      <VRow class="pa-12 align-center">
        <VCol cols="4" class="d-flex justify-space-between">
          <h2 class="text-h5 pb-4">
            Performance commerciale </h2>
        </VCol>
        <VCol cols="4"></VCol>
        <VCol v-if="sites.length > 1" cols="4" md="4" class="d-flex justify-space-between">
          <VSelect v-model="site" clearable :items="sites" label="Sites" class="" />
        </VCol>
      </VRow>
      <VDivider class="" />
      <VRow class="pa-2">
        <VCol v-if="!loaded" cols="12" md="12" class="d-flex align-center justify-center">
          <v-progress-circular :size="30" color="primary" indeterminate></v-progress-circular>
        </VCol>
      </VRow>
      <VRow class="pa-5">
        <VCol cols="12">
          <div class="d-flex justify-end">
            <a class="mr-4 v-btn v-btn--elevated v-theme--dark bg-success v-btn--density-default v-btn--size-default v-btn--variant-elevated text-center"
              style="display: block; margin-left: auto" :href="exportExcel">
              Export excel
            </a>
            <v-menu>
              <template v-slot:activator="{ props }">
                <v-btn color="primary" v-bind="props">
                  Actions
                </v-btn>
              </template>
              <v-list>
                <v-list-item>
                  <VBtn elevation="0" link class=" mr-4 text-body-2 font-weight-bold" :href="suivi" target="_blank"
                    style="display: block; margin-left: auto ; color: black  !important; background-color:white !important">
                    <VIcon size="24" icon="tabler-activity" class="pr-2"/>
                    Suivi des inscriptions
                  </VBtn>
                </v-list-item>
                <v-list-item>
                  <VBtn elevation="0"
                  style="display: block; margin-left: auto ; color: black  !important; background-color:white !important"
                  link class="text-body-2 font-weight-bold" :href="objectif" target="_blank">
                  <VIcon size="24" icon="tabler-trending-up" class="pr-2" />
                  Objectifs d'inscriptions
                  </VBtn>
                </v-list-item>
              </v-list>
            </v-menu>
          </div>
        </VCol>
      </VRow>


      <VDivider class="mb-4" />
      <VDivider v-if="!check_config" />

      <!-- SECTION Table -->
      <div v-if="!check_config">
        <VTable v-if="loaded && prmotionsEffectifs" class="text-no-wrap invoice-list-table" height="800px" fixed-header>
          <!-- 👉 Table head -->
          <thead class="text-uppercase">
            <tr>
              <th colspan="2" class="text-center">
                Cycle / Niveau
              </th>
              <th colspan="3" class="text-center">
                {{ promotions.current_promotion.label }}
              </th>
              <th colspan="7" class="text-">
                {{ promotions.ouvert_promotion.label }}
              </th>
              <!-- <th colspan="1" class="text-center" /> -->
            </tr>
            <tr>
              <th scope="col" class="text-center" rowspan="2">
                Cycle
              </th>
              <th scope="col" class="text-center">
                Niveau
              </th>
              <th scope="col" class="text-center">
                Effectif
              </th>
              <th scope="col" class="text-center">
                Classes
              </th>
              <th scope="col" class="text-center">
                Moy/Classe
              </th>
              <th class="text-center" scope="col">
                Nbr Classes Obj
              </th>
              <th class="text-center" scope="col">
                Effectif Obj
              </th>
              <th class="text-center" scope="col">
                Nouvelles Inscriptions
              </th>
              <th class="text-center" scope="col">
                Réinscriptions
              </th>
              <th class="text-center" scope="col">
                Total
              </th>
              <th class="text-center" scope="col">
                Ins/Reins confirmées
              </th>
              <th class="text-center" scope="col">
                Reste à inscrire
              </th>
            </tr>
          </thead>
          <!-- <div v-if="loaded && prmotionsEffectifs"> -->
          <!-- 👉 Table Body -->
          <tbody>
            <template v-for="(cycles, index) in prmotionsEffectifs" :key="index">
              <tr v-for="(prmotionsEffectif, index) in cycles" :key="index" style="height: 3.75rem">
                <td v-if="index == 0" style="
                     border-right: none !important;
                     border-bottom: none !important;
                     border-left: none !important;
                   ">
                  <span>
                    {{ prmotionsEffectif.cycle }}
                  </span>
                </td>
                <td v-else style="border: none !important" />
                <td>
                  <span>
                    {{ prmotionsEffectif.niveau }}
                  </span>
                </td>
                <td>
                  <span class="numberStyle">
                    {{ prmotionsEffectif.classe_effectif }}
                  </span>
                </td>

                <td>
                  <span class="numberStyle">
                    {{ prmotionsEffectif.current_promo_classes }}
                  </span>
                </td>
                <td>
                  <span class="numberStyle">
                    {{ prmotionsEffectif.current_promo_moyennes_classes }}
                  </span>
                </td>
                <td>
                  <span class="numberStyle">
                    {{ prmotionsEffectif.ouverte_promo_classes }}
                  </span>
                </td>
                <td>
                  <span class="numberStyle">
                    {{ prmotionsEffectif.ouverte_promo_obj }}
                  </span>
                </td>
                <td>
                  <span class="numberStyle">
                    {{ prmotionsEffectif.ouverte_promo_nouvelles }}
                  </span>
                </td>
                <td>
                  <span class="numberStyle">
                    {{ prmotionsEffectif.ouverte_promo_reinscriptions }}
                  </span>
                </td>
                <td>
                  <span class="numberStyle">
                    {{ prmotionsEffectif.ouverte_promo_total }}
                  </span>
                </td>
                <td>
                  <span class="numberStyle">
                    {{ prmotionsEffectif.ouverte_promo_ins_confirmees }}
                  </span>
                </td>
                <td>
                  <span class="numberStyle">
                    {{ prmotionsEffectif.ouverte_promo_reste_a_inscrire }}
                  </span>
                </td>
              </tr>
            </template>
          </tbody>

          <!-- 👉 table footer  -->
          <!-- </div> -->

          <tfoot v-show="prmotionsEffectifs.length == 0">
            <tr>
              <td colspan="8" class="text-center text-body-1">
                No data available
              </td>
            </tr>
          </tfoot>
        </VTable>
        <VCol v-else cols="12" lg="12" style="position: relative; height: 80vh">
          <div class="loading">
            <div class="effect-1 effects" />
            <div class="effect-2 effects" />
            <div class="effect-3 effects" />
          </div>
        </VCol>
      </div>
      <div v-else class="d-flex align-center justify-center ">
        <div class="w-50">
          <div elevation="2">
            <div class="d-flex align-center  justify-center pt-3">
              <img style="height:200px;width: 400px;" src="https://boti.education/p/demo/assets/icons/img_commerce.jpg"
                alt="">
            </div>
            <p class="text-center mt-5" style="font-weight: 900; color:#ff6c6c">Il semble que vous n’avez pas encore
              configurez vos objectifs d’inscriptions pour la rentrée 2025/2026.
              Faites
              le maintenant pour suivre votre performance commerciale.</p>
            <div class="d-flex align-center  justify-center pt-3">
              <a :href="link_program" target="_blank"> Cliquer ici</a>
            </div>
          </div>

        </div>
      </div>
      <!-- !SECTION -->

      <VDivider v-if="!check_config" />

      <!-- SECTION Pagination -->
      <VCardText class="d-flex align-center flex-wrap gap-4 py-3">
        <!-- 👉 Pagination meta -->
        <span class="text-sm text-disabled">
          {{ paginationData }}
        </span>

        <VSpacer />

        <!-- 👉 Pagination -->
        <VPagination v-model="currentPage" size="small" :total-visible="5" :length="totalPage" @next="selectedRows = []"
          @prev="selectedRows = []" />
      </VCardText>
      <!-- !SECTION -->
    </VCard>
  </div>
  <VCard v-else class="text-center p-4 no-promo">
    <span class="font-bold">Aucun promotion ouverte</span> <br>

    <a :href="linkSchool" class="nav-link">Promotions</a>
  </VCard>
</template>

<style scoped>
#invoice-list .invoice-list-actions {
  inline-size: 8rem;
}

#invoice-list .invoice-list-filter {
  inline-size: 12rem;
}

th {
  border: 0.5px solid #efefef !important;
}

td {
  border: 0.5px solid #efefef !important;
}

.no-promo {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  background: white;
  block-size: 80vh;
}

a {
  padding: 10px;
  border-radius: 5px;
  background: #9286ea;
  color: white;
}

.bgInfo {
  background-color: #29b6f6 !important;
}

td {
  font-size: x-large;
}

.numberStyle {
  font-weight: bold;
  font-size: large;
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
  background-color: #e9e9e9;
  box-shadow: inset 0 0 1px rgba(0, 0, 0, 30%);
}
</style>
