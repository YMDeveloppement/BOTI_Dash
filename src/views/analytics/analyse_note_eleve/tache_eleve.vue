<template>
    <VCard class="mt-9 py-2 px-4 ">
        <VContainer>
            <h3 class="mb-2">Rapport individuel (ce rapport sera affiché sur le suivi individuel de l'élève): </h3>
            <!-- // rapport -->
            <VRow v-if="showAddAction">
                <VCol cols="11">
                    <v-textarea row-height="15" rows="2" auto-grow label="Rapport" v-model="rapportSuivi"></v-textarea>
                </VCol>
                <VCol cols="1" class="d-flex align-center justify-end">
                    <VBtn v-if="!suiviAdded" @click="addSuivi">
                        <VIcon icon="tabler-file-download" size="30"></VIcon>
                    </VBtn>
                    <div v-else classe="goLink">
                        <VIcon icon="tabler-checks" size="30" color="success"></VIcon>
                    </div>
                </VCol>


            </VRow>
            <VRow v-else>
                <VCol cols="11">
                    <h4 class="text-center pt-4 text-secondary"> Il n'y a pas de notes pour ajouter un rapport
                        individuel . </h4>
                </VCol>
            </VRow>

            <v-divider class="my-6"></v-divider>

            <h3 class="mb-2">Affectation des tâches</h3>
            <VRow v-if="showAddAction">
                <VCol cols='5'>
                    <v-text-field required class="mt-2" v-model="newTache.label" label="Titre"></v-text-field>
                </VCol>
                <VCol cols='6'>
                    <v-autocomplete class="mt-2" clearable v-model="newTache.collabs" :items="collaborateurs"
                        label="Responsable" :menu-props="{ nudgeTop: 110, maxHeight: '200px' }" dense></v-autocomplete>
                </VCol>
                <VCol cols='1' class="d-flex align-end justify-end">
                    <v-btn @click="AffectTache" color="surface-variant"
                        style="background-color: transparent !important; color:#6e6e6e !important ;" variant="flat">
                        <VIcon icon="tabler-circle-dashed-plus" size="30"></VIcon>
                    </v-btn>
                </VCol>
            </VRow>

            <div v-if="showAddAction" class="mt-2 pa-2">

                <VRow v-if="taches && taches.length > 0" class="" v-for="(tache, index) in taches" :key="index">
                    <VCol cols="3" class="pt-1 d-flex align-center"> <span> {{ tache.label }} </span> </VCol>
                    <VCol cols="8" class="d-flex align-center justify-center gap-2">
                        <VChip v-for="collab in tache.collabs" color="primary">{{ collab }}</VChip>
                    </VCol>
                    <VCol cols='1' class="d-flex align-end justify-end">
                        <v-btn class="rounded-xl" @click="showConfim(tache.id, index)" color="#ff7575" size="30">
                            <VIcon icon="tabler-x" color="white" size="26"></VIcon>
                        </v-btn>
                    </VCol>
                </VRow>
                <div v-else>
                    <div>
                        <ImgEmpty style="height: 100px;"></ImgEmpty>
                    </div>
                    <div class="d-flex align-center justify-center">
                        <span>
                            Aucun tache est affecter à {{ eleveName }}
                        </span>
                    </div>
                </div>

            </div>
            <div v-else>
                <h4 class="text-center pt-4 text-secondary">Il n'y a pas de notes pour affecter des tâches.</h4>
            </div>
        </VContainer>
    </VCard>
    <!-- confirmation pop up -->
    <div class="text-center pa-4">
        <v-dialog v-model="dialog" max-width="400" persistent>
            <!-- text=" "
            title="Supprimer cette tache" -->
            <v-card class="py-6 px-4">
                <v-card-title class="text-center font-weight-bold text-h6"> Supprimer une tache </v-card-title>
                <v-card-text class="text-center"> Vouler vous vraiment supprimer cette tache ! </v-card-text>
                <template v-slot:actions>
                    <v-spacer></v-spacer>

                    <v-btn @click="deleteTache" color="#2dcb73">
                        Valider
                    </v-btn>

                    <v-btn @click="dialog = false" color="#ff6c6c">
                        Annuler
                    </v-btn>
                </template>
            </v-card>
        </v-dialog>
    </div>


</template>

<script setup>

import axiosIns from "@/plugins/axios"
import { onMounted, ref, watch } from 'vue'

import ImgEmpty from "@/pages/components/ImgEmpty.vue"
let eleve = ref(null)
let eleveName = ref(null)
let dialogSave = ref(false);
let collaborateurs = ref([]);
let showAddAction = ref(false)

const dialog = ref(false)

let typeSuivi = ref([]);
let rapportSuivi = ref(null);
let suiviAdded = ref(false);
let taches = ref([]);
let tacheToDelete = ref(null);
let newTache = ref({
    'eleve': '',
    'label': '',
    'collabs': [],
});
const props = defineProps(['eleve', 'eleveName', 'showAddAction'])
onMounted(() => {
    getTacheData()
})
watch(
    props.showAddAction,
    (first, second) => {
        showAddAction.value = props.showAddAction
        console.log(showAddAction.value)
    })
watch(props, (newVal, oldVal) => {
    eleve.value = props.eleve
    eleveName.value = props.eleveName
    showAddAction.value = props.showAddAction
    console.log("showAddAction change", showAddAction.value)

    getTacheData()

})
function getTacheData() {

    if (eleve.value == null) {
        return null;
    }

    axiosIns
        .get("/get_taches_eleves", {
            params: {
                inscription: props.eleve
            }
        })
        .then(res => {
            collaborateurs.value = res.data.collaborateurs
            taches.value = res.data.taches
            typeSuivi.value = res.data.typeSuivi
            console.log(taches)
        })
        .catch(err => {
            console.log(err)
        })
}
function AffectTache() {
    newTache.value.eleve = props.eleve
    console.log(newTache.value)

    if (eleve.value) {
        var bodyFormData = new FormData();
        bodyFormData.append('label', newTache.value.label,);
        bodyFormData.append('content', newTache.value.content,);
        bodyFormData.append('inscription', newTache.value.eleve);
        bodyFormData.append('collabs', newTache.value.collabs);
        axiosIns
            .post("/add_taches_eleves", bodyFormData)
            .then(res => {
                taches.value.push(res.data.tache)
            })
            .catch(err => {
            })
    }
}
function showConfim(tache, index) {
    dialog.value = true
    tacheToDelete.value = { 'tache': tache, 'index': index }

}

function deleteTache() {
    if (eleve.value && tacheToDelete.value) {
        axiosIns
            .post(`/destroy_tache_eleve/${tacheToDelete.value.tache}`)
            .then(res => {
                taches.value.splice(tacheToDelete.value.index, 1)
                tacheToDelete.value = null
                dialog.value = false

            })
            .catch(err => {
            })
    }
}
function addSuivi() {
    if (eleve.value) {
        console.log(rapportSuivi.value)
        var bodyFormData = new FormData();
        bodyFormData.append('id', typeSuivi.value.id);
        bodyFormData.append('inscription', eleve.value);
        bodyFormData.append('content', rapportSuivi.value);
        axiosIns
            .post("/add_suivi_eleve", bodyFormData)
            .then(res => {
                if (res.data.done == true) {
                    suiviAdded.value = true;
                    setTimeout(() => {
                        suiviAdded.value = false;
                    }, 600)
                }
            })
            .catch(err => {
            })
        rapportSuivi.value = null
    }
}


</script>


<style scoped>
.goLink {
    padding: 5px 10px;
    outline: none;
    border-radius: 5px;
}

.dateLabel {
    font-weight: 500 !important;
    color: rgb(109, 109, 109);
}
</style>

<style>
.v-dialog .v-overlay__content>.v-card {
    overflow: visible !important;
}
</style>
