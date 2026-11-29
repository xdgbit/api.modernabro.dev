<script setup>
import { ref, onMounted } from 'vue'

const props = defineProps({
    serviceId: {
        type: [Number, String],
        required: true,
    },

    readOnly: {
        type: Boolean,
        default: false,
    },
})

const emit = defineEmits(['saved'])

const form = ref({
    images: [],
})

const images = ref([])
const saving = ref(false)
const loading = ref(false)
const reordering = ref(false)
const uploadError = ref('')
const showUpload = ref(false)

const dragIndex = ref(null)
const dragOverIndex = ref(null)

const sortByOrder = (list) =>
    [...list].sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0))

const handleUploadError = (message) =>
{
    uploadError.value = message
    $toast.error(message)
}

const loadImages = async () =>
{
    loading.value = true

    try
    {
        const response = await axios.get(
            Routes.service.images.list(props.serviceId)
        )

        const data = response.data.data ?? response.data
        images.value = sortByOrder(data)
    }
    catch (error)
    {
        console.error(error)
        $toast.error('خطا در دریافت تصاویر خدمت.')
    }
    finally
    {
        loading.value = false
    }
}

const uploadImages = async () =>
{
    if (!form.value.images.length)
    {
        return
    }

    saving.value = true

    try
    {
        const formData = new FormData()

        form.value.images.forEach((file) =>
        {
            formData.append('images[]', file)
        })

        await axios.post(
            Routes.service.images.upload(props.serviceId),
            formData,
            {
                headers: {
                    'Content-Type': 'multipart/form-data',
                },
            }
        )

        form.value.images = []
        showUpload.value = false

        await loadImages()
        emit('saved')

        $toast.success('تصاویر با موفقیت آپلود شد.')
    }
    catch (error)
    {
        console.error(error)
        $toast.error(
            error.response?.data?.message ??
            'آپلود تصاویر با خطا مواجه شد.'
        )
    }
    finally
    {
        saving.value = false
    }
}

const deleteImage = async (image) =>
{
    if (!confirm('آیا از حذف این تصویر مطمئن هستید؟'))
    {
        return
    }

    try
    {
        await axios.delete(
            Routes.service.images.delete(props.serviceId, image.id)
        )

        // بعد از حذف، لیست را دوباره می‌گیریم تا اگر تصویر اصلی حذف شده،
        // سرور تصویر اصلی جدید را مشخص کند.
        await loadImages()
        emit('saved')
    }
    catch (error)
    {
        console.error(error)
        $toast.error('حذف تصویر انجام نشد.')
    }
}

const setPrimary = async (image) =>
{
    if (image.is_cover || reordering.value)
    {
        return
    }

    try
    {
        await axios.put(
            Routes.service.images.cover(props.serviceId, image.id)
        )

        images.value = images.value.map((item) => ({
            ...item,
            is_cover: item.id === image.id,
        }))

        emit('saved')
        $toast.success('تصویر اصلی خدمت تغییر کرد.')
    }
    catch (error)
    {
        console.error(error)
        $toast.error('تنظیم تصویر اصلی انجام نشد.')
    }
}

const persistOrder = async (previous) =>
{
    reordering.value = true

    try
    {
        const payload = {
            images: images.value.map((item, index) => ({
                id: item.id,
                sort_order: index,
            })),
        }

        await axios.put(
            Routes.service.images.order(props.serviceId),
            payload
        )

        images.value = images.value.map((item, index) => ({
            ...item,
            sort_order: index,
        }))

        emit('saved')
    }
    catch (error)
    {
        console.error(error)
        images.value = previous
        $toast.error('ذخیره ترتیب تصاویر انجام نشد.')
    }
    finally
    {
        reordering.value = false
    }
}

const moveImage = (fromIndex, toIndex) =>
{
    if (
        reordering.value ||
        fromIndex === toIndex ||
        toIndex < 0 ||
        toIndex >= images.value.length
    )
    {
        return
    }

    const previous = [...images.value]
    const list = [...images.value]
    const [moved] = list.splice(fromIndex, 1)

    list.splice(toIndex, 0, moved)
    images.value = list

    persistOrder(previous)
}

const onDragStart = (index, event) =>
{
    if (props.readOnly || reordering.value)
    {
        event.preventDefault()
        return
    }

    dragIndex.value = index
    event.dataTransfer.effectAllowed = 'move'
}

const onDragOver = (index, event) =>
{
    if (dragIndex.value === null)
    {
        return
    }

    event.preventDefault()
    dragOverIndex.value = index
}

const onDrop = (index) =>
{
    if (dragIndex.value !== null)
    {
        moveImage(dragIndex.value, index)
    }

    resetDrag()
}

const resetDrag = () =>
{
    dragIndex.value = null
    dragOverIndex.value = null
}

onMounted(loadImages)
</script>

