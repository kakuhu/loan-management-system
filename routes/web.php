<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminPasswordResetController;
use App\Http\Controllers\ApplicantDocumentController;
use App\Http\Controllers\ApplicantDetailsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LegacyPageController;
use App\Http\Controllers\LoanApplicationController;
use App\Http\Controllers\LoanWorkflowController;
use App\Http\Controllers\SiteController;
use App\Http\Middleware\EnsureAdminAuthenticated;
use App\Http\Middleware\EnsureStaffAuthenticated;
use Illuminate\Support\Facades\Route;

Route::get('/', [SiteController::class, 'landing'])->name('landing');
Route::get('/loan-calculator', [SiteController::class, 'loanCalculator'])->name('loan.calculator');

Route::get('/apply', [LoanApplicationController::class, 'create'])->name('loan.apply');
Route::post('/apply', [LoanApplicationController::class, 'store'])->name('loan.store');
Route::get('/loan-documents/collateral-form', [ApplicantDocumentController::class, 'downloadCollateralForm'])
    ->name('loan.collateral-form.download');
Route::get('/applications/{applicant}/documents/{document}', [ApplicantDocumentController::class, 'downloadApplicantDocument'])
    ->name('applicant.document.download');
Route::get('/applications/{applicant}', [ApplicantDetailsController::class, 'show'])
    ->name('application.details');

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/dashboard', [DashboardController::class, 'userDashboard'])->name('user.dashboard');
Route::get('/field-agent/register', fn () => abort(404));

Route::get('/admin/login', [AuthController::class, 'adminLoginForm'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'adminLogin'])->name('admin.login.submit');
Route::get('/admin/mfa', [AuthController::class, 'adminMfaForm'])->name('admin.mfa');
Route::post('/admin/mfa', [AuthController::class, 'verifyAdminMfa'])->name('admin.mfa.verify');
Route::post('/admin/mfa/resend', [AuthController::class, 'resendAdminMfaCode'])->name('admin.mfa.resend');
Route::get('/forgot-password', [AdminPasswordResetController::class, 'requestForm'])
    ->name('password.request');
Route::post('/forgot-password', [AdminPasswordResetController::class, 'sendResetLink'])
    ->name('password.email');
Route::get('/admin/forgot-password', [AdminPasswordResetController::class, 'requestForm'])
    ->name('admin.password.request');
Route::post('/admin/forgot-password', [AdminPasswordResetController::class, 'sendResetLink'])
    ->name('admin.password.email');
Route::get('/admin/reset-password/{token}', [AdminPasswordResetController::class, 'resetForm'])
    ->name('password.reset');
Route::post('/reset-password', [AdminPasswordResetController::class, 'resetPassword'])
    ->name('password.update');
Route::post('/admin/reset-password', [AdminPasswordResetController::class, 'resetPassword'])
    ->name('admin.password.update');
Route::middleware(EnsureAdminAuthenticated::class)->group(function () {
    Route::get('/admin/dashboard', [DashboardController::class, 'adminDashboard'])->name('admin.dashboard');
    Route::get('/admin/users', [AdminController::class, 'users'])->name('admin.users.index');
    Route::get('/admin/users/create', [AdminController::class, 'createUser'])->name('admin.users.create');
    Route::post('/admin/users', [AdminController::class, 'storeUser'])->name('admin.users.store');
    Route::get('/admin/users/{account}/edit', [AdminController::class, 'editUser'])->name('admin.users.edit');
    Route::put('/admin/users/{account}', [AdminController::class, 'updateUser'])->name('admin.users.update');
    Route::get('/admin/recent-applicants', [AdminController::class, 'recentApplicants'])->name('admin.applicants');
    Route::get('/admin/approved-loans', [AdminController::class, 'approvedLoans'])->name('admin.approved_loans');
    Route::get('/admin/monthly-report', [AdminController::class, 'monthlyReport'])->name('admin.monthly_report');
    Route::post('/admin/monthly-report', [AdminController::class, 'monthlyReport'])->name('admin.monthly_report.filter');
    Route::get('/admin/audit-logs', [AdminController::class, 'auditLogs'])->name('admin.audit_logs');
    Route::post('/admin/collateral-form', [AdminController::class, 'updateCollateralForm'])->name('admin.collateral_form.update');
    Route::post('/admin/applications/{applicant}/decision', [LoanWorkflowController::class, 'finalDecision'])->name('admin.application.decision');
    Route::post('/admin/loan-closure-requests/{closureRequest}/decision', [LoanWorkflowController::class, 'decideClosureRequest'])->name('admin.loan_closures.decision');
});

Route::match(['get', 'post'], '/field-agent/login', fn () => redirect()->route('loan.officer.login'))
    ->name('field.agent.login');
Route::middleware(EnsureStaffAuthenticated::class.':loan.officer.login,loan_officer,field_agent')->group(function () {
    Route::get('/field-agent/dashboard', [DashboardController::class, 'fieldAgentDashboard'])->name('field.agent.dashboard');
    Route::get('/field-agent/applications/create', [LoanApplicationController::class, 'createStaffApplication'])->name('field.agent.applications.create');
    Route::post('/field-agent/applications', [LoanApplicationController::class, 'storeStaffApplication'])->name('field.agent.applications.store');
});

Route::get('/loan-officer/login', [AuthController::class, 'loanOfficerLoginForm'])->name('loan.officer.login');
Route::post('/loan-officer/login', [AuthController::class, 'loanOfficerLogin'])->name('loan.officer.login.submit');
Route::middleware(EnsureStaffAuthenticated::class.':loan.officer.login,loan_officer,field_agent')->group(function () {
    Route::get('/loan-officer/dashboard', [DashboardController::class, 'loanOfficerDashboard'])->name('loan.officer.dashboard');
    Route::get('/loan-officer/applications/create', [LoanApplicationController::class, 'createStaffApplication'])->name('loan.officer.applications.create');
    Route::post('/loan-officer/applications', [LoanApplicationController::class, 'storeStaffApplication'])->name('loan.officer.applications.store');
    Route::post('/loan-officer/applications/{applicant}/submit', [LoanWorkflowController::class, 'submitToCredit'])->name('loan.officer.submit');
});

Route::get('/credit-officer/login', [AuthController::class, 'creditOfficerLoginForm'])->name('credit.officer.login');
Route::post('/credit-officer/login', [AuthController::class, 'creditOfficerLogin'])->name('credit.officer.login.submit');
Route::middleware(EnsureStaffAuthenticated::class.':credit.officer.login,credit_officer')->group(function () {
    Route::get('/credit-officer/dashboard', [DashboardController::class, 'creditOfficerDashboard'])->name('credit.officer.dashboard');
    Route::post('/credit-officer/applications/{applicant}/recommend', [LoanWorkflowController::class, 'recommend'])->name('credit.officer.recommend');
    Route::post('/credit-officer/applications/{applicant}/closure-request', [LoanWorkflowController::class, 'requestClosureApproval'])->name('credit.officer.closure.request');
    Route::post('/credit-officer/applications/{applicant}/close', [LoanWorkflowController::class, 'closeLoan'])->name('credit.officer.close');
});

Route::get('/{page}', [LegacyPageController::class, 'show'])
    ->where('page', '(?!login(?:/|$)).*');
