<template>
    <h3 class="mb-5  mt-10"> Suivi des séances pédagogiques </h3>
    <div v-if="!loadedPage" class="w-100 d-flex align-center justify-center">
        <v-progress-circular color="primary" indeterminate></v-progress-circular>
    </div>
    <div v-if="loadedPage">
        <VRow>
            <VCol cols="12" lg="6" md="3" sm="6">
                <CommunicationHead cardname="Séances prévues aujourd’hui" :data="counts_cards.seances" color="#7367F0"
                    icon="tabler-calendar-time" />
            </VCol>
            <VCol cols="12" lg="6" md="3" sm="6">
                <CommunicationHead cardname="Taux d’appel effectué" :data="counts_cards.appels" color="#28C76F"
                    icon="tabler-file-check" />
            </VCol>
            <VCol cols="12" lg="6" md="3" sm="6">
                <CommunicationHead cardname="Taux de séances avec absences déclarées" :data="counts_cards.absences"
                    color="#ffc107" icon="tabler-school-off" />
            </VCol>
            <VCol cols="12" lg="6" md="3" sm="6">
                <CommunicationHead cardname="Taux de cahier journal rempli" :data="counts_cards.journals"
                    color="#00CFE8" icon="tabler-clipboard-text" />
            </VCol>
        </VRow>

        <VCard class="mt-5">
            <h3 class="pa-3 mt-3 text-grey-600">Professeurs n’ayant pas fait l’appel: </h3>
            <VTable v-if="loadedPage" class=" table-prof pa-3 my-4 text-no-wrap pa-3" style="width: 100%" fixed-header
                max-height="60vh">
                <thead class="text-uppercase">
                    <tr style="background-color: #F4F4F4;">
                        <th style="background-color: #F4F4F4;" v-for="(title, index) in table_details_t1.header"
                            :key="index" scope="col" :class="[index == 0 ? 'text-left' : 'text-center']">
                            {{ title }}
                        </th>
                    </tr>
                </thead>
                <tbody v-if="table_details_t1.body.length > 0">
                    <tr v-for="(row, index) in table_details_t1.body" :key="index">
                        <td class=" text-left ">
                            <span class="data-span" v-html="row['nom']" />
                        </td>
                        <td class="text-center">
                            <v-chip v-for="classe in row['classes']" class="ma-2" color="primary" label>
                                <span class="data-span" v-html="classe" />
                            </v-chip>
                        </td>
                        <td class="text-center">
                            <v-chip class="ma-2" color="error" label>
                                <span class="data-span" v-html="row['seances']" />
                            </v-chip>
                        </td>
                        <td class="text-center">
                            <v-btn @click="notife(row['id'], 'appel')" flat
                                style="background-color: transparent !important; color:#7367f0 !important;" link
                                :href="row.link" target="_blank">
                                <VIcon size="28" icon="tabler-eye" />
                            </v-btn>
                            <span class="data-span" />
                        </td>
                    </tr>
                </tbody>
                <tfoot v-else>
                    <tr>
                        <td colspan="8" class="text-center text-body-1">
                            Il n y'a aucune donnée
                        </td>
                    </tr>
                </tfoot>
            </VTable>
        </VCard>
        <VCard class="mt-5">
            <h3 class="pa-3 mt-3 text-grey-600">Professeurs n’ayant pas rempli le cahier journal : </h3>
            <VTable v-if="loadedPage" class=" table-prof my-4 mb-6 text-no-wrap pa-3" style="width: 100%" fixed-header
                max-height="60vh">
                <thead class="text-uppercase">
                    <tr style="background-color: #F4F4F4;">
                        <th style="background-color: #F4F4F4;" v-for="(title, index) in table_details_t2.header"
                            :key="index" scope="col" :class="[index == 0 ? 'text-left' : 'text-center']">
                            {{ title }}
                        </th>
                    </tr>
                </thead>
                <tbody v-if="table_details_t2.body.length > 0">
                    <tr v-for="(row, index) in table_details_t2.body" :key="index">
                        <td class=" text-left ">
                            <span class="data-span" v-html="row['nom']" />
                        </td>
                        <td class="text-center">
                            <v-chip v-for="classe in row['classes']" class="ma-2" color="primary" label>
                                <span class="data-span" v-html="classe" />
                            </v-chip>
                        </td>
                        <td class="text-center">
                            <v-chip class="ma-2" color="error" label>
                                <span class="data-span" v-html="row['seances']" />
                            </v-chip>
                        </td>
                        <td class="text-center">
                            <v-btn @click="notife(row['id'], 'journal')" flat
                                style="background-color: transparent !important; color:#7367f0 !important;" link
                                :href="row.link" target="_blank">
                                <VIcon size="28" icon="tabler-eye" />
                            </v-btn>
                            <span class="data-span" />
                        </td>
                    </tr>
                </tbody>
                <tfoot v-else>
                    <tr>
                        <td colspan="8" class="text-center text-body-1">
                            Il n y'a aucune donnée
                        </td>
                    </tr>
                </tfoot>
            </VTable>
        </VCard>

        <v-dialog v-model="dialog" max-width="600">
            <template v-slot:activator="{ props: activatorProps }">
                <!-- <v-btn v-bind="activatorProps">
                    Open Dialog
                </v-btn> -->
            </template>

            <v-card class="pa-3 d-flex ">
                <div class="d-flex justify-center my-6">
                    <VIcon size="80" :color="alertData.color" :icon="alertData.icon"></VIcon>
                </div>
                <h2 class="text-center">{{ alertData.title }}</h2>
            </v-card>
        </v-dialog>
    </div>

