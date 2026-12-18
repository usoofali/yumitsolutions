<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { ref } from 'vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { BlogPostItem } from '@/types';

const props = defineProps<{
    posts: {
        data: BlogPostItem[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    categories: string[];
    filters: { search: string; category: string };
}>();

const search = ref(props.filters.search);

const applyFilters = (category = props.filters.category) => {
    router.get(
        '/insights',
        {
            ...(search.value ? { search: search.value } : {}),
            ...(category ? { category } : {}),
        },
        { preserveState: true },
    );
};
</script>

<template>
    <PublicLayout
        title="Insights & Resources"
        description="Technology articles, software engineering insights, cybersecurity awareness, and company updates from YUM IT Solutions Ltd."
    >
        <section class="bg-slate-950 text-white py-16">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <p class="text-xs font-semibold uppercase tracking-widest text-emerald-400 mb-3">
                    Insights &amp; Resources
                </p>
                <h1 class="text-4xl font-bold tracking-tight">
                    Engineering, Security &amp; Technology Insights
                </h1>
                <p class="mt-4 text-slate-300 max-w-2xl">
                    Practical guidance on software architecture, cybersecurity, system maintenance, and digital transformation.
                </p>
            </div>
        </section>

        <section class="py-12 bg-slate-50 min-h-[60vh]">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
                    <div class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            class="rounded-full px-4 py-1.5 text-xs font-semibold transition-colors"
                            :class="
                                filters.category === ''
                                    ? 'bg-slate-900 text-white'
                                    : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-100'
                            "
                            @click="applyFilters('')"
                        >
                            All Topics
                        </button>
                        <button
                            v-for="cat in categories"
                            :key="cat"
                            type="button"
                            class="rounded-full px-4 py-1.5 text-xs font-semibold transition-colors"
                            :class="
                                filters.category === cat
                                    ? 'bg-slate-900 text-white'
                                    : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-100'
                            "
                            @click="applyFilters(cat)"
                        >
                            {{ cat }}
                        </button>
                    </div>

                    <form class="relative w-full md:w-72" @submit.prevent="applyFilters()">
                        <Search class="h-4 w-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                        <input
                            v-model="search"
                            type="search"
                            placeholder="Search insights..."
                            class="w-full rounded-lg border border-slate-300 bg-white pl-9 pr-3 py-2 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none"
                        />
                    </form>
                </div>

                <div v-if="posts.data.length" class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <Link
                        v-for="post in posts.data"
                        :key="post.id"
                        :href="`/insights/${post.slug}`"
                        class="rounded-xl border border-slate-200 bg-white p-6 hover:shadow-md transition-shadow flex flex-col justify-between"
                    >
                        <div>
                            <div class="text-xs font-semibold text-emerald-700">{{ post.category }}</div>
                            <h2 class="mt-2 text-lg font-bold text-slate-900">{{ post.title }}</h2>
                            <p class="mt-2 text-sm text-slate-600 line-clamp-3">{{ post.excerpt }}</p>
                        </div>
                        <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                            <span>{{ post.author?.name ?? 'YUM IT Editorial' }}</span>
                            <span>{{ post.published_at ? new Date(post.published_at).toLocaleDateString() : '' }}</span>
                        </div>
                    </Link>
                </div>

                <div v-else class="rounded-xl border border-slate-200 bg-white p-12 text-center text-slate-500">
                    No insights matched your search.
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
