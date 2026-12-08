<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\ClienteFormData;
use App\Enums\ClienteStatus;
use App\Enums\Uf;
use App\Models\Cliente;
use App\Rules\Cep;
use App\Rules\CpfCnpj;
use App\Rules\Telefone;
use App\Support\Documento;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validação de criação e edição de clientes. A autorização fica na ClientePolicy
 * (chamada no controller), não aqui.
 */
final class ClienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Remove máscaras antes de validar, para que regras como `unique` comparem o valor limpo.
     */
    protected function prepareForValidation(): void
    {
        $digits = fn (string $key): ?string => $this->filled($key)
            ? (string) preg_replace('/\D/', '', $this->string($key)->toString())
            : null;

        $this->merge([
            'cpf_cnpj' => $this->filled('cpf_cnpj') ? Documento::clean($this->string('cpf_cnpj')->toString()) : null,
            'telefone' => $digits('telefone'),
            'cep' => $digits('cep'),
            'email' => $this->filled('email') ? $this->string('email')->trim()->lower()->toString() : null,
            'uf' => $this->filled('uf') ? $this->string('uf')->upper()->toString() : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $cliente = $this->route('cliente');

        return [
            'nome' => ['required', 'string', 'max:255'],
            'cpf_cnpj' => [
                'required',
                'string',
                new CpfCnpj,
                Rule::unique('clientes', 'cpf_cnpj')
                    ->where('user_id', $this->user()?->id)
                    ->ignore($cliente instanceof Cliente ? $cliente->id : null),
            ],
            'telefone' => ['nullable', 'string', new Telefone],
            'email' => ['nullable', 'email', 'max:255'],
            'cep' => ['nullable', 'string', new Cep],
            'logradouro' => ['nullable', 'string', 'max:255'],
            'numero' => ['nullable', 'string', 'max:20'],
            'complemento' => ['nullable', 'string', 'max:255'],
            'bairro' => ['nullable', 'string', 'max:255'],
            'cidade' => ['nullable', 'string', 'max:255'],
            'uf' => ['nullable', Rule::enum(Uf::class)],
            'status' => ['required', Rule::enum(ClienteStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'cpf_cnpj' => 'CPF/CNPJ',
            'cep' => 'CEP',
            'uf' => 'UF',
            'numero' => 'número',
        ];
    }

    public function toData(): ClienteFormData
    {
        return ClienteFormData::from($this->validated());
    }
}