<template>
    <div class="space-y-6" dir="rtl">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-slate-800">
                    تصاویر خدمت
                </h3>

                <p
                    v-if="images.length && !readOnly"
                    class="mt-1 text-xs text-slate-400"
                >
                    برای تغییر ترتیب، تصویر را بکشید یا از دکمه‌های قبلی و بعدی استفاده کنید.
                </p>
            </div>

            <button
                v-if="!readOnly"
                type="button"
                class="rounded-lg bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-200"
                @click="showUpload = !showUpload"
            >
                {{ showUpload ? 'بستن آپلود' : 'افزودن تصویر' }}
            </button>
        </div>

        <!-- Upload -->
        <div
            v-if="showUpload && !readOnly"
            class="rounded-xl border border-slate-200 bg-white p-5"
        >
            <AppUploadFile
                v-model="form.images"
                accept="image/jpeg,image/png,image/webp"
                :max-size="2 * 1024 * 1024"
                :max-files="10"
                :error="uploadError"
                multiple
                @error="handleUploadError"
            />

            <button
                type="button"
                class="mt-4 rounded-lg bg-teal-600 px-5 py-2 text-sm font-medium text-white transition hover:bg-teal-700 disabled:cursor-not-allowed disabled:opacity-50"
                :disabled="saving || !form.images.length"
                @click="uploadImages"
            >
                {{ saving ? 'در حال آپلود...' : 'آپلود تصاویر' }}
            </button>
        </div>

        <!-- List -->
        <div
            v-if="!showUpload"
            class="rounded-xl border border-slate-200 bg-white p-5"
        >
            <div
                v-if="loading"
                class="py-10 text-center text-sm text-slate-400"
            >
                در حال دریافت تصاویر...
            </div>

            <div
                v-else-if="images.length"
                class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4"
                :class="{ 'pointer-events-none opacity-70': reordering }"
            >
                <div
                    v-for="(image, index) in images"
                    :key="image.id"
                    :draggable="!readOnly ? 'true' : 'false'"
                    class="overflow-hidden rounded-xl border bg-white transition"
                    :class="[
                        image.is_cover ? 'border-teal-500 ring-1 ring-teal-500' : 'border-slate-200',
                        dragOverIndex === index && dragIndex !== index ? 'ring-2 ring-teal-400' : '',
                        dragIndex === index ? 'opacity-50' : '',
                        !readOnly ? 'cursor-move' : '',
                    ]"
                    @dragstart="onDragStart(index, $event)"
                    @dragover="onDragOver(index, $event)"
                    @drop.prevent="onDrop(index)"
                    @dragend="resetDrag"
                >
                    <div class="relative aspect-square bg-slate-100">
                        <img
                            :src="image.image_src"
                            :alt="image.name || 'تصویر خدمت'"
                            class="h-full w-full object-cover"
                            draggable="false"
                        >

                        <span
                            v-if="image.is_cover"
                            class="absolute right-2 top-2 rounded-md bg-teal-600 px-2 py-0.5 text-xs font-medium text-white"
                        >
                            تصویر اصلی
                        </span>

                        <span
                            class="absolute left-2 top-2 rounded-md bg-black/60 px-2 py-0.5 text-xs font-medium text-white"
                        >
                            {{ index + 1 }}
                        </span>
                    </div>

                    <div
                        v-if="!readOnly"
                        class="space-y-1.5 border-t border-slate-100 p-2"
                    >
                        <button
                            v-if="!image.is_cover"
                            type="button"
                            :disabled="reordering"
                            class="w-full rounded-lg bg-teal-50 px-2.5 py-1.5 text-xs font-medium text-teal-700 transition hover:bg-teal-100 disabled:opacity-50"
                            @click="setPrimary(image)"
                        >
                            انتخاب به عنوان اصلی
                        </button>

                        <div class="grid grid-cols-3 gap-1.5">
                            <button
                                type="button"
                                :disabled="index === 0 || reordering"
                                title="انتقال به قبل"
                                class="rounded-lg bg-slate-100 px-1 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-200 disabled:cursor-not-allowed disabled:opacity-40"
                                @click="moveImage(index, index - 1)"
                            >
                                قبلی
                            </button>

                            <button
                                type="button"
                                title="حذف تصویر"
                                :disabled="reordering"
                                class="rounded-lg bg-red-50 px-1 py-1.5 text-xs font-medium text-red-600 transition hover:bg-red-100 disabled:opacity-50"
                                @click="deleteImage(image)"
                            >
                                حذف
                            </button>

                            <button
                                type="button"
                                title="انتقال به بعد"
                                :disabled="index === images.length - 1 || reordering"
                                class="rounded-lg bg-slate-100 px-1 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-200 disabled:cursor-not-allowed disabled:opacity-40"
                                @click="moveImage(index, index + 1)"
                            >
                                بعدی
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div
                v-else
                class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-10 text-center"
            >
                <div class="text-3xl text-slate-300">🖼</div>

                <p class="mt-3 text-sm font-medium text-slate-500">
                    هنوز تصویری برای این خدمت ثبت نشده است.
                </p>

                <button
                    v-if="!readOnly"
                    type="button"
                    class="mt-4 inline-flex items-center gap-2 rounded-lg bg-teal-600 px-5 py-2 text-sm font-medium text-white transition hover:bg-teal-700"
                    @click="showUpload = true"
                >
                    <span class="text-lg leading-none">+</span>
                    <span>افزودن تصویر</span>
                </button>
            </div>
        </div>
    </div>
</template>