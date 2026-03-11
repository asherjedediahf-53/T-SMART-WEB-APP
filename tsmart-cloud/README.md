# T-SMART — Cloud Deployment Guide

This package contains everything you need to deploy the T-SMART application
to the cloud **without XAMPP**, using:

| Layer    | Service       | Cost |
|----------|---------------|------|
| Frontend | Vercel        | Free |
| Backend  | Railway       | Free |
| Database | Aiven (MySQL) | Free |

---

## Package Contents

```
arkibo-cloud/
├── frontend/               ← Deploy to Vercel
│   ├── index.html
│   ├── login.html
│   ├── app.js
│   ├── styles.css
│   ├── vercel.json         ← Vercel routing config (don't delete)
│   └── .gitignore
│
├── backend/                ← Deploy to Railway
│   ├── config.php          ← Reads DB credentials from env vars
│   ├── health.php          ← Health check endpoint for Railway
│   ├── Dockerfile          ← Tells Railway how to run PHP
│   ├── railway.toml        ← Railway deployment settings
│   ├── .htaccess           ← Apache URL/CORS settings
│   ├── .env.example        ← Template for your environment variables
│   ├── .gitignore
│   └── api/
│       ├── teachers.php
│       ├── trainings.php
│       ├── ld_needs.php
│       ├── lookups.php
│       └── stats.php
│
├── database.sql            ← Import this into Aiven
└── README.md               ← This file
```

---

## What Was Changed From the Original

Only the minimum necessary edits were made — all features are fully preserved.

| File | What Changed |
|------|-------------|
| `backend/config.php` | DB credentials now read from **environment variables** instead of being hardcoded. Added `DB_PORT` support. CORS `Access-Control-Allow-Origin` now reads from `FRONTEND_URL` env var. |
| `frontend/app.js` | `API_BASE` constant now reads from `window.API_BASE` (set in `index.html`) so the backend URL is configurable without editing JS logic. |
| `frontend/index.html` | A small `<script>` block added before `app.js` loads that sets `window.API_BASE` to your backend URL. **You must edit this once before deploying.** |

---

## Deployment Steps

### ✅ Step 1 — Set Up the Database on Aiven

Aiven provides a free hosted MySQL database.

1. Go to **https://aiven.io** and create a free account.
2. Click **Create Service** → choose **MySQL** → select the **Free** plan → pick any region.
3. Wait for the service to start (1–2 minutes). It will show a green "Running" status.
4. On the service overview page, find and copy these values — you'll need them later:
   - **Host** (looks like: `mysql-xxxx.aivencloud.com`)
   - **Port** (a number like `12691`)
   - **User** (usually `avnadmin`)
   - **Password**
   - **Database name** (default is `defaultdb` — you can rename it to `final_deped_db` or just use `defaultdb` and update the env var accordingly)

5. **Import the database schema and data:**
   - In the Aiven dashboard, go to your MySQL service → click **"Quick Connect"**
   - Download the CA certificate if prompted
   - Use the MySQL connection string shown to connect via any MySQL client (e.g. DBeaver, TablePlus, or MySQL Workbench)
   - Once connected, run the contents of **`database.sql`** (File → Open SQL Script → Run)
   - Alternatively, use the terminal:
     ```bash
     mysql -h YOUR_HOST -P YOUR_PORT -u avnadmin -p --ssl-ca=ca.pem final_deped_db < database.sql
     ```

