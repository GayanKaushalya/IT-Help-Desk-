import { useQuery } from '@tanstack/react-query'

import { LIVE_REFRESH } from '@/config/liveRefresh'

import { useTicket } from '@/features/tickets/useTickets'
import { useLiveRefreshPaused } from '@/hooks/useLiveRefreshGuard'
import { dashboardService } from '@/services/dashboardService'

export const dashboardKeys = {
  overview: ['dashboard', 'overview'] as const,
  ticket: (id: string) => ['tickets', id] as const,
}

export function useDashboardOverview() {
  const paused = useLiveRefreshPaused()

  return useQuery({
    queryKey: dashboardKeys.overview,
    queryFn: dashboardService.overview,
    refetchInterval: paused ? false : LIVE_REFRESH.listMs,
    refetchIntervalInBackground: false,
    refetchOnWindowFocus: false,
  })
}

export { useTicket }
