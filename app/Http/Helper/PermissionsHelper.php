<?php
namespace App\Http\Helper;

class PermissionsHelper
{

    public function access()
    {
        return [
                'TOTAL_ACCESS'         => 'A',
                'RESTRICTED_ACCESS'    => 'B',
                'PERSONALIZED_ACCESS'  => 'C',
        ];
    }

    public function roles()
    {
        # code...
    }

}
