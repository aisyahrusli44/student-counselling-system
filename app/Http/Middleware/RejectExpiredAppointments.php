<?php
namespace App\Http\Middleware;

use App\Models\Appointment;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/*
 * Rejects overdue Pending requests before each page is handled, so no
 * scheduler (cron) is needed. It must run before the page loads its
 * appointment, otherwise an overdue one could still be approved.
 */
class RejectExpiredAppointments
{
    public function handle(Request $request, Closure $next): Response
    {
        Appointment::rejectExpired();

        return $next($request);
    }
}
