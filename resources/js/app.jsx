import React from 'react';
import { createRoot } from 'react-dom/client';
import '../css/app.css';
import ProductList from './components/ProductList';

export default function App() {
    return (
        <div className="min-h-screen bg-gray-50/50">
            <ProductList />
        </div>
    );
}

// Bắt lấy cái div#root trong file blade
const rootElement = document.getElementById('root');
if (rootElement) {
    const root = createRoot(rootElement);
    root.render(<App />);
}
