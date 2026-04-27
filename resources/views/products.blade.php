<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products Manager</title>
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
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="hero p-4 p-md-5 shadow-sm mb-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <p class="text-uppercase small mb-2 opacity-75">Laravel Blade + Bootstrap</p>
                    <h1 class="h3 mb-2">Products JSON Manager</h1>
                    <p class="mb-0 opacity-75">Trang này gọi API từ ProductController và cho phép thêm, xem, sửa, xóa sản phẩm.</p>
                </div>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <label for="locale" class="form-label mb-0 text-white">Locale</label>
                    <select id="locale" class="form-select">
                        <option value="vi">vi</option>
                        <option value="en">en</option>
                    </select>
                    <button id="reloadButton" class="btn btn-light text-primary fw-semibold" type="button">Tải lại</button>
                    <button id="createButton" class="btn btn-warning fw-semibold" type="button">Thêm sản phẩm</button>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-secondary small mb-2">API Endpoint</div>
                        <div id="endpointText" class="fw-semibold">/api/V1/vi/products</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-secondary small mb-2">Trạng thái</div>
                        <div id="statusText" class="fw-semibold">Chưa tải dữ liệu</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-secondary small mb-2">Số sản phẩm</div>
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
                                <th>ID</th>
                                <th>Ảnh</th>
                                <th>Tên</th>
                                <th>Mã</th>
                                <th>Giá</th>
                                <th>Màu</th>
                                <th>Mô tả</th>
                                <th class="text-end">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody id="productTableBody">
                            <tr>
                                <td colspan="8" class="text-center py-5 text-secondary">Đang chờ tải dữ liệu...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="emptyState" class="empty-state d-none text-center p-5 mt-4">
            <h2 class="h5 mb-2">Chưa có sản phẩm</h2>
            <p class="text-secondary mb-0">API trả về danh sách rỗng.</p>
        </div>
    </div>

    <div class="modal fade" id="productModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h2 id="productModalTitle" class="modal-title fs-5">Thêm sản phẩm</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="productForm">
                    <div class="modal-body">
                        <div id="formAlert" class="alert d-none mb-3" role="alert"></div>
                        <input type="hidden" id="productId">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="name" class="form-label">Tên sản phẩm</label>
                                <input id="name" name="name" type="text" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label for="code" class="form-label">Mã sản phẩm</label>
                                <input id="code" name="code" type="text" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label for="price" class="form-label">Giá</label>
                                <input id="price" name="price" type="number" min="0" step="0.01" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label for="currency" class="form-label">Tiền tệ</label>
                                <select id="currency" name="currency" class="form-select" required>
                                    <option value="VND">VND</option>
                                    <option value="USD">USD</option>
                                    <option value="EUR">EUR</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="color" class="form-label">Màu</label>
                                <input id="color" name="color" type="text" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label for="description" class="form-label">Mô tả</label>
                                <textarea id="description" name="description" rows="4" class="form-control"></textarea>
                            </div>
                            <div class="col-12">
                                <label for="image" class="form-label">Ảnh sản phẩm</label>
                                <input id="image" name="image" type="file" class="form-control" accept=".jpg,.jpeg,.png,.gif,.svg">
                                <div class="form-text">Bỏ trống nếu không muốn thay đổi ảnh.</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Đóng</button>
                        <button id="saveButton" type="submit" class="btn btn-primary">Lưu sản phẩm</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h2 class="modal-title fs-5">Chi tiết sản phẩm</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-4">
                        <div class="col-md-5">
                            <img id="detailImage" class="detail-image" alt="Product image">
                        </div>
                        <div class="col-md-7">
                            <div class="mb-3">
                                <div class="text-secondary small">Tên sản phẩm</div>
                                <div id="detailName" class="fw-semibold"></div>
                            </div>
                            <div class="mb-3">
                                <div class="text-secondary small">Mã sản phẩm</div>
                                <div id="detailCode" class="fw-semibold"></div>
                            </div>
                            <div class="mb-3">
                                <div class="text-secondary small">Giá</div>
                                <div id="detailPrice" class="fw-semibold"></div>
                            </div>
                            <div class="mb-3">
                                <div class="text-secondary small">Màu sắc</div>
                                <div id="detailColor" class="fw-semibold"></div>
                            </div>
                            <div class="mb-3">
                                <div class="text-secondary small">Tiền tệ</div>
                                <div id="detailCurrency" class="fw-semibold"></div>
                            </div>
                            <div>
                                <div class="text-secondary small">Mô tả</div>
                                <div id="detailDescription" class="fw-semibold"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Đóng</button>
                </div>
            </div>
        </div>
    </div>

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"
    ></script>
    <script>
        const localeSelect = document.getElementById('locale');
        const reloadButton = document.getElementById('reloadButton');
        const createButton = document.getElementById('createButton');
        const endpointText = document.getElementById('endpointText');
        const statusText = document.getElementById('statusText');
        const countText = document.getElementById('countText');
        const alertBox = document.getElementById('alertBox');
        const productTableBody = document.getElementById('productTableBody');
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

        const productModal = new bootstrap.Modal(document.getElementById('productModal'));
        const detailModal = new bootstrap.Modal(document.getElementById('detailModal'));

        let currentProducts = [];
        let currentMode = 'create';

        function endpointBase() {
            return `/api/V1/${localeSelect.value}/products`;
        }

        function currencyText(product) {
            const price = Number(product.price ?? 0);
            const currency = product.currency ?? '';

            try {
                return new Intl.NumberFormat('vi-VN', {
                    style: 'currency',
                    currency: currency || 'VND',
                }).format(price);
            } catch (error) {
                return `${price} ${currency}`.trim();
            }
        }

        function imageMarkup(product) {
            if (!product.image_url) {
                return '<div class="product-image d-flex align-items-center justify-content-center text-secondary small">No image</div>';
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

        function resetForm() {
            productForm.reset();
            productIdInput.value = '';
            document.getElementById('currency').value = 'VND';
            clearFormAlert();
        }

        function openCreateModal() {
            currentMode = 'create';
            resetForm();
            productModalTitle.textContent = 'Thêm sản phẩm';
            saveButton.textContent = 'Tạo sản phẩm';
            productModal.show();
        }

        function openEditModal(id) {
            const product = currentProducts.find((item) => String(item.id) === String(id));

            if (!product) {
                showAlert('Không tìm thấy sản phẩm để chỉnh sửa.', 'danger');
                return;
            }

            currentMode = 'edit';
            resetForm();
            productModalTitle.textContent = 'Cập nhật sản phẩm';
            saveButton.textContent = 'Lưu thay đổi';

            productIdInput.value = product.id ?? '';
            document.getElementById('name').value = product.name ?? '';
            document.getElementById('code').value = product.code ?? '';
            document.getElementById('price').value = product.price ?? '';
            document.getElementById('currency').value = product.currency ?? 'VND';
            document.getElementById('color').value = product.color ?? '';
            document.getElementById('description').value = product.description ?? '';

            productModal.show();
        }

        async function openDetailModal(id) {
            try {
                const response = await fetch(`${endpointBase()}/${id}`, {
                    headers: {
                        'Accept': 'application/json',
                    },
                });

                const payload = await response.json();

                if (!response.ok) {
                    showAlert(payload.message || 'Không thể tải chi tiết sản phẩm.', 'danger');
                    return;
                }

                const product = payload.data ?? {};
                detailImage.src = product.image_url || 'https://placehold.co/800x500/e9ecef/6c757d?text=No+Image';
                detailName.textContent = product.name ?? '-';
                detailCode.textContent = product.code ?? '-';
                detailPrice.textContent = currencyText(product);
                detailColor.textContent = product.color ?? '-';
                detailCurrency.textContent = product.currency ?? '-';
                detailDescription.textContent = product.description ?? '-';

                detailModal.show();
            } catch (error) {
                showAlert('Không thể kết nối tới API chi tiết sản phẩm.', 'danger');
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
                    <td>${product.color ?? ''}</td>
                    <td class="text-secondary">${product.description ?? '-'}</td>
                    <td class="text-end">
                        <div class="d-flex flex-wrap justify-content-end gap-2">
                            <button class="btn btn-sm btn-outline-info" type="button" data-action="view" data-id="${product.id}">Xem</button>
                            <button class="btn btn-sm btn-outline-primary" type="button" data-action="edit" data-id="${product.id}">Sửa</button>
                            <button class="btn btn-sm btn-outline-danger" type="button" data-action="delete" data-id="${product.id}" data-name="${product.name ?? ''}">Xóa</button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        async function loadProducts() {
            const endpoint = endpointBase();

            endpointText.textContent = endpoint;
            statusText.textContent = 'Đang tải...';
            countText.textContent = '0';
            alertBox.className = 'alert d-none';
            emptyState.classList.add('d-none');
            productTableBody.innerHTML = `
                <tr>
                    <td colspan="8" class="text-center py-5 text-secondary">Đang tải dữ liệu từ API...</td>
                </tr>
            `;

            try {
                const response = await fetch(endpoint, {
                    headers: {
                        'Accept': 'application/json',
                    },
                });

                const payload = await response.json();
                const products = Array.isArray(payload.data)
                    ? payload.data
                    : Array.isArray(payload.data?.data)
                        ? payload.data.data
                        : [];

                currentProducts = products;
                statusText.textContent = response.ok ? 'Tải thành công' : 'Có lỗi';
                countText.textContent = String(products.length);

                if (!response.ok) {
                    showAlert(payload.message || 'Không thể tải dữ liệu từ API.', 'danger');
                    productTableBody.innerHTML = `
                        <tr>
                            <td colspan="8" class="text-center py-5 text-danger">Không thể tải dữ liệu.</td>
                        </tr>
                    `;
                    return;
                }

                showAlert(payload.message || 'Dữ liệu đã được tải.', 'success');
                renderProducts(products);
            } catch (error) {
                currentProducts = [];
                statusText.textContent = 'Lỗi kết nối';
                showAlert('Không thể kết nối tới API.', 'danger');
                productTableBody.innerHTML = `
                    <tr>
                        <td colspan="8" class="text-center py-5 text-danger">Không thể kết nối tới API.</td>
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
            formData.append('description', document.getElementById('description').value.trim());

            const imageInput = document.getElementById('image');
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
            const url = isEdit ? `${endpointBase()}/${id}` : endpointBase();
            const formData = formDataFromForm();

            if (isEdit) {
                formData.append('_method', 'PUT');
            }

            saveButton.disabled = true;
            saveButton.textContent = isEdit ? 'Đang cập nhật...' : 'Đang tạo...';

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

                    showFormAlert(validationMessage || payload.message || 'Không thể lưu sản phẩm.', response.status === 422 ? 'warning' : 'danger');
                    return;
                }

                productModal.hide();
                showAlert(payload.message || 'Lưu sản phẩm thành công.', 'success');
                await loadProducts();
            } catch (error) {
                showFormAlert('Không thể kết nối tới API để lưu sản phẩm.', 'danger');
            } finally {
                saveButton.disabled = false;
                saveButton.textContent = isEdit ? 'Lưu thay đổi' : 'Tạo sản phẩm';
            }
        }

        async function deleteProduct(id, name) {
            const confirmed = window.confirm(`Bạn có chắc muốn xóa sản phẩm "${name || id}" không?`);

            if (!confirmed) {
                return;
            }

            try {
                const response = await fetch(`${endpointBase()}/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                    },
                });

                const payload = await response.json();

                if (!response.ok) {
                    showAlert(payload.message || 'Không thể xóa sản phẩm.', 'danger');
                    return;
                }

                showAlert(payload.message || 'Xóa sản phẩm thành công.', 'success');
                await loadProducts();
            } catch (error) {
                showAlert('Không thể kết nối tới API để xóa sản phẩm.', 'danger');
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

        reloadButton.addEventListener('click', loadProducts);
        createButton.addEventListener('click', openCreateModal);
        localeSelect.addEventListener('change', loadProducts);
        productForm.addEventListener('submit', submitProductForm);

        loadProducts();
    </script>
</body>
</html>
