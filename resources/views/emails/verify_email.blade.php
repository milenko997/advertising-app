@component('mail::message')
# Potvrdite email adresu

Zdravo **{{ $displayName }}**,

Hvala što ste se registrovali na Transporteri. Da biste aktivirali nalog i mogli da postavljate oglase, potvrdite svoju email adresu klikom na dugme ispod.

@component('mail::button', ['url' => $verifyUrl])
Potvrdi email adresu
@endcomponent

@component('mail::panel')
Link važi **{{ config('auth.verification.expire', 60) }} minuta**. Ako istekne, prijavite se i zatražite novi link.

Ukoliko niste Vi napravili nalog, slobodno ignorišite ovaj email.
@endcomponent

Srdačan pozdrav,

**Tim Transporteri**

@component('mail::subcopy')
Ukoliko ne možete kliknuti na dugme "Potvrdi email adresu", kopirajte i nalepite sledeći URL u Vaš pretraživač: [{{ $verifyUrl }}]({{ $verifyUrl }})
@endcomponent
@endcomponent
