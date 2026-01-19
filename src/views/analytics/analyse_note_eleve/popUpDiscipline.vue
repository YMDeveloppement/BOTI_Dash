<template>

    <v-dialog min-width="900" class="d-flex align-center justify-center" >
        <template v-slot:activator="{ props: activatorProps }">
            <v-btn v-bind="activatorProps"   text="Open Dialog" variant="flat">Suivi
                discipline</v-btn>
        </template>
        
        <template v-slot:default="{ isActive }">
            <v-card >
                <v-card-title  >Fiche de discipline </v-card-title>

                <v-card-text style="height:600px ; width: 100%;" class="d-flex align-center justify-center">
                    <iframe  style="width :100% ;  height:80%" :src="link" title="fiche discipline"></iframe>
                </v-card-text>
                
                <v-card-actions>
                    <v-spacer></v-spacer>
                    <v-btn  @click="isActive.value = false">Fermer</v-btn>
                </v-card-actions>
            </v-card>
        </template>
    </v-dialog>
 
</template>

<script setup>
import { ref, defineProps, onMounted } from 'vue'

let link = ref('https://boti.education/p/pythagore/admin/eleves/fiche_discipline/11423')
let props = defineProps(['linkFiche'])

onMounted(()=>{
    link.value = props.linkFiche
    console.log(link.value)

})
 
watch(props, (newVal , oldVal) => {
    link.value = props.linkFiche
    link.value = props.linkFiche
    console.log(link.value)
})

</script>