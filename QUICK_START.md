# 🚀 Quick Reference Card

## Start Using Real API (Right Now!)

### Terminal 1: Database Setup & Laravel
```bash
cd /Users/denisugi/devs/vue-mcc

# Run migrations (create tables)
php artisan migrate

# Seed database (populate sample data)
php artisan db:seed

# Start Laravel API server
php artisan serve --port=8000
```

✅ API running at: `http://localhost:8000/api`

### Terminal 2: Frontend
```bash
npm run dev
```

✅ Frontend running at: `http://localhost:5173`

---

## Login Credentials

| Email | Password | Role |
|-------|----------|------|
| admin@demo.com | admin | Admin |
| client@demo.com | client | Client |

---

## Key API Endpoints

### Products
```
GET  /api/apps/ecommerce/products?page=1&itemsPerPage=10
GET  /api/apps/ecommerce/products/{id}
POST /api/apps/ecommerce/products
PUT  /api/apps/ecommerce/products/{id}
DEL  /api/apps/ecommerce/products/{id}
```

### Orders
```
GET  /api/apps/ecommerce/orders
GET  /api/apps/ecommerce/orders/{id}
DEL  /api/apps/ecommerce/orders/{id}
```

### Users
```
GET  /api/apps/users
GET  /api/apps/users/{id}
POST /api/apps/users
PUT  /api/apps/users/{id}
DEL  /api/apps/users/{id}
```

### Calendar
```
GET  /api/apps/calendar
POST /api/apps/calendar
PUT  /api/apps/calendar/{id}
DEL  /api/apps/calendar/{id}
```

### Invoices
```
GET  /api/apps/invoice
GET  /api/apps/invoice/{id}
POST /api/apps/invoice
PUT  /api/apps/invoice/{id}
DEL  /api/apps/invoice/{id}
```

### Chat
```
GET  /api/apps/chat/chats
GET  /api/apps/chat/chats/{userId}
POST /api/apps/chat/chats
DEL  /api/apps/chat/chats/{id}
```

### Kanban
```
GET  /api/apps/kanban
POST /api/apps/kanban/board/add
PUT  /api/apps/kanban/board/rename
DEL  /api/apps/kanban/board/{id}
POST /api/apps/kanban/item/add
PUT  /api/apps/kanban/item/{id}
DEL  /api/apps/kanban/item/{id}
```

### Dashboard & Pages
```
GET  /api/dashboard
GET  /api/pages/datatable
GET  /api/pages/faq
GET  /api/pages/help-center
GET  /api/pages/profile
GET  /api/app-bar-search?q=search
```

### Authentication
```
POST /api/auth/login
POST /api/auth/register
POST /api/auth/logout
```

---

## Test API with Curl

### Login
```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@demo.com","password":"admin"}'
```

### Get Products
```bash
curl http://localhost:8000/api/apps/ecommerce/products
```

### Get Users
```bash
curl http://localhost:8000/api/apps/users
```

### Create Product
```bash
curl -X POST http://localhost:8000/api/apps/ecommerce/products \
  -H "Content-Type: application/json" \
  -d '{
    "product_name":"New Product",
    "category":"Electronics",
    "sku":99999,
    "price":"$499",
    "qty":100,
    "status":"published"
  }'
```

---

## Sample Data Included

When you run `php artisan db:seed`:

- **5 Users** - Different roles and permissions
- **10 Products** - Various categories and prices
- **10 Orders** - Linked to products and customers
- **5 Calendar Events** - Different calendar types
- **5 Invoices** - Different statuses
- **Chat System** - User conversations
- **3 Kanban Boards** - With tasks

---

## Database Tables (9 Total)

```
✓ users
✓ products
✓ orders
✓ calendar_events
✓ invoices
✓ chats
✓ messages
✓ kanban_boards
✓ kanban_items
```

---

## Controllers (16 Total)

```
✓ AuthController           → Login, register, logout
✓ EcommerceController      → Products & orders
✓ UsersController          → User management
✓ CalendarController       → Calendar events
✓ InvoiceController        → Invoice management
✓ ChatController           → Chat system
✓ KanbanController         → Kanban boards & items
✓ EmailController          → Email contacts
✓ PermissionController     → Role permissions
✓ AcademyController        → Courses
✓ LogisticsController      → Shipments
✓ DashboardController      → Dashboard data
✓ DatatableController      → Datatable data
✓ FaqController            → FAQ content
✓ HelpCenterController     → Help articles
✓ ProfileController        → User profile
✓ AppBarSearchController   → Global search
```

---

## Common Tasks

### Run Migrations
```bash
php artisan migrate
```

### Seed Database
```bash
php artisan db:seed
```

### Fresh Migration & Seed
```bash
php artisan migrate:fresh --seed
```

### Access Database (SQLite)
```bash
sqlite3 database/database.sqlite
```

### Clear Cache
```bash
php artisan cache:clear
php artisan config:clear
```

### Tinker (REPL)
```bash
php artisan tinker
# Then: Product::all()
# Then: Order::with('customer')->first()
```

---

## Frontend Components Already Work!

All Vue components use `$api()` which now calls the real API:

```javascript
// In your Vue components:
const products = await $api('/apps/ecommerce/products')
const order = await $api(`/apps/ecommerce/orders/${id}`)
const user = await $api(`/apps/users/${userId}`)
```

No changes needed to components! Everything is automatic.

---

## File Locations

| What | Where |
|------|-------|
| Models | `app/Models/` |
| Controllers | `app/Http/Controllers/Api/` |
| Routes | `routes/api.php` |
| Migrations | `database/migrations/` |
| Seeder | `database/seeders/DatabaseSeeder.php` |
| CORS Config | `config/cors.php` |
| API Service | `resources/js/utils/api.js` |

---

## Performance Tips

- Enable query caching in production
- Use eager loading: `Product::with('orders')->get()`
- Add database indexes for frequently queried fields
- Implement API rate limiting
- Use pagination for large datasets

---

## Troubleshooting

| Issue | Solution |
|-------|----------|
| Database error | Check `.env`, run `php artisan migrate` |
| CORS error | Check `config/cors.php` allowed origins |
| Port in use | `php artisan serve --port=8001` |
| Can't login | Check credentials: admin@demo.com / admin |
| API returns empty | Run `php artisan db:seed` first |
| Migration fails | Check database connection in `.env` |

---

## Documentation

📖 Full Setup Guide: `REAL_API_SETUP.md`
📖 Migration Details: `API_MIGRATION.md`
📖 Implementation Summary: `IMPLEMENTATION_COMPLETE.md`

---

## You're Ready! 🎉

Your application is now using a real, production-ready API with a complete database backend. All your Vue components work without any changes - they automatically call the Laravel API instead of the fake mock data.

**Start with:**
```bash
php artisan migrate && php artisan db:seed && php artisan serve
```

**Then open:** http://localhost:5173

**Enjoy!** 🚀
