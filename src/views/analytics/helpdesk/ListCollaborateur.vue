<template>
    <VCard style="height: 100%;" title="Total demande des responsable">
        <div class="pa-4">
            <vue3-datatable :sortable="true" :rows="dataTable" :columns="cols" pageSize="5"
                :pageSizeOptions="pageSizeOptions">
                <template #name="data">
                    <h4>{{ data.value.name }}</h4>
                </template>
                <template #id="data">
                    <strong class="text-info">#{{ data.value.id }}</strong>
                </template>
                <template #image="data">
                    <div class="flex items-center gap-2">
                        <VAvatar>
                            <v-icon icon="mdi-account"></v-icon>
                        </VAvatar>
                    </div>
                </template>
                <template #count="data">
                    <v-chip color="primary" class="font-weight-bold">
                        {{ data.value.count }}
                    </v-chip>
                </template>
            </vue3-datatable>   
        </div>
    </VCard>
</template>

<script setup>
import { ref } from "vue";

import Vue3Datatable from "@bhplugin/vue3-datatable";
import "@bhplugin/vue3-datatable/dist/style.css";

const props = defineProps(['dataTable'])

let dataTable = ref([])

dataTable.value = props.dataTable

watch(props, (newVal, oldVal) => {

    dataTable.value = props.dataTable
    console.log(dataTable.value)

})
const cols =
    ref([
        { field: "id", title: "#", width: "90px" },
        { field: "image", title: "Image" },
        { field: "name", title: "Name" },
        { field: "count", title: "Total" },
    ]);
let pageSizeOptions = ref([5, 10, 20, 30, 50, 100])
</script>