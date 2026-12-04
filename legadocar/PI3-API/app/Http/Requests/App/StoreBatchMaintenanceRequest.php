<?php

namespace App\Http\Requests\App;

use App\Models\ServiceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBatchMaintenanceRequest extends FormRequest
{
    /**
     * Cache local dos tipos de serviço para reutilizar em rules() e attributes().
     *
     * @var array|null
     */
    protected ?array $loadedServiceTypes = null;

    /**
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array[]
     */
    public function rules(): array
    {
        $rules = [
            'vehicle_id'                     => ['required', 'exists:vehicles,id'],
            'maintenances'                   => ['required', 'array', 'min:1'],
            'maintenances.*.service_type_id' => ['required', 'exists:service_types,id'],
            'maintenances.*.description'     => ['nullable', 'string', 'max:500'],
            'maintenances.*.cost'            => ['required', 'numeric', 'min:0'],
            'maintenances.*.service_date'    => ['required', 'date'],
            'maintenances.*.mileage'         => ['required', 'integer', 'min:0'],
            'maintenances.*.payload'         => ['nullable', 'array'],
        ];

        $serviceTypes = $this->getServiceTypes();

        foreach ($this->input('maintenances', []) as $index => $item) {
            $serviceTypeId = $item['service_type_id'] ?? null;

            if (!$serviceTypeId || !isset($serviceTypes[$serviceTypeId])) {
                continue;
            }

            $serviceType = $serviceTypes[$serviceTypeId];
            $fieldsByName = $serviceType->fields->keyBy('name');

            foreach ($serviceType->fields as $field) {
                $fieldKey = "maintenances.{$index}.payload.{$field->name}";
                $rules[$fieldKey] = $this->resolveRulesForField($field, $index, $fieldsByName);
            }
        }

        return $rules;
    }

    /**
     * @return array|string[]
     */
    public function attributes(): array
    {
        $attributes = [
            'vehicle_id'                     => 'veículo',
            'maintenances'                   => 'manutenções',
            'maintenances.*.service_type_id' => 'tipo de serviço',
            'maintenances.*.description'     => 'descrição',
            'maintenances.*.cost'            => 'custo da manutenção',
            'maintenances.*.service_date'    => 'data do serviço',
            'maintenances.*.mileage'         => 'quilometragem',
            'maintenances.*.payload'         => 'informações do serviço',
        ];

        $serviceTypes = $this->getServiceTypes();

        foreach ($this->input('maintenances', []) as $index => $item) {
            $serviceTypeId = $item['service_type_id'] ?? null;

            if (!$serviceTypeId || !isset($serviceTypes[$serviceTypeId])) {
                continue;
            }

            $serviceType = $serviceTypes[$serviceTypeId];

            foreach ($serviceType->fields as $field) {
                $itemNumber = $index + 1;
                $attributes["maintenances.{$index}.payload.{$field->name}"] = "{$field->display_name} (Item {$itemNumber})";
            }
        }

        return $attributes;
    }

    /**
     * @param $field
     * @param int $index
     * @param $fieldsByName
     *
     * @return array
     */
    protected function resolveRulesForField($field, int $index, $fieldsByName): array
    {
        $fieldRules = [];

        if ($field->required) {
            $fieldRules[] = 'required';
        } elseif (!empty($field->required_if_field_filled) && isset($fieldsByName[$field->required_if_field_filled])) {
            $fieldRules[] = 'nullable';

            $parentField = $fieldsByName[$field->required_if_field_filled];
            $parentFieldKey = "maintenances.{$index}.payload.{$parentField->name}";

            if ($parentField->field_type === 'boolean') {
                $fieldRules[] = "required_if:{$parentFieldKey},true,1";
            } else {
                $fieldRules[] = "required_with:{$parentFieldKey}";
            }
        } else {
            $fieldRules[] = 'nullable';
        }

        match ($field->field_type) {
            'number', 'numeric', 'decimal', 'currency' => $fieldRules[] = 'numeric',
            'integer'                                  => $fieldRules[] = 'integer',
            'boolean'                                  => $fieldRules[] = 'boolean',
            'date'                                     => $fieldRules[] = 'date',
            'checkbox'                                 => array_push($fieldRules, 'array'),
            'select', 'radio'                          => array_push(
                $fieldRules,
                'string',
                Rule::in(is_array($field->options) ? $field->options : [])
            ),
            'textarea'                                 => array_push($fieldRules, 'string', 'max:1000'),
            default                                    => array_push($fieldRules, 'string', 'max:255'),
        };

        return $fieldRules;
    }

    /**
     * @return array
     */
    protected function getServiceTypes(): array
    {
        if ($this->loadedServiceTypes !== null) {
            return $this->loadedServiceTypes;
        }

        $typeIds = collect($this->input('maintenances', []))
            ->pluck('service_type_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($typeIds)) {
            return $this->loadedServiceTypes = [];
        }

        return $this->loadedServiceTypes = ServiceType::with([
            'fields' => fn($query) => $query->where('is_active', true)->orderBy('order')
        ])
            ->whereIn('id', $typeIds)
            ->get()
            ->keyBy('id')
            ->all();
    }

    /**
     * @return string[]
     */
    public function messages(): array
    {
        return [
            'vehicle_id.exists'                      => 'O veículo selecionado não foi encontrado.',
            'maintenances.*.service_type_id.exists'  => 'O tipo de serviço selecionado é inválido.',
            'maintenances.*.cost.min'                => 'O custo não pode ser negativo.',
            'maintenances.*.mileage.min'             => 'A quilometragem não pode ser negativa.',
            'maintenances.*.payload.*.required_if'   => 'O campo :attribute é obrigatório quando o campo relacionado estiver marcado.',
            'maintenances.*.payload.*.required_with' => 'O campo :attribute é obrigatório quando o campo relacionado estiver preenchido.',
        ];
    }
}
