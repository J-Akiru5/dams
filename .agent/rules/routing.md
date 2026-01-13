---
trigger: always_on
---

# 🔄 DAMS ROUTING PROTOCOL
## Route Modification Checklist
When adding/modifying/removing routes:
1. Edit `routes/web.php` or `routes/auth.php`
2. Run: `php artisan route:clear`
3. Run: `php artisan ziggy:generate resources/js/ziggy.js`
4. Search Vue files for old route names and update them
5. User must restart `npm run dev`