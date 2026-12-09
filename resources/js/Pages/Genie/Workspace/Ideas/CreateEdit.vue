<script setup>
import {Head, router, useForm} from '@inertiajs/vue3';
import {computed, inject, ref, watch} from "vue";
import {useI18n} from "vue-i18n";
import useRouter from "@/Composables/useRouter";
import {cloneDeep, find} from "lodash";
import usePageMode from "@/Composables/usePageMode";
import DangerButton from "@/Components/Button/DangerButton.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import PageHeader from "@/Components/DataDisplay/PageHeader.vue";
import Tab from "@/Components/Navigation/Tab.vue";
import Tabs from "@/Components/Navigation/Tabs.vue";
import Error from "@/Components/Form/Error.vue";
import Input from "@/Components/Form/Input.vue";
import LabelSuffix from "@/Components/Form/LabelSuffix.vue";
import Select from "@/Components/Form/Select.vue";
import Textarea from "@/Components/Form/Textarea.vue";
import VerticalGroup from "@/Components/Layout/VerticalGroup.vue";
import Panel from "@/Components/Surface/Panel.vue";
import Save from "@/Icons/Genie/Save.vue";
import Trash from "@/Icons/Trash.vue";
import X from "@/Icons/X.vue";
import SuccessButton from "@/Components/Button/SuccessButton.vue";
import Check from "@/Icons/Check.vue";
import Badge from "@/Components/DataDisplay/Badge.vue";
import ArrowUturnLeft from "@/Icons/ArrowUturnLeft.vue";
import PureDangerButton from "@/Components/Button/PureDangerButton.vue";
import Plus from "@/Icons/Plus.vue";
import ProviderIcon from "@/Components/Account/ProviderIcon.vue";
import WarningButton from "@/Components/Button/WarningButton.vue";
import Sparkles from "@/Icons/Sparkles.vue";
import ArrowTopRightOnSquare from "@/Icons/ArrowTopRightOnSquare.vue";
import CreatePostModal from "@/Components/Genie/Posts/CreatePostModal.vue";
import Camera from "@/Icons/Camera.vue";
import ChatBubbleBottomCenterText from "@/Icons/ChatBubbleBottomCenterText.vue";
import CheckBadge from "@/Icons/CheckBadge.vue";
import Photo from "@/Icons/Photo.vue";
import QueueList from "@/Icons/QueueList.vue";

const {t: $t} = useI18n()

const props = defineProps({
    mode: {
        required: true,
        type: String,
        default: 'create',
    },
    funnelStages: {
        type: Object,
        required: true
    },
    funnelStage: {
        type: String
    },
    postFormats: {
        type: Object,
        required: true
    },
    postFormatImages: {
        type: Object,
        default: () => ({})
    },
    ideaStatusTypes: {
        type: Object,
        required: true
    },
    contentPillars: {
        type: Array,
        required: true
    },
    publishTargets: {
        type: Object,
        default: () => ({any: [], byFormat: {}, names: {}})
    },
    record: {
        type: Object
    },
})

const workspaceCtx = inject('workspaceCtx');

const {isCreate, isEdit} = usePageMode();
const {onError} = useRouter();
const confirmation = inject('confirmation');

/**
 * The texts every idea carries, in the order their tabs are shown; each has a label and a helper text.
 */
const ideaTexts = ['goal', 'suggested_content', 'production_instructions', 'multimedia_suggestion'];

/**
 * The icon shown before each content tab's title: one per text, and one for the image briefs.
 */
const tabIcons = {
    goal: CheckBadge,
    suggested_content: ChatBubbleBottomCenterText,
    production_instructions: QueueList,
    multimedia_suggestion: Camera,
    images: Photo,
};

/**
 * The content tab that is open.
 */
const activeTab = ref(ideaTexts[0]);

// A null select value would match no option, so a stored null reads as the blank choice.
const nullToBlank = (record) => ({
    ...record,
    post_format: record.post_format ?? '',
    content_pillar: record.content_pillar ?? '',
    funnel_stage: record.funnel_stage ?? '',
    images: Array.isArray(record.images) ? [...record.images] : [],
    publish_to: Array.isArray(record.publish_to) ? [...record.publish_to] : [],
});

const form = useForm(isEdit.value ? nullToBlank(cloneDeep(props.record)) : {
    title: '',
    goal: '',
    suggested_content: '',
    multimedia_suggestion: '',
    production_instructions: '',
    images: [],
    publish_to: [],
    post_format: '',
    content_pillar: '',
    funnel_stage: props.funnelStage ?? '',
    status: '1',
    source: '2'
});

