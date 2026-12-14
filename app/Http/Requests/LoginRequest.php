<?php

declare(strict_types=1);
namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class LoginRequest extends FormRequest
{
    protected $redirectRoute = 'login';
    public function authorize(): bool { return true; }
    public function validationData(): array { return $this->isJson() ? $this->json()->all() : $this->request->all(); }
    public function rules(): array { return ['email'=>['required','email','max:255'],'password'=>['required','string','max:255']]; }
    protected function failedValidation(Validator $validator): void
    {
        // Never flash an arbitrary submitted payload or query string.
        throw new HttpResponseException($this->expectsJson()
            ? response()->json(['message'=>'Data masuk tidak valid.','errors'=>$validator->errors()],422)
            : redirect()->route('login')->withErrors($validator));
    }
}
