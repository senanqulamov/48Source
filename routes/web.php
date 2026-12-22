<?php

use App\Http\Controllers\SearchSuggestionController;
use App\Livewire;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// The public page. A visitor sees it at the address of the site; someone who is signed in goes to their workspace.
Route::get('/', fn (Request $request) => $request->user() ? redirect()->route('dashboard') : response()->view('pages.landing'))->name('home');
// The same page at its old address, also for people who are signed in.
Route::view('/welcome', 'pages.landing')->name('landing');
// The browser reports its time zone; times are then shown in it (see UserTime).
Route::post('/prefs/timezone', function (Request $request) {
    $tz = (string) $request->input('timezone');
    abort_unless(\App\Support\UserTime::valid($tz), 422);
    if ($user = $request->user()) {
        if ($user->timezone_auto && $user->timezone !== $tz) {
            $user->update(['timezone' => $tz]);
        }
    } elseif ($request->hasSession()) {
        $request->session()->put('timezone', $tz);
    }

    return response()->json(['timezone' => $tz]);
})->middleware('throttle:20,1')->name('prefs.timezone');
Route::post('/demo-request', \App\Http\Controllers\DemoRequestController::class)->middleware('throttle:6,10')->name('demo.store');

Route::middleware('guest')->group(function () {
    Route::get('/two-factor', Livewire\Auth\TwoFactor::class)->name('two-factor');
    Route::get('/login', Livewire\Auth\Login::class)->name('login');
    Route::get('/register', Livewire\Auth\Register::class)->name('register');
    Route::get('/forgot-password', Livewire\Auth\ForgotPassword::class)->name('password.request');
    Route::get('/reset-password/{token}', Livewire\Auth\ResetPassword::class)->name('password.reset');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    })->name('logout');

    Route::get('/email/verify', Livewire\Auth\VerifyEmail::class)->name('verification.notice');
    Route::get('/password/expired', Livewire\Auth\PasswordExpired::class)->name('password.expired');
});

// The link of the confirmation email. It is signed, so it also works for a person who cannot sign in yet
// (a registration that waits for approval).
Route::get('/email/verify/{id}/{hash}', function (Request $request, int $id, string $hash) {
    $user = \App\Models\User::findOrFail($id);
    abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);
    if (Auth::check() && Auth::id() !== $user->id) {
        abort(403);
    }
    if (! $user->hasVerifiedEmail()) {
        $user->markEmailAsVerified();
        event(new \Illuminate\Auth\Events\Verified($user));
    }
    if (Auth::check()) {
        return redirect()->route('dashboard')->with('toast', 'Your email is confirmed.');
    }

    return $user->status === 'pending'
        ? redirect()->to(\Illuminate\Support\Facades\URL::signedRoute('registered', ['user' => $user->id]))
        : redirect()->route('login')->with('toast', 'Your email is confirmed. You can sign in.');
})->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
Route::get('/registered/{user}', Livewire\Auth\Registered::class)->whereNumber('user')->middleware(['guest', 'signed'])->name('registered');

