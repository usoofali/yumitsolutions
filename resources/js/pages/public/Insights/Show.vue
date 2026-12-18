<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { BlogPostItem } from '@/types';

defineProps<{
    post: BlogPostItem;
    relatedPosts: BlogPostItem[];
}>();
</script>

<template>
    <PublicLayout
        :title="post.meta_title || post.title"
        :description="post.meta_description || post.excerpt || undefined"
    >
        <article class="py-16 bg-white">
            <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                <Link
                    href="/insights"
                    class="inline-flex items-center gap-1.5 text-xs font-medium text-emerald-700 hover:underline mb-6"
                >
                    <ArrowLeft class="h-3.5 w-3.5" />
                    Back to Insights
                </Link>

                <div class="text-xs font-semibold uppercase tracking-wider text-emerald-700">
                    {{ post.category }}
                </div>
                <h1 class="mt-2 text-3xl sm:text-4xl font-bold tracking-tight text-slate-900">
                    {{ post.title }}
                </h1>
                <div class="mt-4 flex items-center gap-4 text-xs text-slate-500 pb-8 border-b border-slate-200">
                    <span>By {{ post.author?.name ?? 'YUM IT Solutions' }}</span>
                    <span v-if="post.published_at">&bull; {{ new Date(post.published_at).toLocaleDateString() }}</span>
                </div>

                <div class="mt-8 text-slate-700 leading-relaxed whitespace-pre-line text-base">
                    {{ post.content }}
                </div>

                <div v-if="post.tags?.length" class="mt-10 pt-6 border-t border-slate-200 flex flex-wrap gap-2">
                    <span
                        v-for="tag in post.tags"
                        :key="tag"
                        class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700"
                    >
                        #{{ tag }}
                    </span>
                </div>
            </div>
        </article>

        <section v-if="relatedPosts.length" class="py-12 bg-slate-50 border-t border-slate-200">
            <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
                <h2 class="text-xl font-bold text-slate-900 mb-6">Related Insights</h2>
                <div class="grid md:grid-cols-3 gap-6">
                    <Link
                        v-for="rel in relatedPosts"
                        :key="rel.id"
                        :href="`/insights/${rel.slug}`"
                        class="rounded-xl border border-slate-200 bg-white p-5 hover:shadow-sm"
                    >
                        <div class="text-xs font-semibold text-emerald-700">{{ rel.category }}</div>
                        <div class="mt-1 font-semibold text-sm text-slate-900">{{ rel.title }}</div>
                    </Link>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
