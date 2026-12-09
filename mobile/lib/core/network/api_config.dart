class ApiConfig {
  // Android phone connected by USB with adb reverse enabled.
  static const String baseUrl = 'http://127.0.0.1:8000';

  static const Duration requestTimeout = Duration(seconds: 15);
}
