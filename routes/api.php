<?php

use App\Http\Controllers\Api\AddOnController;
use App\Http\Controllers\Api\BandwidthPackageController;
use App\Http\Controllers\Api\Admin\AddOnController as AdminAddOnController;
use App\Http\Controllers\Api\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Api\Admin\ClientController as AdminClientController;
use App\Http\Controllers\Api\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Api\Admin\ExpenseCategoryController as AdminExpenseCategoryController;
use App\Http\Controllers\Api\Admin\ExpenseController as AdminExpenseController;
use App\Http\Controllers\Api\Admin\WalletController as AdminWalletController;
use App\Http\Controllers\Api\Admin\CustomInvoiceController as AdminCustomInvoiceController;
use App\Http\Controllers\Api\Admin\InstallationController as AdminInstallationController;
use App\Http\Controllers\Api\Admin\InstallerController as AdminInstallerController;
use App\Http\Controllers\Api\Admin\InvoiceController as AdminInvoiceController;
use App\Http\Controllers\Api\Admin\InvoiceTemplateController as AdminInvoiceTemplateController;
use App\Http\Controllers\Api\Admin\MediaController as AdminMediaController;
use App\Http\Controllers\Api\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Api\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Api\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Api\Admin\ReportsController as AdminReportsController;
use App\Http\Controllers\Api\Admin\SubscriptionController as AdminSubscriptionController;
use App\Http\Controllers\Api\Admin\SubscriptionInvoiceController as AdminSubscriptionInvoiceController;
use App\Http\Controllers\Api\Admin\SubscriptionPlanController as AdminSubscriptionPlanController;
use App\Http\Controllers\Api\CustomerAccountController;
use App\Http\Controllers\Api\CustomerAuthController;
use App\Http\Controllers\Api\CustomerPasswordController;
use App\Http\Controllers\Api\InquiryController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentWebhookController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ReviewPhotoController;
use App\Http\Controllers\Api\SubscriptionPlanController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public API routes — consumed by the Next.js frontend
|--------------------------------------------------------------------------
*/

// Catalog
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{product:slug}', [ProductController::class, 'show']);
Route::get('/review-photos', [ReviewPhotoController::class, 'index']);
Route::post('/inquiries', [InquiryController::class, 'store'])->middleware('throttle:5,1');

// Optional add-ons (homepage "Optional Add-ons" section)
Route::get('/add-ons', [AddOnController::class, 'index']);

// Video bandwidth packages offered in the add-to-cart options
Route::get('/bandwidth-packages', [BandwidthPackageController::class, 'index']);

// Published yearly subscription plans (storefront + account UI)
Route::get('/subscription-plans', [SubscriptionPlanController::class, 'index']);

// Customer auth — throttled to blunt credential-stuffing / signup abuse.
Route::post('/customer/register', [CustomerAuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/customer/login', [CustomerAuthController::class, 'login'])->middleware('throttle:10,1');

// Forgot / reset password — tighter throttle, these send email and mutate creds.
Route::post('/customer/password/forgot', [CustomerPasswordController::class, 'forgot'])->middleware('throttle:6,1');
Route::post('/customer/password/reset', [CustomerPasswordController::class, 'reset'])->middleware('throttle:6,1');
// Email verification — clicked from the email (signed URL, no Bearer token).
Route::get('/customer/verify/{id}/{hash}', [CustomerAuthController::class, 'verify'])
    ->middleware('signed')
    ->name('verification.verify');

// PayMongo webhook (no Sanctum — signature verified inside the controller)
Route::post('/paymongo/webhook', [PaymentWebhookController::class, 'paymongo']);

/*
|--------------------------------------------------------------------------
| Authenticated customer routes (Bearer token via Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/customer/me', [CustomerAuthController::class, 'me']);
    Route::post('/customer/logout', [CustomerAuthController::class, 'logout']);
    Route::post('/customer/email/resend', [CustomerAuthController::class, 'resendVerification'])->middleware('throttle:6,1');
    Route::get('/customer/orders', [OrderController::class, 'mine']);

    // Orders — require a signed-in (verified) customer; viewing is owner-only.
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/{reference}', [OrderController::class, 'show']);
    // TEMPORARY payment stand-in — owner only. Replace with PayMongo before going live.
    Route::post('/orders/{reference}/pay', [OrderController::class, 'payTemporary']);

    /*
    | Account area — dashboard, yearly subscriptions, and billing. Everything is
    | scoped to the signed-in customer inside CustomerAccountController.
    */
    Route::get('/customer/dashboard', [CustomerAccountController::class, 'dashboard']);
    Route::get('/customer/subscriptions', [CustomerAccountController::class, 'subscriptions']);
    Route::post('/customer/subscriptions', [CustomerAccountController::class, 'subscribe']);
    Route::get('/customer/subscriptions/{reference}', [CustomerAccountController::class, 'showSubscription']);
    Route::post('/customer/subscriptions/{reference}/renew', [CustomerAccountController::class, 'renew']);
    Route::post('/customer/subscriptions/{reference}/cancel', [CustomerAccountController::class, 'cancelSubscription']);
    Route::get('/customer/invoices', [CustomerAccountController::class, 'invoices']);
    Route::get('/customer/invoices/{reference}', [CustomerAccountController::class, 'showInvoice']);
    Route::post('/customer/invoices/{reference}/pay', [CustomerAccountController::class, 'payInvoice']);
});

