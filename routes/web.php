<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\ClientController as AdminClientController;
use App\Http\Controllers\Admin\CommunicationController as AdminCommunicationController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DocumentController as AdminDocumentController;
use App\Http\Controllers\Admin\InsightController as AdminInsightController;
use App\Http\Controllers\Admin\LeadController as AdminLeadController;
use App\Http\Controllers\Admin\PortfolioController as AdminPortfolioController;
use App\Http\Controllers\Admin\ProjectController as AdminProjectController;
use App\Http\Controllers\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\InsightController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\PortfolioController;
use App\Http\Controllers\Public\ServiceController;
use App\Http\Controllers\Public\SitemapController;
use Illuminate\Support\Facades\Route;

// Public Corporate Website
Route::get('/', HomeController::class)->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/approach', [PageController::class, 'approach'])->name('approach');

Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
Route::get('/services/{service:slug}', [ServiceController::class, 'show'])->name('services.show');

Route::get('/portfolio', [PortfolioController::class, 'index'])->name('portfolio.index');
Route::get('/portfolio/{project:slug}', [PortfolioController::class, 'show'])->name('portfolio.show');

Route::get('/insights', [InsightController::class, 'index'])->name('insights.index');
Route::get('/insights/{post:slug}', [InsightController::class, 'show'])->name('insights.show');

Route::get('/contact', [ContactController::class, 'index'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('contact.store');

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

        // Activity & Audit Logs
        Route::get('/audit-logs', ActivityLogController::class)
            ->middleware('permission:audit.view')
            ->name('audit.index');
    });

require __DIR__.'/settings.php';
