export async function apiRequest(url, options = {}) {
  const isFormData = options.body instanceof FormData;
  const token = localStorage.getItem('auth_token');

  const response = await fetch(url, {
    headers: {
      Accept: 'application/json',
      ...(isFormData ? {} : { 'Content-Type': 'application/json' }),
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
      ...(options.headers || {}),
    },
    ...options,
  });

  const contentType = response.headers.get('content-type') || '';
  const data = contentType.includes('application/json')
    ? await response.json().catch(() => ({}))
    : {};

  if (!response.ok) {
    if (response.status === 401) {
      localStorage.removeItem('auth_token');
      window.dispatchEvent(new Event('unauthorized'));
    }

    throw {
      status: response.status,
      message: data.message || `Request failed with status ${response.status}.`,
      errors: data.errors || {},
      data,
    };
  }

  return data;
}

export async function openInNewTab(url, fallbackTitle = 'document') {
  const popup = window.open('', '_blank');

  if (!popup) {
    throw {
      status: 0,
      message: 'Popup was blocked by the browser.',
      errors: {},
      data: {},
    };
  }

  popup.document.title = fallbackTitle;
  popup.document.body.innerHTML = '<p style="font-family: sans-serif; padding: 24px;">Loading...</p>';

  const token = localStorage.getItem('auth_token');

  const response = await fetch(url, {
    method: 'GET',
    headers: {
      Accept: 'text/html,application/xhtml+xml',
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
    },
  });

  const contentType = response.headers.get('content-type') || '';

  if (!response.ok) {
    const data = contentType.includes('application/json')
      ? await response.json().catch(() => ({}))
      : {};

    if (response.status === 401) {
      localStorage.removeItem('auth_token');
      window.dispatchEvent(new Event('unauthorized'));
    }

    popup.close();

    throw {
      status: response.status,
      message: data.message || `Open failed with status ${response.status}.`,
      errors: data.errors || {},
      data,
    };
  }

  const html = await response.text();
  popup.document.open();
  popup.document.write(html);
  popup.document.close();
  popup.document.title = fallbackTitle;
}
export async function downloadFile(url, fallbackFilename = 'download') {
  const token = localStorage.getItem('auth_token');

  const response = await fetch(url, {
    method: 'GET',
    headers: {
      Accept: '*/*',
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
    },
  });

  const contentType = response.headers.get('content-type') || '';

  if (!response.ok) {
    const data = contentType.includes('application/json')
      ? await response.json().catch(() => ({}))
      : {};

    if (response.status === 401) {
      localStorage.removeItem('auth_token');
      window.dispatchEvent(new Event('unauthorized'));
    }

    throw {
      status: response.status,
      message: data.message || `Download failed with status ${response.status}.`,
      errors: data.errors || {},
      data,
    };
  }

  const blob = await response.blob();
  const disposition = response.headers.get('content-disposition') || '';
  const match = disposition.match(/filename\*=UTF-8''([^;]+)|filename="?([^";]+)"?/i);
  const filename = decodeURIComponent(match?.[1] || match?.[2] || fallbackFilename);
  const blobUrl = window.URL.createObjectURL(blob);
  const link = document.createElement('a');

  link.href = blobUrl;
  link.download = filename;
  document.body.appendChild(link);
  link.click();
  link.remove();
  window.URL.revokeObjectURL(blobUrl);
}

export function extractErrorMessages(error) {
    if (!error) {
        return [];
    }

    const messages = [];
    const validationErrors = error.errors || {};

    Object.values(validationErrors).forEach((fieldErrors) => {
        if (Array.isArray(fieldErrors)) {
            fieldErrors.forEach((message) => {
                if (message) {
                    messages.push(message);
                }
            });

            return;
        }

        if (fieldErrors) {
            messages.push(String(fieldErrors));
        }
    });

    if (!messages.length && error.message) {
        messages.push(error.message);
    }

    return messages;
}