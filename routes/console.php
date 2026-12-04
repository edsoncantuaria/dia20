<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('dia20:lembretes')->dailyAt('08:00')->timezone('America/Sao_Paulo');