> **Alternative:** You can also use [PlanetScale](https://planetscale.com) (free MySQL-compatible) or [Aiven](https://aiven.io). PlanetScale note: it does not support foreign key constraints, but this app will still work because FK lookups are handled in PHP.

---

### ✅ Step 2 — Deploy the Backend on Railway

Railway will run the PHP backend inside a Docker container.

1. Go to **https://railway.app** and sign up / log in with your GitHub account.

2. Create a **new GitHub repository** for the backend:
   - Go to https://github.com/new
   - Name it something like `arkibo-backend`
   - Make it **Private** (recommended — it contains your app code)
   - Don't initialize with a README

3. Extract the **`backend/`** folder from this package, then push it to that new repo:
   ```bash
   cd backend
   git init
   git remote add origin https://github.com/YOUR_USERNAME/arkibo-backend.git
   git add .
   git commit -m "Initial deploy"
   git push -u origin main
   ```

4. Back in Railway, click **New Project** → **Deploy from GitHub repo** → select `arkibo-backend`.

5. Railway detects the `Dockerfile` and starts building automatically (takes ~2 minutes).

6. Once deployed, click your service → go to the **Variables** tab → click **"New Variable"** and add each of these:

   | Variable Name  | Value |
   |----------------|-------|
   | `DB_HOST`      | Your Aiven host (e.g. `mysql-abc.aivencloud.com`) |
   | `DB_USER`      | Your Aiven user (e.g. `avnadmin`) |
   | `DB_PASS`      | Your Aiven password |
   | `DB_NAME`      | Your database name (e.g. `final_deped_db`) |
   | `DB_PORT`      | Your Aiven port (e.g. `12691`) |
   | `FRONTEND_URL` | Leave blank for now — fill in after Step 3 |

7. Go to **Settings → Networking** → click **"Generate Domain"**.
   Copy the URL — it will look like: `https://arkibo-backend.up.railway.app`

8. **Test the backend** by visiting:
   `https://arkibo-backend.up.railway.app/health.php`
   You should see: `{"status":"ok","service":"arkibo-api"}`

---

### ✅ Step 3 — Configure and Deploy the Frontend on Vercel

Before deploying, you must insert your Railway backend URL into one line of `index.html`.

1. Open **`frontend/index.html`** in any text editor.

2. Find this block near the bottom of the file (just before `<script src="app.js">`):
   ```html
   <script>
     window.API_BASE = window.ENV_API_BASE || 'https://YOUR_BACKEND_URL_HERE/api';
   </script>
   ```

3. Replace `YOUR_BACKEND_URL_HERE` with your Railway URL from Step 2. Example:
   ```html
   <script>
     window.API_BASE = 'https://arkibo-backend.up.railway.app/api';
   </script>
   ```
   ⚠️ Make sure to keep the `/api` at the end.

4. Create a **new GitHub repository** for the frontend:
   - Go to https://github.com/new
   - Name it something like `arkibo-frontend`
   - Make it **Private**

5. Push the **`frontend/`** folder to that repo:
   ```bash
   cd frontend
   git init
   git remote add origin https://github.com/YOUR_USERNAME/arkibo-frontend.git
   git add .
   git commit -m "Initial deploy"
   git push -u origin main
   ```

6. Go to **https://vercel.com** → Sign up / log in with GitHub → click **"Add New Project"**.

7. Import your `arkibo-frontend` repository.

8. **No build configuration is needed** — this is a plain static site. Leave all settings as default and click **Deploy**.

9. Vercel gives you a live URL like: `https://arkibo.vercel.app`

---

### ✅ Step 4 — Final Wiring (CORS Fix)

Now that you have your Vercel URL, update the backend so it accepts requests from it.

1. Go back to Railway → your backend service → **Variables** tab.
2. Find `FRONTEND_URL` and set it to your Vercel URL:
   ```
   FRONTEND_URL = https://arkibo.vercel.app
   ```
   (Use your actual URL, not this example.)
3. Railway will automatically redeploy. Wait ~30 seconds.

---

### ✅ Step 5 — Test the Full App

1. Open your Vercel URL in a browser.
2. Log in with the default credentials:
   - **Username:** `admin1`
   - **Password:** `123456789`
3. The app should load and display records from the cloud database.

---

## Troubleshooting

**The app loads but shows "Error" or blank table**
→ Open browser DevTools (F12) → Console tab. If you see a CORS error, double-check that `FRONTEND_URL` on Railway matches your exact Vercel URL (including `https://`).

**"Database connection failed" error**
→ Check all five DB env vars in Railway (HOST, USER, PASS, NAME, PORT). Verify the Aiven service is still running.

**Railway build fails**
→ Make sure the `Dockerfile` is in the root of the repo (not inside a subfolder).

**Changes to `index.html` don't appear on Vercel**
→ Push a new commit to GitHub — Vercel auto-deploys on every push.

---

## Default Login Credentials

| Username | Password  |
|----------|-----------|
| admin1   | 123456789 |

> ⚠️ These credentials are stored in plain text inside `login.html`. For a production deployment, consider replacing this with a server-side authentication system.

---

## Architecture Overview

```
User's Browser
     │
     ▼
┌─────────────┐        HTTPS API calls        ┌─────────────────┐
│   Vercel    │  ───────────────────────────▶  │    Railway      │
│  (Frontend) │                                │  (PHP Backend)  │
│  HTML/CSS/JS│  ◀───────────────────────────  │  Apache + PHP   │
└─────────────┘         JSON responses         └────────┬────────┘
                                                        │
                                                        │ MySQL
                                                        ▼
                                               ┌─────────────────┐
                                               │     Aiven       │
                                               │  (MySQL DB)     │
                                               └─────────────────┘
```