/*
|--------------------------------------------------------------------------
| Admin API — consumed by the Next.js admin UI (Bearer token + 'admin' ability)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->group(function () {
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware(['auth:sanctum', 'admin'])->group(function () {
        Route::get('/me', [AdminAuthController::class, 'me']);
        Route::post('/logout', [AdminAuthController::class, 'logout']);

        Route::get('/dashboard', [AdminDashboardController::class, 'index']);

        Route::get('/hardware-defaults', [AdminProductController::class, 'hardwareDefaults']);
        Route::put('/hardware-defaults', [AdminProductController::class, 'updateHardwareDefaults']);
        Route::get('/products', [AdminProductController::class, 'index']);
        Route::post('/products', [AdminProductController::class, 'store']);
        Route::get('/products/{product:id}', [AdminProductController::class, 'show']);
        Route::match(['put', 'patch'], '/products/{product:id}', [AdminProductController::class, 'update']);
        Route::post('/products/{product:id}/stock', [AdminProductController::class, 'adjustStock']);
        Route::delete('/products/{product:id}', [AdminProductController::class, 'destroy']);

        // Photos / short video clips for products and add-ons
        Route::post('/media', [AdminMediaController::class, 'store']);
        Route::put('/review-photos/{review}', [ReviewPhotoController::class, 'update'])
            ->where('review', '[a-z0-9-]{1,60}');

        Route::get('/add-ons', [AdminAddOnController::class, 'index']);
        Route::post('/add-ons', [AdminAddOnController::class, 'store']);
        Route::match(['put', 'patch'], '/add-ons/{addOn}', [AdminAddOnController::class, 'update']);
        Route::delete('/add-ons/{addOn}', [AdminAddOnController::class, 'destroy']);
        Route::get('/bandwidth-packages', [BandwidthPackageController::class, 'adminIndex']);
        Route::put('/bandwidth-packages', [BandwidthPackageController::class, 'update']);

        Route::get('/orders', [AdminOrderController::class, 'index']);
        Route::get('/orders/{order}', [AdminOrderController::class, 'show']);
        Route::match(['put', 'patch'], '/orders/{order}', [AdminOrderController::class, 'update']);

        Route::get('/payments', [AdminPaymentController::class, 'index']);
        Route::post('/orders/{order}/mark-paid', [AdminPaymentController::class, 'markPaid']);

        // Yearly subscriptions — plans, subscribers, and renewal billing
        Route::get('/subscription-plans', [AdminSubscriptionPlanController::class, 'index']);
        Route::post('/subscription-plans', [AdminSubscriptionPlanController::class, 'store']);
        Route::put('/subscription-plans/comparison', [AdminSubscriptionPlanController::class, 'comparison']);
        Route::match(['put', 'patch'], '/subscription-plans/{plan}', [AdminSubscriptionPlanController::class, 'update']);
        Route::delete('/subscription-plans/{plan}', [AdminSubscriptionPlanController::class, 'destroy']);

        Route::get('/subscriptions', [AdminSubscriptionController::class, 'index']);
        Route::post('/subscriptions', [AdminSubscriptionController::class, 'store']);
        Route::get('/subscriptions/{subscription}', [AdminSubscriptionController::class, 'show']);
        Route::match(['put', 'patch'], '/subscriptions/{subscription}', [AdminSubscriptionController::class, 'update']);
        Route::post('/subscriptions/{subscription}/invoice', [AdminSubscriptionController::class, 'generateInvoice']);
        Route::delete('/subscriptions/{subscription}', [AdminSubscriptionController::class, 'destroy']);

        Route::get('/subscription-invoices', [AdminSubscriptionInvoiceController::class, 'index']);
        Route::get('/subscription-invoices/{invoice}', [AdminSubscriptionInvoiceController::class, 'show']);
        Route::post('/subscription-invoices/{invoice}/mark-paid', [AdminSubscriptionInvoiceController::class, 'markPaid']);
        Route::post('/subscription-invoices/{invoice}/void', [AdminSubscriptionInvoiceController::class, 'void']);
        Route::put('/subscription-invoices/{invoice}/printout', [AdminSubscriptionInvoiceController::class, 'updatePrintout']);
        Route::delete('/subscription-invoices/{invoice}/printout', [AdminSubscriptionInvoiceController::class, 'resetPrintout']);

        // Clients — profile, orders, subscription plan and billing per customer
        Route::get('/clients', [AdminClientController::class, 'index']);
        Route::post('/clients', [AdminClientController::class, 'store']);
        Route::get('/clients/{customer}', [AdminClientController::class, 'show']);
        Route::put('/clients/{customer}', [AdminClientController::class, 'update']);
        Route::delete('/clients/{customer}', [AdminClientController::class, 'destroy']);

        // Customer directory (used by the subscription create form)
        Route::get('/customers', [AdminSubscriptionController::class, 'customers']);

        // Sales reports + expenses / cashflow
        Route::get('/reports/sales', [AdminReportsController::class, 'sales']);
        Route::get('/reports/transactions', [AdminReportsController::class, 'transactions']);
        Route::get('/reports/today', [AdminReportsController::class, 'today']);
        Route::get('/orders/{order}/invoice', [AdminInvoiceController::class, 'show']);
        Route::put('/orders/{order}/invoice', [AdminInvoiceController::class, 'update']);
        Route::delete('/orders/{order}/invoice', [AdminInvoiceController::class, 'destroy']);

        // The invoice template every invoice starts from
        Route::get('/invoice-template', [AdminInvoiceTemplateController::class, 'show']);
        Route::put('/invoice-template', [AdminInvoiceTemplateController::class, 'update']);

        // Invoices written from scratch in the invoice editor
        Route::get('/custom-invoices', [AdminCustomInvoiceController::class, 'index']);
        Route::get('/custom-invoices/new', [AdminCustomInvoiceController::class, 'blank']);
        Route::post('/custom-invoices', [AdminCustomInvoiceController::class, 'store']);
        Route::get('/custom-invoices/{invoice}', [AdminCustomInvoiceController::class, 'show']);
        Route::put('/custom-invoices/{invoice}', [AdminCustomInvoiceController::class, 'update']);
        Route::delete('/custom-invoices/{invoice}', [AdminCustomInvoiceController::class, 'destroy']);
        Route::post('/custom-invoices/{invoice}/mark-paid', [AdminCustomInvoiceController::class, 'markPaid']);
        Route::delete('/custom-invoices/{invoice}/mark-paid', [AdminCustomInvoiceController::class, 'unmarkPaid']);
        Route::get('/expenses', [AdminExpenseController::class, 'index']);
        Route::post('/expenses', [AdminExpenseController::class, 'store']);
        Route::match(['put', 'patch'], '/expenses/{expense}', [AdminExpenseController::class, 'update']);
        Route::delete('/expenses/{expense}', [AdminExpenseController::class, 'destroy']);

        // Expense categories + wallets (money accounts) and transfers between them
        Route::get('/expense-categories', [AdminExpenseCategoryController::class, 'index']);
        Route::post('/expense-categories', [AdminExpenseCategoryController::class, 'store']);
        Route::patch('/expense-categories/{category}', [AdminExpenseCategoryController::class, 'update']);
        Route::delete('/expense-categories/{category}', [AdminExpenseCategoryController::class, 'destroy']);
        Route::get('/wallets', [AdminWalletController::class, 'index']);
        Route::post('/wallets', [AdminWalletController::class, 'store']);
        Route::patch('/wallets/{wallet}', [AdminWalletController::class, 'update']);
        Route::delete('/wallets/{wallet}', [AdminWalletController::class, 'destroy']);
        Route::post('/wallet-transfers', [AdminWalletController::class, 'transfer']);
        Route::delete('/wallet-transfers/{transfer}', [AdminWalletController::class, 'destroyTransfer']);

        // GPS installations — crew with home bases, jobs, the week schedule and the kanban board
        Route::get('/installers', [AdminInstallerController::class, 'index']);
        Route::post('/installers', [AdminInstallerController::class, 'store']);
        Route::match(['put', 'patch'], '/installers/{installer}', [AdminInstallerController::class, 'update']);
        Route::delete('/installers/{installer}', [AdminInstallerController::class, 'destroy']);

        Route::get('/installations/dashboard', [AdminInstallationController::class, 'dashboard']);
        Route::get('/installations/suggest', [AdminInstallationController::class, 'suggest']);
        Route::get('/installations/options', [AdminInstallationController::class, 'options']);
        Route::get('/installations', [AdminInstallationController::class, 'index']);
        Route::post('/installations', [AdminInstallationController::class, 'store']);
        Route::get('/installations/{installation}', [AdminInstallationController::class, 'show']);
        Route::match(['put', 'patch'], '/installations/{installation}', [AdminInstallationController::class, 'update']);
        Route::delete('/installations/{installation}', [AdminInstallationController::class, 'destroy']);
        Route::post('/installations/{installation}/schedule', [AdminInstallationController::class, 'schedule']);
        Route::post('/installations/{installation}/move', [AdminInstallationController::class, 'move']);
    });
});
