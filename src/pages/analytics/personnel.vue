<!-- eslint-disable sonarjs/cognitive-complexity -->

<script setup>
import axiosIns from "@/plugins/axios"
import CommunicationHead from "@/views/analytics/communication/CommunicationHead.vue"
import PersonnelDonutChart from "@/views/analytics/personnel/PersonnelDonutChart.vue"
import { useRouter } from 'vue-router'

let colors = [
  "#3f51b5",
  "#2dcb73",
  "#03a9f4",
  "#2c2830",
  "#1e1a22",
  "#f6b749",
  "#b5b5b5",
  "#2dcb73",
]

let router = useRouter()
let insCount = 0
let teachersCount = 0
let classesCount = 0
let teamCount = 0
let teamAvgAge = 0
let inscriptionsCicleValues = ref([])
let inscriptionsCicleLabels = ref([])
let inscriptionsGenderValues = []
let inscriptionsGenderLabels = []
let inscriptionsSiteLabels = []
let inscriptionsSiteValues = []
let ensUnitesLabels = []
let ensUnitesValues = []
let ensGenderLabels = []
let ensGenderValues = []
let ensCycleLabels = []
let ensCycleValues = []
let teamFunctionLabels = []
let teamFunctionValues = []
let hideInsbySite = ref(false)
let promotion = ref("")
let cols = ref(4)
const loaded = ref(false)

onMounted(async () => {
  await axiosIns
    .get("structurePersonnel/")
    .then(res => {
      if (res.data.authorised === false) {
        router.push("/")
      }
      insCount = res.data.inscriptions
      classesCount = res.data.classes
      teachersCount = res.data.enseignants
      teamCount = res.data.team
      promotion.value = res.data.promotion
      teamAvgAge = Math.floor(res.data.team_by_age[0].age)
      inscriptionsGenderLabels.push("Garçons", "Filles")
      inscriptionsGenderValues.push(
        Number(res.data.ins_by_gender[1].count_eleves),
        Number(res.data.ins_by_gender[0].count_eleves),
      )
      for (let i = 0; i < res.data.ins_by_site.length; i++) {
        if (res.data.ins_by_site[i].site) {
          inscriptionsSiteLabels.push(res.data.ins_by_site[i].site)
        } else {
          inscriptionsSiteLabels.push("No Site")
        }
        inscriptionsSiteValues.push(
          Number(res.data.ins_by_site[i].count_eleves),
        )
      }
      if (inscriptionsSiteLabels.length == 1) {
        hideInsbySite.value = true
        cols.value = 6
      }
      ensGenderLabels.push("Homme", "Feminin")
      ensGenderValues.push(
        Number(res.data.ens_by_gender[1].count_ens),
        Number(res.data.ens_by_gender[0].count_ens),
      )

      for (let i = 0; i < res.data.ens_by_unites.length; i++) {
        console.log(res.data.ens_by_unites[i].count_ens, i)
        if (res.data.ens_by_unites[i].unite) {
          ensUnitesLabels.push(res.data.ens_by_unites[i].unite)
        } else {
          ensUnitesLabels.push("No genre")
        }
        ensUnitesValues.push(Number(res.data.ens_by_unites[i].count_ens))
      }
      for (let i = 0; i < res.data.ens_by_cycles.length; i++) {
        if (res.data.ens_by_cycles[i].cycle) {
          ensCycleLabels.push(res.data.ens_by_cycles[i].cycle)
        } else {
          ensCycleLabels.push("No cycle")
        }
        ensCycleValues.push(Number(res.data.ens_by_cycles[i].ens_count))
      }
      for (let i = 0; i < res.data.team_by_function.length; i++) {
        if (res.data.team_by_function[i].fnc) {
          teamFunctionLabels.push(res.data.team_by_function[i].fnc)
        } else {
          teamFunctionLabels.push("no function")
        }
        teamFunctionValues.push(Number(res.data.team_by_function[i].rh_count))
      }
      console.log(res)

      inscriptionsCicleLabels.value = Object.values(res.data.ins_by_cycles.labels)
      inscriptionsCicleValues.value = Object.values(res.data.ins_by_cycles.data)

    })
    .catch(err => {
      console.log(err)
    })

  // await axiosIns
  //   .get("getInscriptionsByCycles_/")
  //   .then(res => {
  //     inscriptionsCicleValues.push(
  //       res.data.cycles[0].inscriptions + res.data.cycles[0].reinscriptions,
  //       res.data.cycles[1].inscriptions + res.data.cycles[1].reinscriptions,
  //       res.data.cycles[2].inscriptions + res.data.cycles[2].reinscriptions,
  //       res.data.cycles[3].inscriptions + res.data.cycles[3].reinscriptions,
  //     )
  //     .push(
  //       "Préscolaire",
  //       "Primaire",
  //       "Collége",
  //       "Lycée",
  //     )
  //   })
  //   .catch(err => {
  //     console.log(err)
  //   })
  loaded.value = true
})

