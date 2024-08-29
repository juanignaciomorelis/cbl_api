<?php

namespace App\Traits;

trait CountConceptLog
{
    public function countLog($logs) {

        $success = 0;
        $error = 0;
        $of = count($logs);

        foreach($logs as $log) {

            $log = isset($log[1]) ? $log[1]:$log;

            if(gettype($log) == 'object') $log = (array)$log;
            if(isset($log['id'])) $success++;
            if(isset($log['code_error'])) $error++;
        }

        return ['success' => $success, 'error' => $error, 'of' => $of];
    }
}