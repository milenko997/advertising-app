import { useRef, useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import ImageUpload from '@/Components/ImageUpload';
import PasswordRequirements from '@/Components/PasswordRequirements';

const inputClass = 'w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 dark:bg-neutral-700 dark:border-neutral-600 dark:text-neutral-100 dark:placeholder-neutral-400';

export default function ProfileShow({ user }) {
    const cp = user.company_profile || {};

    const { data, setData, post, processing, errors, recentlySuccessful } = useForm({
        _method: 'PUT',
        account_type: user.account_type || 'personal',
        name: user.name,
        email: user.email,
        phone: user.phone ?? '',
        avatar: null,
        remove_avatar: '0',
        company_name: cp.company_name || '',
        pib: cp.pib || '',
        maticni_broj: cp.maticni_broj || '',
        address: cp.address || '',
        city: cp.city || '',
        website: cp.website || '',
        email_current_password: '',
    });

    const emailChanged = data.email.trim().toLowerCase() !== (user.email || '').toLowerCase();

    const isCompany = data.account_type === 'company';

    const [previewUrl, setPreviewUrl] = useState(
        user.avatar ? `/storage/${user.avatar}` : null
    );
    const [avatarError, setAvatarError] = useState(null);

    const { data: pwData, setData: setPwData, post: postPw, processing: pwProcessing, errors: pwErrors, recentlySuccessful: pwSuccess } = useForm({
        _method: 'PUT',
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const [showDeleteModal, setShowDeleteModal] = useState(false);
    const { data: delData, setData: setDelData, delete: deleteAccount, processing: delProcessing, errors: delErrors, reset: resetDel } = useForm({ password: '' });

    const openDeleteModal = () => { resetDel(); setShowDeleteModal(true); };
    const closeDeleteModal = () => setShowDeleteModal(false);

    const submitDelete = (e) => {
        e.preventDefault();
        deleteAccount('/profil', { onError: () => {} });
    };

    const handleAvatarChange = (file) => {
        setData('avatar', file);
        setData('remove_avatar', '0');
        setPreviewUrl(URL.createObjectURL(file));
    };

    const removeAvatar = () => {
        setData(d => ({ ...d, avatar: null, remove_avatar: '1' }));
        setPreviewUrl(null);
    };

    const handleName = (e) => {
        const cleaned = e.target.value
            .replace(/[^a-zA-ZđĐšŠčČćĆžŽ \-']/g, '')
            .slice(0, 50);
        setData('name', cleaned);
    };

    const handlePhone = (e) => {
        setData('phone', e.target.value.replace(/[^\d+\s\-().]/g, ''));
    };

    const submitProfile = (e) => {
        e.preventDefault();
        post('/profil');
    };

    const submitPassword = (e) => {
        e.preventDefault();
        postPw('/profil/lozinka');
    };

    return (
        <AppLayout>
            <Head title="Moj profil"><meta name="robots" content="noindex, nofollow" /></Head>
            <div id="page-profile" className="py-4 sm:py-8">
                <div className="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                    <div className="mb-2">
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-neutral-100">Moj profil</h1>
                        <p className="text-sm text-gray-500 dark:text-neutral-400 mt-0.5">Upravljajte podacima naloga i bezbednosnim podešavanjima.</p>
                    </div>

                    {/* Profile Information */}
                    <div id="section-profile-info" className="bg-white dark:bg-neutral-800 rounded-xl border border-gray-200 dark:border-neutral-700 shadow-sm p-6">
                        <h3 className="text-base font-semibold text-gray-900 dark:text-neutral-100 mb-5">Podaci profila</h3>

                        {recentlySuccessful && (
                            <div className="mb-4 bg-green-50 dark:bg-emerald-900/20 border border-green-200 dark:border-emerald-800 text-green-700 dark:text-emerald-300 rounded-lg px-4 py-3 text-sm">
                                Profil je uspešno ažuriran.
                            </div>
                        )}

                        <form onSubmit={submitProfile}>
                            {/* Account type switcher */}
                            <div className="mb-6">
                                <label className="block text-sm font-medium text-gray-700 dark:text-neutral-300 mb-1">Tip naloga</label>
                                <div className="flex rounded-lg border border-gray-300 dark:border-neutral-600 overflow-hidden">
                                    <button
                                        type="button"
                                        onClick={() => setData('account_type', 'personal')}
                                        className={`flex-1 py-2 px-4 text-sm font-medium transition-colors ${
                                            !isCompany
                                                ? 'bg-orange-600 text-white'
                                                : 'bg-white dark:bg-neutral-700 text-gray-600 dark:text-neutral-400 hover:bg-gray-50 dark:hover:bg-neutral-600'
                                        }`}
                                    >
                                        Privatno lice
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setData('account_type', 'company')}
                                        className={`flex-1 py-2 px-4 text-sm font-medium transition-colors ${
                                            isCompany
                                                ? 'bg-orange-600 text-white'
                                                : 'bg-white dark:bg-neutral-700 text-gray-600 dark:text-neutral-400 hover:bg-gray-50 dark:hover:bg-neutral-600'
                                        }`}
                                    >
                                        Firma
                                    </button>
                                </div>
                            </div>

                            {/* Avatar */}
                            <div className="flex items-center gap-5 mb-6">
                                <div className="shrink-0">
                                    {previewUrl ? (
                                        <img
                                            src={previewUrl}
                                            alt={user.name}
                                            className="w-20 h-20 rounded-full object-cover border-2 border-gray-200 dark:border-neutral-700"
                                        />
                                    ) : (
                                        <div className="w-20 h-20 rounded-full bg-orange-100 flex items-center justify-center border-2 border-gray-200 dark:border-neutral-700">
                                            <span className="text-3xl font-bold text-orange-600">
                                                {user.name.charAt(0).toUpperCase()}
                                            </span>
                                        </div>
                                    )}
                                </div>
                                <div className="flex flex-col gap-2">
                                    <label className="cursor-pointer inline-flex items-center gap-2 px-3 py-2.5 text-sm font-medium bg-white dark:bg-neutral-700 border border-gray-300 dark:border-neutral-600 rounded-lg hover:bg-gray-50 dark:hover:bg-neutral-600 transition w-fit min-h-[44px] text-gray-700 dark:text-neutral-300">
                                        <svg className="w-4 h-4 text-gray-500 dark:text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                        </svg>
                                        Otpremi sliku
                                        <AvatarInput onFile={handleAvatarChange} onError={setAvatarError} />
                                    </label>
                                    {(user.avatar || previewUrl) && (
                                        <button
                                            type="button"
                                            onClick={removeAvatar}
                                            className="inline-flex items-center gap-1.5 py-2 text-sm text-red-500 hover:text-red-700 w-fit min-h-[44px]"
                                        >
                                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                            Ukloni sliku
                                        </button>
                                    )}
                                    <p className="text-xs text-gray-400 dark:text-neutral-500">JPEG, PNG, GIF, WEBP — maks. 4 MB</p>
                                    {avatarError && <p className="text-xs text-red-600">{avatarError}</p>}
                                </div>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                                <div>
                                    <label className="block text-sm font-medium text-gray-700 dark:text-neutral-300 mb-1">{isCompany ? 'Ime kontakt osobe' : 'Ime i prezime'}</label>
                                    <input
                                        type="text"
                                        value={data.name}
                                        onChange={handleName}
                                        required
                                        minLength={2}
                                        maxLength={50}
                                        className="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 dark:bg-neutral-700 dark:border-neutral-600 dark:text-neutral-100 dark:placeholder-neutral-400"
                                    />
                                    {errors.name && <p className="mt-1 text-xs text-red-600">{errors.name}</p>}
                                </div>
                                <div>
                                    <label className="block text-sm font-medium text-gray-700 dark:text-neutral-300 mb-1">Email adresa</label>
                                    <input
                                        type="email"
                                        value={data.email}
                                        onChange={e => setData('email', e.target.value)}
                                        required
                                        className="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 dark:bg-neutral-700 dark:border-neutral-600 dark:text-neutral-100 dark:placeholder-neutral-400"
                                    />
                                    {errors.email && <p className="mt-1 text-xs text-red-600">{errors.email}</p>}
                                </div>
                                {emailChanged && (
                                    <div className="sm:col-span-2">
                                        <label htmlFor="email-current-password" className="block text-sm font-medium text-gray-700 dark:text-neutral-300 mb-1">
                                            Trenutna lozinka <span className="font-normal text-gray-400 dark:text-neutral-500">(potrebna za promenu emaila)</span>
                                        </label>
                                        <input
                                            id="email-current-password"
                                            type="password"
                                            value={data.email_current_password}
                                            onChange={e => setData('email_current_password', e.target.value)}
                                            required
                                            autoComplete="current-password"
                                            className="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 dark:bg-neutral-700 dark:border-neutral-600 dark:text-neutral-100 dark:placeholder-neutral-400"
                                        />
                                        {errors.email_current_password && <p className="mt-1 text-xs text-red-600">{errors.email_current_password}</p>}
                                        <p className="mt-1 text-xs text-gray-500 dark:text-neutral-400">Na novu adresu poslaćemo link za potvrdu.</p>
                                    </div>
                                )}
                            </div>

                            <div className="mb-5">
                                <label className="block text-sm font-medium text-gray-700 dark:text-neutral-300 mb-1">Broj telefona</label>
                                <input
                                    type="tel"
                                    value={data.phone}
                                    onChange={handlePhone}
                                    placeholder="+381 62 123 4567"
                                    maxLength={20}
                                    className={inputClass}
                                />
                                <p className="mt-1 text-xs text-gray-400 dark:text-neutral-500">Samo cifre, razmaci, +, -, ( )</p>
                                {errors.phone && <p className="mt-1 text-xs text-red-600">{errors.phone}</p>}
                            </div>

                            {/* Company fields */}
                            {isCompany && (
                                <div className="mb-5 space-y-4">
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 dark:text-neutral-300 mb-1">Naziv firme</label>
                                        <input
                                            type="text"
                                            value={data.company_name}
                                            onChange={e => setData('company_name', e.target.value)}
                                            required
                                            maxLength={255}
                                            placeholder="Naziv firme d.o.o."
                                            className={inputClass}
                                        />
                                        {errors.company_name && <p className="mt-1 text-xs text-red-600">{errors.company_name}</p>}
                                    </div>

                                    <div className="grid grid-cols-2 gap-3">
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 dark:text-neutral-300 mb-1">PIB</label>
                                            <input
                                                type="text"
                                                value={data.pib}
                                                inputMode="numeric"
                                                onChange={e => setData('pib', e.target.value.replace(/\D/g, '').slice(0, 9))}
                                                required
                                                maxLength={20}
                                                placeholder="9 cifara"
                                                className={inputClass}
                                            />
                                            {errors.pib && <p className="mt-1 text-xs text-red-600">{errors.pib}</p>}
                                        </div>
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 dark:text-neutral-300 mb-1">Matični broj</label>
                                            <input
                                                type="text"
                                                value={data.maticni_broj}
                                                inputMode="numeric"
                                                onChange={e => setData('maticni_broj', e.target.value.replace(/\D/g, '').slice(0, 8))}
                                                required
                                                maxLength={20}
                                                placeholder="8 cifara"
                                                className={inputClass}
                                            />
                                            {errors.maticni_broj && <p className="mt-1 text-xs text-red-600">{errors.maticni_broj}</p>}
                                        </div>
                                    </div>

                                    <div className="grid grid-cols-2 gap-3">
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 dark:text-neutral-300 mb-1">Adresa</label>
                                            <input
                                                type="text"
                                                value={data.address}
                                                onChange={e => setData('address', e.target.value)}
                                                required
                                                maxLength={255}
                                                placeholder="Ulica i broj"
                                                className={inputClass}
                                            />
                                            {errors.address && <p className="mt-1 text-xs text-red-600">{errors.address}</p>}
                                        </div>
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 dark:text-neutral-300 mb-1">Grad</label>
                                            <input
                                                type="text"
                                                value={data.city}
                                                onChange={e => setData('city', e.target.value)}
                                                required
                                                maxLength={100}
                                                placeholder="Beograd"
                                                className={inputClass}
                                            />
                                            {errors.city && <p className="mt-1 text-xs text-red-600">{errors.city}</p>}
                                        </div>
                                    </div>

                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 dark:text-neutral-300 mb-1">
                                            Website <span className="font-normal text-gray-400 dark:text-neutral-500">(opciono)</span>
                                        </label>
                                        <input
                                            type="text" inputMode="url"
                                            value={data.website}
                                            onChange={e => setData('website', e.target.value)}
                                            maxLength={255}
                                            placeholder="www.firma.rs"
                                            className={inputClass}
                                        />
                                        {errors.website && <p className="mt-1 text-xs text-red-600">{errors.website}</p>}
                                    </div>
                                </div>
                            )}

                            <button
                                type="submit"
                                disabled={processing}
                                className="px-5 py-2 bg-orange-600 text-white text-sm font-medium rounded-lg hover:bg-orange-700 disabled:opacity-50 transition"
                            >
                                Sačuvaj izmene
                            </button>
                        </form>
                    </div>

                    {/* Change Password */}
                    <div id="section-profile-password" className="bg-white dark:bg-neutral-800 rounded-xl border border-gray-200 dark:border-neutral-700 shadow-sm p-6">
                        <h3 className="text-base font-semibold text-gray-900 dark:text-neutral-100 mb-5">Promena lozinke</h3>

                        {pwSuccess && (
                            <div className="mb-4 bg-green-50 dark:bg-emerald-900/20 border border-green-200 dark:border-emerald-800 text-green-700 dark:text-emerald-300 rounded-lg px-4 py-3 text-sm">
                                Lozinka je uspešno promenjena.
                            </div>
                        )}

                        <form onSubmit={submitPassword} className="space-y-4">
                            <div>
                                <label className="block text-sm font-medium text-gray-700 dark:text-neutral-300 mb-1">Trenutna lozinka</label>
                                <input
                                    type="password"
                                    value={pwData.current_password}
                                    onChange={e => setPwData('current_password', e.target.value)}
                                    required autoComplete="current-password"
                                    className="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 dark:bg-neutral-700 dark:border-neutral-600 dark:text-neutral-100"
                                />
                                {pwErrors.current_password && <p className="mt-1 text-xs text-red-600">{pwErrors.current_password}</p>}
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-gray-700 dark:text-neutral-300 mb-1">Nova lozinka</label>
                                <input
                                    type="password"
                                    value={pwData.password}
                                    onChange={e => setPwData('password', e.target.value)}
                                    required autoComplete="new-password" minLength={10}
                                    className="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 dark:bg-neutral-700 dark:border-neutral-600 dark:text-neutral-100"
                                />
                                <PasswordRequirements value={pwData.password} />
                                {pwErrors.password && <p className="mt-1 text-xs text-red-600">{pwErrors.password}</p>}
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-gray-700 dark:text-neutral-300 mb-1">Potvrda nove lozinke</label>
                                <input
                                    type="password"
                                    value={pwData.password_confirmation}
                                    onChange={e => setPwData('password_confirmation', e.target.value)}
                                    required autoComplete="new-password"
                                    className="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 dark:bg-neutral-700 dark:border-neutral-600 dark:text-neutral-100"
                                />
                            </div>
                            <button
                                type="submit"
                                disabled={pwProcessing}
                                className="px-5 py-2 bg-orange-600 text-white text-sm font-medium rounded-lg hover:bg-orange-700 disabled:opacity-50 transition"
                            >
                                Promeni lozinku
                            </button>
                        </form>
                    </div>

                    {/* Delete Account */}
                    <div id="section-delete-account" className="bg-white dark:bg-neutral-800 rounded-xl border border-red-200 dark:border-red-900/50 shadow-sm p-6">
                        <h3 className="text-base font-semibold text-gray-900 dark:text-neutral-100 mb-1">Brisanje naloga</h3>
                        <p className="text-sm text-gray-500 dark:text-neutral-400 mb-4">
                            Trajno brisanje naloga ukloniće sve vaše podatke, oglase i slike. Ova radnja se ne može poništiti.
                        </p>
                        <button
                            type="button"
                            onClick={openDeleteModal}
                            className="px-5 py-2 bg-red-600 text-white text-sm font-medium rounded-lg hover:bg-red-700 transition"
                        >
                            Obrišite nalog
                        </button>
                    </div>

                </div>
            </div>

            {/* Delete confirmation modal */}
            {showDeleteModal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
                    <div className="absolute inset-0 bg-black/50" onClick={closeDeleteModal} />
                    <div className="relative bg-white dark:bg-neutral-800 rounded-xl shadow-xl w-full max-w-md p-6">
                        <h2 className="text-lg font-semibold text-gray-900 dark:text-neutral-100 mb-2">Potvrdite brisanje naloga</h2>
                        <p className="text-sm text-gray-500 dark:text-neutral-400 mb-5">
                            Unesite lozinku da biste potvrdili trajno brisanje naloga. Svi vaši oglasi, slike i podaci biće nepovratno obrisani.
                        </p>
                        <form onSubmit={submitDelete} className="space-y-4">
                            <div>
                                <label className="block text-sm font-medium text-gray-700 dark:text-neutral-300 mb-1">Lozinka</label>
                                <input
                                    type="password"
                                    value={delData.password}
                                    onChange={e => setDelData('password', e.target.value)}
                                    required
                                    autoFocus
                                    autoComplete="current-password"
                                    className="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-500 dark:bg-neutral-700 dark:border-neutral-600 dark:text-neutral-100"
                                />
                                {delErrors.delete_password && <p className="mt-1 text-xs text-red-600">{delErrors.delete_password}</p>}
                            </div>
                            <div className="flex justify-end gap-3 pt-1">
                                <button
                                    type="button"
                                    onClick={closeDeleteModal}
                                    className="px-4 py-2 text-sm font-medium text-gray-700 dark:text-neutral-300 bg-white dark:bg-neutral-700 border border-gray-300 dark:border-neutral-600 rounded-lg hover:bg-gray-50 dark:hover:bg-neutral-600 transition"
                                >
                                    Otkaži
                                </button>
                                <button
                                    type="submit"
                                    disabled={delProcessing}
                                    className="px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-lg hover:bg-red-700 disabled:opacity-50 transition"
                                >
                                    {delProcessing ? 'Brisanje...' : 'Obrišite nalog'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}

function AvatarInput({ onFile, onError }) {
    const compress = (file) =>
        new Promise((resolve) => {
            const reader = new FileReader();
            reader.onload = (e) => {
                const img = new Image();
                img.onload = () => {
                    const canvas = document.createElement('canvas');
                    let w = img.width, h = img.height;
                    if (w > 1920) { h = Math.round(h * 1920 / w); w = 1920; }
                    canvas.width = w; canvas.height = h;
                    canvas.getContext('2d').drawImage(img, 0, 0, w, h);
                    const MAX = 1.8 * 1024 * 1024;
                    let q = 0.85;
                    (function attempt() {
                        canvas.toBlob((blob) => {
                            if (blob.size > MAX && q > 0.2) { q = Math.round((q - 0.1) * 10) / 10; attempt(); }
                            else resolve(new File([blob], file.name.replace(/\.[^.]+$/, '.jpg'), { type: 'image/jpeg' }));
                        }, 'image/jpeg', q);
                    })();
                };
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);
        });

    const ALLOWED = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    const handle = async (e) => {
        const file = e.target.files[0];
        if (!file) return;
        if (!ALLOWED.includes(file.type)) {
            onError('Nepodržan format slike. Dozvoljeni formati: JPEG, PNG, GIF, WEBP.');
            e.target.value = '';
            return;
        }
        onError(null);
        const ready = file.size > 1.8 * 1024 * 1024 ? await compress(file) : file;
        onFile(ready);
        e.target.value = '';
    };

    return (
        <input type="file" accept="image/*" className="hidden" onChange={handle} />
    );
}
