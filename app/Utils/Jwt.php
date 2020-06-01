<?php

namespace App\Utils;

use Lcobucci\JWT\Parser;
use Lcobucci\JWT\Builder;
use Lcobucci\JWT\ValidationData;
use Lcobucci\JWT\Signer\Hmac\Sha256;

class Jwt
{
    public function generateToken($data)
    {
        $signer = new Sha256();
        $config = config("app.jwtToken");

        $tokenObj = (new Builder())
        ->setId($config["key"])
        ->setIssuedAt(time())
        ->setExpiration(time() + $config["expiresTime"]);

        foreach ($data as $k => $v) {
            $tokenObj->set($k, $v);
        }

        $token = $tokenObj->sign($signer, $config["sign"])->getToken();

        return (string)$token;
    }

    public function parseToken(string $token, $fields = [])
    {
        $signer = new Sha256();

        try {
            $token = (new Parser())->parse($token);
        } catch (\Exception $e) {
            return [];
        }

        $config = config("app.jwtToken");
        $data = new ValidationData();
        $data->setId($config["key"]);

        try {
            $validate = $token->validate($data);
        } catch (\Exception $e) {
            return [];
        }

        try {
            $verify = $token->verify($signer, $config["sign"]);
        } catch (\Exception $e) {
            return [];
        }

        if (!$validate || !$verify) {
            return [];
        }

        if (empty($fields)) {
            return [];
        }

        $data = [];
        foreach ($fields as $field) {
            $data[$field] = $token->getClaim($field);
        }

        return $data;
    }
}