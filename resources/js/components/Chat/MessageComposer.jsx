import React, { useState } from 'react';
import Swal from 'sweetalert2';
import { apiRequest } from '../../services/api';

export default function MessageComposer({ locale, t, friend, onSent, onTyping }) {
    const [body, setBody] = useState('');
    const [image, setImage] = useState(null);
    const [saving, setSaving] = useState(false);

    const send = async (event) => {
        event.preventDefault();

        if (!body.trim() && !image) {
            return;
        }

        const formData = new FormData();

        if (body.trim()) {
            formData.append('body', body.trim());
        }

        if (image) {
            formData.append('image', image);
        }

        setSaving(true);

        try {
            const response = await apiRequest(`/api/${locale}/conversations/${friend.public_token}/messages`, {
                method: 'POST',
                body: formData,
            });

            setBody('');
            setImage(null);
            onSent?.(response.data);
        } catch (error) {
            Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
        } finally {
            setSaving(false);
        }
    };

    return (
        <form onSubmit={send} className="border-t border-gray-100 p-3">
            {image && (
                <div className="mb-2 flex items-center justify-between rounded-xl bg-gray-50 px-3 py-2 text-sm">
                    <span className="truncate">{image.name}</span>
                    <button type="button" onClick={() => setImage(null)} className="font-bold text-red-600">
                        {'Xóa'}
                    </button>
                </div>
            )}

            <div className="flex items-center gap-2">
                <label className="cursor-pointer rounded-lg border border-gray-200 px-3 py-2 text-sm font-bold">
                    📷
                    <input
                        type="file"
                        accept="image/*"
                        className="hidden"
                        onChange={(event) => {
                            setImage(event.target.files?.[0] || null);
                            setBody('');
                        }}
                    />
                </label>

                <input
                    value={body}
                    onChange={(event) => {
                        setBody(event.target.value);
                        if (event.target.value.trim()) {
                            setImage(null);
                        }
                        onTyping?.();
                    }}
                    placeholder="Aa"
                    className="flex-1 rounded-xl border border-gray-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                />

                <button
                    type="submit"
                    disabled={saving}
                    className="rounded-xl bg-blue-600 px-4 py-2 text-sm font-black text-white disabled:opacity-60"
                >
                    {'Gửi'}
                </button>
            </div>
        </form>
    );
}