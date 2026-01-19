<template>
    <VCard v-if="dataComming" class="pa-4 mt-4">
        <h3>Catégorisation pédagogique : <span> {{ eleveName }} </span> </h3>
        <VRow class="pa-2 mt-5 ">
            <VCol v-for="indicator in indicators" cols="6">
                <VRow class="align-center">
                    <VCol cols="2">
                        <img :src="indicator.icon" style="max-width: 70px; max-height: 70px;" alt="">
                    </VCol>
                    <VCol cols="10">
                        <div class="d-flex align-center ga-6" style="gap:10px">
                            <span class="text-h6"> {{ indicator.label }} </span>
                            <VSelect :items="indicator.items" v-model="indicator.elvIndicator"
                                label="selectioner une valeur" />
                            <VBtn class="pa-1" @click="saveCatg(indicator.elvIndicator)">
                                <VIcon icon="tabler-device-floppy"></VIcon>
                            </VBtn>
                        </div>
                    </VCol>
                </VRow>
            </VCol>
        </VRow>

        <v-dialog v-model="dialog" max-width="400">
            <template v-slot:activator="{ props: activatorProps }">
                <!-- <v-btn v-bind="activatorProps">
                    Open Dialog
                </v-btn> -->
            </template>

            <v-card class="pa-3 d-flex ">
                <h1 class="text-center">{{ alertData.title }}</h1>
                <div class="d-flex justify-center my-6">
                    <VIcon size="50" :color="alertData.color" :icon="alertData.icon"></VIcon>
                </div>
            </v-card>
        </v-dialog>
    </VCard>


</template>

<script setup>
import axiosIns from "@/plugins/axios"
import { onMounted, ref, watch } from 'vue'
import ImgEmpty from "@/pages/components/ImgEmpty.vue"
let dialog = ref(false);

let props = defineProps(['eleve', 'eleveName'])
let eleve = ref(props.eleve)
let eleveName = ref(props.eleveName)
let indicators = ref([])
let alertData = ref({})
let dataComming = ref(false)
let isAllowed = ref(null)

function saveCatg(ele) {
    var bodyFormData = new FormData();
    bodyFormData.append('categorieValue', ele,);
    bodyFormData.append('eleve', eleve.value);

    axiosIns
        .post("/save_categorisation_eleve", bodyFormData)
        .then(res => {
            if (res.data.eleveIndicator != null) {
                alertData.value.icon = 'tabler-circle-check'
                alertData.value.title = 'Categorisation ajouter avec succés'
                alertData.value.color = '#63D447'
                dialog.value = true

                setTimeout(() => {
                    dialog.value = false
                }, 1500)
            }
        })
        .catch(err => {
            console.log(err)
        })
}

watch(
    async () => props.eleve,
    async (first, second) => {
        if (first && second && first != second) {
            eleve.value = props.eleve

            axiosIns
                .get("/categorisation_eleve", {
                    params: {
                        'inscription': eleve.value
                    }
                })
                .then(res => {
                    dataComming.value = false
                    if (res.data.isAllowed) {
                        indicators.value = res.data.indicators
                        console.log(res.data)
                        dataComming.value = true
                    }
                })
                .catch(err => {
                    console.log(err)
                })
        }
    },
)
</script>
<style scoped>
.chip {
    text-align: center;
    min-width: 50px !important;
    max-width: max-content !important;
    padding: 2px 3px;
    border-radius: 5px;
    color: white;
    background-color: #9e9e9e;
}
</style>