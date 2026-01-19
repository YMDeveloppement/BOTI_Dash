<template>
    <div class="text-center pa-4">
        <v-dialog v-model="dialog" max-width="400" persistent>
            <template v-slot:activator="{ props: activatorProps }">
                <!-- <v-btn v-bind="activatorProps">
                    Open Dialog
                </v-btn> -->
            </template>

            <v-card class="pa-3">
                <v-alert title="Autorisation" text="Vous n'avez aucune autorisation au dashboard"
                    type="error"></v-alert>
                <template   v-slot:actions>
                    <v-spacer></v-spacer>
                    <div class="d-flex justify-center w-100" >
                        <v-btn class="mt-6" style="background-color: #ea5455 ; color: white;" color="red"  @click="agree">
                            Fermer
                        </v-btn> 
                    </div>
                </template>
            </v-card>

        </v-dialog>
    </div>
</template>

<script setup>
import { ref } from 'vue'
let dialog = ref(true);

function agree() {
    window.location.href = document
        .querySelector("meta[name=school]")
        .getAttribute("content")

}
</script>