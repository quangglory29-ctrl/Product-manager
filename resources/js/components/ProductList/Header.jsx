import React from 'react';

export default function Header({ onCreate, locale, setLocale }) {
    return (
        <div className="bg-gradient-to-r from-blue-600 to-indigo-600 rounded-2xl p-8 mb-8 shadow-xl text-white flex flex-col md:flex-row justify-between items-center transition-transform hover:scale-[1.01] duration-300">
            <div>
                <h1 className="text-3xl font-bold mb-2">Quản lý Sản phẩm</h1>
                <p className="text-blue-100">
                    Giao diện React siêu mượt (SPA) kết nối với Laravel API.
                </p>
            </div>

            <button
                onClick={onCreate}
                className="mt-4 md:mt-0 bg-white text-blue-600 px-6 py-3 rounded-full font-semibold shadow-lg hover:bg-blue-50 transition-colors duration-200 flex items-center gap-2"
            >
                <svg xmlns="http://www.w3.org/2000/svg" className="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    <path fillRule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clipRule="evenodd" />
                </svg>
                Tạo mới
            </button>
            <select
                value={locale}
                onChange={(e) => setLocale(e.target.value)}
                className="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm text-gray-700 shadow-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
                >
                <option value="vi">Tiếng Việt</option>
                <option value="en">English</option>
            </select>
        </div>
    );
}