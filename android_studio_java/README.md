# SHADIX ESPORTS — Android Studio Java & XML Project

Pure **Java + XML** Android Studio project (`com.shadix.esports`, Min SDK 26 / Android 8.0, Target SDK 34).  
Zero Kotlin required.

## Included Features
- **Branded Neon Splash Screen** (`SplashActivity.java` + `activity_splash.xml`)
- **Full-Screen Gaming WebView** (`MainActivity.java` + `activity_main.xml`)
- **Pull-to-Refresh** (`SwipeRefreshLayout`) & **Top Neon Progress Bar**
- **Offline Retry Overlay** (automatic connectivity check)
- **UPI App Intent Support** (`upi://`, `phonepe://`, `tez://`, `paytmmp://`, `bhim://`, `whatsapp://`)
- **Hardware Back-Button Navigation** through WebView history
- **Firebase Cloud Messaging / Analytics Ready**

## Open & Build APK in Android Studio
1. Open **Android Studio** → **Open** → select the `android_studio_java/` folder.
2. Wait for Gradle Sync to finish.
3. Open `app/src/main/java/com/shadix/esports/MainActivity.java` and update `START_URL` to your deployed **SHADIX ESPORTS** live URL (or your hosted InfinityFree PHP website domain).
4. **Connect Firebase (`rosy-involution-g3zd3`)**:
   - In the [Firebase Console](https://console.firebase.google.com/), open project **`rosy-involution-g3zd3`**.
   - Click **Add app → Android** with package name **`com.shadix.esports`**.
   - Download **`google-services.json`** and place it inside `android_studio_java/app/google-services.json`.
   - Open `android_studio_java/app/build.gradle` and uncomment:
     ```gradle
     id 'com.google.gms.google-services'
     ```
   - Click **Sync Now**.
5. Build your APK: **Build → Build Bundle(s) / APK(s) → Build APK(s)**.
6. Find the generated APK at `app/build/outputs/apk/debug/app-debug.apk`.
