<?php

namespace App\Http\Services;

use App\Models\Usuario;
use App\Models\UsuariosAdicionales;


class UserService
{

    public function getUserById(int $user_id, string $db_country)
    {   
        $user = Usuario::on($db_country)->where('IDUsuario', $user_id)->first();

        if(!$user){
            $user = UsuariosAdicionales::on($db_country)->where('IDUsuario', $user_id)->first();
            if(!$user) {
                return false;
            }

            $country = config('config.name')[$db_country];
            $user->Pais = $country;
        }

        return $user;
    }


    public function getUserByIdEmail(int $user_id, string $database_country, $email)
    {   

        $country = config('countries.name')[$database_country];
        
        $user = Usuario::on($database_country)->where('IDUsuario', $user_id)->where('Email', $email)->first();

        if(!$user){
            $user = UsuariosAdicionales::on($database_country)->where('IDUsuario', $user_id)->where('Email', $email)->first();
            if($user) {
                $parent_user = Usuario::on($database_country)->where('IDUsuario', $user->IDUsuario)->where("Pais", $country)->first();
                if(!$parent_user)
                {
                    return false;
                }
                $user->Pais = $country;
            }
        }

        return $user;
    }

    public function getUserByEmail(string $email, string $db_country)
    {
        
        $user = Usuario::on($db_country)->where('Email', $email)->first();

        if(!$user){
            $user = UsuariosAdicionales::on($db_country)->where('Email', $email)->first();
            if(!$user) {
                return false;
            }
            //El usuarioadicional no tiene campo Pais, se lo agrego.
            $user->Pais = config('countries.name')[$db_country];
            $user->IDUsuario = $user->IDUsuarioAdicional;
        }

        return $user;
    }


    public function userExists($request, $country, $email)
    {
        $user = Usuario::on($request->input('country'))->where('Email', $email)->where("Pais", $country)->first();

    	if(!$user){
            $user = UsuariosAdicionales::on($request->input('country'))->where('Email', $email)->first();
            if(!$user) {
                return false;
            } else {
                $parent_user = Usuario::on($request->input('country'))->where('IDUsuario', $user->IDUsuario)->where("Pais", $country)->first();
                if(!$parent_user)
                {
                    return false;
                }
            }
        }

        return $user;
    }

    public function mailValidated(string $user_id, string $country_db)
    {   
        $country = config('countries.name');
        
        $user = Usuario::on($country_db)->where('IDUsuario', $user_id)->where("Pais", $country)->first();
        
    	if(!$user){
            $user = UsuariosAdicionales::on($country_db)->where('IDUsuarioAdicional', $user_id)->first();
            if(!$user) {
                return false;
            } else {
                $parent_user = Usuario::on($country_db)->where('IDUsuario', $user_id)->where("Pais", $country)->first();
                if(!$parent_user)
                {
                    return false;
                }
            }
        }

        return isset($user->usuarioconfirmacion) ? $user->usuarioconfirmacion->Confirmacion : true;
    }


    public function mailExists(string $email, string $db_country)
    {   
        if(!in_array($db_country, config('app.countries')))
        {
            $db_country = config('countries.name_reverse')[$db_country];
        }
        
        $user = Usuario::on($db_country)->where('Email', $email)->first();

        if(!$user){
            $user = UsuariosAdicionales::on($db_country)->where('Email', $email)->first();
        }

        return $user ? true : false;
    }


    public function validateDailyAttemps($user)
    {

        $user_confirmation = $user->usuarioconfirmacion;
        $confirmation_send_date = $user->usuarioconfirmacion->FechaEnvio;
        $attemps = $user->usuarioconfirmacion->Intentos;

        if (strtotime($confirmation_send_date) > strtotime(-$_ENV['EMAIL_CODE_VALIDITY_TIME'] . ' hours', strtotime(date('Y-m-d H:i:s'))))
        {
            if ((int) $attemps < $_ENV['RETRIES_CONFIRMATION'])
            {
                $validation = true;
            }
            else
            {
                $validation = false;
            }
        } else {
            $user_confirmation->update(['Intentos' => 0]);
            $validation = true;
        }


        return $validation;
    }


}
