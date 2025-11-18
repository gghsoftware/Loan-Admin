<?php

use Illuminate\Support\Facades\Route;

// Controllers
use App\Http\Controllers\LoginController;
use App\Http\Controllers\BorrowerController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\RepaymentController;
use App\Http\Controllers\BankTransactionController;
use App\Http\Controllers\AdminSettingsController;
use App\Http\Controllers\AccessControlController;
use App\Http\Controllers\ChartOfAccountController;
use App\Http\Controllers\ReportController; // <-- add this
use App\Http\Controllers\BankAccountController;
use App\Http\Controllers\DashboardController;


/*
|--------------------------------------------------------------------------
| Public / Auth
|--------------------------------------------------------------------------
*/

Route::get('/', fn () => view('welcome'));

Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.post');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

/*
|--------------------------------------------------------------------------
| App Routes
|--------------------------------------------------------------------------
|
| If you want these to be auth-protected, change 'web' to ['web','auth']
|
*/
use App\Http\Controllers\LoanDocumentController;

Route::middleware(['auth'])->group(function () {

    // List & upload documents for a borrower
    Route::get('/borrowers/{borrower}/documents', [LoanDocumentController::class, 'index'])
        ->name('borrowers.documents.index');

    Route::post('/borrowers/{borrower}/documents', [LoanDocumentController::class, 'store'])
        ->name('borrowers.documents.store');

    // Download a document
    Route::get('/documents/{loanDocument}/download', [LoanDocumentController::class, 'download'])
        ->name('documents.download');

    // Delete a document
    Route::delete('/documents/{loanDocument}', [LoanDocumentController::class, 'destroy'])
        ->name('documents.destroy');
});



Route::middleware('web')->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
    
    // ---------- Reports ----------
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');               // Profit & Loss
    Route::get('/reports/balance-sheet', [ReportController::class, 'balanceSheet'])->name('reports.balance-sheet');
    Route::get('/reports/cash-flow', [ReportController::class, 'cashFlow'])->name('reports.cash-flow');


    // ---------- Simple view pages ----------
    Route::view('/investors', 'investors')->name('investors.index');
    Route::view('/documents', 'documents')->name('documents.index');

    // ---------- Borrowers ----------
    Route::get('/borrowers', [BorrowerController::class, 'index'])
        ->name('borrowers.index');

    Route::get('/borrowers/export/csv', [BorrowerController::class, 'exportCsv'])
        ->name('borrowers.export.csv');

    Route::post('/borrowers', [BorrowerController::class, 'store'])
        ->name('borrowers.store');

    Route::get('/borrowers/{borrower}', [BorrowerController::class, 'show'])
        ->name('borrowers.show');

    Route::get('/borrowers/{borrower}/edit', [BorrowerController::class, 'edit'])
        ->name('borrowers.edit');

    Route::put('/borrowers/{borrower}', [BorrowerController::class, 'update'])
        ->name('borrowers.update');

    // Archive / Unarchive
    Route::post('/borrowers/{borrower}/archive', [BorrowerController::class, 'archive'])
        ->name('borrowers.archive');

    Route::post('/borrowers/{borrower}/unarchive', [BorrowerController::class, 'unarchive'])
        ->name('borrowers.unarchive');

    // Status update
    Route::patch('/borrowers/{borrower}/status', [BorrowerController::class, 'updateStatus'])
        ->name('borrowers.status');

    // Soft delete
    Route::delete('/borrowers/{borrower}', [BorrowerController::class, 'destroy'])
        ->name('borrowers.destroy');

    // Force delete (permanent)
    Route::delete('/borrowers/{borrower}/force-delete', [BorrowerController::class, 'forceDestroy'])
        ->name('borrowers.forceDestroy');

    
    // ---------- Loans ----------
    Route::get('/loans', [LoanController::class, 'index'])
        ->name('loans.index');
    
    Route::post('/loans', [LoanController::class, 'store'])
        ->name('loans.store'); // only if you implement store()
    
    Route::post('/loans/{loan}/move', [LoanController::class, 'transition'])
        ->name('loans.move');
    
    // ---------- Bank Transactions ----------

    Route::get('/transactions/{accountId}/create', [BankTransactionController::class, 'create'])
    ->name('transactions.create');

Route::get('/transactions/{accountId}/{transactionId}', [BankTransactionController::class, 'show'])
    ->name('transactions.show');

Route::get('/transactions/{accountId}/{transactionId}/edit', [BankTransactionController::class, 'edit'])
    ->name('transactions.edit');

