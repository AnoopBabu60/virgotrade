## VIRGOTRADE (Laravel + Vue.js)

This project is a demo trading / exchange system developed as part of a technical hiring assignment.  
It demonstrates full stack development, financial data integrity, concurrency safety, and real-time updates using pusher.

---

## Tech Stack Used

## Backend
- Laravel (Latest Stable version)
- Laravel Sanctum (Authentication)
- MySQL
- Laravel Broadcasting
- Pusher (WebSockets)
- Queue Jobs

## Frontend
- Vue 3 (Composition API)
- Tailwind CSS (Latest)
- Axios
- Laravel Echo
- Pusher JS



## Features

## Authentication
- Token-based authentication using Laravel Sanctum
- Secure API access

## Wallet & Asset Management
- USD balance stored in `users` table
- Crypto assets (BTC, ETH) stored in `assets` table
- Locked balances for open orders

## Trading Engine
- Limit Buy & Sell orders
- Full match only (no partial fills)
- FIFO order matching
- 1.5% commission on matched trades
- Atomic balance updates

## Real-Time Updates
- OrderMatched events broadcast via Pusher
- Private user channels (`private-user.{id}`)
- Instant UI updates without page refresh


## Database Tables

- `users` – USD balance
- `assets` – Crypto balances and locked amounts
- `orders` – Buy/Sell orders

## Project Structure

```
root/
├── backend/
│   ├── app/
│   ├── routes/
│   ├── database/
│   └── .env
├── frontend/
│   ├── src/
│   ├── public/
│   └── .env
└── README.md
```

---

## Backend Setup (Laravel)

## Clone Repository
```bash
git clone <repository-url>
cd backend
```

## Install Dependencies
```bash
composer install
```

## Environment Configuration
```bash
cp .env.example .env
php artisan key:generate
```

Update `.env`:
```env
DB_DATABASE=db_virgotrade
DB_USERNAME=root
DB_PASSWORD=root


```

---

## Run Migrations
```bash
php artisan migrate
```

---

## Sanctum Setup
```bash
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
php artisan migrate
```

---

## Start Laravel Server
```bash
php artisan serve
```

---

## Run Queue Worker (Required)
```bash
php artisan queue:work
```

---

## Pusher Configuration

1. Create an app at https://pusher.com
2. Copy App ID, Key, Secret, Cluster
3. Add credentials to Laravel `.env` and Vue `.env`

## Channel Authorization
```php
Broadcast::channel('private-user.{id}', function ($user, $id) {
    return $user->id === (int) $id;
});
```

---

## Frontend Setup (Vue )

## Install Dependencies
```bash
npm install
```

---



##  Start Frontend
```bash
npm run dev
```

---

##  Real-Time Flow

1. User places an order
2. Backend validates and locks funds
3. Order matching job runs
4. Trade is executed atomically
5. OrderMatched event is broadcast
6. Frontend receives event via Pusher
7. UI updates instantly

---

##  Data Integrity & Concurrency

- All balance updates wrapped in `DB::transaction`
- Row-level locking using `lockForUpdate`
- BC Math used for decimal calculations
- Private WebSocket channels for security

---

##  Verifying Pusher

- Check Pusher Dashboard → Debug Console
- Enable logging in `echo.js`
- Confirm `/broadcasting/auth` returns HTTP 200

---

##  Possible Enhancements

- Partial order fills
- Market orders
- Order expiration
- Redis & Horizon for scaling
- Admin monitoring dashboard

---

##  Author

**Anoop Babu**  
Full Stack Developer (Laravel & Vue)  
Experience: 10+ Years

---

## 🏁 Summary

This project demonstrates:
- Secure financial transaction handling
- Real-time WebSocket integration
- Scalable backend architecture
- Clean separation of concerns

