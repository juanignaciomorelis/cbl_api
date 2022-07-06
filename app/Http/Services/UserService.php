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
            if(!$user) {
                return false;
            } else {
                $parent_user = Usuario::on($database_country)->where('IDUsuario', $user->IDUsuario)->where("Pais", $country)->first();
                if(!$parent_user)
                {
                    return false;
                }
            }
            //El usuarioadicional no tiene campo Pais, se lo agrego.
            $user->Pais = $country;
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
        }

        return $user;
    }


    public function userExists($request, $country, $email, $password)
    {
        $user = Usuario::on($request->input('country'))->where('Email', $email)->where("Pwd", $password)->where("Pais", $country)->first();

    	if(!$user){
            $user = UsuariosAdicionales::on($request->input('country'))->where('Email', $email)->where("Pwd", $password)->first();
            if(!$user) {
                return false;
            } else {
                $parent_user = Usuario::on($request->input('country'))->where('IDUsuario', $user->IDUsuario)->where("Pais", $country)->first();
                if(!$parent_user)
                {
                    return false;
                }
            }
            //El usuarioadicional no tiene campo Pais, se lo agrego.
            $user->Pais = $country;
        }

        return $user;
    }

    public function mailExists(string $email, string $db_country)
    {   
        if(!in_array($db_country, config('app.countries')))
        {
            $db_country = config('config.name_reverse')[$db_country];
        }
        
        $user = Usuario::on($db_country)->where('Email', $email)->first();

        if(!$user){
            $user = UsuariosAdicionales::on($db_country)->where('Email', $email)->first();
        }

        return $user ? true : false;
    }


}
