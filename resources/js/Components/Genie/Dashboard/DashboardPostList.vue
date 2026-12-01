<script setup>
import {inject} from "vue";
import {Link} from "@inertiajs/vue3";
import Check from "@/Icons/Check.vue";

defineProps({
    title: {
        type: String,
        required: true,
    },
    items: {
        type: Array,
        required: true,
    },
    empty: {
        type: String,
        required: true,
    },
    /**
     * `urgent` lists posts waiting on the customer, in red with their pending badge.
     */
    tone: {
        type: String,
        default: 'neutral',
    },
});

const workspaceCtx = inject('workspaceCtx');
</script>
<template>
    <section>
        <h2 class="flex items-center gap-sm text-xl font-semibold text-gray-900">
            <slot name="icon"/>
            {{ title }}
        </h2>

        <div class="mt-md flex flex-col gap-sm">
            <Link
                v-for="item in items"
                :key="item.id"
                :href="route('mixpost.posts.edit', {workspace: workspaceCtx.id, post: item.id})"
                :class="tone === 'urgent'
                    ? 'border-red-200 bg-red-50 hover:border-red-300'
                    : 'border-gray-100 bg-white hover:border-gray-200'"
                class="block rounded-lg border p-md transition-colors duration-200"
            >
                <div class="break-words text-gray-900">{{ item.title }}</div>

                <div v-if="tone === 'urgent'" class="mt-xs flex items-center justify-between gap-sm">
                    <span class="text-sm text-red-600">{{ $t('genie.home.awaiting_approval') }}</span>
                    <span class="rounded-md bg-red-600 px-sm py-0.5 text-sm font-medium text-white">
                        {{ $t('genie.home.pending') }}
                    </span>
                </div>

                <div v-else-if="item.date" class="mt-xs text-sm text-gray-500">{{ item.date }}</div>
            </Link>

            <div
                v-if="!items.length"
                class="flex items-center justify-center gap-xs rounded-lg border border-gray-100 bg-white p-lg text-gray-500"
            >
                {{ empty }}
                <Check v-if="tone === 'urgent'" class="!h-4 !w-4"/>
            </div>
        </div>
    </section>
</template>
