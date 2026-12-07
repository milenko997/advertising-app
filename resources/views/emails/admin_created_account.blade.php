@component('mail::message')
# Nalog je kreiran za Vas

Zdravo **{{ $displayName }}**,

Administrator platforme Transporteri kreirao je nalog za Vas sa email adresom **{{ $email }}**. Da biste počeli da ga koristite, postavite svoju lozinku klikom na dugme ispod.

@component('mail::button', ['url' => $setPasswordUrl])
Postavite lozinku
@endcomponent

@component('mail::panel')
Link važi **{{ config('auth.passwords.users.expire', 60) }} minuta**. Ako istekne, na stranici za prijavu izaberite **„Zaboravili ste lozinku?"** i unesite svoju email adresu.
@endcomponent

Ukoliko imate pitanja, dostupni smo na:
**info@transporteri.rs** · **+381 69 583 3352**

Srdačan pozdrav,

**Tim Transporteri**

@component('mail::subcopy')
Ukoliko ne možete kliknuti na dugme "Postavite lozinku", kopirajte i nalepite sledeći URL u Vaš pretraživač: [{{ $setPasswordUrl }}]({{ $setPasswordUrl }})
@endcomponent
@endcomponent
