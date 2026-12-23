<?php

namespace App\Libs\SocialHelper;

use Carbon\Carbon;
use Firebase\JWT\JWT;
use SocialiteProviders\Apple\Provider;

class AppleClient extends Provider
{

    /**
     * The api url
     *
     * @var string
     */
    public string $host = "https://appleid.apple.com";

    /**
     * Alg
     *
     * @var string
     */
    public string $alg = "ES256";

    /**
     * AppleClient constructor.
     */
    public function __construct()
    {
        $config = config('services.apple');
        $clientId = $config['client_id'];
        $clientSecret = $config['client_secret'];
        $redirectUrl = $config['redirect'];

        return parent::__construct(request(), $clientId, $clientSecret, $redirectUrl);
    }

    /**
     * @param array $config
     * @return string
     */
    public function getClientSecret(array $config): string
    {
        $keySecret = file_get_contents(base_path($config['key_secret']));

        return JWT::encode([
            "iss"=> $config['team_id'],
            "iat"=> Carbon::now()->timestamp,
            "exp"=> Carbon::now()->addMinutes(60)->timestamp,
            "aud"=> $this->host,
            "sub"=> $config['client_id']
        ], $keySecret, $this->alg, null, [
            "alg"=> $this->alg,
            "kid"=> $config['key_id']
        ]);
    }
}
