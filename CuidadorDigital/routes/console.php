<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('doses:dispatch-due')->everyMinute()->withoutOverlapping()->onOneServer();
Schedule::command('devices:check-heartbeat')->everyFiveMinutes()->withoutOverlapping()->onOneServer();
Schedule::command('medications:check-expiry')->dailyAt('08:00')->withoutOverlapping()->onOneServer();
