import 'dart:convert';

import 'package:http/http.dart' as http;

import '../session/user_session.dart';
import 'api_config.dart';
import 'token_storage.dart';

class AuthService {
  AuthService({http.Client? client, TokenStorage? tokenStorage})
    : _client = client ?? http.Client(),
      _tokenStorage = tokenStorage ?? TokenStorage();

  final http.Client _client;
  final TokenStorage _tokenStorage;

  Future<void> registerAndLogin({
    required String fullName,
    required String email,
    required String phone,
    required String password,
  }) async {
    final response = await _client
        .post(
          Uri.parse('${ApiConfig.baseUrl}/api/register'),
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
          },
          body: jsonEncode({
            'fullName': fullName.trim(),
            'email': email.trim().toLowerCase(),
            'phone': phone.trim(),
            'password': password,
          }),
        )
        .timeout(ApiConfig.requestTimeout);

    final data = _decodeResponse(response);

    if (response.statusCode != 201) {
      throw AuthException(_extractMessage(data));
    }

    await login(email: email, password: password);
  }

  Future<void> login({required String email, required String password}) async {
    final response = await _client
        .post(
          Uri.parse('${ApiConfig.baseUrl}/api/login'),
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
          },
          body: jsonEncode({
            'email': email.trim().toLowerCase(),
            'password': password,
          }),
        )
        .timeout(ApiConfig.requestTimeout);

    final data = _decodeResponse(response);

    if (response.statusCode != 200) {
      throw AuthException(_extractMessage(data));
    }

    final token = data['token'];

    if (token is! String || token.isEmpty) {
      throw AuthException('Le serveur n’a pas retourné de jeton JWT valide.');
    }

    final profileResponse = await _client
        .get(
          Uri.parse('${ApiConfig.baseUrl}/api/me'),
          headers: {
            'Accept': 'application/json',
            'Authorization': 'Bearer $token',
          },
        )
        .timeout(ApiConfig.requestTimeout);

    final profileData = _decodeResponse(profileResponse);

    if (profileResponse.statusCode != 200 ||
        profileData['success'] != true ||
        profileData['user'] is! Map) {
      throw AuthException(_extractMessage(profileData));
    }

    final user = Map<String, dynamic>.from(profileData['user'] as Map);

    await _tokenStorage.saveToken(token);

    _updateSession(user);
  }

  void _updateSession(Map<String, dynamic> user) {
    final fullName = user['fullName']?.toString() ?? 'Patient';
    final email = user['email']?.toString() ?? '';
    final phone = user['phone']?.toString() ?? '';

    final roles = (user['roles'] as List<dynamic>? ?? [])
        .map((role) => role.toString().toUpperCase())
        .toList();

    UserSession.setName(fullName);
    UserSession.setEmail(email);
    UserSession.setPhone(phone);

    final isDoctor = roles.contains('ROLE_DOCTOR');

    UserSession.setRole(isDoctor ? UserRole.doctor : UserRole.patient);
  }

  Future<void> logout() async {
    await _tokenStorage.deleteToken();
    UserSession.clear();
  }

  Map<String, dynamic> _decodeResponse(http.Response response) {
    if (response.body.isEmpty) {
      return {};
    }

    try {
      final decoded = jsonDecode(response.body);

      if (decoded is Map<String, dynamic>) {
        return decoded;
      }

      return {};
    } on FormatException {
      throw AuthException('Réponse invalide reçue du serveur.');
    }
  }

  String _extractMessage(Map<String, dynamic> data) {
    final message = data['message'] ?? data['detail'] ?? data['error'];

    if (message is String && message.isNotEmpty) {
      return message;
    }

    return 'Une erreur est survenue. Veuillez réessayer.';
  }
}

class AuthException implements Exception {
  AuthException(this.message);

  final String message;

  @override
  String toString() => message;
}
