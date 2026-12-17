<?php

use Illuminate\Support\Facades\Schedule;

// Alertes opérationnelles (section 4.7).
Schedule::command('faichap:check-partner-responses')->everyMinute()->withoutOverlapping();
