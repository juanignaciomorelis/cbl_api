<?php

namespace App\Http\Services;

class EmailService
{

    private string $email;

    public function __construct(string $email)
    {
        $this->email = $email;
    }


    public function isValid()
    {   
        $email_domain = strtolower(explode('@', $this->email)[1]);

        if(in_array($email_domain, config('register.fake_domains'))){
            return false;
        }

        return true;
    }

    public function sendNewResellerNotification(string $subject, string $message): void
    {
        $sendgrid = new \SendGrid(getenv('SENDGRID_API_KEY'));

        $template = file_get_contents(__DIR__ . "/../../../resources/emailTemplates/NewReseller.blade.php");

        $template = str_replace("{message}", $message, $template);
        $template = str_replace("{currentYear}", date('Y'), $template);

        $emails_from = [$_ENV['EMAIL_SUPPORT'], $_ENV['EMAIL_SUPPORT_2'], $_ENV['EMAIL_SUPPORT_3']];
        
        foreach($emails_from as $email)
        {
            $from = new \SendGrid\Email(null, $_ENV['EMAIL_NOREPLY']);
            $subject = $subject;
            $to = new \SendGrid\Email(null, $email);
            $content = new \SendGrid\Content("text/html", $template);
            $mail = new \SendGrid\Mail($from, $subject, $to, $content);

            $request_body = $mail;
            $sendgrid->client->mail()->send()->post($request_body);
        }
        
    }



}
