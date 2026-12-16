<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('simo:send-reminders')
    ->dailyAt('09:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
