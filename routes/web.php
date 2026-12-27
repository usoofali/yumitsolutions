<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\CalendarController as AdminCalendarController;
use App\Http\Controllers\Admin\ClientController as AdminClientController;
use App\Http\Controllers\Admin\CommunicationController as AdminCommunicationController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DocumentController as AdminDocumentController;
use App\Http\Controllers\Admin\ExpenseController as AdminExpenseController;
use App\Http\Controllers\Admin\InsightController as AdminInsightController;
use App\Http\Controllers\Admin\InvoiceController as AdminInvoiceController;
use App\Http\Controllers\Admin\LeadController as AdminLeadController;
use App\Http\Controllers\Admin\MaintenanceController as AdminMaintenanceController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\PortfolioController as AdminPortfolioController;
use App\Http\Controllers\Admin\ProjectController as AdminProjectController;
use App\Http\Controllers\Admin\QuotationController as AdminQuotationController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\SaasProductController as AdminSaasProductController;
use App\Http\Controllers\Admin\SaasSubscriptionController as AdminSaasSubscriptionController;
use App\Http\Controllers\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Admin\SupportTicketController as AdminSupportTicketController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\InsightController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\PortfolioController;
use App\Http\Controllers\Public\ProductController;
use App\Http\Controllers\Public\ServiceController;
use App\Http\Controllers\Public\SitemapController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public Corporate Website
Route::get('/', HomeController::class)->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/approach', [PageController::class, 'approach'])->name('approach');

Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
Route::get('/services/{service:slug}', [ServiceController::class, 'show'])->name('services.show');
Route::get('/products', ProductController::class)->name('products');
Route::get('/pricing', [ServiceController::class, 'pricing'])->name('pricing');

Route::get('/portfolio', [PortfolioController::class, 'index'])->name('portfolio.index');
Route::get('/portfolio/{project:slug}', [PortfolioController::class, 'show'])->name('portfolio.show');

Route::get('/insights', [InsightController::class, 'index'])->name('insights.index');
Route::get('/insights/{post:slug}', [InsightController::class, 'show'])->name('insights.show');

