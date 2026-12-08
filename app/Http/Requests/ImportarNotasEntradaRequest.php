<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * Upload manual de XML de NF-e de compra (vários arquivos de uma vez).
 */
final class ImportarNotasEntradaRequest extends FormRequest
{
    public const int MAX_ARQUIVOS = 50;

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
            'arquivos' => ['required', 'array', 'min:1', 'max:'.self::MAX_ARQUIVOS],
            'arquivos.*' => ['required', 'file', 'extensions:xml', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'arquivos.required' => 'Escolha pelo menos um arquivo XML.',
            'arquivos.max' => 'Envie no máximo '.self::MAX_ARQUIVOS.' arquivos por vez.',
            'arquivos.*.extensions' => 'Envie só arquivos XML de NF-e (.xml).',
            'arquivos.*.max' => 'Cada XML pode ter no máximo 2 MB.',
        ];
    }

    /**
     * @return list<array{nome: string, conteudo: string}>
     */
    public function arquivos(): array
    {
        /** @var list<UploadedFile> $arquivos */
        $arquivos = $this->file('arquivos', []);

        return array_map(fn (UploadedFile $arquivo): array => [
            'nome' => $arquivo->getClientOriginalName(),
            'conteudo' => (string) $arquivo->get(),
        ], $arquivos);
    }
}
