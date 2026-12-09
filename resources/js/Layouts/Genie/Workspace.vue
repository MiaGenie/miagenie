<script setup>
import WorkspaceLayout from "@/Layouts/Workspace.vue";
import PageHelp from "@/Components/Genie/Help/PageHelp.vue";

/**
 * The default layout of the app's user pages: the mirrored workspace layout, left as Mixpost
 * ships it, plus the page help (quick help button and welcome modal).
 */
</script>
<template>
    <WorkspaceLayout>
        <slot/>

        <PageHelp/>
    </WorkspaceLayout>
</template>
