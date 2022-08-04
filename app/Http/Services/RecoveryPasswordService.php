<?php

namespace App\Http\Services;

class RecoveryPasswordService 
{

	public function sendRecoveryPasswordEmail(string $email, string $recovery_url, $user)
    {
        $sendgrid = new \SendGrid(getenv('SENDGRID_API_KEY'));

        $template = file_get_contents(__DIR__ . "/../../../resources/emailTemplates/passwordRecovery.blade.php");

        $template = str_replace("{recoveryurl}", $recovery_url, $template);
        $template = str_replace("{razonsocial}", $user->RazonSocial, $template);
        $template = str_replace("{currentYear}", date('Y'), $template);
        
        $from = new \SendGrid\Email(null, "no-reply@contabilium.com");

        $subject = "[Contabilium] Recuperación de contraseña";
        $to = new \SendGrid\Email(null, $email);
        $content = new \SendGrid\Content("text/html", $template);
        $mail = new \SendGrid\Mail($from, $subject, $to, $content);

        $request_body = $mail;
        $response = $sendgrid->client->mail()->send()->post($request_body);
    }
}

?>