<template>
    <div v-if="showAlert" class='d-flex align-center myAlert' style="background-color: #fff7e9 ; gap:1rem !important">
        <div>
            <img class="imgStatist" src="https://boti.education/p/demo/assets/icons/seo.png" />
        </div>
        <div>
            <p class="ma-0"> C'est le moment de planifier vos objectifs d'inscriptions pour la rentrée 2025/2026. Suivez
                en temps réels votre performance commerciale. <RouterLink @click="closeAlert"
                    to="/analytics/commerciale"> Cliquez ici</RouterLink>
            </p>
        </div>
        <button @click="closeAlert" class="pa-2">
            <VIcon size="18" icon="tabler-x" color="#f65e40" />
        </button>
    </div>
</template>
<script setup>
import { onMounted, ref } from 'vue'

let showAlert = ref(false)


onMounted(() => {
    if (localStorage.getItem("showAlert") === null) {
        localStorage.setItem("showAlert", true);
        showAlert.value = true
    } else {
        showAlert.value = false
    }
})

function closeAlert() {
    localStorage.setItem("showAlert", false);
    showAlert.value = false
}
</script>

<style scoped>
.myAlert {
    background-color: #fff7e9 !important;
    border-radius: 5px !important;

}

.imgStatist {
    height: 40px;
    width: 40px;
}
</style>