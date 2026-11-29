<script setup>
import { ref } from 'vue'
import { Plus, HelpCircle } from 'lucide-vue-next'
import FaqDatatable from './FaqDatatable.vue'

const datatableRef = ref(null)
</script>

<template>
    <div class="space-y-5">

        <!-- Header -->
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h1 class="flex items-center gap-2 text-xl font-bold tracking-tight text-slate-800 lg:text-2xl">
                    سوالات متداول
                </h1>
                <p class="mt-1 text-sm text-slate-400">
                    مدیریت سوالات متداول نمایش داده‌شده در سایت
                </p>
            </div>

            <button
                type="button"
                class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-teal-600 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700"
                @click="datatableRef?.openNew()"
            >
                <Plus :size="17" />
                سوال جدید
            </button>
        </div>

        <!-- Datatable -->
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-800">فهرست سوالات</h2>
            </div>

            <div class="p-1">
                <FaqDatatable ref="datatableRef" />
            </div>
        </div>

    </div>
</template>