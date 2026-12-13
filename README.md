# Surface Go

Standalone development preview application for SurfacePHP. The installed
client connects to a persistent PHP worker started by `surface go` on the
developer's computer and renders the returned native NSH snapshots.

For a local Android development build from the SurfacePHP source checkout:

```sh
SURFACE_ANDROID_OUTPUT="$PWD/dist/surface-go.apk" \
bash apps/surface-go/build-android.sh
```

The preview client is separate from the SDK and from production application
packages. App-store release signing and the iOS build are pending.

The development client includes 13 native plugins and 10 NSH feature
packages. Install the PHP packages your project uses on the development
computer as well. Platform availability varies by feature.

The `surfacephp/qr-scanner` Android plugin uses ZXing Core 3.5.3 (Apache-2.0). Camera frames
are decoded on-device and never uploaded. `surface go` prints the
pairing QR when `qrencode` is installed.

Home supports scanning and manual connection. Settings retains the theme
and up to five recent server addresses locally; pairing tokens are not
persisted. The preview toolbar's Home button returns to the launcher.
