const API_ORIGIN = new URL(import.meta.env.VITE_API_BASE_URL).origin;

export function assetUrl(path) {
  if (!path) return null;
  return path.startsWith('http') ? path : `${API_ORIGIN}${path}`;
}
