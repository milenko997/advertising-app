@component('mail::message')
# Vaš oglas uskoro ističe

Zdravo **{{ $displayName }}**,

Vaš oglas **"{{ $adTitle }}"** ističe **{{ $expiresAt }}**. Nakon isteka oglas neće biti vidljiv posetiocima platforme.

@component('mail::button', ['url' => config('app.url') . '/oglas/' . $adSlug])
Pogledajte oglas
@endcomponent

Oglas možete obnoviti na stranici **Moji oglasi** i biće aktivan još 60 dana od obnove.

Srdačan pozdrav,

**Tim Transporteri**
@endcomponent
