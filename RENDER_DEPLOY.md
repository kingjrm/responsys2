# Deploying to Render

This project is a PHP/Apache application. The included `render.yaml` configures
a Docker web service and persistent image storage. The database is external:
Render does not provide a managed MySQL/MariaDB service.

## Before deploying

1. Push this project to GitHub without committing `.env` or its credentials.
2. Create an empty MySQL/MariaDB database with a provider that allows connections
   from Render. Import your database schema and any required initial data from a
   trusted SQL dump. Database dumps are intentionally excluded from Git and the
   Docker image because they can contain user records.
3. In Render, choose **New → Blueprint**, select the GitHub repository, and
   deploy `render.yaml`.
4. Enter the database, CAPTCHA, and email environment variables when prompted.
   The names are listed in `render.yaml`. Use the database provider's host,
   username, password, and database name; do not use `localhost`.

The Blueprint creates a paid Starter web service and a 1 GB persistent disk
mounted over `images/`. On first startup, the container copies the bundled image
assets onto the disk. Uploaded profile pictures and report images then survive
restarts and deployments.

The database, email provider, and CAPTCHA services must be configured separately.
Configure both email credential sets if both registration and verification email
flows are needed. Do not put secret values in `render.yaml` or commit `.env`.

## Local Docker check

Build and run the image locally with Docker. Provide the same environment
variables as Render and point `DB_HOST` at a reachable MySQL/MariaDB server.
The app listens on the container's Apache port 80.
On Render, Apache automatically uses Render's `PORT` environment variable.

If using a Render plan without persistent disks, uploaded images will be lost
when the service is redeployed or restarted.
