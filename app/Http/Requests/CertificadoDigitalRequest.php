<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\Uf;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/**
 * Envio do certificado A1 (.pfx/.p12) com a senha. A leitura do arquivo é feita no CertificadoDigitalService.
 */
final class CertificadoDigitalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'certificado' => ['required', 'file', 'extensions:pfx,p12', 'max:50'],
            'senha' => ['required', 'string', 'max:100'],
            'uf' => ['required', Rule::enum(Uf::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'certificado' => 'certificado',
            'uf' => 'UF',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'certificado.extensions' => 'Envie o arquivo do certificado A1 (.pfx ou .p12).',
        ];
    }

    public function conteudo(): string
    {
        /** @var UploadedFile $arquivo */
        $arquivo = $this->file('certificado');

        return (string) $arquivo->get();
    }

    public function senha(): string
    {
        return $this->string('senha')->toString();
    }

    public function uf(): Uf
    {
        /** @var Uf */
        return $this->enum('uf', Uf::class);
    }
}