let simpleStatisticsDemoCards = [
  {
    icon: "tabler-users",
    color: "#3f51b5",
    title: "Total Sales",
    subTitle: "Last week",
    stat: "$4,673",
    change: "+25.2%",
  },
  {
    icon: "tabler-archive",
    color: "#4caf50",
    title: "Total Sales",
    subTitle: "Last week",
    stat: "$4,673",
    change: "+25.2%",
  },
  {
    icon: "tabler-chart-pie-2",
    color: "error",
    title: "Total Sales",
    subTitle: "Last week",
    stat: "$4,673",
    change: "+25.2%",
  },
  {
    icon: "tabler:align-box-bottom-right",
    color: "#03a9f4",
    title: "Total Profit",
    subTitle: "Last week",
    stat: "1.28k",
    change: "-12.2%",
  },
]

let mainColors = {
  series1: "#FFC505",
  series2: "#31D6AE",
  series3: "#0B96F9",
  series4: "#6BD955",
  series5: "#FF5005",
  series6: "#2862DC",
  series7: "#BE55A7",
  series8: "#062A74",
  series9: "#45E18D",
  series10: "#F8656E",
  series11: "#EDE0CF",
  series12: "#B2ECE7",
  series13: "#22867E",
  series14: "#324947",
  series15: "#C06944",
  series16: "#FF9705",
  series17: "#22867E",
  series18: "#CDF80C",
  series19: "#7D94C5",
  series20: "#897C87",
  series21: "#86A305",
  series22: "#76504E",
  series23: "#D3CCCA",
  series24: "#A37E7E",
  series25: "#86736C",
}

let sexColors = {
  series1: "#6594FF",
  series2: "#FF8BB1",
}
</script>

