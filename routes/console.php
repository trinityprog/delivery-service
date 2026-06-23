<?php

use App\Jobs\CancelStaleOrdersJob;
use Illuminate\Support\Facades\Schedule;

Schedule::job(CancelStaleOrdersJob::class)->everyMinute();