Route::get('/contact', [ContactController::class, 'index'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('contact.store');

Route::post('/currency', function (Request $request) {
    $currency = strtoupper($request->string('currency')->toString());
    if (in_array($currency, ['NGN', 'USD'], true)) {
        $request->session()->put('yum_currency', $currency);
    }

    return back();
})->name('currency.switch');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

// Fortify default redirect compatibility
Route::middleware(['auth', 'verified', 'active'])->group(function (): void {
    Route::redirect('/dashboard', '/admin')->name('dashboard');
});

// Private Business Management Portal (/admin)
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'verified', 'active'])
    ->group(function (): void {
        Route::get('/', AdminDashboardController::class)
            ->middleware('permission:dashboard.view')
            ->name('dashboard');

        // Leads & Enquiries
        Route::get('/leads', [AdminLeadController::class, 'index'])
            ->middleware('permission:leads.view')
            ->name('leads.index');
        Route::patch('/leads/{lead}', [AdminLeadController::class, 'update'])
            ->middleware('permission:leads.update')
            ->name('leads.update');
        Route::delete('/leads/{lead}', [AdminLeadController::class, 'destroy'])
            ->middleware('permission:leads.delete')
            ->name('leads.destroy');
        Route::post('/leads/{lead}/convert', [AdminLeadController::class, 'convert'])
            ->middleware('permission:leads.convert')
            ->name('leads.convert');

        // Clients (CRM)
        Route::get('/clients', [AdminClientController::class, 'index'])
            ->middleware('permission:clients.view')
            ->name('clients.index');
        Route::post('/clients', [AdminClientController::class, 'store'])
            ->middleware('permission:clients.create')
            ->name('clients.store');
        Route::get('/clients/{client}', [AdminClientController::class, 'show'])
            ->middleware('permission:clients.view')
            ->name('clients.show');
        Route::put('/clients/{client}', [AdminClientController::class, 'update'])
            ->middleware('permission:clients.update')
            ->name('clients.update');
        Route::delete('/clients/{client}', [AdminClientController::class, 'destroy'])
            ->middleware('permission:clients.delete')
            ->name('clients.destroy');

        // Communications
        Route::post('/clients/{client}/communications', [AdminCommunicationController::class, 'store'])
            ->middleware('permission:clients.update')
            ->name('clients.communications.store');
        Route::delete('/communications/{communication}', [AdminCommunicationController::class, 'destroy'])
            ->middleware('permission:clients.update')
            ->name('communications.destroy');

        // Projects
        Route::get('/projects', [AdminProjectController::class, 'index'])
            ->middleware('permission:projects.view')
            ->name('projects.index');
        Route::post('/projects', [AdminProjectController::class, 'store'])
            ->middleware('permission:projects.create')
            ->name('projects.store');
        Route::get('/projects/{project}', [AdminProjectController::class, 'show'])
            ->middleware('permission:projects.view')
            ->name('projects.show');
        Route::put('/projects/{project}', [AdminProjectController::class, 'update'])
            ->middleware('permission:projects.update')
            ->name('projects.update');
        Route::delete('/projects/{project}', [AdminProjectController::class, 'destroy'])
            ->middleware('permission:projects.delete')
            ->name('projects.destroy');
        Route::post('/projects/{project}/milestones', [AdminProjectController::class, 'storeMilestone'])
            ->middleware('permission:projects.update')
            ->name('projects.milestones.store');
        Route::patch('/projects/{project}/milestones/{milestone}', [AdminProjectController::class, 'updateMilestone'])
            ->middleware('permission:projects.update')
            ->name('projects.milestones.update');
        Route::post('/projects/{project}/tasks', [AdminProjectController::class, 'storeTask'])
            ->middleware('permission:projects.update')
            ->name('projects.tasks.store');
        Route::patch('/projects/{project}/tasks/{task}', [AdminProjectController::class, 'updateTask'])
            ->middleware('permission:projects.update')
            ->name('projects.tasks.update');

        // Documents
        Route::post('/documents', [AdminDocumentController::class, 'store'])
            ->middleware('permission:clients.update')
            ->name('documents.store');
        Route::get('/documents/{document}/download', [AdminDocumentController::class, 'download'])
            ->middleware('permission:clients.view')
            ->name('documents.download');
        Route::delete('/documents/{document}', [AdminDocumentController::class, 'destroy'])
            ->middleware('permission:clients.update')
            ->name('documents.destroy');

        // Quotations
        Route::get('/quotations', [AdminQuotationController::class, 'index'])
            ->middleware('permission:quotations.view')
            ->name('quotations.index');
        Route::post('/quotations', [AdminQuotationController::class, 'store'])
            ->middleware('permission:quotations.create')
            ->name('quotations.store');
        Route::get('/quotations/{quotation}', [AdminQuotationController::class, 'show'])
            ->middleware('permission:quotations.view')
            ->name('quotations.show');
        Route::put('/quotations/{quotation}', [AdminQuotationController::class, 'update'])
            ->middleware('permission:quotations.update')
            ->name('quotations.update');
        Route::delete('/quotations/{quotation}', [AdminQuotationController::class, 'destroy'])
            ->middleware('permission:quotations.delete')
            ->name('quotations.destroy');
        Route::patch('/quotations/{quotation}/status', [AdminQuotationController::class, 'updateStatus'])
            ->middleware('permission:quotations.update')
            ->name('quotations.status');
        Route::post('/quotations/{quotation}/convert', [AdminQuotationController::class, 'convertToInvoice'])
            ->middleware('permission:invoices.create')
            ->name('quotations.convert');
        Route::get('/quotations/{quotation}/pdf', [AdminQuotationController::class, 'pdf'])
            ->middleware('permission:quotations.view')
            ->name('quotations.pdf');

        // Invoices
        Route::get('/invoices', [AdminInvoiceController::class, 'index'])
            ->middleware('permission:invoices.view')
            ->name('invoices.index');
        Route::post('/invoices', [AdminInvoiceController::class, 'store'])
            ->middleware('permission:invoices.create')
            ->name('invoices.store');
        Route::get('/invoices/{invoice}', [AdminInvoiceController::class, 'show'])
            ->middleware('permission:invoices.view')
            ->name('invoices.show');
        Route::put('/invoices/{invoice}', [AdminInvoiceController::class, 'update'])
            ->middleware('permission:invoices.update')
            ->name('invoices.update');
        Route::delete('/invoices/{invoice}', [AdminInvoiceController::class, 'destroy'])
            ->middleware('permission:invoices.cancel')
            ->name('invoices.destroy');
        Route::post('/invoices/{invoice}/issue', [AdminInvoiceController::class, 'issue'])
            ->middleware('permission:invoices.update')
            ->name('invoices.issue');
        Route::post('/invoices/{invoice}/cancel', [AdminInvoiceController::class, 'cancel'])
            ->middleware('permission:invoices.cancel')
            ->name('invoices.cancel');
        Route::get('/invoices/{invoice}/pdf', [AdminInvoiceController::class, 'pdf'])
            ->middleware('permission:invoices.view')
            ->name('invoices.pdf');
        Route::post('/invoices/{invoice}/send-email', [AdminInvoiceController::class, 'sendEmail'])
            ->middleware('permission:invoices.update')
            ->name('invoices.send-email');
        Route::post('/invoices/{invoice}/send-reminder', [AdminInvoiceController::class, 'sendReminder'])
            ->middleware('permission:invoices.update')
            ->name('invoices.send-reminder');

        // Payments
        Route::get('/payments', [AdminPaymentController::class, 'index'])
            ->middleware('permission:payments.view')
            ->name('payments.index');
        Route::post('/payments', [AdminPaymentController::class, 'store'])
            ->middleware('permission:payments.create')
            ->name('payments.store');
        Route::put('/payments/{payment}', [AdminPaymentController::class, 'update'])
            ->middleware('permission:payments.create')
            ->name('payments.update');
        Route::delete('/payments/{payment}', [AdminPaymentController::class, 'destroy'])
            ->middleware('permission:payments.delete')
            ->name('payments.destroy');
        Route::get('/payments/{payment}/receipt', [AdminPaymentController::class, 'receipt'])
            ->middleware('permission:payments.view')
            ->name('payments.receipt');

        // Expenses
        Route::get('/expenses', [AdminExpenseController::class, 'index'])
            ->middleware('permission:expenses.view')
            ->name('expenses.index');
        Route::post('/expenses', [AdminExpenseController::class, 'store'])
            ->middleware('permission:expenses.create')
            ->name('expenses.store');
        Route::put('/expenses/{expense}', [AdminExpenseController::class, 'update'])
            ->middleware('permission:expenses.update')
            ->name('expenses.update');
        Route::delete('/expenses/{expense}', [AdminExpenseController::class, 'destroy'])
            ->middleware('permission:expenses.delete')
            ->name('expenses.destroy');

        // Financial Reports
        Route::get('/reports', [AdminReportController::class, 'index'])
            ->middleware('permission:reports.view')
            ->name('reports.index');
        Route::get('/reports/pdf', [AdminReportController::class, 'exportPdf'])
            ->middleware('permission:reports.export')
            ->name('reports.pdf');
        Route::get('/reports/csv', [AdminReportController::class, 'exportCsv'])
            ->middleware('permission:reports.export')
            ->name('reports.csv');

        // Maintenance Contracts
        Route::get('/maintenance', [AdminMaintenanceController::class, 'index'])
            ->middleware('permission:maintenance.view')
            ->name('maintenance.index');
        Route::post('/maintenance', [AdminMaintenanceController::class, 'store'])
            ->middleware('permission:maintenance.create')
            ->name('maintenance.store');
        Route::get('/maintenance/{maintenance}', [AdminMaintenanceController::class, 'show'])
            ->middleware('permission:maintenance.view')
            ->name('maintenance.show');
        Route::put('/maintenance/{maintenance}', [AdminMaintenanceController::class, 'update'])
            ->middleware('permission:maintenance.update')
            ->name('maintenance.update');
        Route::delete('/maintenance/{maintenance}', [AdminMaintenanceController::class, 'destroy'])
            ->middleware('permission:maintenance.delete')
            ->name('maintenance.destroy');
        Route::post('/maintenance/{maintenance}/generate-invoice', [AdminMaintenanceController::class, 'generateInvoice'])
            ->middleware('permission:invoices.create')
            ->name('maintenance.generate-invoice');
        Route::post('/maintenance/{maintenance}/send-renewal-notice', [AdminMaintenanceController::class, 'sendRenewalNotice'])
            ->middleware('permission:maintenance.update')
            ->name('maintenance.send-renewal-notice');

        // SaaS Products & Subscriptions
        Route::get('/saas-products', [AdminSaasProductController::class, 'index'])
            ->middleware('permission:saas.view')
            ->name('saas-products.index');
        Route::post('/saas-products', [AdminSaasProductController::class, 'store'])
            ->middleware('permission:saas.create')
            ->name('saas-products.store');
        Route::put('/saas-products/{saasProduct}', [AdminSaasProductController::class, 'update'])
            ->middleware('permission:saas.update')
            ->name('saas-products.update');
        Route::delete('/saas-products/{saasProduct}', [AdminSaasProductController::class, 'destroy'])
            ->middleware('permission:saas.delete')
            ->name('saas-products.destroy');

        Route::get('/saas-subscriptions', [AdminSaasSubscriptionController::class, 'index'])
            ->middleware('permission:saas.view')
            ->name('saas-subscriptions.index');
        Route::post('/saas-subscriptions', [AdminSaasSubscriptionController::class, 'store'])
            ->middleware('permission:saas.create')
            ->name('saas-subscriptions.store');
        Route::get('/saas-subscriptions/{saasSubscription}', [AdminSaasSubscriptionController::class, 'show'])
            ->middleware('permission:saas.view')
            ->name('saas-subscriptions.show');
        Route::put('/saas-subscriptions/{saasSubscription}', [AdminSaasSubscriptionController::class, 'update'])
            ->middleware('permission:saas.update')
            ->name('saas-subscriptions.update');
        Route::delete('/saas-subscriptions/{saasSubscription}', [AdminSaasSubscriptionController::class, 'destroy'])
            ->middleware('permission:saas.delete')
            ->name('saas-subscriptions.destroy');
        Route::post('/saas-subscriptions/{saasSubscription}/onboarding-quotation', [AdminSaasSubscriptionController::class, 'onboardingQuotation'])
            ->middleware('permission:quotations.create')
            ->name('saas-subscriptions.onboarding-quotation');
        Route::post('/saas-subscriptions/{saasSubscription}/onboarding-invoice', [AdminSaasSubscriptionController::class, 'onboardingInvoice'])
            ->middleware('permission:invoices.create')
            ->name('saas-subscriptions.onboarding-invoice');
        Route::post('/saas-subscriptions/{saasSubscription}/renewal-invoice', [AdminSaasSubscriptionController::class, 'renewalInvoice'])
            ->middleware('permission:invoices.create')
            ->name('saas-subscriptions.renewal-invoice');
        Route::post('/saas-subscriptions/{saasSubscription}/send-renewal-notice', [AdminSaasSubscriptionController::class, 'sendRenewalNotice'])
            ->middleware('permission:saas.update')
            ->name('saas-subscriptions.send-renewal-notice');
        Route::post('/saas-subscriptions/{saasSubscription}/advance-period', [AdminSaasSubscriptionController::class, 'advancePeriod'])
            ->middleware('permission:saas.update')
            ->name('saas-subscriptions.advance-period');

        // Support Tickets
        Route::get('/tickets', [AdminSupportTicketController::class, 'index'])
            ->middleware('permission:tickets.view')
            ->name('tickets.index');
        Route::post('/tickets', [AdminSupportTicketController::class, 'store'])
            ->middleware('permission:tickets.create')
            ->name('tickets.store');
        Route::get('/tickets/{ticket}', [AdminSupportTicketController::class, 'show'])
            ->middleware('permission:tickets.view')
            ->name('tickets.show');
        Route::patch('/tickets/{ticket}', [AdminSupportTicketController::class, 'update'])
            ->middleware('permission:tickets.update')
            ->name('tickets.update');
        Route::delete('/tickets/{ticket}', [AdminSupportTicketController::class, 'destroy'])
            ->middleware('permission:tickets.delete')
            ->name('tickets.destroy');
        Route::post('/tickets/{ticket}/activities', [AdminSupportTicketController::class, 'storeActivity'])
            ->middleware('permission:tickets.update')
            ->name('tickets.activities.store');

        // Business Calendar
        Route::get('/calendar', AdminCalendarController::class)
            ->middleware('permission:dashboard.view')
            ->name('calendar.index');

        // Service Catalog
        Route::get('/services', [AdminServiceController::class, 'index'])
            ->middleware('permission:services.view')
            ->name('services.index');
        Route::post('/services', [AdminServiceController::class, 'store'])
            ->middleware('permission:services.create')
            ->name('services.store');
        Route::put('/services/{service}', [AdminServiceController::class, 'update'])
            ->middleware('permission:services.update')
            ->name('services.update');
        Route::delete('/services/{service}', [AdminServiceController::class, 'destroy'])
            ->middleware('permission:services.delete')
            ->name('services.destroy');

        // Portfolio Management
        Route::get('/portfolio', [AdminPortfolioController::class, 'index'])
            ->middleware('permission:cms.view')
            ->name('portfolio.index');
        Route::post('/portfolio', [AdminPortfolioController::class, 'store'])
            ->middleware('permission:cms.create')
            ->name('portfolio.store');
        Route::put('/portfolio/{portfolio}', [AdminPortfolioController::class, 'update'])
            ->middleware('permission:cms.update')
            ->name('portfolio.update');
        Route::delete('/portfolio/{portfolio}', [AdminPortfolioController::class, 'destroy'])
            ->middleware('permission:cms.delete')
            ->name('portfolio.destroy');

        // Insights / Blog Management
        Route::get('/insights', [AdminInsightController::class, 'index'])
            ->middleware('permission:cms.view')
            ->name('insights.index');
        Route::post('/insights', [AdminInsightController::class, 'store'])
            ->middleware('permission:cms.create')
            ->name('insights.store');
        Route::put('/insights/{insight}', [AdminInsightController::class, 'update'])
            ->middleware('permission:cms.update')
            ->name('insights.update');
        Route::delete('/insights/{insight}', [AdminInsightController::class, 'destroy'])
            ->middleware('permission:cms.delete')
            ->name('insights.destroy');

        // Users & Roles
        Route::get('/users', [AdminUserController::class, 'index'])
            ->middleware('permission:users.view')
            ->name('users.index');
        Route::post('/users', [AdminUserController::class, 'store'])
            ->middleware('permission:users.create')
            ->name('users.store');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])
            ->middleware('permission:users.update')
            ->name('users.update');

        // Company Settings
        Route::get('/settings', [AdminSettingsController::class, 'index'])
            ->middleware('permission:settings.view')
            ->name('settings.index');
        Route::post('/settings', [AdminSettingsController::class, 'update'])
            ->middleware('permission:settings.update')
            ->name('settings.update');
        Route::post('/settings/bank-accounts', [AdminSettingsController::class, 'storeBankAccount'])
            ->middleware('permission:settings.update')
            ->name('settings.bank-accounts.store');
        Route::put('/settings/bank-accounts/{bankAccount}', [AdminSettingsController::class, 'updateBankAccount'])
            ->middleware('permission:settings.update')
            ->name('settings.bank-accounts.update');
        Route::delete('/settings/bank-accounts/{bankAccount}', [AdminSettingsController::class, 'destroyBankAccount'])
            ->middleware('permission:settings.update')
            ->name('settings.bank-accounts.destroy');
        Route::get('/settings/letterhead', [AdminSettingsController::class, 'letterheadPdf'])
            ->middleware('permission:settings.view')
            ->name('settings.letterhead');

        // Activity & Audit Logs
        Route::get('/audit-logs', ActivityLogController::class)
            ->middleware('permission:audit.view')
            ->name('audit.index');
    });

require __DIR__.'/settings.php';
