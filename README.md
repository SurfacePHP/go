<p align="center">
  <img src="branding/logo-banner.png" alt="Surface Go" width="100%">
</p>

<p align="center">
  <strong>Preview native SurfacePHP apps on Android.</strong><br>
  Edit PHP on your computer. See changes on your phone without rebuilding the APK.
</p>

<p align="center">
  <a href="https://github.com/SurfacePHP/go/releases/tag/v0.1.1"><img alt="Private preview 0.1.1" src="https://img.shields.io/badge/preview-0.1.1-444950?style=flat-square&amp;logo=github"></a>
  <img alt="Android ARM64 and x86_64" src="https://img.shields.io/badge/Android-ARM64%20%2F%20x86__64-14765e?style=flat-square&amp;logo=android&amp;logoColor=white">
  <a href="#features"><img alt="33 official plugins" src="https://img.shields.io/badge/plugins-33-14765e?style=flat-square"></a>
  <a href="#sponsors"><img alt="Sponsor: Layeron" src="https://img.shields.io/badge/Sponsor-Layeron-25272b?style=flat-square&amp;logo=githubsponsors&amp;logoColor=ff91c1"></a>
</p>

<p align="center">
  <a href="#installation">Installation</a> ·
  <a href="#pair-your-device">Pair your device</a> ·
  <a href="#features">Features</a> ·
  <a href="#development">Development</a> ·
  <a href="#sponsors">Sponsors</a>
</p>

## Installation

Install the [SurfacePHP SDK](https://github.com/SurfacePHP/surface#installation) on your computer. Download the [private Android preview](https://github.com/SurfacePHP/go/releases/tag/v0.1.1) or use GitHub CLI and ADB:

```sh
gh release download v0.1.1 -R SurfacePHP/go -p 'surface-go-0.1.1.apk*'
sha256sum -c surface-go-0.1.1.apk.sha256
adb install -r surface-go-0.1.1.apk
```

## Pair your device

From a native project directory, connect your phone over USB and run:

```sh
adb reverse tcp:8765 tcp:8765
surface go .
```

Open **Surface Go** and scan the terminal QR code, or choose **Connect manually** and enter `http://127.0.0.1:8765` and the printed token. Install `qrencode` on your computer to display the QR code.

For trusted Wi-Fi, use `surface go . --host <LAN-IP>` instead. Preview traffic is token-authenticated but unencrypted.

## Features

| On your computer | On your phone |
| :--- | :--- |
| A persistent PHP worker runs your app and handles events. | NSH renders native controls and runs supported plugin operations. |
| Source edits reload PHP and restore compatible Signals. | Return Home, switch themes and reconnect to recent servers. |

The development build includes **23 native plugins and 10 NSH feature packages**. Install matching PHP packages in your project. New native code requires a new client build. Local project assets are not transferred.

Pairing tokens are not saved. QR decoding runs on-device using ZXing Core 3.5.3 (Apache-2.0).

## Development

Build from the [SurfacePHP source checkout](https://github.com/SurfacePHP/surface) with its private submodules initialized:

```sh
CARGO_BUILD_JOBS=1 bash apps/surface-go/build-android.sh x86_64 arm64-v8a
```

The development APK is written to `dist/surface-go.apk`. Surface Go has its own release cycle. iOS and store signing are pending.

## Sponsors

**Fully funded by Layeron.**
