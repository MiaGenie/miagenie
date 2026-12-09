<script setup>
import {Link, usePage} from "@inertiajs/vue3";
import {useI18n} from "vue-i18n";
import DialogModal from "@/Components/Modal/DialogModal.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import FaqAccordion from "@/Components/Genie/Help/FaqAccordion.vue";
import X from "@/Icons/X.vue";

const {t: $t} = useI18n();

/**
 * The quick help of a page: the FAQs assigned to it, with a way to the full FAQs page.
 */
defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    faqs: {
        type: Array,
        required: true,
    },
});

const emit = defineEmits(["close"]);

const workspaceId = usePage().props.ziggy.workspace_id;
</script>
<template>
    <DialogModal :show="show" max-width="2xl" :scrollable-body="true" @close="emit('close')">
        <template #header>
            {{ $t("genie.quick_help_title") }}
        </template>

        <template #body>
            <FaqAccordion :faqs="faqs"/>
        </template>

        <template #footer>
            <div class="flex w-full items-center justify-between gap-md">
                <Link
                    :href="route('genie.faqs.index', {workspace: workspaceId})"
                    class="text-primary-500 hover:underline"
                    @click="emit('close')"
                >
                    {{ $t("genie.see_all_faqs") }}
                </Link>

                <SecondaryButton @click="emit('close')">
                    {{ $t("general.close") }}
                    <template #icon>
                        <X/>
                    </template>
                </SecondaryButton>
            </div>
        </template>
    </DialogModal>
</template>
