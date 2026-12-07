@component('mail::message')
# Email adresa je promenjena

Zdravo **{{ $displayName }}**,

Email adresa Vašeg naloga na platformi Transporteri je upravo promenjena na **{{ $newEmail }}**. Obaveštenja i linkovi za prijavu ubuduće stižu na novu adresu.

@component('mail::panel')
**Niste Vi izvršili ovu promenu?**
Odmah nas kontaktirajte kako bismo zaštitili Vaš nalog.
@endcomponent

Za hitne slučajeve, dostupni smo na:
**info@transporteri.rs** · **+381 69 583 3352**

Srdačan pozdrav,

**Tim Transporteri**
@endcomponent