Route::middleware(['auth', 'active', 'verified', \App\Http\Middleware\EnforceModules::class])->group(function () {
    Route::get('/dashboard', Livewire\Dashboard::class)->name('dashboard');
    Route::get('/search', Livewire\Search::class)->name('search');
    Route::get('/search/quick', \App\Http\Controllers\QuickSearchController::class)->name('search.quick');
    Route::get('/search/suggest', SearchSuggestionController::class)->name('search.suggest');
    Route::get('/settings', Livewire\Settings::class)->name('settings');
    Route::get('/notifications', Livewire\Notifications::class)->name('notifications.index');
    Route::post('/prefs/theme', function (Request $request) {
        $request->user()->update(['theme' => $request->input('theme') === 'dark' ? 'dark' : 'light']);

        return response()->noContent();
    })->name('prefs.theme');

    Route::middleware('perm:rfqs,V')->group(function () {
        Route::get('/rfqs', Livewire\Rfqs\Index::class)->name('rfqs.index');
        Route::get('/rfqs/create', Livewire\Rfqs\Form::class)->middleware('perm:rfqs,C')->name('rfqs.create');
        Route::get('/rfqs/{number}', Livewire\Rfqs\Show::class)->name('rfqs.show');
        Route::get('/rfqs/{number}/edit', Livewire\Rfqs\Form::class)->middleware('perm:rfqs,E')->name('rfqs.edit');
    });

    Route::middleware('perm:quotes,V')->group(function () {
        Route::get('/compare', Livewire\Rfqs\CompareIndex::class)->name('compare.index');
        Route::get('/rfqs/{number}/compare', Livewire\Rfqs\Compare::class)->name('rfqs.compare');
        Route::get('/rfqs/{number}/audit-pack', function (Request $request, string $number) {
            abort_unless($request->user()->isSourcing() && $request->user()->allowed('rfqs'), 403);
            $pack = \App\Support\AuditPack::for(\App\Models\Rfq::visibleTo($request->user())->where('number', $number)->firstOrFail(), $request->user());

            return response($pack['body'], 200, ['Content-Type' => $pack['type'], 'Content-Disposition' => 'attachment; filename="'.$pack['name'].'"']);
        })->name('rfqs.audit');
        Route::get('/quotes', Livewire\Quotes\Invitations::class)->name('quotes.invitations');
        Route::get('/quotes/{number}', Livewire\Quotes\Form::class)->name('quotes.form');
    });

    Route::middleware('perm:orders,V')->group(function () {
        Route::get('/orders', Livewire\Orders\Index::class)->name('orders.index');
        Route::get('/buying', Livewire\Buying\Index::class)->middleware('perm:buying,V')->name('buying.index');
        Route::get('/transport', Livewire\Transport\Index::class)->middleware('perm:orders,V')->name('transport.index');
        Route::get('/orders/{number}', Livewire\Orders\Show::class)->name('orders.show');
    });

    Route::get('/suppliers', Livewire\Suppliers\Index::class)->middleware('perm:suppliers,V')->name('suppliers.index');
    Route::get('/categories', Livewire\Categories\Index::class)->middleware('perm:catalog,V')->name('categories.index');
    Route::get('/users', Livewire\Users\Index::class)->middleware('perm:users,V')->name('users.index');
    Route::get('/users/roles', Livewire\Users\Roles::class)->middleware('perm:users,V')->name('users.roles');
    Route::get('/users/security', Livewire\Users\Security::class)->middleware('perm:users,V')->name('users.security');
    Route::get('/users/sign-ins', Livewire\Users\SignIns::class)->middleware('perm:users,V')->name('users.signins');
    // The same pages inside the modules: the users of suppliers in Suppliers, sellers and store staff in Market.
    Route::get('/suppliers/users', Livewire\Users\Index::class)->middleware('perm:users,V')->name('suppliers.users');
    Route::get('/suppliers/users/create', Livewire\Users\Create::class)->middleware('perm:users,C')->name('suppliers.users.create');
    Route::get('/suppliers/roles', Livewire\Users\Roles::class)->middleware('perm:users,V')->name('suppliers.roles');
    Route::get('/suppliers/sign-ins', Livewire\Users\SignIns::class)->middleware('perm:users,V')->name('suppliers.signins');
    Route::get('/markets/users', Livewire\Users\Index::class)->middleware('perm:users,V')->name('markets.users');
    Route::get('/markets/users/create', Livewire\Users\Create::class)->middleware('perm:users,C')->name('markets.users.create');
    Route::get('/markets/roles', Livewire\Users\Roles::class)->middleware('perm:users,V')->name('markets.roles');
    Route::get('/markets/sign-ins', Livewire\Users\SignIns::class)->middleware('perm:users,V')->name('markets.signins');
    Route::get('/users/{user}', Livewire\Users\Show::class)->whereNumber('user')->middleware('perm:users,V')->name('users.show');
    Route::get('/logs', Livewire\Logs::class)->name('logs.index');

    // ---- Part 2 ----
    Route::middleware('perm:requisitions,V')->group(function () {
        Route::get('/requisitions', Livewire\Requisitions\Index::class)->name('requisitions.index');
        Route::get('/requisitions/create', Livewire\Requisitions\Form::class)->middleware('perm:requisitions,C')->name('requisitions.create');
        Route::get('/requisitions/{number}', Livewire\Requisitions\Show::class)->name('requisitions.show');
        Route::get('/requisitions/{number}/edit', Livewire\Requisitions\Form::class)->middleware('perm:requisitions,E')->name('requisitions.edit');
    });
    Route::middleware('perm:contracts,V')->group(function () {
        Route::get('/contracts', Livewire\Contracts\Index::class)->name('contracts.index');
        Route::get('/contracts/create', Livewire\Contracts\Form::class)->middleware('perm:contracts,C')->name('contracts.create');
        Route::get('/contracts/{number}', Livewire\Contracts\Show::class)->name('contracts.show');
        Route::get('/contracts/{number}/edit', Livewire\Contracts\Form::class)->middleware('perm:contracts,E')->name('contracts.edit');
    });
    Route::middleware('perm:invoices,V')->group(function () {
        Route::get('/invoices', Livewire\Invoices\Index::class)->name('invoices.index');
        Route::get('/invoices/{number}', Livewire\Invoices\Show::class)->name('invoices.show');
    });
    Route::middleware('perm:field,V')->group(function () {
        Route::get('/assessments', Livewire\Assessments\Index::class)->name('assessments.index');
        Route::get('/assessments/{number}', Livewire\Assessments\Show::class)->name('assessments.show');
    });
    Route::get('/rfis', Livewire\Rfis\Index::class)->middleware('perm:rfqs,V')->name('rfis.index');
    Route::get('/rfis/create', Livewire\Rfis\Form::class)->middleware('perm:rfqs,C')->name('rfis.create');
    Route::get('/rfis/{number}', Livewire\Rfis\Show::class)->middleware('perm:rfqs,V')->name('rfis.show');
    Route::get('/rfis/{number}/edit', Livewire\Rfis\Form::class)->middleware('perm:rfqs,E')->name('rfis.edit');
    Route::get('/rfqs/{number}/auction', Livewire\Rfqs\Auction::class)->middleware('perm:quotes,V')->name('rfqs.auction');
    Route::get('/messages', Livewire\Messages\Index::class)->name('messages.index');
    Route::get('/messages/settings', Livewire\Messages\Setup::class)->name('messages.setup');
    // The direct chat with one colleague, and the thread about one document: both are made the first time they are opened.
    Route::get('/messages/with/{user}', function (Request $request, \App\Models\User $user) {
        try {
            return redirect()->route('messages.index', ['c' => app(\App\Services\MessageService::class)->direct($request->user(), $user)->id]);
        } catch (\App\Exceptions\BusinessRule $e) {
            return redirect()->route('messages.index')->with('toast', $e->getMessage());
        }
    })->whereNumber('user')->name('messages.with');
    Route::get('/messages/about/{number}', function (Request $request, string $number) {
        $service = app(\App\Services\MessageService::class);
        $doc = $service->document($number, $request->user());
        abort_unless($doc && $request->user()->isSourcing(), 404);

        return redirect()->route('messages.index', ['c' => $service->about($request->user(), $doc)->id]);
    })->name('messages.about');
    Route::get('/suppliers/{supplier}', Livewire\Suppliers\Show::class)->whereNumber('supplier')->name('suppliers.show');
    Route::get('/suppliers/{supplier}/documents/{document}', function (Request $request, int $supplier, int $document) {
        $u = $request->user();
        abort_unless(($u->isSourcing() && $u->allowed('suppliers')) || ($u->role === 'supplier' && $u->supplier_id === $supplier), 403);
        $doc = \App\Models\SupplierDocument::where('supplier_id', $supplier)->findOrFail($document);
        abort_unless($doc->path && \Illuminate\Support\Facades\Storage::disk('files')->exists($doc->path), 404);

        return \Illuminate\Support\Facades\Storage::disk('files')->download($doc->path, $doc->original_name ?? 'document');
    })->whereNumber(['supplier', 'document'])->name('suppliers.document');

    Route::get('/approvals', Livewire\Approvals::class)->name('approvals.index');

    // ---- Part 3 ----
    Route::post('/prefs/locale', function (Request $request) {
        $locale = in_array($request->input('locale'), array_keys(config('procurement.locales')), true) ? $request->input('locale') : 'en';
        $request->user()->update(['locale' => $locale]);

        return back();
    })->name('prefs.locale');
    Route::middleware('perm:marketplace,V')->group(function () {
        Route::get('/market', Livewire\Market\Shop::class)->name('market.shop');
        Route::get('/market/catalogue', Livewire\Market\Shop::class)->defaults('page', 'products')->name('market.products');
        Route::get('/market/markets', Livewire\Market\Places::class)->name('market.places');
        Route::get('/market/basket', Livewire\Market\Basket::class)->name('market.basket');
        Route::get('/market/sourcing/{number?}', Livewire\Market\Sourcing::class)->name('market.sourcing');
        Route::get('/market/orders', Livewire\Market\Orders::class)->name('market.orders.index');
        Route::get('/market/orders/{number}', Livewire\Market\OrderShow::class)->name('market.orders.show');
        Route::get('/market/orders/{number}/pdf', [\App\Http\Controllers\PdfController::class, 'marketOrder'])->name('market.orders.pdf');
        Route::get('/market/products', Livewire\Market\Offers::class)->name('market.offers');
        Route::get('/market/tasks', Livewire\Market\Tasks::class)->name('market.tasks');
        Route::get('/market/stock', Livewire\Market\Stock::class)->name('market.stock');
    });
    Route::get('/markets', Livewire\Market\Admin::class)->middleware('perm:catalog,A')->name('markets.index');
    Route::get('/spend', Livewire\Reports::class)->middleware('perm:spend,V')->defaults('page', 'spend')->name('spend.index');
    Route::get('/savings', Livewire\Reports::class)->middleware('perm:spend,V')->defaults('page', 'savings')->name('savings.index');
    Route::get('/spend-analysis', Livewire\Spend\Analysis::class)->middleware('perm:spend,V')->name('spendlab.index');
    Route::get('/controlling', Livewire\Controlling\Index::class)->middleware('perm:spend,V')->name('controlling.index');
    Route::get('/project-control', Livewire\Projects\Index::class)->middleware('perm:spend,V')->name('projects.index');
    Route::get('/kpi-reports', Livewire\Reports::class)->middleware('perm:reports,V')->defaults('page', 'kpis')->name('kpi.index');
    Route::get('/reports', fn (Request $request) => redirect()->route(['savings' => 'savings.index', 'kpis' => 'kpi.index'][$request->query('tab')] ?? 'spend.index', $request->query('tab') === 'budgets' ? ['tab' => 'budgets'] : []))->middleware('perm:spend,V')->name('reports.index');
    Route::get('/finance', Livewire\Finance::class)->middleware('perm:system,V')->name('finance.index');
    Route::get('/contracts/{number}/documents/{document}', function (Request $request, string $number, int $document) {
        $doc = \App\Models\ContractDocument::whereHas('contract', fn ($c) => $c->where('number', $number))->findOrFail($document);
        abort_unless(app(\App\Services\ContractDocumentService::class)->canSee($doc, $request->user()), 404);
        abort_unless(\Illuminate\Support\Facades\Storage::disk('files')->exists($doc->path), 404);

        return \Illuminate\Support\Facades\Storage::disk('files')->download($doc->path, $doc->original_name);
    })->middleware('perm:contracts,V')->whereNumber('document')->name('contracts.document');
    Route::get('/contract-documents', Livewire\ContractDocuments::class)->middleware('perm:contracts,V')->name('cdocs.index');
    Route::get('/services', Livewire\Services::class)->middleware('perm:invoices,V')->name('services.index');
    Route::get('/payment-runs', Livewire\PaymentRuns::class)->middleware('perm:invoices,V')->name('payruns.index');
    Route::get('/payment-runs/{run}/bank-file', function (Request $request, \App\Models\PaymentRun $run) {
        $csv = app(\App\Services\PaymentRunService::class)->bankFile($run, $request->user());

        return response($csv, 200, ['Content-Type' => 'text/csv; charset=utf-8', 'Content-Disposition' => 'attachment; filename="'.$run->number.'-bank.csv"']);
    })->middleware('perm:invoices,E')->name('payruns.file');
    Route::get('/catalogue', Livewire\Catalogue::class)->middleware('perm:requisitions,C')->name('catalogue.index');
    Route::get('/services/files/{act}', function (Request $request, int $act) {
        $row = \App\Models\ServiceAct::visibleTo($request->user())->findOrFail($act);
        abort_unless($row->path && \Illuminate\Support\Facades\Storage::disk('files')->exists($row->path), 404);

        return \Illuminate\Support\Facades\Storage::disk('files')->download($row->path, $row->original_name ?? 'document');
    })->middleware('perm:invoices,V')->whereNumber('act')->name('services.file');
    Route::get('/supplier-registration', Livewire\SupplierRegistration::class)->middleware('perm:suppliers,V')->name('supreg.index');
    Route::get('/qualification', Livewire\Qualification::class)->name('qualification.form');
    Route::get('/qualification/files/{answer}', function (Request $request, int $answer) {
        $u = $request->user();
        $a = \App\Models\QualificationAnswer::with('qualification')->findOrFail($answer);
        abort_unless(($u->isSourcing() && $u->allowed('suppliers')) || ($u->role === 'supplier' && $u->supplier_id === $a->qualification->supplier_id), 403);
        abort_unless($a->path && \Illuminate\Support\Facades\Storage::disk('files')->exists($a->path), 404);

        return \Illuminate\Support\Facades\Storage::disk('files')->download($a->path, $a->original_name ?? 'document');
    })->whereNumber('answer')->name('qualification.file');
    Route::get('/companies', Livewire\Companies::class)->middleware('perm:system,V')->name('companies.index');
    Route::get('/integrations', Livewire\Integrations::class)->middleware('perm:system,V')->name('integrations.index');
    Route::get('/accounting', Livewire\Accounting::class)->middleware('perm:invoices,A')->name('accounting.index');
    Route::get('/outbox', Livewire\Outbox::class)->middleware('perm:system,V')->name('outbox.index');
    Route::get('/demo-requests', Livewire\DemoRequests::class)->middleware('perm:system,V')->name('demos.index');
    Route::get('/feedback', Livewire\FeedbackInbox::class)->middleware('perm:system,V')->name('feedback.index');
    Route::get('/feedback/{feedback}/file', function (\App\Models\Feedback $feedback) {
        abort_unless($feedback->file_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($feedback->file_path), 404);

        return response()->file(\Illuminate\Support\Facades\Storage::disk('local')->path($feedback->file_path), ['X-Content-Type-Options' => 'nosniff', 'Content-Disposition' => ($feedback->isImage() ? 'inline' : 'attachment').'; filename="feedback-'.$feedback->id.'.'.pathinfo($feedback->file_path, PATHINFO_EXTENSION).'"']);
    })->middleware('perm:system,V')->name('feedback.file');
    Route::get('/orders/{number}/pdf', [\App\Http\Controllers\PdfController::class, 'order'])->middleware('perm:orders,V')->name('orders.pdf');
    Route::get('/rfqs/{number}/pdf', [\App\Http\Controllers\PdfController::class, 'rfq'])->middleware('perm:rfqs,V')->name('rfqs.pdf');
    Route::get('/invoices/{number}/pdf', [\App\Http\Controllers\PdfController::class, 'invoice'])->middleware('perm:invoices,V')->name('invoices.pdf');

    // ---- Part 4 ----
    Route::view('/privacy', 'pages.privacy')->name('privacy');
    Route::get('/handbook', Livewire\Handbook::class)->name('handbook');
    Route::get('/ask', Livewire\Ask::class)->name('ask');
    Route::get('/rfqs/{number}/scenarios', Livewire\Rfqs\Scenarios::class)->middleware('perm:quotes,V')->name('rfqs.scenarios');
    Route::get('/monitoring', Livewire\Monitoring::class)->middleware('perm:reports,V')->defaults('page', 'monitoring')->name('monitoring.index');
    Route::get('/sla', Livewire\Monitoring::class)->middleware('perm:reports,V')->defaults('page', 'sla')->name('sla.index');
    Route::get('/supplier-360', Livewire\Suppliers\Insight::class)->middleware('perm:suppliers,V')->name('sup360.index');
    Route::get('/category-management', Livewire\Catman\Index::class)->middleware('perm:catalog,V')->name('catman.index');
    Route::get('/inventory', Livewire\Inventory\Index::class)->middleware('perm:marketplace,V')->name('inventory.index');
    Route::get('/warehouse', Livewire\Ewm\Index::class)->middleware('perm:marketplace,V')->name('ewm.index');
    Route::get('/supplier-risk', Livewire\Risk\Index::class)->middleware('perm:suppliers,V')->name('risk.index');
    Route::get('/network', Livewire\Network\Index::class)->middleware('perm:network,V')->name('network.index');
    Route::get('/workforce', Livewire\Hcm\Index::class)->middleware('perm:users,V')->name('hcm.index');
    Route::get('/workforce/people', Livewire\Hcm\People::class)->middleware('perm:users,V')->name('hcm.people');
    Route::get('/workforce/people/create', Livewire\Hcm\Create::class)->middleware('perm:users,C')->name('hcm.create');
    Route::get('/workforce/people/{employee}', Livewire\Hcm\Show::class)->whereNumber('employee')->middleware('perm:users,V')->name('hcm.show');
    Route::get('/workforce/structure', Livewire\Hcm\Structure::class)->middleware('perm:users,V')->name('hcm.structure');
    Route::get('/workforce/org', Livewire\Hcm\Org::class)->middleware('perm:users,V')->name('hcm.org');
    Route::get('/workforce/time-off', Livewire\Hcm\TimeOff::class)->middleware('perm:users,V')->name('hcm.timeoff');
    Route::get('/workforce/positions', Livewire\Hcm\Positions::class)->middleware('perm:users,V')->name('hcm.positions');
    Route::get('/workforce/roles', Livewire\Users\Roles::class)->middleware('perm:users,V')->name('hcm.roles');
    Route::get('/workforce/sign-ins', Livewire\Users\SignIns::class)->middleware('perm:users,V')->name('hcm.signins');
    Route::get('/workforce/joining', Livewire\Hcm\Joining::class)->middleware('perm:users,V')->name('hcm.joining');
    Route::get('/workforce/settings', Livewire\Hcm\Setup::class)->middleware('perm:users,V')->name('hcm.setup');
    // A document of an employee. Identity and medical papers need Approve on Users & access.
    Route::get('/workforce/documents/{document}', function (Request $request, \App\Models\EmployeeDocument $document) {
        abort_if($document->restricted && ! $request->user()->allowed('users', 'A'), 403);
        abort_unless(\Illuminate\Support\Facades\Storage::disk('files')->exists($document->path), 404);
        \App\Support\Audit::log('Workforce', 'Document opened: '.$document->name, $document->employee, $document->employee?->name);

        return \Illuminate\Support\Facades\Storage::disk('files')->download($document->path, $document->original_name ?: 'document');
    })->whereNumber('document')->middleware('perm:users,V')->name('hcm.document');
    Route::get('/system/inspector', Livewire\Inspector::class)->middleware('perm:system,V')->name('inspector.index');
    Route::get('/system/health', Livewire\System::class)->middleware('perm:system,V')->defaults('page', 'health')->name('health.index');
    Route::get('/system/flags', Livewire\System::class)->middleware('perm:system,V')->defaults('page', 'flags')->name('flags.index');
    Route::get('/import-export', Livewire\DataTransfer::class)->middleware('perm:system,V')->name('impex.index');
    Route::get('/system', fn (Request $request) => redirect()->route(['flags' => 'flags.index', 'data' => 'impex.index'][$request->query('tab')] ?? 'health.index', $request->query('tab') === 'currencies' ? ['tab' => 'currencies'] : []))->middleware('perm:system,V')->name('system.index');
    Route::get('/assistant', Livewire\Assistant::class)->middleware('perm:rfqs,V')->name('assistant.index');
    Route::get('/workers', Livewire\Workers::class)->name('workers.index');
    Route::get('/files/{attachment}', function (Request $request, \App\Models\Attachment $attachment) {
        abort_unless(app(\App\Services\AttachmentService::class)->canSee($attachment, $request->user()), 404);
        abort_unless(\Illuminate\Support\Facades\Storage::disk('files')->exists($attachment->path), 404);

        return \Illuminate\Support\Facades\Storage::disk('files')->download($attachment->path, $attachment->name);
    })->whereNumber('attachment')->name('files.show');
});

/*
 | Owner control console - the super admin (role "owner") only, inside the application. The route does
 | not exist for anyone else (404), and no menu shows it except to the owner.
 */
Route::middleware(['auth', 'active', 'verified', 'owner'])->group(function () {
    Route::get('/control/{tab?}', \App\Livewire\Control::class)->name('control.index');
});
