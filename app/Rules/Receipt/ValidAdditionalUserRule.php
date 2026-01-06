<?php

namespace App\Rules\Receipt;

use App\Models\UsuariosAdicionales;
use Illuminate\Contracts\Validation\Rule;

class ValidAdditionalUserRule implements Rule
{

    public function __construct(private readonly int $userId)
    {
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value): bool
    {
        if (empty($value)) {
            return true;
        }

        return UsuariosAdicionales::query()
            ->join('UsuariosEmpresa as ue', 'ue.IDUsuarioAdicional', '=', 'UsuariosAdicionales.IDUsuarioAdicional')

            // Roles estándar
            ->leftJoin(
                'RolesUsuariosAdicionales as rua',
                'rua.IDUsuarioAdicional',
                '=',
                'UsuariosAdicionales.IDUsuarioAdicional'
            )
            ->leftJoin('Roles as r', 'r.IDRol', '=', 'rua.IDRol')

            // Roles personalizados
            ->leftJoin(
                'RolesPersonalizadosUsuariosAdicionales as rp',
                'rp.IDUsuarioAdicional',
                '=',
                'UsuariosAdicionales.IDUsuarioAdicional'
            )
            ->leftJoin('Roles as r_p', 'r_p.IDRol', '=', 'rp.IDRol')
            ->leftJoin('Formularios as f', 'f.IDFormulario', '=', 'rp.IDFormulario')

            // Permisos (solo para personalizados)
            ->leftJoin(
                'PermisosUsuariosAdicionales as pua',
                'pua.IDUsuarioAdicional',
                '=',
                'UsuariosAdicionales.IDUsuarioAdicional'
            )
            ->leftJoin('Permisos as p', 'p.IDPermiso', '=', 'pua.IDPermiso')

            ->where('UsuariosAdicionales.IDUsuarioAdicional', $value)
            ->where('UsuariosAdicionales.Activo', 1)

            // padre o hija
            ->where(function ($query) {
                $query->where('UsuariosAdicionales.IDUsuario', $this->userId)
                    ->orWhere('ue.IDUsuario', $this->userId);
            })

            // lógica completa de permisos
            ->where(function ($query) {

                // Tipo A
                $query->where('UsuariosAdicionales.Tipo', 'A')

                    // Tipo B + rol estándar
                    ->orWhere(function ($q) {
                        $q->where('UsuariosAdicionales.Tipo', 'B')
                            ->where('r.Nombre', 'Clientes y ventas');
                    })

                    // Tipo C + rol personalizado + formulario + permiso
                    ->orWhere(function ($q) {
                        $q->where('UsuariosAdicionales.Tipo', 'C')
                            ->where('r_p.Nombre', 'Clientes y ventas')
                            ->where('p.Alcance', 'Create:Clientes y ventas:comprobantes:Crear ventas')
                            ->where(function ($f) {
                                $f->where('f.Nombre', 'comprobantese')
                                    ->orWhere('f.Nombre', 'presupuestose');
                            });
                    });
            })
            ->exists();
    }

    /**
     * Get the validation error message.
     *
     * @return void
     */
    public function message(): void
    {
    }
}
