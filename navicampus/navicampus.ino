#include <WiFi.h>
#include <HTTPClient.h>
#include <WebServer.h>
#include "esp_system.h"
#include "esp_mac.h"

// ================================
// WIFI PRINCIPAL (STA)
// ================================
const char* WIFI_STA_SSID = "nubia";
const char* WIFI_STA_PASS = "123456789";

// ================================
// AP DE BALIZA
// ================================
const char* AP_SSID = "NAVI_BALIZA";
const char* AP_PASS = "12345678";

IPAddress apIP(192, 168, 10, 1);
IPAddress apGateway(192, 168, 10, 1);
IPAddress apSubnet(255, 255, 255, 0);

// ================================
// DATOS BALIZA
// ================================
String id_dispositivo_baliza = "BAL-003";
String version_firmware = "1.0.0";

// ================================
// SERVIDOR REAL NAVICAMPUS
// ================================
const char* SERVIDOR_BALIZA_HEARTBEAT  = "http://10.211.128.187/navicampus/baliza_heartbeat.php";
const char* SERVIDOR_USUARIO_HEARTBEAT = "http://10.211.128.187/navicampus/usuario_heartbeat.php";

// ================================
// SERVIDOR LOCAL DE BALIZA
// ================================
WebServer server(80);

// ================================
// TIMERS
// ================================
unsigned long ultimoHeartbeat = 0;
const unsigned long intervaloHeartbeat = 10000;

// ================================
// AUXILIARES MAC
// ================================
String obtenerMacSTA() {
  uint8_t macSTA[6];
  esp_read_mac(macSTA, ESP_MAC_WIFI_STA);

  char macStr[18];
  snprintf(macStr, sizeof(macStr), "%02X:%02X:%02X:%02X:%02X:%02X",
           macSTA[0], macSTA[1], macSTA[2],
           macSTA[3], macSTA[4], macSTA[5]);
  return String(macStr);
}

String obtenerMacAP() {
  uint8_t macAP[6];
  esp_read_mac(macAP, ESP_MAC_WIFI_SOFTAP);

  char macStr[18];
  snprintf(macStr, sizeof(macStr), "%02X:%02X:%02X:%02X:%02X:%02X",
           macAP[0], macAP[1], macAP[2],
           macAP[3], macAP[4], macAP[5]);
  return String(macStr);
}

// ================================
// CONEXION WIFI PRINCIPAL
// ================================
void conectarWiFiPrincipal() {
  if (WiFi.status() == WL_CONNECTED) {
    return;
  }

  Serial.println("Conectando a red principal...");
  WiFi.begin(WIFI_STA_SSID, WIFI_STA_PASS);

  unsigned long inicio = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - inicio < 15000) {
    delay(500);
    Serial.print(".");
  }
  Serial.println();

  if (WiFi.status() == WL_CONNECTED) {
    Serial.println("Conectado a red principal");
    Serial.print("IP STA: ");
    Serial.println(WiFi.localIP());
  } else {
    Serial.println("No se pudo conectar a red principal");
  }
}

// ================================
// INICIAR AP DE BALIZA
// ================================
void iniciarAP() {
  WiFi.softAPConfig(apIP, apGateway, apSubnet);

  // AP con máximo 1 cliente para pruebas más controladas
  bool ok = WiFi.softAP(AP_SSID, AP_PASS, 1, false, 1);

  if (ok) {
    Serial.println("AP iniciado correctamente");
    Serial.print("SSID AP: ");
    Serial.println(AP_SSID);
    Serial.print("IP AP: ");
    Serial.println(WiFi.softAPIP());
  } else {
    Serial.println("Error al iniciar AP");
  }
}

// ================================
// MOSTRAR DATOS
// ================================
void imprimirDatosBaliza() {
  Serial.println("==================================");
  Serial.println("BALIZA NAVICAMPUS AP + STA + RELAY");
  Serial.print("ID baliza: ");
  Serial.println(id_dispositivo_baliza);
  Serial.print("MAC STA: ");
  Serial.println(obtenerMacSTA());
  Serial.print("MAC AP (registrar en sistema): ");
  Serial.println(obtenerMacAP());
  Serial.print("SSID AP: ");
  Serial.println(AP_SSID);
  Serial.print("IP AP: ");
  Serial.println(WiFi.softAPIP());

  if (WiFi.status() == WL_CONNECTED) {
    Serial.print("IP STA: ");
    Serial.println(WiFi.localIP());
  } else {
    Serial.println("STA sin conexion");
  }
  Serial.println("==================================");
}

// ================================
// HEARTBEAT DE LA BALIZA
// ================================
void enviarHeartbeatBaliza() {
  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("Baliza sin red principal, reintentando...");
    conectarWiFiPrincipal();
    return;
  }

  HTTPClient http;
  http.begin(SERVIDOR_BALIZA_HEARTBEAT);
  http.addHeader("Content-Type", "application/x-www-form-urlencoded");

  String datos = "id_dispositivo=" + id_dispositivo_baliza +
                 "&ip_baliza=" + WiFi.localIP().toString() +
                 "&nivel_senal=NA" +
                 "&version_firmware=" + version_firmware;

  int codigo = http.POST(datos);

  Serial.print("Heartbeat baliza HTTP: ");
  Serial.println(codigo);

  if (codigo > 0) {
    Serial.println(http.getString());
  } else {
    Serial.println("Error enviando heartbeat de baliza");
  }

  http.end();
}

