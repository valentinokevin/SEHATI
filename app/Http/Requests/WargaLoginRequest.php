<?php
declare(strict_types=1);
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Route activation requires trim/flash protection in bootstrap/app.php. */
final class WargaLoginRequest extends FormRequest
{
    protected $redirectRoute = 'warga.login';

    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'nik'=>['bail','required','string','regex:/\A[0-9]{16}\z/'],
            'password'=>['required','string','max:255'],
        ];
    }
}
