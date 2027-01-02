# CineLis Android

This is the native Android app, currently reset to a small starter shell. `MainActivity` displays `activity_main.xml` with the CineLis logo. The existing model classes remain in `app/src/main/java/cinelis/model`. Navigation, authentication, and API calls will be implemented as the app is rebuilt.

The app uses Java 17, Gradle 9.6.0, Android Gradle Plugin 9.4.1, `compileSdk` and `targetSdk` 37, and `minSdk` 24. Mise manages the toolchain.

```bash
cinelis android setup
cinelis android doctor
cinelis android build
cinelis android run --device <serial>
cinelis android reverse
```

The debug APK is written to `app/build/outputs/apk/debug/app-debug.apk`. `cinelis android build --release` produces an unsigned release build. Extra Gradle arguments can be passed after `--`, such as `cinelis android build -- --stacktrace`.

`cinelis android reverse` maps port 8080 on the connected device to port 80 on the development host through ADB. Use `--device-port` (`-dp`) and `--host-port` (`-hp`) to change those ports, and `--device` when multiple devices are connected.

Use `cinelis android fmt` to format Java sources with the AOSP style configured in [`build.gradle`](build.gradle), or `cinelis android fmt --check` to check formatting.

The starter shell keeps the light and dark palette shared with the web UI. The logo and Inter font assets remain available for the screens added later.
