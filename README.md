Cara untuk menjalankan website yang masih local menggunakan terminal dan ketik: php artisan serve 
dikarenakan website ini masih dalam keadaan local dengan menggunakan database phpmyadmin, harap untuk menggunakan XAMPP untuk menjalankan backend agar data yg sebelum nya masuk bisa terlihat juga di dalam nya.

Cara untuk mengetes isi website PENDATAAN HUMAS DPRD KOTA BOGOR
1. masuk sebagai Admin pengelola menggunakan nama email dan pw berikut:
   email: admin@humas.test
   PW: Admin12345
2. masuk sebagai Staff menggunakan nama email dan pw berikut:
   email: hana@email.test
   PW: 12345678

## Run locally with Docker

From this directory, run:

```sh
docker compose up -d --build
```

Open **http://localhost:8001**. In the local environment, the sample seed also creates
the Admin and Staff accounts listed above. Select the matching role on the login form.
Existing accounts and passwords are preserved when reseeding. The Docker entrypoint
keeps the application encryption key and Admin signing key in the storage volume
so sessions and Admin access survive rebuilds. A dedicated session cookie avoids
collisions with other Laravel applications on localhost. After updating from an
older Docker setup, reload the login page before submitting the form again.
Docker builds PHP dependencies and Vite assets, waits for MySQL, runs migrations,
and seeds 10 fictional companies, 4 media outlets, 60 monthly advertising plans,
and 60 advertorials covering the current month and the preceding five months.
The seed includes paid, unpaid, and overdue invoices.

The application uses an isolated MySQL database and named volumes for persistent
database records and uploaded files. Your local `.env` is not copied into the image.
The included database credentials and debug mode are intended for local development.

Useful commands:

```sh
# View service status and logs
docker compose ps
docker compose logs --tail=100 app

# Re-run the sample seed without duplicating existing sample records
docker compose exec app php artisan db:seed --force

# Stop services while keeping the data
docker compose down
```

Use `APP_PORT=8080 docker compose up -d` to choose another local port. To start
without adding sample data, use `SEED_SAMPLE_DATA=false docker compose up -d --build`.
After source changes, run `docker compose up -d --build` to rebuild the app image.
Sample records are inserted only when missing; reseeding preserves edits to existing records.
