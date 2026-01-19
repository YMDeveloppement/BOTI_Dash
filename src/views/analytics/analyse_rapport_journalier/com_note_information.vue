<template>

    <h3 class="mb-5 mt-10">Communication – Notes d’information</h3>
    <div v-if="!loaded" class="w-100 d-flex align-center justify-center">
        <v-progress-circular color="primary" indeterminate></v-progress-circular>
    </div>
    <VRow v-if="loaded">
        <VCol v-if="loaded" cols="12" lg="4" md="4" sm="6">
            <CommunicationHead cardname="Notes envoyées aujourd’hui :" :data="counts_cards.total_info" color="#3f51b5"
                icon="tabler-chart-bar" />
        </VCol>
        <VCol v-if="loaded" cols="12" lg="4" md="4" sm="6">
            <CommunicationHead cardname="Canaux utilisés" :data="counts_cards.canaux" color="#2c2840"
                icon="tabler-user-share" />
        </VCol>
        <VCol v-if="loaded" cols="12" lg="4" md="4" sm="6">
            <CommunicationHead cardname="Taux d’ouverture WhatsApp estimé" color="#03a9f4"
                icon="tabler-file-text-shield" :data="counts_cards.estime" />
        </VCol>
    </VRow>

    <VCard v-if="loaded" class="mt-5" >
        <h3 class="pa-3 mt-3 text-grey-600">Détails des communications : </h3>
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
                        <span v-html="row.title" />
                    </td>
                    <td class="text-center">
                        <span v-html="limitSentence(row.content)" />
                    </td>
                    <td class="text-center">
                        <div class="d-flex align-center justify-center">
                            <v-chip v-for="item in row.targets" color="primary">
                                <span v-html="item" />
                            </v-chip>
                        </div>
                    </td>
                    <td class="text-center">
                        <span v-html="row.prcPost" />
                    </td>
                    <td class="text-center">
                        <v-btn flat style="background-color: transparent !important; color:#7367f0 !important ;;" link
                            :href="row.link" target="_blank">
                            <VIcon size="28" icon="tabler-eye" />
                        </v-btn>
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
        "Titre note",
        "Contenu résumé",
        "Destinataires",
        "Vues",
        "Lien",
    ],
    'body': [

    ]
})

onMounted(() => {
    date.value = props.date
    site.value = props.site
    date.value = new Date();
    getData()
})
watch(() => {
    date.value = props.date
    site.value = props.site
    getData()
})
function limitSentence(str, limit = 20) {
    var tempDivElement = document.createElement("div");
    tempDivElement.innerHTML = str;

    let new_str = tempDivElement.textContent;
    if (new_str.length <= limit) {
        return str;
    }
    return new_str.slice(0, limit) + "...";
}

function getData() {
    loaded.value = false
    axiosIns
        .get("journalier_note_info", {
            params: {
                site: site.value,
                date: formatDate(date.value)
            }
        })
        .then(res => {
            if (res.data.authorised === false) {
                router.push("/")
            }
            table_details_t1.value.body = Object.values(res.data.listNotes)
            counts_cards.value['total_info'] = res.data.postsCount;
            counts_cards.value['canaux'] = 0;
            counts_cards.value['estime'] = "0%";
        }).catch((ex) => {

        })
    loaded.value = true
}
// Example usage:
function formatDate(date) {
    let year = date.getFullYear();
    let month = String(date.getMonth() + 1).padStart(2, '0'); // +1 car janvier = 0
    let day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

</script>