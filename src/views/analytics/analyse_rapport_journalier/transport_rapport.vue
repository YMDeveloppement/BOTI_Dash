<template>
    <h3 v-if="loaded" class="mb-5  mt-10">🚌 Transport scolaire </h3>
    <div v-if="!loaded" class="w-100 d-flex align-center justify-center">
        <v-progress-circular color="primary" indeterminate></v-progress-circular>
    </div>
    <VRow v-if="loaded">
        <VCol cols="12" class="month-enc">
            <VCard v-if="loaded" class=" mt-10 pa-4">
                <VRow>
                    <VCol v-for="item in transport_cards" cols="3" class="d-flex flex-column align-center gap-1 ">
                        <VAvatar :color="item.color" variant="tonal" size="42">
                            <VIcon style="font-weight: bold" :icon="item.icon" />
                        </VAvatar>
                        <h2>{{ item.count }}</h2>
                        <h3 class="text-center text-grey-800">{{ item.label }}</h3>
                    </VCol>
                </VRow>
            </VCard>
        </VCol>
        <VCol v-if="false" cols="6">
            <DashCard :cardname="pick_retard.label" :data="pick_retard.total" color="#ffc107"
                :icon="pick_retard.icon" />
        </VCol>
        <VCol v-if="false" cols="6">
            <DashCard :cardname="trans_absence.label" :data="trans_absence.total" color="#ff6c6c"
                :icon="trans_absence.icon" />
        </VCol>
    </VRow>


    <VCard v-if="loaded" class="mt-5">
        <h3 class="pa-3 mt-3 text-grey-600">Détails : </h3>
        <VTable v-if="loaded" class=" my-4 text-no-wrap pa-3" style="width: 100%" fixed-header max-height="60vh">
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
                    <td class="text-left">
                        <span v-html="row['title']" />
                    </td>
                    <td class="text-center">
                        <v-chip class="ma-2" variant="outlined">
                            <span v-html="row['voyages']" />
                        </v-chip>
                    </td>
                    <td class="text-center">
                        <v-chip class="ma-2" >
                            <span v-html="row['eleves']" />
                        </v-chip>
                    </td>
                    <td class="text-center">
                        <v-chip class="ma-2" :color="[row['absences'] > 0 ? 'color-sweetred' : 'primary']"
                            variant="outlined">

                            <span v-html="row['absences']" />
                        </v-chip>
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
</template>

<script setup>

import { onMounted, watch } from 'vue';
import axiosIns from "@/plugins/axios"
import { useRouter } from 'vue-router'
import DashCard from "@/pages/components/dashCard.vue"
let props = defineProps(['site', 'date'])
let loaded = ref(false)
let router = useRouter()
let date = ref(null)
let site = ref(null)

let trans_absence = ref({
    total: 0,
    label: 'Absents dans transport',
    icon: 'tabler-bus-off',
})

let pick_retard = ref({
    total: 0,
    label: 'Retards bus',
    icon: 'mdi-bus-clock',
})

let transport_cards = ref()
let table_details_t1 = ref({
    'header': [
        "Trajet",
        "Nb voyages",
        "Nb enfants récupérés ou déposés",
        "Absents",
    ],
    'body': []
})

onMounted(() => {
    date.value = props.date
    site.value = props.site
    getData()
})
watch(() => {
    date.value = props.date
    site.value = props.site
    getData()
})

function getData() {
    loaded.value = false
    axiosIns
        .get("rapport_transport", {
            params: {
                site: site.value,
                date: date ? formatDate(date.value) : formatDate(new Date())
            }
        })
        .then(res => {
            if (res.data.authorised === false) {
                router.push("/")
            }


            transport_cards.value = [
                {
                    'icon': "tabler-bus",
                    'color': 'primary',
                    'count': res.data.eleve_has_picks,
                    'label': "Élèves à transportés",
                },
                {
                    'icon': "mdi-bus-marker",
                    'color': 'info',
                    'count': res.data.eleve_picks,
                    'label': "Élèves transportés ",
                },
                {
                    'icon': "tabler-circle-percentage",
                    'color': 'success',
                    'count': res.data.prc_eleve.concat('%'),
                    'label': "Pourcentage élèves transportés",
                },
                {
                    'icon': "tabler-bus-off",
                    'color': 'color-sweetred',
                    'count': res.data.absence_eleve_picks,
                    'label': "Absents dans transport",
                }
            ]

            table_details_t1.value.body = res.data.table_trajet ? Object.values(res.data.table_trajet) : []


        }).catch((ex) => {

        }).finally(() => {
            loaded.value = true
        })

}
function formatDate(date) {

    let year = date.getFullYear();
    let month = String(date.getMonth() + 1).padStart(2, '0');
    let day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}
</script>

<style>
.month-enc .v-card {
    height: 100% !important;
    width: 100% !important;
    margin: 0px !important;
    display: flex;
    align-items: center;
}

.table-abs.v-table .v-table__wrapper table thead tr th {
    position: sticky !important;
    top: 0 !important;
    /* color so header is visible */
    z-index: 2 !important;
    /* keep header on top */
}

.table-abs.v-table {
    max-height: 300px;
    overflow: auto;
}
</style>