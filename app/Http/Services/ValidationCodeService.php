<?php
namespace App\Http\Services;

use App\Repositories\Redis\CodeValidationRedis;
use Illuminate\Support\Facades\Redis;
use App\Models\Usuario;
use \SendGrid\Mail\Mail;

class ValidationCodeService
{
    /**
     * @var int Max resend count per hour allowed
     */
    const RESEND_LIMIT_PER_HOUR = 20;

    /**
     * @var int Max fails count allowed
     */
    const FAILS_LIMIT = 3;


    protected int $user_id;
    protected string $user_country;

    public function __construct(int $user_id, string $user_country)
    {
        $this->user_id = $user_id;
        $this->user_country = $user_country;
    }

    /**
     * Creates a new verification code
     */
    public function generateEmailVerificationCode()
    {
        $vCode = $this->getCodeValidationRedisObject($this->user_id);
        return $vCode->assignEmailVerificationCode();
    }

    /**
     * Validates verification code code
     *
     * @param $code
     *
     * @throws WrongCodeException
     * @throws MaxFailsException
     */
    public function validateCode($code)
    {
        $vCode = $this->getCodeValidationRedisObject();
        $validate = $vCode->validateUserCode($code);

        if (!$validate) {
            return response()->json(['code'=>'code_invalid','message'=>'The user code is invalid.'], 400);
        }

        return $validate;
    }

    /**
     * Allows to delete code
     *
     * @param $code
     *
     * @return void
     */
    public function deleteCode($key) : void
    {
        $vCode = $this->getCodeValidationRedisObject();
        $vCode->deleteUserCode($key);
    }

    public function sendConfirmationEmail(Usuario $user, string $code)
    {
        $sendgrid = new \SendGrid(getenv('SENDGRID_API_KEY'));

        $template = file_get_contents(__DIR__ . "/../../../resources/emailTemplates/codeVerificationTemplate.html");
        $template = str_replace("{verificationCode}", $code, $template);

        $from = new \SendGrid\Email(null, "ivan.portuondo@contabilium.com");
        $subject = "Su codigo de verificacion es: " . $code . " . Contabilium";
        $to = new \SendGrid\Email(null, $user->Email);
        $content = new \SendGrid\Content("text/html", $template);
        $mail = new \SendGrid\Mail($from, $subject, $to, $content);

        $request_body = $mail;
        $response = $sendgrid->client->mail()->send()->post($request_body);
        //echo $response->statusCode();
        //echo $response->body();
    }

    /**
     * Mocks CodeValidationRedis Object
     *
     * @param int $userId
     *
     * @return CodeValidationRedis
     */
    private function getCodeValidationRedisObject()
    {
        return new CodeValidationRedis($this->user_id, $this->user_country);
    }

}
