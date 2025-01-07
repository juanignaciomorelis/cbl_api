<?php

namespace App\Http\Requests;

use App\Domain\Validation\ReceiptValidationInterface;
use App\Domain\Validation\ReceiptValidationStrategyFactory;
use App\Exceptions\ValidationErrorProcessingException;
use App\Models\Usuario;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\InventariosRepository;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class ReceiptRequest extends FormRequest
{

    private ReceiptValidationInterface $validationStrategy;

    private Usuario $user;

    public function __construct(array $query = [], array $request = [], array $attributes = [], array $cookies = [], array $files = [], array $server = [], $content = null)
    {
        parent::__construct($query, $request, $attributes, $cookies, $files, $server, $content);
        $this->user = JWTAuth::user();
        $this->validationStrategy = ReceiptValidationStrategyFactory::create($this->user, JWTAuth::emailJwt(), JWTAuth::country(), JWTAuth::planEndDate());
    }

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        /*if (app()->environment('testing')) {
            return true;
        }

        if ($this->filled('type')) {
            return $this->validationStrategy->validateUserReceiptType(ReceiptTypeEnum::from($this->input('type')));
        }*/
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $data = $this->only($this->getFields());
        $data['id'] = $this->route('receipt');
        $data['inventory_id'] = $this->input('inventory_id') ?? (new InventariosRepository())
            ->getInventoryByUserAndDefault($this->user->id);
        return $this->validationStrategy->getRules($data);
    }

    /**
     * Retrieve the messages from the validation strategy.
     *
     * @return array
     */
    public function messages(): array
    {
        return $this->validationStrategy->getMessages();
    }

    /**
     * Retrieve the attributes from the validation strategy.
     *
     * @return array
     */
    public function attributes(): array
    {
        return $this->validationStrategy->getAttributes();
    }

    /**
     * @throws ValidationErrorProcessingException
     */
    protected function failedValidation(Validator $validator)
    {
        throw new ValidationErrorProcessingException($validator);
    }

    /**
     * Obtener los campos requeridos para construir el payload.
     *
     * @return array
     */
    public function getFields(): array
    {
        return [
            'user_id',
            'sales_point_id',
            'person_id',
            'recipient_type',
            'mode',
            'channel',
            'type',
            'receipt_date',
            'expiration_date',
            'total_net_amount',
            'total_gross_amount',
            'number',
            'type_concept',
            'sent',
            'balance',
            'amount_not_recorded',
            'vat_perception',
            'perception_iibb',
            'currency_id',
            'exchange_rate',
            'apply_perception_rg5329',
            'high_date',
            'process_date',
            'sales_condition_id',
            'sales_condition',
            'attributes',
            'cae',
            'cae_date',
            'error',
            'send_date',
            'shipping_error',
            'received_date',
            'observations',
            'jurisdiction_id',
            'user_high',
            'user_modify',
            'sale_integration_id',
            'integration_id',
            'inventory_id',
            'remittance_number',
            'purchase_order_number',
            'additional_user_id',
            'commission',
            'sales_order_id',
            'associated_receipt',
            'date_service_since',
            'date_service_to',
            'external_ref',
            'pos_origin_id',
            'modification_date',
            'seller_id',
            'vat_perception_rg53293',
            'vat_perception_rg532915',
            'afip_observations',
            'fceMiPYME',
            'items',
            'taxes',
            'person',
        ];
    }
}
