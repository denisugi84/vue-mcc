export default [
  { heading: 'Apps & Pages' },
  {
    title: 'MSAO',
    icon: { icon: 'tabler-device-laptop' },
    children: [
      {
        title: 'MSAO List',
        to: 'apps-ms-msao-list',
        action: 'read',
        subject: 'MSAO',
      },
      {
        title: 'Add MSAO',
        to: 'apps-ms-msao-add',
        action: 'create',
        subject: 'MSAO',
      },
    ],
  },
  {
    title: 'MSAO Planning',
    icon: { icon: 'tabler-layout-kanban' },
    to: 'apps-kanban',
    action: 'read',
    subject: 'MSAO Planning',
  },
  {
    title: 'User Management',
    icon: { icon: 'tabler-users' },
    children: [
      {
        title: 'Users',
        to: 'apps-user-list',
        action: 'read',
        subject: 'User Management',
      },
      {
        title: 'Roles',
        to: 'apps-roles',
        action: 'read',
        subject: 'User Management',
      },
    ],
  },
]
