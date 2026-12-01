<script setup>
import X from "@/Icons/X.vue";

/**
 * Removes an item; it shows while its item (the nearest `group`) is hovered or it has focus.
 */
</script>
<template>
    <button
        type="button"
        class="shrink-0 text-gray-300 opacity-0 transition-opacity hover:text-red-600 focus:opacity-100 group-hover:opacity-100"
    >
        <X class="!h-4 !w-4"/>
    </button>
</template>
