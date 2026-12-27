<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

interface ExpenseItem {
    id: number;
    expense_reference: string;
    expense_category_id: number;
    description: string;
    amount: string;
    currency: string;
    expense_date: string;
    payment_method: string;
    vendor: string | null;
    notes: string | null;
    category?: { id: number; name: string } | null;
}

defineProps<{
    expenses: {
        data: ExpenseItem[];
    };
    categories: Array<{ id: number; name: string }>;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/admin' },
    { title: 'Expenses', href: '/admin/expenses' },
];

const showModal = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    expense_category_id: '' as number | string,
    description: '',
    amount: '',
    currency: 'NGN',
    expense_date: new Date().toISOString().slice(0, 10),
    payment_method: 'bank_transfer',
    vendor: '',
    notes: '',
});

const openCreate = () => {
    editingId.value = null;
    form.clearErrors();
    form.reset();
    form.currency = 'NGN';
    form.expense_date = new Date().toISOString().slice(0, 10);
    form.payment_method = 'bank_transfer';
    showModal.value = true;
};

const openEdit = (e: ExpenseItem) => {
    editingId.value = e.id;
    form.clearErrors();
    form.expense_category_id = e.expense_category_id;
    form.description = e.description;
    form.amount = e.amount;
    form.currency = e.currency;
    form.expense_date = e.expense_date.slice(0, 10);
    form.payment_method = e.payment_method || 'bank_transfer';
    form.vendor = e.vendor ?? '';
    form.notes = e.notes ?? '';
    showModal.value = true;
};

const submit = () => {
    if (editingId.value) {
        form.put(`/admin/expenses/${editingId.value}`, {
            preserveScroll: true,
            onSuccess: () => {
                showModal.value = false;
                editingId.value = null;
            },
        });
    } else {
        form.post('/admin/expenses', {
            onSuccess: () => {
                showModal.value = false;
                form.reset('description', 'amount', 'vendor', 'notes');
            },
        });
    }
};

const deleteTargetId = ref<number | null>(null);
const deleting = ref(false);

const promptDeleteExpense = (id: number) => {
    deleteTargetId.value = id;
};

const confirmDeleteExpense = () => {
    if (deleteTargetId.value === null) {
        return;
    }
    deleting.value = true;
    router.delete(`/admin/expenses/${deleteTargetId.value}`, {
        onFinish: () => {
            deleting.value = false;
            deleteTargetId.value = null;
        },
    });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Expenses" />

        <div class="p-6 space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Operational Expenses</h1>
                    <p class="text-sm text-muted-foreground">Track hosting, software subscriptions, equipment, and operational costs.</p>
                </div>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                    @click="openCreate"
                >
                    <Plus class="h-4 w-4" />
                    Record Expense
                </button>
            </div>

            <div class="rounded-xl border bg-card overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3">Ref / Date</th>
                            <th class="px-4 py-3">Category</th>
                            <th class="px-4 py-3">Description / Vendor</th>
                            <th class="px-4 py-3">Amount</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="e in expenses.data" :key="e.id">
                            <td class="px-4 py-3">
                                <div class="font-mono text-xs font-semibold">{{ e.expense_reference }}</div>
                                <div class="text-xs text-muted-foreground">{{ e.expense_date.slice(0, 10) }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ e.category?.name }}</td>
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ e.description }}</div>
                                <div v-if="e.vendor" class="text-xs text-muted-foreground">{{ e.vendor }}</div>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs">{{ e.currency }} {{ Number(e.amount).toLocaleString() }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        class="inline-flex items-center rounded-md border p-1.5 hover:bg-muted"
                                        title="Edit Expense"
                                        @click="openEdit(e)"
                                    >
                                        <Pencil class="h-3.5 w-3.5" />
                                    </button>
                                    <button
                                        type="button"
                                        class="inline-flex items-center rounded-md border border-rose-500/40 p-1.5 text-rose-600 hover:bg-rose-500/10"
                                        title="Delete Expense"
                                        @click="promptDeleteExpense(e.id)"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!expenses.data.length">
                            <td colspan="5" class="px-4 py-8 text-center text-muted-foreground">No expenses recorded yet.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                <div class="w-full max-w-lg rounded-xl border bg-background p-6 space-y-4 shadow-xl">
                    <h2 class="text-lg font-bold">{{ editingId ? 'Edit Expense' : 'Record Expense' }}</h2>
                    <form class="space-y-4" @submit.prevent="submit">
                        <div>
                            <label class="block text-xs font-medium mb-1">Category *</label>
                            <select v-model="form.expense_category_id" required class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                <option value="">Select category...</option>
                                <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Description *</label>
                            <input v-model="form.description" type="text" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Currency</label>
                                <select v-model="form.currency" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="NGN">NGN</option>
                                    <option value="USD">USD</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Amount *</label>
                                <input v-model="form.amount" type="number" step="0.01" min="0.01" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Date *</label>
                                <input v-model="form.expense_date" type="date" required class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Vendor / Recipient</label>
                                <input v-model="form.vendor" type="text" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Method</label>
                                <select v-model="form.payment_method" class="w-full rounded-md border bg-background px-3 py-2 text-sm">
                                    <option value="bank_transfer">Bank Transfer</option>
                                    <option value="cash">Cash</option>
                                    <option value="card">Card</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Notes</label>
                            <textarea v-model="form.notes" rows="2" class="w-full rounded-md border bg-background px-3 py-2 text-sm" />
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" class="rounded-md border px-4 py-2 text-sm" @click="showModal = false">Cancel</button>
                            <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                                {{ editingId ? 'Save Changes' : 'Save Expense' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <ConfirmDialog
                :open="deleteTargetId !== null"
                title="Delete Expense Record"
                description="Are you sure you want to delete this expense record? This action cannot be undone."
                confirm-label="Delete"
                :processing="deleting"
                @update:open="(val) => { if (!val) deleteTargetId = null; }"
                @confirm="confirmDeleteExpense"
            />
        </div>
    </AppLayout>
</template>
