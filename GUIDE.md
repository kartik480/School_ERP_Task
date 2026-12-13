# Guide: start the server and test the website

## 1. Start (Windows, XAMPP)
1. Open XAMPP Control Panel → **Start MySQL**.
2. Create the databases once: `mysql -uroot -e "CREATE DATABASE school_erp; CREATE DATABASE school_erp_test;"` (XAMPP: `C:\xampp\mysql\bin\mysql.exe`).
3. In the project folder:
   ```powershell
   composer install
   copy .env.example .env
   php artisan key:generate
   php artisan migrate
   php artisan db:seed
   npm install
   npm run build
   php artisan serve
   ```
4. Open http://127.0.0.1:8000 (stop the server with Ctrl+C).

## 2. Try the workflow by hand
All passwords: `demo-password-123`.

| Step | Sign in as | Do this | Expect |
|---|---|---|---|
| 1 | tom@maple.test | Open the entries list, click **Request correction** on an entry, pick a status, write a reason (5+ chars), send | Green banner; row shows a **Pending** badge |
| 2 | tom@maple.test | Check the class filter | Only 5A and 5B (not 6A) |
| 3 | principal@maple.test | Open the queue | Pending request first, with Current → Proposed badges |
| 4 | principal@maple.test | Click **Approve** and confirm | Banner with the outcome; attendance changes; appears under Recent decisions |
| 5 | principal@maple.test | Open **Reject…** on another request, add a note, confirm | Banner; attendance unchanged; teacher sees the note |
| 6 | principal@maple.test | Go back (browser) and Approve the same request again | 409 page "already approved" |
| 7 | tom@maple.test | Open `/principal/requests` | 403 page |
| 8 | principal@riverside.test | Open the queue | Only Riverside requests, none from Maple Grove |

Also try: a 360px-wide window (tables become cards), Tab key (visible focus ring), 6 wrong logins in a minute (rate limit).

## 3. Automated tests
```powershell
php artisan test
```
Needs MySQL running and the `school_erp_test` database (it is wiped on each run). Expect: 23 tests, all passing.
