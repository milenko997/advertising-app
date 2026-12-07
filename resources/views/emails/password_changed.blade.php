@component('mail::message')
# Lozinka je uspešno promenjena

Zdravo **{{ $displayName }}**,

Lozinka Vašeg naloga na platformi Transporteri je upravo uspešno promenjena.

@component('mail::panel')
**Niste Vi izvršili ovu promenu?**
Ako niste Vi promenili lozinku, odmah nas kontaktirajte jer Vaš nalog može biti ugrožen.
@endcomponent

@component('mail::button', ['url' => config('app.url') . '/profil'])
Moj nalog
@endcomponent

Za hitne slučajeve, dostupni smo na:
**info@transporteri.rs** · **+381 69 583 3352**

Srdačan pozdrav,

**Tim Transporteri**
@endcomponent
