<template>
    <CallerInfo :ssServer="ssServer" @callerinfo="receptionCallerInfo"></CallerInfo>
    <CallerIsInGroup :ssServer="ssServer" nomgroupe="GoelandManager"
        @calleringroup="receptionCallerInGroupGoelandManager"></CallerIsInGroup>

    <v-app>
        <v-main>
            <v-app-bar color="primary" prominent density="compact" app>
                <v-toolbar-title>Acteurs, transfert des rôles&nbsp; <small>(version {{ version
                }})</small></v-toolbar-title>
                <v-spacer></v-spacer>
                <div style="position: absolute; right: 16px;">
                    Utilisateur: {{ callerInformation?.prenom }} {{ callerInformation?.nom }} ({{
                        callerInformation?.login }}) - {{ callerInformation?.unite }}
                </div>
            </v-app-bar>

            <div v-if="messageErreur !== ''" id="divErreur">{{ messageErreur }}</div>
            <v-container v-else>
                <v-row no-gutters>
                    <v-col>
                        <div class="d-flex">
                            <v-btn rounded="lg" @click="demandeChoixActeur('source')"
                                class="text-none text-subtitle-1 text-medium-emphasis">Choix acteur source</v-btn>
                            &nbsp;&nbsp;
                            <v-btn rounded="lg" @click="demandeChoixActeur('cible')"
                                class="text-none text-subtitle-1 text-medium-emphasis">Choix acteur cible</v-btn>
                            &nbsp;&nbsp;
                            <v-btn rounded="lg" @click="demandeChoixActeur('source-cible')"
                                class="text-none text-subtitle-1 text-medium-emphasis">Choix acteurs source et
                                cible</v-btn>
                        </div>
                    </v-col>
                </v-row>
                <v-row>
                    <v-col>
                        <div v-if="choixActeur" class="d-flex">
                            <Suspense>
                                <ActeurChoix :ssServer="ssServer" :modeChoix="modeChoixActeur"
                                    @choixActeur="receptionActeur">
                                </ActeurChoix>
                            </Suspense>
                        </div>
                    </v-col>
                </v-row>
                <v-row>
                    <v-col cols="12" md="2">
                        <strong>Acteur source</strong>&nbsp;
                        <v-btn v-if="idActeurSource !== 0" color="grey-lighten-1" icon="mdi-information" variant="text"
                            @click="infoActeur(idActeurSource)"></v-btn>
                    </v-col>
                    <v-col>{{ nomActeurSource }} <span v-if="idActeurSource !== 0">({{ idActeurSource }})</span></v-col>
                </v-row>
                <v-row>
                    <v-col cols="12" md="2">
                        <strong>Acteur cible</strong>&nbsp;
                        <v-btn v-if="idActeurCible !== 0" color="grey-lighten-1" icon="mdi-information" variant="text"
                            @click="infoActeur(idActeurCible)"></v-btn>
                    </v-col>
                    <v-col>{{ nomActeurCible }} <span v-if="idActeurCible !== 0">({{ idActeurCible }})</span></v-col>
                </v-row>
                <v-row
                    v-if="idActeurSource > 0 && idActeurCible > 0 && idActeurSource !== idActeurCible && bTransfertEffectue === false">
                    <v-col>
                        <v-btn variant="outlined" rounded="lg" @click="transfertRoles()"
                            class="text-none text-subtitle-1" style="color: red; border-color: red;">Transférer les
                            rôles</v-btn>
                    </v-col>
                </v-row>
            </v-container>
            <div v-if="message !== ''" id="divMessage">{{ message }}</div>
        </v-main>
    </v-app>

    <v-dialog v-model="dialogInfo" max-width="1280">
        <v-card title="Informations Acteur">
            <v-card-text>
                <div v-if="acteurIdInfo != 0">
                    <Suspense>
                        <ActeurData :acteurId="acteurIdInfo" :ssServer="ssServer"></ActeurData>
                    </Suspense>
                </div>
            </v-card-text>
            <v-card-actions>
                <v-spacer></v-spacer>
                <v-btn text="Fermer" @click="closeInfoActeur()"></v-btn>
            </v-card-actions>
        </v-card>
    </v-dialog>


</template>

<script setup lang="ts">
import type { ApiResponseUI, UserInfo } from './CallerInfo.vue'
import type { ApiResponseIG } from './CallerIsInGroup.vue'
import type { TransfertResult, ApiResponseTRes } from '@/axioscalls.ts'
import { ref } from 'vue'
import packageJson from '../../package.json'
import { transfertActeurRoles } from '@/axioscalls.ts'

interface Props {
    ssServer?: string
    ssPage?: string
}
const props = withDefaults(defineProps<Props>(), {
    ssServer: '',
    ssPage: '/goeland/acteur/ajax/acteur_transfert_roles.php',
})

interface ActeurChoisi {
    acteurid: number
    acteurnom: string
    bactif: number
}


const ssServer = ref<string>(props.ssServer)
const ssPage = ref<string>(props.ssPage)
const modeChoixActeur = ref<string>('unique')
const modeDemandeChoixActeur = ref<string>('')
const choixActeur = ref<boolean>(false)
if (import.meta.env.DEV) {
    ssServer.value = 'https://mygolux.lausanne.ch'
}

//Data caller
const callerInformation = ref<UserInfo | null | undefined>(null)
//Droits caller
const bGoelandManager = ref<boolean>(false)

const version = ref<string>(packageJson.version)
const messageErreur = ref<string | undefined>('')
const message = ref<string>('')

