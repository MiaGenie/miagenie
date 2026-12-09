<script setup>
import MenuItem from "@/Components/Sidebar/MenuItem.vue"
import MenuDelimiter from "@/Components/Sidebar/MenuDelimiter.vue"
import MenuGroupHeader from "@/Components/Sidebar/MenuGroupHeader.vue"
import MenuGroupBody from "@/Components/Sidebar/MenuGroupBody.vue"
import VersionIcon from "@/Icons/Genie/Version.vue";
import CogIcon from "@/Icons/Cog.vue";
import DocumentIcon from "@/Icons/Document.vue";
import VectorIcon from "@/Icons/Genie/Vector.vue";
import AIModelIcon from "@/Icons/Genie/AIModel.vue";
import RunIcon from "@/Icons/Genie/Run.vue";
import LogsIcon from "@/Icons/Genie/Logs.vue";
import QuestionMarkCircleIcon from "@/Icons/Genie/QuestionMarkCircle.vue";
import TagIcon from "@/Icons/Tag.vue";
import WelcomeIcon from "@/Icons/ChatBubbleBottomCenterText.vue";
</script>
<template>
    <MenuGroupHeader>
    {{ $t('genie.genie') }}
    </MenuGroupHeader>

    <MenuGroupBody>

        <MenuItem :url="route('genie.admin.model_profiles.index')"
                  :active="$page.component === 'Genie/Admin/ModelProfiles/Index'">
            <template #icon>
                <AIModelIcon/>
            </template>
            {{ $t('genie.model_profiles') }}
        </MenuItem>

        <MenuItem :url="route('genie.admin.vectors.index')"
                  :active="$page.component === 'Genie/Admin/Vectors/Index'">
            <template #icon>
                <VectorIcon/>
            </template>
            {{ $t('genie.vectors') }}
        </MenuItem>

        <MenuItem :url="route('genie.admin.files.index')"
                  :active="$page.component === 'Genie/Admin/Files'">
            <template #icon>
                <DocumentIcon/>
            </template>
            {{ $t('genie.files') }}
        </MenuItem>

        <MenuItem :url="route('genie.admin.versions.index')"
                  :active="$page.component === 'Genie/Admin/Versions/Index'">
            <template #icon>
                <VersionIcon/>
            </template>
            {{ $t('genie.versions') }}
        </MenuItem>

        <MenuItem :url="route('genie.admin.runs.index')"
                  :active="$page.component === 'Genie/Admin/Runs/Index'">
            <template #icon>
                <RunIcon/>
            </template>
            {{ $t('genie.runs') }}
        </MenuItem>

        <MenuItem :url="route('genie.admin.logs.index')"
                  :active="$page.component === 'Genie/Admin/Logs/Index'">
            <template #icon>
                <LogsIcon/>
            </template>
            {{ $t('genie.logs') }}
        </MenuItem>

        <MenuDelimiter/>

        <MenuItem :url="route('genie.admin.faqs.index')"
                  :active="$page.component === 'Genie/Admin/Faqs/Index'">
            <template #icon>
                <QuestionMarkCircleIcon/>
            </template>
            {{ $t('genie.faqs') }}
        </MenuItem>

        <MenuItem :url="route('genie.admin.faq_categories.index')"
                  :active="$page.component === 'Genie/Admin/FaqCategories/Index'">
            <template #icon>
                <TagIcon/>
            </template>
            {{ $t('genie.faq_categories') }}
        </MenuItem>

        <MenuItem :url="route('genie.admin.welcome_modals.index')"
                  :active="$page.component === 'Genie/Admin/WelcomeModals/Index'">
            <template #icon>
                <WelcomeIcon/>
            </template>
            {{ $t('genie.welcome_modals') }}
        </MenuItem>

        <MenuDelimiter/>

        <MenuItem :url="route('genie.admin.configs.form')"
                  :active="$page.component === 'Genie/Admin/Config/Index'">
            <template #icon>
                <CogIcon/>
            </template>
            {{ $t('genie.genie_config') }}
        </MenuItem>

    </MenuGroupBody>
    <MenuDelimiter/>
</template>
