<?php

namespace App\Rules\Receipt;

use App\Models\UsuariosAdicionales;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Contracts\Validation\Rule;

class ValidAdditionalUserRule implements Rule
{

    public function __construct(private readonly int $userId, private readonly ?int $receiptId)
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

        if (!JWTAuth::isAditional() && empty(JWTAuth::user()->IDUsuarioPadre)) {
            return UsuariosAdicionales::query()
                ->where('IDUsuarioAdicional', $value)
                ->where('IDUsuario', $this->userId)
                ->where('Activo', 1)
                ->exists();
        }

        $additionalUser = UsuariosAdicionales::query()
            ->where('Activo', 1)
            ->where('IDUsuarioAdicional',JWTAuth::aditionalId())
            ->first();

        if ($additionalUser->Tipo === 'A') {
            return true;
        }

        return UsuariosAdicionales::query()
            ->join(
                'UsuariosEmpresa as ue',
                'ue.IDUsuarioAdicional',
                '=',
                'UsuariosAdicionales.IDUsuarioAdicional'
            )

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

            // Permisos (solo personalizados)
            ->leftJoin(
                'PermisosUsuariosAdicionales as pua',
                'pua.IDUsuarioAdicional',
                '=',
                'UsuariosAdicionales.IDUsuarioAdicional'
            )
            ->leftJoin('Permisos as p', 'p.IDPermiso', '=', 'pua.IDPermiso')

            ->where('UsuariosAdicionales.IDUsuarioAdicional', $value)
            ->where('UsuariosAdicionales.Activo', 1)

            // SOLO EMPRESA HIJA
            ->where('ue.IDUsuario', $this->userId)

            // =============================
            // VALIDACIÓN DE PERMISOS
            // =============================
            ->where(function ($query) {

                // ---------
                // TIPO A
                // ---------
                $query->where('UsuariosAdicionales.Tipo', 'A')

                    // ---------
                    // TIPO B
                    // ---------
                    ->orWhere(function ($q) {
                        $q->where('UsuariosAdicionales.Tipo', 'B')
                            ->where('r.Nombre', 'Clientes y ventas');
                    })

                    // ---------
                    // TIPO C
                    // ---------
                    ->orWhere(function ($q) {
                        $q->where('UsuariosAdicionales.Tipo', 'C')
                            ->where('r_p.Nombre', 'Clientes y ventas')
                            ->where(function ($perm) {
                                $perm->when(
                                    !empty($this->receiptId),
                                    // SI hay receiptId → permiso EDIT
                                    fn ($q) => $q->where(
                                        'p.Alcance',
                                        'Edit:Clientes y ventas:comprobantese:Modificar ventas'
                                    ),
                                    // SI NO hay receiptId → permiso CREATE
                                    fn ($q) => $q->where(
                                        'p.Alcance',
                                        'Create:Clientes y ventas:comprobantes:Crear ventas'
                                    )
                                );
                            })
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