const idActeurSource = ref<number>(0)
const nomActeurSource = ref<string>('-')
const idActeurCible = ref<number>(0)
const nomActeurCible = ref<string>('-')
const bTransfertEffectue = ref<boolean>(false)

const acteurIdInfo = ref<number>(0)
const dialogInfo = ref<boolean>(false)

const demandeChoixActeur = (mode: string) => {
    if (bTransfertEffectue.value) {
        idActeurSource.value = 0
        nomActeurSource.value = '-'
        idActeurCible.value = 0
        nomActeurCible.value = '-'
    }
    message.value = ''
    bTransfertEffectue.value = false
    modeDemandeChoixActeur.value = mode
    choixActeur.value = true
    if (mode === 'source') {
        modeChoixActeur.value = 'unique'
    }
    else if (mode === 'cible') {
        modeChoixActeur.value = 'unique'
    }
    else if (mode === 'source-cible') {
        modeChoixActeur.value = 'multiple'
    }
}

const transfertRoles = async () => {
    const response: ApiResponseTRes = await transfertActeurRoles(ssServer.value, ssPage.value, idActeurSource.value, idActeurCible.value)
    console.log(response)
    if (response.data !== undefined) {
        const apiResponseTRes: ApiResponseTRes = response
        const transfertResult: TransfertResult[] = response.data
        if (transfertResult[0]?.message_erreur !== undefined) {
            messageErreur.value = transfertResult[0].message_erreur
        } else {
            message.value = `L'acteur source avait ${transfertResult[0]?.nbrroles_source_avant ?? '-'} rôles\n`
            message.value += `L'acteur cible avait ${transfertResult[0]?.nbrroles_cible_avant ?? '-'} rôles\n`
            message.value += `Nombre de rôles transférés: ${transfertResult[0]?.nbrroles_tranfere ?? '-'}\n`
            message.value += `Nombre de rôles de l'acteur cible à supprimer car partagé: ${transfertResult[0]?.nbrroles_deja ?? '-'}\n`
            message.value += `\n`
            message.value += `L'acteur source a ${transfertResult[0]?.nbrroles_source_apres_effectif ?? '-'} rôles\n`
            message.value += `L'acteur cible a ${transfertResult[0]?.nbrroles_cible_apres_effectif ?? '-'} rôles\n`
        }
        console.log(transfertResult[0])
    }

    bTransfertEffectue.value = true
}

const receptionActeur = (id: number, jsonData: string) => {
    choixActeur.value = false
    const oActeurChoisi: ActeurChoisi | ActeurChoisi[] = JSON.parse(jsonData)
    let aActeurChoisi: ActeurChoisi[] = []
    if (Array.isArray(oActeurChoisi)) {
        aActeurChoisi = oActeurChoisi
    } else {
        aActeurChoisi.push(oActeurChoisi)
    }
    if (modeDemandeChoixActeur.value === 'source') {
        idActeurSource.value = aActeurChoisi[0]?.acteurid ?? 0
        nomActeurSource.value = aActeurChoisi[0]?.acteurnom ?? ''
    } else if (modeDemandeChoixActeur.value === 'cible') {
        idActeurCible.value = aActeurChoisi[0]?.acteurid ?? 0
        nomActeurCible.value = aActeurChoisi[0]?.acteurnom ?? ''
    } else if (modeDemandeChoixActeur.value === 'source-cible') {
        if (aActeurChoisi.length === 2) {
            idActeurSource.value = aActeurChoisi[0]?.acteurid ?? 0
            nomActeurSource.value = aActeurChoisi[0]?.acteurnom ?? ''
            idActeurCible.value = aActeurChoisi[1]?.acteurid ?? 0
            nomActeurCible.value = aActeurChoisi[1]?.acteurnom ?? ''
        } else {
            message.value = 'Il faut choisir 2 acteurs !'
        }
    }


}

const infoActeur = (idActeur: number): void => {
    acteurIdInfo.value = idActeur
    dialogInfo.value = true
}
const closeInfoActeur = (): void => {
    dialogInfo.value = false
    acteurIdInfo.value = 0
}

const receptionCallerInfo = (jsonData: string) => {
    const retCallerInformation = ref<ApiResponseUI>(JSON.parse(jsonData))
    if (retCallerInformation.value.success) {
        callerInformation.value = retCallerInformation.value.data
    }
}

const receptionCallerInGroupGoelandManager = (jsonData: string) => {
    const retCallerInGroup = ref<ApiResponseIG>(JSON.parse(jsonData))
    if (retCallerInGroup.value.success && retCallerInGroup.value.data !== undefined) {
        bGoelandManager.value = retCallerInGroup.value.data.isingroup
    }
    if (!bGoelandManager.value) {
        messageErreur.value = "Page réservée aux employés du groupe GoelandManager"
    }
}  
</script>

<style scoped>
#divErreur {
    background-color: lightsalmon;
    margin-left: 5px;
    margin-right: 5px;
    margin-top: 0px;
    padding: 5px;
    border-style: solid;
    border-width: thin;
    border-color: black;
    border-radius: 20px;
    white-space: pre-line;
    /* Convertit les \n en sauts de ligne */
}

#divMessage {
    margin-left: 5px;
    margin-right: 5px;
    margin-top: 0px;
    padding: 5px;
    border-style: solid;
    border-width: thin;
    border-color: black;
    border-radius: 20px;
    white-space: pre-line;
    /* Convertit les \n en sauts de ligne */
}
</style>