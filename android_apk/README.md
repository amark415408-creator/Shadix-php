# SHADIX ESPORTS — Android APK & Firebase Connection Guide

Because AI Studio runs in a web container without the Android SDK / Gradle toolchain, it cannot output a compiled `.apk` file directly. Everything needed to **install the app on Android right now** or **compile a signed `.apk` automatically via GitHub** is already set up below.

## Option 1: Instant Android App Install (Zero Build Needed)
1. Open the app in **Google Chrome** on Android:
   `https://ais-pre-cug7v4sxipgr7jo3glszhw-194886335329.asia-east1.run.app`
2. Tap **Install App** in the top navigation bar (or Chrome menu → **Install app / Add to Home screen**).
3. It launches in **standalone fullscreen mode** with the SHADIX purple neon icon, offline caching, and live Cloud SQL / Firebase Auth support.

## Option 2: Automated `.apk` Build via GitHub Actions (Recommended)
1. Push this project to GitHub using the **GitHub** button in AI Studio chat.
2. Open your GitHub repository → **Actions** tab → **Build Android APK** → **Run workflow**.
3. Wait ~3–4 minutes and download **`SHADIX-ESPORTS-debug-apk`** (`app-debug.apk`) directly from the completed run!

## Option 3: Build via PWABuilder (No Coding)
1. Go to [https://www.pwabuilder.com](https://www.pwabuilder.com).
2. Paste your live app URL:
   `https://ais-pre-cug7v4sxipgr7jo3glszhw-194886335329.asia-east1.run.app`
3. Click **Package for stores → Android** to download a ready-to-install `.apk` / `.aab`.

## Firebase Connection (`rosy-involution-g3zd3`)
- **Web Firebase Authentication (Google Sign-In)** is **already connected** via `firebase-applet-config.json`.
- For **native Android Firebase services** (FCM Push Notifications, Analytics, etc.) inside the APK:
  1. Open Firebase Console → Project **`rosy-involution-g3zd3`**.
  2. Click **Add app → Android**, enter package name **`com.shadix.esports`**.
  3. Download **`google-services.json`**.
  4. Either place it at `android/app/google-services.json` (Android Studio) OR paste its JSON contents into GitHub repo **Settings → Secrets → Actions** as **`GOOGLE_SERVICES_JSON`** before running the workflow.
  5. Note: All live tournament, wallet, match result, and user records currently run on **Cloud SQL PostgreSQL (`asia-southeast1`)**.
