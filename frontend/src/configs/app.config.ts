/** Runtime configuration — planning/04 §3. */

export function getApiBase(): string {
  // An explicit base always wins — it is how a dev box runs the PHP side on a
  // port other than 8000 (another project already sitting there, two copies of
  // this one side by side) without editing code.
  const explicit = process.env.NEXT_PUBLIC_API_BASE;
  if (explicit && explicit.trim() !== "") {
    return explicit.replace(/\/+$/, "");
  }
  if (process.env.NODE_ENV === "production") {
    // Deployed on its own subdomain (https://jeweller-crm.node2begin.com) with
    // the PHP endpoints at /api on the same origin — see DEPLOY.md.
    return "/api";
  }
  if (typeof window !== "undefined") {
    return `http://${window.location.hostname}:8000/api`;
  }
  return "http://localhost:8000/api";
}

export const STORAGE_KEYS = {
  theme: "crm_theme",
  rememberUsername: "crm_remember_username",
} as const;

export const CSRF_COOKIE = "crm_csrf_token";
export const AUTH_EXPIRED_EVENT = "crm:auth-expired";
