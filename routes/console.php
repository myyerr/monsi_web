<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('monitoring:sync')->everyMinute()->withoutOverlapping();
