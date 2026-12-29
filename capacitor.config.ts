/**
 * Capacitor configuration for wrapping SHADIX ESPORTS as an Android APK.
 * Firebase project already linked: rosy-involution-g3zd3
 */
const config = {
  appId: 'com.shadix.esports',
  appName: 'SHADIX ESPORTS',
  webDir: 'dist',
  server: {
    // Set to your live HTTPS host for live API + Firebase Auth support inside the APK WebView.
    // Remove `url` if bundling static files only.
    url: 'https://ais-pre-cug7v4sxipgr7jo3glszhw-194886335329.asia-east1.run.app',
    cleartext: false,
    androidScheme: 'https',
  },
  android: {
    backgroundColor: '#07050E',
    allowMixedContent: false,
  },
};

export default config;
