<script setup>
import {ref} from "vue";
import {useI18n} from "vue-i18n";
import PureButton from "@/Components/Button/PureButton.vue";
import Translation from "@/Icons/Genie/Translation.vue";
import RecordTranslationsModal from "@/Components/Genie/Translations/RecordTranslationsModal.vue";

const {t: $t} = useI18n();

/**
 * Opens whole-record translation for the locale tab an editor shows. Rendered on edit pages
 * only, and disabled while the form is dirty: translating reads the saved record.
 */
defineProps({
    type: {
        type: String,
        required: true,
    },
    id: {
        type: String,
        required: true,
    },
    activeLocale: {
        type: String,
        required: true,
    },
    contentLocales: {
        type: Array,
        default: () => [],
    },
    locales: {
        type: Array,
        required: true,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['translated']);

const showModal = ref(false);
</script>
<template>
    <span class="inline-flex">
        <PureButton
            :disabled="disabled"
            v-tooltip="disabled ? $t('genie.translate_requires_save') : $t('genie.translate')"
            class="disabled:opacity-40"
            @click="showModal = true"
        >
            <template #icon>
                <Translation class="w-5 h-5"/>
            </template>
            {{ $t('genie.translate') }}
        </PureButton>

        <RecordTranslationsModal
            :show="showModal"
            :type="type"
            :id="id"
            :active-locale="activeLocale"
            :content-locales="contentLocales"
            :locales="locales"
            @translated="emit('translated', $event)"
            @close="showModal = false"
        />
    </span>
</template>
