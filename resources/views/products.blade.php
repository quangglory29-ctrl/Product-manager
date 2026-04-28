<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('products.page_title') }}</title>
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
        crossorigin="anonymous"
    >
    <style>
        body {
            background: #f4f7fb;
        }

        .hero {
            background: linear-gradient(135deg, #0d6efd, #5b8def);
            color: #fff;
            border-radius: 1rem;
        }

        .product-image {
            width: 56px;
            height: 56px;
            object-fit: cover;
            border-radius: 0.75rem;
            background: #e9ecef;
        }

        .detail-image {
            width: 100%;
            max-height: 260px;
            object-fit: cover;
            border-radius: 1rem;
            background: #e9ecef;
        }

        .empty-state {
            border: 1px dashed #cbd5e1;
            border-radius: 1rem;
            background: #fff;
        }

        .color-chip {
            width: 18px;
            height: 18px;
            border-radius: 50%;
            border: 1px solid rgba(0, 0, 0, 0.12);
            display: inline-block;
            flex-shrink: 0;
        }

        .upload-dropzone {
            border: 2px dashed #cbd5e1;
            border-radius: 1rem;
            background: #f8fafc;
            padding: 1.5rem;
            text-align: center;
            transition: border-color 0.2s ease, background-color 0.2s ease;
            cursor: pointer;
        }

        .upload-dropzone.is-dragover {
            border-color: #0d6efd;
            background: #eef4ff;
        }

        .upload-preview {
            width: 100%;
            max-height: 220px;
            object-fit: cover;
            border-radius: 0.75rem;
            background: #e9ecef;
        }

        .upload-preview-wrapper {
            border: 1px solid #dee2e6;
            border-radius: 1rem;
            background: #fff;
            padding: 1rem;
        }

        .modal-form {
            display: flex;
            flex: 1 1 auto;
            flex-direction: column;
            min-height: 0;
        }

        #productModal .modal-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="hero p-4 p-md-5 shadow-sm mb-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <p class="text-uppercase small mb-2 opacity-75">{{ __('products.hero_badge') }}</p>
                    <h1 class="h3 mb-2">{{ __('products.hero_title') }}</h1>
                    <p class="mb-0 opacity-75">{{ __('products.hero_description') }}</p>
                </div>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <label for="locale" class="form-label mb-0 text-white">{{ __('products.locale') }}</label>
                    <select id="locale" class="form-select">
                        <option value="vi" @selected(app()->getLocale() === 'vi')>{{ __('products.client.vietnamese') }}</option>
                        <option value="en" @selected(app()->getLocale() === 'en')>{{ __('products.client.english') }}</option>
                    </select>
                    <button id="reloadButton" class="btn btn-light text-primary fw-semibold" type="button">{{ __('products.reload') }}</button>
                    <button id="createButton" class="btn btn-warning fw-semibold" type="button">{{ __('products.create_product') }}</button>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-secondary small mb-2">{{ __('products.endpoint') }}</div>
                        <div id="endpointText" class="fw-semibold">{{ '/api/V1/' . app()->getLocale() . '/products' }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-secondary small mb-2">{{ __('products.status') }}</div>
                        <div id="statusText" class="fw-semibold">{{ __('products.not_loaded') }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-secondary small mb-2">{{ __('products.product_count') }}</div>
                        <div id="countText" class="fw-semibold">0</div>
                    </div>
                </div>
            </div>
        </div>

        <div id="alertBox" class="alert d-none" role="alert"></div>

        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('products.table.id') }}</th>
                                <th>{{ __('products.table.image') }}</th>
                                <th>{{ __('products.table.name') }}</th>
                                <th>{{ __('products.table.code') }}</th>
                                <th>{{ __('products.table.price') }}</th>
                                <th>{{ __('products.table.color') }}</th>
                                <th>{{ __('products.table.description') }}</th>
                                <th class="text-end">{{ __('products.table.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody id="productTableBody">
                            <tr>
                                <td colspan="8" class="text-center py-5 text-secondary">{{ __('products.waiting_data') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="paginationWrapper" class="d-none mt-4 d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
            <div id="paginationSummary" class="text-secondary small"></div>
            <nav aria-label="Products pagination">
                <ul id="paginationList" class="pagination pagination-sm mb-0"></ul>
            </nav>
        </div>

        <div id="emptyState" class="empty-state d-none text-center p-5 mt-4">
            <h2 class="h5 mb-2">{{ __('products.empty_title') }}</h2>
            <p class="text-secondary mb-0">{{ __('products.empty_description') }}</p>
        </div>
    </div>

    <div class="modal fade" id="productModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h2 id="productModalTitle" class="modal-title fs-5">{{ __('products.form.create_title') }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="productForm" class="modal-form">
                    <div class="modal-body">
                        <div id="formAlert" class="alert d-none mb-3" role="alert"></div>
                        <input type="hidden" id="productId">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="name" class="form-label">{{ __('products.form.name') }}</label>
                                <input id="name" name="name" type="text" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label for="code" class="form-label">{{ __('products.form.code') }}</label>
                                <input id="code" name="code" type="text" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label for="price" class="form-label">{{ __('products.form.price') }}</label>
                                <input id="price" name="price" type="number" min="0" step="0.01" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label for="currency" class="form-label">{{ __('products.form.currency') }}</label>
                                <select id="currency" name="currency" class="form-select" required>
                                    <option value="VND">VND</option>
                                    <option value="USD">USD</option>
                                    <option value="EUR">EUR</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="color" class="form-label">{{ __('products.form.color') }}</label>
                                <input id="color" name="color" type="color" class="form-control form-control-color w-100" value="#000000" required>
                            </div>
                            <div class="col-12">
                                <label for="description" class="form-label">{{ __('products.form.description') }}</label>
                                <textarea id="description" name="description" rows="4" class="form-control"></textarea>
                            </div>
                            <div class="col-12">
                                <label for="image" class="form-label">{{ __('products.form.image') }}</label>
                                <input id="image" name="image" type="file" class="d-none" accept=".jpg,.jpeg,.png,.gif,.svg">
                                <div id="uploadDropzone" class="upload-dropzone">
                                    <div class="fw-semibold mb-2">{{ __('products.form.upload_title') }}</div>
                                    <div class="text-secondary mb-3">{{ __('products.form.upload_subtitle') }}</div>
                                    <button id="browseImageButton" type="button" class="btn btn-outline-primary">{{ __('products.actions.browse_image') }}</button>
                                </div>
                                <div id="uploadPreviewWrapper" class="upload-preview-wrapper mt-3 d-none">
                                    <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                                        <div>
                                            <div id="uploadPreviewLabel" class="fw-semibold">{{ __('products.form.current_image') }}</div>
                                            <div id="uploadFileName" class="text-secondary small"></div>
                                        </div>
                                        <button id="removeImageButton" type="button" class="btn btn-sm btn-outline-danger">{{ __('products.actions.remove_image') }}</button>
                                    </div>
                                    <img id="uploadPreviewImage" class="upload-preview" alt="Upload preview">
                                </div>
                                <div class="form-text">{{ __('products.form.image_hint') }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('products.actions.close') }}</button>
                        <button id="saveButton" type="submit" class="btn btn-primary">{{ __('products.actions.save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h2 class="modal-title fs-5">{{ __('products.detail.title') }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-4">
                        <div class="col-md-5">
                            <img id="detailImage" class="detail-image" alt="Product image">
                        </div>
                        <div class="col-md-7">
                            <div class="mb-3">
                                <div class="text-secondary small">{{ __('products.detail.name') }}</div>
                                <div id="detailName" class="fw-semibold"></div>
                            </div>
                            <div class="mb-3">
                                <div class="text-secondary small">{{ __('products.detail.code') }}</div>
                                <div id="detailCode" class="fw-semibold"></div>
                            </div>
                            <div class="mb-3">
                                <div class="text-secondary small">{{ __('products.detail.price') }}</div>
                                <div id="detailPrice" class="fw-semibold"></div>
                            </div>
                            <div class="mb-3">
                                <div class="text-secondary small">{{ __('products.detail.color') }}</div>
                                <div id="detailColor" class="fw-semibold"></div>
                            </div>
                            <div class="mb-3">
                                <div class="text-secondary small">{{ __('products.detail.currency') }}</div>
                                <div id="detailCurrency" class="fw-semibold"></div>
                            </div>
                            <div>
                                <div class="text-secondary small">{{ __('products.detail.description') }}</div>
                                <div id="detailDescription" class="fw-semibold"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('products.actions.close') }}</button>
                </div>
            </div>
        </div>
    </div>

    @php
        $translations = [
            'statusLoading' => __('products.loading'),
            'statusSuccess' => __('products.load_success'),
            'statusError' => __('products.load_error'),
            'statusConnectionError' => __('products.connection_error'),
            'loadingFromApi' => __('products.loading_from_api'),
            'cannotLoadData' => __('products.cannot_load_data'),
            'cannotConnectApi' => __('products.cannot_connect_api'),
            'noImage' => __('products.common.no_image'),
            'dash' => __('products.common.dash'),
            'formCreateTitle' => __('products.form.create_title'),
            'formEditTitle' => __('products.form.edit_title'),
            'saveButtonCreate' => __('products.actions.save'),
            'saveButtonEdit' => __('products.actions.save_changes'),
            'creating' => __('products.actions.creating'),
            'updating' => __('products.actions.updating'),
            'view' => __('products.actions.view'),
            'edit' => __('products.actions.edit'),
            'delete' => __('products.actions.delete'),
            'imageLabel' => __('products.form.image'),
            'currentImageLabel' => __('products.form.current_image'),
            'paginationPrevious' => __('products.pagination.previous'),
            'paginationNext' => __('products.pagination.next'),
            'paginationSummary' => __('products.pagination.summary'),
            'notFoundForEdit' => __('products.client.not_found_for_edit'),
            'cannotLoadDetail' => __('products.client.cannot_load_detail'),
            'cannotConnectDetail' => __('products.client.cannot_connect_detail'),
            'dataLoaded' => __('products.client.data_loaded'),
            'cannotSave' => __('products.client.cannot_save'),
            'saveSuccess' => __('products.client.save_success'),
            'cannotConnectSave' => __('products.client.cannot_connect_save'),
            'confirmDelete' => __('products.client.confirm_delete', ['name' => '__NAME__']),
            'deleteTitle' => __('products.client.delete_title'),
            'deleteConfirm' => __('products.client.delete_confirm'),
            'deleteCancel' => __('products.client.delete_cancel'),
            'cannotDelete' => __('products.client.cannot_delete'),
            'deleteSuccess' => __('products.client.delete_success'),
            'cannotConnectDelete' => __('products.client.cannot_connect_delete'),
            'detailFallbackImage' => 'https://placehold.co/800x500/e9ecef/6c757d?text=No+Image',
            'currentLocale' => app()->getLocale(),
        ];
    @endphp
    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"
    ></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.ckeditor.com/ckeditor5/41.4.2/classic/ckeditor.js"></script>
    <script>
        const translations = {{ \Illuminate\Support\Js::from($translations) }};

        const localeSelect = document.getElementById('locale');
        const reloadButton = document.getElementById('reloadButton');
        const createButton = document.getElementById('createButton');
        const endpointText = document.getElementById('endpointText');
        const statusText = document.getElementById('statusText');
        const countText = document.getElementById('countText');
        const alertBox = document.getElementById('alertBox');
        const productTableBody = document.getElementById('productTableBody');
        const paginationWrapper = document.getElementById('paginationWrapper');
        const paginationSummary = document.getElementById('paginationSummary');
        const paginationList = document.getElementById('paginationList');
        const emptyState = document.getElementById('emptyState');
        const productForm = document.getElementById('productForm');
        const formAlert = document.getElementById('formAlert');
        const saveButton = document.getElementById('saveButton');
        const productModalTitle = document.getElementById('productModalTitle');
        const productIdInput = document.getElementById('productId');
        const detailImage = document.getElementById('detailImage');
        const detailName = document.getElementById('detailName');
        const detailCode = document.getElementById('detailCode');
        const detailPrice = document.getElementById('detailPrice');
        const detailColor = document.getElementById('detailColor');
        const detailCurrency = document.getElementById('detailCurrency');
        const detailDescription = document.getElementById('detailDescription');
        const imageInput = document.getElementById('image');
        const browseImageButton = document.getElementById('browseImageButton');
        const removeImageButton = document.getElementById('removeImageButton');
        const uploadDropzone = document.getElementById('uploadDropzone');
        const uploadPreviewWrapper = document.getElementById('uploadPreviewWrapper');
        const uploadPreviewImage = document.getElementById('uploadPreviewImage');
        const uploadPreviewLabel = document.getElementById('uploadPreviewLabel');
        const uploadFileName = document.getElementById('uploadFileName');

        const productModal = new bootstrap.Modal(document.getElementById('productModal'));
        const detailModal = new bootstrap.Modal(document.getElementById('detailModal'));

        let currentProducts = [];
        let currentPage = 1;
        let currentPagination = null;
        let currentMode = 'create';
        let descriptionEditor = null;
        let imagePreviewObjectUrl = null;

        function productsEndpoint(page = currentPage) {
            const query = page > 1 ? `?page=${page}` : '';

            return `/api/V1/${localeSelect.value}/products${query}`;
        }

        function productEndpoint(id) {
            return `/api/V1/${localeSelect.value}/products/${id}`;
        }

        function productPageUrl(locale) {
            return `/${locale}/products`;
        }

        function replacePlaceholders(template, replacements) {
            return Object.entries(replacements).reduce(
                (result, [key, value]) => result.replaceAll(`:${key}`, String(value)),
                template
            );
        }

        function currencyText(product) {
            const price = Number(product.price ?? 0);
            const currency = product.currency ?? '';

            try {
                return new Intl.NumberFormat(localeSelect.value === 'vi' ? 'vi-VN' : 'en-US', {
                    style: 'currency',
                    currency: currency || 'VND',
                }).format(price);
            } catch (error) {
                return `${price} ${currency}`.trim();
            }
        }

        function isHexColor(value) {
            return typeof value === 'string' && /^#([0-9a-fA-F]{6})$/.test(value.trim());
        }

        function normalizeColor(value) {
            return isHexColor(value) ? value.trim() : '#000000';
        }

        function escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function colorDisplayMarkup(value) {
            if (!value) {
                return translations.dash;
            }

            if (isHexColor(value)) {
                const safeColor = escapeHtml(value.trim());

                return `
                    <span class="d-inline-flex align-items-center gap-2">
                        <span class="color-chip" style="background-color: ${safeColor};"></span>
                        <span>${safeColor}</span>
                    </span>
                `;
            }

            return escapeHtml(value);
        }

        function imageMarkup(product) {
            if (!product.image_url) {
                return `<div class="product-image d-flex align-items-center justify-content-center text-secondary small">${translations.noImage}</div>`;
            }

            return `<img src="${product.image_url}" alt="${product.name ?? 'Product image'}" class="product-image">`;
        }

        function showAlert(message, type) {
            alertBox.className = `alert alert-${type}`;
            alertBox.textContent = message;
        }

        function showFormAlert(message, type) {
            formAlert.className = `alert alert-${type}`;
            formAlert.textContent = message;
        }

        function clearFormAlert() {
            formAlert.className = 'alert d-none';
            formAlert.textContent = '';
        }

        function renderPagination(pagination) {
            currentPagination = pagination;

            if (!pagination || pagination.total <= 0) {
                paginationWrapper.classList.add('d-none');
                paginationSummary.textContent = '';
                paginationList.innerHTML = '';
                return;
            }

            paginationWrapper.classList.remove('d-none');
            paginationSummary.textContent = replacePlaceholders(translations.paginationSummary, {
                from: pagination.from ?? 0,
                to: pagination.to ?? 0,
                total: pagination.total ?? 0,
            });

            if (pagination.last_page <= 1) {
                paginationList.innerHTML = '';
                return;
            }

            const items = [];

            items.push(`
                <li class="page-item${pagination.current_page === 1 ? ' disabled' : ''}">
                    <button class="page-link" type="button" data-page="${pagination.current_page - 1}" ${pagination.current_page === 1 ? 'disabled' : ''}>${translations.paginationPrevious}</button>
                </li>
            `);

            for (let page = 1; page <= pagination.last_page; page += 1) {
                items.push(`
                    <li class="page-item${page === pagination.current_page ? ' active' : ''}">
                        <button class="page-link" type="button" data-page="${page}">${page}</button>
                    </li>
                `);
            }

            items.push(`
                <li class="page-item${pagination.current_page === pagination.last_page ? ' disabled' : ''}">
                    <button class="page-link" type="button" data-page="${pagination.current_page + 1}" ${pagination.current_page === pagination.last_page ? 'disabled' : ''}>${translations.paginationNext}</button>
                </li>
            `);

            paginationList.innerHTML = items.join('');
        }

        function destroyImagePreviewObjectUrl() {
            if (imagePreviewObjectUrl) {
                URL.revokeObjectURL(imagePreviewObjectUrl);
                imagePreviewObjectUrl = null;
            }
        }

        function showImagePreview(src, fileName, label) {
            uploadPreviewLabel.textContent = label;
            uploadFileName.textContent = fileName || '';
            uploadPreviewImage.src = src;
            uploadPreviewWrapper.classList.remove('d-none');
        }

        function clearImageSelection() {
            destroyImagePreviewObjectUrl();
            imageInput.value = '';
            uploadPreviewImage.removeAttribute('src');
            uploadFileName.textContent = '';
            uploadPreviewWrapper.classList.add('d-none');
            uploadPreviewLabel.textContent = translations.currentImageLabel;
        }

        function setExistingImagePreview(product) {
            if (product?.image_url) {
                destroyImagePreviewObjectUrl();
                showImagePreview(
                    product.image_url,
                    product.image ? product.image.split('/').pop() : '',
                    translations.currentImageLabel
                );
                return;
            }

            clearImageSelection();
        }

        function handleSelectedImage(file) {
            if (!file) {
                return;
            }

            destroyImagePreviewObjectUrl();
            imagePreviewObjectUrl = URL.createObjectURL(file);
            showImagePreview(imagePreviewObjectUrl, file.name, translations.imageLabel);
        }

        function resetForm() {
            productForm.reset();
            productIdInput.value = '';
            document.getElementById('currency').value = 'VND';
            document.getElementById('color').value = '#000000';
            clearImageSelection();
            if (descriptionEditor) {
                descriptionEditor.setData('');
            } else {
                document.getElementById('description').value = '';
            }
            clearFormAlert();
        }

        function openCreateModal() {
            currentMode = 'create';
            resetForm();
            productModalTitle.textContent = translations.formCreateTitle;
            saveButton.textContent = translations.saveButtonCreate;
            productModal.show();
        }

        function openEditModal(id) {
            const product = currentProducts.find((item) => String(item.id) === String(id));

            if (!product) {
                showAlert(translations.notFoundForEdit, 'danger');
                return;
            }

            currentMode = 'edit';
            resetForm();
            productModalTitle.textContent = translations.formEditTitle;
            saveButton.textContent = translations.saveButtonEdit;

            productIdInput.value = product.id ?? '';
            document.getElementById('name').value = product.name ?? '';
            document.getElementById('code').value = product.code ?? '';
            document.getElementById('price').value = product.price ?? '';
            document.getElementById('currency').value = product.currency ?? 'VND';
            document.getElementById('color').value = normalizeColor(product.color ?? '#000000');
            if (descriptionEditor) {
                descriptionEditor.setData(product.description ?? '');
            } else {
                document.getElementById('description').value = product.description ?? '';
            }
            setExistingImagePreview(product);

            productModal.show();
        }

        async function openDetailModal(id) {
            try {
                const response = await fetch(productEndpoint(id), {
                    headers: {
                        'Accept': 'application/json',
                    },
                });

                const payload = await response.json();

                if (!response.ok) {
                    showAlert(payload.message || translations.cannotLoadDetail, 'danger');
                    return;
                }

                const product = payload.data ?? {};
                detailImage.src = product.image_url || translations.detailFallbackImage;
                detailName.textContent = product.name ?? translations.dash;
                detailCode.textContent = product.code ?? translations.dash;
                detailPrice.textContent = currencyText(product);
                detailColor.innerHTML = colorDisplayMarkup(product.color);
                detailCurrency.textContent = product.currency ?? translations.dash;
                detailDescription.textContent = product.description ?? translations.dash;

                detailModal.show();
            } catch (error) {
                showAlert(translations.cannotConnectDetail, 'danger');
            }
        }

        function renderProducts(products) {
            if (!products.length) {
                productTableBody.innerHTML = '';
                emptyState.classList.remove('d-none');
                return;
            }

            emptyState.classList.add('d-none');
            productTableBody.innerHTML = products.map((product) => `
                <tr>
                    <td class="fw-semibold">${product.id ?? ''}</td>
                    <td>${imageMarkup(product)}</td>
                    <td>${product.name ?? ''}</td>
                    <td><span class="badge text-bg-primary">${product.code ?? ''}</span></td>
                    <td>${currencyText(product)}</td>
                    <td>${colorDisplayMarkup(product.color)}</td>
                    <td class="text-secondary">${product.description ?? translations.dash}</td>
                    <td class="text-end">
                        <div class="d-flex flex-wrap justify-content-end gap-2">
                            <button class="btn btn-sm btn-outline-info" type="button" data-action="view" data-id="${product.id}">${translations.view}</button>
                            <button class="btn btn-sm btn-outline-primary" type="button" data-action="edit" data-id="${product.id}">${translations.edit}</button>
                            <button class="btn btn-sm btn-outline-danger" type="button" data-action="delete" data-id="${product.id}" data-name="${product.name ?? ''}">${translations.delete}</button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        async function loadProducts(page = currentPage) {
            currentPage = page;
            const endpoint = productsEndpoint(page);

            endpointText.textContent = endpoint;
            statusText.textContent = translations.statusLoading;
            countText.textContent = '0';
            alertBox.className = 'alert d-none';
            emptyState.classList.add('d-none');
            renderPagination(null);
            productTableBody.innerHTML = `
                <tr>
                    <td colspan="8" class="text-center py-5 text-secondary">${translations.loadingFromApi}</td>
                </tr>
            `;

            try {
                const response = await fetch(endpoint, {
                    headers: {
                        'Accept': 'application/json',
                    },
                });

                const payload = await response.json();
                const products = Array.isArray(payload.data) ? payload.data : [];
                const pagination = payload.pagination ?? null;

                currentProducts = products;
                currentPagination = pagination;
                currentPage = pagination?.current_page ?? page;
                statusText.textContent = response.ok ? translations.statusSuccess : translations.statusError;
                countText.textContent = String(pagination?.total ?? products.length);

                if (!response.ok) {
                    showAlert(payload.message || translations.cannotLoadData, 'danger');
                    productTableBody.innerHTML = `
                        <tr>
                            <td colspan="8" class="text-center py-5 text-danger">${translations.cannotLoadData}</td>
                        </tr>
                    `;
                    return;
                }

                showAlert(payload.message || translations.dataLoaded, 'success');
                renderProducts(products);
                renderPagination(pagination);
            } catch (error) {
                currentProducts = [];
                currentPagination = null;
                statusText.textContent = translations.statusConnectionError;
                showAlert(translations.cannotConnectApi, 'danger');
                renderPagination(null);
                productTableBody.innerHTML = `
                    <tr>
                        <td colspan="8" class="text-center py-5 text-danger">${translations.cannotConnectApi}</td>
                    </tr>
                `;
            }
        }

        function formDataFromForm() {
            const formData = new FormData();
            formData.append('name', document.getElementById('name').value.trim());
            formData.append('code', document.getElementById('code').value.trim());
            formData.append('price', document.getElementById('price').value);
            formData.append('currency', document.getElementById('currency').value);
            formData.append('color', document.getElementById('color').value.trim());
            formData.append('description', (descriptionEditor ? descriptionEditor.getData() : document.getElementById('description').value).trim());

            if (imageInput.files.length > 0) {
                formData.append('image', imageInput.files[0]);
            }

            return formData;
        }

        async function submitProductForm(event) {
            event.preventDefault();
            clearFormAlert();

            const id = productIdInput.value;
            const isEdit = currentMode === 'edit' && id;
            const url = isEdit ? productEndpoint(id) : productsEndpoint();
            const formData = formDataFromForm();

            if (isEdit) {
                formData.append('_method', 'PUT');
            }

            saveButton.disabled = true;
            saveButton.textContent = isEdit ? translations.updating : translations.creating;

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                    },
                    body: formData,
                });

                const payload = await response.json();

                if (!response.ok) {
                    const validationMessage = payload.errors
                        ? Object.values(payload.errors).flat().join(' ')
                        : null;

                    showFormAlert(validationMessage || payload.message || translations.cannotSave, response.status === 422 ? 'warning' : 'danger');
                    return;
                }

                productModal.hide();
                showAlert(payload.message || translations.saveSuccess, 'success');
                await loadProducts(isEdit ? currentPage : 1);
            } catch (error) {
                showFormAlert(translations.cannotConnectSave, 'danger');
            } finally {
                saveButton.disabled = false;
                saveButton.textContent = isEdit ? translations.saveButtonEdit : translations.saveButtonCreate;
            }
        }

        async function deleteProduct(id, name) {
            const result = await Swal.fire({
                title: translations.deleteTitle,
                text: translations.confirmDelete.replace('__NAME__', name || id),
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: translations.deleteConfirm,
                cancelButtonText: translations.deleteCancel,
                reverseButtons: true,
                focusCancel: true,
            });

            if (!result.isConfirmed) {
                return;
            }

            try {
                const response = await fetch(productEndpoint(id), {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                    },
                });

                const payload = await response.json();

                if (!response.ok) {
                    showAlert(payload.message || translations.cannotDelete, 'danger');
                    return;
                }

                showAlert(payload.message || translations.deleteSuccess, 'success');
                const fallbackPage = currentPagination && currentPagination.current_page === currentPagination.last_page && currentProducts.length === 1
                    ? Math.max(1, currentPage - 1)
                    : currentPage;
                await loadProducts(fallbackPage);
            } catch (error) {
                showAlert(translations.cannotConnectDelete, 'danger');
            }
        }

        productTableBody.addEventListener('click', async (event) => {
            const button = event.target.closest('[data-action]');

            if (!button) {
                return;
            }

            const action = button.dataset.action;
            const id = button.dataset.id;

            if (action === 'view') {
                await openDetailModal(id);
                return;
            }

            if (action === 'edit') {
                openEditModal(id);
                return;
            }

            if (action === 'delete') {
                await deleteProduct(id, button.dataset.name);
            }
        });

        reloadButton.addEventListener('click', () => loadProducts(currentPage));
        paginationList.addEventListener('click', async (event) => {
            const button = event.target.closest('[data-page]');

            if (!button || button.disabled) {
                return;
            }

            const page = Number(button.dataset.page);

            if (!Number.isInteger(page) || page < 1 || page === currentPage) {
                return;
            }

            await loadProducts(page);
        });
        createButton.addEventListener('click', openCreateModal);
        browseImageButton.addEventListener('click', () => imageInput.click());
        removeImageButton.addEventListener('click', clearImageSelection);
        imageInput.addEventListener('change', (event) => {
            handleSelectedImage(event.target.files[0]);
        });
        uploadDropzone.addEventListener('click', (event) => {
            if (event.target !== browseImageButton) {
                imageInput.click();
            }
        });
        ['dragenter', 'dragover'].forEach((eventName) => {
            uploadDropzone.addEventListener(eventName, (event) => {
                event.preventDefault();
                uploadDropzone.classList.add('is-dragover');
            });
        });
        ['dragleave', 'drop'].forEach((eventName) => {
            uploadDropzone.addEventListener(eventName, (event) => {
                event.preventDefault();
                uploadDropzone.classList.remove('is-dragover');
            });
        });
        uploadDropzone.addEventListener('drop', (event) => {
            const files = event.dataTransfer?.files;

            if (!files || files.length === 0) {
                return;
            }

            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(files[0]);
            imageInput.files = dataTransfer.files;
            handleSelectedImage(files[0]);
        });
        localeSelect.addEventListener('change', (event) => {
            window.location.href = productPageUrl(event.target.value);
        });
        productForm.addEventListener('submit', submitProductForm);

        ClassicEditor.create(document.getElementById('description'))
            .then((editor) => {
                descriptionEditor = editor;
                loadProducts();
            })
            .catch(() => {
                showAlert('CKEditor failed to load.', 'warning');
                loadProducts();
            });
    </script>
</body>
</html>
