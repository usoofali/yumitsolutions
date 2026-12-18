<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { CheckCircle2, Mail, MapPin, MessageCircle, Phone, Send } from '@lucide/vue';
import { computed } from 'vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { CompanyProfile } from '@/types';

const props = defineProps<{
    services: Array<{ id: number; name: string; slug: string }>;
    preselectedServiceId: number | null;
    preselectedType: string;
}>();

const page = usePage();
const company = computed(() => page.props.company as CompanyProfile | undefined);
const flashSuccess = computed(() => (page.props.flash as { success?: string } | undefined)?.success);

const form = useForm({
    name: '',
    email: '',
    phone: '',
    whatsapp_number: '',
    organization: '',
    service_id: props.preselectedServiceId ?? '',
    enquiry_type: ['contact', 'service', 'consultation', 'quotation'].includes(props.preselectedType)
        ? props.preselectedType
        : 'contact',
    description: '',
    website_hp: '',
});

const whatsappHref = computed(() => {
    const digits = (company.value?.whatsapp_number ?? '').replace(/\D+/g, '');
    return `https://wa.me/${digits}`;
});

const submit = () => {
    form.post('/contact', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('name', 'email', 'phone', 'whatsapp_number', 'organization', 'description', 'website_hp');
        },
    });
};
</script>

<template>
    <PublicLayout
        title="Contact & Enquiries"
        description="Contact YUM IT Solutions Ltd for software development, website projects, cybersecurity consulting, or maintenance support."
    >
        <section class="bg-slate-950 text-white py-16">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <p class="text-xs font-semibold uppercase tracking-widest text-emerald-400 mb-3">
                    Get in Touch
                </p>
                <h1 class="text-4xl font-bold tracking-tight">
                    Start a Conversation With Our Team
                </h1>
                <p class="mt-4 text-slate-300 max-w-2xl">
                    Submit a general enquiry, request a technical consultation, or ask for a project quotation. Every submission is logged directly for prompt follow-up.
                </p>
            </div>
        </section>

        <section class="py-16 bg-slate-50">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-10">
                <!-- Contact Info -->
                <div class="lg:col-span-4 space-y-6">
                    <div class="rounded-xl border border-slate-200 bg-white p-6 space-y-5">
                        <h2 class="text-lg font-bold text-slate-900">Direct Contact</h2>
                        <div class="flex items-start gap-3 text-sm text-slate-600">
                            <MapPin class="h-5 w-5 text-emerald-600 shrink-0 mt-0.5" />
                            <div>
                                <div class="font-semibold text-slate-900">Office Location</div>
                                <div>{{ company?.address }}</div>
                            </div>
                        </div>
                        <div class="flex items-start gap-3 text-sm text-slate-600">
                            <Phone class="h-5 w-5 text-emerald-600 shrink-0 mt-0.5" />
                            <div>
                                <div class="font-semibold text-slate-900">Telephone</div>
                                <a :href="`tel:${company?.phone}`" class="hover:text-emerald-700">
                                    {{ company?.phone }}
                                </a>
                            </div>
                        </div>
                        <div class="flex items-start gap-3 text-sm text-slate-600">
                            <Mail class="h-5 w-5 text-emerald-600 shrink-0 mt-0.5" />
                            <div>
                                <div class="font-semibold text-slate-900">Email</div>
                                <a :href="`mailto:${company?.email}`" class="hover:text-emerald-700">
                                    {{ company?.email }}
                                </a>
                            </div>
                        </div>
                        <a
                            :href="whatsappHref"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 transition-colors"
                        >
                            <MessageCircle class="h-4 w-4" />
                            Chat on WhatsApp
                        </a>
                    </div>
                </div>

                <!-- Enquiry Form -->
                <div class="lg:col-span-8">
                    <div class="rounded-xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs">
                        <div
                            v-if="flashSuccess"
                            class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 p-4 flex items-start gap-3 text-sm text-emerald-800"
                        >
                            <CheckCircle2 class="h-5 w-5 text-emerald-600 shrink-0 mt-0.5" />
                            <span>{{ flashSuccess }}</span>
                        </div>

                        <form class="space-y-5" @submit.prevent="submit">
                            <!-- Honeypot -->
                            <div class="hidden" aria-hidden="true">
                                <input v-model="form.website_hp" type="text" name="website_hp" tabindex="-1" autocomplete="off" />
                            </div>

                            <div class="grid sm:grid-cols-2 gap-5">
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Enquiry Type</label>
                                    <select
                                        v-model="form.enquiry_type"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none"
                                    >
                                        <option value="contact">General Contact</option>
                                        <option value="service">Service Enquiry</option>
                                        <option value="consultation">Project Consultation</option>
                                        <option value="quotation">Quotation Request</option>
                                    </select>
                                    <p v-if="form.errors.enquiry_type" class="mt-1 text-xs text-rose-600">{{ form.errors.enquiry_type }}</p>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Service of Interest (Optional)</label>
                                    <select
                                        v-model="form.service_id"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none"
                                    >
                                        <option value="">Select a service...</option>
                                        <option v-for="svc in services" :key="svc.id" :value="svc.id">
                                            {{ svc.name }}
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <div class="grid sm:grid-cols-2 gap-5">
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Full Name *</label>
                                    <input
                                        v-model="form.name"
                                        type="text"
                                        required
                                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none"
                                        placeholder="Your full name"
                                    />
                                    <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Email Address *</label>
                                    <input
                                        v-model="form.email"
                                        type="email"
                                        required
                                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none"
                                        placeholder="you@company.com"
                                    />
                                    <p v-if="form.errors.email" class="mt-1 text-xs text-rose-600">{{ form.errors.email }}</p>
                                </div>
                            </div>

                            <div class="grid sm:grid-cols-3 gap-5">
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Phone Number</label>
                                    <input
                                        v-model="form.phone"
                                        type="text"
                                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none"
                                        placeholder="+234..."
                                    />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1.5">WhatsApp Number</label>
                                    <input
                                        v-model="form.whatsapp_number"
                                        type="text"
                                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none"
                                        placeholder="+234..."
                                    />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Organization</label>
                                    <input
                                        v-model="form.organization"
                                        type="text"
                                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none"
                                        placeholder="Company / Institution"
                                    />
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Project or Enquiry Details *</label>
                                <textarea
                                    v-model="form.description"
                                    rows="5"
                                    required
                                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none"
                                    placeholder="Describe your business goals, technical requirements, or support needs..."
                                />
                                <p v-if="form.errors.description" class="mt-1 text-xs text-rose-600">{{ form.errors.description }}</p>
                            </div>

                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-6 py-3 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-60 transition-colors"
                            >
                                <Send class="h-4 w-4 text-emerald-400" />
                                {{ form.processing ? 'Submitting...' : 'Submit Enquiry' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
