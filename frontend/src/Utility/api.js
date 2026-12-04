const API_BASE_URL = (import.meta.env.VITE_API_BASE_URL || "http://127.0.0.1:8000").replace(/\/+$/, "");

export const apiUrl = (path) =>
  `${API_BASE_URL}/api/${String(path).replace(/^\/+/, "")}`;

export const authHeaders = (headers = {}) => {
  const token = localStorage.getItem("token");

  return {
    Accept: "application/json",
    ...headers,
    ...(token ? { Authorization: `Bearer ${token}` } : {}),
  };
};

export const apiFetch = (path, options = {}) => {
  const headers = new Headers(options.headers || {});
  headers.set("Accept", "application/json");

  const token = localStorage.getItem("token");
  if (token) {
    headers.set("Authorization", `Bearer ${token}`);
  }

  return fetch(apiUrl(path), {
    ...options,
    headers,
  });
};
