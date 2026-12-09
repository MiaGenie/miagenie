<script setup>
import {ref, watch} from "vue";
import {useI18n} from "vue-i18n";
import DialogModal from "@/Components/Modal/DialogModal.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import Checkbox from "@/Components/Form/Checkbox.vue";
import X from "@/Icons/X.vue";

const {t: $t} = useI18n();

/**
 * The modal a page opens the first time the user visits it. In the footer, left of the Close
 * button, a checkbox to dismiss every welcome modal at once; closing reports which it was.
 */
const props = defineProps({
    welcome: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(["close"]);

const dismissAll = ref(false);

watch(() => props.welcome?.id, () => {
    dismissAll.value = false;
});

const close = () => {
    emit("close", dismissAll.value);
};
</script>
<template>
    <DialogModal :show="welcome !== null" max-width="2xl" :scrollable-body="true" @close="close">
        <template #header>
            <span class="font-semibold">{{ welcome?.title }}</span>
        </template>

        <template #body>
            <div class="help_content" v-html="welcome?.content ?? ''"/>
        </template>

        <template #footer>
            <div class="flex flex-wrap items-center justify-end gap-md">
                <label class="flex items-center gap-xs text-sm text-gray-500 cursor-pointer">
                    <Checkbox v-model:checked="dismissAll"/>
                    {{ $t("genie.welcome_dismiss_all") }}
                </label>

                <SecondaryButton @click="close">
                    {{ $t("general.close") }}
                    <template #icon>
                        <X/>
                    </template>
                </SecondaryButton>
            </div>
        </template>
    </DialogModal>
</template>
