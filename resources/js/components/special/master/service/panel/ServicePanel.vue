<script setup>
import { ref, computed } from 'vue'

import ServiceSeoTab from './ServiceSeoTab.vue'
import ServiceInfoTab from './ServiceInfoTab.vue'
import ServiceImagesTab from './ServiceImagesTab.vue'
import ServiceSmsTab from './ServiceSmsTab.vue'

const props = defineProps({
    serviceId: {
        type: [Number, String],
        default: null,
    },

    readOnly: {
        type: Boolean,
        default: false,
    },

    jsPanelVariableName: {
        type: String,
        required: true,
    },

    onSaved: {
        type: Function,
        default: null,
    },
})

const emit = defineEmits(['saved', 'close'])

const activeTab = ref('info')
const currentServiceId = ref(props.serviceId)
const serviceTitle = ref('')

// اگر تغییری ذخیره شده باشد، بعد از بسته شدن پنل لیست رفرش می‌شود
const hasChanges = ref(false)

const isEdit = computed(() => !!currentServiceId.value)

const tabs = [
    { key: 'info', title: 'اطلاعات خدمت' },
    { key: 'images', title: 'تصاویر' },
    { key: 'seo', title: 'سئو' },
    { key: 'sms', title: 'اطلاع‌رسانی پیامکی' },
]

function isTabDisabled(key)
{
    return !currentServiceId.value && key !== 'info'
}

// بعد از لود اولیه: فقط عنوان هدر پر می‌شود
function onServiceLoaded(data)
{
    serviceTitle.value = data.title
}

// بعد از ذخیره اطلاعات: شناسه برای تب‌های دیگر ست می‌شود
function onServiceSaved(data)
{
    currentServiceId.value = data.id
    serviceTitle.value = data.title
    hasChanges.value = true
    props.onSaved?.()
}

function closePanel()
{
    if (hasChanges.value)
    {
        props.onSaved?.()
        emit('saved')
    }

    window[props.jsPanelVariableName]?.close()

    emit('close')
}
</script>

<template>
    <div
        class="flex h-full flex-col bg-slate-50"
        dir="rtl"
    >
        <!-- Header -->
        <div class="border-b border-slate-200 bg-white px-6 py-4">
            <div class="flex min-w-0 items-center gap-3">
                <h2 class="shrink-0 text-lg font-bold text-slate-800">
                    {{
                        readOnly
                            ? 'مشاهده خدمت'
                            : isEdit
                                ? 'ویرایش خدمت'
                                : 'خدمت جدید'
                    }}
                </h2>

                <template v-if="serviceTitle">
                    <span class="text-slate-300">|</span>
                    <p class="truncate text-sm font-medium text-slate-500">
                        {{ serviceTitle }}
                    </p>
                </template>
            </div>
        </div>

        <!-- Tabs -->
        <div class="border-b border-slate-200 bg-white px-6">
            <div class="flex gap-6">
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    type="button"
                    class="relative py-4 text-sm font-medium transition"
                    :class="
                        activeTab === tab.key
                            ? 'text-teal-600'
                            : 'text-slate-400 hover:text-slate-700'
                    "
                    :disabled="isTabDisabled(tab.key)"
                    @click="activeTab = tab.key"
                >
                    {{ tab.title }}

                    <span
                        v-if="activeTab === tab.key"
                        class="absolute inset-x-0 bottom-0 h-0.5 rounded-full bg-teal-500"
                    ></span>
                </button>
            </div>
        </div>

        <!-- Content -->
        <div class="flex-1 overflow-auto px-4 pt-4">
            <ServiceInfoTab
                v-if="activeTab === 'info'"
                :service-id="currentServiceId"
                :read-only="readOnly"
                @saved="onServiceSaved"
                @loaded="onServiceLoaded"
                @close="closePanel"
            />

            <ServiceImagesTab
                v-else-if="activeTab === 'images'"
                :service-id="currentServiceId"
                :read-only="readOnly"
                @saved="hasChanges = true"
            />

            <ServiceSeoTab
                v-else-if="activeTab === 'seo'"
                :service-id="currentServiceId"
                :read-only="readOnly"
                @saved="hasChanges = true"
            />
            <ServiceSmsTab
                v-else-if="activeTab === 'sms'"
                :service-id="currentServiceId"
                :read-only="readOnly"
                @saved="hasChanges = true"
                @close="closePanel"
            />
        </div>
    </div>
</template>