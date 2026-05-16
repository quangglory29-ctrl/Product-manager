import React, { useEffect, useMemo, useState } from 'react';
import Swal from 'sweetalert2';
import { apiRequest, extractErrorMessages } from '../../../services/api';

export default function UserManagement({ locale = 'vi', t }) {
    const [users, setUsers] = useState([]);
    const [roles, setRoles] = useState([]);
    const [loading, setLoading] = useState(true);
    const [page, setPage] = useState(1);
    const [pagination, setPagination] = useState({ current_page: 1, last_page: 1 });
    const [editingUser, setEditingUser] = useState(null);
    const [formData, setFormData] = useState({
        first_name: '',
        last_name: '',
        email: '',
        role: '',
    });

    const roleOptions = useMemo(() => roles.map((role) => role.name), [roles]);

    const fetchUsers = async (nextPage = 1) => {
        setLoading(true);
        try {
            const response = await apiRequest(`/api/${locale}/admin/users?page=${nextPage}`);
            setUsers(Array.isArray(response.data) ? response.data : []);
            setPagination(response.pagination || { current_page: 1, last_page: 1 });
        } catch {
            Swal.fire(t('common.error'), t('users.loadFailed'), 'error');
        } finally {
            setLoading(false);
        }
    };

    const fetchRoles = async () => {
        try {
            const response = await apiRequest(`/api/${locale}/admin/roles-permissions`);
            setRoles(Array.isArray(response.data?.roles) ? response.data.roles : []);
        } catch {
            setRoles([]);
        }
    };

    useEffect(() => {
        fetchUsers(page);
    }, [page, locale]);

    useEffect(() => {
        fetchRoles();
    }, [locale]);

    const handleDelete = async (user) => {
        const confirm = await Swal.fire({
            title: t('users.deleteTitle'),
            text: t('users.deleteText', { name: user.name }),
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: t('common.delete'),
            cancelButtonText: t('common.cancel'),
        });

        if (!confirm.isConfirmed) {
            return;
        }

        try {
            await apiRequest(`/api/${locale}/admin/users/${user.id}`, { method: 'DELETE' });
            Swal.fire(t('common.success'), t('users.deleteSuccess'), 'success');
            fetchUsers(page);
        } catch (error) {
            const messages = extractErrorMessages(error);
            Swal.fire(t('common.error'), messages.join('<br>'), 'error');
        }
    };

    const openEdit = (user) => {
        const primaryRole = Array.isArray(user.roles) && user.roles.includes('Admin')
            ? 'Admin'
            : Array.isArray(user.roles) && user.roles.length
                ? user.roles[0]
                : '';

        setEditingUser(user);
        setFormData({
            first_name: user.first_name || '',
            last_name: user.last_name || '',
            email: user.email || '',
            role: primaryRole,
        });
    };

    const handleUpdate = async (event) => {
        event.preventDefault();
        if (!editingUser) {
            return;
        }

        try {
            await apiRequest(`/api/${locale}/admin/users/${editingUser.id}`, {
                method: 'PUT',
                body: JSON.stringify(formData),
            });
            Swal.fire(t('common.success'), t('users.updateSuccess'), 'success');
            setEditingUser(null);
            fetchUsers(page);
        } catch (error) {
            const messages = extractErrorMessages(error);
            Swal.fire(t('common.error'), messages.join('<br>'), 'error');
        }
    };

    if (loading) {
        return <div className="text-center py-10">{t('common.loading')}</div>;
    }

    return (
        <div className="container mx-auto px-4 py-8 max-w-6xl">
            <h1 className="text-3xl font-bold mb-6">{t('users.title')}</h1>

            <div className="bg-white border rounded-lg overflow-hidden">
                <table className="w-full">
                    <thead className="bg-gray-50">
                        <tr>
                            <th className="text-left px-4 py-3">{t('users.name')}</th>
                            <th className="text-left px-4 py-3">{t('users.email')}</th>
                            <th className="text-left px-4 py-3">{t('users.role')}</th>
                            <th className="text-left px-4 py-3">{t('users.actions')}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {users.map((user) => (
                            <tr key={user.id} className="border-t">
                                <td className="px-4 py-3">{user.name}</td>
                                <td className="px-4 py-3">{user.email}</td>
                                <td className="px-4 py-3">{Array.isArray(user.roles) && user.roles.length > 0 ? user.roles.join(', ') : t('users.notAssigned')}</td>
                                <td className="px-4 py-3 space-x-2">
                                    <button onClick={() => openEdit(user)} className="px-3 py-1 bg-blue-600 text-white rounded">
                                        {t('common.edit')}
                                    </button>
                                    <button onClick={() => handleDelete(user)} className="px-3 py-1 bg-red-600 text-white rounded">
                                        {t('common.delete')}
                                    </button>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            <div className="flex gap-2 mt-4">
                <button disabled={page <= 1} onClick={() => setPage((prev) => Math.max(1, prev - 1))} className="px-3 py-1 border rounded disabled:opacity-50">
                    {t('common.previous')}
                </button>
                <span className="px-2 py-1">{t('users.page', { current: pagination.current_page, last: pagination.last_page })}</span>
                <button disabled={page >= pagination.last_page} onClick={() => setPage((prev) => prev + 1)} className="px-3 py-1 border rounded disabled:opacity-50">
                    {t('common.next')}
                </button>
            </div>

            {editingUser && (
                <div className="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                    <div className="bg-white rounded-xl shadow-xl w-full max-w-lg">
                        <form onSubmit={handleUpdate} className="p-6 space-y-4">
                            <h2 className="text-xl font-bold">{t('users.editTitle')}</h2>
                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-2">
                                    {t('profile.firstName')} <span className="text-red-500">*</span>
                                </label>
                                <input value={formData.first_name} onChange={(event) => setFormData((prev) => ({ ...prev, first_name: event.target.value }))} className="w-full border rounded px-3 py-2" placeholder={t('profile.firstName')} required />
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-2">
                                    {t('profile.lastName')} <span className="text-red-500">*</span>
                                </label>
                                <input value={formData.last_name} onChange={(event) => setFormData((prev) => ({ ...prev, last_name: event.target.value }))} className="w-full border rounded px-3 py-2" placeholder={t('profile.lastName')} required />
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-2">
                                    {t('users.email')} <span className="text-red-500">*</span>
                                </label>
                                <input type="email" value={formData.email} onChange={(event) => setFormData((prev) => ({ ...prev, email: event.target.value }))} className="w-full border rounded px-3 py-2" placeholder={t('users.email')} required />
                            </div>

                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-2">{t('users.role')} <span className="text-red-500">*</span></label>
                                <select value={formData.role} onChange={(event) => setFormData((prev) => ({ ...prev, role: event.target.value }))} className="w-full border rounded px-3 py-2" required>
                                    <option value="">{t('users.selectRole')}</option>
                                    {roleOptions.map((roleName) => (
                                        <option key={roleName} value={roleName}>
                                            {roleName}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div className="flex justify-end gap-2">
                                <button type="button" onClick={() => setEditingUser(null)} className="px-4 py-2 border rounded">
                                    {t('common.cancel')}
                                </button>
                                <button type="submit" className="px-4 py-2 bg-blue-600 text-white rounded">
                                    {t('common.save')}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </div>
    );
}
