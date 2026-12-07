<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use App\Rules\ValidPib;

class CompanyProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'company_name',
        'pib',
        'maticni_broj',
        'address',
        'city',
        'website',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Validation rules shared by registration and profile update.
     */
    public static function validationRules(?int $ignoreUserId = null): array
    {
        $uniquePib = Rule::unique('company_profiles', 'pib');
        if ($ignoreUserId) {
            $uniquePib->where(fn ($q) => $q->where('user_id', '!=', $ignoreUserId));
        }

        return [
            'company_name' => ['required', 'string', 'min:2', 'max:255', 'regex:/[\pL\pN]/u'],
            'pib'          => ['required', 'string', new ValidPib, $uniquePib],
            'maticni_broj' => ['required', 'string', 'digits:8'],
            'address'      => ['required', 'string', 'max:255'],
            'city'         => ['required', 'string', 'max:100'],
            'website'      => ['nullable', 'string', 'max:255', 'url:http,https'],
        ];
    }

    public static function validationMessages(): array
    {
        return [
            'company_name.regex' => 'Naziv firme mora sadržati slova ili brojeve.',
            'pib.unique'         => 'Firma sa ovim PIB-om je već registrovana. Ako je to vaša firma, kontaktirajte nas.',
            'maticni_broj.digits' => 'Matični broj mora imati tačno 8 cifara.',
            'website.url'        => 'Unesite ispravnu adresu sajta, npr. www.firma.rs',
        ];
    }

    /**
     * Strip spaces/dashes from numeric IDs and add https:// to a bare website,
     * so "101 670 560" and "www.firma.rs" are accepted.
     */
    public static function normalizeInput(array $input): array
    {
        foreach (['pib', 'maticni_broj'] as $key) {
            if (isset($input[$key]) && is_string($input[$key])) {
                $input[$key] = preg_replace('/[\s\-.]/', '', $input[$key]);
            }
        }

        $website = isset($input['website']) && is_string($input['website']) ? trim($input['website']) : '';
        if ($website !== '' && ! preg_match('#^https?://#i', $website)) {
            $website = 'https://' . $website;
        }
        $input['website'] = $website !== '' ? $website : null;

        foreach (['company_name', 'address', 'city'] as $key) {
            if (isset($input[$key]) && is_string($input[$key])) {
                $input[$key] = trim($input[$key]);
            }
        }

        return $input;
    }
}
