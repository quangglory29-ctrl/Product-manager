import React, { useEffect, useState } from 'react';
import Swal from 'sweetalert2';
import { apiRequest, extractErrorMessages } from '../../services/api';
import { QRCodeCanvas } from 'qrcode.react';

export default function Profile({ locale = 'vi', onProfileUpdated, t }) {
    const [loading, setLoading] = useState(true);
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [isChangingPassword, setIsChangingPassword] = useState(false);
    const [profileData, setProfileData] = useState({
        first_name: '',
        last_name: '',
        birthday: '',
        phone: '',
        hometown: '',
    });
    const [passwordData, setPasswordData] = useState({
        current_password: '',
        password: '',
        password_confirmation: '',
    });
    const [avatarFile, setAvatarFile] = useState(null);
    const [avatarPreview, setAvatarPreview] = useState(null);
    const [errors, setErrors] = useState({});
    const [publicToken, setPublicToken] = useState('');
    const publicProfileUrl = publicToken ? `${window.location.origin}/${locale}/user/${publicToken}` : '';
    const fetchProfile = async () => {
        try {
            const response = await apiRequest(`/api/${locale}/profile`);
            const userData = response.data;

            setProfileData({
                first_name: userData.first_name || '',
                last_name: userData.last_name || '',
                birthday: userData.birthday || '',
                phone: userData.phone || '',
                hometown: userData.hometown || '',
            });
            setAvatarPreview(userData.avatar_url || null); 
            setPublicToken(userData.public_token || '');
            onProfileUpdated?.(userData);
        } catch {
            Swal.fire(t('common.error'), t('profile.loadFailed'), 'error');
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        fetchProfile();
    }, [locale]);

    const handleProfileChange = (event) => {
        setProfileData((prev) => ({ ...prev, [event.target.name]: event.target.value }));
        if (errors[event.target.name]) {
            setErrors((prev) => ({ ...prev, [event.target.name]: null }));
        }
    };

    const handlePasswordChange = (event) => {
        setPasswordData((prev) => ({ ...prev, [event.target.name]: event.target.value }));
        if (errors[event.target.name]) {
            setErrors((prev) => ({ ...prev, [event.target.name]: null }));
        }
    };

    const handleAvatarChange = (event) => {
        const file = event.target.files?.[0];
        if (!file) {
            return;
        }

        setAvatarFile(file);
        setAvatarPreview(URL.createObjectURL(file));
    };

    const handleProfileSubmit = async (event) => {
        event.preventDefault();
        setIsSubmitting(true);
        setErrors({});

        const formData = new FormData();
        formData.append('first_name', profileData.first_name);
        formData.append('last_name', profileData.last_name);
        formData.append('birthday', profileData.birthday || '');
        formData.append('phone', profileData.phone || '');
        formData.append('hometown', profileData.hometown || '');

        if (avatarFile) {
            formData.append('avatar', avatarFile);
        }

        try {
            const response = await apiRequest(`/api/${locale}/profile`, {
                method: 'POST',
                body: formData,
            });

            onProfileUpdated?.(response.data);
            setAvatarFile(null);
            Swal.fire(t('common.success'), t('profile.updateSuccess'), 'success');
        } catch (error) {
            if (error.status === 422 && error.errors) {
                setErrors(error.errors);
            } else {
                const messages = extractErrorMessages(error);
                Swal.fire(t('common.error'), messages.join('<br>'), 'error');
            }
        } finally {
            setIsSubmitting(false);
        }
    };

    const handlePasswordSubmit = async (event) => {
        event.preventDefault();

        if (passwordData.password.length < 8) {
            setErrors({ password: [t('common.passwordLength')] });
            return;
        }

        setIsSubmitting(true);
        setErrors({});

        try {
            await apiRequest(`/api/${locale}/profile/password`, {
                method: 'POST',
                body: JSON.stringify(passwordData),
            });

            setPasswordData({
                current_password: '',
                password: '',
                password_confirmation: '',
            });

            Swal.fire(t('common.success'), t('profile.passwordSuccess'), 'success');
        } catch (error) {
            if (error.status === 422 && error.errors) {
                setErrors(error.errors);
            } else {
                const messages = extractErrorMessages(error);
                Swal.fire(t('common.error'), messages.join('<br>'), 'error');
            }
        } finally {
            setIsSubmitting(false);
        }
    };

    if (loading) {
        return <div className="text-center py-10">{t('common.loading')}</div>;
    }

    return (
        <div className="container mx-auto px-4 py-8 max-w-4xl">
            <div className="bg-white shadow-xl border border-gray-100 overflow-hidden">
                {!isChangingPassword && (
                    <div className="p-6 border-b border-gray-100 flex items-center gap-4">
                        <div className="w-20 h-20 rounded-xl overflow-hidden bg-gray-100">
                            {avatarPreview ? <img src={avatarPreview} alt="Avatar" className="w-full h-full object-cover" /> : null}
                        </div>
                        <div>
                            <label className="inline-block px-4 py-2 bg-gray-100 rounded-lg cursor-pointer hover:bg-gray-200 transition-colors">
                                {t('profile.chooseAvatar')}
                                <input type="file" accept="image/*" className="hidden" onChange={handleAvatarChange} />
                            </label>
                        </div>
                    </div>
                )}

                <div className="p-6">
                    <div className="mb-5 flex gap-2">
                        <button className={`px-4 py-2 rounded-lg ${!isChangingPassword ? 'bg-blue-600 text-white' : 'bg-gray-100'}`} onClick={() => { setIsChangingPassword(false); setErrors({}); }}>
                            {t('profile.tabInfo')}
                        </button>
                        <button className={`px-4 py-2 rounded-lg ${isChangingPassword ? 'bg-blue-600 text-white' : 'bg-gray-100'}`} onClick={() => { setIsChangingPassword(true); setErrors({}); }}>
                            {t('profile.tabPassword')}
                        </button>
                    </div>

                    {!isChangingPassword ? (
                        <form onSubmit={handleProfileSubmit} className="space-y-4">
                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-2">
                                    {t('profile.firstName')} <span className="text-red-500">*</span>
                                </label>
                                <input name="first_name" value={profileData.first_name} onChange={handleProfileChange} className="w-full border rounded-lg px-3 py-2" placeholder={t('profile.firstName')} required />
                                {errors.first_name && (
                                    <p className="mt-1 text-sm text-red-600">{errors.first_name[0]}</p>
                                )}
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-2">
                                    {t('profile.lastName')} <span className="text-red-500">*</span>
                                </label>
                                <input name="last_name" value={profileData.last_name} onChange={handleProfileChange} className="w-full border rounded-lg px-3 py-2" placeholder={t('profile.lastName')} required />
                                {errors.last_name && (
                                    <p className="mt-1 text-sm text-red-600">{errors.last_name[0]}</p>
                                )}
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-2">
                                    {t('profile.birthday')}
                                </label>
                                <input type="date" name="birthday" value={profileData.birthday} onChange={handleProfileChange} className="w-full border rounded-lg px-3 py-2" />
                                {errors.birthday && (
                                    <p className="mt-1 text-sm text-red-600">{errors.birthday[0]}</p>
                                )}
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">
                                    {t('profile.phone')}
                                </label>
                                <input name="phone" value={profileData.phone} onChange={handleProfileChange} className="w-full border rounded-lg px-3 py-2" placeholder={t('profile.phone')} />
                                {errors.phone && (
                                    <p className="mt-1 text-sm text-red-600">{errors.phone[0]}</p>
                                )}
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">
                                    {t('profile.hometown')}
                                </label>
                                <input name="hometown" value={profileData.hometown} onChange={handleProfileChange} className="w-full border rounded-lg px-3 py-2" placeholder={t('profile.hometown')} />
                                {errors.hometown && (
                                    <p className="mt-1 text-sm text-red-600">{errors.hometown[0]}</p>
                                )}
                            </div>
                            <button type="submit" disabled={isSubmitting} className="px-5 py-2 bg-blue-600 text-white rounded-lg">
                                {isSubmitting ? t('profile.saving') : t('common.save')}
                            </button>
                        </form>
                    ) : (
                        <form onSubmit={handlePasswordSubmit} className="space-y-4">
                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">
                                    {t('profile.currentPassword')} <span className="text-red-500">*</span>
                                </label>
                                <input type="password" name="current_password" value={passwordData.current_password} onChange={handlePasswordChange} className="w-full border rounded-lg px-3 py-2" placeholder={t('profile.currentPassword')} required />
                                {errors.current_password && (
                                    <p className="mt-1 text-sm text-red-600">{errors.current_password[0]}</p>
                                )}
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">
                                    {t('profile.newPassword')} <span className="text-red-500">*</span>
                                </label>
                                <input type="password" name="password" value={passwordData.password} onChange={handlePasswordChange} className="w-full border rounded-lg px-3 py-2" placeholder={t('profile.newPassword')} required minLength={8} />
                                {errors.password && (
                                    <p className="mt-1 text-sm text-red-600">{errors.password[0]}</p>
                                )}
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">
                                    {t('profile.confirmPassword')} <span className="text-red-500">*</span>
                                </label>
                                <input type="password" name="password_confirmation" value={passwordData.password_confirmation} onChange={handlePasswordChange} className="w-full border rounded-lg px-3 py-2" placeholder={t('profile.confirmPassword')} required minLength={8} />
                                {errors.password_confirmation && (
                                    <p className="mt-1 text-sm text-red-600">{errors.password_confirmation[0]}</p>
                                )}
                            </div>
                            <button type="submit" disabled={isSubmitting} className="px-5 py-2 bg-indigo-600 text-white rounded-lg">
                                {isSubmitting ? t('profile.updating') : t('profile.tabPassword')}
                            </button>
                        </form>
                    )}
                </div>
            </div>
            <div className="mt-6 rounded-2xl border border-gray-100 bg-white p-4">
                <h3 className="mb-3 text-lg font-black text-gray-900">QR kết bạn</h3>

                {publicToken ? (
                    <>
                        <QRCodeCanvas value={publicProfileUrl} size={160} />
                        <div className="mt-3 break-all text-sm text-gray-500">{publicProfileUrl}</div>
                    </>
                ) : (
                    <div className="text-sm text-gray-500">Public token is missing.</div>
                )}
            </div>
        </div>
    );
}
