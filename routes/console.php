<?php

use App\Services\SalesReport;
use App\Services\WhatsAppNotifier;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('report:daily-sales {--date= : Date (Y-m-d), default today}', function (SalesReport $report, WhatsAppNotifier $whatsapp) {
    $day = $this->option('date') ? \Carbon\Carbon::parse($this->option('date')) : now();
    $text = $report->dailySummaryText($day);
    $whatsapp->send($text);
    $this->info($text);
})->purpose('Send the daily sales report to the owner on WhatsApp');

// Every night at 11 PM. Run `php artisan schedule:work` (or a cron / Windows Task) to activate.
Schedule::command('report:daily-sales')->dailyAt('23:00');

Artisan::command('whatsapp:test {message? : Text to send}', function (WhatsAppNotifier $whatsapp) {
    $whatsapp->send($this->argument('message') ?? 'Test alert from '.\App\Models\Setting::get('restaurant_name'));
    $this->info('Sent. Check your WhatsApp, storage/logs/whatsapp.log and storage/logs/laravel.log for errors.');
})->purpose('Send a test WhatsApp alert to the owner');
