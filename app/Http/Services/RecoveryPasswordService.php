<?php

namespace App\Http\Services;

use App\Repositories\Redis\CodeValidationRedis;
use Illuminate\Support\Facades\Redis;
use App\Models\Usuario;
use \SendGrid\Mail\Mail;


class RecoveryPasswordService 
{

	public function sendRecoveryPasswordEmail(string $email, string $recovery_url, Usuario $user)
    {
        $sendgrid = new \SendGrid(getenv('SENDGRID_API_KEY'));

        $template = file_get_contents(__DIR__ . "/../../../resources/emailTemplates/passwordRecovery.html");

        $template = str_replace("{recoveryurl}", $recovery_url, $template);
        $template = str_replace("{razonsocial}", $user->RazonSocial, $template);

        $from = new \SendGrid\Email(null, "gaston.gentile@contabilium.com");

        $subject = "[Contabilium] Recuperación de clave";
        $to = new \SendGrid\Email(null, $email);
        $content = new \SendGrid\Content("text/html", $template);
        $mail = new \SendGrid\Mail($from, $subject, $to, $content);

        $request_body = $mail;
        $response = $sendgrid->client->mail()->send()->post($request_body);
    }
}

?>