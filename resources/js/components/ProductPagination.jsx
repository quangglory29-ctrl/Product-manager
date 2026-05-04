import React from 'react';

export default function ProductPagination({ pagination, currentPage, onPageChange }) {
    if (!pagination.last_page || pagination.last_page <= 1) {
        return null;
    }

    return (
        <div className="px-6 py-4 bg-gray-50 border-t border-gray-100 flex items-center justify-between">
            <div className="text-sm text-gray-500">
                Hiển thị từ{' '}
                <span className="font-semibold text-gray-700">{pagination.from}</span>
                {' '}đến{' '}
                <span className="font-semibold text-gray-700">{pagination.to}</span>
                {' '}trong tổng số{' '}
                <span className="font-semibold text-gray-700">{pagination.total}</span>
                {' '}sản phẩm
            </div>

            <div className="flex gap-2">
                <button
                    onClick={() => onPageChange(currentPage - 1)}
                    disabled={currentPage === 1}
                    className="px-4 py-2 bg-white border border-gray-200 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                >
                    Trước
                </button>

                {[...Array(pagination.last_page)].map((_, i) => (
                    <button
                        key={i + 1}
                        onClick={() => onPageChange(i + 1)}
                        className={`w-10 h-10 rounded-lg text-sm font-medium transition-all ${currentPage === i + 1
                                ? 'bg-blue-600 text-white shadow-md shadow-blue-200'
                                : 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-50'
                            }`}
                    >
                        {i + 1}
                    </button>
                ))}

                <button
                    onClick={() => onPageChange(currentPage + 1)}
                    disabled={currentPage === pagination.last_page}
                    className="px-4 py-2 bg-white border border-gray-200 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                >
                    Sau
                </button>
            </div>
        </div>
    );
}