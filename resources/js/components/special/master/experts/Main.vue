<script setup>

import {
    onMounted,
    ref,
} from 'vue'

import axios from 'axios'

import ExpertDatatable from './ExpertDatatable.vue'
import ExpertPanel from './ExpertPanel.vue'
import {
    ClipboardCheck,
    Clock3,
    Plus,
} from 'lucide-vue-next'


const expert_datatable_ref =
    ref(null)


const stats = ref({
    total: 0,
    active: 0,
    inactive: 0,
    busy: 0,
    pending: 0,
    assigned: 0,
})


const statsLoading = ref(false)

async function loadStats()
{
    statsLoading.value = true

    try
    {
        const response = await axios.get(Routes.expert.get_data)


        if (response.data.success)
        {
            stats.value = {
                total: response.data.data?.total ?? 0,


                active:
                    response.data.data?.active ??
                    0,

                inactive:
                    response.data.data?.inactive ??
                    0,

                busy:
                    response.data.data?.busy ??
                    0,

                pending:
                    response.data.data?.pending ??
                    0,

                assigned:
                    response.data.data?.assigned ??
                    0,
            }
        }
    } catch (error)
    {
        console.error(
            'خطا در دریافت آمار کارشناسان:',
            error
        )
    } finally
    {
        statsLoading.value = false
    }
}


function open_new_expert()
{
    window.JsPanelV4({
        component: ExpertPanel,
        modal: false,
        reload: true,
        variableName: 'jsPanelVariableNewExpert',
        theme: 'info',
        position: 'center',
        z_index: 10000000,
        preFooterText: 'درحال بارگذاری ...',
        headerTitle: 'کارشناس جدید',
        ajaxData: {},

        props: {
            expertId: null,

            jsPanelVariableName:
                'jsPanelVariableNewExpert',

            onSaved: () =>
            {
                expert_datatable_ref
                .value
                ?.refreshGrid()

                loadStats()
            },
        },

        onclose_function: false,
        just_one_panel: true,
        container: 'window',
    })
}


onMounted(() =>
{
    loadStats()
})

</script>


<template>

    <div class="space-y-5">


        <!-- Header -->

        <div
            class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between"
        >

            <div>

                <h1
                    class="text-xl font-bold tracking-tight text-slate-800 lg:text-2xl"
                >
                    مدیریت کارشناسان
                </h1>

                <p
                    class="mt-1 text-sm text-slate-400"
                >
                    مدیریت کارشناسان، وضعیت فعالیت و درخواست‌های ارجاع‌شده
                </p>

            </div>


            <button
                type="button"
                class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-teal-600 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700"
                @click="open_new_expert"
            >

                <Plus :size="17"/>

                کارشناس جدید

            </button>

        </div>



        <!-- Datatable -->

        <div
            class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
        >

            <div
                class="flex flex-col gap-1 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
            >

                <div>

                    <h2
                        class="text-sm font-bold text-slate-800"
                    >
                        فهرست کارشناسان
                    </h2>

                    <p
                        class="mt-1 text-xs text-slate-400"
                    >
                        مشاهده و مدیریت کارشناسان سیستم
                    </p>

                </div>

            </div>


            <div class="p-1">

                <ExpertDatatable
                    ref="expert_datatable_ref"
                />

            </div>

        </div>

    </div>

</template>
