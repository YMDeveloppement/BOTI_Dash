<template>
    <VCard class="mt-9 py-2 px-4 ">

        <div class="d-flex align-center justify-space-between mb-4">
            <h3>Compétences hors programme :</h3>

            <v-dialog v-if="showAddAction" v-model="dialogSave" max-width="500">
                <template v-slot:activator="{ props: activatorProps }">
                    <v-btn v-bind="activatorProps" color="surface-variant"
                        style="background-color: transparent !important; color:#6e6e6e !important ;" variant="flat">
                        <VIcon icon="tabler-circle-dashed-plus" size="40"></VIcon>
                    </v-btn>
                </template>

                <template v-slot:default="{ isActive = dialogSave }">
                    <v-card title="Evaluation de compétences hors programme :">
                        <v-card-text>
                            <v-select label="Select" :items="listRubriques" v-model="rubrique"
                                density="comfortable"></v-select>
                        </v-card-text>
                        <v-card-actions>
                            <v-spacer></v-spacer>
                            <v-btn @click="AffectCompet">Affecter les compétences</v-btn>
                            <v-btn @click="dialogSave = isActive = false"
                                style="color:#6e6e6e !important">Annuler</v-btn>
                        </v-card-actions>
                    </v-card>
                </template>
            </v-dialog>

        </div>
        <VRow v-if="!showAddAction">
            <VCol cols="11">
                <h4 class="text-center pt-4 text-secondary"> Il n'y a pas de notes pour affecter des compétences. </h4>
            </VCol>
        </VRow>
        <!-- ##################################################################### -->
        <div class=" px-3 pt-4" v-if="dataComming">
            <div v-for="rb in eleve_rubriques">
                <h3>{{ rb.title }} : </h3>
                <VRow v-for="compet in rb.competences" class="pl-5 pt-1 align-end">
                    <VCol cols="8">
                        <VIcon icon="tabler-arrow-big-right"></VIcon> <span>{{ compet.label }}</span>
                    </VCol>
                    <VCol cols="4" class="d-flex align-center justify-start gap-1">
                        <div v-for="nv in niveau_maitrise">
                            <!-- <v-avatar  :data-note :class="[compet.note && compet.note == nv.id ? 'ship active' : 'ship']" > -->
                            <div :data-rubrique="compet.id"
                                :class="[compet.note && compet.note == nv.id ? 'ship active' : 'ship', 'd-flex align-center justify-center']"
                                :data-note="rb.value + '_' + compet.id + '_' + nv.id" @click="save_note"
                                class="text-subtitle-1 cursor-pointer" style="color:white">{{ nv.code }}</div>
                            <!-- </v-avatar> -->
                        </div>
                    </VCol>
                </VRow>
            </div>
        </div>
        <div v-else class="pa-6 text-center">
            <VProgressCircular indeterminate />
        </div>


        <!-- ##################################################################### -->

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
let alertData = ref({})
let dialog = ref(false);
let dialogSave = ref(false);

let props = defineProps(['eleve', 'showAddAction'])
let eleve = ref(props.eleve)
let levels = ref(['A', 'B', 'C', 'D'])
let dataComming = ref(false)
let listRubriques = ref([])
let rubrique = ref(null)
let eleve_rubriques = ref([])
let niveau_maitrise = ref([])
let showAddAction = ref(false)
function save_note(event) {
    var bodyFormData = new FormData();
    console.log(event.target)
    console.log(event.target.dataset.note)
    bodyFormData.append('note', event.target.dataset.note);
    bodyFormData.append('eleve', eleve.value);
    axiosIns
        .post("/save_rubrique_competences_eleve_note", bodyFormData)
        .then(res => {
            if (res.data.noteaffected != null) {


                // respense reaction 
                console.log(listRubriques.value)
                let els = document.querySelectorAll('.ship.active');
                console.log(els)
                els.forEach((el) => {
                    if (el.dataset.rubrique == event.target.dataset.rubrique) {
                        el.classList.remove("active");
                        console.log(el)

                    }
                })
                event.target.classList.add("active");

                console.log(listRubriques.value)

            }

        })
        .catch(err => {
            console.log(err)
        })
}
function AffectCompet() {
    if (rubrique.value) {
        var bodyFormData = new FormData();
        bodyFormData.append('rubriqueValue', rubrique.value,);
        bodyFormData.append('eleve', eleve.value);
        axiosIns
            .post("/save_rubrique_competences_eleve", bodyFormData)
            .then(res => {
                if (res.data.eleveRubrique != null) {

                    alertData.value.icon = 'tabler-circle-check'
                    alertData.value.title = 'Compétences ajouter avec succés'
                    alertData.value.color = '#63D447'
                    dialog.value = true
                    let newRubrique = listRubriques.value.filter((ele) => {
                        return ele.value == rubrique.value ? ele : []
                    })
                    eleve_rubriques.value.push(newRubrique[0])
                    console.log(eleve_rubriques.value)
                    dialogSave.value = false
                    setTimeout(() => {
                        dialog.value = false
                    }, 1500)
                }
                else {

                    alertData.value.icon = 'tabler-xbox-x'
                    alertData.value.title = 'Compétence éxiste déja '
                    alertData.value.color = '#e66161'
                    dialog.value = true
                    dialogSave.value = true

                    setTimeout(() => {
                        dialog.value = false
                    }, 1500)
                }
            })
            .catch(err => {
                console.log(err)
            })
    }


}
// watch(props , (newVal , oldVal )=>{
//     eleve.value = props.eleve
// }) 
watch(
    props,
    (first, second) => {
        showAddAction.value = props.showAddAction
        console.log("showAddAction change", showAddAction.value)
    })
watch(
    async () => props.eleve,
    async (first, second) => {
        if (first && second && first != second) {
            eleve.value = props.eleve
            axiosIns
                .get("/rubrique_competences_eleve", {
                    params: {
                        'inscription': eleve.value
                    }
                })
                .then(res => {
                    dataComming.value = false
                    listRubriques.value = res.data.rubriques
                    eleve_rubriques.value = res.data.eleve_rubriques
                    niveau_maitrise.value = res.data.niveau_maitrise
                    dataComming.value = true
                })
                .catch(err => {
                    console.log(err)
                })
        }
    },
)

onMounted(() => {

})
</script>

<style scoped>
.ship {

    text-align: center;
    width: 40px !important;
    height: 40px !important;
    border-radius: 5px;
    color: white;
    background-color: #9e9e9e;
    border-radius: 50%;
}

.ship.active {
    color: white;
    background-color: #2dcb73;
}
</style>