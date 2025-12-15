export default [
  { heading: 'Apps & Pages' },
  {
    title: 'MSAO',
    icon: { icon: 'tabler-device-laptop' },
    children: [
      {
        title: 'MSAO List',
        to: 'apps-ms-msao-list',
      },
      {
        title: 'Add MSAO',
        to: 'apps-ms-msao-add',
      },
    ],
  },
  {
    title: 'MSAO Planning',
    icon: { icon: 'tabler-layout-kanban' },
    to: 'apps-kanban',
  },
  {
    title: 'User Management',
    icon: { icon: 'tabler-users' },
    to: 'apps-user-list',
  },
]
