<template>
    <h3 v-if="loaded" class="mb-5  mt-10">Financier </h3>
    <div v-if="!loaded" class="w-100 d-flex align-center justify-center">
        <v-progress-circular color="primary" indeterminate></v-progress-circular>
    </div>
    <VRow v-if="loaded">
        <VCol cols="12" lg="6" md="6" sm="12">
            <DashCard :cardname="montant_today.label" :data="montant_today.mt" :icon="montant_today.icon"
                color="#20c997" icon="tabler-user-check" />
        </VCol>
        <VCol cols="12" lg="6" md="6" sm="12">
            <DashCard :cardname="depences.label" :data="depences.mt" :icon="depences.icon" color="#ffc107"
                icon="tabler-user-share" />
        </VCol>
        <VCol cols="12" class="month-enc">
            <TriCardStatisc class="mt-6" v-if="loaded" :counts_cards="counts_cards" />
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
                        <span v-html="row['type']" />
                    </td>
                    <td class="text-center">
                        <v-chip v-for="mt in row['montant'].slice(0, 2)" class="ma-2" color="primary" label>
                            <span v-html="mt" />
                        </v-chip>
                        <v-chip v-if="row['montant'].length > 2" class="ma-2" label>
                            <span>+{{ row['montant'].length - 2 }}</span>
                        </v-chip>
                    </td>
                    <td v-if="row['fourni'].length > 0" class="text-center">
                        <span v-html="row['fourni']" />
                    </td>
                    <td v-else class="text-center">
                        <span v-html="'---'" />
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
import TriCardStatisc from "@/pages/components/Tri_Card_Statisc.vue"
let props = defineProps(['site', 'date'])
let loaded = ref(false)
let router = useRouter()
let date = ref(null)
let site = ref(null)
let montant_today = ref({
    mt: 0,
    label: 'Entrées du jour (Encaissements)',
    icon: "tabler-receipt-2"
})
let depences = ref({
    mt: 0,
    label: 'Entrées du jour (Dépenses)',
    icon: "tabler-wallet"
})
let counts_cards = ref([])
let table_details_t1 = ref({
    'header': [
        "Type",
        "Montant",
        "Familles/Fournisseurs",
    ],
    'body': [

    ]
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
        .get("finance_rapport_journalie", {
            params: {
                site: site.value,
                date: date ? formatDate(date.value) : formatDate(new Date())
            }
        })
        .then(res => {
            if (res.data.authorised === false) {
                router.push("/")
            }
            montant_today.value.mt = res.data.today_montant
            depences.value.mt = res.data.depences.mantant_enc
            counts_cards.value = [
                {
                    'icon': "tabler-clock-pause",
                    'color': 'warning',
                    'count': res.data.fin_month.mantant_enc,
                    'prc': null,
                    'label': "Entrées totales du mois",
                },
                {
                    'icon': "tabler-sum",
                    'color': 'color-gold',
                    'count': res.data.fin_month.mantant_ca,
                    'prc': null,
                    'label': "CA prévisionnel du mois",
                },
                {
                    'icon': "tabler-circle-percentage",
                    'color': 'error',
                    'count': (res.data.fin_month.prc).toFixed(2) + '%',
                    'prc': null,
                    'label': "Pourcentage des entrées",
                }
            ]

            console.log(montant_today.value, depences.value, counts_cards.value)
            table_details_t1.value.body = res.data.table.body ? Object.values(res.data.table.body) : []

            console.log(table_details_t1.value.body)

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
</style>