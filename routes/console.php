<?php

use App\Services\RfqService;
use Illuminate\Support\Facades\Schedule;

// Requests stop accepting quotations at their deadline even if nobody is signed in.
Schedule::call(fn () => app(RfqService::class)->closeExpired())->everyFiveMinutes()->name('rfqs:close-expired')->withoutOverlapping();

Schedule::call(fn () => app(\App\Services\AuctionService::class)->endExpired())->everyMinute()->name('auctions:end-expired')->withoutOverlapping();
Schedule::call(fn () => app(\App\Services\BafoService::class)->closeExpired())->everyFiveMinutes()->name('bafo:close-expired')->withoutOverlapping();
Schedule::call(fn () => app(\App\Services\RfiService::class)->closeExpired())->everyFiveMinutes()->name('rfis:close-expired')->withoutOverlapping();
Schedule::call(fn () => app(\App\Services\ContractService::class)->expireEnded())->dailyAt('00:10')->name('contracts:expire')->withoutOverlapping();
Schedule::call(fn () => app(\App\Services\IntegrationService::class)->flush())->everyMinute()->name('integrations:send')->withoutOverlapping();
Schedule::call(fn () => app(\App\Services\ReminderService::class)->run())->hourly()->name('reminders:run')->withoutOverlapping();
Schedule::call(fn () => \Illuminate\Support\Facades\Cache::put('scheduler:heartbeat', now()->toIso8601String(), 86400))->everyMinute()->name('scheduler:heartbeat');
// A dated copy of the feedback on Ask answers every night (storage/app/ask-feedback/feedback-<date>.jsonl).
Schedule::call(fn () => app(\App\Services\AskFeedback::class)->export())->dailyAt('23:55')->name('ask:export-feedback')->withoutOverlapping();
// The assistant's knowledge of records (names, numbers, dates by role) follows what people add: about 4 seconds a build.
Schedule::command('assistant:knowledge')->hourly()->name('assistant:knowledge')->withoutOverlapping();
Schedule::call(fn () => app(\App\Services\ScheduleService::class)->remind())->dailyAt('07:00')->name('deliveries:remind')->withoutOverlapping();
Schedule::call(fn () => app(\App\Services\SupplierInsightService::class)->alertRisk())->dailyAt('07:10')->name('suppliers:risk')->withoutOverlapping();

// Inspector: re-checks every stored calculation, document chain and permission at night (reads only).
Schedule::command('inspector:run')->dailyAt('02:30')->timezone((string) config('app.user_timezone', 'Asia/Baku'))->name('inspector:run')->withoutOverlapping();

// The sign-in history is kept for twelve months.
Schedule::call(fn () => \App\Services\AccountSecurity::prune())->dailyAt('03:10')->name('sign-ins:prune')->withoutOverlapping();

// Workforce: the invitation on the first day, and after the last day the person leaves and the account is closed.
Schedule::call(fn () => app(\App\Services\ChecklistService::class)->runDue())->dailyAt('00:20')->timezone((string) config('app.user_timezone', 'Asia/Baku'))->name('workforce:daily')->withoutOverlapping();

// Messages: one email with what a person has not read, and direct chats older than the organisation keeps them.
Schedule::call(fn () => app(\App\Services\MessageService::class)->digest())->everyTenMinutes()->name('messages:digest')->withoutOverlapping();
Schedule::call(fn () => app(\App\Services\MessageService::class)->prune())->dailyAt('03:20')->name('messages:prune')->withoutOverlapping();
