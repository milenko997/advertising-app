import { Head, useForm, Link, usePage, router } from '@inertiajs/react';
import { useState, useRef } from 'react';
import AppLayout from '@/Layouts/AppLayout';
import VerifiedBadge from '@/Components/VerifiedBadge';

export default function CustomersEdit({ customer }) {
    const { auth } = usePage().props;
    const isSuperAdmin = auth.user?.isSuperAdmin ?? false;

    const { data, setData, post, processing, errors } = useForm({
        _method:       'PUT',
        name:          customer.name,
        email:         customer.email,
        role:          customer.role,
        phone:         customer.phone ?? '',
        avatar:        null,
        remove_avatar: false,
    });

    const [preview, setPreview] = useState(
        customer.avatar ? `/storage/${customer.avatar}` : null
    );
    const fileRef = useRef(null);
    const [verifying, setVerifying] = useState(false);
    const company = customer.company;

    const toggleVerification = () => {
        const question = company.verified_at
            ? 'Ukloniti oznaku verifikovane firme?'
            : 'Da li ste proverili naziv, PIB i matični broj u registru APR-a?';
        if (!window.confirm(question)) return;
        router.patch(`/admin/korisnici/${customer.slug}/verifikacija`, {}, {
            preserveScroll: true,
            onStart: () => setVerifying(true),
            onFinish: () => setVerifying(false),
        });
    };

    const submit = (e) => {
        e.preventDefault();
        post(`/admin/korisnici/${customer.slug}`, { forceFormData: true });
    };

    const handleFileChange = (e) => {
        const file = e.target.files[0];
        if (!file) return;
        setData(d => ({ ...d, avatar: file, remove_avatar: false }));
        setPreview(URL.createObjectURL(file));
    };

    const handleRemoveAvatar = () => {
        setData(d => ({ ...d, avatar: null, remove_avatar: true }));
        setPreview(null);
        if (fileRef.current) fileRef.current.value = '';
    };

    return (
        <AppLayout>
            <Head title="Izmeni korisnika | Admin" />
            <div id="page-admin-edit-customer" className="py-8">
                <div className="max-w-xl mx-auto px-4 sm:px-6 lg:px-8">

                    {/* Page header */}
                    <div className="flex items-center justify-between mb-6">
                        <div>
                            <h1 className="text-xl font-bold text-gray-900 dark:text-neutral-100">Izmeni korisnika</h1>
                            <p className="text-sm text-gray-500 dark:text-neutral-400 mt-0.5">{customer.name}</p>
                        </div>
                        <Link href="/admin/korisnici" className="text-sm text-gray-500 dark:text-neutral-400 hover:text-gray-700 dark:hover:text-gray-300 transition-colors">
                            ← Nazad
                        </Link>
                    </div>

                    <div className="bg-white dark:bg-neutral-800 rounded-xl border border-gray-200 dark:border-neutral-700 shadow-sm p-6">
                        <form onSubmit={submit} className="space-y-5">

                            {/* Avatar */}
                            <div>
                                <label className="block text-sm font-medium text-gray-700 dark:text-neutral-300 mb-2">Profilna slika</label>
                                <div className="flex items-center gap-4">
                                    <div className="w-16 h-16 rounded-full overflow-hidden bg-gray-100 dark:bg-neutral-700 border border-gray-200 dark:border-neutral-600 flex items-center justify-center shrink-0">
                                        {preview ? (
                                            <img src={preview} alt="Avatar" className="w-full h-full object-cover" />
                                        ) : (
                                            <svg className="w-8 h-8 text-gray-300 dark:text-neutral-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.5} d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                            </svg>
                                        )}
                                    </div>
                                    <div className="flex flex-col gap-1.5">
                                        <button
                                            type="button"
                                            onClick={() => fileRef.current?.click()}
                                            className="text-sm px-3 py-1.5 border border-gray-300 dark:border-neutral-600 rounded-lg hover:bg-gray-50 dark:hover:bg-neutral-700 transition text-gray-700 dark:text-neutral-300"
                                        >
                                            Odaberi sliku
                                        </button>
                                        {preview && (
                                            <button
                                                type="button"
                                                onClick={handleRemoveAvatar}
                                                className="text-sm px-3 py-1.5 border border-red-200 rounded-lg text-red-600 hover:bg-red-50 transition"
                                            >
                                                Ukloni sliku
                                            </button>
                                        )}
                                    </div>
                                </div>
                                <input
                                    type="file"
                                    accept="image/jpeg,image/png,image/jpg,image/gif,image/webp"
                                    ref={fileRef}
                                    onChange={handleFileChange}
                                    className="hidden"
                                />
                                {errors.avatar && <p className="mt-1 text-xs text-red-600">{errors.avatar}</p>}
                            </div>

                            {/* Name */}
                            <div>
                                <label className="block text-sm font-medium text-gray-700 dark:text-neutral-300 mb-1">Ime</label>
                                <input
                                    type="text"
                                    value={data.name}
                                    onChange={e => setData('name', e.target.value)}
                                    required
                                    className="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent dark:bg-neutral-700 dark:border-neutral-600 dark:text-neutral-100 dark:placeholder-neutral-400"
                                />
                                {errors.name && <p className="mt-1 text-xs text-red-600">{errors.name}</p>}
                            </div>

                            {/* Email */}
                            <div>
                                <label className="block text-sm font-medium text-gray-700 dark:text-neutral-300 mb-1">Email adresa</label>
                                <input
                                    type="email"
                                    value={data.email}
                                    onChange={e => setData('email', e.target.value)}
                                    required
                                    className="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent dark:bg-neutral-700 dark:border-neutral-600 dark:text-neutral-100 dark:placeholder-neutral-400"
                                />
                                {errors.email && <p className="mt-1 text-xs text-red-600">{errors.email}</p>}
                            </div>

                            {/* Phone */}
                            <div>
                                <label className="block text-sm font-medium text-gray-700 dark:text-neutral-300 mb-1">Telefon</label>
                                <input
                                    type="text"
                                    value={data.phone}
                                    onChange={e => setData('phone', e.target.value)}
                                    placeholder="+381 60 123 4567"
                                    className="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent dark:bg-neutral-700 dark:border-neutral-600 dark:text-neutral-100 dark:placeholder-neutral-400"
                                />
                                {errors.phone && <p className="mt-1 text-xs text-red-600">{errors.phone}</p>}
                            </div>

                            {/* Role — only super admins can change this */}
                            {isSuperAdmin ? (
                                <div>
                                    <label className="block text-sm font-medium text-gray-700 dark:text-neutral-300 mb-1">Uloga</label>
                                    <select
                                        value={data.role}
                                        onChange={e => setData('role', e.target.value)}
                                        className="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent dark:bg-neutral-700 dark:border-neutral-600 dark:text-neutral-100 dark:placeholder-neutral-400"
                                    >
                                        <option value="customer">Korisnik</option>
                                        <option value="admin">Admin</option>
                                    </select>
                                    {errors.role && <p className="mt-1 text-xs text-red-600">{errors.role}</p>}
                                </div>
                            ) : (
                                <input type="hidden" name="role" value={data.role} />
                            )}

                            <div className="flex items-center gap-3 pt-1">
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="px-5 py-2 bg-orange-600 text-white text-sm font-medium rounded-lg hover:bg-orange-700 disabled:opacity-50 transition"
                                >
                                    Sačuvaj izmene
                                </button>
                                <Link href="/admin/korisnici" className="text-sm text-gray-500 dark:text-neutral-400 hover:text-gray-700 dark:hover:text-gray-300">
                                    Otkaži
                                </Link>
                            </div>
                        </form>
                    </div>

                    {company && (
                        <div className="mt-6 bg-white dark:bg-neutral-800 rounded-xl border border-gray-200 dark:border-neutral-700 shadow-sm p-6">
                            <div className="flex items-start justify-between gap-3 mb-4">
                                <div>
                                    <h2 className="text-base font-semibold text-gray-900 dark:text-neutral-100">Podaci o firmi</h2>
                                    <p className="text-xs text-gray-500 dark:text-neutral-400 mt-0.5">
                                        {company.verified_at
                                            ? `Verifikovana ${company.verified_at}.`
                                            : 'Firma nije verifikovana.'}
                                    </p>
                                </div>
                                {company.verified_at && <VerifiedBadge />}
                            </div>

                            <dl className="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
                                {[
                                    ['Naziv firme', company.company_name],
                                    ['PIB', company.pib],
                                    ['Matični broj', company.maticni_broj],
                                    ['Grad', company.city],
                                    ['Adresa', company.address],
                                    ['Sajt', company.website],
                                ].map(([label, value]) => (
                                    <div key={label}>
                                        <dt className="text-xs text-gray-500 dark:text-neutral-400">{label}</dt>
                                        <dd className="text-gray-900 dark:text-neutral-100 break-words">{value || '-'}</dd>
                                    </div>
                                ))}
                            </dl>

                            <p className="mt-4 text-xs text-gray-500 dark:text-neutral-400">
                                Pre verifikacije proverite naziv, PIB i matični broj u registru{' '}
                                <a href="https://www.apr.gov.rs/" target="_blank" rel="noopener noreferrer" className="text-orange-600 hover:underline">APR-a</a>.
                                Ako firma kasnije promeni neki od ovih podataka, oznaka se sama uklanja.
                            </p>

                            <button
                                type="button"
                                onClick={toggleVerification}
                                disabled={verifying}
                                className={company.verified_at
                                    ? 'mt-4 px-4 py-2 text-sm font-medium rounded-lg border border-red-200 text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 disabled:opacity-50 transition'
                                    : 'mt-4 px-4 py-2 text-sm font-medium rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 disabled:opacity-50 transition'}
                            >
                                {company.verified_at ? 'Ukloni verifikaciju' : 'Označi kao verifikovanu'}
                            </button>
                        </div>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