// ================================
// ROOT LOCAL
// ================================
void manejarRoot() {
  String html = "<html><body><h2>Baliza NAVICAMPUS</h2>";
  html += "<p>ID baliza: " + id_dispositivo_baliza + "</p>";
  html += "<p>MAC AP: " + obtenerMacAP() + "</p>";
  html += "<p>IP AP: " + WiFi.softAPIP().toString() + "</p>";

  if (WiFi.status() == WL_CONNECTED) {
    html += "<p>IP STA: " + WiFi.localIP().toString() + "</p>";
  } else {
    html += "<p>IP STA: sin conexion</p>";
  }

  html += "</body></html>";
  server.send(200, "text/html", html);
}

// ================================
// RELAY DE USUARIO / SOS
// ================================
void manejarUsuario() {
  if (server.method() != HTTP_POST) {
    server.send(405, "application/json", "{\"ok\":false,\"mensaje\":\"Metodo no permitido\"}");
    return;
  }

  String id_dispositivo_usuario = server.arg("id_dispositivo_usuario");
  String situacion              = server.arg("situacion");
  String tiempo_en_baliza       = server.arg("tiempo_en_baliza");
  String repeticiones           = server.arg("repeticiones");
  String tipo_alarma            = server.arg("tipo_alarma");
  String descripcion_alarma     = server.arg("descripcion_alarma");

  if (id_dispositivo_usuario == "" || situacion == "") {
    server.send(400, "application/json", "{\"ok\":false,\"mensaje\":\"Faltan datos del usuario\"}");
    return;
  }

  String bssid_baliza = obtenerMacAP();

  Serial.println("---------- DATOS MOVIL RECIBIDOS ----------");
  Serial.print("Usuario: ");
  Serial.println(id_dispositivo_usuario);
  Serial.print("Situacion: ");
  Serial.println(situacion);
  Serial.print("Tiempo en baliza: ");
  Serial.println(tiempo_en_baliza);
  Serial.print("Repeticiones: ");
  Serial.println(repeticiones);
  Serial.print("Tipo alarma: ");
  Serial.println(tipo_alarma);
  Serial.print("Descripcion alarma: ");
  Serial.println(descripcion_alarma);
  Serial.print("BSSID baliza relay: ");
  Serial.println(bssid_baliza);
  Serial.println("-------------------------------------------");

  if (WiFi.status() != WL_CONNECTED) {
    server.send(503, "application/json", "{\"ok\":false,\"mensaje\":\"Baliza sin conexion al servidor principal\"}");
    return;
  }

  HTTPClient http;
  http.begin(SERVIDOR_USUARIO_HEARTBEAT);
  http.addHeader("Content-Type", "application/x-www-form-urlencoded");

  String datos = "id_dispositivo_usuario=" + id_dispositivo_usuario +
                 "&bssid_baliza=" + bssid_baliza +
                 "&situacion=" + situacion +
                 "&tiempo_en_baliza=" + tiempo_en_baliza +
                 "&repeticiones=" + repeticiones;

  if (tipo_alarma != "") {
    datos += "&tipo_alarma=" + tipo_alarma;
  }

  if (descripcion_alarma != "") {
    datos += "&descripcion_alarma=" + descripcion_alarma;
  }

  int codigo = http.POST(datos);
  String respuesta = "";

  if (codigo > 0) {
    respuesta = http.getString();
  } else {
    respuesta = "{\"ok\":false,\"mensaje\":\"Error reenviando al servidor principal\"}";
  }

  http.end();

  Serial.print("Relay HTTP -> NAVICAMPUS: ");
  Serial.println(codigo);
  Serial.println("Respuesta del servidor:");
  Serial.println(respuesta);

  int status = (codigo > 0) ? 200 : 500;
  server.send(status, "application/json", respuesta);
}

// ================================
// INICIAR SERVIDOR LOCAL
// ================================
void iniciarServidorLocal() {
  server.on("/", HTTP_GET, manejarRoot);
  server.on("/usuario", HTTP_POST, manejarUsuario);
  server.begin();
  Serial.println("Servidor local iniciado en puerto 80");
}

// ================================
// SETUP
// ================================
void setup() {
  Serial.begin(115200);
  delay(2000);

  Serial.println("Iniciando baliza NAVICAMPUS relay...");

  WiFi.mode(WIFI_AP_STA);
  delay(500);

  // BAJAR POTENCIA WIFI AL MINIMO PRACTICO
  WiFi.setTxPower(WIFI_POWER_MINUS_1dBm);
  delay(200);

  conectarWiFiPrincipal();
  iniciarAP();
  iniciarServidorLocal();
  imprimirDatosBaliza();
}

// ================================
// LOOP
// ================================
void loop() {
  server.handleClient();

  if (millis() - ultimoHeartbeat >= intervaloHeartbeat) {
    ultimoHeartbeat = millis();
    enviarHeartbeatBaliza();
    Serial.println();
  }

  if (WiFi.status() != WL_CONNECTED) {
    conectarWiFiPrincipal();
  }

  delay(10);
}