<template>
  <VRow>
    <!-- 👉 Congratulation John -->
    <VCol v-if="loaded" cols="12" lg="3" md="3" sm="6">
      <CommunicationHead cardname="Inscriptions" :promotion="promotion" :data="insCount" :color="colors[0]"
        :icon="simpleStatisticsDemoCards[0].icon" />
    </VCol>

    <VCol v-if="loaded" cols="12" md="3" sm="6" lg="3">
      <CommunicationHead cardname="Classes" :promotion="promotion" :data="classesCount" :color="colors[1]"
        :icon="simpleStatisticsDemoCards[1].icon" />
    </VCol>

    <VCol v-if="loaded" cols="12" md="3" sm="6" lg="3">
      <CommunicationHead cardname="Enseignants" :data="teachersCount" :color="colors[2]"
        :icon="simpleStatisticsDemoCards[2].icon" />
    </VCol>

    <VCol v-if="loaded" cols="12" md="3" sm="6" lg="3">
      <CommunicationHead cardname="Equipe administrative" :data="teamCount" :color="colors[3]"
        :icon="simpleStatisticsDemoCards[3].icon" />
    </VCol>
    <!-- 👉 Latest Statistics -->
    <VCol v-if="loaded" cols="12" :md="cols">
      <VCard height="500px">
        <VCardItem class="d-flex flex-wrap justify-space-between gap-4">
          <VCardTitle>Inscriptions par Cycle</VCardTitle>
        </VCardItem>
        <VCardText>
          <PersonnelDonutChart v-if="inscriptionsCicleLabels.length > 0" :colors="mainColors"
            :series-values="inscriptionsCicleValues" :series-labels="inscriptionsCicleLabels" />
          <div v-else style="height: 382px">
            <ImgEmpty />
          </div>
        </VCardText>
      </VCard>
    </VCol>
    <VCol v-if="loaded" cols="12" :md="cols">
      <VCard height="500px">
        <VCardItem class="d-flex flex-wrap justify-space-between gap-4">
          <VCardTitle> Inscriptions par genre ( Filles / Garçons ) </VCardTitle>
        </VCardItem>
        <VCardText>
          <PersonnelDonutChart v-if="inscriptionsGenderLabels.length > 0" :colors="sexColors"
            :series-values="inscriptionsGenderValues" :series-labels="inscriptionsGenderLabels" />
          <div v-else style="height: 382px">
            <ImgEmpty />
          </div>
        </VCardText>
      </VCard>
    </VCol>
    <VCol v-if="loaded && !hideInsbySite" cols="12" md="4">
      <VCard height="500px">
        <VCardItem class="d-flex flex-wrap justify-space-between gap-4">
          <VCardTitle>Inscriptions par Site</VCardTitle>
        </VCardItem>
        <VCardText>
          <PersonnelDonutChart v-if="inscriptionsSiteLabels.length > 0" :colors="mainColors"
            :series-values="inscriptionsSiteValues" :series-labels="inscriptionsSiteLabels" />
          <div v-else style="height: 382px">
            <ImgEmpty />
          </div>
        </VCardText>
      </VCard>
    </VCol>
    <VCol v-if="loaded" cols="12" md="12">
      <VCard>
        <VCardItem class="d-flex flex-wrap justify-space-between gap-4">
          <VCardTitle> Enseignants par unités </VCardTitle>
        </VCardItem>
        <VCardText>
          <PersonnelDonutChart v-if="ensUnitesLabels.length > 0" :colors="mainColors" :series-values="ensUnitesValues"
            :series-labels="ensUnitesLabels" legend-position="right" />
          <div v-else style="height: 382px">
            <ImgEmpty />
          </div>
        </VCardText>
      </VCard>
    </VCol>
    <VCol v-if="loaded" cols="12" md="6">
      <VCard height="500px">
        <VCardItem class="d-flex flex-wrap justify-space-between gap-4">
          <VCardTitle> Enseignants par cycles </VCardTitle>
        </VCardItem>
        <VCardText>
          <PersonnelDonutChart v-if="ensCycleLabels.length > 0" :colors="mainColors" :series-values="ensCycleValues"
            :series-labels="ensCycleLabels" legend-position="right" />
          <div v-else style="height: 382px">
            <ImgEmpty />
          </div>
        </VCardText>
      </VCard>
    </VCol>
    <VCol v-if="loaded" cols="12" md="6">
      <VCard height="500px">
        <VCardItem class="d-flex flex-wrap justify-space-between gap-4">
          <VCardTitle> Enseignants par genre (H/F) </VCardTitle>
        </VCardItem>
        <VCardText>
          <PersonnelDonutChart v-if="ensGenderLabels.length > 0" :colors="sexColors" :series-values="ensGenderValues"
            :series-labels="ensGenderLabels" legend-position="right" />
          <div v-else style="height: 382px">
            <ImgEmpty />
          </div>
        </VCardText>
      </VCard>
    </VCol>
    <VCol v-if="loaded" cols="12" lg="6" md="6" sm="6">
      <CommunicationHead cardname="MEMBRES" :data="teamCount" :color="simpleStatisticsDemoCards[0].color"
        :icon="simpleStatisticsDemoCards[0].icon" />
    </VCol>

    <VCol v-if="loaded" cols="12" md="6" sm="6" lg="6">
      <CommunicationHead cardname="AGE MOYEN DES ENSEIGNANTS" :data="teamAvgAge + ' ANS'"
        :color="simpleStatisticsDemoCards[1].color" :icon="simpleStatisticsDemoCards[0].icon" />
    </VCol>

    <VCol v-if="loaded" cols="12" md="12">
      <VCard>
        <VCardItem class="d-flex flex-wrap justify-space-between gap-4">
          <VCardTitle> EQUIPE PAR FONCTION </VCardTitle>
        </VCardItem>
        <VCardText>
          <PersonnelDonutChart v-if="teamFunctionLabels.length > 0" :colors="mainColors"
            :series-values="teamFunctionValues" :series-labels="teamFunctionLabels" legend-position="right" />
          <div v-else style="height: 382px">
            <ImgEmpty />
          </div>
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
