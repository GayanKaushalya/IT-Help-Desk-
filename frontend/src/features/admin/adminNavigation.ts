import {
  AlertTriangle,
  AppWindow,
  Briefcase,
  Building2,
  Car,
  Cpu,
  FileBarChart2,
  Inbox,
  KeyRound,
  LayoutDashboard,
  LayoutGrid,
  ListChecks,
  Mail,
  MessageSquare,
  MoreHorizontal,
  Printer,
  ScrollText,
  Server,
  Settings,
  Shapes,
  ShieldAlert,
  Users,
  Wifi,
} from 'lucide-react'

import { ethicsEntrySection, type NavigationSection } from '@/components/layout/navigation'
import { paths } from '@/routes/paths'

const TICKETS_PERMISSION = 'tickets.view_any'

const adminBaseNavigationSections: NavigationSection[] = [
  {
    id: 'desk',
    label: 'Service desk',
    items: [
      { label: 'Dashboard', to: paths.admin.index, icon: LayoutDashboard, permission: TICKETS_PERMISSION },
      { label: 'Tickets', to: paths.admin.tickets, icon: Inbox, permission: TICKETS_PERMISSION },
      {
        label: 'My Assigned Tickets',
        to: paths.admin.assigned,
        icon: ListChecks,
        permission: TICKETS_PERMISSION,
      },
    ],
  },
  {
    id: 'ticket-types',
    label: 'Ticket types',
    items: [
      { label: 'Hardware', to: paths.admin.category('hardware'), icon: Cpu, permission: TICKETS_PERMISSION },
      { label: 'Software', to: paths.admin.category('software'), icon: AppWindow, permission: TICKETS_PERMISSION },
      { label: 'System', to: paths.admin.category('system'), icon: Server, permission: TICKETS_PERMISSION },
      { label: 'Network', to: paths.admin.category('network'), icon: Wifi, permission: TICKETS_PERMISSION },
      { label: 'Email', to: paths.admin.category('email'), icon: Mail, permission: TICKETS_PERMISSION },
      { label: 'Printer', to: paths.admin.category('printer'), icon: Printer, permission: TICKETS_PERMISSION },
      {
        label: 'Access / Account',
        to: paths.admin.category('access-request'),
        icon: KeyRound,
        permission: TICKETS_PERMISSION,
      },
      {
        label: 'System Issue',
        to: paths.admin.category('system-issue'),
        icon: AlertTriangle,
        permission: TICKETS_PERMISSION,
      },
      {
        label: 'Vehicle/System Application',
        to: paths.admin.category('vehicle-system'),
        icon: Car,
        permission: TICKETS_PERMISSION,
      },
      {
        label: 'Business Systems',
        to: paths.admin.category('business-systems'),
        icon: Briefcase,
        permission: TICKETS_PERMISSION,
      },
      {
        label: 'Security',
        to: paths.admin.category('security'),
        icon: ShieldAlert,
        permission: TICKETS_PERMISSION,
      },
      { label: 'Other', to: paths.admin.category('other'), icon: MoreHorizontal, permission: TICKETS_PERMISSION },
    ],
  },
  {
    id: 'organisation',
    label: 'Organisation',
    items: [
      { label: 'Users', to: paths.admin.users, icon: Users, permission: 'users.view' },
      { label: 'Branches', to: paths.admin.branches, icon: Building2, permission: 'branches.manage' },
      { label: 'Categories', to: paths.admin.categories, icon: Shapes, permission: 'categories.manage' },
    ],
  },
  {
    id: 'governance',
    label: 'Governance',
    items: [
      { label: 'Reports', to: paths.admin.reports, icon: FileBarChart2, permission: 'reports.view' },
      { label: 'Audit Logs', to: paths.admin.auditLogs, icon: ScrollText, permission: 'audit.view' },
      { label: 'Settings', to: paths.admin.settings, icon: Settings, permission: 'settings.manage' },
      {
        label: 'Ticket lifecycle & SLA',
        to: paths.admin.lifecycleSettings,
        icon: Settings,
        permission: 'settings.manage',
      },
      {
        label: 'SMS settings',
        to: paths.admin.smsSettings,
        icon: MessageSquare,
        permission: 'settings.manage',
      },
      {
        label: 'SMS delivery log',
        to: paths.admin.smsLogs,
        icon: MessageSquare,
        permission: 'settings.manage',
      },
    ],
  },
  {
    id: 'desks',
    label: 'Help desks',
    items: [
      {
        label: 'Switch Help Desk',
        to: paths.desks,
        icon: LayoutGrid,
        roles: ['technician', 'supervisor', 'administrator', 'super-admin'],
      },
      {
        label: 'HR Service Desk',
        to: paths.hr.admin.index,
        icon: Users,
        permission: 'hr.requests.view_any',
        roles: ['administrator', 'super-admin'],
      },
      {
        label: 'HR Help Desk',
        to: paths.hr.index,
        icon: Users,
        permission: 'hr.requests.create',
        roles: ['technician', 'supervisor'],
      },
    ],
  },
]

export const adminNavigationSections: NavigationSection[] = [...adminBaseNavigationSections, ethicsEntrySection]
