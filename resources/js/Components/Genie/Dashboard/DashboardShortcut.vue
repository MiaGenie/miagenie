<script setup>
import {computed} from "vue";
import {Link} from "@inertiajs/vue3";

const props = defineProps({
    title: {
        type: String,
        required: true,
    },
    text: {
        type: String,
        default: '',
    },
    href: {
        type: String,
        required: true,
    },
    tone: {
        type: String,
        default: 'orange',
    },
});

const tones = {
    orange: 'border-orange-100 bg-orange-50 text-orange-600',
    pink: 'border-pink-100 bg-pink-50 text-pink-600',
    green: 'border-green-100 bg-green-50 text-green-600',
};

const iconClasses = computed(() => tones[props.tone] ?? tones.orange);
</script>
<template>
    <Link
        :href="href"
        class="block rounded-xl border border-gray-100 bg-white p-lg shadow-sm transition-colors duration-200 hover:border-gray-200"
    >
        <div :class="iconClasses" class="flex h-14 w-14 items-center justify-center rounded-xl border">
            <slot name="icon"/>
        </div>

        <div class="mt-md text-lg font-medium text-gray-900">{{ title }}</div>
        <div v-if="text" class="mt-1 text-gray-500">{{ text }}</div>
    </Link>
</template>
