import React, { useEffect, useState } from 'react';
import { apiRequest, extractErrorMessages } from '../../services/api';

export default function RolePermissionManager({ locale = 'vi', onBack }) {
    const [roles, setRoles] = useState([]);
    const [permissions, setPermissions] = useState([]);
    const [selectedPermissions, setSelectedPermissions] = useState({});
    const [loading, setLoading] = useState(true);
    const [savingRole, setSavingRole] = useState('');
    const [message, setMessage] = useState('');
    const [error, setError] = useState('');
    const [errorDetails, setErrorDetails] = useState([]);

    const fetchRolesPermissions = async () => {
        setLoading(true);
        setError('');
        setErrorDetails([]);

        try {
            const response = await apiRequest(`/web-api/V1/${locale}/admin/roles-permissions`);

            const rolesData = response.data.roles || [];
            const permissionsData = response.data.permissions || [];

            setRoles(rolesData);
            setPermissions(permissionsData);

            const initialSelected = {};

            rolesData.forEach((role) => {
                initialSelected[role.name] = role.permissions || [];
            });

            setSelectedPermissions(initialSelected);
        } catch (err) {
            setError(err.message || 'Cannot load roles and permissions.');
            setErrorDetails(extractErrorMessages(err));
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        fetchRolesPermissions();
    }, []);

    const isChecked = (roleName, permission) => {
        return selectedPermissions[roleName]?.includes(permission) || false;
    };

    const handleToggle = (roleName, permission) => {
        setSelectedPermissions((current) => {
            const currentPermissions = current[roleName] || [];
            const exists = currentPermissions.includes(permission);

            return {
                ...current,
                [roleName]: exists
                    ? currentPermissions.filter((item) => item !== permission)
                    : [...currentPermissions, permission],
            };
        });
    };

    const handleSave = async (roleName) => {
        setSavingRole(roleName);
        setMessage('');
        setError('');
        setErrorDetails([]);

        try {
            const response = await apiRequest(`/web-api/V1/${locale}/admin/roles/${roleName}/permissions`, {
                method: 'PUT',
                body: JSON.stringify({
                    permissions: selectedPermissions[roleName] || [],
                }),
            });

            setMessage(response.message || `${roleName} permissions updated successfully.`);
            await fetchRolesPermissions();
        } catch (err) {
            setError(err.message || 'Cannot update role permissions.');
            setErrorDetails(extractErrorMessages(err));
        } finally {
            setSavingRole('');
        }
    };

    if (loading) {
        return <p>Loading roles and permissions...</p>;
    }

    return (
        <div className="mx-auto mt-8 max-w-5xl rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <div className="mb-5 flex items-center justify-between">
                <h2 className="text-2xl font-semibold text-gray-800">
                    Role Permission Management
                </h2>

                {onBack && (
                    <button
                        type="button"
                        onClick={onBack}
                        className="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"
                    >
                        Back
                    </button>
                )}
            </div>

            {message && (
                <p className="mb-4 rounded-md bg-green-50 px-3 py-2 text-sm text-green-700">
                    {message}
                </p>
            )}

            {error && (
                <p className="mb-4 rounded-md bg-red-50 px-3 py-2 text-sm text-red-600">
                    {error}
                </p>
            )}

            {!!errorDetails.length && (
                <div className="mb-4 rounded-md bg-red-50 px-3 py-2 text-sm text-red-700">
                    {errorDetails.map((message, index) => (
                        <p key={`${message}-${index}`}>{message}</p>
                    ))}
                </div>
            )}

            <div className="space-y-6">
                {roles.map((role) => (
                    <div
                        key={role.name}
                        className="rounded-lg border border-gray-200 p-4"
                    >
                        <div className="mb-4 flex items-center justify-between">
                            <h3 className="text-lg font-semibold text-gray-800">
                                {role.name}
                            </h3>

                            <button
                                type="button"
                                disabled={savingRole === role.name}
                                onClick={() => handleSave(role.name)}
                                className="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700 disabled:bg-blue-300"
                            >
                                {savingRole === role.name ? 'Saving...' : 'Save'}
                            </button>
                        </div>

                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            {permissions.map((permission) => (
                                <label
                                    key={`${role.name}-${permission}`}
                                    className="flex items-center gap-2 rounded-md border border-gray-200 px-3 py-2 text-sm"
                                >
                                    <input
                                        type="checkbox"
                                        checked={isChecked(role.name, permission)}
                                        onChange={() => handleToggle(role.name, permission)}
                                    />
                                    <span>{permission}</span>
                                </label>
                            ))}
                        </div>
                    </div>
                ))}
            </div>
        </div>
    );
}
