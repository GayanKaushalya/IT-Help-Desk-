/**
 * Every route in the application. Components link through these helpers
 * instead of hard-coded strings so a path can be changed in one place.
 */
export const paths = {
  root: '/',

  auth: {
    login: '/login',
    register: '/register',
    forgotPassword: '/forgot-password',
  },

  /** Help desk chooser shown after sign-in for everyone except IT desk operators. */
  desks: '/desks',

  dashboard: '/dashboard',
  profile: '/profile',
  knowledgeBase: '/knowledge-base',
  knowledgeArticle: (id: number | string = ':id') => `/knowledge-base/${id}`,

  tickets: {
    index: '/tickets',
    create: '/tickets/create',
    detail: (id: number | string = ':id') => `/tickets/${id}`,
  },

  admin: {
    index: '/admin',
    tickets: '/admin/tickets',
    assigned: '/admin/tickets/assigned',
    ticketDetail: (id: number | string = ':id') => `/admin/tickets/${id}`,
    /** Tickets queue pre-filtered to one category (by slug). */
    category: (slug: string) => `/admin/tickets?category=${encodeURIComponent(slug)}`,
    users: '/admin/users',
    userDetail: (id: number | string = ':id') => `/admin/users/${id}`,
    branches: '/admin/branches',
    categories: '/admin/categories',
    reports: '/admin/reports',
    settings: '/admin/settings',
    lifecycleSettings: '/admin/lifecycle-settings',
    smsSettings: '/admin/sms-settings',
    smsLogs: '/admin/sms-logs',
    auditLogs: '/admin/audit-logs',
  },

  hr: {
    desks: '/desks',
    index: '/hr',
    submit: '/hr/requests/create',
    requests: '/hr/requests',
    track: '/hr/track',
    detail: (id: number | string = ':id') => `/hr/requests/${id}`,
    meetings: '/hr/meetings',
    meetingsSubmit: '/hr/meetings/create',
    meetingDetail: (id: number | string = ':id') => `/hr/meetings/${id}`,
    profile: '/hr/profile',
    admin: {
      index: '/hr/admin',
      requests: '/hr/admin/requests',
      assigned: '/hr/admin/requests/assigned',
      complaints: '/hr/admin/complaints',
      referrals: '/hr/admin/referrals',
      reports: '/hr/admin/reports',
      auditLogs: '/hr/admin/audit-logs',
      sla: '/hr/admin/sla',
      meetings: '/hr/admin/meetings',
      meetingsAvailability: '/hr/admin/meetings/availability',
      meetingDetail: (id: number | string = ':id') => `/hr/admin/meetings/${id}`,
      requestDetail: (id: number | string = ':id') => `/hr/admin/requests/${id}`,
    },
  },

  administration: {
    desks: '/desks',
    index: '/administration',
    submit: '/administration/requests/create',
    requests: '/administration/requests',
    profile: '/administration/profile',
    detail: (id: number | string = ':id') => `/administration/requests/${id}`,
    admin: {
      index: '/administration/admin',
      requests: '/administration/admin/requests',
      assigned: '/administration/admin/requests/assigned',
      insurance: '/administration/admin/insurance',
      vehicles: '/administration/admin/vehicles',
      drivers: '/administration/admin/drivers',
      fuelCards: '/administration/admin/fuel-cards',
      /** All Requests pre-filtered to one category (by slug). */
      category: (slug: string) => `/administration/admin/requests?category=${encodeURIComponent(slug)}`,
      reports: '/administration/admin/reports',
      settings: '/administration/admin/settings',
      requestDetail: (id: number | string = ':id') => `/administration/admin/requests/${id}`,
    },
  },

  /**
   * Separate protected reporting module (Whistleblower & Ethics). Not part of
   * the IT, HR or Administration desks.
   */
  ethics: {
    desks: '/desks',
    index: '/ethics',
    submit: '/ethics/submit',
    myReports: '/ethics/my-reports',
    myReportDetail: (id: number | string = ':id') => `/ethics/my-reports/${id}`,
    /** Public pages: reachable without signing in. */
    anonymous: '/ethics/anonymous',
    followUp: '/ethics/anonymous/follow-up',
    admin: {
      index: '/ethics/admin',
      cases: '/ethics/admin/cases',
      caseDetail: (id: number | string = ':id') => `/ethics/admin/cases/${id}`,
      access: '/ethics/admin/access',
      auditLogs: '/ethics/admin/audit-logs',
    },
  },

  designSystem: '/design-system',
} as const