Route::put('/transactions/{accountId}/{transactionId}', [BankTransactionController::class, 'update'])
    ->name('transactions.update');

    Route::get('/transactions/{accountId}', [BankTransactionController::class, 'index'])
        ->name('transactions.index')
        ->whereNumber('accountId');

    Route::post('/transactions/{accountId}/import', [BankTransactionController::class, 'import'])
        ->name('transactions.import')
        ->whereNumber('accountId');

    Route::post('/transactions/{accountId}', [BankTransactionController::class, 'store'])
        ->name('transactions.store')
        ->whereNumber('accountId');

    Route::patch('/transactions/{accountId}/{transactionId}/reconcile', [BankTransactionController::class, 'reconcile'])
        ->name('transactions.reconcile')
        ->whereNumber('accountId')
        ->whereNumber('transactionId');

    Route::patch('/transactions/{accountId}/{transactionId}/post', [BankTransactionController::class, 'markPosted'])
        ->name('transactions.post')
        ->whereNumber('accountId')
        ->whereNumber('transactionId');

    Route::patch('/transactions/{accountId}/{transactionId}/exclude', [BankTransactionController::class, 'markExcluded'])
        ->name('transactions.exclude')
        ->whereNumber('accountId')
        ->whereNumber('transactionId');

    Route::patch('/transactions/{accountId}/{transactionId}/restore', [BankTransactionController::class, 'restorePending'])
        ->name('transactions.restore')
        ->whereNumber('accountId')
        ->whereNumber('transactionId');

    // ---------- Admin Settings ----------
    Route::get('/admin/settings', [AdminSettingsController::class, 'index'])
        ->name('admin.settings.index');

    Route::post('/admin/settings/access-control', [AccessControlController::class, 'updateRolePermissions'])
        ->name('admin.settings.access-control.update');

    // Alternate endpoint you already had
    Route::post('/settings/permissions', [AccessControlController::class, 'updateRolePermissions'])
        ->name('settings.permissions.update');

    // ---------- Chart of Accounts ----------
    // List + filters
    Route::get('/chart-of-accounts', [ChartOfAccountController::class, 'index'])
        ->name('chart-of-accounts.index');

    // Create form
    Route::get('/chart-of-accounts/create', [ChartOfAccountController::class, 'create'])
        ->name('chart-of-accounts.create');

    // Store new account
    Route::post('/chart-of-accounts', [ChartOfAccountController::class, 'store'])
        ->name('chart-of-accounts.store');

    // Edit form
    Route::get('/chart-of-accounts/{chartOfAccount}/edit', [ChartOfAccountController::class, 'edit'])
        ->name('chart-of-accounts.edit');

    // Update account
    Route::put('/chart-of-accounts/{chartOfAccount}', [ChartOfAccountController::class, 'update'])
        ->name('chart-of-accounts.update');

    Route::patch('/chart-of-accounts/{chartOfAccount}', [ChartOfAccountController::class, 'update']);

    // Delete account
    Route::delete('/chart-of-accounts/{chartOfAccount}', [ChartOfAccountController::class, 'destroy'])
        ->name('chart-of-accounts.destroy');
});

// Repayment schedule per loan
Route::get('/loans/{loan}/repayments', [RepaymentController::class, 'index'])->name('repayments.index');
Route::get('/loans/{loan}/repayments/create', [RepaymentController::class, 'create'])->name('repayments.create');
Route::post('/loans/{loan}/repayments', [RepaymentController::class, 'store'])->name('repayments.store');
Route::get('/loans/{loan}/repayments/{repayment}/edit', [RepaymentController::class, 'edit'])->name('repayments.edit');
Route::put('/loans/{loan}/repayments/{repayment}', [RepaymentController::class, 'update'])->name('repayments.update');
Route::delete('/loans/{loan}/repayments/{repayment}', [RepaymentController::class, 'destroy'])->name('repayments.destroy');

// You already have:
Route::post('/repayments/{repayment}/apply-penalty', [RepaymentController::class, 'applyPenalty'])
    ->name('repayments.applyPenalty');

        // ---------- Bank Accounts ----------
    // List + filters
    Route::get('/bank-accounts', [BankAccountController::class, 'index'])
        ->name('bank-accounts.index');

    // Create form
    Route::get('/bank-accounts/create', [BankAccountController::class, 'create'])
        ->name('bank-accounts.create');

    // Store new account
    Route::post('/bank-accounts', [BankAccountController::class, 'store'])
        ->name('bank-accounts.store');

    // Show single account (details, balances, recent transactions)
    Route::get('/bank-accounts/{bankAccount}', [BankAccountController::class, 'show'])
        ->name('bank-accounts.show');

    // Edit form
    Route::get('/bank-accounts/{bankAccount}/edit', [BankAccountController::class, 'edit'])
        ->name('bank-accounts.edit');

    // Update account
    Route::put('/bank-accounts/{bankAccount}', [BankAccountController::class, 'update'])
        ->name('bank-accounts.update');

    // Delete account (only if no transactions/loans – enforced in controller)
    Route::delete('/bank-accounts/{bankAccount}', [BankAccountController::class, 'destroy'])
        ->name('bank-accounts.destroy');