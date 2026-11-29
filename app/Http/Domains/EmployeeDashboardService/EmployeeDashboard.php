<?php

namespace App\Http\Domains\EmployeeDashboardService;

use App\Models\Log;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EmployeeDashboard
{
    public function startShift()
    {
        return DB::transaction(function () {
            $user = Auth::user();
            if (! $user) {
                return false;
            }

            DB::table('users')->where('id', $user->id)->lockForUpdate()->first();

            $hasOpenLog = DB::table('logs')
                ->where('user_id', $user->id)
                ->whereNull('logout_time')
                ->exists();

            if ($hasOpenLog) {
                return false;
            }

            Log::create([
                'user_id' => $user->id,
                'shift_id' => $user->shifts()->latest()->first()?->id,
                'login_time' => now(),
                'logout_time' => null,
                'status' => 'working',
            ]);

            return true;
        });
    }

    public function endShift()
    {
        DB::table('logs')
            ->where('user_id', Auth::id())
            ->whereNull('logout_time')
            ->update([
                'logout_time' => now(),
                'status' => 'completed',
            ]);
    }

    public function getDateAndTimeShift()
    {
        return DB::table('logs')->where('user_id', Auth::id())->whereDate('login_time', Carbon::today())->orderByDesc('login_time')->value('login_time');
    }

    public function getDateAndTimeEndShift()
    {
        // get the last log for user where teh logout is not null last log
        return DB::table('logs')->where('user_id', Auth::id())->whereNotNull('logout_time')->orderByDesc('logout_time')->value('logout_time');
    }

    public function autoCloseShift()
    {
        $now = Carbon::now(config('app.timezone'));
        $openLogs = DB::table('logs')
            ->join('shifts', 'logs.shift_id', '=', 'shifts.id')
            ->whereNull('logs.logout_time')
            ->where('logs.status', 'working')
            ->select('logs.id as log_id', 'logs.login_time', 'shifts.start_time', 'shifts.end_time')
            ->get();

        foreach ($openLogs as $log) {
            $logDate = Carbon::parse($log->login_time)->setTimezone(config('app.timezone'))->startOfDay();
            $shiftEnd = $logDate->copy()->setTimeFrom(Carbon::parse($log->end_time));

            // Night shift crossing midnight (end_time < start_time): shift ends next day.
            if ($log->end_time < $log->start_time) {
                $shiftEnd = $shiftEnd->addDay();
            }

            if ($now->gt($shiftEnd)) {
                DB::table('logs')->where('id', $log->log_id)->update([
                    'logout_time' => $shiftEnd,
                    'status' => 'auto_closed',
                ]);
            }
        }
    }

    public function continueOvertime()
    {
        DB::table('logs')
            ->where('user_id', Auth::id())
            ->whereNull('logout_time')
            ->update([
                'status' => 'overtime',
            ]);
    }
}
