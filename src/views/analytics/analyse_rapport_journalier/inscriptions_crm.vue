<template>


    <h3 class="mb-5  mt-10">Inscriptions & CRM</h3>
    <div v-if="!loaded" class="w-100 d-flex align-center justify-center">
        <v-progress-circular color="primary" indeterminate></v-progress-circular>
    </div>
    
    <VRow v-if="loaded">
        <VCol v-if="loaded" cols="13" lg="3" md="3" sm="6">
            <CommunicationHead cardname="Nouvelles inscriptions confirmées" :data="counts_cards.ins_confirmer"
                color="#3f51b5" icon="tabler-user-check" />
        </VCol>
        <VCol v-if="loaded" cols="13" lg="3" md="3" sm="6">
            <CommunicationHead cardname="Pré-inscriptions" :data="counts_cards.preinscription" color="#2c2830"
                icon="tabler-user-share" />
        </VCol>
        <VCol v-if="loaded" cols="13" lg="3" md="3" sm="6">
            <CommunicationHead cardname="Tests passés" :data="counts_cards.totalTest" color="#03a9f4"
                icon="tabler-file-text-shield" />
        </VCol>
        <VCol v-if="loaded" cols="13" lg="3" md="3" sm="6">
            <CommunicationHead cardname="Objectif atteint" :data="counts_cards.prcObject" color="#2dcb73"
                icon="tabler-progress-check" />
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
                    <td v-for="(value, key) in row" :key="key" :class="[key == 0 ? 'text-left' : 'text-center']">
                        <span class="data-span" v-html="value" />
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
import CommunicationHead from "@/views/analytics/communication/CommunicationHead.vue"
let props = defineProps(['site', 'date'])
let loaded = ref(false)
let router = useRouter()
let date = ref(null)
let site = ref(null)
let counts_cards = ref([])



let table_details_t1 = ref({
    'header': [
        'Élève/Famille',
        'Type',
        'Niveau',
        'Résultat test',
        'Statut',
    ],
    'body': [
        ['Youssef L.', 'Inscription', '2ème primaire ', 'Validé', 'Confirmée'],
        ['Youssef L.', 'Inscription', '2ème primaire ', 'Validé', 'Confirmée'],
        ['Youssef L.', 'Inscription', '2ème primaire ', 'Validé', 'Confirmée'],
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
        .get("journalier_crm_inscription", {
            params: {
                site: site.value,
                date: formatDate(date.value)
            }
        })
        .then(res => {
            if (res.data.authorised === false) {
                router.push("/")
            }
            table_details_t1.value.body = Object.values(res.data.listPresinc)
            counts_cards.value['ins_confirmer'] = res.data.ins_confirmer
            counts_cards.value['preinscription'] = res.data.preinscription
            counts_cards.value['totalTest'] = res.data.totalTest
            counts_cards.value['prcObject'] = res.data.prcObject + ' %'

        }).catch((ex) => {

        }).finally(() => {
            loaded.value = true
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