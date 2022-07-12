<?php

namespace App\Repositories\Redis;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;


class RecoveryPasswordRedis
{

	const PREFIX_RECOVERY_PASSWORD = 'user_recovery_password_';
	const TTL_RECOVERY_PASSWORD = '3600'; // 1 hour

	private int $user_id;
	private string $secret;
	private string $key;
	private $redis_client;

	public function __construct(int $user_id, string $country, string $secret)
	{
		$this->user_id  = $user_id;
		$this->secret   = $secret;
		$this->key      = SELF::PREFIX_RECOVERY_PASSWORD . $user_id;

		$this->redis_client = Redis::connection($country);
	}


	public function saveSecret()
	{
		$this->redis_client->set($this->key, $this->secret);
        $this->redis_client->expire($this->key, SELF::TTL_RECOVERY_PASSWORD);
	}

	public function getSecret()
	{
		if ($this->redis_client->exists($this->key)){
            $this->secret = $this->redis_client->get($this->key);
        }
		return $this->secret;
	}

	public function verifySecret()
	{
		if ($this->redis_client->exists($this->key))
		{
            $secret = $this->redis_client->get($this->key);
            if($secret == $this->secret)
            {
            	return true;
            } else {
            	return false;
            }
        } else {
        	return false;
        }
	}


	public function deleteSecret()
	{
		$this->redis_client->del($this->key);
	}
}

?>