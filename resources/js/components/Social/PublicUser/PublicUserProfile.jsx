import React from 'react';

const fields = [
    { label: 'Name', key: 'name' },
    { label: 'Email', key: 'email' },
    { label: 'First name', key: 'first_name' },
    { label: 'Last name', key: 'last_name' },
    { label: 'Birthday', key: 'birthday' },
    { label: 'Phone', key: 'phone' },
    { label: 'Hometown', key: 'hometown' },
];

export function PublicUserProfile({ user }) {
    return (
        <div className="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <div className="mb-6">
                <h2 className="text-2xl font-black text-slate-950">Profile</h2>
                <p className="mt-1 text-sm text-slate-500">{'Th\u00f4ng tin c\u00f4ng khai c\u1ee7a ng\u01b0\u1eddi d\u00f9ng'}</p>
            </div>

            <div className="grid gap-4 sm:grid-cols-2">
                {fields.map((field) => (
                    <div key={field.key} className="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                        <div className="text-xs font-black uppercase tracking-wide text-slate-400">{field.label}</div>
                        <div className="mt-2 text-sm font-semibold text-slate-800">{user[field.key] || '-'}</div>
                    </div>
                ))}
            </div>
        </div>
    );
}
