<script setup>
import {ref} from "vue";
import FoldPanel from "@/Components/Genie/Strategy/Blocks/Parts/FoldPanel.vue";

/**
 * FAQs as an accordion: one answer open at a time. Answers are the admin's editor HTML.
 */
defineProps({
    faqs: {
        type: Array,
        required: true,
    },
});

const openId = ref(null);

const toggle = (id) => {
    openId.value = openId.value === id ? null : id;
};
</script>
<template>
    <div class="flex flex-col gap-sm">
        <FoldPanel
            v-for="faq in faqs"
            :key="faq.id"
            :open="openId === faq.id"
            @toggle="toggle(faq.id)"
        >
            <template #header>
                <span class="font-medium text-gray-900">{{ faq.question }}</span>
            </template>

            <div class="help_content" v-html="faq.answer"/>
        </FoldPanel>
    </div>
</template>
