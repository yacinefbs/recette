# recette

## Facebook scheduling

Social admin sends scheduled link posts directly to Facebook, using a Morocco
local date and time (`Africa/Casablanca`) or a delay in minutes or hours.
Facebook handles publication; no Laravel scheduler or queue worker is required.
Use a public application URL and a valid Page token with the required permissions.
The form requires at least 10 minutes' notice; Facebook can enforce additional
scheduling limits or reject a request.

Database changes are versioned in `src/database/migrations`. In Docker, the
container entrypoint attempts pending migrations on startup; check the logs to
confirm they succeeded. For production database changes, back up the database
and follow the deployment guide in [`Documentation/`](Documentation/).

```sh
cd src
php artisan migrate --force
```

In the **Scheduled** tab, use **Check publication on Facebook** to update the
local published flag after Facebook confirms publication. The local status is
not updated automatically. Manage cancellations or edits in Meta Business Suite;
the application does not currently reconcile deleted or changed schedules.
If a request times out, check Meta Business Suite before retrying to avoid duplicate posts.
