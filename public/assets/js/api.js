/**
 * StudyMate AI - REST API Client Module
 * Vanilla JavaScript (ES6)
 */

function resolveDefaultApiBaseUrl() {
  if (typeof window === 'undefined') return '';
  if (window.location.protocol === 'file:') {
    return 'http://localhost';
  }
  const path = window.location.pathname || '';
  const idx = path.indexOf('/public/');
  if (idx > 0) {
    return path.slice(0, idx + '/public'.length);
  }
  return '';
}

class ApiClient {
  constructor(baseUrl = resolveDefaultApiBaseUrl()) {
    this.baseUrl = baseUrl;
  }

  getToken() {
    return localStorage.getItem('sm_token');
  }

  setToken(token) {
    if (token) {
      localStorage.setItem('sm_token', token);
    } else {
      localStorage.removeItem('sm_token');
    }
  }

  getUser() {
    const raw = localStorage.getItem('sm_user');
    try {
      return raw ? json_parse_safe(raw) : null;
    } catch {
      return null;
    }
  }

  setUser(user) {
    if (user) {
      localStorage.setItem('sm_user', JSON.stringify(user));
    } else {
      localStorage.removeItem('sm_user');
    }
  }

  async request(endpoint, options = {}) {
    const url = this.baseUrl + endpoint;
    const headers = {
      'Accept': 'application/json',
      ...(options.headers || {})
    };

    const token = this.getToken();
    if (token) {
      headers['Authorization'] = `Bearer ${token}`;
    }

    if (options.body && !(options.body instanceof FormData)) {
      headers['Content-Type'] = 'application/json';
      options.body = JSON.stringify(options.body);
    }

    try {
      const response = await fetch(url, {
        ...options,
        headers,
      });

      const data = await response.json().catch(() => null);

      if (!response.ok) {
        if (response.status === 401) {
          // Token expired or invalid
          this.setToken(null);
          this.setUser(null);
          if (window.app && typeof window.app.onUnauthorized === 'function') {
            window.app.onUnauthorized();
          }
        }

        const errorMsg = data?.message || `Lỗi HTTP ${response.status}`;
        const errorDetails = data?.errors || null;
        throw new ApiError(errorMsg, response.status, errorDetails);
      }

      return data;
    } catch (err) {
      if (err instanceof ApiError) {
        throw err;
      }
      throw new ApiError(err.message || 'Lỗi kết nối máy chủ', 0);
    }
  }

  get(endpoint, params = {}) {
    const query = new URLSearchParams(params).toString();
    const fullPath = query ? `${endpoint}?${query}` : endpoint;
    return this.request(fullPath, { method: 'GET' });
  }

  post(endpoint, body = {}) {
    return this.request(endpoint, { method: 'POST', body });
  }

  put(endpoint, body = {}) {
    return this.request(endpoint, { method: 'PUT', body });
  }

  delete(endpoint) {
    return this.request(endpoint, { method: 'DELETE' });
  }
}

class ApiError extends Error {
  constructor(message, status = 0, errors = null) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.errors = errors;
  }
}

function json_parse_safe(str) {
  try {
    return JSON.parse(str);
  } catch {
    return null;
  }
}

window.api = new ApiClient();
