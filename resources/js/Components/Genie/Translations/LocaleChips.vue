<script setup>
import Badge from "@/Components/DataDisplay/Badge.vue";

/**
 * Which configured locales a record is written in, for admin lists.
 */
defineProps({
    locales: {
        type: Array,
        required: true,
    },
    written: {
        type: Array,
        default: () => [],
    },
});
</script>
<template>
    <div class="flex flex-wrap gap-xs">
        <Badge
            v-for="locale in locales"
            :key="locale.long"
            :variant="written.includes(locale.long) ? 'success' : 'neutral'"
            v-tooltip="`${locale.english} (${locale.long})`"
            :class="{ 'opacity-50': !written.includes(locale.long) }"
            class="text-xs uppercase"
        >
            {{ locale.short }}
        </Badge>
    </div>
</template>
