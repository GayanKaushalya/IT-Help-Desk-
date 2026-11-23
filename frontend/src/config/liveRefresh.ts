/**
 * Shared live-refresh timings. SQL Server round-trips are expensive, so desks
 * poll gently and rely on mutation invalidation for immediate updates.
 */
export const LIVE_REFRESH = {
  /** Default React Query stale window. */
  staleMs: 90_000,
  /** List / dashboard background poll. */
  listMs: 90_000,
  /** Open ticket/request detail poll (much lighter than lists). */
  detailMs: 120_000,
  /** Notification bell feed. */
  notificationsMs: 60_000,
  /** Incoming new-work toast detector. */
  alertMs: 45_000,
} as const
