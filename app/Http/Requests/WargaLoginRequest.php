<?php
declare(strict_types=1);
namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

final class WargaLoginRequest extends FormRequest
{
    protected $redirectRoute = 'warga.login';
    public function authorize(): bool { return true; }
    public function validationData(): array { return $this->isJson() ? $this->json()->all() : $this->request->all(); }
    public function rules(): array
    {
        return [
            'nik'=>['bail','required','string','regex:/\A[0-9]{16}\z/'],
            'password'=>['required','string','max:255'],
        ];
    }
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException($this->expectsJson()
            ? response()->json(['message'=>'Data masuk tidak valid.','errors'=>$validator->errors()],422)
            : redirect()->route('warga.login')->withErrors($validator));
    }
}
