<script setup>
import {computed} from "vue";
import {Link} from "@inertiajs/vue3";

const props = defineProps({
    label: {
        type: String,
        required: true,
    },
    value: {
        type: [String, Number],
        required: true,
    },
    href: {
        type: String,
        required: true,
    },
    tone: {
        type: String,
        default: 'green',
    },
});

const tones = {
    green: {icon: 'bg-green-50 text-green-600', value: 'text-green-600'},
    violet: {icon: 'bg-violet-50 text-violet-600', value: 'text-violet-600'},
    amber: {icon: 'bg-amber-50 text-amber-600', value: 'text-amber-600'},
    orange: {icon: 'bg-orange-50 text-orange-600', value: 'text-orange-600'},
    red: {icon: 'bg-red-50 text-red-600', value: 'text-red-600'},
    blue: {icon: 'bg-blue-50 text-blue-600', value: 'text-blue-600'},
};

const classes = computed(() => tones[props.tone] ?? tones.green);
</script>
<template>
    <Link
        :href="href"
        class="block rounded-xl border border-gray-100 bg-white p-lg shadow-sm transition-colors duration-200 hover:border-gray-200"
    >
        <div :class="classes.icon" class="flex h-10 w-10 items-center justify-center rounded-lg">
            <slot name="icon"/>
        </div>

        <div class="mt-md text-gray-500">{{ label }}</div>
        <div :class="classes.value" class="mt-1 text-xl font-semibold">{{ value }}</div>
    </Link>
</template>
