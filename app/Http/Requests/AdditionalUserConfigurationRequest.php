<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Http\Services\JwtService;
use App\Models\UsuariosAdicionales;
use App\Models\UsuariosEmpresa;
use App\Exceptions\ContabiliumException;

class AdditionalUserConfigurationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'additionalId' => [
                'required',
                'integer',
                'min:1',
                function ($attribute, $value, $fail) {
                    $this->validateAdditionalUserBelongsToParentAndChild($value, $fail);
                },
            ],
            'userType' => 'required|string|in:B,C',
            'configuration' => 'required|array|min:1',
            'configuration.*.widgetName' => 'required|string',
            'configuration.*.enabled' => 'required|boolean',
        ];
    }

    /**
     * Valida que el usuario adicional pertenece al usuario padre y al usuario hijo
     *
     * @param int $additionalUserId
     * @param \Closure $fail
     * @return void
     */
    protected function validateAdditionalUserBelongsToParentAndChild($additionalUserId, $fail)
    {
        try {
            $jwtService = new JwtService();
            $jwtDecode = $jwtService->decode($this->header('Authorization'));
            
            $loggedUserId = (int) $jwtDecode->userId;
            $parentId = isset($jwtDecode->parent_id) ? (int) $jwtDecode->parent_id : null;
            $country = $jwtDecode->country ?? 'ar';

            // Determinar si el usuario logueado es padre o hijo
            $isChildUser = $parentId !== null;
            $parentUserId = $isChildUser ? $parentId : $loggedUserId;
            $childUserId = $isChildUser ? $loggedUserId : null;

            // Validar que el usuario adicional existe y pertenece al usuario padre
            $additionalUser = UsuariosAdicionales::on($country)
                ->where('IDUsuarioAdicional', $additionalUserId)
                ->where('IDUsuario', $parentUserId)
                ->where('Activo', true)
                ->first();

            if (!$additionalUser) {
                throw new ContabiliumException('ADDITIONAL_USER_NOT_BELONGS_TO_PARENT');
            }

            // Si el usuario logueado es un usuario hijo, validar que el usuario adicional está relacionado con él
            if ($isChildUser && $childUserId !== null) {
                $userCompany = UsuariosEmpresa::on($country)
                    ->where('IDUsuarioAdicional', $additionalUserId)
                    ->where('IDUsuario', $childUserId)
                    ->first();

                if (!$userCompany) {
                    throw new ContabiliumException('ADDITIONAL_USER_NOT_RELATED_TO_CHILD');
                }
            }
        } catch (ContabiliumException $e) {
            throw $e;
        } catch (\Exception $e) {
            $fail('Error al validar el usuario adicional: ' . $e->getMessage());
        }
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'error' => 'Validation failed',
            'messages' => $validator->errors()
        ], 400));
    }
}

