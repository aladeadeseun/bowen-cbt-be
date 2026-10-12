<?php

namespace App\Rules;

use App\Models\AcademicSession;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ActiveCurrentSession implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $session = AcademicSession::find($value);

        if (!$session || !$session->is_current) {
            $fail('The selected session is not the current active academic session.');
            return;
        }

        if (!$session->starts_at || !$session->ends_at) {
            $fail('The active session lacks valid start and end dates.');
            return;
        }

        $startDate = Carbon::parse($session->starts_at)->startOfDay();
        $endDate = Carbon::parse($session->ends_at)->endOfDay();

        if (!Carbon::now()->between($startDate, $endDate)) {
            $fail('The current academic session has expired or not yet reached its start date.');
        }
    }
}
