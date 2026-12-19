# Deploying to Render

This project is a PHP/Apache application. The included `render.yaml` configures
a Docker web service, a managed Render Postgres database, and persistent image
storage.

## Before deploying

1. Push this project to GitHub without committing `.env` or its credentials.
2. In Render, choose **New → Blueprint**, select the GitHub repository, and
   deploy `render.yaml`.
3. Deploy. The database is created and connected by the Blueprint automatically;
   no database credentials or local SQL import are needed.

The first startup creates the PostgreSQL tables and seeds the barangay list.
This is a new, empty database; existing MySQL accounts and records are not
automatically imported.

The first startup also creates an initial administrator account. Its email is
`admin@responsys.local`; Render generates its password and stores it in the
service's `BOOTSTRAP_ADMIN_PASSWORD` environment variable. The generated
password is not written to application logs. Configure Turnstile in the service
environment before logging in.

The Blueprint creates a paid Starter web service, a managed Postgres database,
and a 1 GB persistent disk mounted over `images/`. On first startup, the
container copies the bundled image assets onto the disk. Uploaded profile
pictures and report images then survive restarts and deployments.

Configure both email credential sets if both registration and verification
email flows are needed. CAPTCHA and email-protected flows return a configuration
error until you add their credentials in the Render service's Environment page.
Use `TURNSTILE_SITE_KEY` and `TURNSTILE_SECRET_KEY`, plus the `EMAIL_*` and
`EMAIL_*1` variables already used by the app. Do not put secrets in `render.yaml`
or commit `.env`.

## Local Docker check

Build and run the image locally with Docker. Provide `DATABASE_URL` pointing to
a reachable PostgreSQL database. Email and CAPTCHA credentials are only needed
for those protected flows.
The app listens on the container's Apache port 80.
On Render, Apache automatically uses Render's `PORT` environment variable.

If using a Render plan without persistent disks, uploaded images will be lost
when the service is redeployed or restarted.
