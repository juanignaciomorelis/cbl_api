<?php

namespace App\Rules\Receipt;

use App\Models\UsuariosAdicionales;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Facades\DB;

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

        if ($additionalUser?->Tipo === 'A') {
            return true;
        }

        return UsuariosAdicionales::query()
            ->leftJoin('UsuariosEmpresa as ue', function ($join) {
                $join->on('ue.IDUsuarioAdicional', '=', 'UsuariosAdicionales.IDUsuarioAdicional')
                    ->where(function ($q) {
                        // Empresa hija
                        $q->where('ue.IDUsuario', $this->userId)
                            // O empresa padre (si existe IDUsuarioPadre)
                            ->orWhereExists(function ($subQuery) {
                                $subQuery->selectRaw('1')
                                    ->from('Usuarios as u')
                                    ->whereColumn('u.IDUsuario', 'ue.IDUsuario')
                                    ->whereColumn('u.IDUsuario', DB::raw(
                                        '(SELECT IDUsuarioPadre FROM Usuarios WHERE IDUsuario = ' . $this->userId . ')'
                                    ));
                            });
                    });
            })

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
            // Validar que el vendedor pertenece a la empresa actual o empresa padre
            ->where(function ($q) {
                $q->where('UsuariosAdicionales.IDUsuario', $this->userId)
                    ->orWhereExists(function ($subQuery) {
                        $subQuery->selectRaw('1')
                            ->from('Usuarios as u')
                            ->where('u.IDUsuario', $this->userId)
                            ->whereColumn('UsuariosAdicionales.IDUsuario', 'u.IDUsuarioPadre');
                    });
            })

            // =============================
            // VALIDACIÓN DE PERMISOS
            // =============================
            ->where(function ($query) {
                $query->whereIn('UsuariosAdicionales.Tipo', ['A', 'T'])
                    ->orWhere(function ($q) {
                        $q->where('UsuariosAdicionales.Tipo', 'B')
                            ->where('r.Nombre', 'Clientes y ventas');
                    })
                    ->orWhere(function ($q) {
                        $q->where('UsuariosAdicionales.Tipo', 'C')
                            ->where(function ($subQ) {
                                $subQ->where('r_p.Nombre', 'Clientes y ventas')
                                    ->where(function ($perm) {
                                        $perm->when(
                                            !empty($this->receiptId),
                                            fn ($q) => $q->where(
                                                'p.Alcance',
                                                'Edit:Clientes y ventas:comprobantese:Modificar ventas'
                                            ),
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
                    // Excepción: Permitir asignar vendedores sin roles si es empresa padre/hija
                    ->orWhereExists(function ($subQuery) {
                        $subQuery->selectRaw('1')
                            ->from('Usuarios as u')
                            ->where('u.IDUsuario', $this->userId)
                            ->where(function ($q) {
                                // Si el usuario actual tiene padre O es padre de alguien
                                $q->whereNotNull('u.IDUsuarioPadre')
                                    ->orWhereExists(function ($hijo) {
                                        $hijo->selectRaw('1')
                                            ->from('Usuarios as u_hijo')
                                            ->whereColumn('u_hijo.IDUsuarioPadre', 'u.IDUsuario');
                                    });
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
