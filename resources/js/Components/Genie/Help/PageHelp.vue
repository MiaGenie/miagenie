<script setup>
import {computed, ref, watch} from "vue";
import {usePage} from "@inertiajs/vue3";
import {useI18n} from "vue-i18n";
import QuickHelpModal from "@/Components/Genie/Help/QuickHelpModal.vue";
import WelcomeModal from "@/Components/Genie/Help/WelcomeModal.vue";
import QuestionMarkCircle from "@/Icons/Genie/QuestionMarkCircle.vue";

const {t: $t} = useI18n();

/**
 * The help of the current page, from the shared `genie.page_help` prop (App\Support\PageHelp):
 * a "?" button in the lower-right corner when the page has FAQs, and the page's welcome modal
 * when the user has not seen it yet.
 */
const page = usePage();

const help = computed(() => page.props.genie?.page_help ?? null);
const faqs = computed(() => help.value?.faqs ?? []);

const showQuickHelp = ref(false);
const welcome = ref(null);

/**
 * Modals closed in this visit; the server knows too, but a page's props can predate the close.
 */
const dismissed = new Set();
let dismissedAll = false;

watch(() => help.value?.welcome ?? null, (value) => {
    welcome.value = value && !dismissedAll && !dismissed.has(value.id) ? value : null;
}, {immediate: true});

watch(() => page.component, () => {
    showQuickHelp.value = false;
});

const closeWelcome = (all) => {
    const current = welcome.value;

    if (!current) {
        return;
    }

    dismissed.add(current.id);
    dismissedAll = dismissedAll || all;
    welcome.value = null;

    axios.post(
        route("genie.welcome_modals.dismiss", {workspace: page.props.ziggy.workspace_id, welcomeModal: current.id}),
        {all},
    ).catch(() => {});
};
</script>
<template>
    <div>
        <button
            v-if="faqs.length"
            type="button"
            class="fixed bottom-lg right-lg rtl:right-auto rtl:left-lg z-5 flex h-12 w-12 items-center justify-center rounded-full bg-primary-500 text-white shadow-lg transition-colors hover:bg-primary-700 focus:outline-hidden focus:ring-3 focus:ring-primary-200/50"
            :aria-label="$t('genie.quick_help')"
            v-tooltip="$t('genie.quick_help')"
            @click="showQuickHelp = true"
        >
            <QuestionMarkCircle class="!h-7 !w-7"/>
        </button>

        <QuickHelpModal :show="showQuickHelp" :faqs="faqs" @close="showQuickHelp = false"/>

        <WelcomeModal :welcome="welcome" @close="closeWelcome"/>
    </div>
</template>
