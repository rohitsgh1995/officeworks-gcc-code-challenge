<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Catalogue\Contracts\ProductRepository;
use App\Catalogue\Product;
use App\Enquiries\Enquiry;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use LogicException;

final class StoreEnquiryRequest extends FormRequest
{
    private ?Product $product = null;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:100', 'not_regex:/[\r\n]/'],
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{6,30}$/'],
            'message' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.not_regex' => 'The name must be on a single line.',
            'phone.regex' => 'The phone number may only contain digits, spaces, brackets, dashes and a leading +.',
        ];
    }

    /**
     * Checked after the basic rules pass so we only hit the catalogue for a well-formed id.
     *
     * @return list<Closure(Validator): void>
     */
    public function after(ProductRepository $products): array
    {
        return [
            function (Validator $validator) use ($products): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $this->product = $products->find((int) $this->input('product_id'));

                if ($this->product === null) {
                    $validator->errors()->add('product_id', 'The selected product does not exist.');
                }
            },
        ];
    }

    public function toEnquiry(): Enquiry
    {
        if ($this->product === null) {
            throw new LogicException('toEnquiry() called before the request was validated.');
        }

        return new Enquiry(
            product: $this->product,
            name: $this->validated('name'),
            email: $this->validated('email'),
            phone: $this->validated('phone'),
            message: $this->validated('message'),
        );
    }
}
