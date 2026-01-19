<template>
    <h2 class="text-center mt-5 mb-10">Rapport Journalier {{ toDay }}</h2>

    <VRow style="justify-content: end;">
        <VCol cols="4">
            <VSelect v-if="filterLoaded && sites.length > 1" v-model="site" clearable :items="sites" label="Sites" />
        </VCol>
        <VCol cols="4">
            <VueDatePicker v-model="date">
                <template #yearly="{ label, range, presetDateRange }">
                    <span @click="presetDateRange(range)">{{ label }}</span>
                </template>
            </VueDatePicker>
        </VCol>

    </VRow>

    <section v-if="false">
    </section>
    <InscriptionsCrm v-if="loaded" :site="site" :date="date"></InscriptionsCrm>
    <ComNoteInformation v-if="loaded" :site="site" :date="date"></ComNoteInformation>
    <RhPersonnel v-if="loaded" :site="site" :date="date"></RhPersonnel>
    <SeancePedagogie v-if="loaded" :site="site" :date="date"></SeancePedagogie>
    <VieScolaireEleve v-if="loaded" :site="site" :date="date"></VieScolaireEleve>
    <DskRapport v-if="loaded" :site="site" :date="date"></DskRapport>
    <RapportFinancier v-if="loaded" :site="site" :date="date"></RapportFinancier>
    <RapportTransport v-if="loaded" :site="site" :date="date"></RapportTransport>
    <RapportPedagogique v-if="loaded" :site="site" :date="date"></RapportPedagogique>

</template>
<script setup>

import { onMounted } from 'vue';
import axiosIns from "@/plugins/axios"
import { useRouter } from 'vue-router'
import InscriptionsCrm from "@/views/analytics/analyse_rapport_journalier/inscriptions_crm.vue"
import ComNoteInformation from "@/views/analytics/analyse_rapport_journalier/com_note_information.vue"
import RhPersonnel from "@/views/analytics/analyse_rapport_journalier/rh_personnel.vue"
import SeancePedagogie from "@/views/analytics/analyse_rapport_journalier/seance_pedagogie.vue"
import VieScolaireEleve from "@/views/analytics/analyse_rapport_journalier/vie_scolaire_eleve.vue"
import DskRapport from "@/views/analytics/analyse_rapport_journalier/dsk_rapport.vue"
import RapportFinancier from "@/views/analytics/analyse_rapport_journalier/rapport_financier.vue"
import RapportTransport from "@/views/analytics/analyse_rapport_journalier/transport_rapport.vue"
import RapportPedagogique from "@/views/analytics/analyse_rapport_journalier/rapport_pedagogie.vue"

let loaded = ref(false)
let filterLoaded = ref(false)
let router = useRouter()
let date = ref(null)
let sites = ref([])
let site = ref(null)
let toDay = ref('')


onMounted(() => {
    getSites()
    date.value = new Date();
    toDay.value = formatDate(new Date());
    getAuth()
})

async function getSites() {
    filterLoaded.value = false
    let res = await axiosIns
        .get('getSites')
    const getSites = res.data
    sites.value = getSites.sites
    filterLoaded.value = true
}

watch(date, (newVal, oldVal) => {
    toDay.value = formatDate(date.value)
})

function getAuth() {
    loaded.value = false
    axiosIns
        .get("rapport_journalier")
        .then(res => {
            if (res.data.authorised === false) {
                router.push("/")
            }
            loaded.value = true
        }).catch((ex) => {

        })
}

// functions
function formatDate(date) {
    let year = date.getFullYear();
    let month = String(date.getMonth() + 1).padStart(2, '0'); // +1 car janvier = 0
    let day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}



</script>