<template>
    <VCard style="height: 100%;" title="Total demande des responsable">
        <VRow class="justify-end pa-3">
            <VCol cols="4">
                <VSelect v-model="controle" :items="controles" label="Evaluation" />
            </VCol>
        </VRow>
        <div class="pa-4">
            <vue3-datatable :sortable="true" :rows="['0' , '0' , '0']" :columns="colsTb" pageSize="5"
                :pageSizeOptions="pageSizeOptions">                
            </vue3-datatable>   
        </div>
    </VCard>
</template>

<script setup>
import { onMounted, ref } from "vue";

import Vue3Datatable from "@bhplugin/vue3-datatable";
import "@bhplugin/vue3-datatable/dist/style.css";

const props = defineProps(['dataTable' , 'controles' ,'unites'])
let dataTable = ref([])
let unites = ref([])
let controles = ref([])
let controle = ref('all')
let dataTb = ref([])
let colsTb = ref([])

onMounted(()=>{
    initialize()
})

watch(props, (newVal, oldVal) => {
    initialize()
})

function initialize(){
    dataTable.value = props.dataTable
    colData.value = props.colData
    controles.value = props.controles
    console.log(dataTable.value,colData.value, controles.value)
    
    colsTb.value = Object.values(dataTable.classeLabels)
    colsTb.value.unshift('Classe')
}


const cols =
    ref([
        { field: "id", title: "#", width: "90px" },
        { field: "image", title: "Image" },
        { field: "name", title: "Name" },
        { field: "count", title: "Total" },
    ]);
    
let pageSizeOptions = ref([5, 10, 20, 30, 50, 100])
</script>