const store = () => {
    form.transform(blankToNull).post(route('genie.ideas.store',
        {
            workspace: workspaceCtx.id
        }), {
        onError: (errors) => {
            onError(errors, store);
        },
    });
}

const update = () => {
    form.transform(blankToNull).put(route('genie.ideas.update', {
        idea: props.record.id,
        workspace: workspaceCtx.id
    }), {
        preserveScroll: true,
        onError: (errors) => {
            onError(errors, update);
        },
    });
}

// An unpicked select is an empty string on the form and a null in the database.
const blankToNull = (data) => ({
    ...data,
    post_format: data.post_format === '' ? null : data.post_format,
    content_pillar: data.content_pillar === '' ? null : data.content_pillar,
    funnel_stage: data.funnel_stage === '' ? null : data.funnel_stage,
});

/**
 * The [min, max] number of images the chosen format carries, or null for a video format. The
 * briefs are kept on the form either way, so switching format and back loses nothing.
 */
const imageRange = computed(() => props.postFormatImages[form.post_format] ?? null);

const canAddImage = computed(() => imageRange.value !== null && form.images.length < imageRange.value[1]);

const addImage = () => {
    if (canAddImage.value) {
        form.images.push('');
    }
}

const removeImage = (index) => {
    form.images.splice(index, 1);
}

/**
 * The content tabs in order: the texts, then the image briefs while the chosen format carries images.
 */
const contentTabs = computed(() => imageRange.value !== null ? [...ideaTexts, 'images'] : ideaTexts);

// A format without images takes the images tab away; if it was open, the first tab opens instead.
watch(contentTabs, (tabs) => {
    if (!tabs.includes(activeTab.value)) {
        activeTab.value = tabs[0];
    }
});

/**
 * Whether a tab holds a field with an error, so the tab can show it while closed.
 */
const tabHasError = (tab) => tab === 'images'
    ? Object.keys(form.errors).some((key) => key === 'images' || key.startsWith('images.'))
    : form.errors[tab] !== undefined;

/**
 * The providers the idea can be published to: those with a connected account that accept the
 * chosen format, or every connected one while no format is picked.
 */
const availableTargets = computed(() => form.post_format === ''
    ? props.publishTargets.any
    : (props.publishTargets.byFormat[form.post_format] ?? []));

const isTargetSelected = (provider) => form.publish_to.includes(provider);

const toggleTarget = (provider) => {
    form.publish_to = isTargetSelected(provider)
        ? form.publish_to.filter(item => item !== provider)
        : [...form.publish_to, provider];
}

const targetName = (provider) => props.publishTargets.names[provider] ?? provider;

// A format change may take a provider off the table; a chosen one that is gone is dropped.
watch(availableTargets, (available) => {
    form.publish_to = form.publish_to.filter(provider => available.includes(provider));
});

const restore = () => {
    confirmation()
        .title($t('genie.are_you_sure'))
        .description($t('genie.confirmation_restore_idea'))
        .btnConfirmName($t('genie.restore'), {})
        .onConfirm((dialog) => {
            dialog.isLoading(true);
            form.status = statusValue('PENDING_REVIEW').value;
            update();
            dialog.close();
        })
        .show();
}

const submit = () => {
    if (isCreate.value) {
        store();
    }

    if (isEdit.value) {
        update();
    }
}

const attemptClose = () => {
    if (!form.isDirty) {
        backToList();
        return;
    }

    confirmation()
        .title($t('genie.are_you_sure'))
        .description($t('genie.unsaved_will_lost'))
        .btnConfirmName($t('genie.discard'))
        .onConfirm(() => {
            backToList();
        })
        .show();
}

const backToList = () => {
    router.get(route(
        'genie.ideas.index',
        {
            workspace: workspaceCtx.id,
            funnel_stage: props.funnelStage > 0 ? props.funnelStage : null,
        }
    ));
}

/**
 * Genie post: create the Mixpost draft and start the run, or open the draft that already exists.
 */
const creatingPost = ref(false);
const showCreatePost = ref(false);

const createPost = ({images}) => {
    creatingPost.value = true;

    router.put(route('genie.posts.generate', {workspace: workspaceCtx.id, idea: props.record.id}), {images}, {
        onFinish: () => {
            creatingPost.value = false;
            showCreatePost.value = false;
        },
    });
}

