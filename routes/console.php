<?php

use App\Mail\PsychologistDailySummary;
use App\Mail\PsychologistHourlyReminder;
use App\Models\PsychologyAppointment;
use Carbon\Carbon;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function () {
    $tomorrow = Carbon::tomorrow()->toDateString();

    $appointments = PsychologyAppointment::with(['employee.user', 'student.user'])
        ->whereDate('appointment_date', $tomorrow)
        ->get()
        ->groupBy('employee_id');

    foreach ($appointments as $employeeId => $group) {
        $psychologistUser = $group->first()->employee->user;

        $hasNotif = $psychologistUser->notificationSettings()
            ->where('setting_key', 'notif_24h')
            ->where('enabled', true)
            ->exists();

        if ($hasNotif) {
            Mail::to($psychologistUser->email)
                ->queue(new PsychologistDailySummary($psychologistUser, $group));
        }
    }
})->dailyAt('07:00');

Schedule::call(function () {
    $now = Carbon::now();
    $oneHourLater = $now->copy()->addHour();

    $appointments = PsychologyAppointment::with(['employee.user', 'student.user'])
        ->whereDate('appointment_date', $now->toDateString())
        ->whereTime('time_start', '>', $now->format('H:i:s'))
        ->whereTime('time_start', '<=', $oneHourLater->format('H:i:s'))
        ->get();

    foreach ($appointments as $appointment) {
        if ($appointment->reminder_sent_at !== null) continue;

        $psychologistUser = $appointment->employee->user;

        $hasNotif = $psychologistUser->notificationSettings()
            ->where('setting_key', 'notif_1h')
            ->where('enabled', true)
            ->exists();

        if ($hasNotif) {
            Mail::to($psychologistUser->email)
                ->queue(new PsychologistHourlyReminder($appointment));

            $appointment->update(['reminder_sent_at' => now()]);
        }
    }
})->everyFiveMinutes();