</template>

<script setup>

import { onMounted, watch } from 'vue';
import axiosIns from "@/plugins/axios"
import { useRouter } from 'vue-router'
import CommunicationHead from "@/views/analytics/communication/CommunicationHead.vue"
let props = defineProps(['site', 'date'])
let loadedPage = ref(false)
let router = useRouter()
let date = ref(null)
let site = ref(null)
let alertData = ref({})
let dialog = ref(false);

let counts_cards = ref({
    seances: 0,
    appels: 0,
    absences: 0,
    journals: 0,

})

let table_details_t1 = ref({
    'header': [
        "Enseignant",
        "Classe",
        "Nombre séances",
        "Notifier",
    ],
    'body': []
})

let table_details_t2 = ref({
    'header': [
        "Enseignant",
        "Classe",
        "Nombre séances",
        "Notifier",
    ],
    'body': []
})

function notife(ens_id, type) {
    let fmData = new FormData()

    fmData.append('type', type);
    fmData.append('ensei_id', ens_id);
    fmData.append('date', date ? formatDate(date.value) : formatDate(new Date()));

    axiosIns
        .post("notif_ens", fmData)
        .then(res => {
            alertData.value.icon = 'tabler-circle-check'
            alertData.value.title = `Notification été envoyée à l’enseignant \n " ${res.data.user} " `
            alertData.value.color = '#63D447'
            dialog.value = true
            setTimeout(() => {
                dialog.value = false
            }, 1500)
        }).catch((ex) => {

            alertData.value.icon = 'tabler-xbox-x'
            alertData.value.title = 'Notification n\'a pas été envoyée'
            alertData.value.color = '#e66161'
            dialog.value = true

            setTimeout(() => {
                dialog.value = false
            }, 1500)
        })

}
onMounted(() => {
    date.value = props.date
    site.value = props.site
    getData()
})
watch(() => {
    date.value = props.date
    site.value = props.site
    console.log(date.value)
    getData()
})
function getData() {
    loadedPage.value = false
    axiosIns
        .get("seance_pedagogie", {
            params: {
                site: site.value,
                date: date ? formatDate(date.value) : formatDate(new Date())
            }
        })
        .then(res => {
            if (res.data.authorised === false) {
                router.push("/")
            }

            counts_cards.value['seances'] = res.data.seances
            counts_cards.value['appels'] = res.data.appels
            counts_cards.value['absences'] = res.data.absences
            counts_cards.value['journals'] = res.data.journals

            table_details_t1.value.body = Object.values(res.data.list_non_appel)
            table_details_t2.value.body = Object.values(res.data.list_non_jounal)

            console.log('data', table_details_t1.value)
            console.log('data', table_details_t2.value)

        }).catch((ex) => {

        }).finally(() => {
            loadedPage.value = true

        })

}
function formatDate(date) {

    let year = date.getFullYear();
    let month = String(date.getMonth() + 1).padStart(2, '0'); // +1 car janvier = 0
    let day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}
</script>

<style>
.table-prof.v-table .v-table__wrapper table thead tr th {
    position: sticky !important;
    top: 0 !important;
    /* color so header is visible */
    z-index: 2 !important;
    /* keep header on top */
}

.table-prof.v-table {
    max-height: 300px;
    overflow: auto;
}
</style>