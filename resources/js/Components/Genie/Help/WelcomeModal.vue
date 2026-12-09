<script setup>
import {ref, watch} from "vue";
import {useI18n} from "vue-i18n";
import DialogModal from "@/Components/Modal/DialogModal.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import Checkbox from "@/Components/Form/Checkbox.vue";
import X from "@/Icons/X.vue";

const {t: $t} = useI18n();

/**
 * The modal a page opens the first time the user visits it. Next to the close button, a
 * checkbox to dismiss every welcome modal at once; closing reports which it was.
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
            <div class="flex w-full flex-wrap items-center justify-between gap-md pr-md rtl:pr-0 rtl:pl-md">
                <span class="font-semibold">{{ welcome?.title }}</span>

                <label class="flex items-center gap-xs text-sm text-gray-500 cursor-pointer">
                    <Checkbox v-model:checked="dismissAll"/>
                    {{ $t("genie.welcome_dismiss_all") }}
                </label>
            </div>
        </template>

        <template #body>
            <div class="help_content" v-html="welcome?.content ?? ''"/>
        </template>

        <template #footer>
            <SecondaryButton @click="close">
                {{ $t("general.close") }}
                <template #icon>
                    <X/>
                </template>
            </SecondaryButton>
        </template>
    </DialogModal>
</template>
