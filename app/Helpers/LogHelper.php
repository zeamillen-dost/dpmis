<?php

namespace App\Helpers;

use App\Models\Logs;
use App\Models\Submissions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class LogHelper
{
    /**
     * Log submission updates.
     */
    public static function log($table, $conditions, $query, $description = "", $submission_id = null, $type = 1)
    {
        $logData = [
            'table' => $table,
            'type' => $type,
            'query' => $query,
            'description' => $description,
            'user_id' => Auth::id() ?? 0,  // Get the logged-in user's ID
            'ip_address' => Request::ip(), // Get the user's IP address
        ];

        // If submission_id is provided, use it. Otherwise, try to extract it from conditions.
        if ($submission_id) {
            $logData['submission_id'] = $submission_id;
        } else {
            if (preg_match('/submission_id\s*=\s*(\d+)/', $conditions, $matches)) {
                $logData['submission_id'] = (int) $matches[1];
            }
        }

        try {
            // Store the log entry
            Logs::create($logData);

            // Optionally, update the submission's activity_id (like in the Joomla function)
            if (isset($logData['submission_id'])) {
                Submissions::where('submission_id', $logData['submission_id'])
                ->update([
                    'last_modified' => now(),
                    'updated_by' => $logData['user_id'],
                    'activity_id' => Logs::latest()->first()->id,
                ]);
            }

        } catch (\Exception $e) {
            // Handle any exceptions (you can log or display the error here)
            // \Log::error('Error logging submission update: ' . $e->getMessage());
            return false;
        }

        return true;
    }
}
