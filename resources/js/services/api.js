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
