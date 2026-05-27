import React from 'react';
import { CKEditor } from '@ckeditor/ckeditor5-react';
import ClassicEditor from '@ckeditor/ckeditor5-build-classic';

export default function DescriptionEditor({ description, handleEditorChange, t }) {
    return (
        <div className="md:col-span-2">
            <label className="block text-sm font-medium text-gray-700 mb-2">{t('productForm.description')}</label>
            <div className="prose-sm ck-editor-wrapper">
                <CKEditor
                    editor={ClassicEditor}
                    data={description}
                    onChange={handleEditorChange}
                    config={{
                        toolbar: ['heading', '|', 'bold', 'italic', 'link', 'bulletedList', 'numberedList', 'blockQuote', 'undo', 'redo'],
                        placeholder: t('productForm.descriptionPlaceholder')
                    }}
                />
            </div>
        </div>
    );
}