const viewPost = () => {
    router.get(route('mixpost.posts.edit', {workspace: workspaceCtx.id, post: props.record.post.mixpost_post}));
}

const deleteIdea = () => {
    confirmation()
        .title($t("genie.delete_idea"))
        .description($t("genie.delete_idea_confirm"))
        .destructive()
        .onConfirm((dialog) => {
            dialog.isLoading(true);

            router.delete(
                route(
                    'genie.ideas.delete',
                    {
                        workspace: workspaceCtx.id,
                        idea: props.record.id
                    }
                )
            );
        }).show();
}

const statusValue = (status) => {
    return find(props.ideaStatusTypes, ['name', status]);
}

const formStatus = () => {
    return find(props.ideaStatusTypes, ['value', Number(form.status)]);
}

const statusBadge = () => {
    switch (formStatus().name) {
        case 'APPROVED':
            return 'success';
        case 'PENDING_REVIEW':
            return 'warning';
        case 'TRASH':
            return 'error';
        default:
            return '';
    }
}

const approveIdea = () => {
    confirmation()
        .title($t('genie.approve_idea'))
        .description($t('genie.approve_idea_confirm'))
        .warning()
        .onConfirm((dialog) => {
            dialog.isLoading(true);

            form.status = statusValue('APPROVED').value;

            update();

            dialog.reset();
        })
        .show();
}
</script>
<template>
    <Head :title="mode === 'create' ? $t('genie.create_idea') : $t('genie.edit_idea')"/>

    <div class="w-full max-w-[1200px] mx-auto row-py">

        <PageHeader :title="mode === 'create' ? $t('genie.create_idea') : $t('genie.edit_idea')" />

        <div class="row-px">
            <form method="post" @submit.prevent="submit">
                <Panel>
                    <template #title>{{ $t("general.details") }}</template>

                    <div class="s-container flex mt-lg justify-between mx-auto flex-col sm:flex-row gap-sm sm:gap-md">

                        <VerticalGroup :force-full-width="true" class="sm:flex-1">
                            <template #title>
                                <label for="post_format">{{ $t("genie.post_format") }}</label>
                            </template>

                            <Select
                                v-model="form.post_format"
                                id="post_format"
                                :disabled="isEdit"
                            >
                                <option value="">{{ $t('genie.post_format_any') }}</option>
                                <option v-for="postFormat in postFormats" :key="postFormat.value" :value="postFormat.value">
                                    {{ $t(`genie.post_format_${postFormat.title}`) }}
                                </option>
                            </Select>

                            <template #footer>
                                <Error :message="form.errors.post_format"/>
                            </template>
                        </VerticalGroup>

                        <VerticalGroup :force-full-width="true" class="sm:flex-1">
                            <template #title>
                                <label for="funnel_stage">{{ $t("genie.funnel_stage") }}</label>
                            </template>

                            <Select
                                v-model="form.funnel_stage"
                                id="funnel_stage"
                                :disabled="isEdit"
                            >
                                <option value="">{{ $t('general.all') }}</option>
                                <option v-for="funnelStage in funnelStages" :key="funnelStage.value" :value="funnelStage.value">
                                    {{ $t(`genie.funnel_stage_${funnelStage.title}`) }}
                                </option>
                            </Select>

                            <template #footer>
                                <Error :message="form.errors.funnel_stage"/>
                            </template>
                        </VerticalGroup>

                        <VerticalGroup :force-full-width="true" class="sm:flex-1">
                            <template #title>
                                <label for="content_pillar">{{ $t("genie.content_pillar") }}</label>
                            </template>

                            <Select
                                v-model="form.content_pillar"
                                id="content_pillar"
                                :disabled="isEdit"
                            >
                                <option value="">{{ $t('general.all') }}</option>
                                <option v-for="contentPillar in contentPillars" :key="contentPillar" :value="contentPillar">
                                    {{ contentPillar }}
                                </option>
                            </Select>

                            <template #footer>
                                <Error :message="form.errors.content_pillar"/>
                            </template>
                        </VerticalGroup>

                    </div>

                    <VerticalGroup :force-full-width="true" class="s-container mt-lg mx-auto">
                        <template #title>
                            <label for="title">{{ $t("genie.idea_title") }}
                                <LabelSuffix :danger="true">*</LabelSuffix>
                            </label>
                        </template>

                        <Input v-model="form.title"
                               :error="form.errors.title !== undefined"
                               type="text"
                               id="title"
                               :autofocus="isCreate"
                               required
                        />

                        <template #footer>
                            <Error :message="form.errors.title"/>
                        </template>
                    </VerticalGroup>

                    <div class="s-container mt-lg mx-auto">
                        <div class="relative">
                            <div class="absolute inset-x-0 bottom-0 h-0.5 bg-gray-200" aria-hidden="true"/>

                            <Tabs class="relative justify-between">
                                <Tab
                                    v-for="tab in contentTabs"
                                    :key="tab"
                                    :id="`${tab}_tab`"
                                    :aria-controls="`${tab}_panel`"
                                    :active="activeTab === tab"
                                    @click="activeTab = tab"
                                >
                                    <template #icon>
                                        <component :is="tabIcons[tab]" :class="{'text-red-500': tabHasError(tab)}"/>
                                    </template>
                                    {{ $t(`genie.idea_tab_${tab}`) }}
                                </Tab>
                            </Tabs>
                        </div>

                        <VerticalGroup
                            v-for="text in ideaTexts"
                            v-show="activeTab === text"
                            :key="text"
                            :id="`${text}_panel`"
                            role="tabpanel"
                            :aria-labelledby="`${text}_tab`"
                            :force-full-width="true"
                            class="mt-md"
                        >
                            <template #title>
                                <label :for="text">{{ $t(`genie.idea_${text}`) }}</label>
                            </template>

                            <Textarea v-model="form[text]"
                                      :error="form.errors[text] !== undefined"
                                      :id="text"
                                      class="w-full"
                                      rows="12"
                                      :placeholder="$t(`genie.idea_${text}_desc`)"
                            />

                            <template #footer>
                                <div class="text-sm text-gray-500">{{ $t(`genie.idea_${text}_desc`) }}</div>
                                <Error :message="form.errors[text]"/>
                            </template>
                        </VerticalGroup>

                        <VerticalGroup
                            v-if="imageRange"
                            v-show="activeTab === 'images'"
                            id="images_panel"
                            role="tabpanel"
                            aria-labelledby="images_tab"
                            :force-full-width="true"
                            class="mt-md"
                        >
                            <template #title>
                                <label>{{ $t('genie.idea_images') }}</label>
                            </template>

                            <div class="w-full flex flex-col gap-md">
                                <div
                                    v-for="(image, index) in form.images"
                                    :key="index"
                                >
                                    <div class="flex flex-row items-start gap-xs">
                                        <label :for="`image_${index}`" class="w-8 shrink-0 self-center mr-xs text-right text-xl font-medium text-gray-500">
                                            {{ index + 1 }}
                                        </label>

                                        <div class="grow">
                                            <Textarea v-model="form.images[index]"
                                                      :error="form.errors[`images.${index}`] !== undefined"
                                                      :id="`image_${index}`"
                                                      :aria-label="$t('genie.idea_image', {n: index + 1})"
                                                      class="block w-full"
                                                      rows="6"
                                            />
                                        </div>

                                        <PureDangerButton
                                            @click="removeImage(index)"
                                            v-tooltip="$t('genie.idea_remove_image')"
                                            class="mt-xs"
                                        >
                                            <Trash/>
                                        </PureDangerButton>
                                    </div>

                                    <Error :message="form.errors[`images.${index}`]" class="ml-12"/>
                                </div>

                                <div>
                                    <SecondaryButton
                                        @click="addImage"
                                        type="button"
                                        :disabled="!canAddImage"
                                        size="sm"
                                    >
                                        <template #icon>
                                            <Plus/>
                                        </template>
                                        {{ $t('genie.idea_add_image') }}
                                    </SecondaryButton>
                                </div>
                            </div>

                            <template #footer>
                                <div class="text-sm text-gray-500">{{ $t('genie.idea_images_desc') }}</div>
                                <Error :message="form.errors.images"/>
                            </template>
                        </VerticalGroup>
                    </div>

                    <VerticalGroup :force-full-width="true" class="s-container mt-lg mx-auto">
                        <template #title>
                            <label>{{ $t('genie.idea_publish_to') }}</label>
                        </template>

                        <div v-if="availableTargets.length" class="flex flex-wrap items-center gap-sm">
                            <button
                                v-for="provider in availableTargets"
                                :key="provider"
                                type="button"
                                @click="toggleTarget(provider)"
                                :aria-pressed="isTargetSelected(provider)"
                                class="flex items-center gap-xs rounded-full border-2 px-md py-xs bg-white transition"
                                :class="isTargetSelected(provider) ? 'border-primary-500' : 'border-gray-200 grayscale opacity-60'"
                            >
                                <span class="w-5 h-5 flex items-center justify-center">
                                    <ProviderIcon :provider="provider"/>
                                </span>
                                <span class="text-sm">{{ targetName(provider) }}</span>
                            </button>
                        </div>
                        <div v-else class="text-sm text-gray-500">{{ $t('genie.idea_publish_to_none') }}</div>

                        <template #footer>
                            <div class="text-sm text-gray-500">{{ $t('genie.idea_publish_to_desc') }}</div>
                            <Error :message="form.errors.publish_to"/>
                            <Error v-for="(provider, index) in form.publish_to" :key="provider" :message="form.errors[`publish_to.${index}`]"/>
                        </template>
                    </VerticalGroup>

                    <VerticalGroup :force-full-width="true" class="s-container mt-lg mx-auto">

                        <template #title>
                            <label for="status">{{ $t('general.status') }}
                                <LabelSuffix :danger="true">*</LabelSuffix>
                            </label>
                        </template>

                        <Badge :variant="statusBadge()">
                            {{ $t(`genie.${formStatus().title}`) }}
                        </Badge>

                        <template #footer>
                            <Error :message="form.errors.status"/>
                        </template>

                    </VerticalGroup>

                </Panel>

                <div class="flex flex-row items-center justify-between mt-lg">
                    <div class="flex gap-6">
                        <SuccessButton
                            v-if="isEdit && formStatus().name === 'PENDING_REVIEW'"
                            @click="approveIdea"
                            :isLoading="form.processing"
                            :hidden-text-on-small-screen=true
                        >
                            {{ $t("post.approve") }}
                            <template #icon>
                                <Check/>
                            </template>
                        </SuccessButton>

                        <PrimaryButton
                            v-if="formStatus().name !== 'TRASH'"
                            type="submit"
                            :isLoading="form.processing"
                            :disabled="form.processing"
                            :hidden-text-on-small-screen=true
                        >
                            {{ isCreate ? $t("general.create") : $t("general.update") }}
                            <template #icon>
                                <Save/>
                            </template>
                        </PrimaryButton>

                        <SecondaryButton
                            @click="attemptClose"
                            type="button"
                            :disabled="form.processing"
                            :hidden-text-on-small-screen=true
                        >
                            {{ $t("general.close") }}
                            <template #icon>
                                <X/>
                            </template>
                        </SecondaryButton>

                        <WarningButton
                            v-if="isEdit && formStatus().name === 'APPROVED' && !record.post"
                            type="button"
                            @click="showCreatePost = true"
                            :isLoading="creatingPost"
                            :disabled="creatingPost || form.isDirty"
                            :hidden-text-on-small-screen=true
                        >
                            {{ $t("genie.create_post") }}
                            <template #icon>
                                <Sparkles/>
                            </template>
                        </WarningButton>

                        <SecondaryButton
                            v-if="isEdit && record.post?.mixpost_post"
                            type="button"
                            @click="viewPost"
                            :hidden-text-on-small-screen=true
                        >
                            {{ $t("genie.view_post") }}
                            <template #icon>
                                <ArrowTopRightOnSquare/>
                            </template>
                        </SecondaryButton>

                    </div>
                    <div class="flex gap-6">

                        <SuccessButton
                            v-if="formStatus().name === 'TRASH'"
                            @click="restore"
                            :isLoading="form.processing"
                            :disabled="form.processing"
                            :hidden-text-on-small-screen=true
                        >
                            {{ $t("general.restore") }}
                            <template #icon>
                                <ArrowUturnLeft/>
                            </template>
                        </SuccessButton>

                        <DangerButton
                            v-if="formStatus().name === 'PENDING_REVIEW' || formStatus().name === 'TRASH'"
                            @click="deleteIdea"
                            :disabled="form.processing"
                            :hidden-text-on-small-screen=true
                        >
                            {{ $t("general.delete") }}
                            <template #icon>
                                <Trash/>
                            </template>
                        </DangerButton>

                    </div>
                </div>
            </form>
        </div>
    </div>

    <CreatePostModal
        v-if="isEdit"
        :show="showCreatePost"
        :images-available="imageRange !== null"
        :processing="creatingPost"
        @close="showCreatePost = false"
        @submit="createPost"
    />
</template>
