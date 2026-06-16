import React, { useState } from 'react';
import Swal from 'sweetalert2';
import { CKEditor } from '@ckeditor/ckeditor5-react';
import ClassicEditor from '@ckeditor/ckeditor5-build-classic';
import { apiRequest } from '../../services/api';

export default function PostComposer({locale, t, onCreated}){
    const [image, setImage] = useState(null);
    const [content, setContent] = useState('');
    const [saving, setSaving] = useState(false);
    const [previewUrl, setPreviewUrl] = useState(null);

    const handleImageChange = (e) =>{
        const file = e.target.files?.[0] || null;

        setImage(file);
        setPreviewUrl(file ? URL.createObjectURL(file) : null);
    }

    const handleSubmit = async (e) => {
        e.preventDefault();

        const formData = new FormData();
        formData.append('content', content);

        if (image){
            formData.append('image', image);
        }

        setSaving(true);

        try{
            const response = await apiRequest(`/api/${locale}/posts`, {
                method: 'POST',
                body: formData,
            });

            setContent('');
            setImage(null);
            setPreviewUrl(null);

            onCreated?.(response.data);

            Swal.fire({
                title: t('common.success'),
                text: 'Post created successfully.',
                icon: 'success',
                timer: 1200,
                showConfirmButton: false,
            })

        } catch (error) {
            Swal.fire(t('common.error'), error.message || t('common.error'), 'error');
        } finally {
            setSaving(false);
        }
    };

    return (
        <form onSubmit={handleSubmit} className="overflow-hidden rounded-3xl border border-gray-100 bg-white p-5 shadow-xl shadow-gray-200/60">
            <div className="mb-4 overflow-hidden rounded-2xl border border-gray-100">
                <CKEditor
                    editor={ClassicEditor}
                    data={content}
                    onChange={(_, editor) => {
                        setContent(editor.getData());
                    }}
                ></CKEditor>
            </div>

            {previewUrl && (
                <div className="mb-4 overflow-hidden rounded-2xl border border-gray-100 bg-gray-50">
                    <img src={previewUrl} className="max-h-80 w-full object-cover"/>
                </div>
            )}

            <div className="flex flex-wrap items-center justify-between gap-3">
                <label className="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-bold text-gray-700 shadow-sm transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-700">
                    <span>Upload image</span>
                    <input 
                        type="file"
                        accept='image/*'
                        onChange={handleImageChange}
                        className='hidden'
                    ></input>
                </label>

                <button
                    type="submit"
                    disabled={saving}
                    className="rounded-xl bg-blue-600 px-6 py-3 text-sm font-black text-white shadow-lg shadow-blue-200 transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {saving ? 'Posting...' : 'Post'}
                </button>
            </div>
        </form>
    )
}
